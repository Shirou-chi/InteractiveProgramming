@extends('layouts.member')

@section('title', 'Checkout')

@php
    $methods = [
        ['id' => 'fpx', 'name' => 'FPX online banking', 'sub' => 'Maybank2u, CIMB Clicks, RHB...', 'checked' => true],
        ['id' => 'card', 'name' => 'Card', 'sub' => 'Visa, Mastercard', 'checked' => false],
        ['id' => 'ewallet', 'name' => 'E-wallet', 'sub' => 'Touch \'n Go, GrabPay', 'checked' => false],
    ];
@endphp

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @error('stripe')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    @if (! $booking)
        <header class="mb-4 mb-md-5">
            <h1 class="mb-2">Check and pay</h1>
            <p class="text-body-secondary mb-0">You have no booking waiting for payment.</p>
        </header>
    @elseif (isset($refused))
        <header class="mb-4 mb-md-5">
            <h1 class="mb-2">Check and pay</h1>
            <p class="text-body-secondary mb-0">{{ $booking->unit->facility->name . ' ' . $booking->unit->name }} · {{ $booking->starts_at->format('D j M, H:i') }}-{{ $booking->ends_at->format('H:i') }}</p>
        </header>
        <div class="alert alert-danger" role="alert">{{ $refused }}</div>
    @elseif ($breakdown['amount'] <= 0)
        <header class="mb-4 mb-md-5">
            <h1 class="mb-2">Check and pay</h1>
            <p class="text-body-secondary mb-0">{{ $booking->unit->facility->name }} {{ $booking->unit->name }} · {{ $booking->starts_at->format('D j M, H:i') }}-{{ $booking->ends_at->format('H:i') }}</p>
        </header>

        <section class="card">
            <div class="card-body">
                <p class="mb-3">Free booking for students and staff, no payment needed</p>
                <a href="{{ route('booking.my-bookings') }}" class="btn btn-secondary">Back to My Bookings</a>
            </div>
        </section>
    @else
        @php
            $place = $booking->unit->facility->name . ' ' . $booking->unit->name;
            $total = 'RM' . number_format($breakdown['amount'], 2);
        @endphp

        <header class="mb-4 mb-md-5">
            <h1 class="mb-2">Check and pay</h1>
            <p class="text-body-secondary mb-3">{{ $place }} · {{ $booking->starts_at->format('D j M, H:i') }}-{{ $booking->ends_at->format('H:i') }} · {{ $breakdown['day_type'] }} rate</p>
            @if ($service)
                <p class="text-body-secondary mb-3">Players: {{ $service['players'] ?? '-' }} · Status: {{ $service['status'] ?? '-' }}</p>
            @else
                <p class="small text-body-secondary mb-3">Booking service unavailable, so players and status aren't shown.</p>
            @endif
            <ol class="list-unstyled d-flex align-items-center gap-2 mb-0" aria-label="Booking steps">
                <li class="d-flex align-items-center gap-2"><span class="step-num active"><i class="bi bi-check-lg" aria-hidden="true"></i></span>Slot <span class="visually-hidden">(done)</span></li>
                <li class="step-line active" aria-hidden="true"></li>
                <li class="d-flex align-items-center gap-2"><span class="step-num active"><i class="bi bi-check-lg" aria-hidden="true"></i></span>Extras <span class="visually-hidden">(done)</span></li>
                <li class="step-line active" aria-hidden="true"></li>
                <li class="d-flex align-items-center gap-2" aria-current="step"><span class="step-num active">3</span>Pay</li>
            </ol>
        </header>

        <form id="promo-form" action="{{ route('payment.checkout') }}" method="get">
            <input type="hidden" name="booking" value="{{ $booking->id }}">
        </form>

        <form action="{{ route('payment.checkout.store') }}" method="post" class="row g-4 g-xl-5">
            @csrf
            <input type="hidden" name="booking_id" value="{{ $booking->id }}">
            <input type="hidden" name="promo_code" value="{{ $promo?->code }}">

            <div class="col-lg-7 card-stack">
                <section class="card" aria-labelledby="method-title">
                    <div class="card-body">
                        <fieldset>
                            <legend id="method-title" class="h3 mb-2">Pay with</legend>
                            @foreach ($methods as $method)
                                <div class="form-check d-flex align-items-center gap-3 ps-0 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                                    <input class="form-check-input fs-4 m-0 flex-shrink-0" type="radio" name="method" id="method-{{ $method['id'] }}" value="{{ $method['id'] }}" @checked($method['checked'])>
                                    <label class="form-check-label" for="method-{{ $method['id'] }}">
                                        <span class="d-block fw-medium">{{ $method['name'] }}</span>
                                        <small class="text-body-secondary">{{ $method['sub'] }}</small>
                                    </label>
                                </div>
                            @endforeach
                        </fieldset>
                    </div>
                </section>

                <section class="card" aria-labelledby="promo-title">
                    <div class="card-body">
                        <h2 id="promo-title" class="h3 mb-3">Promo code</h2>
                        <label for="promo" class="form-label">Code</label>
                        <div class="d-flex gap-2 align-items-start mb-4">
                            <div class="flex-grow-1">
                                <input type="text" id="promo" name="promo" form="promo-form" class="form-control {{ $promoError ? 'is-invalid' : '' }}" value="{{ $code }}" aria-describedby="promo-error">
                                @if ($promoError)
                                    <div id="promo-error" class="invalid-feedback">{{ $promoError }}</div>
                                @endif
                            </div>
                            <button type="submit" form="promo-form" class="btn btn-secondary">Apply</button>
                        </div>

                        <div class="form-check form-switch d-flex justify-content-between align-items-center gap-3 ps-0 pt-3 border-top">
                            <label class="form-check-label" for="split">
                                <span class="d-block fw-medium">Split the bill</span>
                                <small class="text-body-secondary">Each player pays their own share before a deadline. The court is held until then.</small>
                            </label>
                            <input class="form-check-input fs-4 ms-0 flex-shrink-0" type="checkbox" role="switch" id="split" name="split">
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-lg-5">
                <section class="card h-100" aria-labelledby="summary-title">
                    <div class="card-body d-flex flex-column">
                        <h2 id="summary-title" class="h3 mb-3">Summary</h2>
                        <dl class="mb-0 flex-grow-1 d-flex flex-column">
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">{{ $place }} · {{ $breakdown['hours'] }} h · {{ ucfirst($booking->booking_as) }}</dt>
                                <dd class="money-row-amount mb-0">RM{{ number_format($breakdown['subtotal'], 2) }}</dd>
                            </div>
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">Promo{{ $promo ? ' ' . $promo->code : '' }}</dt>
                                <dd class="money-row-amount mb-0">{{ $promo ? '-' : '' }}RM{{ number_format($breakdown['discount'], 2) }}</dd>
                            </div>
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">SST 6% on RM{{ number_format($breakdown['subtotal'] - $breakdown['discount'], 2) }}</dt>
                                <dd class="money-row-amount mb-0">RM{{ number_format($breakdown['sst'], 2) }}</dd>
                            </div>
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">Platform fee</dt>
                                <dd class="money-row-amount mb-0">RM{{ number_format($breakdown['fee'], 2) }}</dd>
                            </div>
                            <div class="money-row pt-3 mt-auto border-top">
                                <dt class="fw-semibold">Total to pay</dt>
                                <dd class="money-row-amount fs-3 mb-0">{{ $total }}</dd>
                            </div>
                        </dl>
                    </div>
                    <div class="card-footer px-4 py-3">
                        <button type="submit" class="btn btn-primary w-100 mb-2">Pay {{ $total }}</button>
                        <p class="small text-body-secondary mb-0">No other charges. Test mode gateway.</p>
                    </div>
                </section>
            </div>
        </form>
    @endif
@endsection
