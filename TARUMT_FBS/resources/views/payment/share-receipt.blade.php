{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
@extends(request()->boolean('print') ? 'payment.receipt-print' : 'layouts.member')

@php
    $booking = $share->payment->booking;
    $friend = $share->member;
    $place = $booking->unit->facility->name . ' ' . $booking->unit->name;
    $when = $booking->starts_at->format('D j M, H:i') . '-' . $booking->ends_at->format('H:i');
    $number = 'RCP-' . $share->updated_at->format('Ymd') . '-S' . str_pad($share->id, 5, '0', STR_PAD_LEFT);
    $amount = 'RM' . number_format($share->amount, 2);

    $receipt = [
        'number' => $number,
        'info' => [
            ['label' => 'Date', 'value' => $share->updated_at->format('j M Y, H:i')],
            ['label' => 'Billed to', 'value' => $friend->user->name . ' · ' . $friend->member_no],
            ['label' => 'Booking', 'value' => 'BK-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT)],
            ['label' => 'Payment', 'value' => 'Split share'],
            ['label' => 'Payment for', 'value' => $place],
        ],
        'lines' => [
            ['label' => 'Your share of ' . $place . ' · ' . $booking->starts_at->format('j M H:i'), 'amount' => $amount],
        ],
        'total' => $amount,
        'paidWith' => $paidWith,
        'printUrl' => route('payment.share-receipt', ['share' => $share, 'print' => 1]),
    ];
@endphp

@section('title', 'Receipt ' . $number)

@section('content')
    <header class="page-heading mb-4 mb-md-5">
        <h1 class="mb-2">Receipt {{ $number }}</h1>
        <p class="text-body-secondary mb-0">{{ $place }} · {{ $when }}</p>
    </header>

    <div class="row g-4 g-xl-5">
        <div class="col-lg-7 booking-column">
            <section class="card h-100" aria-labelledby="share-title">
                <div class="card-body">
                    <h2 id="share-title" class="h3 mb-3">Your share</h2>
                    <p class="text-body-secondary mb-3">You paid {{ $amount }} towards a booking split by {{ $booking->member->user->name }}.</p>
                    <dl class="row g-0 mb-0">
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary py-2 border-bottom">When</dt>
                        <dd class="col-7 col-sm-8 mb-0 py-2 border-bottom">{{ $when }}</dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary py-2 border-bottom">Where</dt>
                        <dd class="col-7 col-sm-8 mb-0 py-2 border-bottom">{{ $place }}</dd>
                    </dl>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <a href="{{ route('payment.history') }}" class="btn btn-secondary">Back to payments</a>
                </div>
            </section>
        </div>

        @include('payment.receipt-card', ['receipt' => $receipt])
    </div>
@endsection
