{{-- Module: M2 Facility & Schedule | Owner: Ching Yong Le | Screen 2.01 Facility browse --}}
@extends('layouts.member')

@section('title', 'Facilities')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: venue > floor > facility, as on GateTic (see UIUX/SCREENS.md). Prices are for Daniel Wong (Alumni).
    // price = what you pay (null = no online price). note = size or session type.
    // action: 'book' = See times, 'event' = events only (Request for an event), 'locked' = Alumni can't book it.
    // tag: 'shared' = shared session (spots), 'restricted' = Students and Staff only. Plain courts get no tag.
    $venues = [
        [
            'name' => 'Sports Complex', 'meta' => '5 facilities · 3 floors',
            'floors' => [
                'Ground Floor' => [
                    ['name' => 'Badminton Hall', 'photo' => 'badminton1.jpg', 'note' => '5 courts · 1-2 h', 'price' => 'RM15.00 / h', 'action' => 'book'],
                    ['name' => 'Squash', 'photo' => 'squash.jpg', 'note' => '3 courts', 'price' => 'RM10.00 / h', 'action' => 'book'],
                ],
                '1st Floor' => [
                    ['name' => 'Gymnasium', 'photo' => 'gym2.jpg', 'note' => '20 spots per session', 'price' => 'Free', 'action' => 'book', 'tag' => 'shared'],
                ],
                'Roof Top' => [
                    ['name' => 'Tennis', 'photo' => 'tennis1.jpg', 'note' => '3 courts', 'price' => 'RM20.00 / h', 'action' => 'book'],
                    ['name' => 'Pickleball', 'photo' => 'pickleball-sportcomplex1.jpg', 'note' => '4 courts', 'price' => 'RM20.00 / h', 'action' => 'book'],
                ],
            ],
        ],
        [
            'name' => 'Skyfield Arena', 'meta' => '5 facilities · 2 floors',
            'floors' => [
                '6th Floor' => [
                    ['name' => 'Futsal', 'photo' => 'futsal1.jpg', 'note' => '2-hour blocks', 'price' => 'RM125.00 / 2 h', 'action' => 'book'],
                    ['name' => 'Pickleball', 'photo' => 'pickleball1.jpg', 'note' => '4 courts', 'price' => 'RM20.00 / h', 'action' => 'book'],
                    ['name' => 'Track', 'photo' => 'track1.jpg', 'note' => 'Open track session', 'price' => 'Free', 'action' => 'book', 'tag' => 'shared'],
                    ['name' => 'Football Field', 'photo' => 'football1.jpg', 'note' => 'Whole field, quote on request', 'price' => null, 'action' => 'event'],
                ],
                '1st Floor' => [
                    ['name' => 'Gymnasium', 'photo' => 'gym-arenaskyfield1.jpg', 'note' => 'Shared sessions', 'price' => null, 'action' => 'locked', 'tag' => 'restricted'],
                ],
            ],
        ],
        [
            'name' => 'Club House', 'meta' => '6 facilities · 3 floors',
            'floors' => [
                'Ground Floor' => [
                    ['name' => 'Swimming Pool', 'photo' => 'swimming2.jpg', 'note' => null, 'price' => 'RM5.00 / session', 'action' => 'book', 'tag' => 'shared'],
                    ['name' => 'Squash', 'photo' => 'squash1.jpg', 'note' => '2 courts', 'price' => 'RM10.00 / h', 'action' => 'book'],
                    ['name' => 'Snooker', 'photo' => 'snooker1.jpg', 'note' => null, 'price' => null, 'action' => 'locked', 'tag' => 'restricted'],
                    ['name' => 'Martial Art Foyer', 'photo' => 'martialartfoyer1.jpg', 'note' => 'Club training first', 'price' => null, 'action' => 'locked', 'tag' => 'restricted'],
                ],
                'Ground & 1st Floor' => [
                    ['name' => 'Gymnasium', 'photo' => 'gym1.jpg', 'note' => null, 'price' => 'Free', 'action' => 'book', 'tag' => 'shared'],
                ],
                '1st Floor' => [
                    ['name' => 'Karaoke Room', 'photo' => null, 'note' => null, 'price' => null, 'action' => 'locked', 'tag' => 'restricted'],
                ],
            ],
        ],
        [
            'name' => 'Outdoor Facilities', 'meta' => '2 facilities',
            'floors' => [
                'Ground Floor' => [
                    ['name' => 'Basketball 3x3', 'photo' => 'basketball3x31.jpg', 'note' => '2-hour blocks', 'price' => 'RM100.00 / 2 h', 'action' => 'book'],
                    ['name' => 'Basketball full court', 'photo' => 'basketballfull1.jpg', 'note' => 'Whole court, quote on request', 'price' => null, 'action' => 'event'],
                ],
            ],
        ],
    ];

    $filters = ['All venues', 'Sports Complex', 'Skyfield Arena', 'Club House', 'Outdoor'];
@endphp

