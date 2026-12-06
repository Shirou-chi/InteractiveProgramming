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
    {{-- Page header: full width, then the two columns start --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Facilities and units</h1>
            <p class="text-body-secondary mb-0">Pick a facility to change its settings and units. Unit names must be unique inside a facility.</p>
        </div>
        <button type="button" class="btn btn-secondary">Add facility</button>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: venue tree. Its card is h-100, so it ends on the same line as the right column. --}}
        <div class="col-xl-4 col-xxl-3">
            <nav class="card h-100" aria-label="Venues and facilities">
                <div class="card-body">
                    <h2 class="h3 mb-3">KL Setapak</h2>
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
                </div>
            </nav>
        </div>

        {{-- Right: the open facility's settings, then its units. card-stack: the last card grows if this column is shorter. --}}
        <div class="col-xl-8 col-xxl-9 card-stack">
            <form id="facility-form" class="card" method="get" action="{{ route('facility.admin.facilities') }}" aria-labelledby="facility-title">
                <div class="card-body">
                    <h2 id="facility-title" class="h3 mb-1">Badminton Hall</h2>
                    <p class="small text-body-secondary mb-3">Sports Complex › Ground Floor</p>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <x-dropdown label="Booking mode" name="mode" id="mode" :options="['Unit-Based', 'Shared']" />
                        </div>
                        <div class="col-md-4">
                            <x-dropdown label="Session length" name="length" id="length" :options="['1-2 hours', '1 hour', '2 hours']" />
                        </div>
                        <div class="col-md-4">
                            <label for="players" class="form-label">Players per unit</label>
                            <input id="players" name="players" class="form-control" value="2-8">
                        </div>
                    </div>
                    <fieldset>
                        <legend class="form-label fs-6">Who can book</legend>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach ($roles as $role)
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="role-{{ $loop->index }}" name="roles[]" value="{{ $role }}" checked>
                                    <label class="form-check-label" for="role-{{ $loop->index }}">{{ $role }}</label>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-primary">Save facility</button>
                </div>
            </form>

            <section class="card" aria-labelledby="units-title">
                <div class="card-body">
                    <h2 id="units-title" class="h3 mb-2">Units <span class="text-body-secondary fw-normal">· {{ count($units) }}</span></h2>
                    {{-- A table keeps the status and max columns lined up. relative: keeps the hidden link text inside the scroll box. --}}
                    <div class="table-responsive position-relative">
                        <table class="table align-middle text-nowrap mb-0">
                            <thead>
                                <tr class="overline">
                                    <th scope="col">Unit</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-end">Max players</th>
                                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($units as $unit)
                                    <tr>
                                        <th scope="row" class="fw-medium">{{ $unit['name'] }}</th>
                                        <td>
                                            @if ($unit['blocked'])
                                                <span class="pill pill-warning pill-dot">Blocked · damage</span>
                                            @else
                                                <span class="pill pill-success pill-dot">Bookable</span>
                                            @endif
                                        </td>
                                        <td class="text-end font-monospace">{{ $unit['max'] }}</td>
                                        <td class="text-end"><a href="#" class="text-body">Edit<span class="visually-hidden"> {{ $unit['name'] }}</span></a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Add a unit: shows the duplicate-name error state --}}
                <div class="card-footer px-4 py-3">
                    <h3 class="h4 mb-3">Add a unit</h3>
                    <form method="get" action="{{ route('facility.admin.facilities') }}" class="row g-3 align-items-start">
                        <div class="col-md-5">
                            <label for="unit-name" class="form-label">Unit name</label>
                            <input id="unit-name" name="unit" class="form-control is-invalid" value="Court 1" aria-describedby="unit-name-error">
                            <div id="unit-name-error" class="invalid-feedback">"Court 1" already exists in Badminton Hall. Try "Court 6".</div>
                        </div>
                        <div class="col-md-4">
                            <x-dropdown label="Copy settings from" name="copy" id="copy-from" :options="array_column($units, 'name')" selected="Court 4" />
                        </div>
                        <div class="col-md-3 d-grid pt-md-4 mt-md-2">
                            <button type="submit" class="btn btn-secondary" disabled>Add unit</button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection
