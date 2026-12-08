<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminPanel\DepartmentEmployeesController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DepartmentEmployeeUpdateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            $table->string('phone')->unique();
            $table->string('email')->nullable()->unique();
            $table->string('name');
            $table->string('slug');
            $table->string('slug_en');
            $table->integer('app_type')->default(2);
            $table->timestamps();
        });
        Schema::create('clinic_specialists', function (Blueprint $table) {
            $table->id();
            $table->integer('clinic_id');
            $table->integer('specialty_id');
            $table->integer('type');
        });
        foreach ([1, 2] as $id) {
            DB::table('clinics')->insert([
                'id' => $id, 'name' => 'Employee '.$id,
                'slug' => 'employee-'.$id, 'slug_en' => 'employee-'.$id,
                'phone' => '96655006624'.$id, 'email' => 'employee'.$id.'@example.com',
            ]);
        }
    }

    public function test_duplicate_contact_details_are_rejected_before_any_update(): void
    {
        foreach (['phone' => '966550066242', 'email' => 'employee2@example.com'] as $field => $value) {
            try {
                $this->updateEmployee([$field => $value, 'name' => 'Changed']);
                $this->fail('Expected a validation error for '.$field);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey($field, $exception->errors());
            }
            $this->assertSame('Employee 1', DB::table('clinics')->where('id', 1)->value('name'));
        }
    }

    public function test_employee_can_keep_their_own_contact_details(): void
    {
        Auth::shouldReceive('user')->andReturn((object) ['app_type' => 2]);
        $this->updateEmployee(['phone' => '966550066241', 'email' => 'employee1@example.com', 'name' => 'Updated']);
        $this->assertSame('Updated', DB::table('clinics')->where('id', 1)->value('name'));
    }

    public function test_employee_can_change_to_unused_contact_details(): void
    {
        Auth::shouldReceive('user')->andReturn((object) ['app_type' => 2]);
        $this->updateEmployee(['phone' => '966550066249', 'email' => 'unused@example.com']);
        $this->assertSame('966550066249', DB::table('clinics')->where('id', 1)->value('phone'));
    }

    private function updateEmployee(array $data)
    {
        return app(DepartmentEmployeesController::class)->update_department_employee(
            1, Request::create('/admin/update-department-employee/1', 'POST', $data)
        );
    }
}
