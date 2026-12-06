<?php

namespace Tests\Feature;

use App\Http\Controllers\API\User\Clinics\DoctorsController;
use App\Http\Requests\UserApp\DoctorAppointment;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DoctorAppointmentHolidayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Carbon::setTestNow(Carbon::parse('2026-10-15'));

        Schema::create('shift_employees', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('employee_id');
            $table->integer('day_id')->nullable();
            $table->date('dateA')->nullable();
            $table->integer('status');
        });
        Schema::create('permissions_requests', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('permission_owner');
            $table->date('dateA');
            $table->integer('status');
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        DB::disconnect('sqlite');
        parent::tearDown();
    }

    public function test_holidays_are_returned_without_a_workday_and_do_not_duplicate_workdays(): void
    {
        DB::table('shift_employees')->insert([
            ['employee_id' => 30, 'day_id' => 6, 'dateA' => null, 'status' => 1],
            ['employee_id' => 30, 'day_id' => 5, 'dateA' => null, 'status' => 1],
            ['employee_id' => 30, 'day_id' => null, 'dateA' => '2026-10-16', 'status' => 0],
            ['employee_id' => 30, 'day_id' => null, 'dateA' => '2026-10-21', 'status' => 0],
            ['employee_id' => 30, 'day_id' => null, 'dateA' => '2026-10-28', 'status' => 0],
            ['employee_id' => 30, 'day_id' => null, 'dateA' => '2026-11-01', 'status' => 0],
            ['employee_id' => 30, 'day_id' => null, 'dateA' => '2025-10-01', 'status' => 0],
            ['employee_id' => 31, 'day_id' => null, 'dateA' => '2026-10-17', 'status' => 0],
        ]);

        $result = $this->appointments();

        $this->assertSame(200, $result['status']);
        $this->assertSame(['2026-10-15', '2026-10-16', '2026-10-21', '2026-10-28'], array_column($result['data'], 'dateA'));
        $this->assertSame([1, 0, 0, 0], array_column($result['data'], 'status'));
        $this->assertSame([6, 7, 5, 5], array_column($result['data'], 'day_id'));
    }

    public function test_holiday_is_returned_when_doctor_has_no_working_shifts(): void
    {
        DB::table('shift_employees')->insert([
            'employee_id' => 30, 'day_id' => null, 'dateA' => '2026-10-21', 'status' => 0,
        ]);

        $result = $this->appointments();

        $this->assertCount(1, $result['data']);
        $this->assertSame('2026-10-21', $result['data'][0]['dateA']);
        $this->assertSame(0, $result['data'][0]['status']);
    }

    private function appointments(): array
    {
        $controller = (new \ReflectionClass(DoctorsController::class))->newInstanceWithoutConstructor();
        $request = DoctorAppointment::create('/', 'GET', ['id' => 30, 'month' => 10]);

        return $controller->doctor_appointments($request)->getData(true);
    }
}
