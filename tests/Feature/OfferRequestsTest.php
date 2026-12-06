<?php

namespace Tests\Feature;

use App\Http\Controllers\API\User\OfferRequestsController;
use App\Models\ClinicOfferRequest;
use App\Repositories\App\UserRepository;
use App\Services\UltraMsgService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OfferRequestsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('clinics', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('phone');
            $table->string('communication_officer_phone')->nullable();
        });
        Schema::create('clinic_offers', function (Blueprint $table) {
            $table->id(); $table->integer('clinic_id'); $table->integer('status')->default(1);
            $table->string('title_ar'); $table->string('title_en')->nullable();
            $table->date('start_date')->nullable(); $table->date('end_date')->nullable(); $table->softDeletes();
        });
        (require database_path('migrations/2026_11_24_000001_create_clinic_offer_requests_table.php'))->up();
        DB::table('clinics')->insert(['id' => 1, 'name' => 'Clinic', 'phone' => '201000000000']);
        DB::table('clinic_offers')->insert(['id' => 1, 'clinic_id' => 1, 'title_ar' => 'Offer']);
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        parent::tearDown();
    }

    private function submit(bool $authenticated = true, bool $fails = false, bool $available = true)
    {
        $request = Request::create('/api/user/offers/1/request', 'POST');
        $users = \Mockery::mock(UserRepository::class);
        $sender = \Mockery::mock(UltraMsgService::class);
        if ($authenticated) {
            $request->headers->set('Authorization', 'Bearer test-token');
            $users->shouldReceive('checkJwtAuth')->once()->andReturn((object) ['id' => 9, 'name' => 'Patient', 'phone' => '201111111111']);
            if (!$available) {
                $sender->shouldNotReceive('sendMessage');
            } elseif ($fails) {
                $sender->shouldReceive('sendMessage')->once()->andThrow(new \RuntimeException('Unavailable'));
            } else {
                $sender->shouldReceive('sendMessage')->once()->with('201000000000', \Mockery::on(function ($message) {
                    return strpos($message, 'Patient') !== false && strpos($message, 'Offer') !== false;
                }))->andReturn(['sent' => 'true']);
            }
        }
        return (new OfferRequestsController())->store($request, 1, $users, $sender);
    }

    public function test_request_is_saved_and_notification_sent(): void
    {
        $this->assertSame(201, $this->submit()->status());
        $this->assertDatabaseHas('clinic_offer_requests', ['clinic_id' => 1, 'user_id' => 9, 'whatsapp_status' => 'sent']);
    }

    public function test_notification_failure_does_not_lose_request(): void
    {
        $this->assertSame(201, $this->submit(true, true)->status());
        $this->assertDatabaseHas('clinic_offer_requests', ['whatsapp_status' => 'failed']);
    }

    public function test_missing_token_cannot_create_request(): void
    {
        $this->assertSame(401, $this->submit(false)->status());
        $this->assertSame(0, ClinicOfferRequest::count());
    }

    public function test_expired_offer_cannot_be_requested(): void
    {
        DB::table('clinic_offers')->where('id', 1)->update(['end_date' => today()->subDay()]);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->submit(true, false, false);
    }

    public function test_clinic_only_sees_its_own_requests(): void
    {
        $this->submit();
        \Illuminate\Support\Facades\Auth::shouldReceive('user')->andReturn(new \App\Models\Clinic(['id' => 2, 'app_type' => 7]));
        $view = (new \App\Http\Controllers\AdminPanel\OfferRequestsController())->index();
        $this->assertSame(0, $view->getData()['requests']->total());
    }

    public function test_clinic_management_accounts_see_parent_clinic_requests(): void
    {
        $this->submit();
        foreach ([1, 11] as $type) {
            $user = new \App\Models\Clinic(['app_type' => $type, 'parent_id' => 1]);
            \Illuminate\Support\Facades\Auth::shouldReceive('user')->andReturn($user);
            $view = (new \App\Http\Controllers\AdminPanel\OfferRequestsController())->index();
            $this->assertSame(1, $view->getData()['requests']->total());
        }
    }

    public function test_unrelated_account_type_cannot_view_requests(): void
    {
        \Illuminate\Support\Facades\Auth::shouldReceive('user')->andReturn(new \App\Models\Clinic(['app_type' => 4, 'parent_id' => 1]));
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        (new \App\Http\Controllers\AdminPanel\OfferRequestsController())->index();
    }
}
