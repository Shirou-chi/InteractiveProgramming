{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
@extends('layouts.member')

@section('title', 'Checkout')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if (! $booking)
        <header class="mb-4 mb-md-5">
            <h1 class="mb-2">Check and pay</h1>
            <p class="text-body-secondary mb-3">You have no booking waiting for payment.</p>
            <a href="{{ route('booking.my-bookings') }}" class="btn btn-secondary">Go to My Bookings</a>
        </header>
    @elseif (isset($refused))
        <header class="mb-4 mb-md-5">
            <h1 class="mb-2">Check and pay</h1>
            <p class="text-body-secondary mb-0">{{ $booking->unit->facility->name . ' ' . $booking->unit->name }} · {{ $booking->starts_at->format('D j M, H:i') }}-{{ $booking->ends_at->format('H:i') }}</p>
        </header>
        <div class="alert alert-danger" role="alert">{{ $refused }}</div>
    @elseif ($breakdown['subtotal'] <= 0)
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
            $statusWords = ['pending' => 'waiting for payment', 'checked_in' => 'checked in', 'no_show' => 'no-show'];
            $serviceStatus = $service['status'] ?? '-';
            $partName = isset($part) ? ucfirst($part->type) : null;
            $isEquipment = isset($part) && $part->type === 'equipment';
            $heading = 'Check and pay';
            $totalLabel = 'Total to pay';
            $seat = $seat ?? null;
            $payAmount = $seat ? 'RM' . number_format($seat['mine'], 2) : $total;

            if ($seat) {
                $totalLabel = 'Court total';
            }

            if ($isEquipment) {
                $heading = 'Pay for equipment rental';
                $totalLabel = 'Equipment total';
            } elseif ($partName) {
                $heading = 'Pay the ' . strtolower($partName);
                $totalLabel = $partName . ' to pay';
            }
            $methods = [
                ['id' => 'card', 'name' => 'Card', 'sub' => 'Visa, Mastercard'],
                ['id' => 'fpx', 'name' => 'FPX online banking', 'sub' => 'Maybank2u, CIMB Clicks, RHB...'],
                ['id' => 'grabpay', 'name' => 'GrabPay', 'sub' => 'Grab e-wallet'],
            ];
        @endphp

        <header class="mb-4 mb-md-5">
            <h1 class="mb-2">{{ $heading }}</h1>
            <p class="text-body-secondary mb-3">{{ $place }} · {{ $booking->starts_at->format('D j M, H:i') }}-{{ $booking->ends_at->format('H:i') }}{{ $partName ? '' : ' · ' . $breakdown['day_type'] . ' rate' }}</p>
            @if ($isEquipment)
                <p class="text-body-secondary mb-0">Extra equipment for your booking. Pay within 15 minutes to keep it.</p>
            @elseif ($partName)
                <p class="text-body-secondary mb-0">{{ $partName }} for {{ $booking->purpose }}, due {{ $part->due_at->format('D j M, H:i') }}.</p>
            @else
            @if ($service)
                <p class="text-body-secondary mb-3">Players: {{ $players }} · Status: {{ $statusWords[$serviceStatus] ?? $serviceStatus }}</p>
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
            @endif
        </header>

        @unless ($partName)
            <form id="promo-form" action="{{ route('payment.checkout') }}#promo-title" method="get">
                <input type="hidden" name="booking" value="{{ $booking->id }}">
            </form>
        @endunless

        <form action="{{ route('payment.gateway.pay') }}" method="post" class="row g-4 g-xl-5">
            @csrf
            @if ($partName)
                <input type="hidden" name="payment_id" value="{{ $part->id }}">
            @else
                <input type="hidden" name="booking_id" value="{{ $booking->id }}">
                <input type="hidden" name="promo_code" value="{{ $promo?->code }}">
            @endif

            <div class="col-lg-7 d-flex flex-column gap-4">
                @unless ($partName)
                <section class="card" aria-labelledby="promo-title">
                    <div class="card-body">
                        <h2 id="promo-title" class="h3 mb-3">Promo code</h2>
                        <label for="promo" class="form-label">Code</label>
                        <div class="d-flex gap-2 align-items-start">
                            <div class="flex-grow-1">
                                <input type="text" id="promo" name="promo" form="promo-form" class="form-control {{ $promoError ? 'is-invalid' : '' }}" value="{{ $code }}"
                                       @if ($promoError) aria-invalid="true" aria-describedby="promo-error" @elseif ($promo) aria-describedby="promo-applied" @endif>
                                @if ($promoError)
                                    <div id="promo-error" class="invalid-feedback">{{ $promoError }}</div>
                                @elseif ($promo)
                                    <div id="promo-applied" class="form-text">
                                        {{ $promo->code }} applied, RM{{ number_format($breakdown['discount'], 2) }} off.
                                        <a href="{{ route('payment.checkout', ['booking' => $booking->id]) }}#promo-title" class="fw-medium text-body">Remove</a>
                                    </div>
                                @endif
                            </div>
                            <button type="submit" form="promo-form" class="btn btn-secondary">Apply</button>
                        </div>
                    </div>
                </section>
                @endunless

                @if ($breakdown['amount'] > 0)
                    <section class="card" aria-labelledby="method-title">
                        <div class="card-body">
                            <fieldset>
                                <legend id="method-title" class="h3 mb-2">Pay with</legend>
                                @foreach ($methods as $method)
                                    <div class="form-check d-flex align-items-center gap-3 ps-0 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                                        <input class="form-check-input fs-4 m-0 flex-shrink-0" type="radio" name="method" id="method-{{ $method['id'] }}" value="{{ $method['id'] }}" @checked(old('method', 'card') === $method['id'])>
                                        <label class="form-check-label" for="method-{{ $method['id'] }}">
                                            <span class="d-block fw-medium">{{ $method['name'] }}</span>
                                            <small class="text-body-secondary">{{ $method['sub'] }}</small>
                                        </label>
                                    </div>
                                @endforeach
                            </fieldset>
                        </div>
                    </section>
                @endif
            </div>

            <div class="col-lg-5">
                <section class="card h-100" aria-labelledby="summary-title">
                    <div class="card-body d-flex flex-column">
                        <h2 id="summary-title" class="h3 mb-3">Summary</h2>
                        <dl class="mb-0 flex-grow-1 d-flex flex-column">
                            @if ($isEquipment)
                                @foreach ($part->rentalItems->whereNull('return_status') as $rental)
                                    <div class="money-row py-2">
                                        <dt class="fw-normal text-body-secondary">{{ $rental->quantity }} × {{ $rental->equipment->name }}</dt>
                                        <dd class="money-row-amount mb-0">RM{{ number_format($rental->quantity * $rental->unitPrice(), 2) }}</dd>
                                    </div>
                                @endforeach
                                @php($depositAmount = $part->rentalItems->sum(fn ($rental) => (float) $rental->deposit))
                                @if ($depositAmount > 0)
                                    <div class="money-row py-2">
                                        <dt class="fw-normal text-body-secondary">Refundable equipment deposit</dt>
                                        <dd class="money-row-amount mb-0">RM{{ number_format($depositAmount, 2) }}</dd>
                                    </div>
                                @endif
                                <div class="flex-grow-1"></div>
                            @else
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">{{ $place }} · {{ $partName ? $partName . ($part->type === 'deposit' ? ' (50%)' : '') : $breakdown['hours'] . ' h · ' . ucfirst($booking->booking_as) }}</dt>
                                <dd class="money-row-amount mb-0">RM{{ number_format($breakdown['subtotal'], 2) }}</dd>
                            </div>
                            @if ($promo)
                                <div class="money-row py-2">
                                    <dt class="fw-normal text-body-secondary">Promo {{ $promo->code }}</dt>
                                    <dd class="money-row-amount mb-0">-RM{{ number_format($breakdown['discount'], 2) }}</dd>
                                </div>
                            @endif
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">SST 6% on RM{{ number_format($breakdown['subtotal'] - $breakdown['discount'], 2) }} <button type="button" class="btn btn-link p-0 align-baseline text-body-secondary" data-bs-toggle="popover" data-bs-trigger="focus" data-bs-placement="top" data-bs-content="Sales and Service Tax. The government charges it at 6% of the price after any discount." aria-label="What is SST?"><i class="bi bi-question-circle" aria-hidden="true"></i></button></dt>
                                <dd class="money-row-amount mb-0">RM{{ number_format($breakdown['sst'], 2) }}</dd>
                            </div>
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">Platform fee <button type="button" class="btn btn-link p-0 align-baseline text-body-secondary" data-bs-toggle="popover" data-bs-trigger="focus" data-bs-placement="top" data-bs-content="A small fixed charge that covers online payment processing." aria-label="What is the platform fee?"><i class="bi bi-question-circle" aria-hidden="true"></i></button></dt>
                                <dd class="money-row-amount mb-0">RM{{ number_format($breakdown['fee'], 2) }}</dd>
                            </div>
                            @endif
                            <div class="money-row pt-3 mt-auto border-top">
                                <dt class="fw-semibold">{{ $totalLabel }}</dt>
                                <dd class="money-row-amount {{ $seat ? '' : 'fs-3' }} mb-0">{{ $total }}</dd>
                            </div>
                            @if ($seat)
                                <div class="money-row pt-3">
                                    <dt class="fw-semibold">You pay for your seat</dt>
                                    <dd class="money-row-amount fs-3 mb-0">{{ $payAmount }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>
                    <div class="card-footer px-4 py-3">
                        <button type="submit" class="btn btn-primary w-100 mb-2" data-busy-label="Starting payment…">{{ $breakdown['amount'] > 0 ? 'Pay ' . $payAmount : 'Confirm booking with promo code' }}</button>
                        @if ($isEquipment)
                            <a href="{{ route('facility.equipment', ['booking' => $booking->id]) }}" class="btn btn-secondary w-100 mb-2">Back to equipment</a>
                        @elseif ($partName)
                            <a href="{{ route('payment.event-deposit', ['booking' => $booking->id]) }}" class="btn btn-secondary w-100 mb-2">Back to payment plan</a>
                        @elseif ($seat)
                            <p class="small mt-3 mb-2">You pay for your seat: {{ $payAmount }} (court {{ $total }} for {{ $seat['players'] }} players)</p>
                            <p class="small text-body-secondary mb-2">If your match isn't full 2 hours before start, you pay for the empty seats. If fewer than {{ $seat['min'] }} players join, it's cancelled and refunded.</p>
                        @elseif ($breakdown['amount'] > 0 && $splitPlayers >= 2 && $splitEach >= 2)
                            <p class="small text-body-secondary mt-3 mb-2">Playing with friends? Split it: {{ $splitPlayers }} players pay RM{{ number_format($splitEach, 2) }} each.</p>
                            <button type="submit" name="split" value="1" formaction="{{ route('payment.checkout.store') }}" class="btn btn-secondary w-100 mb-2">Split the bill</button>
                        @endif
                        <p class="small text-body-secondary mb-0">No other charges. This is a test payment, no real money is charged.</p>
                    </div>
                </section>
            </div>
        </form>
    @endif
@endsection
