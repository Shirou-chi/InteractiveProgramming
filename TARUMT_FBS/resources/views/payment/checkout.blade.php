{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.01 Checkout with full price breakdown (4.01m at 375px) --}}
@extends('layouts.member')

@section('title', 'Checkout')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Daniel Wong (Alumni) books Badminton Court 3, Mon 30 Nov 19:00
    $booking = [
        ['label' => 'Court', 'value' => 'Badminton 3'],
        ['label' => 'When', 'value' => 'Mon 30 Nov · 19:00'],
        ['label' => 'Peak', 'value' => 'Yes'],
        ['label' => 'Players', 'value' => '4'],
    ];

    // Price lines. 'desktop' = long label, 'phone' = short label, 'phoneShow' = false hides the line on phones.
    $lines = [
        ['desktop' => 'Badminton Court 3 · 1 h · Alumni', 'phone' => 'Court · 1 h · Alumni', 'amount' => 'RM15.00', 'phoneShow' => true],
        ['desktop' => 'Equipment', 'phone' => 'Equipment', 'amount' => 'RM0.00', 'phoneShow' => false],
        ['desktop' => 'Promo', 'phone' => 'Promo', 'amount' => 'RM0.00', 'phoneShow' => false],
        ['desktop' => 'SST 6% on RM15.00', 'phone' => 'SST 6%', 'amount' => 'RM0.90', 'phoneShow' => true],
        ['desktop' => 'Platform fee', 'phone' => 'Platform fee', 'amount' => 'RM2.00', 'phoneShow' => true],
    ];
    $total = 'RM17.90';

    // Payment methods: only FPX is shown on phones (4.01m)
    $methods = [
        ['id' => 'fpx', 'name' => 'FPX online banking', 'desktop' => 'Maybank2u, CIMB Clicks, RHB...', 'phone' => 'Maybank2u', 'checked' => true],
        ['id' => 'card', 'name' => 'Card', 'desktop' => 'Visa, Mastercard', 'phone' => 'Visa, Mastercard', 'checked' => false],
        ['id' => 'ewallet', 'name' => 'E-wallet', 'desktop' => 'Touch \'n Go, GrabPay', 'phone' => 'Touch \'n Go, GrabPay', 'checked' => false],
    ];
@endphp

