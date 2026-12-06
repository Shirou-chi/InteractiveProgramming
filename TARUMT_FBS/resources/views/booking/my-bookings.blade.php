{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.06 My Bookings (3.06m at 375px) --}}
@extends('layouts.member')

@section('title', 'My bookings')

@php
    // Dummy data: Aisyah Rahman's upcoming bookings
    $filters = [
        ['label' => 'Upcoming · 3', 'short' => 'Upcoming · 3', 'phone' => true],
        ['label' => 'Past', 'short' => 'Past', 'phone' => true],
        ['label' => 'Cancelled', 'short' => 'Cancelled', 'phone' => false],
        ['label' => 'Event requests', 'short' => 'Events', 'phone' => true],
    ];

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
@endphp

@section('content')
    <x-page-header number="01" overline="My bookings" title="3 coming up." class="d-none d-md-block">
        <p class="text-body-secondary w-100 mb-0">Show the QR at the counter within 15 minutes of your start time.</p>
        <a href="{{ route('facility.browse') }}" class="btn btn-primary btn-sm">Book a court</a>
    </x-page-header>

    {{-- Filter chips. Prototype: they don't filter yet. --}}
    <nav class="d-flex flex-wrap gap-2 mb-4 mb-md-5" aria-label="Filter bookings">
        @foreach ($filters as $filter)
            <a href="{{ route('booking.my-bookings') }}" class="btn btn-sm rounded-pill {{ $loop->first ? 'btn-primary' : 'btn-secondary' }} {{ $filter['phone'] ? '' : 'd-none d-md-inline-block' }}"
               @if ($loop->first) aria-current="page" @endif>
                <span class="d-md-none">{{ $filter['short'] }}</span><span class="d-none d-md-inline">{{ $filter['label'] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- 768px and up: one card per booking, date block on the left --}}
    <div class="d-none d-md-block">
        @foreach ($bookings as $booking)
            <article class="card flex-row overflow-hidden mb-4 mb-lg-5">
                <div class="m3-date d-flex flex-column justify-content-center {{ $loop->first ? 'bg-primary text-dark border-0' : 'bg-body-secondary' }}">
                    <span class="font-monospace text-uppercase">{{ $booking['day'] }}</span>
                    <span class="font-heading display-6 fw-bold lh-1">{{ $booking['date'] }}</span>
                    <span class="font-monospace text-uppercase">Nov</span>
                </div>
                <div class="card-body d-flex flex-wrap align-items-center gap-3 px-4">
                    <div class="me-auto">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h2 class="h3 fw-medium mb-0">{{ $booking['name'] }}</h2>
                            @foreach ($booking['badges'] as $badge)
                                <x-status-badge :type="$badge[0]" :label="$badge[1]" />
                            @endforeach
                        </div>
                        <p class="d-flex align-items-baseline gap-3 mb-1">
                            <span class="font-heading fs-1 fw-bold">{{ $booking['time'] }}</span>
                            <span class="text-body-secondary">{{ $booking['place'] }}</span>
                        </p>
                        <span class="font-monospace small text-body-secondary">{{ $booking['code'] }}</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ $booking['main'][1] }}" class="btn {{ $loop->first ? 'btn-primary' : 'btn-secondary' }}">{{ $booking['main'][0] }}</a>
                        <a href="{{ $booking['second'][1] }}" class="btn btn-link fw-semibold text-decoration-none">{{ $booking['second'][0] }}</a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    {{-- Phone (3.06m): next booking as a ticket, the rest as short rows --}}
    <div class="d-md-none">
        @php $next = $bookings[0]; @endphp
        <x-ticket facility="Badminton" venue="Sports Complex GF" start="19:00" end="20:00" court="02"
                  check-in-by="19:15" :code="$next['code']" status="confirmed" class="mb-4" />

        @foreach (array_slice($bookings, 1) as $booking)
            <a href="{{ $booking['main'][1] }}" class="d-flex align-items-center gap-3 py-3 border-bottom text-body text-decoration-none">
                <span class="lh-sm">
                    <span class="d-block font-monospace text-uppercase small text-body-secondary">{{ $booking['day'] }}</span>
                    <span class="fs-3">{{ $booking['date'] }}</span>
                </span>
                <span class="flex-grow-1 ms-2">
                    <span class="d-block">{{ $booking['name'] }}</span>
                    <small class="{{ $booking['badges'][0][0] === 'on-hold' ? 'text-warning' : 'text-body-secondary' }}">{{ $booking['sub'] }}</small>
                </span>
                <x-status-badge :type="$booking['badges'][0][0]" :label="$booking['badges'][0][1]" />
            </a>
        @endforeach
    </div>

    <p class="d-flex gap-2 small text-body-secondary mt-4 mb-0">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        Cancel before 17:00 on the day for a full refund. Reschedule once, up to 2 h before start.
    </p>
@endsection
