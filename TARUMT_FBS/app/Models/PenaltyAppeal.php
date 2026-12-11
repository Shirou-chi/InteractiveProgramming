<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenaltyAppeal extends Model
{
    protected $fillable = [
        'penalty_id',
        'explanation',
        'status',
        'reviewed_by',
    ];

    public function scopeWaiting(Builder $query): Builder
    {
        return $query->where('status', 'pending')->whereHas('penalty', function (Builder $penalty): void {
            $penalty->where(function (Builder $penalty): void {
                $penalty->where('type', '!=', 'ban')
                    ->orWhereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            });
        });
    }

    public function penalty(): BelongsTo
    {
        return $this->belongsTo(Penalty::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by', 'user_id');
    }
}
