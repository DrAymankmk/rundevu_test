<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class UpdateDoctorDegreesFixedTitles extends Migration
{
    public function up()
    {
        // Hide "Professor" instead of deleting it, so doctors already linked to it keep a valid degree_id.
        DB::table('doctor_degrees')->where('name_en', 'Professor')->update(['status' => 0, 'updated_at' => now()]);

        DB::table('doctor_degrees')->where('name_ar', 'طبيب عام')->update(['name_en' => 'General Practitioner', 'updated_at' => now()]);

        foreach ([['name_en' => 'Specialist', 'name_ar' => 'اخصائي'], ['name_en' => 'Consultant', 'name_ar' => 'استشاري']] as $degree) {
            DB::table('doctor_degrees')->updateOrInsert(
                ['name_en' => $degree['name_en']],
                ['name_ar' => $degree['name_ar'], 'type' => 1, 'status' => 1, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    public function down()
    {
        DB::table('doctor_degrees')->whereIn('name_en', ['Specialist', 'Consultant'])->update(['status' => 0]);
        DB::table('doctor_degrees')->where('name_en', 'Professor')->update(['status' => 1]);
    }
}
