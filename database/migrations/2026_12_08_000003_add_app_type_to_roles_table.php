<?php

use App\Support\AppType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddAppTypeToRolesTable extends Migration
{
    public function up()
    {
        Schema::table('roles', function (Blueprint $table) {
            if (! Schema::hasColumn('roles', 'app_type')) {
                $table->unsignedTinyInteger('app_type')->nullable()->after('clinic_id')->index();
            }
        });

        $map = [
            'super_admin' => AppType::PLATFORM_ADMIN,
            'clinic_owner' => AppType::CLINIC,
            'clinic_admin' => AppType::CLINIC_ADMIN,
            'branch_manager' => AppType::BRANCH,
            'receptionist' => AppType::RECEPTION,
            'doctor' => AppType::DOCTOR,
            'pharmacist' => AppType::PHARMACY,
            'lab_tech' => AppType::LAB,
            'radiology_tech' => AppType::RAYS,
            'nurse' => AppType::NURSING,
            'accountant' => AppType::ACCOUNTING,
            'insurance_officer' => AppType::INSURANCE,
            'employee' => AppType::EMPLOYEE,
            'accounting' => AppType::ACCOUNTING,
        ];

        foreach ($map as $name => $appType) {
            DB::table('roles')->where('name', $name)->update(['app_type' => $appType]);
        }

        // Older clinic-owned custom roles may lack app_type; default to clinic admin
        // so permission editing works until an admin picks the correct audience.
        if (Schema::hasColumn('roles', 'app_type')) {
            DB::table('roles')
                ->whereNotNull('clinic_id')
                ->whereNull('app_type')
                ->update(['app_type' => AppType::CLINIC_ADMIN]);
        }
    }

    public function down()
    {
        Schema::table('roles', function (Blueprint $table) {
            if (Schema::hasColumn('roles', 'app_type')) {
                $table->dropColumn('app_type');
            }
        });
    }
}
