{{-- Module: M2 Facility & Schedule | Owner: Ching Yong Le | Screen 2.01 Facility browse --}}
@extends('layouts.member')

@section('title', 'Facilities')

@php
    // Dummy data: venue > floor > facility, as on GateTic (see UIUX/SCREENS.md). Prices are for Daniel Wong (Alumni).
    // action: 'book' = See times, 'request' = whole-venue request only, anything else = "can't book" note
    $venues = [
        [
            'name' => 'Sports Complex', 'meta' => '5 facilities · 3 floors',
            'floors' => [
                'Ground Floor' => [
                    ['id' => '06', 'name' => 'Badminton Hall', 'photo' => 'badminton1.jpg', 'mode' => 'unit-based', 'roles' => ['student', 'staff', 'alumni', 'public'], 'price' => 'RM15.00/h for you · 5 courts · 1-2 h', 'action' => 'book'],
                    ['id' => '29', 'name' => 'Squash', 'photo' => 'squash.jpg', 'mode' => 'unit-based', 'roles' => ['student', 'staff', 'alumni', 'public'], 'price' => 'RM10.00/h for you · 3 courts', 'action' => 'book'],
                ],
                '1st Floor' => [
                    ['id' => '07', 'name' => 'Gymnasium', 'photo' => 'gym2.jpg', 'mode' => 'shared', 'roles' => ['student', 'staff', 'alumni'], 'price' => 'Free for you · 20 spots per session', 'action' => 'book'],
                ],
                'Roof Top' => [
                    ['id' => '08', 'name' => 'Tennis', 'photo' => 'tennis1.jpg', 'mode' => 'unit-based', 'roles' => ['student', 'staff', 'alumni', 'public'], 'price' => 'RM20.00/h for you · 3 courts', 'action' => 'book'],
                    ['id' => '09', 'name' => 'Pickleball', 'photo' => 'pickleball-sportcomplex1.jpg', 'mode' => 'unit-based', 'roles' => ['student', 'staff', 'alumni'], 'price' => 'RM20.00/h for you · 4 courts', 'action' => 'book'],
                ],
            ],
        ],
        [
            'name' => 'Skyfield Arena', 'meta' => '5 facilities · 2 floors',
            'floors' => [
                '6th Floor' => [
                    ['id' => '04', 'name' => 'Futsal', 'photo' => 'futsal1.jpg', 'mode' => 'unit-based', 'roles' => ['student', 'staff', 'alumni', 'public'], 'price' => 'RM125.00 per 2-h block on weekends', 'action' => 'book'],
                    ['id' => '05', 'name' => 'Pickleball', 'photo' => 'pickleball1.jpg', 'mode' => 'unit-based', 'roles' => ['student', 'staff', 'alumni', 'public'], 'price' => 'RM20.00/h for you · 4 courts', 'action' => 'book'],
                    ['id' => '27', 'name' => 'Track', 'photo' => 'track1.jpg', 'mode' => 'shared', 'roles' => ['staff', 'alumni', 'public'], 'price' => 'Free for you · open track session', 'action' => 'book'],
                    ['id' => '20', 'name' => 'Football', 'photo' => 'football1.jpg', 'mode' => 'unit-based', 'roles' => [], 'price' => 'Whole-venue only · quote on request', 'action' => 'request'],
                ],
                '1st Floor' => [
                    ['id' => '03', 'name' => 'Gymnasium', 'photo' => 'gym-arenaskyfield1.jpg', 'mode' => 'shared', 'roles' => ['student', 'staff'], 'price' => 'Students and Staff only', 'action' => "Alumni can't book this gym. Try Sports Complex or Club House."],
                ],
            ],
        ],
        [
            'name' => 'Club House', 'meta' => '6 facilities · 2 floors',
            'floors' => [
                'Ground Floor' => [
                    ['id' => '11', 'name' => 'Swimming Pool', 'photo' => 'swimming2.jpg', 'mode' => 'shared', 'roles' => ['student', 'staff', 'alumni'], 'price' => 'RM5.00 per session for you', 'action' => 'book'],
                    ['id' => '12', 'name' => 'Squash', 'photo' => 'squash1.jpg', 'mode' => 'unit-based', 'roles' => ['student', 'staff', 'alumni'], 'price' => 'RM10.00/h for you · 2 courts', 'action' => 'book'],
                    ['id' => '26', 'name' => 'Snooker', 'photo' => 'snooker1.jpg', 'mode' => 'unit-based', 'roles' => ['student', 'staff'], 'price' => 'Students and Staff only', 'action' => "Alumni can't book this. Students and Staff can."],
                    ['id' => '13', 'name' => 'Martial Art Foyer', 'photo' => 'martialartfoyer1.jpg', 'mode' => 'shared', 'roles' => ['student', 'staff'], 'price' => 'Club training first', 'action' => 'Students and Staff only.'],
                ],
                'Ground & 1st Floor' => [
                    ['id' => '10', 'name' => 'Gymnasium', 'photo' => 'gym1.jpg', 'mode' => 'shared', 'roles' => ['student', 'staff', 'alumni'], 'price' => 'Free for you · shared sessions', 'action' => 'book'],
                ],
                '1st Floor' => [
                    ['id' => '25', 'name' => 'Karaoke Room', 'photo' => null, 'mode' => 'unit-based', 'roles' => ['student', 'staff'], 'price' => 'Free for Students and Staff', 'action' => "Alumni can't book this room. Students and Staff can."],
                ],
            ],
        ],
        [
            'name' => 'Outdoor Facilities', 'meta' => '2 facilities',
            'floors' => [
                'Ground Floor' => [
                    ['id' => '02', 'name' => 'Basketball 3x3', 'photo' => 'basketball3x31.jpg', 'mode' => 'unit-based', 'roles' => ['student', 'staff', 'alumni', 'public'], 'price' => 'RM100.00 per 2-h block for you', 'action' => 'book'],
                    ['id' => '01', 'name' => 'Basketball', 'photo' => 'basketballfull1.jpg', 'mode' => 'unit-based', 'roles' => [], 'price' => 'Whole-venue only · quote on request', 'action' => 'request'],
                ],
            ],
        ],
    ];

    $filters = ['All venues', 'Sports Complex', 'Skyfield Arena', 'Club House', 'Outdoor'];
