<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffProfile extends Model
{
    protected $primaryKey = 'member_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'member_id',
        'staff_id',
        'department',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id', 'user_id');
    }
}
