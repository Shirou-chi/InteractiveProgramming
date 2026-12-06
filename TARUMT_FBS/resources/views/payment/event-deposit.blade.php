{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.06 Event payment: deposit and balance --}}
@extends('layouts.member')

@section('title', 'Event payment')

@php
    // Dummy data: Aisyah Rahman's approved event request (Football Field, club rate)
    // Two payments. 'current' = the one to pay now (it gets the Pay button).
    $steps = [
        ['title' => 'Deposit (50%)', 'due' => 'Due Mon 7 Dec', 'amount' => 'RM450.00', 'pill' => 'warning', 'pillText' => 'Due in 14 days', 'current' => true],
        ['title' => 'Balance', 'due' => 'Due Sat 12 Dec, 7 days before the event', 'amount' => 'RM450.00', 'pill' => 'neutral', 'pillText' => 'Not yet due', 'current' => false],
    ];

    $summary = [
        ['label' => 'Football Field · club rate', 'amount' => 'RM849.06'],
        ['label' => 'SST 6%', 'amount' => 'RM50.94'],
        ['label' => 'Platform fee', 'amount' => 'RM0.00', 'note' => 'Waived'],
    ];
@endphp

@section('content')
    {{-- Page header: the event, then the columns start --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Pay for Futsal Cup 2026</h1>
        <p class="text-body-secondary mb-0">Football Field · Sat 19 Dec, 08:00-18:00 · request approved Mon 23 Nov</p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: what to pay and when, plus the deposit refund rule in the footer.
             Both cards are h-100, so they share a top and bottom edge from 992 px. --}}
        <div class="col-lg-7">
            <section class="card h-100" aria-labelledby="plan-title">
                <div class="card-body">
                    <h2 id="plan-title" class="h3 mb-3">Payment plan</h2>
                    @foreach ($steps as $step)
                        <div class="py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            {{-- label | amount | status: fixed columns so both amounts line up --}}
                            <div class="money-row money-row-3">
                                <div>
                                    <p class="fw-semibold mb-0">{{ $step['title'] }}</p>
                                    <p class="small mb-0 {{ $step['current'] ? 'text-warning' : 'text-body-secondary' }}">{{ $step['due'] }}</p>
                                </div>
                                <span class="money-row-amount fs-5">{{ $step['amount'] }}</span>
                                <span class="pill pill-dot pill-{{ $step['pill'] }}">{{ $step['pillText'] }}</span>
                            </div>
                            @if ($step['current'])
                                <p class="small text-body-secondary mt-2 mb-3">Pay by then to keep the date. If it's late, the request is cancelled.</p>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ route('payment.gateway') }}" class="btn btn-primary">Pay deposit RM450.00</a>
                                    <a href="{{ route('payment.split-pick') }}" class="btn btn-secondary">Split with committee</a>
                                </div>
                            @endif
                        </div>
                    @endforeach

                    {{-- Extras behind a collapse so the plan stays short --}}
                    <button class="btn btn-link p-0 mt-2 text-body text-decoration-underline" type="button"
                            data-bs-toggle="collapse" data-bs-target="#plan-more" aria-expanded="false" aria-controls="plan-more">
                        More details
                    </button>
                    <ul id="plan-more" class="collapse small text-body-secondary mt-3 mb-0 ps-3">
                        <li>Request <span class="font-monospace">EV-2611-0042</span>, approved Mon 23 Nov.</li>
                        <li>We remind you 3 days and 1 day before each deadline.</li>
                        <li>On the day: check in by <span class="font-monospace">07:45</span>. Nothing more to pay.</li>
                    </ul>
                </div>
                <div class="card-footer small text-body-secondary d-flex gap-2 px-4 py-3">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Cancel by Sat 5 Dec to get half the deposit back. After that the deposit is kept.</span>
                </div>
            </section>
        </div>

        {{-- Right: the price breakdown. If this card is stretched, "Left to pay" sits on the bottom edge (mt-auto). --}}
        <div class="col-lg-5">
            <section class="card h-100" aria-labelledby="summary-title">
                <div class="card-body d-flex flex-column">
                    <h2 id="summary-title" class="h3 mb-3">Summary</h2>
                    <dl class="mb-0 flex-grow-1 d-flex flex-column">
                        @foreach ($summary as $line)
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">
                                    {{ $line['label'] }}
                                    @if (! empty($line['note']))
                                        <span class="pill pill-success ms-1">{{ $line['note'] }}</span>
                                    @endif
                                </dt>
                                <dd class="money-row-amount mb-0">{{ $line['amount'] }}</dd>
                            </div>
                        @endforeach
                        <div class="money-row py-2 border-top mt-2">
                            <dt class="fw-normal">Event total</dt>
                            <dd class="money-row-amount mb-0">RM900.00</dd>
                        </div>
                        <div class="money-row py-2 mb-2">
                            <dt class="fw-normal text-body-secondary">Paid so far</dt>
                            <dd class="money-row-amount mb-0">RM0.00</dd>
                        </div>
                        <div class="money-row pt-3 mt-auto border-top">
                            <dt class="fw-semibold">Left to pay</dt>
                            <dd class="money-row-amount fs-3 mb-0">RM900.00</dd>
                        </div>
                    </dl>
                </div>
            </section>
        </div>
    </div>
@endsection
