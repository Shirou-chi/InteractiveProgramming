{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.10 Event request status --}}
@extends('layouts.member')

@section('title', 'Event requests')

@php
    // Dummy data: Aisyah Rahman's three event requests, one of each status.
    // This page sits under Bookings (My bookings links here); new requests start from a facility page.
    $payments = [
        ['label' => 'Deposit (50%)', 'due' => 'Due Mon 7 Dec', 'amount' => 'RM450.00', 'pill' => 'warning', 'pillText' => 'Due in 14 days', 'now' => true],
        ['label' => 'Balance', 'due' => 'Due Sat 12 Dec', 'amount' => 'RM450.00', 'pill' => 'neutral', 'pillText' => 'Not yet due', 'now' => false],
    ];
@endphp

@section('content')
    {{-- Page header --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Event requests</h1>
            <p class="text-body-secondary mb-0">Approved requests show what to pay and when. Pending ones wait for the Sports Office.</p>
        </div>
        <a href="{{ route('facility.browse') }}" class="btn btn-secondary">New request from a facility</a>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: the approved request with the page's one main action. h-100 = same bottom as the right column. --}}
        <div class="col-lg-7">
            <article class="card h-100" aria-labelledby="futsal-title">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-start gap-2 mb-3">
                        <div class="me-auto">
                            <h2 id="futsal-title" class="h3 mb-1">Inter-faculty Futsal Cup 2026</h2>
                            <p class="text-body-secondary mb-0">Football Field · Sat 19 Dec · <span class="font-monospace text-nowrap">08:00-18:00</span></p>
                        </div>
                        <x-status-badge type="confirmed" label="Approved" />
                    </div>

                    @foreach ($payments as $payment)
                        {{-- label | amount | status: fixed columns so both amounts line up --}}
                        <div class="money-row money-row-3 py-3 border-top">
                            <div>
                                <p class="fw-semibold mb-0">{{ $payment['label'] }}</p>
                                <p class="small mb-0 {{ $payment['now'] ? 'text-warning' : 'text-body-secondary' }}">{{ $payment['due'] }}</p>
                            </div>
                            <span class="money-row-amount">{{ $payment['amount'] }}</span>
                            <span class="pill pill-dot pill-{{ $payment['pill'] }}">{{ $payment['pillText'] }}</span>
                        </div>
                    @endforeach

                    {{-- Extras behind a collapse so the card stays short --}}
                    <button class="btn btn-link p-0 mt-2 text-body text-decoration-underline" type="button"
                            data-bs-toggle="collapse" data-bs-target="#futsal-more" aria-expanded="false" aria-controls="futsal-more">
                        More details
                    </button>
                    <ul id="futsal-more" class="collapse small text-body-secondary mt-3 mb-0 ps-3">
                        <li>Note from Nurul Huda: tents from the Sports Office store. Lights off at 18:00.</li>
                        <li>Request <span class="font-monospace">EV-2611-0042</span>, approved Mon 23 Nov.</li>
                        <li><a href="#" class="link-light">Download the approval letter (PDF)</a></li>
                    </ul>
                </div>
                <div class="card-footer px-4 py-3">
                    <a href="{{ route('payment.event-deposit') }}" class="btn btn-primary">Pay deposit RM450.00</a>
                </div>
            </article>
        </div>

        {{-- Right: pending and rejected. card-stack = the last card grows so both columns end on one line. --}}
        <div class="col-lg-5 card-stack">
            <article class="card" aria-labelledby="focs-title">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-start gap-2 mb-2">
                        <div class="me-auto">
                            <h2 id="focs-title" class="h3 mb-1">FOCS Badminton Club day</h2>
                            <p class="text-body-secondary mb-0">Badminton Hall · Sat 12 Dec · <span class="font-monospace text-nowrap">09:00-12:00</span></p>
                        </div>
                        <x-status-badge type="pending" />
                    </div>
                    <p class="small text-body-secondary mb-0">Sent Mon 23 Nov, 10:14. Replies usually take 3 working days.</p>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <a href="{{ route('booking.event-request') }}" class="btn btn-secondary btn-sm">Edit</a>
                    <button type="button" class="btn btn-link btn-sm text-body fw-semibold text-decoration-none">Withdraw</button>
                </div>
            </article>

            <article class="card" aria-labelledby="run-title">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-start gap-2 mb-2">
                        <div class="me-auto">
                            <h2 id="run-title" class="h3 mb-1">Night run training</h2>
                            <p class="text-body-secondary mb-0">Track · Fri 27 Nov · <span class="font-monospace text-nowrap">20:00-22:00</span></p>
                        </div>
                        <x-status-badge type="failed" label="Rejected" />
                    </div>
                    <p class="small mb-0"><span class="text-danger">Reason:</span> the track closes at 21:00 and has no lights after that. Try 18:00-20:00 on the same day.</p>
                </div>
                <div class="card-footer px-4 py-3">
                    <a href="{{ route('booking.event-request') }}" class="btn btn-secondary btn-sm">Request 18:00-20:00 instead</a>
                </div>
            </article>
        </div>
    </div>
@endsection
