{{-- Module: M2 Facility & Schedule | Owner: Ching Yong Le | Screen 2.02 Facility detail and rules --}}
@extends('layouts.member')

@section('title', 'Badminton Hall')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Badminton Hall (GateTic 06), Sports Complex Ground Floor. Viewer: Daniel Wong (Alumni).
    // Prices per hour, before SST and the platform fee. 'mine' = the viewer's own role row (highlighted).
    $prices = [
        ['role' => 'student', 'weekday' => 'Free', 'peak' => 'Free', 'weekend' => 'Free'],
        ['role' => 'staff', 'weekday' => 'Free', 'peak' => 'Free', 'weekend' => 'Free'],
        ['role' => 'alumni', 'weekday' => 'RM15.00', 'peak' => 'RM15.00', 'weekend' => 'RM15.00', 'mine' => true],
        ['role' => 'public', 'weekday' => 'Not open', 'peak' => 'Not open', 'weekend' => 'RM25.00'],
        ['role' => 'Guest of Staff / Alumni', 'weekday' => 'RM15.00', 'peak' => 'RM15.00', 'weekend' => 'RM25.00'],
    ];

    // Rules are built from the facility settings, so they match what the system enforces.
    // The first 5 are shown (they fill the Rules card next to Price + Rent); the rest sit behind "More rules".
    $rules = [
        ['icon' => 'bi-clock', 'text' => 'Open 09:00-21:00. Peak 19:00-21:00 on weekdays.'],
        ['icon' => 'bi-calendar', 'text' => 'Book up to 7 days ahead. New days open at 21:30.'],
        ['icon' => 'bi-arrow-counterclockwise', 'text' => 'Cancel before 17:00 on the day for a full refund.'],
        ['icon' => 'bi-activity', 'text' => '1 or 2 hours, one booking per person per day.'],
        ['icon' => 'bi-people', 'text' => '2 to 8 players. Staff may bring spouse, children and students; Alumni spouse and children.'],
        ['icon' => 'bi-qr-code-scan', 'text' => 'Check in at the Sports Complex counter. After 15 minutes the court is released.'],
        ['icon' => 'bi-slash-circle', 'text' => 'No-show: 3-day ban for Students. You can appeal once.'],
    ];

    $rentals = [
        ['name' => 'Yonex racket', 'price' => 'RM3.00', 'left' => 14],
        ['name' => 'Shuttle tube (6)', 'price' => 'RM12.00', 'left' => 30],
    ];
@endphp

