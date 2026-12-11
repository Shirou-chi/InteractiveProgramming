{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
@extends(request()->boolean('print') ? 'payment.receipt-print' : 'layouts.member')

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
        $depositAmount = $payment->rentalItems->sum(fn ($rental) => (float) $rental->deposit);
        if ($depositAmount > 0) {
            $lines[] = [
                'label' => 'Refundable equipment deposit',
                'amount' => 'RM' . number_format($depositAmount, 2),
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
    } elseif ($payment->method === 'promo') {
        $paidWith = 'Paid in full by promo code';
    } elseif ($payment->method === 'grabpay') {
        $paidWith = 'GrabPay';
    } else {
        $paidWith = $payment->methodLabel();
    }

    $balanceDue = null;
    if ($payment->type === 'deposit') {
        $balanceDue = $paidBooking->payments->firstWhere('type', 'balance');
    }

    $receipt = [
        'number' => $payment->receipt_no,
        'info' => [
            ['label' => 'Date', 'value' => $payment->paid_at->format('j M Y, H:i')],
            ['label' => 'Billed to', 'value' => $member->user->name . ' · ' . $member->member_no],
            ['label' => 'Booking', 'value' => $bookingCode],
            ['label' => 'Payment', 'value' => $equipmentPayment ? 'Equipment rental' : ucfirst($payment->type)],
            ['label' => 'Payment for', 'value' => $place],
        ],
        'lines' => $lines,
        'total' => 'RM' . number_format($payment->amount, 2),
        'paidWith' => $paidWith,
        'reference' => $payment->method !== 'split' ? $payment->reference : null,
        'printUrl' => empty($slotTaken) ? route('payment.receipt', ['payment' => $payment, 'print' => 1]) : null,
    ];
@endphp

@section('content')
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
            @elseif ($balanceDue && $balanceDue->status === 'pending')
                <h1 class="mb-2">Deposit paid. RM{{ number_format($balanceDue->amount, 2) }} balance due {{ $balanceDue->due_at->format('D j M') }}.</h1>
                <p class="text-body-secondary mb-0">{{ $when }}. Receipt sent to {{ $member->user->email }}.</p>
            @else
                <h1 class="mb-2">Paid. {{ $paidBooking->unit->name }} is yours.</h1>
                <p class="text-body-secondary mb-0">{{ $when }}. QR ticket and receipt sent to {{ $member->user->email }}.</p>
            @endif
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (empty($slotTaken) && empty($receiptMode) && $balanceDue && $balanceDue->status === 'pending')
                <a href="{{ route('payment.checkout', ['payment' => $balanceDue->id]) }}" class="btn btn-primary">Pay balance</a>
            @endif
            @if (empty($slotTaken))
                <div class="dropdown">
                    <button type="button" class="btn btn-{{ empty($receiptMode) && $balanceDue && $balanceDue->status === 'pending' ? 'secondary' : 'primary' }} dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-calendar-plus me-2" aria-hidden="true"></i>Add to calendar</button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ \App\Http\Controllers\PaymentHistoryController::googleCalendarUrl($paidBooking) }}" target="_blank" rel="noopener">Google Calendar</a></li>
                        <li><a class="dropdown-item" href="{{ route('payment.calendar', $payment) }}">Apple / Outlook (.ics)</a></li>
                    </ul>
                </div>
            @endif
        </div>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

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
                @unless ($paidBooking->purpose)
                    <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                        @if ($paidBooking->openMatch)
                            <a href="{{ route('booking.open-match', ['facility' => $paidBooking->unit->facility_id]) }}" class="btn btn-secondary"><i class="bi bi-people me-2" aria-hidden="true"></i>View your open match</a>
                            <p class="small text-body-secondary w-100 mb-0">Your spare spots are already listed in Open matches.</p>
                        @else
                            <a href="{{ route('booking.post-spare', ['booking' => $paidBooking->id]) }}" class="btn btn-secondary"><i class="bi bi-people me-2" aria-hidden="true"></i>Find players for spare spots</a>
                            <p class="small text-body-secondary w-100 mb-0">Post your empty spots in Open matches.</p>
                        @endif
                    </div>
                @endunless
            </section>
        </div>

        @include('payment.receipt-card', ['receipt' => $receipt])
    </div>
@endsection
