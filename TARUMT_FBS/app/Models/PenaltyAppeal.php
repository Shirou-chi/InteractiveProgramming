<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Models;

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

    public function penalty(): BelongsTo
    {
        return $this->belongsTo(Penalty::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by', 'user_id');
    }
}
