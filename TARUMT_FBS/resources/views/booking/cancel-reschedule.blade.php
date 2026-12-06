{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.08 Cancel and reschedule --}}
@extends('layouts.member')

@section('title', 'Change booking')

@php
    // Dummy data: Aisyah Rahman moves Badminton Court 02 from Mon 23 Nov 19:00 to Tue 24 Nov 19:00
    // Simplify pass: reschedule and cancel are two cards on the page (no pop-up modals).
    $days = ['Mon 23', 'Tue 24', 'Wed 25', 'Thu 26'];
    $pickedDay = 'Tue 24';

    // Free times on Tue 24: [slot-cell state, time, label]
    $slots = [
        ['free', '17:00', 'Court 2'],
        ['booked', '18:00', 'Full'],
        ['selected', '19:00', 'Court 2'],
        ['shared', '20:00', 'Court 5'],
    ];

    $reasons = ["Can't make it", 'Not enough players', 'Weather', 'Booked by mistake', 'Other'];
@endphp

@section('content')
    {{-- Page header --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Change your booking</h1>
        <p class="text-body-secondary mb-0">Badminton Court 02 · Mon 23 Nov · <span class="font-monospace">19:00</span> · <span class="font-monospace">BK-2611-04830</span></p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: reschedule (the main action). Both cards are h-100, so they share a top and bottom edge from 992px;
             the buttons sit in each card's footer at the bottom. --}}
        <div class="col-lg-7">
            {{-- Prototype: moving the booking goes back to My bookings --}}
            <form action="{{ route('booking.my-bookings') }}" method="get" class="card h-100" aria-labelledby="reschedule-title">
                <div class="card-body">
                    <h2 id="reschedule-title" class="h3 mb-1">Reschedule</h2>
                    <p class="text-body-secondary mb-3">Pick a new day and time. You can reschedule once.</p>
                    {{-- Day chips (radio buttons): pick one day --}}
                    <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="New day">
                        @foreach ($days as $day)
                            <input type="radio" class="btn-check" name="day" id="day-{{ $loop->index }}" value="{{ $day }}" @checked($day === $pickedDay)>
                            <label class="btn btn-sm chip" for="day-{{ $loop->index }}">{{ $day }}</label>
                        @endforeach
                    </div>
                    {{-- Time cells: the slot picker in app.js moves the lime pick (data-slot-grid) --}}
                    <div class="row row-cols-2 row-cols-sm-4 g-2 mb-4" data-slot-grid>
                        @foreach ($slots as $slot)
                            <div class="col"><x-slot-cell :state="$slot[0]" :time="$slot[1]" :label="$slot[2]" /></div>
                        @endforeach
                    </div>
                    <div class="money-row py-2 border-top">
                        <span class="text-body-secondary">Now</span>
                        <span class="money-row-amount">Mon 23 Nov · 19:00</span>
                    </div>
                    <div class="money-row py-2">
                        <span class="text-body-secondary">New time</span>
                        <span class="money-row-amount">Tue 24 Nov · 19:00</span>
                    </div>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <button type="submit" class="btn btn-primary">Move to Tue 19:00</button>
                    <a href="{{ route('booking.my-bookings') }}" class="btn btn-secondary">Keep current</a>
                </div>
            </form>
        </div>

        {{-- Right: cancel --}}
        <div class="col-lg-5">
            <form action="{{ route('booking.my-bookings') }}" method="get" class="card h-100" aria-labelledby="cancel-title">
                <div class="card-body">
                    <h2 id="cancel-title" class="h3 mb-1">Cancel instead</h2>
                    <p class="text-body-secondary mb-4">Paid bookings cancelled before 17:00 on the day are refunded in full to the payer within 3 working days. This one is free.</p>
                    <x-dropdown label="Reason (optional)" name="reason" id="cancel-reason" :options="$reasons" />
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-outline-danger">Cancel booking</button>
                </div>
            </form>
        </div>
    </div>
@endsection
