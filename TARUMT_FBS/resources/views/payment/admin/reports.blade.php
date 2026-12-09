@extends('layouts.admin')

@section('title', 'Reports')

@php
    $query = array_filter($range + $filters, fn ($value) => $value !== '');
    $facilityVenues = \App\Models\Facility::pluck('building', 'id')->all();
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3">
            <div>
                <h1 class="mb-2">Reports</h1>
                @if ($from)
                    <p class="text-body-secondary mb-0">Bookings, revenue and usage from {{ $from->format('j M Y') }} to {{ $to->format('j M Y') }}.</p>
                @else
                    <p class="text-body-secondary mb-0">Pick a date range to see bookings, revenue and usage.</p>
                @endif
            </div>
            @if ($from)
                <div class="d-flex gap-2">
                    <a href="{{ route('payment.admin.reports.export', $query + ['type' => 'all']) }}" class="btn btn-secondary"><i class="bi bi-filetype-csv me-1" aria-hidden="true"></i>Export CSV</a>
                    <a href="{{ route('payment.admin.reports.print', $query + ['type' => 'all']) }}" target="_blank" rel="noopener" class="btn btn-secondary"><i class="bi bi-printer me-1" aria-hidden="true"></i>Export PDF</a>
                </div>
            @endif
        </div>
        <form method="get" action="{{ route('payment.admin.reports') }}" class="row g-3 align-items-end">
            <x-date-picker name="from" label="From" :value="$range['from']" :error="$errors->first('from')" required class="col-6 col-lg-2" />
            <x-date-picker name="to" label="To" :value="$range['to']" :error="$errors->first('to')" required class="col-6 col-lg-2" />
            <x-dropdown label="Time from" name="hour_from" id="report-hour-from" :options="\App\Http\Controllers\ReportController::hourOptions(false)" :selected="$filters['hour_from']" :error="$errors->first('hour_from')" class="col-6 col-lg-2" />
            <x-dropdown label="Time to" name="hour_to" id="report-hour-to" :options="\App\Http\Controllers\ReportController::hourOptions(true)" :selected="$filters['hour_to']" :error="$errors->first('hour_to')" class="col-6 col-lg-2" />
            <x-dropdown label="Venue" name="venue" id="report-venue" :options="\App\Support\ListTools::venueOptions()" :selected="$filters['venue']" class="col-6 col-lg-2" />
            <x-dropdown label="Facility" name="facility" id="report-facility" :options="\App\Support\ListTools::facilityOptions()" :selected="$filters['facility']" :filters="$facilityVenues" filter-by="report-venue" class="col-6 col-lg-2" />
            <x-dropdown label="Category" name="category" id="report-category" :options="\App\Http\Controllers\ReportController::categoryOptions()" :selected="$filters['category']" class="col-6 col-lg-2" />
            <div class="col-auto d-flex align-items-center gap-2">
                <button type="submit" class="btn btn-primary">Apply</button>
                <a href="{{ route('payment.admin.reports') }}" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </header>

    @error('type')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    @if (! $from)
        <p class="text-body-secondary">Fix the dates above to see the report.</p>
    @elseif ($empty)
        <p class="text-body-secondary">No paid bookings from {{ $from->format('j M Y') }} to {{ $to->format('j M Y') }}.</p>
    @else
        @php
            $busiestText = 'No bookings yet';
            if ($busiestHour !== null && $peak[$busiestHour] === 1) {
                $busiestText = '1 booking starts then';
            } elseif ($busiestHour !== null) {
                $busiestText = $peak[$busiestHour] . ' bookings start then';
            }

            $stats = [
                ['label' => 'Revenue by payment date', 'number' => 'RM' . number_format($total, 2), 'sub' => 'RM' . number_format($refundedTotal, 2) . ' refunded', 'subColour' => 'text-body-secondary'],
                ['label' => 'Bookings by booking date', 'number' => number_format($bookings->count()), 'sub' => number_format($hoursTotal, 1) . ' booked hours', 'subColour' => 'text-body-secondary'],
                ['label' => 'No-show rate', 'number' => number_format($noShowRate, 1) . '%', 'sub' => $noShowCount . ' ' . Str::plural('no-show', $noShowCount), 'subColour' => $noShowCount > 0 ? 'text-danger' : 'text-body-secondary'],
                ['label' => 'Busiest hour', 'number' => $busiestHour === null ? '-' : sprintf('%02d:00', $busiestHour), 'sub' => $busiestText, 'subColour' => 'text-body-secondary'],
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
                        <div class="d-flex flex-wrap justify-content-between align-items-center column-gap-3 mb-3">
                            <h2 id="category-title" class="h3 mb-0">Revenue per category</h2>
                            <a href="{{ route('payment.admin.reports.export', $query + ['type' => 'revenue']) }}" class="btn btn-sm btn-link p-0 text-body text-decoration-underline">Download revenue CSV</a>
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
                                        <dt>Gross total</dt>
                                        <dd class="money-row-amount mb-0">RM{{ number_format($total, 2) }}</dd>
                                    </div>
                                    <div class="money-row pt-2 small text-body-secondary">
                                        <dt class="fw-normal">Less SST (6%)</dt>
                                        <dd class="money-row-amount mb-0">RM{{ number_format($sstTotal, 2) }}</dd>
                                    </div>
                                    <div class="money-row pt-1 small text-body-secondary">
                                        <dt class="fw-normal">Less platform fees</dt>
                                        <dd class="money-row-amount mb-0">RM{{ number_format($feeTotal, 2) }}</dd>
                                    </div>
                                    <div class="money-row pt-2">
                                        <dt>Net</dt>
                                        <dd class="money-row-amount mb-0">RM{{ number_format($total - $sstTotal - $feeTotal, 2) }}</dd>
                                    </div>
                                </dl>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer small text-body-secondary px-4 py-3">Revenue counts payments by the date they were paid, minus approved refunds. Bookings count by the date of the booking. Net is gross minus SST and platform fees.</div>
                </section>
            </div>

            <div class="col-12">
                <section class="card h-100" aria-labelledby="peak-title">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center column-gap-3 mb-3">
                            <h2 id="peak-title" class="h3 mb-0">Busiest hours</h2>
                            <a href="{{ route('payment.admin.reports.export', $query + ['type' => 'peak']) }}" class="btn btn-sm btn-link p-0 text-body text-decoration-underline">Download busiest hours CSV</a>
                        </div>
                        <div class="m4-heatmap font-monospace small" style="grid-template-columns: 2.5rem repeat({{ count($peak) }}, minmax(0, 1fr)); min-width: 0;" aria-hidden="true">
                            <span></span>
                            @foreach ($peak as $hour => $count)
                                <span class="text-center text-body-secondary text-nowrap"><span class="{{ $hour % 2 ? 'd-none d-sm-inline' : '' }}">{{ $hour }}</span></span>
                            @endforeach
                            @foreach ($week as $day => $counts)
                                <span class="text-body-secondary">{{ $day }}</span>
                                @foreach ($counts as $hour => $count)
                                    <span class="m4-heatmap-cell bg-primary {{ $shades[(int) ceil($count / $weekMax * 4)] }}" title="{{ $day }} {{ sprintf('%02d:00', $hour) }}: {{ $count }} {{ Str::plural('booking', $count) }}"></span>
                                @endforeach
                            @endforeach
                        </div>
                        <div class="visually-hidden">
                            <table>
                                <caption>Bookings by day and start hour, {{ sprintf('%02d:00', array_key_first($peak)) }} to {{ sprintf('%02d:00', array_key_last($peak)) }}</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Day</th>
                                        @foreach ($peak as $hour => $count)
                                            <th scope="col">{{ sprintf('%02d:00', $hour) }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($week as $day => $counts)
                                        <tr>
                                            <th scope="row">{{ $day }}</th>
                                            @foreach ($counts as $count)
                                                <td>{{ $count }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer small text-body-secondary px-4 py-3">Stronger colour = more bookings starting at that hour.</div>
                </section>
            </div>

            <div class="col-xl-7">
                <section class="card h-100" aria-labelledby="usage-title">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center column-gap-3 mb-2">
                            <h2 id="usage-title" class="h3 mb-0">Booked hours per facility</h2>
                            <a href="{{ route('payment.admin.reports.export', $query + ['type' => 'usage']) }}" class="btn btn-sm btn-link p-0 text-body text-decoration-underline">Download usage CSV</a>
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
                        <div class="d-flex flex-wrap justify-content-between align-items-center column-gap-3 mb-2">
                            <h2 id="noshow-title" class="h3 mb-0">No-show rate</h2>
                            <a href="{{ route('payment.admin.reports.export', $query + ['type' => 'noshow']) }}" class="btn btn-sm btn-link p-0 text-body text-decoration-underline">Download no-shows CSV</a>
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
    @endif
@endsection

@push('scripts')
    @vite('resources/js/reports.js')
@endpush
