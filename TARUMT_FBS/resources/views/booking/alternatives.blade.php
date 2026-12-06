{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.04 Alternatives when full --}}
@extends('layouts.member')

@section('title', 'Slot taken')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Futsal Court 1, Sat 28 Nov 17:00 was booked by someone else for a group of 10
    // href = where "Book" goes (a normal booking, or an event request for the hall)
    $sameCourt = [
        ['when' => 'Fri 27 Nov · 19:00', 'place' => 'Futsal Court 1 · peak', 'why' => '1 day earlier', 'price' => 'RM134.50', 'href' => route('booking.book-unit')],
        ['when' => 'Sat 28 Nov · 13:00', 'place' => 'Futsal Court 1', 'why' => 'Same day, 4 h earlier', 'price' => 'RM134.50', 'href' => route('booking.book-unit')],
        ['when' => 'Wed 2 Dec · 17:00', 'place' => 'Futsal Court 1 · opens Tue 21:30', 'why' => 'Same time next week', 'price' => 'RM107.00', 'href' => route('booking.book-unit')],
    ];

    $otherPlaces = [
        ['when' => 'Sat 28 Nov · 17:00', 'place' => 'Basketball 3x3 · Outdoor', 'why' => 'Same time, open-air', 'price' => 'RM55.00', 'href' => route('booking.book-unit')],
        ['when' => 'Sat 28 Nov · 17:00', 'place' => 'Multipurpose Hall', 'why' => 'Event request, 2-3 days to approve', 'price' => 'Quote', 'href' => route('booking.event-request')],
    ];

    // Both lists use the same card, so one loop: [card title, options]
    $groups = [
        ['Same court, nearest times', $sameCourt],
        ['Other places that fit 10 players', $otherPlaces],
    ];
@endphp

@section('content')
    {{-- Page header --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">17:00 was just taken</h1>
        <p class="text-body-secondary mb-0">Futsal Court 1, Sat 28 Nov. Someone booked it while you were looking. Here's what's closest.</p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: the options. card-stack = the last card grows so both columns end on one line. --}}
        <div class="col-lg-8 card-stack">
            @foreach ($groups as $group)
                <section class="card" aria-label="{{ $group[0] }}">
                    <div class="card-body pb-2">
                        <h2 class="h3 mb-2">{{ $group[0] }}</h2>
                        @foreach ($group[1] as $option)
                            {{-- when and place | price | Book: fixed columns so prices and buttons line up --}}
                            <div class="money-row money-row-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                                <div>
                                    <p class="fw-semibold mb-0">{{ $option['when'] }}</p>
                                    <p class="small text-body-secondary mb-0">{{ $option['place'] }} · {{ $option['why'] }}</p>
                                </div>
                                <span class="money-row-amount">{{ $option['price'] }}</span>
                                {{-- The closest option is the page's one main (lime) action --}}
                                <a href="{{ $option['href'] }}" class="btn btn-sm {{ $loop->parent->first && $loop->first ? 'btn-primary' : 'btn-secondary' }}">Book</a>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        {{-- Right: waitlist switch --}}
        <div class="col-lg-4 card-stack">
            <section class="card" aria-labelledby="notify-title">
                <div class="card-body">
                    <h2 id="notify-title" class="h3 mb-2">Tell me if it frees up</h2>
                    <p class="text-body-secondary">If someone cancels 17:00, you're told first and get 10 minutes to book it.</p>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="notify-me" checked>
                        <label class="form-check-label" for="notify-me">Notify me</label>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
