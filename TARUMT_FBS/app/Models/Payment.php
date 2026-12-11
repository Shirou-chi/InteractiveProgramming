<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    protected $fillable = [
        'booking_id',
        'amount',
        'status',
        'penalty_id',
        'promo_code_id',
        'type',
        'method',
        'card_last4',
        'reference',
        'receipt_no',
        'subtotal',
        'sst',
        'fee',
        'discount',
        'due_at',
        'paid_at',
        'last_reminded_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'sst' => 'decimal:2',
            'fee' => 'decimal:2',
            'discount' => 'decimal:2',
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
            'last_reminded_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function rentalItems(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function penalty(): BelongsTo
    {
        return $this->belongsTo(Penalty::class);
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(PaymentShare::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function isPartlyPaid()
    {
        return $this->status === 'pending' && $this->shares()->where('status', 'paid')->exists();
    }

    public function hasRejectedRequest()
    {
        return $this->refunds->where('status', 'rejected')->contains(fn ($refund) => ! str_starts_with($refund->reason, 'Automatic:'));
    }

    public function typeLabel()
    {
        if ($this->shares->isNotEmpty()) {
            return 'Split';
        }

        return $this->type === 'equipment' ? 'Equipment rental' : ucfirst($this->type);
    }

    public function methodLabel()
    {
        if ($this->method === 'card' && $this->card_last4) {
            return '**** ' . $this->card_last4;
        } elseif ($this->method === 'fpx') {
            return 'FPX';
        } elseif ($this->method === 'grabpay') {
            return 'GrabPay';
        } elseif ($this->method === 'split' || $this->shares->isNotEmpty()) {
            return 'Split (' . $this->shares->where('status', '!=', 'expired')->count() . ' people)';
        } elseif ($this->method === 'promo') {
            return 'Promo code';
        }

        return 'Not paid yet';
    }
}
