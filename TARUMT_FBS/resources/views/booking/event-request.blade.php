{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.09 Event request form --}}
@extends('layouts.member')

@section('title', 'Event request')

@php
    // Dummy data: Aisyah Rahman asks for the Football Field on Sat 19 Dec 2026 for the futsal club
    // Members reach this form from the "Request for an event" button on a facility page.
    $organisers = ['TAR UMT Futsal Club (FOCS)', 'FOCS Badminton Club', 'Chinese Society', 'Sports Office'];
    $venues = ['Football Field (Outdoor)', 'Badminton Hall · all 5 courts', 'Multipurpose Hall', 'Martial Art Foyer', 'Track'];
    $setups = ['Goals, 2 tents, PA system', 'Goals only', 'Tables and chairs', 'No setup'];

    $steps = [
        ['You send it', 'Status: Pending'],
        ['Sports Office reviews', 'About 3 working days'],
        ['Approved or rejected', 'You get a notification and an email'],
        ['Pay the 50% deposit', 'Within 14 days'],
        ['Pay the balance', '7 days before the event'],
    ];

    $prices = [
        ['Estimated price · student club rate', 'RM900.00'],
        ['50% deposit · 14 days after approval', 'RM450.00'],
        ['Balance · by Sat 12 Dec', 'RM450.00'],
    ];
@endphp

@section('content')
    {{-- Page header --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Request a venue for an event</h1>
        <p class="text-body-secondary mb-0">You can start a request from any facility page. The Sports Office replies here, usually within 3 working days.</p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: the form, with the one main action in its footer --}}
        <div class="col-lg-7">
            {{-- Prototype: sending goes to the request status list --}}
            <form action="{{ route('booking.event-status') }}" method="get" class="card h-100" aria-labelledby="form-title">
                <div class="card-body">
                    <h2 id="form-title" class="h3 mb-3">Your event</h2>
                    <div class="mb-3">
                        <label for="event-name" class="form-label">Event name</label>
                        <input type="text" id="event-name" name="name" class="form-control" value="Inter-faculty Futsal Cup 2026" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <x-dropdown label="Organiser" name="organiser" :options="$organisers" />
                        </div>
                        <div class="col-sm-6">
                            <label for="person" class="form-label">Person in charge</label>
                            <input type="text" id="person" name="person" class="form-control" value="Aisyah Rahman · 012-778 5521">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="purpose" class="form-label">Purpose</label>
                        <textarea id="purpose" name="purpose" class="form-control" rows="2">Knock-out futsal tournament for 8 faculty teams. Free entry, no ticket sales.</textarea>
                    </div>

                    <h3 class="h4 mb-3">Venue and time</h3>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <x-dropdown label="Venue" name="venue" :options="$venues" />
                        </div>
                        <div class="col-sm-6">
                            <x-dropdown label="Setup" name="setup" :options="$setups" />
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6 col-sm-3">
                            <label for="event-date" class="form-label">Date</label>
                            <input type="text" id="event-date" name="date" class="form-control" value="19 Dec 2026">
                        </div>
                        <div class="col-6 col-sm-3">
                            <label for="time-from" class="form-label">From</label>
                            <input type="text" id="time-from" name="from" class="form-control" value="08:00">
                        </div>
                        <div class="col-6 col-sm-3">
                            <label for="time-to" class="form-label">To</label>
                            <input type="text" id="time-to" name="to" class="form-control" value="18:00">
                        </div>
                        <div class="col-6 col-sm-3">
                            <label for="people" class="form-label">People</label>
                            <input type="number" id="people" name="people" class="form-control" value="160" min="1">
                        </div>
                    </div>
                    <div class="alert alert-success d-flex gap-2 mb-3">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span class="text-body">Sat 19 Dec is free: no closures or other events on the Football Field.</span>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="agree" name="agree" checked required>
                        <label class="form-check-label" for="agree">I agree to the venue rules and cancellation terms</label>
                    </div>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <button type="submit" class="btn btn-primary">Send request</button>
                    <a href="{{ route('booking.event-status') }}" class="btn btn-secondary">Save draft</a>
                </div>
            </form>
        </div>

        {{-- Right: price if approved, then what happens next. card-stack = the last card grows to the form's bottom. --}}
        <div class="col-lg-5 card-stack">
            <section class="card" aria-labelledby="price-title">
                <div class="card-body">
                    <h2 id="price-title" class="h3 mb-3">If it's approved</h2>
                    <dl class="mb-0">
                        @foreach ($prices as $price)
                            <div class="money-row py-2 {{ $loop->last ? '' : 'border-bottom' }}">
                                <dt class="fw-normal text-body-secondary">{{ $price[0] }}</dt>
                                <dd class="money-row-amount mb-0">{{ $price[1] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </section>

            <section class="card" aria-labelledby="next-title">
                <div class="card-body">
                    <h2 id="next-title" class="h3 mb-2">What happens next</h2>
                    <ol class="mb-0 ps-3">
                        @foreach ($steps as $step)
                            <li class="py-2">
                                {{ $step[0] }}
                                <span class="d-block small text-body-secondary">{{ $step[1] }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        </div>
    </div>
@endsection
