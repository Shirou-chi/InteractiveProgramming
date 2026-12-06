{{-- Module: M1 Member & Access | Owner: Pee Yong Qin | Screen 1.03 Notifications and email preferences (1.03m at 375px) --}}
@extends('layouts.member')

@section('title', 'Notifications')

@php
    // Dummy data (Aisyah Rahman, Student)
    // Filter chips: id, label. They wrap onto a second line on phones.
    $filters = [
        ['id' => 'all', 'label' => 'All · 12'],
        ['id' => 'unread', 'label' => 'Unread · 3'],
        ['id' => 'payments', 'label' => 'Payments'],
        ['id' => 'events', 'label' => 'Events'],
        ['id' => 'penalties', 'label' => 'Penalties'],
    ];

    // Each notification: time, icon + colour, title, text (wraps on phones), unread?
    // Optional: 'pay' (Pay button) or 'link' => [link text, route name].
    // 8 show at first; the "Older" group stays folded behind the "Show older" button.
    $groups = [
        'Today' => [
            [
                'when' => '18:40', 'icon' => 'bi-credit-card', 'colour' => 'warning', 'unread' => true,
                'title' => 'Pay your share · RM4.48',
                'text' => 'Chong Mei Ling split Badminton Court 1 (Tue 24 Nov, 20:00). Pay by Tue 12:00 or she pays the rest.',
                'pay' => 'RM4.48',
            ],
            [
                'when' => '18:22', 'icon' => 'bi-people', 'colour' => 'primary', 'unread' => true,
                'title' => 'Lim Wei Jie joined your open match',
                'text' => 'Pickleball Court 2 · Wed 25 Nov, 18:00 · 3 of 4 players',
            ],
            [
                'when' => '17:00', 'icon' => 'bi-clock', 'colour' => 'info', 'unread' => true,
                'title' => 'Badminton Court 2 in 2 hours',
                'text' => 'Sports Complex GF · check in by 19:15',
            ],
            [
                'when' => '09:00', 'icon' => 'bi-hourglass-split', 'colour' => 'warning', 'unread' => false,
                'title' => 'Event balance due Sat 12 Dec · RM450.00',
                'text' => 'Inter-faculty Futsal Cup (Sat 19 Dec) · the other 50% is due 7 days before the event',
                'link' => ['Pay balance', 'payment.event-deposit'],
            ],
        ],
        'Earlier' => [
            [
                'when' => 'Sun', 'icon' => 'bi-calendar-check', 'colour' => 'success', 'unread' => false,
                'title' => 'Event request approved',
                'text' => 'Inter-faculty Futsal Cup · Sat 19 Dec · 50% deposit RM450.00 by Mon 7 Dec',
            ],
            [
                'when' => 'Sat', 'icon' => 'bi-slash-circle', 'colour' => 'danger', 'unread' => false,
                'title' => 'Booking paused until Tue 24 Nov, 23:59',
                'text' => 'No-show at Badminton Court 3, Sat 21 Nov 19:00 · 3-day ban. You can appeal.',
                'link' => ['View penalty', 'member.penalty'],
            ],
            [
                'when' => 'Sat', 'icon' => 'bi-arrow-counterclockwise', 'colour' => 'info', 'unread' => false,
                'title' => 'Refund sent · RM134.50',
                'text' => 'Futsal Court 1 closed for Tarcian Run · Visa 4421',
            ],
            [
                'when' => 'Sep', 'icon' => 'bi-chat-left-text', 'colour' => 'danger', 'unread' => false,
                'title' => 'Appeal rejected · late racket return',
                'text' => 'The racket came back 40 min late, so the penalty stays.',
                'link' => ['View penalty', 'member.penalty'],
            ],
        ],
        'Older' => [
            [
                'when' => 'Sep', 'icon' => 'bi-exclamation-circle', 'colour' => 'warning', 'unread' => false,
                'title' => 'Late equipment return',
                'text' => 'Badminton racket returned 40 min late · you can appeal',
            ],
            [
                'when' => 'Aug', 'icon' => 'bi-calendar-x', 'colour' => 'danger', 'unread' => false,
                'title' => 'Event request not approved',
                'text' => 'Football Field · Sat 15 Aug · the field is closed for turf repair that week',
            ],
            [
                'when' => 'Mar', 'icon' => 'bi-check-circle', 'colour' => 'success', 'unread' => false,
                'title' => 'Appeal approved · ban lifted',
                'text' => 'No-show at Gym Session 2 · the 3-day ban is off your record',
            ],
            [
                'when' => 'Mar', 'icon' => 'bi-slash-circle', 'colour' => 'danger', 'unread' => false,
                'title' => 'Booking paused for 3 days',
                'text' => 'No-show at Gym Session 2 · you can appeal',
            ],
        ],
    ];

    // Email preferences: id, label, on?
    $emailPrefs = [
        ['id' => 'pref-reminders', 'label' => 'Booking reminders', 'on' => true],
        ['id' => 'pref-events', 'label' => 'Event decisions', 'on' => true],
        ['id' => 'pref-matches', 'label' => 'Open-match joins', 'on' => false],
        ['id' => 'pref-split', 'label' => 'Split-payment requests', 'on' => true],
        ['id' => 'pref-refunds', 'label' => 'Refunds and receipts', 'on' => true],
        ['id' => 'pref-facilities', 'label' => 'New facilities', 'on' => false],
    ];
@endphp

@section('content')
    {{-- Page header: full width, then the columns start --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Notifications</h1>
        <p class="text-body-secondary mb-0">Booking reminders, event decisions, open-match joins, split payments and ban notices.</p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: the list. Right: email preferences. card-stack on both: the shorter column's card grows to the same bottom. --}}
        <div class="col-lg-8 card-stack">
            <section class="card" aria-label="Notification list">
                <div class="card-body">
                    {{-- Filter chips (radio buttons). Prototype: they don't filter yet. --}}
                    <div class="d-flex flex-wrap gap-2 mb-2" role="group" aria-label="Filter notifications">
                        @foreach ($filters as $filter)
                            <input type="radio" class="btn-check" name="filter" id="filter-{{ $filter['id'] }}" @checked($loop->first)>
                            <label class="btn btn-sm chip" for="filter-{{ $filter['id'] }}">{{ $filter['label'] }}</label>
                        @endforeach
                    </div>

                    @foreach ($groups as $group => $items)
                        {{-- The "Older" group starts folded; the "Show older" button under the list opens it --}}
                        <div @if ($group === 'Older') id="older-notifications" class="collapse" @endif>
                            <h2 class="overline mt-4 mb-1">{{ $group }}</h2>
                            @foreach ($items as $item)
                                {{-- Phones: a payment request is a highlighted card with one big Pay button (1.03m) --}}
                                @isset($item['pay'])
                                    <div class="d-md-none border border-warning rounded-4 bg-warning-subtle p-3 my-2">
                                        <div class="d-flex gap-3 mb-3">
                                            <span class="font-monospace text-warning">{{ $item['when'] }}</span>
                                            <div>
                                                <div class="fw-medium">{{ $item['title'] }}</div>
                                                <small class="text-body-secondary">{{ $item['text'] }}</small>
                                            </div>
                                        </div>
                                        <a href="{{ route('payment.split-status') }}" class="btn btn-primary btn-sm w-100">Pay {{ $item['pay'] }}</a>
                                    </div>
                                @endisset

                                {{-- time | icon (768px and up) | title and text --}}
                                <div class="{{ isset($item['pay']) ? 'd-none d-md-flex' : 'd-flex' }} align-items-start gap-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                                    <span class="font-monospace small text-body-secondary m1-time pt-1">{{ $item['when'] }}</span>
                                    <span class="d-none d-md-inline-flex rounded-3 p-2 bg-{{ $item['colour'] }}-subtle text-{{ $item['colour'] }}" aria-hidden="true">
                                        <i class="bi {{ $item['icon'] }} fs-5"></i>
                                    </span>
                                    <div>
                                        <div class="fw-medium">
                                            {{ $item['title'] }}
                                            @if ($item['unread'])
                                                <span class="dot text-info ms-2 d-none d-md-inline-block"></span><span class="visually-hidden">(unread)</span>
                                            @endif
                                        </div>
                                        <small class="text-body-secondary">{{ $item['text'] }}</small>
                                        @isset($item['link'])
                                            <div class="mt-1"><a href="{{ route($item['link'][1]) }}" class="small">{{ $item['link'][0] }}</a></div>
                                        @endisset
                                        @isset($item['pay'])
                                            <div class="d-flex gap-2 mt-3">
                                                <a href="{{ route('payment.split-status') }}" class="btn btn-primary btn-sm">Pay {{ $item['pay'] }}</a>
                                                <a href="{{ route('booking.my-bookings') }}" class="btn btn-secondary btn-sm">View booking</a>
                                            </div>
                                        @endisset
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach

                    <button class="btn btn-secondary btn-sm mt-3" type="button" data-bs-toggle="collapse" data-bs-target="#older-notifications"
                            aria-expanded="false" aria-controls="older-notifications">
                        Show older
                    </button>
                </div>
            </section>
        </div>

        {{-- Phones (1.03m): folded away behind an "Email preferences" button. 768px and up: always open. --}}
        <div class="col-lg-4 card-stack">
            <button class="btn btn-secondary w-100 d-md-none" type="button" data-bs-toggle="collapse" data-bs-target="#email-prefs" aria-expanded="false" aria-controls="email-prefs">
                <i class="bi bi-envelope me-1" aria-hidden="true"></i> Email preferences
            </button>
            <div class="collapse d-md-flex flex-column" id="email-prefs">
                {{-- Prototype: saving only reloads the page. Add method="post", @csrf and name="" when the backend exists. --}}
                <form class="card flex-grow-1" action="{{ route('member.notifications') }}" method="get" aria-labelledby="email-title">
                    <div class="card-body">
                        <h2 id="email-title" class="h3 mb-1">Email me about</h2>
                        <p class="small text-body-secondary mb-2">Everything shows here. Pick what also goes to your inbox.</p>
                        @foreach ($emailPrefs as $pref)
                            <div class="d-flex align-items-center justify-content-between py-3 border-bottom">
                                <label for="{{ $pref['id'] }}">{{ $pref['label'] }}</label>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input fs-4" type="checkbox" role="switch" id="{{ $pref['id'] }}" @checked($pref['on'])>
                                </div>
                            </div>
                        @endforeach
                        <div class="d-flex align-items-center justify-content-between pt-3">
                            <span>Ban and appeal notices</span>
                            <span class="small text-body-secondary">Always on</span>
                        </div>
                    </div>
                    <div class="card-footer px-4 py-3">
                        <button type="submit" class="btn btn-secondary w-100">Save preferences</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
