<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\PaymentShare;
use App\Models\Refund;
use App\Support\ListTools;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class ReportController extends Controller
{
    private $options;

    public function index(Request $request)
    {
        abort_unless(Admin::current(), 403);

        $validator = $this->checkDates($request, []);

        $range = [
            'from' => ListTools::date($request->input('from')),
            'to' => ListTools::date($request->input('to')),
        ];
        $filters = $this->filters($request);

        if ($validator->fails()) {
            return view('payment.admin.reports', ['range' => $range, 'from' => null, 'filters' => $filters, 'options' => $this->options()])->withErrors($validator);
        }

        $from = Carbon::parse($request->input('from'))->startOfDay();
        $to = Carbon::parse($request->input('to'))->endOfDay();

        $options = $this->options();
        $categories = $this->revenue($from, $to, $filters);
        $bookings = $this->bookings($from, $to, $filters);
        $list = $this->facilityList($filters);
        $facilities = $this->facilities($bookings, $list);
        $week = $this->week($bookings, $list);
        $peak = $this->peak($week);

        $paidTotal = round(array_sum(array_column($categories, 'paid')), 2);
        $refundedTotal = round(array_sum(array_column($categories, 'refunded')), 2);
        $netTotal = round($paidTotal - $refundedTotal, 2);
        $sstTotal = round(array_sum(array_column($categories, 'sst')), 2);
        $feeTotal = round(array_sum(array_column($categories, 'fee')), 2);
        $discountTotal = round(array_sum(array_column($categories, 'discount')), 2);
        $hoursTotal = array_sum(array_column($facilities, 'hours'));
        $pastTotal = array_sum(array_column($facilities, 'past'));
        $noShowCount = array_sum(array_column($facilities, 'noShows'));
        $noShowRate = $this->rate($noShowCount, $pastTotal);
        $busiestHour = null;

        if (max($peak) > 0) {
            $busiestHour = array_search(max($peak), $peak);
        }

        $usageChart = [
            'labels' => array_column($facilities, 'name'),
            'bookings' => array_column($facilities, 'bookings'),
            'hours' => array_map(fn ($hours) => round($hours, 1), array_column($facilities, 'hours')),
        ];
        $noShowChart = [
            'labels' => array_column($facilities, 'name'),
            'rates' => array_column($facilities, 'rate'),
        ];

        $empty = $bookings->isEmpty() && $paidTotal == 0 && $refundedTotal == 0;

        return view('payment.admin.reports', compact(
            'range', 'filters', 'options', 'from', 'to', 'categories', 'bookings', 'facilities', 'peak', 'week',
            'paidTotal', 'refundedTotal', 'netTotal', 'sstTotal', 'feeTotal', 'discountTotal', 'hoursTotal',
            'noShowCount', 'noShowRate', 'busiestHour', 'usageChart', 'noShowChart', 'empty'
        ));
    }

    public function export(Request $request)
    {
        abort_unless(Admin::current(), 403);

        $validator = $this->checkDates($request, ['type' => ['required', 'in:revenue,usage,peak,noshow,all']]);

        if ($validator->fails()) {
            return redirect()->route('payment.admin.reports', $request->only('from', 'to', 'hour_from', 'hour_to', 'venue', 'facility', 'category'))->withErrors($validator);
        }

        $from = Carbon::parse($request->input('from'))->startOfDay();
        $to = Carbon::parse($request->input('to'))->endOfDay();
        $type = $request->input('type');
        $tables = $this->tables($type, $from, $to, $this->filters($request));
        $rows = [];

        foreach ($tables as $table) {
            if ($type === 'all') {
                $rows[] = [$table['title']];
            }

            $rows[] = $table['headings'];
            $rows = array_merge($rows, $table['rows']);

            if ($type === 'all') {
                $rows[] = [];
            }
        }

        return ListTools::csv('m4-' . $type . '-' . $from->toDateString() . '-to-' . $to->toDateString() . '.csv', $rows);
    }

    public function printList(Request $request)
    {
        abort_unless(Admin::current(), 403);

        $validator = $this->checkDates($request, ['type' => ['nullable', 'in:revenue,usage,peak,noshow,all']]);

        if ($validator->fails()) {
            return redirect()->route('payment.admin.reports', $request->only('from', 'to', 'hour_from', 'hour_to', 'venue', 'facility', 'category'))->withErrors($validator);
        }

        $from = Carbon::parse($request->input('from'))->startOfDay();
        $to = Carbon::parse($request->input('to'))->endOfDay();
        $filters = $this->filters($request);

        $lines = ListTools::filterLines([
            'Dates' => $from->format('j M Y') . ' to ' . $to->format('j M Y'),
            'Time' => $this->timeText($filters),
            'Venue' => $filters['venue'],
            'Facility' => $filters['facility'] === '' ? '' : (string) Facility::find($filters['facility'])?->name,
            'Category' => $filters['category'] === '' ? '' : (string) Category::find($filters['category'])?->name,
        ]);

        return ListTools::printTables('Reports', $lines, $this->tables($request->input('type') ?: 'all', $from, $to, $filters));
    }

    public static function hourOptions($end)
    {
        $options = ['' => 'Any time'];

        foreach (range($end ? 1 : 0, $end ? 24 : 23) as $hour) {
            $options[$hour] = sprintf('%02d:00', $hour);
        }

        return $options;
    }

    public static function categoryOptions()
    {
        return ['' => 'All categories'] + Category::orderBy('name')->pluck('name', 'id')->all();
    }

    private function options()
    {
        if (! $this->options) {
            $this->options = [
                'venue' => ListTools::venueOptions(),
                'facility' => ListTools::facilityOptions(),
                'category' => self::categoryOptions(),
                'facilityVenues' => Facility::pluck('building', 'id')->all(),
            ];
        }

        return $this->options;
    }

    private function filters(Request $request)
    {
        $options = $this->options();

        return [
            'hour_from' => is_string($request->input('hour_from')) ? $request->input('hour_from') : '',
            'hour_to' => is_string($request->input('hour_to')) ? $request->input('hour_to') : '',
            'venue' => ListTools::pick($request->input('venue'), $options['venue'], ''),
            'facility' => ListTools::pick($request->input('facility'), $options['facility'], ''),
            'category' => ListTools::pick($request->input('category'), $options['category'], ''),
        ];
    }

    private function timeText(array $filters)
    {
        if ($filters['hour_from'] === '' && $filters['hour_to'] === '') {
            return '';
        }

        $from = $filters['hour_from'] === '' ? 'start of day' : sprintf('%02d:00', $filters['hour_from']);
        $to = $filters['hour_to'] === '' ? 'end of day' : sprintf('%02d:00', $filters['hour_to']);

        return $from . ' to ' . $to;
    }

    private function tables($type, $from, $to, array $filters)
    {
        $tables = [];

        if ($type === 'revenue' || $type === 'all') {
            $categories = $this->revenue($from, $to, $filters);
            $rows = [];

            foreach ($categories as $row) {
                $rows[] = [$row['name'], $this->money($row['paid']), $this->money($row['refunded']), $this->money($row['net']), $this->money($row['sst']), $this->money($row['fee']), $this->money($row['discount'])];
            }

            $rows[] = [
                'Total',
                $this->money(array_sum(array_column($categories, 'paid'))),
                $this->money(array_sum(array_column($categories, 'refunded'))),
                $this->money(array_sum(array_column($categories, 'net'))),
                $this->money(array_sum(array_column($categories, 'sst'))),
                $this->money(array_sum(array_column($categories, 'fee'))),
                $this->money(array_sum(array_column($categories, 'discount'))),
            ];

            $tables[] = ['title' => 'Revenue per category', 'headings' => ['Category', 'Paid (RM)', 'Refunded (RM)', 'Net (RM)', 'SST (RM)', 'Platform fee (RM)', 'Promo discounts (RM)'], 'rows' => $rows];
        }

        $bookings = $this->bookings($from, $to, $filters);
        $list = $this->facilityList($filters);
        $facilities = $this->facilities($bookings, $list);

        if ($type === 'usage' || $type === 'all') {
            $rows = [];

            foreach ($facilities as $row) {
                $rows[] = [$row['name'], $row['bookings'], number_format($row['hours'], 1, '.', '')];
            }

            $tables[] = ['title' => 'Facility usage', 'headings' => ['Facility', 'Bookings', 'Booked hours'], 'rows' => $rows];
        }

        if ($type === 'peak' || $type === 'all') {
            $week = $this->week($bookings, $list);
            $headings = ['Day'];
            $rows = [];

            foreach (array_keys($this->peak($week)) as $hour) {
                $headings[] = sprintf('%02d:00', $hour);
            }

            foreach ($week as $day => $counts) {
                $rows[] = array_merge([$day], array_values($counts));
            }

            $tables[] = ['title' => 'Busiest hours', 'headings' => $headings, 'rows' => $rows];
        }

        if ($type === 'noshow' || $type === 'all') {
            $rows = [];

            foreach ($facilities as $row) {
                $rows[] = [$row['name'], $row['past'], $row['noShows'], number_format($row['rate'], 1, '.', '')];
            }

            $past = array_sum(array_column($facilities, 'past'));
            $noShows = array_sum(array_column($facilities, 'noShows'));
            $rows[] = ['All facilities', $past, $noShows, number_format($this->rate($noShows, $past), 1, '.', '')];

            $tables[] = ['title' => 'No-show rate', 'headings' => ['Facility', 'Past bookings', 'No-shows', 'No-show rate (%)'], 'rows' => $rows];
        }

        return $tables;
    }

    private function checkDates(Request $request, array $rules)
    {
        $request->mergeIfMissing([
            'from' => today()->subDays(29)->toDateString(),
            'to' => today()->toDateString(),
        ]);

        $hourTo = ['nullable', 'integer', 'between:1,24'];

        if ($request->filled('hour_from')) {
            $hourTo[] = 'gt:hour_from';
        }

        return Validator::make($request->all(), array_merge([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'hour_from' => ['nullable', 'integer', 'between:0,23'],
            'hour_to' => $hourTo,
        ], $rules), [
            'from.required' => 'Pick a from date.',
            'from.date_format' => 'Pick a real from date.',
            'to.required' => 'Pick a to date.',
            'to.date_format' => 'Pick a real to date.',
            'to.after_or_equal' => 'The end date must be on or after the start date.',
            'hour_from.integer' => 'Pick a real start time.',
            'hour_from.between' => 'Pick a real start time.',
            'hour_to.integer' => 'Pick a real end time.',
            'hour_to.between' => 'Pick a real end time.',
            'hour_to.gt' => 'The end time must be after the start time.',
            'type.required' => 'Pick a report to download.',
            'type.in' => 'Pick a report to download.',
        ], [
            'from' => 'from date',
            'to' => 'to date',
            'type' => 'report',
        ]);
    }

    private function limitFacilities($query, array $filters)
    {
        if ($filters['venue'] !== '') {
            $query->where('facilities.building', $filters['venue']);
        }

        if ($filters['facility'] !== '') {
            $query->where('facilities.id', $filters['facility']);
        }

        if ($filters['category'] !== '') {
            $query->where('facilities.category_id', $filters['category']);
        }
    }

    private function inHours($startsAt, array $filters)
    {
        $hour = $startsAt->hour;

        if ($filters['hour_from'] !== '' && $hour < (int) $filters['hour_from']) {
            return false;
        }

        return $filters['hour_to'] === '' || $hour < (int) $filters['hour_to'];
    }

    private function revenue($from, $to, array $filters)
    {
        $rows = [];

        $categories = Category::orderBy('name');

        if ($filters['category'] !== '') {
            $categories->where('id', $filters['category']);
        }

        foreach ($categories->get() as $category) {
            $rows[$category->id] = ['name' => $category->name, 'paid' => 0, 'refunded' => 0, 'net' => 0, 'sst' => 0, 'fee' => 0, 'discount' => 0];
        }

        $payments = Payment::with('booking.unit.facility')
            ->whereIn('status', ['paid', 'refunded'])
            ->whereBetween('paid_at', [$from, $to])
            ->whereHas('booking.unit.facility', function ($facility) use ($filters) {
                $this->limitFacilities($facility, $filters);
            })
            ->get()
            ->filter(fn ($payment) => $this->inHours($payment->booking->starts_at, $filters));

        foreach ($payments as $payment) {
            $this->addPaid($rows[$payment->booking->unit->facility->category_id], $payment, 1);
        }

        $shares = PaymentShare::with('payment.booking.unit.facility')
            ->where('status', 'paid')
            ->whereBetween('updated_at', [$from, $to])
            ->whereHas('payment', function ($payment) use ($filters) {
                $payment->where('status', 'pending')
                    ->whereNull('paid_at')
                    ->whereHas('booking.unit.facility', function ($facility) use ($filters) {
                        $this->limitFacilities($facility, $filters);
                    });
            })
            ->get()
            ->filter(fn ($share) => $this->inHours($share->payment->booking->starts_at, $filters));

        foreach ($shares as $share) {
            $this->addPaid($rows[$share->payment->booking->unit->facility->category_id], $share->payment, (float) $share->amount / (float) $share->payment->amount);
        }

        $refunds = Refund::with('payment.booking.unit.facility')
            ->where('status', 'approved')
            ->whereBetween('updated_at', [$from, $to])
            ->whereHas('payment.booking.unit.facility', function ($facility) use ($filters) {
                $this->limitFacilities($facility, $filters);
            })
            ->get()
            ->filter(fn ($refund) => $this->inHours($refund->payment->booking->starts_at, $filters));

        foreach ($refunds as $refund) {
            $rows[$refund->payment->booking->unit->facility->category_id]['refunded'] += (float) $refund->amount;
        }

        foreach ($rows as $id => $row) {
            $rows[$id]['paid'] = round($row['paid'], 2);
            $rows[$id]['refunded'] = round($row['refunded'], 2);
            $rows[$id]['net'] = round($rows[$id]['paid'] - $rows[$id]['refunded'], 2);
            $rows[$id]['sst'] = round($row['sst'], 2);
            $rows[$id]['fee'] = round($row['fee'], 2);
            $rows[$id]['discount'] = round($row['discount'], 2);
        }

        return $rows;
    }

    private function addPaid(array &$row, $payment, $part)
    {
        $row['paid'] += (float) $payment->amount * $part;
        $row['sst'] += (float) $payment->sst * $part;
        $row['fee'] += (float) $payment->fee * $part;
        $row['discount'] += (float) $payment->discount * $part;
    }

    private function bookings($from, $to, array $filters)
    {
        return Booking::with('unit')
            ->whereIn('status', ['confirmed', 'checked_in', 'no_show'])
            ->whereBetween('starts_at', [$from, $to])
            ->whereHas('unit.facility', function ($facility) use ($filters) {
                $this->limitFacilities($facility, $filters);
            })
            ->get()
            ->filter(fn ($booking) => $this->inHours($booking->starts_at, $filters))
            ->values();
    }

    private function facilityList(array $filters)
    {
        $facilities = Facility::orderBy('name');
        $this->limitFacilities($facilities, $filters);

        return $facilities->get();
    }

    private function facilities($bookings, $list)
    {
        $rows = [];

        $names = [];

        foreach ($list as $facility) {
            $names[$facility->id] = $facility->name;
            $rows[$facility->name] = ['name' => $facility->name, 'bookings' => 0, 'hours' => 0, 'past' => 0, 'noShows' => 0, 'rate' => 0];
        }

        foreach ($bookings as $booking) {
            $id = $names[$booking->unit->facility_id];
            $rows[$id]['bookings']++;
            $rows[$id]['hours'] += $booking->totalHours();

            if ($booking->purpose === null && $booking->starts_at->isPast()) {
                $rows[$id]['past']++;

                if ($booking->status === 'no_show') {
                    $rows[$id]['noShows']++;
                }
            }
        }

        foreach ($rows as $id => $row) {
            $rows[$id]['rate'] = $this->rate($row['noShows'], $row['past']);
        }

        return $rows;
    }

    private function week($bookings, $list)
    {
        $first = 8;
        $last = 21;

        if ($list->isNotEmpty()) {
            $first = (int) substr($list->min('opens_at'), 0, 2);
            $last = (int) substr($list->max('closes_at'), 0, 2) - 1;
        }

        $week = [];

        foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day) {
            for ($hour = $first; $hour <= $last; $hour++) {
                $week[$day][$hour] = 0;
            }
        }

        foreach ($bookings as $booking) {
            $day = $booking->starts_at->format('D');
            $hour = $booking->starts_at->hour;

            if (isset($week[$day][$hour])) {
                $week[$day][$hour]++;
            }
        }

        return $week;
    }

    private function peak($week)
    {
        $peak = [];

        foreach ($week as $counts) {
            foreach ($counts as $hour => $count) {
                $peak[$hour] = ($peak[$hour] ?? 0) + $count;
            }
        }

        return $peak;
    }

    private function rate($count, $total)
    {
        if ($total === 0) {
            return 0;
        }

        return round($count / $total * 100, 1);
    }

    private function money($amount)
    {
        return number_format($amount, 2, '.', '');
    }
}
