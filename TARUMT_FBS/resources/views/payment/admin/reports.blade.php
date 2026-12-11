@extends('layouts.admin')

@section('title', 'Reports')

@php
    $query = array_filter($range + $filters, fn ($value) => $value !== '');
@endphp

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <p class="section-mark mb-2">
                <span class="section-mark-num">01</span>
                <span>Reports{{ $from ? ' · ' . $from->format('j M Y') . ' – ' . $to->format('j M Y') : '' }} · {{ $filters['venue'] ?: 'All venues' }}</span>
            </p>
            <h1 class="mb-2">Reports</h1>
            @if ($from)
                <p class="text-body-secondary mb-0">Bookings, revenue and usage from {{ $from->format('j M Y') }} to {{ $to->format('j M Y') }}.</p>
            @else
                <p class="text-body-secondary mb-0">Pick a date range to see bookings, revenue and usage.</p>
            @endif
        </div>
        @if ($from)
            @include('payment.admin.partials.export-menu', [
                'csv' => route('payment.admin.reports.export', $query + ['type' => 'all']),
                'pdf' => route('payment.admin.reports.print', $query + ['type' => 'all']),
            ])
        @endif
    </header>

    <form method="get" action="{{ route('payment.admin.reports') }}" class="filter-bar report-filters mb-4 mb-md-5">
        <x-date-range id="report-dates" :from="$range['from']" :to="$range['to']" :error="$errors->first('from') ?: $errors->first('to')" />
        <x-hour-range id="report-time" :from="$filters['hour_from']" :to="$filters['hour_to']" :error="$errors->first('hour_from') ?: $errors->first('hour_to')" note="Counts bookings that start in this window." />
        <x-dropdown inline label="Venue" name="venue" id="report-venue" :options="$options['venue']" :selected="$filters['venue']" />
        <x-dropdown inline label="Facility" name="facility" id="report-facility" :options="$options['facility']" :selected="$filters['facility']" :filters="$options['facilityVenues']" filter-by="report-venue" />
        <x-dropdown inline label="Category" name="category" id="report-category" :options="['' => 'All'] + $options['category']" :selected="$filters['category']" />
        <div class="d-flex align-items-center gap-3 ms-auto">
            <a href="{{ route('payment.admin.reports') }}" class="fw-semibold">Reset</a>
            <button type="submit" class="btn btn-primary">Apply</button>
        </div>
    </form>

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
                ['label' => 'Net revenue', 'number' => 'RM' . number_format($netTotal, 2), 'sub' => 'RM' . number_format($paidTotal, 2) . ' paid, RM' . number_format($refundedTotal, 2) . ' refunded', 'subColour' => 'text-body-secondary'],
                ['label' => 'Bookings by booking date', 'number' => number_format($bookings->count()), 'sub' => number_format($hoursTotal, 1) . ' booked hours', 'subColour' => 'text-body-secondary'],
                ['label' => 'No-show rate', 'number' => number_format($noShowRate, 1) . '%', 'sub' => $noShowCount . ' ' . Str::plural('no-show', $noShowCount), 'subColour' => $noShowCount > 0 ? 'text-danger' : 'text-body-secondary'],
                ['label' => 'Busiest hour', 'number' => $busiestHour === null ? '-' : sprintf('%02d:00', $busiestHour), 'sub' => $busiestText, 'subColour' => 'text-body-secondary'],
            ];

            $categoryLabel = 'Bar chart of revenue per category:';
            foreach ($categories as $row) {
                $categoryLabel .= ' ' . $row['name'] . ' RM' . number_format($row['net'], 2) . ',';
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
                            <h2 id="category-title" class="section-mark"><span class="section-mark-num">02</span>Revenue per category</h2>
                            <a href="{{ route('payment.admin.reports.export', $query + ['type' => 'revenue']) }}" class="csv-link" aria-label="Download revenue CSV">CSV <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
                        </div>
                        <div class="row g-4 align-items-center">
                            <div class="col-md-6">
                                <div class="ratio ratio-21x9">
                                    <canvas id="category-chart" role="img" aria-label="{{ $categoryLabel }}"
                                            data-labels="{{ json_encode(array_column($categories, 'name')) }}" data-values="{{ json_encode(array_column($categories, 'net')) }}"></canvas>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <dl class="mb-0">
                                    @foreach ($categories as $row)
                                        <div class="money-row py-2 border-bottom">
                                            <dt class="fw-normal">{{ $row['name'] }}</dt>
                                            <dd class="money-row-amount mb-0">RM{{ number_format($row['net'], 2) }}</dd>
                                        </div>
                                    @endforeach
                                    <div class="money-row pt-2">
                                        <dt>Paid</dt>
                                        <dd class="money-row-amount mb-0">RM{{ number_format($paidTotal, 2) }}</dd>
                                    </div>
                                    <div class="money-row pt-1">
                                        <dt>Refunded</dt>
                                        <dd class="money-row-amount mb-0">RM{{ number_format($refundedTotal, 2) }}</dd>
                                    </div>
                                    <div class="money-row pt-1">
                                        <dt>Net</dt>
                                        <dd class="money-row-amount mb-0">RM{{ number_format($netTotal, 2) }}</dd>
                                    </div>
                                    <div class="money-row pt-2 small text-body-secondary">
                                        <dt class="fw-normal">SST (6%) included in paid</dt>
                                        <dd class="money-row-amount mb-0">RM{{ number_format($sstTotal, 2) }}</dd>
                                    </div>
                                    <div class="money-row pt-1 small text-body-secondary">
                                        <dt class="fw-normal">Platform fees included in paid</dt>
                                        <dd class="money-row-amount mb-0">RM{{ number_format($feeTotal, 2) }}</dd>
                                    </div>
                                    <div class="money-row pt-1 small text-body-secondary">
                                        <dt class="fw-normal">Promo discounts given</dt>
                                        <dd class="money-row-amount mb-0">RM{{ number_format($discountTotal, 2) }}</dd>
                                    </div>
                                </dl>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer small text-body-secondary px-4 py-3">Paid counts payments by the date they were paid, plus shares already paid on split payments. Refunded counts approved refunds by the date they were approved. Net is paid minus refunded. Bookings count by the date of the booking.</div>
                </section>
            </div>

            <div class="col-12">
                <section class="card h-100" aria-labelledby="peak-title">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center column-gap-3 mb-3">
                            <h2 id="peak-title" class="section-mark"><span class="section-mark-num">03</span>Busiest hours</h2>
                            <a href="{{ route('payment.admin.reports.export', $query + ['type' => 'peak']) }}" class="csv-link" aria-label="Download busiest hours CSV">CSV <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
                        </div>
                        <div class="m4-heatmap" style="grid-template-columns: 2.5rem repeat({{ count($peak) }}, minmax(0, 1fr)); min-width: 0;" aria-hidden="true">
                            <span></span>
                            @foreach ($peak as $hour => $count)
                                <span class="m4-heatmap-label text-center text-nowrap"><span class="{{ $hour % 2 ? 'd-none d-sm-inline' : '' }}">{{ sprintf('%02d', $hour) }}</span></span>
                            @endforeach
                            @foreach ($week as $day => $counts)
                                <span class="m4-heatmap-label">{{ $day }}</span>
                                @foreach ($counts as $hour => $count)
                                    <span class="m4-heatmap-cell {{ $count === 0 ? 'm4-heatmap-cell-empty' : 'bg-primary ' . $shades[(int) ceil($count / $weekMax * 4)] }}" title="{{ $day }} {{ sprintf('%02d:00', $hour) }}: {{ $count }} {{ Str::plural('booking', $count) }}"></span>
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
                    <div class="card-footer small text-body-secondary px-4 py-3">Stronger colour = more bookings starting at that hour. Grey = no bookings.</div>
                </section>
            </div>

            <div class="col-xl-7">
                <section class="card h-100" aria-labelledby="usage-title">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center column-gap-3 mb-2">
                            <h2 id="usage-title" class="section-mark"><span class="section-mark-num">04</span>Booked hours per facility</h2>
                            <a href="{{ route('payment.admin.reports.export', $query + ['type' => 'usage']) }}" class="csv-link" aria-label="Download usage CSV">CSV <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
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
                            <h2 id="noshow-title" class="section-mark"><span class="section-mark-num">05</span>No-show rate</h2>
                            <a href="{{ route('payment.admin.reports.export', $query + ['type' => 'noshow']) }}" class="csv-link" aria-label="Download no-shows CSV">CSV <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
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
                    <div class="card-footer small text-body-secondary px-4 py-3">No-shows out of non-event bookings that already started and weren't cancelled.</div>
                </section>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    @vite('resources/js/reports.js')
@endpush
