<?php

namespace Tests\Feature;

use App\Http\Controllers\API\User\Clinics\DoctorsController;
use App\Http\Requests\UserApp\DoctorAppointment;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DoctorAppointmentShiftsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Carbon::setTestNow(Carbon::parse('2026-11-07'));
        Schema::create('shift_employees', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('employee_id');
            $table->integer('day_id')->nullable();
            $table->date('dateA')->nullable();
            $table->integer('status');
            $table->integer('shift_id')->nullable();
        });
        Schema::create('permissions_requests', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('permission_owner');
            $table->date('dateA');
            $table->integer('status');
        });
        Schema::create('days', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name_en');
        });
        Schema::create('shifts', function (Blueprint $table) {
            $table->increments('id');
            $table->time('time_from');
            $table->time('time_to');
        });
        Schema::create('doctor_conditions', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('doctor_id');
            $table->integer('number_patients');
        });
        Schema::create('reservations', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('doctor_id');
            $table->integer('status_id');
            $table->date('date');
            $table->string('appointment');
            $table->date('schedule_consultation_date')->nullable();
            $table->string('schedule_consultation_time')->nullable();
        });
        DB::table('days')->insert(['id' => 2, 'name_en' => 'Sunday']);
        DB::table('doctor_conditions')->insert(['doctor_id' => 30, 'number_patients' => 45]);
        DB::table('shifts')->insert([
            ['id' => 1, 'time_from' => '09:00:00', 'time_to' => '12:00:00'],
            ['id' => 2, 'time_from' => '17:00:00', 'time_to' => '22:00:00'],
        ]);
        // Insert evening first to verify chronological ordering independently of IDs.
        foreach ([2, 1, 1] as $shiftId) {
            DB::table('shift_employees')->insert([
                'employee_id' => 30, 'day_id' => 2, 'status' => 1, 'shift_id' => $shiftId,
            ]);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        DB::disconnect('sqlite');
        parent::tearDown();
    }

    public function test_all_shifts_are_combined_without_duplicates_or_slots_in_the_break(): void
    {
        DB::table('reservations')->insert([
            'doctor_id' => 30, 'status_id' => 1, 'date' => '2026-11-08',
            'appointment' => '5:00 PM - 5:45 PM',
        ]);
        $slots = $this->slots();
        $this->assertSame([
            '09:00', '09:45', '10:30', '11:15',
            '17:00', '17:45', '18:30', '19:15', '20:00', '20:45',
        ], array_column($slots, 'start_time'));
        $this->assertSame(2, $slots[4]['status']);
        $this->assertSame(1, $slots[5]['status']);
    }

    public function test_disabled_shifts_and_other_doctors_shifts_are_excluded(): void
    {
        DB::table('shift_employees')->where('shift_id', 2)->update(['status' => 0]);
        DB::table('shift_employees')->insert([
            'employee_id' => 31, 'day_id' => 2, 'status' => 1, 'shift_id' => 2,
        ]);
        $this->assertCount(4, $this->slots());
    }

    public function test_holiday_and_missing_workday_return_no_slots(): void
    {
        $this->assertSame([], $this->slots('2026-11-09'));
        DB::table('shift_employees')->insert([
            'employee_id' => 30, 'dateA' => '2026-11-08', 'status' => 0,
        ]);
        $this->assertSame([], $this->slots());
    }

    private function slots(string $date = '2026-11-08'): array
    {
        $controller = (new \ReflectionClass(DoctorsController::class))->newInstanceWithoutConstructor();
        $request = DoctorAppointment::create('/', 'GET', ['id' => 30, 'date' => $date]);
        $result = $controller->get_date_appointments($request)->getData(true);
        $this->assertSame(200, $result['status']);
        return $result['data']['data'];
    }
}
