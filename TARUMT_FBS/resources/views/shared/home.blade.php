{{-- Module: Shared | Owner: whole team | Screen S.02 Member home (S.02m at 375px) --}}
@extends('layouts.member')

@section('title', 'Home')

@php
    // Dummy data (Aisyah Rahman, Student)
    // Home shows what's next, what to do, what's free tonight, and the latest activity (full list on Notifications).
    $tonight = [
        ['label' => 'Free courts', 'sub' => 'after 19:00', 'number' => 14],
        ['label' => 'Gym spots', 'sub' => 'Session 2 · 17:00', 'number' => 12],
        ['label' => 'Open matches', 'sub' => 'need 1-2 players', 'number' => 3],
    ];

    $bookAgain = [
        ['photo' => 'badminton1.jpg', 'name' => 'Badminton Hall', 'place' => 'Sports Complex GF', 'text' => '5 courts free at 20:00'],
        ['photo' => 'gym2.jpg', 'name' => 'Gymnasium', 'place' => 'Sports Complex 1F', 'text' => '12 spots at 17:00'],
        ['photo' => 'pickleball1.jpg', 'name' => 'Pickleball', 'place' => 'Skyfield 6F', 'text' => '2 courts free at 18:00'],
        ['photo' => 'swimming.jpg', 'name' => 'Swimming Pool', 'place' => 'Club House GF', 'text' => '9 spots at 19:00'],
    ];

    // Latest activity: when | dot colour | what happened | detail line
    $activity = [
        ['when' => '18:38', 'dot' => 'text-primary', 'title' => 'Lim Wei Jie joined your open match', 'sub' => 'Pickleball Court 2 · Wed 18:00 · 3 of 4 players'],
        ['when' => '17:41', 'dot' => 'text-warning', 'title' => 'Pay your share · RM4.48', 'sub' => 'Badminton Court 1, split by Chong Mei Ling · due Tue 12:00'],
        ['when' => 'Sun', 'dot' => 'text-success', 'title' => 'Event request approved', 'sub' => 'Inter-faculty Futsal Cup · Sat 19 Dec · deposit by Mon 7 Dec'],
        ['when' => 'Sat', 'dot' => 'text-info', 'title' => 'Refund sent · RM134.50', 'sub' => 'Futsal Court 1 closed for Tarcian Run'],
    ];
@endphp

@section('content')
    {{-- Page header: greeting + the one main action --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Good evening, Aisyah.</h1>
            <p class="text-body-secondary mb-0">Your next booking is tonight at 19:00.</p>
        </div>
        <a href="{{ route('facility.browse') }}" class="btn btn-primary">Book a court</a>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: next booking. The ticket grows so its bottom meets the right column's bottom; its buttons sit
             inside the ticket, so the ticket box itself lines up with the card next to it. --}}
        <section class="col-lg-7 d-flex flex-column" aria-labelledby="next-up">
            <h2 id="next-up" class="h3 mb-3">Next up</h2>
            <x-ticket facility="Badminton Hall" venue="Sports Complex GF" start="19:00" end="20:00" court="02"
                      players="4" check-in-by="19:15" paid="Free" code="BK-2611-04830" status="confirmed" class="flex-grow-1">
                <a href="{{ route('booking.ticket') }}" class="btn btn-secondary">Open ticket</a>
                <a href="{{ route('booking.cancel-reschedule') }}" class="btn btn-secondary">Reschedule or cancel</a>
            </x-ticket>
        </section>

        {{-- Right: one thing to do, then what's free tonight --}}
        <div class="col-lg-5 card-stack">
            <section aria-labelledby="to-do">
                <h2 id="to-do" class="h3 mb-3">To do</h2>
                <div class="card">
                    <div class="card-body d-flex align-items-center gap-3">
                        <i class="bi bi-credit-card fs-4 text-warning" aria-hidden="true"></i>
                        <div class="flex-grow-1">
                            <p class="fw-medium mb-0">Pay your share: <span class="font-monospace">RM4.48</span></p>
                            <p class="small text-body-secondary mb-0">Badminton Court 1, split by Chong Mei Ling · due Tue 12:00</p>
                        </div>
                        <a href="{{ route('payment.split-status') }}" class="btn btn-secondary" aria-label="Pay your share, RM4.48">Pay</a>
                    </div>
                </div>
            </section>

            <section class="d-flex flex-column" aria-labelledby="tonight">
                <h2 id="tonight" class="h3 mb-3">Tonight</h2>
                <div class="card flex-grow-1">
                    <ul class="list-group list-group-flush">
                        @foreach ($tonight as $row)
                            <li class="list-group-item bg-transparent money-row py-3 px-4">
                                <span>
                                    <span class="d-block">{{ $row['label'] }}</span>
                                    <small class="text-body-secondary">{{ $row['sub'] }}</small>
                                </span>
                                <span class="font-heading fw-bold fs-3">{{ $row['number'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="card-footer small text-body-secondary px-4 py-3">
                        <i class="bi bi-clock me-1" aria-hidden="true"></i> Mon 30 Nov opens tonight at 21:30
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- Book again: plain photo cards from 768px (the phone home stays short, S.02m) --}}
    <section class="d-none d-md-block mt-5" aria-labelledby="book-again">
        <h2 id="book-again" class="h3 mb-3">Book again</h2>
        <div class="row row-cols-2 row-cols-xl-4 g-4">
            @foreach ($bookAgain as $tile)
                <div class="col">
                    <a href="{{ route('booking.grid') }}" class="card h-100 text-body text-decoration-none overflow-hidden">
                        <span class="ratio ratio-16x9">
                            <img src="{{ asset('images/facilities/' . $tile['photo']) }}" alt="" class="object-fit-cover">
                        </span>
                        <span class="card-body">
                            <span class="d-block fw-semibold">{{ $tile['name'] }}</span>
                            <span class="d-block small text-body-secondary">{{ $tile['place'] }} · {{ $tile['text'] }}</span>
                        </span>
                    </a>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Activity: one full-width card from 768px (the phone home stays short, S.02m).
         Each row: time | coloured dot | what happened + detail. The time column has a fixed width so every dot lines up. --}}
    <section class="d-none d-md-block mt-5" aria-labelledby="activity">
        <div class="d-flex align-items-baseline justify-content-between gap-3 mb-3">
            <h2 id="activity" class="h3 mb-0">Activity</h2>
            <a href="{{ route('member.notifications') }}" class="small">All notifications</a>
        </div>
        <div class="card">
            <ul class="list-group list-group-flush">
                @foreach ($activity as $item)
                    <li class="list-group-item bg-transparent px-4 py-3">
                        <div class="row g-3 align-items-center">
                            <span class="col-2 col-xl-1 font-monospace text-body-secondary">{{ $item['when'] }}</span>
                            <span class="col-auto"><span class="dot {{ $item['dot'] }}" aria-hidden="true"></span></span>
                            <span class="col">
                                <span class="d-block fw-medium">{{ $item['title'] }}</span>
                                <span class="small text-body-secondary">{{ $item['sub'] }}</span>
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endsection
