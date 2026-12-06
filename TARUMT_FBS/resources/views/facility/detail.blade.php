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

    // Rules are built from the facility settings, so they match what the system enforces
    $rules = [
        ['icon' => 'bi-clock', 'text' => 'Open 09:00-21:00. Peak 19:00-21:00 on weekdays.'],
        ['icon' => 'bi-calendar', 'text' => 'Book up to 7 days ahead. New days open at 21:30.'],
        ['icon' => 'bi-activity', 'text' => '1 or 2 hours, one booking per person per day.'],
        ['icon' => 'bi-people', 'text' => '2 to 8 players. Staff may bring spouse, children and students; Alumni spouse and children.'],
        ['icon' => 'bi-qr-code-scan', 'text' => 'Check in at the Sports Complex counter. After 15 minutes the court is released.'],
        ['icon' => 'bi-slash-circle', 'text' => 'No-show: 3-day ban for Students. You can appeal once.'],
        ['icon' => 'bi-arrow-counterclockwise', 'text' => 'Cancel before 17:00 on the day for a full refund.'],
    ];

    $glance = [
        ['number' => '5', 'label' => 'courts', 'sub' => 'Courts 1-5'],
        ['number' => '1-2', 'label' => 'hours', 'sub' => 'per booking'],
        ['number' => '2-8', 'label' => 'players', 'sub' => 'per court'],
    ];

    $rentals = [
        ['name' => 'Yonex racket', 'price' => 'RM3.00', 'left' => 14],
        ['name' => 'Shuttle tube (6)', 'price' => 'RM12.00', 'left' => 30],
    ];
@endphp

@section('content')
    {{-- 01 Title, tags and actions --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <x-section-heading number="01" overline="Sports Complex · Ground Floor" />
            <h1 class="display-1 mb-3">Badminton Hall</h1>
            <div class="d-flex flex-wrap gap-2">
                <x-status-badge type="unit-based" />
                <x-status-badge type="student" />
                <x-status-badge type="staff" />
                <x-status-badge type="alumni" />
                <x-status-badge type="public" />
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('facility.report-damage') }}" class="btn btn-link text-decoration-none">Report damage</a>
            <a href="{{ route('booking.grid') }}" class="btn btn-primary">See times and book</a>
        </div>
    </header>

    {{-- Photo gallery: one big photo, two small ones from 768px --}}
    <div class="row g-2 g-md-3 mb-5">
        <div class="col-md-8">
            <img src="{{ asset('images/facilities/badminton1.jpg') }}" alt="Badminton Hall courts with nets set up" class="m2-photo-lg rounded-4">
        </div>
        <div class="col-md-4 d-none d-md-flex flex-column gap-3">
            <img src="{{ asset('images/facilities/badminton2.jpg') }}" alt="Badminton Hall floor and court lines" class="m2-photo-sm rounded-4">
            <img src="{{ asset('images/facilities/badminton3.jpg') }}" alt="Badminton Hall seen from the entrance" class="m2-photo-sm rounded-4">
        </div>
    </div>

    <div class="row gx-4 gx-md-5 gy-5">
        <div class="col-lg-8">
            {{-- 02 What you pay --}}
            <section aria-label="What you pay" class="mb-5">
                <x-section-heading number="02" overline="What you pay" />
                <p class="small text-body-secondary mb-3">Before SST 6% and the RM2.00 platform fee. Checkout shows the full total first.</p>
                <div class="table-responsive">
                    <table class="table align-middle text-nowrap mb-0">
                        <thead>
                            <tr class="overline">
                                <th scope="col">Role</th>
                                <th scope="col">Weekday</th>
                                <th scope="col">Peak 19-21</th>
                                <th scope="col">Weekend</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($prices as $row)
                                @php $cell = ! empty($row['mine']) ? 'bg-primary-subtle text-primary' : ''; @endphp
                                <tr>
                                    <th scope="row" class="fw-normal {{ $cell }}">
                                        @if (in_array($row['role'], ['student', 'staff', 'alumni', 'public']))
                                            <x-status-badge :type="$row['role']" />
                                        @else
                                            <span class="text-body">{{ $row['role'] }}</span>
                                        @endif
                                    </th>
                                    @foreach (['weekday', 'peak', 'weekend'] as $band)
                                        <td class="font-monospace {{ $cell }} {{ $row[$band] === 'Not open' ? 'text-body-secondary' : '' }}">{{ $row[$band] }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- 03 Rules --}}
            <section aria-label="Rules">
                <x-section-heading number="03" overline="Rules" />
                <p class="small text-body-secondary mb-2">Generated from this facility's settings, so they match what the system enforces.</p>
                <ol class="list-unstyled mb-0">
                    @foreach ($rules as $rule)
                        <li class="d-flex align-items-start gap-3 py-4 border-bottom">
                            <span class="font-monospace small text-body-secondary pt-1">{{ sprintf('%02d', $loop->iteration) }}</span>
                            <i class="bi {{ $rule['icon'] }} fs-5 text-body-secondary" aria-hidden="true"></i>
                            <span class="fs-5">{{ $rule['text'] }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        <aside class="col-lg-4">
            {{-- 04 At a glance --}}
            <section aria-label="At a glance" class="mb-4">
                <x-section-heading number="04" overline="At a glance" />
                @foreach ($glance as $item)
                    <div class="score-row">
                        <span class="score-num">{{ $item['number'] }}</span>
                        <span class="text-end">
                            <span class="d-block">{{ $item['label'] }}</span>
                            <small class="text-body-secondary">{{ $item['sub'] }}</small>
                        </span>
                    </div>
                @endforeach
            </section>

            <div class="alert alert-warning d-flex gap-3 mb-4">
                <i class="bi bi-exclamation-triangle fs-5" aria-hidden="true"></i>
                <div>
                    <div class="fw-semibold">Court 3 closed Sat 28 Nov</div>
                    <div class="text-body">CoQ Badminton class, 17:30-19:30.</div>
                </div>
            </div>

            {{-- 05 Rent --}}
            <section aria-label="Rent">
                <x-section-heading number="05" overline="Rent" />
                @foreach ($rentals as $item)
                    <div class="d-flex justify-content-between gap-3 py-4 border-bottom">
                        <span>{{ $item['name'] }}</span>
                        <span class="font-monospace text-body-secondary text-uppercase">{{ $item['price'] }} · {{ $item['left'] }} left</span>
                    </div>
                @endforeach
            </section>
        </aside>
    </div>
@endsection
