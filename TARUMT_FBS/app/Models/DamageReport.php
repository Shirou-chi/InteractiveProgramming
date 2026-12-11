<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DamageReport extends Model
{
    const OPEN = 'open';

    const ASSIGNED = 'assigned';

    const RESOLVED = 'resolved';

    const DISMISSED = 'dismissed';

    const STATUSES = [self::OPEN, self::ASSIGNED, self::RESOLVED, self::DISMISSED];

    const BADGES = [
        self::OPEN => ['danger', 'Pending review'],
        self::ASSIGNED => ['warning', 'Under repair'],
        self::RESOLVED => ['success', 'Resolved'],
        self::DISMISSED => ['neutral', 'Dismissed'],
    ];

    protected $fillable = [
        'unit_id',
        'reported_by',
        'assigned_to',
        'description',
        'status',
        'photo',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'reported_by', 'user_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_to', 'user_id');
    }

    public function closures(): HasMany
    {
        return $this->hasMany(Closure::class);
    }

    public function code(): string
    {
        return 'DR-' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }
}
