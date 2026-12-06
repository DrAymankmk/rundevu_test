<?php

namespace Tests\Feature;

use App\Http\Controllers\API\User\Clinics\ClinicsController;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HomeLoyaltyCouponsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Carbon::setTestNow(Carbon::parse('2026-10-28 14:00:00'));

        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            foreach (['name', 'name_en', 'image', 'phone', 'lat', 'lng', 'address', 'address_en', 'password', 'jwt_token'] as $field) {
                $table->string($field)->nullable();
            }
            $table->integer('app_type')->default(1);
            $table->integer('status')->default(1);
        });
        Schema::create('loyalty_reward_coupons', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->default(1);
            foreach (['service_name_ar', 'service_name_en', 'details_ar', 'details_en', 'branch_ids'] as $field) {
                $table->text($field)->nullable();
            }
            $table->decimal('price_before_discount')->default(100);
            $table->string('discount_type')->default('percentage');
            $table->decimal('discount_value')->default(20);
            $table->decimal('price_after_discount')->default(80);
            $table->integer('usage_limit')->default(3);
            $table->date('expires_at')->default('2026-10-28');
            $table->boolean('show_on_mobile_home')->default(true);
            $table->integer('status')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('loyalty_coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('coupon_id');
            $table->string('status');
        });
        Schema::create('points_exchanges', function (Blueprint $table) {
            $table->id();
            $table->integer('points');
            $table->decimal('price');
            $table->boolean('status');
        });
        DB::table('clinics')->insert([
            'id' => 1, 'name' => 'Clinic', 'name_en' => 'Clinic EN',
            'phone' => '0501234567', 'lat' => '24.7', 'lng' => '46.6',
            'address' => 'Clinic address', 'password' => 'private', 'jwt_token' => 'private',
        ]);
        DB::table('points_exchanges')->insert(['points' => 100, 'price' => 10, 'status' => 1]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        DB::disconnect('sqlite');
        parent::tearDown();
    }

    public function test_only_home_enabled_active_unexpired_coupons_with_active_clinics_are_returned(): void
    {
        $id = DB::table('loyalty_reward_coupons')->insertGetId(['service_name_ar' => 'Service', 'branch_ids' => '[1]']);
        foreach ([
            ['show_on_mobile_home' => false], ['status' => 0],
            ['expires_at' => '2026-10-27'], ['deleted_at' => now()], ['clinic_id' => 999],
        ] as $attributes) {
            DB::table('loyalty_reward_coupons')->insert($attributes);
        }
        DB::table('clinics')->insert(['id' => 2, 'status' => 0]);
        DB::table('loyalty_reward_coupons')->insert(['clinic_id' => 2]);
        foreach (['pending', 'used', 'cancelled'] as $status) {
            DB::table('loyalty_coupon_redemptions')->insert(['coupon_id' => $id, 'status' => $status]);
        }

        $coupons = $this->homeCoupons();

        $this->assertCount(1, $coupons);
        $coupon = $coupons[0];
        $this->assertSame($id, $coupon['id']);
        $this->assertSame('Service', $coupon['service_name_ar']);
        $this->assertSame('100.00', $coupon['price_before_discount']);
        $this->assertSame('80.00', $coupon['price_after_discount']);
        $this->assertSame(200, $coupon['points_required']);
        $this->assertSame(2, $coupon['usage_count']);
        $this->assertSame(1, $coupon['remaining_usage']);
        $this->assertSame([1], $coupon['branch_ids']);
        $this->assertSame('2026-10-28', $coupon['expires_at']);
        $this->assertSame('Clinic EN', $coupon['clinic']['name_en']);
        $this->assertSame('0501234567', $coupon['clinic']['phone']);
        $this->assertSame('24.7', $coupon['clinic']['lat']);
        $this->assertSame('46.6', $coupon['clinic']['lng']);
        $this->assertArrayNotHasKey('jwt_token', $coupon['clinic']);
        $this->assertArrayNotHasKey('password', $coupon['clinic']);
    }

    public function test_home_preview_returns_latest_ten_coupons_including_labs(): void
    {
        DB::table('clinics')->where('id', 1)->update(['app_type' => 4]);
        for ($id = 1; $id <= 12; $id++) {
            DB::table('loyalty_reward_coupons')->insert(['id' => $id]);
        }
        $coupons = $this->homeCoupons();
        $this->assertSame(range(12, 3), array_column($coupons, 'id'));
        $this->assertSame(4, $coupons[0]['clinic']['app_type']);
    }

    public function test_empty_preview_and_missing_exchange_are_supported(): void
    {
        $this->assertSame([], $this->homeCoupons());
        DB::table('points_exchanges')->delete();
        DB::table('loyalty_reward_coupons')->insert(['usage_limit' => 0]);
        $coupon = $this->homeCoupons()[0];
        $this->assertSame(0, $coupon['points_required']);
        $this->assertNull($coupon['remaining_usage']);
    }

    private function homeCoupons(): array
    {
        $reflection = new \ReflectionClass(ClinicsController::class);
        $controller = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('homeCouponsList');
        $method->setAccessible(true);

        return $method->invoke($controller, Request::create('/api/user/clinics'));
    }
}