@endphp

@section('content')
    <x-page-header number="01" overline="Facilities" title="18 facilities, 4 venues.">
        <p class="text-body-secondary mb-0 col-lg-7">Venue › floor › facility, as on GateTic. Prices are for your role (Alumni). Rooms you can't book say who can.</p>
    </x-page-header>

    {{-- Filters (prototype: buttons don't filter yet) --}}
    <form class="mb-5" role="search" action="{{ route('facility.browse') }}">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <div class="position-relative col-12 col-md-4 col-xl-3">
                <label for="facility-search" class="visually-hidden">Search facilities</label>
                <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3 text-body-secondary" aria-hidden="true"></i>
                <input id="facility-search" type="search" name="q" class="form-control form-control-sm ps-5" placeholder="Badminton, gym, pool...">
            </div>
            @foreach ($filters as $filter)
                <button type="button" class="btn btn-sm rounded-pill {{ $loop->first ? 'btn-primary' : 'btn-secondary' }}"
                        @if ($loop->first) aria-pressed="true" @endif>{{ $filter }}</button>
            @endforeach
            <button type="button" class="btn btn-sm btn-secondary rounded-pill"><i class="bi bi-grid me-1" aria-hidden="true"></i>Unit-Based</button>
            <button type="button" class="btn btn-sm btn-secondary rounded-pill"><i class="bi bi-people me-1" aria-hidden="true"></i>Shared</button>
        </div>
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="only-mine" name="mine">
            <label class="form-check-label small" for="only-mine">Only what I can book</label>
        </div>
    </form>

    @foreach ($venues as $venue)
        <section class="mb-5" aria-labelledby="venue-{{ $loop->index }}">
            <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 pb-2 mb-3 border-bottom border-secondary-subtle">
                <h2 id="venue-{{ $loop->index }}" class="display-4 mb-0">{{ $venue['name'] }}</h2>
                <span class="overline">{{ $venue['meta'] }}</span>
            </div>

            @foreach ($venue['floors'] as $floor => $facilities)
                <h3 class="overline text-primary mt-4 mb-1">{{ $floor }}</h3>

                @foreach ($facilities as $facility)
                    <div class="row align-items-center gx-3 gy-2 py-3 border-bottom">
                        <div class="col-auto font-monospace small text-body-secondary">{{ $facility['id'] }}</div>
                        <div class="col-auto">
                            @if ($facility['photo'])
                                <img src="{{ asset('images/facilities/' . $facility['photo']) }}" alt="{{ $facility['name'] }}, {{ $venue['name'] }}"
                                     class="m2-thumb rounded-2" width="88" height="60" loading="lazy">
                            @else
                                {{-- Karaoke has no photo yet --}}
                                <div class="m2-thumb rounded-2 photo-tile-placeholder m2-dashed" role="img" aria-label="No photo yet"></div>
                            @endif
                        </div>
                        <div class="col col-lg-3">
                            <h4 class="h2 fw-medium mb-1">{{ $facility['name'] }}</h4>
                            <x-status-badge :type="$facility['mode']" />
                        </div>
                        <div class="col-12 col-lg-3 d-flex flex-wrap gap-1">
                            @forelse ($facility['roles'] as $role)
                                <x-status-badge :type="$role" />
                            @empty
                                <span class="small text-body-secondary">No online booking</span>
                            @endforelse
                        </div>
                        <div class="col-12 col-lg-3 small">{{ $facility['price'] }}</div>
                        <div class="col-12 col-lg text-lg-end">
                            @if ($facility['action'] === 'book')
                                <a href="{{ $facility['id'] === '06' ? route('facility.detail') : route('booking.grid') }}" class="btn btn-sm btn-secondary">See times</a>
                            @elseif ($facility['action'] === 'request')
                                <a href="{{ route('booking.event-request') }}" class="btn btn-sm btn-link text-decoration-none fw-semibold">Request venue</a>
                            @else
                                <span class="d-inline-flex gap-2 small text-body-secondary text-start">
                                    <i class="bi bi-lock" aria-hidden="true"></i>{{ $facility['action'] }}
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            @endforeach
        </section>
    @endforeach
@endsection
