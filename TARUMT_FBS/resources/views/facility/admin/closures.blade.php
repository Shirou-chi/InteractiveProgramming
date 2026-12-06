{{-- Module: M2 Facility & Schedule | Owner: Ching Yong Le | Screen 2.08 Closures with reason --}}
@extends('layouts.admin')

@section('title', 'Closures')

@php
    // Dummy data: upcoming closures. refund = [pill colour, text]
    $closures = [
        ['when' => 'Sun 29 Nov · All day', 'what' => 'Futsal Court', 'reason' => 'Closed due to Tarcian Run', 'refund' => ['info', '6 refunded']],
        ['when' => 'Sun 29 Nov · 07-13', 'what' => 'All of Skyfield Arena', 'reason' => 'Tarcian Run 2026', 'refund' => ['info', '31 refunded']],
        ['when' => 'Sat 28 Nov · 17:30-19:30', 'what' => 'Badminton · Court 3', 'reason' => 'CoQ Badminton class', 'refund' => ['neutral', 'None']],
        ['when' => '1-3 Dec', 'what' => 'Swimming Pool', 'reason' => 'Pool maintenance: water treatment', 'refund' => ['warning', '48 to refund']],
    ];

    $facilities = ['Swimming Pool', 'Badminton Hall', 'Futsal Court', 'Gymnasium', 'All of Skyfield Arena'];
    $reason = 'Pool maintenance: water treatment';
@endphp

@section('content')
    <div class="row gx-4 gx-md-5 gy-5">
        {{-- 01 Closure list --}}
        <div class="col-xl-7">
            <x-page-header number="01" overline="Closures" title="Close it, say why.">
                <p class="fs-5 text-body-secondary w-100 mb-0">Members see your reason on the grid instead of "Fully Booked". Booked members are refunded automatically.</p>
                <div class="d-flex gap-2" role="group" aria-label="Show">
                    <a href="{{ route('facility.admin.closures') }}" class="btn btn-sm btn-primary rounded-pill" aria-current="page">Upcoming · 4</a>
                    <a href="{{ route('facility.admin.closures') }}" class="btn btn-sm btn-secondary rounded-pill">Past</a>
                </div>
            </x-page-header>

            @foreach ($closures as $closure)
                <div class="row align-items-center gx-3 gy-2 py-4 border-bottom">
                    <div class="col-12 col-md-4 font-monospace small text-uppercase">{{ $closure['when'] }}</div>
                    <div class="col">
                        <div class="h3 fw-medium mb-1">{{ $closure['what'] }}</div>
                        <div class="text-warning">"{{ $closure['reason'] }}"</div>
                    </div>
                    <div class="col-auto"><span class="pill pill-dot pill-{{ $closure['refund'][0] }}">{{ $closure['refund'][1] }}</span></div>
                    <div class="col-auto dropdown">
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

        {{-- 02 New closure form --}}
        <section class="col-xl-5" aria-label="New closure">
            <x-section-heading number="02" overline="New closure" />
            <form method="get" action="{{ route('facility.admin.closures') }}">
                <div class="mb-3">
                    <label for="closure-facility" class="form-label">Facility</label>
                    <select id="closure-facility" name="facility" class="form-select">
                        @foreach ($facilities as $facility)
                            <option @selected($loop->first)>{{ $facility }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label for="closure-units" class="form-label">Units</label>
                    <select id="closure-units" name="units" class="form-select">
                        <option selected>All units</option>
                        <option>Lane 1-4</option>
                        <option>Lane 5-8</option>
                    </select>
                </div>
                <div class="row g-3 mb-3">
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
                    <input id="closure-reason" name="reason" class="form-control border-primary" value="{{ $reason }}" maxlength="60" aria-describedby="closure-reason-help">
                    <div id="closure-reason-help" class="form-text">{{ strlen($reason) }} / 60 characters</div>
                </div>

                <p class="overline mb-2">Preview on the grid</p>
                <div class="row g-2 mb-3">
                    <div class="col-6 col-sm-4"><x-slot-cell state="closed" time="15:00" label="Pool maintenance" /></div>
                    <div class="col-6 col-sm-4"><x-slot-cell state="closed" time="17:00" label="Pool maintenance" /></div>
                </div>

                <div class="alert alert-warning d-flex gap-3">
                    <i class="bi bi-exclamation-triangle fs-5" aria-hidden="true"></i>
                    <div>
                        <div class="fw-semibold">48 bookings in this range</div>
                        <div class="text-body">Cancelled and refunded to the original payer (RM212.00), with a notification.</div>
                    </div>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">Close and refund 48 bookings</button>
                </div>
            </form>
        </section>
    </div>
@endsection
