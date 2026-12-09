@extends('layouts.member')

@if (! empty($receiptMode))
    @section('title', 'Receipt ' . $payment->receipt_no)
@else
    @section('title', empty($slotTaken) ? 'Paid' : 'Payment refunded')
@endif

@php
    $paidBooking = $payment->booking;
    $equipmentPayment = $payment->type === 'equipment';
    $member = $paidBooking->member;
    $place = $paidBooking->unit->facility->name . ' ' . $paidBooking->unit->name;
    $when = $paidBooking->starts_at->format('D j M, H:i') . '-' . $paidBooking->ends_at->format('H:i');
    $bookingCode = 'BK-' . str_pad($paidBooking->id, 5, '0', STR_PAD_LEFT);
    $booking = [
        ['When', $when],
        ['Where', $place],
    ];

    $lines = [];
    if ($equipmentPayment) {
        foreach ($payment->rentalItems as $rental) {
            $lines[] = [
                'label' => $rental->quantity . ' × ' . $rental->equipment->name . ' for ' . $paidBooking->starts_at->format('j M H:i'),
                'amount' => 'RM' . number_format($rental->quantity * $rental->unitPrice(), 2),
            ];
        }
    } else {
        $lines[] = ['label' => $place . ' · ' . $paidBooking->starts_at->format('j M H:i'), 'amount' => 'RM' . number_format($payment->subtotal, 2)];
    }
    if (! $equipmentPayment && $payment->discount > 0) {
        $lines[] = ['label' => 'Promo ' . $payment->promoCode?->code, 'amount' => '-RM' . number_format($payment->discount, 2)];
    }
    if (! $equipmentPayment) {
        $lines[] = ['label' => 'SST 6%', 'amount' => 'RM' . number_format($payment->sst, 2)];
        $lines[] = ['label' => 'Platform fee', 'amount' => 'RM' . number_format($payment->fee, 2)];
    }

    if ($payment->method === 'card') {
        $paidWith = 'Card ending ' . $payment->card_last4;
    } elseif ($payment->method === 'fpx') {
        $paidWith = 'FPX';
    } else {
        $paidWith = 'GrabPay';
    }

    $receipt = [
        'number' => $payment->receipt_no,
        'info' => [
            ['label' => 'Date', 'value' => $payment->paid_at->format('j M Y, H:i')],
            ['label' => 'Billed to', 'value' => $member->user->name . ' · ' . $member->member_no],
            ['label' => 'Booking', 'value' => $bookingCode],
            ['label' => 'Payment', 'value' => ucfirst($payment->type)],
        ],
        'lines' => $lines,
        'total' => 'RM' . number_format($payment->amount, 2),
        'paidWith' => $paidWith . ' · ' . $payment->reference,
    ];
@endphp