@section('content')
    {{-- Title (desktop only; the phone top bar already says "Checkout") --}}
    <div class="d-none d-md-block">
        <x-section-heading number="01" overline="Book · Step 3 of 3" />
        <h1 class="display-3 mb-3">Check and pay.</h1>
    </div>

    {{-- Steps: slot and extras done, pay is the current step --}}
    <ol class="list-unstyled d-flex align-items-center gap-2 mb-3 mb-md-5" aria-label="Booking steps">
        <li class="d-flex align-items-center gap-2"><span class="step-num active"><i class="bi bi-check-lg" aria-hidden="true"></i></span><span class="d-none d-md-inline">Pick a slot</span><span class="d-md-none">Slot</span> <span class="visually-hidden">(done)</span></li>
        <li class="step-line active" aria-hidden="true"></li>
        <li class="d-flex align-items-center gap-2"><span class="step-num active"><i class="bi bi-check-lg" aria-hidden="true"></i></span>Extras <span class="visually-hidden">(done)</span></li>
        <li class="step-line active" aria-hidden="true"></li>
        <li class="d-flex align-items-center gap-2" aria-current="step"><span class="step-num active">3</span>Pay</li>
    </ol>

    {{-- Phone: booking in one mono line --}}
    <p class="font-monospace text-uppercase d-md-none mb-3">Badminton 3 · Mon 30 Nov · 19:00</p>

    {{-- Prototype: the form only moves to the gateway screen --}}
    <form action="{{ route('payment.gateway') }}" method="get" class="row gx-4 gx-md-5 gy-4">
        {{-- Left: booking, promo, split, payment method --}}
        <div class="col-lg-7 col-xl-8">
            {{-- Booking summary (from 768px) --}}
            <dl class="row row-cols-4 g-0 border-top border-bottom d-none d-md-flex mb-4">
                @foreach ($booking as $item)
                    <div class="col py-3 {{ $loop->first ? 'pe-3' : 'px-3 border-start' }}">
                        <dt class="overline mb-2">{{ $item['label'] }}</dt>
                        <dd class="fw-semibold mb-0">{{ $item['value'] }}</dd>
                    </div>
                @endforeach
            </dl>

            {{-- 02 Promo code (error state: SUKAN10 has ended) --}}
            <x-section-heading number="02" overline="Promo code" class="d-none d-md-flex" />
            <label for="promo" class="form-label">
                <span class="d-none d-md-inline">Code</span><span class="d-md-none">Promo code</span>
            </label>
            <div class="d-flex gap-2 align-items-start mb-4">
                <div class="flex-grow-1">
                    <input type="text" id="promo" name="promo" class="form-control is-invalid" value="SUKAN10" aria-describedby="promo-error">
                    <div id="promo-error" class="invalid-feedback">SUKAN10 ended on Fri 20 Nov. Your price hasn't changed.</div>
                </div>
                <button type="button" class="btn btn-secondary">Apply</button>
            </div>

            {{-- 03 Split the bill (from 768px) --}}
            <div class="d-none d-md-block mb-4">
                <x-section-heading number="03" overline="Split the bill?" />
                <div class="form-check form-switch d-flex justify-content-between align-items-center gap-3 ps-0 py-3 border-bottom">
                    <label class="form-check-label" for="split">Each player pays their own share before a deadline. The court is held until then.</label>
                    <input class="form-check-input fs-4 ms-0 flex-shrink-0" type="checkbox" role="switch" id="split" name="split">
                </div>
            </div>

            {{-- 04 Pay with --}}
            <x-section-heading number="04" overline="Pay with" class="d-none d-md-flex" />
            <fieldset>
                <legend class="visually-hidden">Pay with</legend>
                @foreach ($methods as $method)
                    <div class="form-check d-flex align-items-center gap-3 ps-0 py-3 py-md-4 border-bottom {{ $method['checked'] ? '' : 'd-none d-md-flex' }}">
                        <input class="form-check-input fs-4 m-0 flex-shrink-0" type="radio" name="method" id="method-{{ $method['id'] }}" value="{{ $method['id'] }}" @checked($method['checked'])>
                        <label class="form-check-label" for="method-{{ $method['id'] }}">
                            <span class="d-block fw-medium">{{ $method['name'] }}</span>
                            <small class="text-body-secondary d-none d-md-inline">{{ $method['desktop'] }}</small>
                            <small class="text-body-secondary d-md-none">{{ $method['phone'] }}</small>
                        </label>
                    </div>
                @endforeach
            </fieldset>

            {{-- Phone: pay button under the form --}}
            <div class="d-lg-none mt-4">
                <button type="submit" class="btn btn-primary w-100">Pay {{ $total }}</button>
                <p class="font-monospace text-uppercase text-body-secondary small mt-3 mb-0">Test mode · Simulated gateway</p>
            </div>
        </div>

        {{-- Right: total card. On phones it moves above the promo field (order-first). --}}
        <div class="col-lg-5 col-xl-4 order-first order-lg-last">
            <div class="card shadow">
                <div class="card-body pb-0">
                    <p class="overline mb-1"><span class="d-none d-md-inline">Total to pay</span><span class="d-md-none">Total</span></p>
                    <p class="display-1 mb-0">{{ $total }}</p>
                </div>
                <div class="card-body border-top m4-border-dashed mt-3 pt-2">
                    @foreach ($lines as $line)
                        <div class="justify-content-between gap-3 py-2 border-bottom small {{ $line['phoneShow'] ? 'd-flex' : 'd-none d-md-flex' }}">
                            <span class="text-body-secondary">
                                <span class="d-none d-md-inline">{{ $line['desktop'] }}</span><span class="d-md-none">{{ $line['phone'] }}</span>
                            </span>
                            <span class="font-monospace fw-medium">{{ $line['amount'] }}</span>
                        </div>
                    @endforeach
                    <div class="d-none d-lg-block py-3">
                        <button type="submit" class="btn btn-primary w-100 mb-3">Pay {{ $total }}</button>
                        <p class="font-monospace text-uppercase text-body-secondary small mb-0">No other charges · Test mode gateway</p>
                    </div>
                </div>
            </div>
            <p class="small text-body-secondary mt-3 mb-0 d-none d-md-block">Cancel before 17:00 on Mon 30 Nov for a full refund.</p>
        </div>
    </form>
@endsection
