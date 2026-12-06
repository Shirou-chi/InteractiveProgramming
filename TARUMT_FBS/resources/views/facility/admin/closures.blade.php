{{-- Module: M2 Facility & Schedule | Owner: Ching Yong Le | Screen 2.08 Closures with reason --}}
@extends('layouts.admin')

@section('title', 'Closures')

@php
    // Dummy data: upcoming closures. refund = [pill colour, text]
    $closures = [
        ['when' => 'Sun 29 Nov · All day', 'what' => 'Futsal Court', 'reason' => 'Closed due to Tarcian Run', 'refund' => ['info', '6 refunded']],
        ['when' => 'Sun 29 Nov · 07:00-13:00', 'what' => 'All of Skyfield Arena', 'reason' => 'Tarcian Run 2026', 'refund' => ['info', '31 refunded']],
        ['when' => 'Sat 28 Nov · 17:30-19:30', 'what' => 'Badminton · Court 3', 'reason' => 'CoQ Badminton class', 'refund' => ['neutral', 'None']],
        ['when' => '1-3 Dec', 'what' => 'Swimming Pool', 'reason' => 'Pool maintenance: water treatment', 'refund' => ['warning', '48 to refund']],
    ];

    $facilities = ['Swimming Pool', 'Badminton Hall', 'Futsal Court', 'Gymnasium', 'All of Skyfield Arena'];
    $reason = 'Pool maintenance: water treatment';
@endphp

@section('content')
    {{-- Page header: full width, then the two columns start --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Closures</h1>
        <p class="text-body-secondary mb-0">Members see your reason on the grid instead of "Fully booked". Booked members are refunded automatically.</p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: what's already closed. Right: close something new (the page's main action).
             Both cards are h-100, so they share a top and bottom edge from 1200px (the admin sidebar leaves too little room below that). --}}
        <div class="col-xl-7">
            <section class="card h-100" aria-labelledby="list-title">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <h2 id="list-title" class="h3 mb-0">Scheduled closures</h2>
                        <div class="d-flex gap-2" role="group" aria-label="Show">
                            <a href="{{ route('facility.admin.closures') }}" class="btn btn-sm chip active" aria-current="page">Upcoming · 4</a>
                            <a href="{{ route('facility.admin.closures') }}" class="btn btn-sm chip">Past</a>
                        </div>
                    </div>

                    @foreach ($closures as $closure)
                        <div class="d-flex align-items-center gap-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            <div class="flex-grow-1">
                                <p class="fw-semibold mb-0">{{ $closure['what'] }}</p>
                                <p class="small text-body-secondary mb-0">{{ $closure['when'] }}</p>
                                <p class="small text-warning mb-0">"{{ $closure['reason'] }}"</p>
                            </div>
                            <span class="pill pill-dot pill-{{ $closure['refund'][0] }}">{{ $closure['refund'][1] }}</span>
                            <div class="dropdown">
                                <button type="button" class="btn btn-sm text-body-secondary" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More for {{ $closure['what'] }}">
                                    <i class="bi bi-three-dots" aria-hidden="true"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="#">Edit closure</a></li>
                                    <li><a class="dropdown-item text-danger" href="#">Reopen now</a></li>
                                </ul>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="col-xl-5">
            <form class="card h-100" method="get" action="{{ route('facility.admin.closures') }}" aria-labelledby="new-title">
                <div class="card-body">
                    <h2 id="new-title" class="h3 mb-3">New closure</h2>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6 col-xl-12 col-xxl-6">
                            <x-dropdown label="Facility" name="facility" id="closure-facility" :options="$facilities" />
                        </div>
                        <div class="col-sm-6 col-xl-12 col-xxl-6">
                            <x-dropdown label="Units" name="units" id="closure-units" :options="['All units', 'Lane 1-4', 'Lane 5-8']" />
                        </div>
                        <div class="col-6">
                            <label for="closure-from" class="form-label">From</label>
                            <input id="closure-from" name="from" class="form-control" value="1 Dec, 09:00">
                        </div>
                        <div class="col-6">
                            <label for="closure-to" class="form-label">To</label>
                            <input id="closure-to" name="to" class="form-control" value="3 Dec, 21:00">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="closure-reason" class="form-label">Reason members see</label>
                        <input id="closure-reason" name="reason" class="form-control" value="{{ $reason }}" maxlength="60" aria-describedby="closure-reason-help">
                        <div id="closure-reason-help" class="form-text">{{ strlen($reason) }} / 60 characters</div>
                    </div>

                    <div class="alert alert-warning d-flex gap-3 mb-3">
                        <i class="bi bi-exclamation-triangle fs-5" aria-hidden="true"></i>
                        <div>
                            <p class="fw-semibold mb-0">48 bookings in this range</p>
                            <p class="text-body mb-0">Cancelled and refunded to the original payer (RM212.00), with a notification.</p>
                        </div>
                    </div>

                    {{-- Extra: how the reason looks on the members' slot grid --}}
                    <button class="btn btn-link p-0 text-body text-decoration-underline" type="button"
                            data-bs-toggle="collapse" data-bs-target="#grid-preview" aria-expanded="false" aria-controls="grid-preview">
                        Preview on the grid
                    </button>
                    <div id="grid-preview" class="collapse">
                        <div class="row g-2 pt-3">
                            <div class="col-6"><x-slot-cell state="closed" time="15:00" label="Pool maintenance" /></div>
                            <div class="col-6"><x-slot-cell state="closed" time="17:00" label="Pool maintenance" /></div>
                        </div>
                    </div>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-primary">Close and refund 48 bookings</button>
                </div>
            </form>
        </div>
    </div>
@endsection
