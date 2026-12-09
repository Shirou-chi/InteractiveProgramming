@section('title', $payment->type === 'equipment' ? 'Pay equipment invoice' : 'Payment gateway')

@php
    $amount = 'RM' . number_format($payment->amount, 2);
    $booking = $payment->booking;
    $methods = [
        ['id' => 'card', 'name' => 'Card', 'sub' => 'Visa, Mastercard'],
        ['id' => 'fpx', 'name' => 'FPX online banking', 'sub' => 'Maybank2u, CIMB Clicks, RHB...'],
        ['id' => 'grabpay', 'name' => 'GrabPay', 'sub' => 'Grab e-wallet'],
    ];
@endphp

<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    @include('layouts.partials.head')
</head>
<body>
    <div class="alert alert-warning rounded-0 border-0 border-bottom border-warning text-center small mb-0" role="note">
        <i class="bi bi-exclamation-triangle me-2" aria-hidden="true"></i>Stripe test mode for BMIT3173. No real money moves.
    </div>

    <main id="main" class="container px-3 py-4 py-md-5">
        <header class="mb-4 mb-md-5">
            <h1 class="mb-2">Pay {{ $amount }}</h1>
            <p class="text-body-secondary mb-0">{{ $payment->type === 'equipment' ? 'Pay your equipment rental invoice.' : 'Stripe Checkout to TAR UMT Facility Booking' }}</p>
        </header>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="row g-4 g-xl-5">
            <div class="col-lg-5">
                <section class="card h-100" aria-labelledby="details-title">
                    <div class="card-body">
                        <h2 id="details-title" class="h3 mb-3">Payment details</h2>
                        @if ($payment->type === 'equipment' && $payment->due_at)
                            <p class="small text-warning">Complete payment by {{ $payment->due_at->format('j M Y, H:i') }}. After this time, the unpaid equipment stock is released.</p>
                        @endif
                        <dl class="mb-0">
                            <div class="money-row py-2 border-bottom">
                                <dt class="fw-normal text-body-secondary">Amount</dt>
                                <dd class="money-row-amount mb-0">{{ $amount }}</dd>
                            </div>
                            <div class="money-row py-2 border-bottom">
                                <dt class="fw-normal text-body-secondary">{{ $payment->type === 'equipment' ? 'Rental for booking' : 'Booking' }}</dt>
                                <dd class="text-end mb-0">BK-{{ str_pad($booking->id, 5, '0', STR_PAD_LEFT) }}</dd>
                            </div>
                            <div class="money-row py-2 border-bottom">
                                <dt class="fw-normal text-body-secondary">Where</dt>
                                <dd class="text-end mb-0">{{ $booking->unit->facility->name }} {{ $booking->unit->name }}</dd>
                            </div>
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">When</dt>
                                <dd class="text-end mb-0">{{ $booking->starts_at->format('D j M, H:i') }}-{{ $booking->ends_at->format('H:i') }}</dd>
                            </div>
                            @if ($payment->type === 'equipment')
                                @foreach ($payment->rentalItems as $rental)
                                    <div class="money-row py-2 border-top">
                                        <dt class="fw-normal text-body-secondary">{{ $rental->quantity }} × {{ $rental->equipment->name }}</dt>
                                        <dd class="text-end mb-0">RM{{ number_format($rental->quantity * $rental->unitPrice(), 2) }}</dd>
                                    </div>
                                @endforeach
                            @endif
                        </dl>
                    </div>
                </section>
            </div>

            <div class="col-lg-7">
                <form action="{{ route('payment.gateway.pay') }}" method="post" class="card h-100">
                    @csrf
                    <input type="hidden" name="payment_id" value="{{ $payment->id }}">
                    <div class="card-body">
                        <fieldset>
                            <legend class="h3 mb-2">Pay with</legend>
                            @foreach ($methods as $method)
                                <div class="form-check d-flex align-items-center gap-3 ps-0 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                                    <input class="form-check-input fs-4 m-0 flex-shrink-0" type="radio" name="method" id="method-{{ $method['id'] }}" value="{{ $method['id'] }}" @checked($loop->first)>
                                    <label class="form-check-label" for="method-{{ $method['id'] }}">
                                        <span class="d-block fw-medium">{{ $method['name'] }}</span>
                                        <small class="text-body-secondary">{{ $method['sub'] }}</small>
                                    </label>
                                </div>
                            @endforeach
                        </fieldset>
                    </div>
                    <div class="card-footer d-flex flex-column-reverse flex-sm-row justify-content-sm-end gap-2 px-4 py-3">
                        @if ($payment->type === 'equipment')
                            <a href="{{ route('facility.equipment', ['booking' => $booking->id]) }}" class="btn btn-secondary">Back</a>
                        @elseif (in_array($payment->type, ['deposit', 'balance']))
                            <a href="{{ route('payment.event-deposit', ['booking' => $booking->id]) }}" class="btn btn-secondary">Back</a>
                        @else
                            <a href="{{ route('payment.checkout', ['booking' => $booking->id]) }}" class="btn btn-secondary">Back</a>
                            <a href="{{ route('payment.split-pick', ['payment' => $payment->id]) }}" class="btn btn-secondary">Split the bill</a>
                        @endif
                        <button type="submit" class="btn btn-primary text-nowrap" data-busy-label="Starting payment…">Pay {{ $amount }}</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
