{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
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

            $money = fn ($amount) => number_format($amount, 2);

            $stats = [
                ['label' => 'Paid', 'number' => 'RM' . $money($paidTotal), 'sub' => 'incl. RM' . $money($sstTotal) . ' SST', 'subColour' => 'text-body-secondary'],
                ['label' => 'Refunded', 'number' => 'RM' . $money($refundedTotal), 'sub' => 'approved refunds', 'subColour' => 'text-body-secondary'],
                ['label' => 'Net revenue', 'number' => 'RM' . $money($netTotal), 'sub' => 'paid minus refunded', 'subColour' => 'text-body-secondary'],
                ['label' => 'Bookings', 'number' => number_format($bookings->count()), 'sub' => 'by booking date', 'subColour' => 'text-body-secondary'],
                ['label' => 'Booked hours', 'number' => number_format($hoursTotal, 1), 'sub' => 'across ' . count($facilities) . ' ' . Str::plural('facility', count($facilities)), 'subColour' => 'text-body-secondary'],
                ['label' => 'No-show rate', 'number' => number_format($noShowRate, 1) . '%', 'sub' => $noShowCount . ' ' . Str::plural('no-show', $noShowCount), 'subColour' => $noShowCount > 0 ? 'text-danger' : 'text-body-secondary'],
            ];

            $weekMax = $week === [] ? 1 : max(1, max(array_map('max', $week)));
            $shades = ['bg-opacity-10', 'bg-opacity-25', 'bg-opacity-50', 'bg-opacity-75', ''];

            $usage = collect($facilities)->sortByDesc('hours');
            $noShow = collect($facilities)->sortByDesc('rate');
            $pastTotal = array_sum(array_column($facilities, 'past'));
            $noPayments = $paidTotal == 0 && $refundedTotal == 0;
            $chartHeight = fn ($rows, $step) => 'min-height: ' . max(14, 4 + $rows * $step) . 'rem';
        @endphp

        <section class="mb-4 mb-md-5" aria-labelledby="summary-title">
            @include('payment.admin.partials.report-head', ['num' => '02', 'id' => 'summary-title', 'title' => 'Summary'])
            <div class="row row-cols-2 row-cols-md-3 row-cols-xxl-6 g-3">
                @foreach ($stats as $stat)
                    <div class="col">
                        <div class="card h-100">
                            <div class="card-body">
                                <p class="text-body-secondary mb-1">{{ $stat['label'] }}</p>
                                <p class="font-heading fw-bold fs-4 text-nowrap mb-1">{{ $stat['number'] }}</p>
                                <p class="small mb-0 {{ $stat['subColour'] }}">{{ $stat['sub'] }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="mb-4 mb-md-5" aria-labelledby="category-title">
            @include('payment.admin.partials.report-head', ['num' => '03', 'id' => 'category-title', 'title' => 'Revenue by category', 'csv' => route('payment.admin.reports.export', $query + ['type' => 'revenue']), 'csvName' => 'revenue'])
            @if ($noPayments)
                <div class="card"><div class="card-body"><p class="text-body-secondary mb-0">No payments or refunds in this range.</p></div></div>
            @else
                <div class="row g-3 g-md-4">
                    <div class="col-xl-4">
                        <div class="card h-100">
                            <div class="card-body d-flex flex-column">
                                <div class="report-chart" style="{{ $chartHeight(count($categories), 2) }}">
                                    <canvas id="category-chart" role="img" aria-label="Bar chart of net revenue per category. The table lists the same figures."
                                            data-report-chart="category" data-chart="{{ json_encode(['labels' => array_column($categories, 'name'), 'values' => array_column($categories, 'net')]) }}"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-8">
                        <div class="card h-100">
                            <div class="card-body">
                                <table class="table table-sm align-middle report-table mb-0">
                                    <caption class="visually-hidden">Revenue by category in ringgit</caption>
                                    <thead>
                                        <tr>
                                            <th scope="col">Category</th>
                                            <th scope="col" class="text-end">Paid</th>
                                            <th scope="col" class="text-end">Refunded</th>
                                            <th scope="col" class="text-end">Net</th>
                                            <th scope="col" class="text-end d-none d-md-table-cell">SST</th>
                                            <th scope="col" class="text-end d-none d-md-table-cell">Fee</th>
                                            <th scope="col" class="text-end d-none d-md-table-cell">Promo</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($categories as $row)
                                            <tr>
                                                <th scope="row" class="fw-normal">{{ $row['name'] }}</th>
                                                <td class="money-row-amount">{{ $money($row['paid']) }}</td>
                                                <td class="money-row-amount">{{ $money($row['refunded']) }}</td>
                                                <td class="money-row-amount">{{ $money($row['net']) }}</td>
                                                <td class="money-row-amount d-none d-md-table-cell">{{ $money($row['sst']) }}</td>
                                                <td class="money-row-amount d-none d-md-table-cell">{{ $money($row['fee']) }}</td>
                                                <td class="money-row-amount d-none d-md-table-cell">{{ $money($row['discount']) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="fw-semibold">
                                            <th scope="row">Total (RM)</th>
                                            <td class="money-row-amount">{{ $money($paidTotal) }}</td>
                                            <td class="money-row-amount">{{ $money($refundedTotal) }}</td>
                                            <td class="money-row-amount">{{ $money($netTotal) }}</td>
                                            <td class="money-row-amount d-none d-md-table-cell">{{ $money($sstTotal) }}</td>
                                            <td class="money-row-amount d-none d-md-table-cell">{{ $money($feeTotal) }}</td>
                                            <td class="money-row-amount d-none d-md-table-cell">{{ $money($discountTotal) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                                <dl class="d-md-none small text-body-secondary mt-3 mb-0">
                                    <div class="money-row"><dt class="fw-normal">SST (6%) included in paid</dt><dd class="money-row-amount mb-0">RM{{ $money($sstTotal) }}</dd></div>
                                    <div class="money-row"><dt class="fw-normal">Platform fees included in paid</dt><dd class="money-row-amount mb-0">RM{{ $money($feeTotal) }}</dd></div>
                                    <div class="money-row"><dt class="fw-normal">Promo discounts given</dt><dd class="money-row-amount mb-0">RM{{ $money($discountTotal) }}</dd></div>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
                <p class="small text-body-secondary mt-3 mb-0">Amounts in RM. Paid counts payments by the date they were paid, plus shares already paid on split payments. Refunded counts approved refunds by the date they were approved. Net is paid minus refunded. SST, Fee and Promo are already included in Paid; Promo is the discount given. Bookings count by the date of the booking.</p>
            @endif
        </section>

        <section class="mb-4 mb-md-5" aria-labelledby="usage-title">
            @include('payment.admin.partials.report-head', ['num' => '04', 'id' => 'usage-title', 'title' => 'Usage per facility', 'csv' => route('payment.admin.reports.export', $query + ['type' => 'usage']), 'csvName' => 'usage'])
            @if ($bookings->isEmpty())
                <div class="card"><div class="card-body"><p class="text-body-secondary mb-0">No bookings in this range.</p></div></div>
            @else
                <div class="row g-3 g-md-4">
                    <div class="col-xl-6">
                        <div class="card h-100">
                            <div class="card-body d-flex flex-column">
                                <div class="report-chart" style="{{ $chartHeight(count($usageChart['labels']), 2.1) }}">
                                    <canvas id="usage-chart" role="img" aria-label="Bar chart of bookings and booked hours per facility. The table lists the same figures."
                                            data-report-chart="usage" data-chart="{{ json_encode($usageChart) }}"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-6">
                        <div class="card h-100">
                            <div class="card-body">
                                <table class="table table-sm align-middle report-table mb-0">
                                    <caption class="visually-hidden">Bookings and booked hours per facility</caption>
                                    <thead>
                                        <tr>
                                            <th scope="col">Facility</th>
                                            <th scope="col" class="text-end">Bookings</th>
                                            <th scope="col" class="text-end">Hours</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($usage as $row)
                                            <tr>
                                                <th scope="row" class="fw-normal">{{ $row['name'] }}</th>
                                                <td class="money-row-amount">{{ number_format($row['bookings']) }}</td>
                                                <td class="money-row-amount">{{ number_format($row['hours'], 1) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="fw-semibold">
                                            <th scope="row">Total</th>
                                            <td class="money-row-amount">{{ number_format(array_sum(array_column($facilities, 'bookings'))) }}</td>
                                            <td class="money-row-amount">{{ number_format($hoursTotal, 1) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </section>

        <section class="mb-4 mb-md-5" aria-labelledby="noshow-title">
            @include('payment.admin.partials.report-head', ['num' => '05', 'id' => 'noshow-title', 'title' => 'No-show rate', 'csv' => route('payment.admin.reports.export', $query + ['type' => 'noshow']), 'csvName' => 'no-shows'])
            @if ($pastTotal === 0)
                <div class="card"><div class="card-body"><p class="text-body-secondary mb-0">No bookings have started in this range yet, so there is no no-show rate.</p></div></div>
            @else
                <div class="row g-3 g-md-4">
                    <div class="col-xl-6">
                        <div class="card h-100">
                            <div class="card-body d-flex flex-column">
                                <div class="report-chart" style="{{ $chartHeight(count($noShowChart['labels']), 1.9) }}">
                                    <canvas id="noshow-chart" role="img" aria-label="Bar chart of the no-show rate per facility. The table lists the same figures."
                                            data-report-chart="noshow" data-chart="{{ json_encode($noShowChart) }}"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-6">
                        <div class="card h-100">
                            <div class="card-body">
                                <table class="table table-sm align-middle report-table mb-0">
                                    <caption class="visually-hidden">No-show rate per facility</caption>
                                    <thead>
                                        <tr>
                                            <th scope="col">Facility</th>
                                            <th scope="col" class="text-end">Past bookings</th>
                                            <th scope="col" class="text-end">No-shows</th>
                                            <th scope="col" class="text-end">Rate</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($noShow as $row)
                                            <tr>
                                                <th scope="row" class="fw-normal">{{ $row['name'] }}</th>
                                                <td class="money-row-amount">{{ number_format($row['past']) }}</td>
                                                <td class="money-row-amount">{{ number_format($row['noShows']) }}</td>
                                                <td class="money-row-amount {{ $loop->first && $row['rate'] > 0 ? 'text-danger' : '' }}">{{ number_format($row['rate'], 1) }}%</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="fw-semibold">
                                            <th scope="row">All facilities</th>
                                            <td class="money-row-amount">{{ number_format($pastTotal) }}</td>
                                            <td class="money-row-amount">{{ number_format($noShowCount) }}</td>
                                            <td class="money-row-amount">{{ number_format($noShowRate, 1) }}%</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <p class="small text-body-secondary mt-3 mb-0">No-shows out of non-event bookings that already started and weren't cancelled.</p>
            @endif
        </section>

        <section aria-labelledby="peak-title">
            @include('payment.admin.partials.report-head', ['num' => '06', 'id' => 'peak-title', 'title' => 'Busiest hours', 'csv' => route('payment.admin.reports.export', $query + ['type' => 'peak']), 'csvName' => 'busiest hours'])
            <div class="card">
                <div class="card-body">
                    @if ($busiestHour === null)
                        <p class="text-body-secondary mb-0">No bookings start in this range.</p>
                    @else
                        <p class="mb-3"><span class="text-body-secondary">Busiest hour</span> <span class="fw-semibold">{{ sprintf('%02d:00', $busiestHour) }}</span> <span class="text-body-secondary">· {{ $busiestText }}</span></p>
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
                    @endif
                </div>
                <div class="card-footer small text-body-secondary px-4 py-3">Stronger colour = more bookings starting at that hour. Grey = no bookings.</div>
            </div>
        </section>
    @endif
@endsection

@push('scripts')
    @vite('resources/js/reports.js')
@endpush