@section('content')
    {{-- Page header: what this page is. The search below is its one main action. --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Facilities</h1>
        <p class="text-body-secondary mb-0">18 facilities in 4 venues. Prices are for you (Alumni), before SST and the platform fee.</p>
    </header>

    {{-- Search + venue chips (radio buttons; prototype: they don't filter the list yet) --}}
    <form class="mb-5" role="search" action="{{ route('facility.browse') }}">
        <div class="d-flex gap-2 mb-3">
            <div class="position-relative flex-grow-1">
                <label for="facility-search" class="visually-hidden">Search facilities</label>
                <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3 text-body-secondary" aria-hidden="true"></i>
                <input id="facility-search" type="search" name="q" class="form-control ps-5" placeholder="Badminton, gym, pool...">
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2" role="group" aria-label="Venue">
            @foreach ($filters as $filter)
                <input type="radio" class="btn-check" name="venue" id="venue-filter-{{ $loop->index }}" value="{{ $filter }}" @checked($loop->first)>
                <label class="btn btn-sm chip" for="venue-filter-{{ $loop->index }}">{{ $filter }}</label>
            @endforeach
            <div class="form-check form-switch mb-0 ms-sm-2">
                <input class="form-check-input" type="checkbox" role="switch" id="only-mine" name="mine">
                <label class="form-check-label small" for="only-mine">Only what I can book</label>
            </div>
        </div>
    </form>

    {{-- One card per venue, split into floors. Each floor starts with a lime label and a thin lime line.
         Each row: photo | name + who can book | your price | action.
         Price and action use the same Bootstrap columns on every row, so they line up down the list. --}}
    @foreach ($venues as $venue)
        <section class="mb-5" aria-labelledby="venue-{{ $loop->index }}">
            <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-3">
                <h2 id="venue-{{ $loop->index }}" class="h3 mb-0">{{ $venue['name'] }}</h2>
                <span class="small text-body-secondary">{{ $venue['meta'] }}</span>
            </div>

            <div class="card px-3 px-md-4 pb-2">
                @foreach ($venue['floors'] as $floor => $facilities)
                    <h3 class="d-flex align-items-center gap-3 fs-6 fw-medium text-primary mb-0 pt-4 pb-1">
                        {{ $venue['name'] }} · {{ $floor }}
                        <span class="flex-grow-1 border-top border-primary border-opacity-25" aria-hidden="true"></span>
                    </h3>
                    <ul class="list-unstyled mb-0">
                        @foreach ($facilities as $facility)
                            {{-- The line sits on the <li>, so it is exactly as wide as the floor line above --}}
                            <li class="py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                                <div class="row g-3 align-items-center">
                                    <div class="col-auto">
                                        @if ($facility['photo'])
                                            <img src="{{ asset('images/facilities/' . $facility['photo']) }}" alt="{{ $facility['name'] }}, {{ $venue['name'] }}"
                                                 class="m2-thumb rounded-2" width="88" height="60" loading="lazy">
                                        @else
                                            {{-- Karaoke has no photo yet --}}
                                            <div class="m2-thumb rounded-2 photo-tile-placeholder m2-dashed" role="img" aria-label="No photo yet"></div>
                                        @endif
                                    </div>
                                    <div class="col">
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                            <h4 class="mb-0">{{ $facility['name'] }}</h4>
                                            @if (($facility['tag'] ?? null) === 'shared')
                                                <x-status-badge type="shared" label="Shared session" />
                                            @elseif (($facility['tag'] ?? null) === 'restricted')
                                                <x-status-badge type="staff" label="Students & Staff only" />
                                            @endif
                                        </div>
                                        @if ($facility['note'])
                                            <p class="small text-body-secondary mb-0">{{ $facility['note'] }}</p>
                                        @endif
                                    </div>
                                    {{-- Phones: price and action share a line under the name. From 768px: their own columns. --}}
                                    <div class="col-6 col-md-3 col-xl-2 text-md-end">
                                        @if ($facility['price'])
                                            <span class="money-row-amount">{{ $facility['price'] }}</span>
                                        @elseif ($facility['action'] === 'event')
                                            <x-status-badge type="info" label="Events only" />
                                        @endif
                                    </div>
                                    <div class="col-6 col-md-4 col-xl-3 text-end">
                                        @if ($facility['action'] === 'book')
                                            @php
                                                // Shared sessions (gym, pool, track) book a spot; Badminton Hall has its own page; other courts open the grid
                                                if (($facility['tag'] ?? null) === 'shared') {
                                                    $timesLink = route('booking.book-shared');
                                                } elseif ($facility['name'] === 'Badminton Hall') {
                                                    $timesLink = route('facility.detail');
                                                } else {
                                                    $timesLink = route('booking.grid');
                                                }
                                            @endphp
                                            <a href="{{ $timesLink }}" class="btn btn-sm btn-secondary">See times</a>
                                        @elseif ($facility['action'] === 'event')
                                            <a href="{{ route('booking.event-request') }}" class="btn btn-sm btn-secondary">Request for an event</a>
                                        @else
                                            <span class="small text-body-secondary"><i class="bi bi-lock me-1" aria-hidden="true"></i>Alumni can't book</span>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </section>
    @endforeach
@endsection
