{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.11 Reports dashboard --}}
@extends('layouts.admin')

@section('title', 'Reports')

@php
    // Dummy data: November 2026, KL Setapak. Four key numbers, one row of equal cards.
    $stats = [
        ['label' => 'Revenue', 'number' => 'RM18,420', 'sub' => '+12% vs October', 'subColour' => 'text-success'],
        ['label' => 'Bookings', 'number' => '3,842', 'sub' => '+8% vs October', 'subColour' => 'text-success'],
        ['label' => 'No-show rate', 'number' => '6.8%', 'sub' => '261 no-shows', 'subColour' => 'text-danger'],
        ['label' => 'Busiest hour', 'number' => '20:00', 'sub' => 'Mon-Thu · Badminton 98% full', 'subColour' => 'text-body-secondary'],
    ];
    $months = ['Nov 2026', 'Oct 2026', 'Sep 2026'];
    $venues = ['All venues', 'Sports Complex', 'Skyfield Arena', 'Swimming Pool'];

    // Revenue per day (RM), 1-23 Nov (the month so far). Adds up to RM18,420, the same as the Revenue card above.
    // The chart in resources/js/reports.js reads these from data- attributes.
    $revenueDays = range(1, 23);
    $revenue = [680, 740, 920, 1100, 1200, 560, 590, 630, 700, 840, 980, 1030, 580, 560, 660, 670, 880, 1040, 1120, 720, 680, 740, 800];

    // Revenue per facility category (RM), same days (1-23 Nov). Biggest first.
    // Adds up to RM18,420 too: Revenue card = sum of the days = sum of the categories.
    // The chart in resources/js/reports.js reads these from data- attributes.
    $categories = ['Sports' => 15240, 'Recreation' => 3180, 'Discussion Room' => 0];
    $categoryTotal = array_sum($categories);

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
    {{-- Page header: title + one-line lead, then the filters and the one main action --}}
    <header class="mb-4 mb-md-5">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3">
            <div>
                <h1 class="mb-2">Reports</h1>
                <p class="text-body-secondary mb-0">Bookings, revenue and usage for one month at one campus.</p>
            </div>
            {{-- TODO backend: download every report as CSV --}}
            <a href="#" class="btn btn-primary">Export all (CSV)</a>
        </div>
        <div class="row g-3">
            <div class="col-sm-6 col-lg-3"><x-dropdown label="Month" name="month" :options="$months" /></div>
            <div class="col-sm-6 col-lg-3"><x-dropdown label="Venue" name="venue" :options="$venues" /></div>
        </div>
    </header>

    {{-- Key numbers: 2 per row on phones, 4 in one row from 1200 px. h-100 = same height in each row. --}}
    <div class="row row-cols-2 row-cols-xl-4 g-3 g-md-4 mb-4 mb-xl-5">
        @foreach ($stats as $stat)
            <div class="col">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="text-body-secondary mb-1">{{ $stat['label'] }}</p>
                        <p class="font-heading fw-bold fs-2 text-nowrap mb-1">{{ $stat['number'] }}</p>
                        <p class="small mb-0 {{ $stat['subColour'] }}">{{ $stat['sub'] }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Charts: 2 equal-height cards per row from 992 px, 1 on phones --}}
    <div class="row g-4 g-xl-5">
        {{-- Revenue per category: bar chart on the left, same numbers as a table on the right. Full width, so the pairs below stay equal. --}}
        <div class="col-12">
            <section class="card h-100" aria-labelledby="category-title">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                        <h2 id="category-title" class="h3 mb-0">Revenue per category</h2>
                        <a href="#" class="small text-body flex-shrink-0">Download CSV</a>
                    </div>
                    <div class="row g-4 align-items-center">
                        <div class="col-md-6">
                            <div class="ratio ratio-21x9">
                                <canvas id="category-chart" role="img" aria-label="Bar chart of revenue per category: Sports RM15,240, Recreation RM3,180, Discussion Room RM0"
                                        data-labels='@json(array_keys($categories))' data-values='@json(array_values($categories))'></canvas>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <dl class="mb-0">
                                @foreach ($categories as $category => $amount)
                                    <div class="money-row py-2 border-bottom">
                                        <dt class="fw-normal">{{ $category }}</dt>
                                        <dd class="money-row-amount mb-0">RM{{ number_format($amount, 2) }}</dd>
                                    </div>
                                @endforeach
                                <div class="money-row pt-2">
                                    <dt>Total</dt>
                                    <dd class="money-row-amount mb-0">RM{{ number_format($categoryTotal, 2) }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>
                <div class="card-footer small text-body-secondary px-4 py-3">Discussion Room is RM0.00 because no rooms are bookable yet.</div>
            </section>
        </div>

        {{-- Revenue per day (Chart.js line chart) --}}
        <div class="col-xl-7">
            <section class="card h-100" aria-labelledby="revenue-title">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                        <h2 id="revenue-title" class="h3 mb-0">Revenue per day</h2>
                        <a href="#" class="small text-body flex-shrink-0">Download CSV</a>
                    </div>
                    <div class="ratio ratio-21x9">
                        <canvas id="revenue-chart" role="img" aria-label="Line chart of revenue per day, 1 to 23 November"
                                data-labels='@json($revenueDays)' data-values='@json($revenue)'></canvas>
                    </div>
                </div>
            </section>
        </div>

        {{-- Peak hours heatmap (plain HTML grid, brighter lime = fuller). Scrolls inside its own wrapper if too narrow. --}}
        <div class="col-xl-5">
            <section class="card h-100" aria-labelledby="peak-title">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                        <h2 id="peak-title" class="h3 mb-0">Peak hours</h2>
                        <a href="#" class="small text-body flex-shrink-0">Download CSV</a>
                    </div>
                    <div class="table-responsive">
                        <div class="m4-heatmap font-monospace small" role="img" aria-label="Peak hours: weekday evenings 19:00-20:00 are fullest; weekends close at midday and after 19:00">
                            <span></span>
                            @foreach ($hours as $hour)
                                <span class="text-center text-body-secondary">{{ $hour }}</span>
                            @endforeach
                            @foreach ($peak as $day => $levels)
                                <span class="text-body-secondary">{{ $day }}</span>
                                @foreach ($levels as $level)
                                    <span class="m4-heatmap-cell {{ $level === null ? 'bg-body-secondary' : 'bg-primary ' . $shades[$level] }}"></span>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="card-footer small text-body-secondary px-4 py-3">Brighter = fuller. Grey = closed.</div>
            </section>
        </div>

        {{-- Usage per facility: name | bar | hours (fixed-width right column so the numbers line up) --}}
        <div class="col-xl-7">
            <section class="card h-100" aria-labelledby="usage-title">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center gap-3 mb-2">
                        <h2 id="usage-title" class="h3 mb-0">Booked hours per facility</h2>
                        <a href="#" class="small text-body flex-shrink-0">Download CSV</a>
                    </div>
                    @foreach ($usage as $facility => $bookedHours)
                        <div class="d-flex align-items-center gap-3 py-2 {{ $loop->last ? '' : 'border-bottom' }}">
                            <span class="col-5 col-sm-4">{{ $facility }}</span>
                            <span class="col">
                                {{-- Bar width comes from the data, so it is set inline --}}
                                <span class="progress m4-progress-thin" role="progressbar" aria-label="{{ $facility }} booked hours" aria-valuenow="{{ $bookedHours }}" aria-valuemin="0" aria-valuemax="{{ $maxHours }}">
                                    <span class="progress-bar {{ $loop->first ? '' : 'bg-light bg-opacity-25' }}" style="width: {{ round($bookedHours / $maxHours * 100) }}%"></span>
                                </span>
                            </span>
                            <span class="col-3 col-sm-2 money-row-amount small">{{ number_format($bookedHours) }} h</span>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- No-show rate per facility: name | rate (.money-row) --}}
        <div class="col-xl-5">
            <section class="card h-100" aria-labelledby="noshow-title">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center gap-3 mb-2">
                        <h2 id="noshow-title" class="h3 mb-0">No-show rate</h2>
                        <a href="#" class="small text-body flex-shrink-0">Download CSV</a>
                    </div>
                    <dl class="mb-0">
                        @foreach ($noShow as $row)
                            <div class="money-row py-2 {{ $loop->last ? '' : 'border-bottom' }}">
                                <dt class="fw-normal">{{ $row['name'] }}</dt>
                                <dd class="money-row-amount mb-0 {{ $loop->first ? 'text-danger' : '' }}">{{ $row['rate'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
                <div class="card-footer small text-body-secondary px-4 py-3">Gym leads because shared sessions are free to book. Try a 2-strike rule.</div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    {{-- Chart.js is only loaded on this page --}}
    @vite('resources/js/reports.js')
@endpush
