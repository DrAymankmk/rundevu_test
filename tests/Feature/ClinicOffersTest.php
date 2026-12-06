<?php

namespace Tests\Feature;

use App\Http\Controllers\API\User\Clinics\ClinicsController;
use App\Http\Controllers\API\User\OffersController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClinicOffersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('Clinic');
            $table->string('name_en')->nullable();
            $table->string('image')->nullable();
            $table->integer('app_type')->default(1);
            $table->integer('parent_id')->nullable();
        });
        Schema::create('specialties', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar')->default('Specialty');
            $table->string('name_en')->default('Specialty EN');
            $table->string('icon')->nullable();
            $table->string('image')->nullable();
            $table->integer('status')->default(1);
            $table->softDeletes();
        });
        Schema::create('clinic_offers', function (Blueprint $table) {
            $table->id();
            $table->integer('clinic_id')->default(1);
            $table->integer('specialty_id')->default(1);
            $table->string('title_ar')->default('Offer');
            $table->string('title_en')->default('Offer EN');
            $table->string('image')->nullable();
            $table->integer('discount')->default(20);
            $table->integer('status')->default(1);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->softDeletes();
        });
        DB::table('clinics')->insert([['id' => 1], ['id' => 2]]);
        DB::table('specialties')->insert([['id' => 1], ['id' => 2], ['id' => 3]]);
        DB::table('clinic_offers')->insert([
            ['id' => 1, 'clinic_id' => 1, 'specialty_id' => 1],
            ['id' => 2, 'clinic_id' => 1, 'specialty_id' => 2],
            ['id' => 3, 'clinic_id' => 2, 'specialty_id' => 2],
        ]);
        DB::table('clinic_offers')->insert(['specialty_id' => 3, 'end_date' => today()->subDay()]);
        DB::table('clinic_offers')->insert(['specialty_id' => 3, 'start_date' => today()->addDay()]);
        DB::table('clinic_offers')->insert(['specialty_id' => 3, 'status' => 0]);
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        parent::tearDown();
    }

    public function test_all_current_offers_and_specialty_tabs_are_returned(): void
    {
        $data = $this->offers();
        $this->assertCount(3, $data->data);
        $this->assertEquals([1, 2], array_column($data->specialties, 'id'));
    }

    public function test_specialty_filter_keeps_all_tabs_and_does_not_fall_back(): void
    {
        $data = $this->offers(['specialist_id' => 1]);
        $this->assertCount(1, $data->data);
        $this->assertEquals([1, 2], array_column($data->specialties, 'id'));
        $this->assertCount(0, $this->offers(['specialist_id' => 3])->data);
    }

    public function test_clinic_link_returns_only_that_clinics_current_offers(): void
    {
        $controller = (new \ReflectionClass(ClinicsController::class))->newInstanceWithoutConstructor();
        $data = $controller->offers(Request::create('/api/user/clinic-offers', 'GET', ['id' => 1]))->getData()->data;
        $this->assertCount(2, $data->data);
        $this->assertEquals([1, 1], array_column($data->data, 'clinic_id'));
        $this->assertFalse(property_exists($data, 'specialties'));
    }

    public function test_offers_are_sorted_by_discount_then_newest(): void
    {
        DB::table('clinic_offers')->where('id', 1)->update(['discount' => 50]);
        $this->assertEquals([1, 3, 2], array_column($this->offers()->data, 'id'));
        $controller = (new \ReflectionClass(ClinicsController::class))->newInstanceWithoutConstructor();
        $data = $controller->offers(Request::create('/api/user/clinic-offers', 'GET', ['id' => 1]))->getData()->data;
        $this->assertEquals([1, 2], array_column($data->data, 'id'));
    }

    public function test_home_offers_and_fallback_are_sorted_by_discount(): void
    {
        DB::table('clinic_offers')->where('id', 2)->update(['discount' => 50]);
        $controller = (new \ReflectionClass(ClinicsController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(ClinicsController::class, 'offersList');
        $method->setAccessible(true);
        foreach ([[], ['specialist_id' => 999]] as $parameters) {
            $data = $method->invoke($controller, Request::create('/api/user/clinics', 'GET', $parameters));
            $this->assertEquals([2, 3], array_column($data, 'id'));
        }
    }

    private function offers(array $parameters = []): object
    {
        $controller = new OffersController();
        $request = Request::create('/api/user/offers', 'GET', $parameters);
        $request->headers->set('lang', 'en');
        return $controller->index($request)->getData()->data;
    }
}
