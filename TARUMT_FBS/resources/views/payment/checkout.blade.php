{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.01 Checkout with full price breakdown (4.01m at 375px) --}}
@extends('layouts.member')

@section('title', 'Checkout')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Daniel Wong (Alumni) books Badminton Court 3, Mon 30 Nov 19:00
    // Family ticked on 3.02 don't change a court's price, so there's no family line here. Add one, e.g.
    // ['label' => 'Family guest · Ethan Wong (child)', 'amount' => ...], only when a facility charges per guest.
    $lines = [
        ['label' => 'Badminton Court 3 · 1 h · Alumni', 'amount' => 'RM15.00'],
        ['label' => 'Equipment', 'amount' => 'RM0.00'],
        ['label' => 'Promo', 'amount' => 'RM0.00'],
        ['label' => 'SST 6% on RM15.00', 'amount' => 'RM0.90'],
        ['label' => 'Platform fee', 'amount' => 'RM2.00'],
    ];
    $total = 'RM17.90';

    $methods = [
        ['id' => 'fpx', 'name' => 'FPX online banking', 'sub' => 'Maybank2u, CIMB Clicks, RHB...', 'checked' => true],
        ['id' => 'card', 'name' => 'Card', 'sub' => 'Visa, Mastercard', 'checked' => false],
        ['id' => 'ewallet', 'name' => 'E-wallet', 'sub' => 'Touch \'n Go, GrabPay', 'checked' => false],
    ];
@endphp

@section('content')
    {{-- Page header: what you're paying for, then the steps (pay is the current step) --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Check and pay</h1>
        <p class="text-body-secondary mb-3">Badminton Court 3 · Mon 30 Nov, 19:00-20:00 · peak hour · 4 players</p>
        <ol class="list-unstyled d-flex align-items-center gap-2 mb-0" aria-label="Booking steps">
            <li class="d-flex align-items-center gap-2"><span class="step-num active"><i class="bi bi-check-lg" aria-hidden="true"></i></span>Slot <span class="visually-hidden">(done)</span></li>
            <li class="step-line active" aria-hidden="true"></li>
            <li class="d-flex align-items-center gap-2"><span class="step-num active"><i class="bi bi-check-lg" aria-hidden="true"></i></span>Extras <span class="visually-hidden">(done)</span></li>
            <li class="step-line active" aria-hidden="true"></li>
            <li class="d-flex align-items-center gap-2" aria-current="step"><span class="step-num active">3</span>Pay</li>
        </ol>
    </header>

    {{-- Prototype: the form only moves to the gateway screen --}}
    <form action="{{ route('payment.gateway') }}" method="get" class="row g-4 g-xl-5">
        {{-- Left: how to pay, then promo code and split. card-stack: the last card grows so both columns end on one line. --}}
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
                    {{-- Promo code (error state: SUKAN10 has ended) --}}
                    <h2 id="promo-title" class="h3 mb-3">Promo code</h2>
                    <label for="promo" class="form-label">Code</label>
                    <div class="d-flex gap-2 align-items-start mb-4">
                        <div class="flex-grow-1">
                            <input type="text" id="promo" name="promo" class="form-control is-invalid" value="SUKAN10" aria-describedby="promo-error">
                            <div id="promo-error" class="invalid-feedback">SUKAN10 ended on Fri 20 Nov. Your price hasn't changed.</div>
                        </div>
                        <button type="button" class="btn btn-secondary">Apply</button>
                    </div>

                    {{-- Split the bill --}}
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

        {{-- Right: the price breakdown (same Summary pattern as 4.06). The total sits on the bottom edge (mt-auto),
             the Pay button is pinned in the card footer. On phones this card comes last, so Pay ends the page. --}}
        <div class="col-lg-5">
            <section class="card h-100" aria-labelledby="summary-title">
                <div class="card-body d-flex flex-column">
                    <h2 id="summary-title" class="h3 mb-3">Summary</h2>
                    <dl class="mb-0 flex-grow-1 d-flex flex-column">
                        @foreach ($lines as $line)
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">{{ $line['label'] }}</dt>
                                <dd class="money-row-amount mb-0">{{ $line['amount'] }}</dd>
                            </div>
                        @endforeach
                        <div class="money-row pt-3 mt-auto border-top">
                            <dt class="fw-semibold">Total to pay</dt>
                            <dd class="money-row-amount fs-3 mb-0">{{ $total }}</dd>
                        </div>
                    </dl>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-primary w-100 mb-2">Pay {{ $total }}</button>
                    <p class="small text-body-secondary mb-0">No other charges. Cancel before 17:00 on Mon 30 Nov for a full refund. Test mode gateway.</p>
                </div>
            </section>
        </div>
    </form>
@endsection
