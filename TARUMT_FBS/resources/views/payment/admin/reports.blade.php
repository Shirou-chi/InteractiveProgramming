@extends('layouts.admin')

@section('title', 'Reports')

@php
    $range = ['from' => $from->toDateString(), 'to' => $to->toDateString()];

    $stats = [
        ['label' => 'Revenue', 'number' => 'RM' . number_format($total, 2), 'sub' => 'RM' . number_format($refundedTotal, 2) . ' refunded', 'subColour' => 'text-body-secondary'],
        ['label' => 'Bookings', 'number' => number_format($bookings->count()), 'sub' => number_format($hoursTotal, 1) . ' booked hours', 'subColour' => 'text-body-secondary'],
        ['label' => 'No-show rate', 'number' => number_format($noShowRate, 1) . '%', 'sub' => $noShowCount . ' ' . Str::plural('no-show', $noShowCount), 'subColour' => 'text-danger'],
        ['label' => 'Busiest hour', 'number' => $busiestHour === null ? '-' : sprintf('%02d:00', $busiestHour), 'sub' => $busiestHour === null ? 'No bookings yet' : $peak[$busiestHour] . ' bookings start then', 'subColour' => 'text-body-secondary'],
    ];

    $categoryLabel = 'Bar chart of revenue per category:';
    foreach ($categories as $row) {
        $categoryLabel .= ' ' . $row['name'] . ' RM' . number_format($row['revenue'], 2) . ',';
    }
    $categoryLabel = rtrim($categoryLabel, ',');

    $weekMax = max(1, max(array_map('max', $week)));
    $shades = ['bg-opacity-10', 'bg-opacity-25', 'bg-opacity-50', 'bg-opacity-75', ''];

    $usage = collect($facilities)->sortByDesc('hours');
    $maxHours = max(1, $usage->max('hours'));

    $noShow = collect($facilities)->sortByDesc('rate');
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3">
            <div>
                <h1 class="mb-2">Reports</h1>
                <p class="text-body-secondary mb-0">Bookings, revenue and usage from {{ $from->format('j M Y') }} to {{ $to->format('j M Y') }}.</p>
            </div>
        </div>
        <form method="get" action="{{ route('payment.admin.reports') }}" class="row g-3 align-items-end">
            <div class="col-sm-6 col-lg-3">
                <label for="from" class="form-label">From</label>
                <input type="date" id="from" name="from" class="form-control" value="{{ $range['from'] }}" required>
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="to" class="form-label">To</label>
                <input type="date" id="to" name="to" class="form-control" value="{{ $range['to'] }}" required>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">Show</button>
            </div>
        </form>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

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

    <div class="row g-4 g-xl-5">
        <div class="col-12">
            <section class="card h-100" aria-labelledby="category-title">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                        <h2 id="category-title" class="h3 mb-0">Revenue per category</h2>
                        <a href="{{ route('payment.admin.reports.export', $range + ['type' => 'revenue']) }}" class="small text-body flex-shrink-0">Download CSV</a>
                    </div>
                    <div class="row g-4 align-items-center">
                        <div class="col-md-6">
                            <div class="ratio ratio-21x9">
                                <canvas id="category-chart" role="img" aria-label="{{ $categoryLabel }}"
                                        data-labels="{{ json_encode(array_column($categories, 'name')) }}" data-values="{{ json_encode(array_column($categories, 'revenue')) }}"></canvas>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <dl class="mb-0">
                                @foreach ($categories as $row)
                                    <div class="money-row py-2 border-bottom">
                                        <dt class="fw-normal">{{ $row['name'] }}</dt>
                                        <dd class="money-row-amount mb-0">RM{{ number_format($row['revenue'], 2) }}</dd>
                                    </div>
                                @endforeach
                                <div class="money-row pt-2">
                                    <dt>Total</dt>
                                    <dd class="money-row-amount mb-0">RM{{ number_format($total, 2) }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>
                <div class="card-footer small text-body-secondary px-4 py-3">Paid payments in this range, minus approved refunds.</div>
            </section>
        </div>

        <div class="col-12">
            <section class="card h-100" aria-labelledby="peak-title">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                        <h2 id="peak-title" class="h3 mb-0">Peak hours</h2>
                        <a href="{{ route('payment.admin.reports.export', $range + ['type' => 'peak']) }}" class="small text-body flex-shrink-0">Download CSV</a>
                    </div>
                    <div class="table-responsive">
                        <div class="m4-heatmap font-monospace small" style="grid-template-columns: 2.5rem repeat({{ count($peak) }}, minmax(0, 1fr));" role="img" aria-label="Peak hours by day and start hour, {{ sprintf('%02d:00', array_key_first($peak)) }} to {{ sprintf('%02d:00', array_key_last($peak)) }}">
                            <span></span>
                            @foreach ($peak as $hour => $count)
                                <span class="text-center text-body-secondary">{{ sprintf('%02d', $hour) }}</span>
                            @endforeach
                            @foreach ($week as $day => $counts)
                                <span class="text-body-secondary">{{ $day }}</span>
                                @foreach ($counts as $hour => $count)
                                    <span class="m4-heatmap-cell bg-primary {{ $shades[(int) ceil($count / $weekMax * 4)] }}" title="{{ $day }} {{ sprintf('%02d:00', $hour) }}: {{ $count }} bookings"></span>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="card-footer small text-body-secondary px-4 py-3">Stronger colour = more bookings starting at that hour.</div>
            </section>
        </div>

        <div class="col-xl-7">
            <section class="card h-100" aria-labelledby="usage-title">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center gap-3 mb-2">
                        <h2 id="usage-title" class="h3 mb-0">Booked hours per facility</h2>
                        <a href="{{ route('payment.admin.reports.export', $range + ['type' => 'usage']) }}" class="small text-body flex-shrink-0">Download CSV</a>
                    </div>
                    @foreach ($usage as $row)
                        <div class="d-flex align-items-center gap-3 py-2 {{ $loop->last ? '' : 'border-bottom' }}">
                            <span class="col-5 col-sm-4">{{ $row['name'] }} <small class="d-block text-body-secondary">{{ $row['bookings'] }} {{ Str::plural('booking', $row['bookings']) }}</small></span>
                            <span class="col">
                                <span class="progress m4-progress-thin" role="progressbar" aria-label="{{ $row['name'] }} booked hours" aria-valuenow="{{ $row['hours'] }}" aria-valuemin="0" aria-valuemax="{{ $maxHours }}">
                                    <span class="progress-bar {{ $loop->first ? '' : 'm4-bar-muted' }}" style="width: {{ round($row['hours'] / $maxHours * 100) }}%"></span>
                                </span>
                            </span>
                            <span class="col-3 col-sm-2 money-row-amount small">{{ number_format($row['hours'], 1) }} h</span>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="col-xl-5">
            <section class="card h-100" aria-labelledby="noshow-title">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center gap-3 mb-2">
                        <h2 id="noshow-title" class="h3 mb-0">No-show rate</h2>
                        <a href="{{ route('payment.admin.reports.export', $range + ['type' => 'noshow']) }}" class="small text-body flex-shrink-0">Download CSV</a>
                    </div>
                    <dl class="mb-0">
                        @foreach ($noShow as $row)
                            <div class="money-row py-2 {{ $loop->last ? '' : 'border-bottom' }}">
                                <dt class="fw-normal">{{ $row['name'] }} <small class="d-block text-body-secondary">{{ $row['noShows'] }} of {{ $row['past'] }} past bookings</small></dt>
                                <dd class="money-row-amount mb-0 {{ $loop->first && $row['rate'] > 0 ? 'text-danger' : '' }}">{{ number_format($row['rate'], 1) }}%</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
                <div class="card-footer small text-body-secondary px-4 py-3">No-shows out of bookings that already started and weren't cancelled.</div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/reports.js')
@endpush
