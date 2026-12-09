<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Facility;
use App\Models\Payment;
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

        if ($validator->fails()) {
            return view('payment.admin.reports', ['range' => $range, 'from' => null])->withErrors($validator);
        }

        $from = Carbon::parse($request->input('from'))->startOfDay();
        $to = Carbon::parse($request->input('to'))->endOfDay();

        $categories = $this->revenue($from, $to);
        $bookings = $this->bookings($from, $to);
        $facilities = $this->facilities($bookings);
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
            'range', 'from', 'to', 'categories', 'bookings', 'facilities', 'peak', 'week',
            'total', 'sstTotal', 'feeTotal', 'refundedTotal', 'hoursTotal', 'noShowCount', 'noShowRate', 'busiestHour', 'empty'
        ));
    }

    public function export(Request $request)
    {
        abort_unless(Admin::current(), 403);

        $validator = $this->checkDates($request, ['type' => ['required', 'in:revenue,usage,peak,noshow']]);

        if ($validator->fails()) {
            return redirect()->route('payment.admin.reports', $request->only('from', 'to'))->withErrors($validator);
        }

        $from = Carbon::parse($request->input('from'))->startOfDay();
        $to = Carbon::parse($request->input('to'))->endOfDay();
        $type = $request->input('type');
        $rows = [];

        if ($type === 'revenue') {
            $categories = $this->revenue($from, $to);
            $rows[] = ['Category', 'Paid (RM)', 'Refunded (RM)', 'Gross (RM)', 'SST (RM)', 'Fee (RM)', 'Net (RM)'];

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
        } elseif ($type === 'usage') {
            $rows[] = ['Facility', 'Bookings', 'Booked hours'];

            foreach ($this->facilities($this->bookings($from, $to)) as $row) {
                $rows[] = [$row['name'], $row['bookings'], number_format($row['hours'], 1, '.', '')];
            }
        } elseif ($type === 'peak') {
            $rows[] = ['Start hour', 'Bookings'];

            foreach ($this->peak($this->bookings($from, $to)) as $hour => $count) {
                $rows[] = [sprintf('%02d:00', $hour), $count];
            }
        } else {
            $facilities = $this->facilities($this->bookings($from, $to));
            $rows[] = ['Facility', 'Past bookings', 'No-shows', 'No-show rate (%)'];

            foreach ($facilities as $row) {
                $rows[] = [$row['name'], $row['past'], $row['noShows'], number_format($row['rate'], 1, '.', '')];
            }

            $past = array_sum(array_column($facilities, 'past'));
            $noShows = array_sum(array_column($facilities, 'noShows'));
            $rows[] = ['All facilities', $past, $noShows, number_format($this->rate($noShows, $past), 1, '.', '')];
        }

        $filename = 'm4-' . $type . '-' . $from->toDateString() . '-to-' . $to->toDateString() . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $file = fopen('php://output', 'w');

            foreach ($rows as $row) {
                fputcsv($file, array_map(fn ($cell) => $this->safeCell($cell), $row));
            }

            fclose($file);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function checkDates(Request $request, array $rules)
    {
        $request->mergeIfMissing([
            'from' => today()->subDays(29)->toDateString(),
            'to' => today()->toDateString(),
        ]);

        return Validator::make($request->all(), array_merge([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ], $rules), [
            'from.required' => 'Pick a from date.',
            'from.date_format' => 'Pick a real from date.',
            'to.required' => 'Pick a to date.',
            'to.date_format' => 'Pick a real to date.',
            'to.after_or_equal' => 'The end date must be on or after the start date.',
            'type.required' => 'Pick a report to download.',
            'type.in' => 'Pick a report to download.',
        ], [
            'from' => 'from date',
            'to' => 'to date',
            'type' => 'report',
        ]);
    }

    private function revenue($from, $to)
    {
        $rows = [];

        foreach (Category::orderBy('name')->get() as $category) {
            $rows[$category->id] = ['name' => $category->name, 'paid' => 0, 'refunded' => 0, 'revenue' => 0, 'sst' => 0, 'fee' => 0, 'net' => 0];
        }

        $payments = Payment::with('booking.unit.facility', 'refunds')
            ->whereIn('status', ['paid', 'refunded'])
            ->whereBetween('paid_at', [$from, $to])
            ->get();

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

    private function bookings($from, $to)
    {
        return Booking::with('unit')
            ->where('status', '!=', 'cancelled')
            ->whereBetween('starts_at', [$from, $to])
            ->get();
    }

    private function facilities($bookings)
    {
        $rows = [];

        $names = [];

        foreach (Facility::orderBy('name')->get() as $facility) {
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

    private function safeCell($cell)
    {
        $cell = (string) $cell;

        if ($cell !== '' && ! is_numeric($cell) && in_array($cell[0], ['=', '+', '-', '@', "\t", "\r"])) {
            return "'" . $cell;
        }

        return $cell;
    }
}
