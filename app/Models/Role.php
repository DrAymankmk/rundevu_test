<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_ar',
        'guard_name',
        'status',
        'clinic_id',
        'app_type',
        'is_system',
    ];

    protected $attributes = [
        'guard_name' => 'web',
        'status' => 1,
        'is_system' => 0,
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'status' => 'integer',
        'clinic_id' => 'integer',
        'app_type' => 'integer',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class, 'clinic_id');
    }

    public function scopeGlobal($query)
    {
        return $query->whereNull('clinic_id');
    }

    public function scopeForClinic($query, int $clinicId)
    {
        return $query->where(function ($q) use ($clinicId) {
            $q->whereNull('clinic_id')->orWhere('clinic_id', $clinicId);
        });
    }

    public function scopeClinicOwned($query, int $clinicId)
    {
        return $query->where('clinic_id', $clinicId);
    }

    public function scopeForAppType($query, int $appType)
    {
        return $query->where('app_type', $appType);
    }

    /**
     * System + clinic-owned roles assignable to staff of a given app_type.
     * Uses catalog aliases (e.g. lab legacy ↔ lab) for compatible role.app_type values.
     */
    public function scopeAssignableToStaff($query, int $clinicId, int $appType)
    {
        $types = \App\Support\PermissionCatalog::compatibleRoleAppTypes($appType);

        return $query->where('status', 1)
            ->where('name', '!=', 'super_admin')
            ->whereIn('app_type', $types)
            ->where(function ($q) use ($clinicId) {
                $q->where(function ($q2) {
                    $q2->whereNull('clinic_id')->where('is_system', 1);
                })->orWhere('clinic_id', $clinicId);
            });
    }

    public function getDisplayNameAttribute(): string
    {
        $locale = app()->getLocale();
        if ($locale === 'ar' && $this->name_ar) {
            return (string) $this->name_ar;
        }

        return (string) $this->name;
    }

    public function isEditableByClinic(): bool
    {
        return ! $this->is_system && $this->clinic_id !== null;
    }
}
