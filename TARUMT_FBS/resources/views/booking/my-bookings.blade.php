{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.06 My Bookings (3.06m at 375px) --}}
@extends('layouts.member')

@section('title', 'My bookings')

@php
    // Dummy data: Aisyah Rahman's upcoming bookings
    $filters = ['Upcoming · 3', 'Past', 'Cancelled'];

    // badges = list of [status-badge type, label]; actions = [main button, second link]
    $bookings = [
        ['day' => 'Mon', 'date' => 23, 'name' => 'Badminton Court 2', 'time' => '19:00', 'place' => 'Sports Complex GF',
         'code' => 'BK-2611-04830', 'badges' => [['confirmed', null]], 'sub' => '',
         'main' => ['Show QR', route('booking.ticket')], 'second' => ['Cancel', route('booking.cancel-reschedule')]],
        ['day' => 'Tue', 'date' => 24, 'name' => 'Badminton Court 1', 'time' => '20:00', 'place' => 'Split 4 ways',
         'code' => 'BK-2611-04911', 'badges' => [['on-hold', 'On hold'], ['partly-paid', '2 of 4 paid']], 'sub' => 'Split · 2 of 4 paid',
         'main' => ['View split', route('payment.split-status')], 'second' => ['Reschedule', route('booking.cancel-reschedule')]],
        ['day' => 'Wed', 'date' => 25, 'name' => 'Pickleball Court 2', 'time' => '18:00', 'place' => 'Open match · 3 of 4',
         'code' => 'BK-2611-04952', 'badges' => [['confirmed', null]], 'sub' => 'Open match · 3 of 4',
         'main' => ['Show QR', route('booking.ticket')], 'second' => ['Manage match', route('booking.open-match')]],
    ];

    // Event requests (details on /events). amount = what's due next, link = the next step.
    $events = [
        ['name' => 'Futsal Cup 2026', 'sub' => 'Football Field · Sat 19 Dec · deposit due Mon 7 Dec', 'amount' => 'RM450.00',
         'badge' => ['confirmed', 'Approved'], 'link' => ['Pay deposit', route('payment.event-deposit')]],
        ['name' => 'FOCS Badminton Club day', 'sub' => 'Badminton Hall · Sat 12 Dec · Sports Office replies in ~3 days', 'amount' => '',
         'badge' => ['pending', null], 'link' => null],
    ];
@endphp

@section('content')
    {{-- Page header + the one main action --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">My bookings</h1>
            <p class="text-body-secondary mb-0">3 coming up. Show the QR at the counter within 15 minutes of your start time.</p>
        </div>
        <a href="{{ route('facility.browse') }}" class="btn btn-primary">Book a court</a>
    </header>

    {{-- Filter chips. Prototype: they don't filter yet. --}}
    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Filter bookings">
        @foreach ($filters as $filter)
            <a href="{{ route('booking.my-bookings') }}" class="btn btn-sm chip {{ $loop->first ? 'active' : '' }}"
               @if ($loop->first) aria-current="page" @endif>{{ $filter }}</a>
        @endforeach
    </nav>

    {{-- 768px and up: one card per booking, date block on the left, buttons on the right --}}
    <div class="d-none d-md-flex flex-column gap-4">
        @foreach ($bookings as $booking)
            <article class="card flex-row overflow-hidden">
                <div class="m3-date d-flex flex-column justify-content-center bg-body-secondary">
                    <span class="small text-body-secondary">{{ $booking['day'] }}</span>
                    <span class="font-heading fs-2 fw-bold lh-1">{{ $booking['date'] }}</span>
                    <span class="small text-body-secondary">Nov</span>
                </div>
                <div class="card-body d-flex flex-wrap align-items-center gap-3 px-4">
                    <div class="me-auto">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h2 class="h3 mb-0">{{ $booking['name'] }}</h2>
                            @foreach ($booking['badges'] as $badge)
                                <x-status-badge :type="$badge[0]" :label="$badge[1]" />
                            @endforeach
                        </div>
                        <p class="mb-0">
                            <span class="font-monospace fw-medium">{{ $booking['time'] }}</span>
                            <span class="text-body-secondary"> · {{ $booking['place'] }} · </span>
                            <span class="font-monospace small text-body-secondary">{{ $booking['code'] }}</span>
                        </p>
                    </div>
                    {{-- Two fixed-width button columns, so the buttons line up from card to card --}}
                    <div class="m3-actions">
                        <a href="{{ $booking['main'][1] }}" class="btn btn-secondary">{{ $booking['main'][0] }}</a>
                        <a href="{{ $booking['second'][1] }}" class="btn btn-link text-body fw-semibold text-decoration-none">{{ $booking['second'][0] }}</a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    {{-- Phone (3.06m): next booking as a ticket, the rest as short rows --}}
    <div class="d-md-none">
        @php $next = $bookings[0]; @endphp
        <x-ticket layout="vertical" facility="Badminton" venue="Sports Complex GF" start="19:00" end="20:00" court="02"
                  check-in-by="19:15" :code="$next['code']" status="confirmed" class="mb-3" />

        @foreach (array_slice($bookings, 1) as $booking)
            <a href="{{ $booking['main'][1] }}" class="d-flex align-items-center gap-3 py-3 border-bottom text-body text-decoration-none">
                <span class="lh-sm">
                    <span class="d-block small text-body-secondary">{{ $booking['day'] }}</span>
                    <span class="fs-4">{{ $booking['date'] }}</span>
                </span>
                <span class="flex-grow-1 ms-2">
                    <span class="d-block">{{ $booking['name'] }}</span>
                    <small class="{{ $booking['badges'][0][0] === 'on-hold' ? 'text-warning' : 'text-body-secondary' }}">{{ $booking['sub'] }}</small>
                </span>
                <x-status-badge :type="$booking['badges'][0][0]" :label="$booking['badges'][0][1]" />
            </a>
        @endforeach
    </div>

    {{-- Event requests: short list here, full details on /events --}}
    <section class="mt-5" aria-labelledby="events-title">
        <h2 id="events-title" class="h3 mb-3">Event requests</h2>
        <div class="card">
            <div class="card-body py-2">
                @foreach ($events as $event)
                    {{-- name | amount due | status: fixed columns so they line up --}}
                    <div class="money-row money-row-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                        <div>
                            <p class="fw-semibold mb-0">{{ $event['name'] }}</p>
                            <p class="small text-body-secondary mb-0">
                                {{ $event['sub'] }}
                                @if ($event['link'])
                                    · <a href="{{ $event['link'][1] }}" class="link-light">{{ $event['link'][0] }}</a>
                                @endif
                            </p>
                        </div>
                        <span class="money-row-amount">{{ $event['amount'] }}</span>
                        <x-status-badge :type="$event['badge'][0]" :label="$event['badge'][1]" />
                    </div>
                @endforeach
            </div>
            <div class="card-footer px-4 py-3">
                <a href="{{ route('booking.event-status') }}" class="link-light">See all event requests</a>
            </div>
        </div>
    </section>

    <p class="d-flex gap-2 small text-body-secondary mt-4 mb-0">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        Cancel before 17:00 on the day for a full refund. Reschedule once, up to 2 h before start.
    </p>
@endsection
