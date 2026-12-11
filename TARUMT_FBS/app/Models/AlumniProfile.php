<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlumniProfile extends Model
{
    protected $primaryKey = 'member_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'member_id',
        'graduation_year',
        'former_programme',
        'alumni_id',
        'verified_at',
        'verified_by',
        'rejected_at',
        'rejected_by',
        'review_reason',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function reviewStatus(): string
    {
        if ($this->verified_at !== null) {
            return 'verified';
        }

        return $this->rejected_at !== null ? 'rejected' : 'pending';
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id', 'user_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'verified_by', 'user_id');
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'rejected_by', 'user_id');
    }
}
