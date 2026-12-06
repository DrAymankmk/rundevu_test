<?php

namespace Tests\Feature;

use App\Http\Controllers\API\User\DealsController;
use App\Http\Resources\UserApp\PatientDealResource;
use App\Models\Deal;
use App\Models\PatientDeal;
use App\Models\User;
use App\Services\Deals\DealTakeService;
use App\Repositories\App\UserRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DealsApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $t) { $t->id(); });
        DB::table('users')->insert([['id' => 1], ['id' => 2]]);
        Schema::create('clinic_contracts', function (Blueprint $t) {
            $t->id(); $t->integer('clinic_id');
            $t->string('deal_revenue_type')->nullable();
            $t->decimal('deal_revenue_amount', 10, 2)->default(0);
        });
        Schema::create('clinics', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('name_en')->nullable();
        });
        Schema::create('specialties', function (Blueprint $t) {
            $t->id(); $t->string('name_ar'); $t->string('name_en');
            $t->integer('status')->default(1); $t->softDeletes();
        });
        (require database_path('migrations/2026_11_08_000002_create_deals_table.php'))->up();
        (require database_path('migrations/2026_11_08_000003_create_patient_deals_table.php'))->up();
        DB::table('clinics')->insert(['id' => 1, 'name' => 'Clinic']);
        DB::table('specialties')->insert(['id' => 1, 'name_ar' => 'AR', 'name_en' => 'EN']);
    }

    private function controller($patient = null): DealsController
    {
        $repo = $this->createMock(UserRepository::class);
        $repo->method('checkJwtAuth')->willReturn($patient);
        return new DealsController(Request::create('/'), $repo);
    }

    private function deal(array $attributes = []): Deal
    {
        return Deal::create(array_merge([
            'title_ar' => 'AR', 'title_en' => 'EN', 'clinic_id' => 1,
            'specialty_id' => 1, 'price_before' => 890, 'price_after' => 599,
            'status' => 'active', 'number_of_uses' => 0,
        ], $attributes));
    }

    public function test_list_excludes_expired_inactive_and_exhausted_deals(): void
    {
        $this->deal();
        $this->deal(['expiration_date' => today()->subDay()]);
        $this->deal(['status' => 'not_active']);
        $this->deal(['maximum_number_of_usage' => 1, 'number_of_uses' => 1]);
        $response = $this->controller()->index(Request::create('/'))->getData()->data;
        $this->assertCount(1, $response->data);
        $this->assertEquals('291.00', $response->data[0]->saving_amount);
        $this->assertCount(1, $response->specialties);
        $filtered = $this->controller()->index(Request::create('/', 'GET', ['specialty_id' => 99]))->getData()->data;
        $this->assertCount(0, $filtered->data);
        $this->assertCount(1, $filtered->specialties);
    }

    public function test_deals_list_orders_by_price_after_discount_before_pagination(): void
    {
        $expensive = $this->deal(['price_after' => 500]);
        $cheapest = $this->deal(['price_after' => 50]);
        $middle = $this->deal(['price_after' => 100]);
        $response = $this->controller()->index(Request::create('/', 'GET', ['per_page' => 2]))->getData()->data;
        $this->assertEquals([$cheapest->id, $middle->id], array_column($response->data, 'id'));
        $this->assertEquals(3, $response->meta->total);
    }

    public function test_home_deals_returns_ten_cheapest_available_deals(): void
    {
        $this->deal(['price_after' => 1, 'status' => 'not_active']);
        $this->deal(['price_after' => 2, 'expiration_date' => today()->subDay()]);
        $this->deal(['price_after' => 3, 'maximum_number_of_usage' => 1, 'number_of_uses' => 1]);
        foreach (range(12, 1) as $price) {
            $this->deal(['price_after' => $price * 10]);
        }
        $controller = (new \ReflectionClass(\App\Http\Controllers\API\User\Clinics\ClinicsController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod($controller, 'homeDealsList');
        $method->setAccessible(true);
        $request = Request::create('/');
        $request->headers->set('lang', 'en');
        $deals = $method->invoke($controller, $request);
        $this->assertCount(10, $deals);
        $this->assertEquals(range(10, 100, 10), array_column($deals, 'price_after'));
        $this->assertSame('EN', $deals[0]['title']);
        $this->assertTrue($deals[0]['is_available']);
    }

    public function test_my_deals_are_scoped_to_authenticated_patient(): void
    {
        $deal = $this->deal();
        foreach ([1, 2] as $id) {
            PatientDeal::create(['deal_id' => $deal->id, 'patient_id' => $id, 'generated_code' => 'CODE-'.$id]);
        }
        $result = $this->controller((object) ['id' => 1])->mine(Request::create('/'))->getData()->data;
        $this->assertCount(1, $result->data);
        $this->assertEquals('CODE-1', $result->data[0]->generated_code);
        $this->assertEquals(403, $this->controller()->mine(Request::create('/'))->getData()->status);
    }

    public function test_used_status_precedes_expiry_and_today_is_still_active(): void
    {
        $deal = $this->deal(['expiration_date' => today()]);
        $purchase = new PatientDeal(['used' => false]);
        $purchase->setRelation('deal', $deal);
        $this->assertEquals('active', (new PatientDealResource($purchase))->resolve()['status']);
        $deal->expiration_date = today()->subDay();
        $this->assertEquals('expired', (new PatientDealResource($purchase))->resolve()['status']);
        $purchase->used = true;
        $this->assertEquals('used', (new PatientDealResource($purchase))->resolve()['status']);
    }

    public function test_booking_creates_code_and_server_side_price_for_authenticated_patient(): void
    {
        $deal = $this->deal();
        $request = Request::create('/', 'POST', ['patient_id' => 2, 'price_after' => 1]);
        $controller = $this->controller(User::find(1));
        $service = app(DealTakeService::class);
        $response = $controller->book($request, $deal->id, $service);
        $this->assertEquals(201, $response->getStatusCode());
        $data = $response->getData()->data;
        $this->assertMatchesRegularExpression('/^DL-[A-Z0-9]{8}$/', $data->generated_code);
        $this->assertEquals('599.00', $data->price_after);
        $this->assertEquals('active', $data->status);
        $this->assertEquals(1, PatientDeal::first()->patient_id);
        $this->assertFalse(PatientDeal::first()->used);
        $this->assertEquals(0, $deal->fresh()->number_of_uses);
        $duplicate = $controller->book($request, $deal->id, $service);
        $this->assertEquals(422, $duplicate->getStatusCode());
        $this->assertEquals(1, PatientDeal::count());
        $other = $this->controller(User::find(2))->book($request, $deal->id, $service);
        $this->assertEquals(201, $other->getStatusCode());
        $this->assertNotEquals($data->generated_code, $other->getData()->data->generated_code);
    }

    public function test_booking_rejects_unavailable_deals_and_missing_auth_without_writes(): void
    {
        $service = app(DealTakeService::class);
        $request = Request::create('/', 'POST');
        $this->assertEquals(403, $this->controller()->book($request, 1, $service)->getData()->status);
        foreach ([['status' => 'not_active'], ['expiration_date' => today()->subDay()],
            ['maximum_number_of_usage' => 1, 'number_of_uses' => 1]] as $attributes) {
            $deal = $this->deal($attributes);
            $result = $this->controller(User::find(1))->book($request, $deal->id, $service);
            $this->assertEquals(422, $result->getStatusCode());
        }
        $this->assertEquals(0, PatientDeal::count());
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        parent::tearDown();
    }
}
