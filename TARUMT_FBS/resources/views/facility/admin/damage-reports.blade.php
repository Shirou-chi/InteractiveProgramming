{{-- Module: M2 Facility & Schedule | Owner: Ching Yong Le | Screen 2.09 Damage report queue --}}
@extends('layouts.admin')

@section('title', 'Damage reports')

@php
    // Dummy data: the queue. status = [pill colour, text]. DR-0412 is open on the right.
    $reports = [
        ['code' => 'DR-0412', 'unit' => 'Badminton · Court 3', 'what' => 'Net torn near left post', 'by' => 'Daniel Wong · 18 min', 'status' => ['danger', 'Blocking'], 'active' => true],
        ['code' => 'DR-0411', 'unit' => 'Squash · Court 2', 'what' => 'Wall light flickering', 'by' => 'Lim Wei Jie · 2 h', 'status' => ['warning', 'Open'], 'active' => false],
        ['code' => 'DR-0408', 'unit' => 'Gymnasium', 'what' => 'Treadmill #4 belt slipping', 'by' => 'Ahmad Faiz · 1 d', 'status' => ['danger', 'Blocking'], 'active' => false],
        ['code' => 'DR-0405', 'unit' => 'Futsal Court', 'what' => 'Goal net hook broken', 'by' => 'Kevin Lau · 2 d', 'status' => ['warning', 'Open'], 'active' => false],
        ['code' => 'DR-0401', 'unit' => 'Pickleball · Court 1', 'what' => 'Paddle rack loose', 'by' => 'Chong Mei Ling · Mon', 'status' => ['success', 'Resolved'], 'active' => false],
    ];

    $photos = ['net_tear_1.jpg', 'net_tear_2.jpg'];
    $staff = ['Ahmad Faiz (Facilities)', 'Lim Wei Jie (Facilities)', 'Nurul Huda (Sports Office)'];
@endphp

@section('content')
    {{-- Page header: full width. The counts sit in the lead line instead of a scoreboard. --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Damage reports</h1>
        <p class="text-body-secondary mb-0">2 new · 2 in progress · 3 resolved this week. Units with an open report can't be booked until you mark them resolved.</p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: the queue. Right: the open report. Both cards are h-100, so they end on one line. --}}
        <div class="col-xl-5">
            <section class="card h-100" aria-labelledby="queue-title">
                <div class="card-body">
                    <h2 id="queue-title" class="h3 mb-3">Queue</h2>
                    @foreach ($reports as $report)
                        <a href="{{ route('facility.admin.damage-reports') }}"
                           class="d-flex align-items-center gap-3 p-3 text-body text-decoration-none {{ $report['active'] ? 'border border-primary rounded-4 bg-body-secondary' : ($loop->last ? '' : 'border-bottom') }}"
                           @if ($report['active']) aria-current="true" @endif>
                            <span class="flex-grow-1">
                                <span class="d-block fw-medium">{{ $report['unit'] }}</span>
                                <span class="d-block small text-body-secondary">{{ $report['what'] }}</span>
                                <span class="d-block small text-body-secondary"><span class="font-monospace">{{ $report['code'] }}</span> · {{ $report['by'] }}</span>
                            </span>
                            <span class="pill pill-dot pill-{{ $report['status'][0] }}">{{ $report['status'][1] }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="col-xl-7">
            <form class="card h-100" method="get" action="{{ route('facility.admin.damage-reports') }}" aria-labelledby="report-title">
                <div class="card-body">
                    <p class="small text-body-secondary mb-1"><span class="font-monospace">DR-0412</span> · reported 18 min ago</p>
                    <h2 id="report-title" class="h3 mb-3">Court 3: torn net</h2>
                    <p class="mb-4">Net on Court 3 is torn near the left post, about 30 cm. The shuttle goes through it.</p>

                    <div class="d-flex flex-wrap gap-3 mb-4">
                        @foreach ($photos as $photo)
                            {{-- TODO backend: show the uploaded photo --}}
                            <a href="#" class="m2-file d-flex align-items-end gap-2 p-3 rounded-2 bg-body-secondary small text-body-secondary text-decoration-none">
                                <i class="bi bi-file-earmark-text fs-5" aria-hidden="true"></i><span class="text-truncate">{{ $photo }}</span>
                            </a>
                        @endforeach
                    </div>

                    <dl class="row g-0 mb-4">
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary py-2 border-bottom">Reported by</dt>
                        <dd class="col-7 col-sm-8 mb-0 py-2 border-bottom">Daniel Wong · Alumni</dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary py-2">Bookings moved</dt>
                        <dd class="col-7 col-sm-8 mb-0 py-2">4 this week, to Court 5</dd>
                    </dl>

                    <div class="col-md-8">
                        <x-dropdown label="Assign to" name="assign" id="assign" :options="$staff" />
                    </div>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <button type="submit" class="btn btn-primary">Mark resolved</button>
                    <button type="button" class="btn btn-secondary">Unblock unit</button>
                </div>
            </form>
        </div>
    </div>
@endsection
