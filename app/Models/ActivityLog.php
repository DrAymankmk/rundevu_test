<?php

namespace App\Models;

use App\Support\ActivityLogPresenter;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'org_id',
        'actor_id',
        'actor_app_type',
        'actor_name',
        'actor_role',
        'action',
        'module',
        'description',
        'subject_type',
        'subject_id',
        'properties',
        'ip',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'properties' => 'array',
        'created_at' => 'datetime',
        'actor_app_type' => 'integer',
        'org_id' => 'integer',
        'actor_id' => 'integer',
        'subject_id' => 'integer',
    ];

    public function actor()
    {
        return $this->belongsTo(Clinic::class, 'actor_id');
    }

    public function organization()
    {
        return $this->belongsTo(Clinic::class, 'org_id');
    }

    public function scopeForOrg($query, ?int $orgId)
    {
        return $query->where('org_id', $orgId);
    }

    public function getModuleLabelAttribute(): string
    {
        return ActivityLogPresenter::moduleLabel($this->module);
    }

    public function getReadableDescriptionAttribute(): string
    {
        return ActivityLogPresenter::description($this);
    }

    public function getVerbLabelAttribute(): string
    {
        return ActivityLogPresenter::verbLabel(
            ActivityLogPresenter::verbFromAction((string) $this->action)
        );
    }
}
