{{-- Module: M2 Facility & Schedule | Owner: Ching Yong Le | Screen 2.05 Facilities and units --}}
@extends('layouts.admin')

@section('title', 'Facilities & units')

@php
    // Dummy data: the venue tree (KL Setapak) and the open facility, Badminton Hall
    $tree = [
        ['venue' => 'Sports Complex', 'count' => 5, 'open' => true, 'floors' => [
            ['floor' => 'Ground Floor', 'open' => true, 'facilities' => [
                ['name' => 'Badminton Hall', 'units' => 5, 'active' => true],
                ['name' => 'Squash', 'units' => 3, 'active' => false],
            ]],
            ['floor' => '1st Floor', 'open' => false, 'facilities' => []],
            ['floor' => 'Roof Top', 'open' => false, 'facilities' => []],
        ]],
        ['venue' => 'Skyfield Arena', 'count' => 5, 'open' => false, 'floors' => []],
        ['venue' => 'Club House', 'count' => 6, 'open' => false, 'floors' => []],
        ['venue' => 'Outdoor Facilities', 'count' => 2, 'open' => false, 'floors' => []],
    ];

    $roles = ['Student', 'Staff', 'Alumni', 'Public', 'Guests'];

    // Unit status: bookable or blocked by an open damage report (2.09)
    $units = [
        ['name' => 'Court 1', 'blocked' => false, 'max' => 8],
        ['name' => 'Court 2', 'blocked' => false, 'max' => 8],
        ['name' => 'Court 3', 'blocked' => true, 'max' => 8],
        ['name' => 'Court 4', 'blocked' => false, 'max' => 8],
        ['name' => 'Court 5', 'blocked' => false, 'max' => 8],
    ];
@endphp

@section('content')
    <x-page-header number="01" overline="Facilities" title="Venue > floor > facility > unit.">
        <p class="fs-5 text-body-secondary w-100 mb-0">Unit names must be unique inside a facility, so "Court 1 (Copy)" can't happen again.</p>
        <button type="button" class="btn btn-secondary">Add facility</button>
    </x-page-header>

    <div class="row gx-4 gx-md-5 gy-5">
        {{-- 02 Venue tree --}}
        <nav class="col-lg-4 col-xxl-3" aria-label="Venues and facilities">
            <x-section-heading number="02" overline="KL Setapak" />
            <ul class="list-unstyled mb-0">
                @foreach ($tree as $venue)
                    <li>
                        <a href="#" class="d-flex align-items-center gap-2 py-2 px-2 text-body text-decoration-none">
                            <i class="bi bi-chevron-{{ $venue['open'] ? 'down' : 'right' }} small text-body-secondary" aria-hidden="true"></i>
                            <span class="flex-grow-1">{{ $venue['venue'] }}</span>
                            <span class="small text-body-secondary">{{ $venue['count'] }}</span>
                        </a>
                        @if ($venue['open'])
                            <ul class="list-unstyled ps-3">
                                @foreach ($venue['floors'] as $floor)
                                    <li>
                                        <a href="#" class="d-flex align-items-center gap-2 py-2 px-2 text-body text-decoration-none">
                                            <i class="bi bi-chevron-{{ $floor['open'] ? 'down' : 'right' }} small text-body-secondary" aria-hidden="true"></i>{{ $floor['floor'] }}
                                        </a>
                                        <ul class="list-unstyled ps-3">
                                            @foreach ($floor['facilities'] as $facility)
                                                <li>
                                                    <a href="#" class="d-flex align-items-center gap-2 py-2 px-2 text-body text-decoration-none rounded-2 border {{ $facility['active'] ? 'border-primary' : 'border-0' }}"
                                                       @if ($facility['active']) aria-current="true" @endif>
                                                        <i class="bi bi-grid {{ $facility['active'] ? 'text-primary' : 'text-body-secondary' }}" aria-hidden="true"></i>
                                                        <span class="flex-grow-1">{{ $facility['name'] }}</span>
                                                        <span class="small text-body-secondary">{{ $facility['units'] }}</span>
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        {{-- Facility editor --}}
        <div class="col-lg-8 col-xxl-9">
            <p class="overline text-body mb-1">Sports Complex › Ground Floor · Sports</p>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <h2 class="display-3 mb-0">Badminton Hall</h2>
                <button type="submit" form="facility-form" class="btn btn-primary btn-sm">Save facility</button>
            </div>

            <form id="facility-form" method="get" action="{{ route('facility.admin.facilities') }}" class="mb-5">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="mode" class="form-label">Booking mode</label>
                        <select id="mode" name="mode" class="form-select">
                            <option selected>Unit-Based</option>
                            <option>Shared</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="length" class="form-label">Session length</label>
                        <select id="length" name="length" class="form-select">
                            <option selected>1-2 hours</option>
                            <option>1 hour</option>
                            <option>2 hours</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="players" class="form-label">Players per unit</label>
                        <input id="players" name="players" class="form-control" value="2-8">
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-3" role="group" aria-labelledby="who-can-book">
                    <span id="who-can-book" class="text-body-secondary me-2">Who can book</span>
                    @foreach ($roles as $role)
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="role-{{ $loop->index }}" name="roles[]" value="{{ $role }}" checked>
                            <label class="form-check-label" for="role-{{ $loop->index }}">{{ $role }}</label>
                        </div>
                    @endforeach
                </div>
            </form>

            {{-- 03 Units --}}
            <section aria-label="Units" class="mb-5">
                <x-section-heading number="03" overline="Units · 5" class="mb-0" />
                @foreach ($units as $unit)
                    <div class="d-flex flex-wrap align-items-center gap-3 py-3 border-bottom">
                        <span class="h3 fw-medium mb-0 flex-grow-1">{{ $unit['name'] }}</span>
                        @if ($unit['blocked'])
                            <span class="pill pill-warning pill-dot">Blocked · damage</span>
                        @else
                            <span class="pill pill-success pill-dot">Bookable</span>
                        @endif
                        <span class="font-monospace small">MAX {{ $unit['max'] }}</span>
                        <a href="#" class="small fw-medium text-decoration-none">Edit<span class="visually-hidden"> {{ $unit['name'] }}</span></a>
                    </div>
                @endforeach
            </section>

            {{-- 04 Add a unit: duplicate-name error state --}}
            <section class="card border-danger bg-danger-subtle" aria-label="Add a unit">
                <div class="card-body p-4">
                    <x-section-heading number="04" overline="Add a unit" />
                    <form method="get" action="{{ route('facility.admin.facilities') }}" class="row g-3 align-items-start">
                        <div class="col-md-5">
                            <label for="unit-name" class="form-label">Unit name</label>
                            <input id="unit-name" name="unit" class="form-control is-invalid" value="Court 1" aria-describedby="unit-name-error">
                            <div id="unit-name-error" class="invalid-feedback">"Court 1" already exists in Badminton Hall. Try "Court 6".</div>
                        </div>
                        <div class="col-md-5">
                            <label for="copy-from" class="form-label">Copy settings from</label>
                            <select id="copy-from" name="copy" class="form-select">
                                @foreach ($units as $unit)
                                    <option @selected($unit['name'] === 'Court 4')>{{ $unit['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 d-grid pt-md-4 mt-md-1">
                            <button type="submit" class="btn btn-secondary" disabled>Add unit</button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection
