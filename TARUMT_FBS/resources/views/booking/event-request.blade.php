{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.09 Event request form --}}
@extends('layouts.member')

@section('title', 'Event request')

@php
    // Dummy data: Aisyah Rahman asks for the Football Field on Sat 19 Dec 2026 for the futsal club
    $organisers = ['TAR UMT Futsal Club (FOCS)', 'FOCS Badminton Club', 'Chinese Society', 'Sports Office'];
    $venues = ['Football Field (Outdoor)', 'Badminton Hall · all 5 courts', 'Multipurpose Hall', 'Martial Art Foyer', 'Track'];
    $setups = ['Goals, 2 tents, PA system', 'Goals only', 'Tables and chairs', 'No setup'];

    $steps = [
        ['You send it', 'Status: Pending'],
        ['Sports Office reviews', '~3 working days'],
        ['Approved or rejected', 'Notification + email'],
        ['Pay 50% deposit', 'Within 14 days'],
        ['Pay the balance', '7 days before the event'],
    ];

    $prices = [
        ['Estimated price · student club rate', 'RM900.00'],
        ['50% deposit · 14 days after approval', 'RM450.00'],
        ['Balance · by Sat 12 Dec', 'RM450.00'],
    ];
@endphp

@section('content')
    <div class="row gx-4 gx-md-5 gy-5">
        <div class="col-xl-8">
            <x-section-heading number="01" overline="Events · New request" />
            <h1 class="display-2 mb-3">Book a whole venue.</h1>
            <p class="fs-5 text-body-secondary mb-5">For tournaments and club days. The Sports Office replies here, usually within 3 working days.</p>

            {{-- Prototype: sending goes to the request status list --}}
            <form action="{{ route('booking.event-status') }}" method="get">
                {{-- 01 Event --}}
                <section class="row gx-0 gy-3 pb-5 mb-5 border-bottom">
                    <h2 class="col-md-4 fs-6 fw-normal mb-0">
                        <span class="d-block font-monospace text-primary mb-1">01</span>
                        <span class="d-block fs-3">Event</span>
                    </h2>
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label for="event-name" class="form-label">Event name</label>
                            <input type="text" id="event-name" class="form-control" value="Inter-faculty Futsal Cup 2026" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label for="organiser" class="form-label">Organiser</label>
                                <select id="organiser" class="form-select">
                                    @foreach ($organisers as $organiser)
                                        <option>{{ $organiser }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label for="person" class="form-label">Person in charge</label>
                                <input type="text" id="person" class="form-control" value="Aisyah Rahman · 012-778 5521">
                            </div>
                        </div>
                        <label for="purpose" class="form-label">Purpose</label>
                        <textarea id="purpose" class="form-control" rows="3">Knock-out futsal tournament for 8 faculty teams. Free entry, no ticket sales.</textarea>
                    </div>
                </section>

                {{-- 02 Venue and time --}}
                <section class="row gx-0 gy-3 pb-5 mb-5 border-bottom">
                    <h2 class="col-md-4 fs-6 fw-normal mb-0">
                        <span class="d-block font-monospace text-primary mb-1">02</span>
                        <span class="d-block fs-3">Venue and time</span>
                    </h2>
                    <div class="col-md-8">
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label for="venue" class="form-label">Venue</label>
                                <select id="venue" class="form-select">
                                    @foreach ($venues as $venue)
                                        <option>{{ $venue }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label for="setup" class="form-label">Setup</label>
                                <select id="setup" class="form-select">
                                    @foreach ($setups as $setup)
                                        <option>{{ $setup }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-6 col-sm-3">
                                <label for="event-date" class="form-label">Date</label>
                                <input type="text" id="event-date" class="form-control" value="19 Dec 2026">
                            </div>
                            <div class="col-6 col-sm-3">
                                <label for="time-from" class="form-label">From</label>
                                <input type="text" id="time-from" class="form-control" value="08:00">
                            </div>
                            <div class="col-6 col-sm-3">
                                <label for="time-to" class="form-label">To</label>
                                <input type="text" id="time-to" class="form-control" value="18:00">
                            </div>
                            <div class="col-6 col-sm-3">
                                <label for="people" class="form-label">People</label>
                                <input type="number" id="people" class="form-control" value="160" min="1">
                            </div>
                        </div>
                        <div class="alert alert-success d-flex gap-3 mb-0">
                            <i class="bi bi-check-lg fs-5" aria-hidden="true"></i>
                            <div class="text-body">
                                <div class="fw-medium text-success">Sat 19 Dec is free</div>
                                No closures or other events on the Football Field.
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 03 If approved --}}
                <section class="row gx-0 gy-3 pb-4 mb-4 border-bottom">
                    <h2 class="col-md-4 fs-6 fw-normal mb-0">
                        <span class="d-block font-monospace text-primary mb-1">03</span>
                        <span class="d-block fs-3">If approved</span>
                    </h2>
                    <div class="col-md-8">
                        <dl class="mb-3">
                            @foreach ($prices as $price)
                                <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                    <dt class="fw-normal text-body-secondary">{{ $price[0] }}</dt>
                                    <dd class="font-monospace mb-0">{{ $price[1] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="agree" checked required>
                            <label class="form-check-label" for="agree">I agree to the venue rules and cancellation terms</label>
                        </div>
                    </div>
                </section>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Send request</button>
                    <a href="{{ route('booking.event-status') }}" class="btn btn-secondary">Save draft</a>
                </div>
            </form>
        </div>

        {{-- 02 What happens next --}}
        <aside class="col-xl-4">
            <x-section-heading number="02" overline="What happens next" />
            <ol class="list-unstyled mb-0">
                @foreach ($steps as $step)
                    <li class="d-flex align-items-center gap-3 py-3 border-bottom">
                        <span class="font-monospace small text-primary">{{ sprintf('%02d', $loop->iteration) }}</span>
                        <span>
                            <span class="d-block">{{ $step[0] }}</span>
                            <small class="text-body-secondary">{{ $step[1] }}</small>
                        </span>
                    </li>
                @endforeach
            </ol>
        </aside>
    </div>
@endsection
