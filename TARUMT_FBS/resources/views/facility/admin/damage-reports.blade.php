{{-- Module: M2 Facility & Schedule | Owner: Ching Yong Le | Screen 2.09 Damage report queue --}}
@extends('layouts.admin')

@section('title', 'Damage reports')

@php
    // Dummy data: report counts and the queue. status = [pill colour, text]. DR-0412 is open on the right.
    $counts = [
        ['value' => 2, 'label' => 'new', 'colour' => 'text-danger'],
        ['value' => 2, 'label' => 'in progress', 'colour' => 'text-warning'],
        ['value' => 3, 'label' => 'resolved this week', 'colour' => 'text-success'],
    ];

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
    <x-page-header number="01" overline="Damage reports" title="Blocked until fixed.">
        <p class="fs-5 text-body-secondary mb-0">Units with an open report can't be booked until you mark them resolved.</p>
    </x-page-header>

    {{-- Scoreboard --}}
    <div class="score-cols mb-5">
        @foreach ($counts as $count)
            <div>
                <div class="score-num {{ $count['colour'] }}">{{ $count['value'] }}</div>
                <div class="small mt-2">{{ $count['label'] }}</div>
            </div>
        @endforeach
    </div>

    <div class="row gx-4 gx-md-5 gy-5">
        {{-- 02 Queue --}}
        <section class="col-lg-5" aria-label="Queue">
            <x-section-heading number="02" overline="Queue" />
            @foreach ($reports as $report)
                <a href="{{ route('facility.admin.damage-reports') }}"
                   class="d-flex align-items-center gap-3 p-3 text-body text-decoration-none {{ $report['active'] ? 'border border-primary rounded-4 bg-body-tertiary' : 'border-bottom' }}"
                   @if ($report['active']) aria-current="true" @endif>
                    <span class="font-monospace text-body-secondary">{{ $report['code'] }}</span>
                    <span class="flex-grow-1 lh-sm">
                        <span class="d-block fw-medium mb-1">{{ $report['unit'] }}</span>
                        <small class="d-block text-body-secondary">{{ $report['what'] }}</small>
                        <small class="d-block text-body-secondary">{{ $report['by'] }}</small>
                    </span>
                    <span class="pill pill-dot pill-{{ $report['status'][0] }}">{{ $report['status'][1] }}</span>
                </a>
            @endforeach
        </section>

        {{-- 03 Open report --}}
        <section class="col-lg-7" aria-labelledby="report-title">
            <x-section-heading number="03" overline="DR-0412" />
            <h2 id="report-title" class="display-4 mb-3">Court 3 · torn net</h2>

            <div class="d-flex flex-wrap gap-3 mb-4">
                @foreach ($photos as $photo)
                    {{-- TODO backend: show the uploaded photo --}}
                    <a href="#" class="m2-file d-flex align-items-end gap-2 p-3 rounded-2 bg-body-secondary small text-body-secondary text-decoration-none">
                        <i class="bi bi-file-earmark-text fs-5" aria-hidden="true"></i><span class="text-truncate">{{ $photo }}</span>
                    </a>
                @endforeach
            </div>

            <p class="fs-5 mb-4">Net on Court 3 is torn near the left post, about 30 cm. The shuttle goes through it.</p>

            <dl class="score-cols mb-4">
                <div>
                    <dt class="overline fw-medium mb-1">Reported by</dt>
                    <dd class="mb-0">Daniel Wong · Alumni</dd>
                </div>
                <div>
                    <dt class="overline fw-medium mb-1">Bookings moved</dt>
                    <dd class="mb-0">4 this week <i class="bi bi-arrow-right" aria-hidden="true"></i> Court 5</dd>
                </div>
            </dl>

            <form method="get" action="{{ route('facility.admin.damage-reports') }}" class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label for="assign" class="form-label">Assign to</label>
                    <select id="assign" name="assign" class="form-select">
                        @foreach ($staff as $person)
                            <option @selected($loop->first)>{{ $person }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-auto d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Mark resolved</button>
                    <button type="button" class="btn btn-secondary">Unblock unit</button>
                </div>
            </form>
        </section>
    </div>
@endsection
