<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $this->rename('Clinic Offers', 'clinic offers', 'عروض العياده');
    }

    public function down()
    {
        $this->rename('Offers', 'offers', 'العروض');
    }

    /**
     * Updates labels only; role assignments are left untouched.
     */
    private function rename(string $groupEn, string $en, string $ar): void
    {
        $labels = [
            'group.offers' => [$groupEn, $ar],
            'offers.view' => ["View {$en}", "عرض {$ar}"],
            'offers.create' => ["Create {$en}", "إضافة {$ar}"],
            'offers.update' => ["Update {$en}", "تعديل {$ar}"],
            'offers.delete' => ["Delete {$en}", "حذف {$ar}"],
        ];

        foreach ($labels as $name => [$nameEn, $nameAr]) {
            DB::table(config('permission.table_names.permissions', 'permissions'))
                ->where('name', $name)
                ->update(['name_en' => $nameEn, 'name_ar' => $nameAr]);
        }
    }
};
