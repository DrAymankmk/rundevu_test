<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    use HasFactory;

    protected $fillable = [
        'name',
        'guard_name',
        'permission',
        'name_en',
        'name_ar',
        'flag',
        'status',
        'parent_id',
        'type',
    ];

    protected $attributes = [
        'guard_name' => 'web',
        'status' => 1,
        'flag' => 1,
        'type' => 'admin',
    ];

    public function child()
    {
        return $this->hasMany(self::class, 'parent_id')
            ->where('status', 1)
            ->orderBy('id');
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function getDisplayNameAttribute()
    {
        $locale = app()->getLocale();

        if ($locale === 'ar') {
            return $this->name_ar ?: ($this->name_en ?: $this->name);
        }

        return $this->name_en ?: ($this->name_ar ?: $this->name);
    }
}
