<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Facility;
use App\Models\Payment;
use App\Support\ListTools;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Admin::current(), 403);

        $validator = $this->checkDates($request, []);

        $range = [
            'from' => is_string($request->input('from')) ? $request->input('from') : '',
            'to' => is_string($request->input('to')) ? $request->input('to') : '',
        ];
        $filters = $this->filters($request);

        if ($validator->fails()) {
            return view('payment.admin.reports', ['range' => $range, 'from' => null, 'filters' => $filters])->withErrors($validator);
        }

        $from = Carbon::parse($request->input('from'))->startOfDay();
        $to = Carbon::parse($request->input('to'))->endOfDay();

        $categories = $this->revenue($from, $to, $filters);
        $bookings = $this->bookings($from, $to, $filters);
        $facilities = $this->facilities($bookings, $filters);
        $peak = $this->peak($bookings);
        $week = $this->week($bookings);

        $total = array_sum(array_column($categories, 'revenue'));
        $sstTotal = round(array_sum(array_column($categories, 'sst')), 2);
        $feeTotal = round(array_sum(array_column($categories, 'fee')), 2);
        $refundedTotal = array_sum(array_column($categories, 'refunded'));
        $hoursTotal = array_sum(array_column($facilities, 'hours'));
        $pastTotal = array_sum(array_column($facilities, 'past'));
        $noShowCount = array_sum(array_column($facilities, 'noShows'));
        $noShowRate = $this->rate($noShowCount, $pastTotal);
        $busiestHour = null;

        if (max($peak) > 0) {
            $busiestHour = array_search(max($peak), $peak);
        }

        $empty = $bookings->isEmpty() && array_sum(array_column($categories, 'paid')) == 0;

        return view('payment.admin.reports', compact(
            'range', 'filters', 'from', 'to', 'categories', 'bookings', 'facilities', 'peak', 'week',
            'total', 'sstTotal', 'feeTotal', 'refundedTotal', 'hoursTotal', 'noShowCount', 'noShowRate', 'busiestHour', 'empty'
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

    private function filters(Request $request)
    {
        return [
            'hour_from' => is_string($request->input('hour_from')) ? $request->input('hour_from') : '',
            'hour_to' => is_string($request->input('hour_to')) ? $request->input('hour_to') : '',
            'venue' => ListTools::pick($request->input('venue'), ListTools::venueOptions(), ''),
            'facility' => ListTools::pick($request->input('facility'), ListTools::facilityOptions(), ''),
            'category' => ListTools::pick($request->input('category'), self::categoryOptions(), ''),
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
                $rows[] = [$row['name'], $this->money($row['paid']), $this->money($row['refunded']), $this->money($row['revenue']), $this->money($row['sst']), $this->money($row['fee']), $this->money($row['net'])];
            }

            $rows[] = [
                'Total',
                $this->money(array_sum(array_column($categories, 'paid'))),
                $this->money(array_sum(array_column($categories, 'refunded'))),
                $this->money(array_sum(array_column($categories, 'revenue'))),
                $this->money(array_sum(array_column($categories, 'sst'))),
                $this->money(array_sum(array_column($categories, 'fee'))),
                $this->money(array_sum(array_column($categories, 'net'))),
            ];

            $tables[] = ['title' => 'Revenue per category', 'headings' => ['Category', 'Paid (RM)', 'Refunded (RM)', 'Gross (RM)', 'SST (RM)', 'Fee (RM)', 'Net (RM)'], 'rows' => $rows];
        }

        $bookings = $this->bookings($from, $to, $filters);

        if ($type === 'usage' || $type === 'all') {
            $rows = [];

            foreach ($this->facilities($bookings, $filters) as $row) {
                $rows[] = [$row['name'], $row['bookings'], number_format($row['hours'], 1, '.', '')];
            }

            $tables[] = ['title' => 'Facility usage', 'headings' => ['Facility', 'Bookings', 'Booked hours'], 'rows' => $rows];
        }

        if ($type === 'peak' || $type === 'all') {
            $rows = [];

            foreach ($this->peak($bookings) as $hour => $count) {
                $rows[] = [sprintf('%02d:00', $hour), $count];
            }

            $tables[] = ['title' => 'Busiest hours', 'headings' => ['Start hour', 'Bookings'], 'rows' => $rows];
        }

        if ($type === 'noshow' || $type === 'all') {
            $facilities = $this->facilities($bookings, $filters);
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
            $rows[$category->id] = ['name' => $category->name, 'paid' => 0, 'refunded' => 0, 'revenue' => 0, 'sst' => 0, 'fee' => 0, 'net' => 0];
        }

        $payments = Payment::with('booking.unit.facility', 'refunds')
            ->whereIn('status', ['paid', 'refunded'])
            ->whereBetween('paid_at', [$from, $to])
            ->whereHas('booking.unit.facility', function ($facility) use ($filters) {
                $this->limitFacilities($facility, $filters);
            })
            ->get()
            ->filter(fn ($payment) => $this->inHours($payment->booking->starts_at, $filters));

        foreach ($payments as $payment) {
            $id = $payment->booking->unit->facility->category_id;
            $rows[$id]['paid'] += (float) $payment->amount;
            $refunded = (float) $payment->refunds->where('status', 'approved')->sum('amount');
            $rows[$id]['refunded'] += $refunded;

            if ($payment->amount > 0) {
                $kept = ((float) $payment->amount - $refunded) / (float) $payment->amount;
                $rows[$id]['sst'] += (float) $payment->sst * $kept;
                $rows[$id]['fee'] += (float) $payment->fee * $kept;
            }
        }

        foreach ($rows as $id => $row) {
            $rows[$id]['paid'] = round($row['paid'], 2);
            $rows[$id]['refunded'] = round($row['refunded'], 2);
            $rows[$id]['revenue'] = round($row['paid'] - $row['refunded'], 2);
            $rows[$id]['sst'] = round($row['sst'], 2);
            $rows[$id]['fee'] = round($row['fee'], 2);
            $rows[$id]['net'] = round($rows[$id]['revenue'] - $rows[$id]['sst'] - $rows[$id]['fee'], 2);
        }

        return $rows;
    }

    private function bookings($from, $to, array $filters)
    {
        return Booking::with('unit')
            ->where('status', '!=', 'cancelled')
            ->whereBetween('starts_at', [$from, $to])
            ->whereHas('unit.facility', function ($facility) use ($filters) {
                $this->limitFacilities($facility, $filters);
            })
            ->get()
            ->filter(fn ($booking) => $this->inHours($booking->starts_at, $filters))
            ->values();
    }

    private function facilities($bookings, array $filters)
    {
        $rows = [];

        $names = [];

        $facilities = Facility::orderBy('name');
        $this->limitFacilities($facilities, $filters);

        foreach ($facilities->get() as $facility) {
            $names[$facility->id] = $facility->name;
            $rows[$facility->name] = ['name' => $facility->name, 'bookings' => 0, 'hours' => 0, 'past' => 0, 'noShows' => 0, 'rate' => 0];
        }

        foreach ($bookings as $booking) {
            $id = $names[$booking->unit->facility_id];
            $rows[$id]['bookings']++;
            $rows[$id]['hours'] += $booking->starts_at->diffInMinutes($booking->ends_at) / 60;

            if ($booking->starts_at->isPast()) {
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

    private function peak($bookings)
    {
        $peak = [];
        $first = 8;
        $last = 21;

        if (Facility::exists()) {
            $first = (int) substr(Facility::min('opens_at'), 0, 2);
            $last = (int) substr(Facility::max('closes_at'), 0, 2) - 1;
        }

        for ($hour = $first; $hour <= $last; $hour++) {
            $peak[$hour] = 0;
        }

        foreach ($bookings as $booking) {
            $hour = $booking->starts_at->hour;

            if (isset($peak[$hour])) {
                $peak[$hour]++;
            }
        }

        return $peak;
    }

    private function week($bookings)
    {
        $week = [];

        foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day) {
            $week[$day] = $this->peak($bookings->filter(fn ($booking) => $booking->starts_at->format('D') === $day));
        }

        return $week;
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
