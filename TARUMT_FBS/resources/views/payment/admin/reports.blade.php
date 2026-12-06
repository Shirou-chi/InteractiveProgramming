{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.11 Reports dashboard --}}
@extends('layouts.admin')

@section('title', 'Reports')

@php
    // Dummy data: November 2026, KL Setapak
    $stats = [
        ['number' => '3,842', 'label' => 'bookings · +8%', 'colour' => ''],
        ['number' => '6.8%', 'label' => 'no-show rate · 261', 'colour' => 'text-danger'],
        ['number' => '20:00', 'label' => 'busiest hour, Mon-Thu', 'colour' => ''],
        ['number' => '98%', 'label' => 'Badminton peak full', 'colour' => 'text-primary'],
    ];

    // Revenue per day (RM), 1-23 Nov. The chart in resources/js/reports.js reads these from data- attributes.
    $revenueDays = range(1, 23);
    $revenue = [520, 580, 760, 940, 960, 400, 430, 470, 540, 680, 820, 870, 420, 400, 500, 510, 720, 880, 960, 560, 520, 580, 640];

    // Peak hours: how full each hour is, 0 (quiet) to 4 (full). null = closed (grey).
    $hours = ['09', '10', '11', '12', '13', '14', '15', '16', '17', '18', '19', '20'];
    $peak = [
        'Mon' => [1, 1, 1, 1, 2, 2, 2, 3, 3, 3, 4, 4],
        'Tue' => [1, 1, 1, 1, 2, 2, 2, 3, 3, 3, 4, 3],
        'Wed' => [1, 1, 1, 2, 2, 2, 2, 3, 3, 3, 4, 4],
        'Thu' => [0, 1, 1, 1, 2, 2, 2, 3, 3, 3, 4, 4],
        'Fri' => [0, 1, 1, 1, 2, 2, 2, 3, 3, 3, 3, 3],
        'Sat' => [2, 2, 3, null, null, null, 3, 4, 4, 4, null, null],
        'Sun' => [null, null, null, null, null, null, 3, 3, 4, 4, null, null],
    ];
    // Level => Bootstrap background opacity class on top of .bg-primary (lime)
    $shades = ['bg-opacity-10', 'bg-opacity-25', 'bg-opacity-50', 'bg-opacity-75', ''];

    // Usage per facility: booked hours. Bar width = hours / busiest facility.
    $usage = [
        'Gymnasium' => 1820, 'Badminton Hall' => 1412, 'Swimming Pool' => 968, 'Pickleball' => 744,
        'Futsal Court' => 388, 'Squash' => 276, 'Tennis' => 190, 'Karaoke' => 122,
    ];
    $maxHours = max($usage);

    $noShow = [
        ['name' => 'Gym', 'rate' => '9.4%'],
        ['name' => 'Pool', 'rate' => '7.1%'],
        ['name' => 'Badminton', 'rate' => '6.2%'],
        ['name' => 'Pickleball', 'rate' => '4.8%'],
        ['name' => 'Squash', 'rate' => '3.3%'],
        ['name' => 'Futsal', 'rate' => '2.1%'],
    ];
@endphp