@section('content')
    <style>
        @media print {
            .app-rail-col, .status-strip, .bottom-nav, .btn, .page-heading, .booking-column,
            .app-main > header, body > a {
                display: none !important;
            }
            body {
                background: #fff !important;
            }
            .receipt-column {
                width: 100% !important;
            }
        }
    </style>

    <header class="page-heading d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            @if (! empty($receiptMode))
                <h1 class="mb-2">Receipt {{ $payment->receipt_no }}</h1>
                <p class="text-body-secondary mb-0">{{ $place }} · {{ $when }}</p>
            @elseif ($equipmentPayment)
                <h1 class="mb-2">Equipment rental paid</h1>
                <p class="text-body-secondary mb-0">Your rental invoice for {{ $bookingCode }} is paid.</p>
            @elseif (! empty($slotTaken))
                <h1 class="mb-2">{{ $paidBooking->unit->name }} is no longer free.</h1>
                <p class="text-body-secondary mb-0">{{ $slotTaken }}</p>
            @else
                <h1 class="mb-2">Paid. {{ $paidBooking->unit->name }} is yours.</h1>
                <p class="text-body-secondary mb-0">{{ $when }}. QR ticket and receipt sent to {{ $member->user->email }}.</p>
            @endif
        </div>
        @if (empty($slotTaken) && ! $equipmentPayment)
            <a href="{{ route('payment.calendar', $payment) }}" class="btn btn-primary"><i class="bi bi-calendar-plus me-2" aria-hidden="true"></i>Add to calendar</a>
        @endif
    </header>

    <div class="row g-4 g-xl-5">
        <div class="col-lg-7 booking-column">
            <section class="card h-100" aria-labelledby="booking-title">
                <div class="card-body">
                    <h2 id="booking-title" class="h3 mb-3">{{ $equipmentPayment ? 'Linked booking' : 'Your booking' }}</h2>
                    <div class="d-flex align-items-center gap-3">
                        @if (! $equipmentPayment && $paidBooking->status === 'confirmed')
                            <x-qr :value="$paidBooking->qr_token" :size="96" class="bg-white p-2 rounded-3" role="img" aria-label="QR code for {{ $bookingCode }}" />
                        @endif
                        <div>
                            <p class="font-monospace mb-1">{{ $bookingCode }}</p>
                            <x-status-badge :type="str_replace('_', '-', $paidBooking->status)" />
                        </div>
                    </div>
                    <dl class="row g-0 mt-3 mb-0">
                        @foreach ($booking as $detail)
                            <dt class="col-5 col-sm-4 fw-normal text-body-secondary py-2 border-bottom">{{ $detail[0] }}</dt>
                            <dd class="col-7 col-sm-8 mb-0 py-2 border-bottom">{{ $detail[1] }}</dd>
                        @endforeach
                    </dl>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    @if (! $equipmentPayment && empty($receiptMode) && empty($slotTaken) && $paidBooking->status === 'confirmed' && ! empty($hasEquipment))
                        <a href="{{ route('facility.equipment', ['booking' => $paidBooking->id]) }}" class="btn btn-primary"><i class="bi bi-bag-plus me-2" aria-hidden="true"></i>Rent equipment</a>
                    @endif
                    @if (! $equipmentPayment)
                        <a href="{{ route('booking.post-spare') }}" class="btn btn-secondary"><i class="bi bi-people me-2" aria-hidden="true"></i>Post spare places</a>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-lg-5 receipt-column">
            <section class="card h-100 bg-light text-dark border-0 receipt" aria-label="Receipt preview">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <span class="d-flex align-items-center gap-2"><span class="brand-mark">T</span>TAR UMT</span>
                        <span class="text-end">
                            <span class="small d-block">Official receipt</span>
                            <span class="font-monospace small">{{ $receipt['number'] }}</span>
                        </span>
                    </div>
                    <dl class="small mb-0 flex-grow-1 d-flex flex-column">
                        @foreach ($receipt['info'] as $row)
                            <div class="money-row py-2 border-bottom border-dark border-opacity-10">
                                <dt class="fw-normal">{{ $row['label'] }}</dt>
                                <dd class="text-end mb-0">{{ $row['value'] }}</dd>
                            </div>
                        @endforeach
                        @foreach ($receipt['lines'] as $line)
                            <div class="money-row py-2 border-bottom border-dark border-opacity-10">
                                <dt class="fw-normal">{{ $line['label'] }}</dt>
                                <dd class="money-row-amount mb-0">{{ $line['amount'] }}</dd>
                            </div>
                        @endforeach
                        <div class="money-row pt-3 mt-auto">
                            <dt class="fw-semibold fs-6">Total paid</dt>
                            <dd class="money-row-amount fs-3 mb-0">{{ $receipt['total'] }}</dd>
                        </div>
                    </dl>
                    <p class="font-monospace small mt-3 mb-0">{{ $receipt['paidWith'] }}</p>
                </div>
                <div class="card-footer bg-transparent border-dark border-opacity-10 px-4 py-3">
                    <button type="button" class="btn btn-outline-dark w-100" onclick="window.print()"><i class="bi bi-printer me-2" aria-hidden="true"></i>Print or save PDF</button>
                    <p class="small mt-2 mb-0">TAR UMT, Jalan Genting Kelang, 53300 KL</p>
                </div>
            </section>
        </div>
    </div>
@endsection
