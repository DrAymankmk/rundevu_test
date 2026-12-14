<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddSpatieNameToPermissionsTable extends Migration
{
    public function up()
    {
        if (! Schema::hasColumn('permissions', 'name')) {
            Schema::table('permissions', function (Blueprint $table) {
                $table->string('name')->nullable()->after('id');
            });
        }

        $rows = DB::table('permissions')->select('id', 'permission', 'name')->get();
        foreach ($rows as $row) {
            if (! empty($row->name)) {
                continue;
            }

            $slug = $row->permission;
            if (! is_string($slug) || $slug === '') {
                $slug = 'permission_' . $row->id;
            }

            $slug = preg_replace('/\s+/u', '_', trim($slug));

            DB::table('permissions')->where('id', $row->id)->update([
                'name' => $slug,
                'guard_name' => 'web',
            ]);
        }

        DB::table('permissions')
            ->where(function ($q) {
                $q->whereNull('guard_name')->orWhere('guard_name', '');
            })
            ->update(['guard_name' => 'web']);

        $duplicates = DB::table('permissions')
            ->select('name', 'guard_name', DB::raw('COUNT(*) as c'))
            ->whereNotNull('name')
            ->groupBy('name', 'guard_name')
            ->having('c', '>', 1)
            ->get();

        foreach ($duplicates as $dup) {
            $ids = DB::table('permissions')
                ->where('name', $dup->name)
                ->where('guard_name', $dup->guard_name)
                ->orderBy('id')
                ->pluck('id');

            foreach ($ids->slice(1) as $id) {
                DB::table('permissions')->where('id', $id)->update([
                    'name' => $dup->name . '_legacy_' . $id,
                ]);
            }
        }

        // Fill any remaining null names before unique index.
        DB::table('permissions')->whereNull('name')->update([
            'name' => DB::raw("CONCAT('permission_', id)"),
            'guard_name' => 'web',
        ]);

        try {
            Schema::table('permissions', function (Blueprint $table) {
                $table->unique(['name', 'guard_name'], 'permissions_name_guard_name_unique');
            });
        } catch (\Throwable $e) {
            // Index may already exist.
        }
    }

    public function down()
    {
        try {
            Schema::table('permissions', function (Blueprint $table) {
                $table->dropUnique('permissions_name_guard_name_unique');
            });
        } catch (\Throwable $e) {
            // ignore
        }

        if (Schema::hasColumn('permissions', 'name')) {
            Schema::table('permissions', function (Blueprint $table) {
                $table->dropColumn('name');
            });
        }
    }
}
