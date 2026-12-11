<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    protected $fillable = [
        'payment_id',
        'payment_share_id',
        'request_id',
        'amount',
        'reason',
        'status',
        'reviewed_by',
        'requested_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'requested_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function paymentShare(): BelongsTo
    {
        return $this->belongsTo(PaymentShare::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by', 'user_id');
    }
}