@section('content')
    {{-- Page header: name, the key facts in one line, and the one main action (event request is the second choice) --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Badminton Hall</h1>
            <p class="text-body-secondary mb-0">Sports Complex, Ground Floor · 5 courts · 1-2 hours per booking · 2-8 players</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('booking.event-request') }}" class="btn btn-secondary">Request for an event</a>
            <a href="{{ route('booking.grid') }}" class="btn btn-primary">See times and book</a>
        </div>
    </header>

    {{-- Photo gallery: one big photo, two small ones from 768px --}}
    <div class="row g-2 g-md-3 mb-4 mb-md-5">
        <div class="col-md-8">
            <img src="{{ asset('images/facilities/badminton1.jpg') }}" alt="Badminton Hall courts with nets set up" class="m2-photo-lg rounded-4">
        </div>
        <div class="col-md-4 d-none d-md-flex flex-column gap-3">
            <img src="{{ asset('images/facilities/badminton2.jpg') }}" alt="Badminton Hall floor and court lines" class="m2-photo-sm rounded-4">
            <img src="{{ asset('images/facilities/badminton3.jpg') }}" alt="Badminton Hall seen from the entrance" class="m2-photo-sm rounded-4">
        </div>
    </div>

    <div class="row g-4 g-xl-5">
        {{-- Left: what it costs (your price, then gear to rent). Right: what to know first (closures, then rules).
             card-stack on both columns: the last card in the shorter column grows, so both end on one line. --}}
        <div class="col-lg-7 card-stack">
            <section class="card" aria-labelledby="price-title">
                <div class="card-body">
                    <h2 id="price-title" class="h3 mb-3">Your price</h2>
                    <div class="money-row">
                        <span>Alumni, any day</span>
                        <span class="money-row-amount fs-3">RM15.00 <span class="fs-6 text-body-secondary">/ hour</span></span>
                    </div>
                    <p class="small text-body-secondary mt-2 mb-3">Before SST 6% and the RM2.00 platform fee. Checkout shows the full total first.</p>

                    <button class="btn btn-link p-0 text-body text-decoration-underline" type="button"
                            data-bs-toggle="collapse" data-bs-target="#all-prices" aria-expanded="false" aria-controls="all-prices">
                        All prices
                    </button>
                    <div id="all-prices" class="collapse">
                        <div class="table-responsive mt-3">
                            <table class="table align-middle text-nowrap mb-0">
                                <thead>
                                    <tr class="overline">
                                        <th scope="col">Role</th>
                                        <th scope="col" class="text-end">Weekday</th>
                                        <th scope="col" class="text-end">Peak 19-21</th>
                                        <th scope="col" class="text-end">Weekend</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($prices as $row)
                                        @php $cell = ! empty($row['mine']) ? 'bg-primary-subtle' : ''; @endphp
                                        <tr>
                                            <th scope="row" class="fw-normal {{ $cell }}">
                                                @if (in_array($row['role'], ['student', 'staff', 'alumni', 'public']))
                                                    <x-status-badge :type="$row['role']" />
                                                @else
                                                    {{ $row['role'] }}
                                                @endif
                                            </th>
                                            @foreach (['weekday', 'peak', 'weekend'] as $band)
                                                <td class="text-end {{ $cell }} {{ $row[$band] === 'Not open' ? 'text-body-secondary' : 'font-monospace' }}">{{ $row[$band] }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card" aria-labelledby="rent-title">
                <div class="card-body">
                    <h2 id="rent-title" class="h3 mb-2">Rent at the counter</h2>
                    @foreach ($rentals as $item)
                        <div class="money-row money-row-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            <span>{{ $item['name'] }}</span>
                            <span class="money-row-amount">{{ $item['price'] }}</span>
                            <span class="small text-body-secondary">{{ $item['left'] }} left</span>
                        </div>
                    @endforeach
                </div>
                <div class="card-footer small text-body-secondary px-4 py-3">
                    Something broken? <a href="{{ route('facility.report-damage') }}" class="text-body">Report damage</a>
                </div>
            </section>
        </div>

        <div class="col-lg-5 card-stack">
            <div class="alert alert-warning d-flex gap-3 mb-0">
                <i class="bi bi-exclamation-triangle fs-5" aria-hidden="true"></i>
                <div>
                    <p class="fw-semibold mb-0">Court 3 closed Sat 28 Nov</p>
                    <p class="text-body mb-0">CoQ Badminton class, 17:30-19:30.</p>
                </div>
            </div>

            <section class="card" aria-labelledby="rules-title">
                <div class="card-body">
                    <h2 id="rules-title" class="h3 mb-2">Rules</h2>
                    <ul class="list-unstyled mb-0">
                        @foreach (array_slice($rules, 0, 5) as $rule)
                            <li class="d-flex align-items-start gap-3 py-2">
                                <i class="bi {{ $rule['icon'] }} text-body-secondary" aria-hidden="true"></i>
                                <span>{{ $rule['text'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <ul id="more-rules" class="collapse list-unstyled mb-0">
                        @foreach (array_slice($rules, 5) as $rule)
                            <li class="d-flex align-items-start gap-3 py-2">
                                <i class="bi {{ $rule['icon'] }} text-body-secondary" aria-hidden="true"></i>
                                <span>{{ $rule['text'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <button class="btn btn-link p-0 mt-2 text-body text-decoration-underline" type="button"
                            data-bs-toggle="collapse" data-bs-target="#more-rules" aria-expanded="false" aria-controls="more-rules">
                        More rules ({{ count($rules) - 5 }})
                    </button>
                </div>
            </section>
        </div>
    </div>
@endsection