@section('content')
    {{-- 01 Header: revenue this month + filters --}}
    <header class="d-flex flex-wrap align-items-end gap-3 mb-4 mb-md-5">
        <div class="me-auto">
            <x-section-heading number="01" overline="Reports · November 2026 · KL Setapak" />
            <h1 class="display-1 mb-2">RM18,420.00</h1>
            <p class="text-success mb-0">Revenue this month · +12% vs October</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary btn-sm rounded-pill">Nov 2026</button>
            <button type="button" class="btn btn-secondary btn-sm rounded-pill">All venues</button>
            {{-- TODO backend: download every report as CSV --}}
            <a href="#" class="btn btn-primary btn-sm">Export all (CSV)</a>
        </div>
    </header>

    {{-- Scoreboard --}}
    <div class="score-cols mb-5">
        @foreach ($stats as $stat)
            <div>
                <span class="score-num d-block {{ $stat['colour'] }}">{{ $stat['number'] }}</span>
                <small class="text-body-secondary">{{ $stat['label'] }}</small>
            </div>
        @endforeach
    </div>

    <div class="row gx-4 gx-md-5 gy-5">
        {{-- 02 Revenue per day (Chart.js line chart) --}}
        <section class="col-xl-7" aria-label="Revenue per day">
            <div class="d-flex align-items-center">
                <x-section-heading number="02" overline="Revenue per day" />
                <a href="#" class="font-monospace small ms-auto mb-3">CSV <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
            </div>
            <div class="ratio ratio-21x9">
                <canvas id="revenue-chart" role="img" aria-label="Line chart of revenue per day, 1 to 23 November"
                        data-labels='@json($revenueDays)' data-values='@json($revenue)'></canvas>
            </div>
        </section>

        {{-- 03 Peak hours heatmap (plain HTML grid, brighter lime = fuller) --}}
        <section class="col-xl-5" aria-label="Peak hours">
            <div class="d-flex align-items-center">
                <x-section-heading number="03" overline="Peak hours" />
                <a href="#" class="font-monospace small ms-auto mb-3">CSV <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
            </div>
            <div class="m4-heatmap font-monospace small" role="img" aria-label="Peak hours: weekday evenings 19:00-20:00 are fullest; weekends close at midday and after 19:00">
                <span></span>
                @foreach ($hours as $hour)
                    <span class="text-center text-body-secondary">{{ $hour }}</span>
                @endforeach
                @foreach ($peak as $day => $levels)
                    <span class="text-uppercase text-body-secondary">{{ $day }}</span>
                    @foreach ($levels as $level)
                        <span class="m4-heatmap-cell {{ $level === null ? 'bg-body-secondary' : 'bg-primary ' . $shades[$level] }}"></span>
                    @endforeach
                @endforeach
            </div>
            <p class="small text-body-secondary mt-3 mb-0">Brighter = fuller. Grey = closed.</p>
        </section>

        {{-- 04 Usage per facility --}}
        <section class="col-xl-7" aria-label="Usage per facility">
            <div class="d-flex align-items-center">
                <x-section-heading number="04" overline="Usage per facility · booked hours" />
                <a href="#" class="font-monospace small ms-auto mb-3">CSV <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
            </div>
            @foreach ($usage as $facility => $bookedHours)
                <div class="py-2 border-bottom"><div class="row align-items-center gx-3">
                    <span class="col-auto font-monospace text-body-secondary small">{{ sprintf('%02d', $loop->iteration) }}</span>
                    <span class="col-4 col-md-3">{{ $facility }}</span>
                    <span class="col">
                        {{-- Bar width comes from the data, so it is set inline --}}
                        <span class="progress m4-progress-thin" role="progressbar" aria-label="{{ $facility }} booked hours" aria-valuenow="{{ $bookedHours }}" aria-valuemin="0" aria-valuemax="{{ $maxHours }}">
                            <span class="progress-bar {{ $loop->first ? '' : 'bg-light bg-opacity-25' }}" style="width: {{ round($bookedHours / $maxHours * 100) }}%"></span>
                        </span>
                    </span>
                    <span class="col-auto font-monospace small text-end">{{ $bookedHours }} h</span>
                </div></div>
            @endforeach
        </section>

        {{-- 05 No-show rate --}}
        <section class="col-xl-5" aria-label="No-show rate">
            <div class="d-flex align-items-center">
                <x-section-heading number="05" overline="No-show rate" />
                <a href="#" class="font-monospace small ms-auto mb-3">CSV <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
            </div>
            @foreach ($noShow as $row)
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <span>{{ $row['name'] }}</span>
                    <span class="fs-2 font-heading fw-bold {{ $loop->first ? 'text-danger' : '' }}">{{ $row['rate'] }}</span>
                </div>
            @endforeach
            <p class="small text-body-secondary mt-3 mb-0">Gym leads because shared sessions are free to book. Try a 2-strike rule.</p>
        </section>
    </div>
@endsection

@push('scripts')
    {{-- Chart.js is only loaded on this page --}}
    @vite('resources/js/reports.js')
@endpush
