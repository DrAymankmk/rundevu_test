<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddClinicScopeToRolesTable extends Migration
{
    public function up()
    {
        Schema::table('roles', function (Blueprint $table) {
            if (! Schema::hasColumn('roles', 'clinic_id')) {
                $table->unsignedBigInteger('clinic_id')->nullable()->after('guard_name')->index();
            }
            if (! Schema::hasColumn('roles', 'is_system')) {
                $table->tinyInteger('is_system')->default(0)->after('status');
            }
        });

        // Mark seeded/global system role names as system roles.
        $system = [
            'super_admin', 'clinic_owner', 'clinic_admin', 'branch_manager',
            'receptionist', 'doctor', 'pharmacist', 'lab_tech', 'radiology_tech',
            'nurse', 'accountant', 'insurance_officer', 'employee', 'accounting',
        ];
        DB::table('roles')->whereIn('name', $system)->update(['is_system' => 1, 'clinic_id' => null]);
    }

    public function down()
    {
        Schema::table('roles', function (Blueprint $table) {
            if (Schema::hasColumn('roles', 'clinic_id')) {
                $table->dropColumn('clinic_id');
            }
            if (Schema::hasColumn('roles', 'is_system')) {
                $table->dropColumn('is_system');
            }
        });
    }
}
