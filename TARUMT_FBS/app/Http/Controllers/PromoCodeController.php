<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\PromoCode;
use App\Support\ListTools;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class PromoCodeController extends Controller
{
    const STATUSES = ['' => 'All statuses', 'active' => 'Active', 'scheduled' => 'Scheduled', 'ended' => 'Ended', 'deactivated' => 'Deactivated'];

    const SORTS = ['newest' => 'Newest', 'oldest' => 'Oldest', 'code' => 'Code A to Z', 'ends-soon' => 'Ends soonest'];

    const FILTER_KEYS = ['q', 'status', 'sort'];

    public function index(Request $request)
    {
        abort_unless(Admin::current(), 403);

        $filters = $this->filters($request);

        $codes = $this->listQuery($filters)->paginate(10)->withQueryString();

        if ($codes->currentPage() > $codes->lastPage() && $codes->total() > 0) {
            return redirect()->route('payment.admin.promo-codes', array_merge($request->query(), ['page' => $codes->lastPage()]));
        }

        $activeCount = PromoCode::where('starts_at', '<=', now())->where('ends_at', '>', now())->count();
        $editing = PromoCode::find($request->integer('edit'));
        $hasFilters = $filters['q'] !== '' || $filters['status'] !== '';

        return ListTools::listView($request, 'payment.admin.promo-codes', 'payment.admin.partials.promo-list', compact('codes', 'activeCount', 'editing', 'filters', 'hasFilters'));
    }

    public function export(Request $request)
    {
        abort_unless(Admin::current(), 403);

        [$headings, $rows] = $this->listRows($this->filters($request));

        return ListTools::csv('promo-codes-' . today()->toDateString() . '.csv', array_merge([$headings], $rows));
    }

    public function printList(Request $request)
    {
        abort_unless(Admin::current(), 403);

        $filters = $this->filters($request);
        [$headings, $rows] = $this->listRows($filters);

        $lines = ListTools::filterLines([
            'Search' => $filters['q'],
            'Status' => $filters['status'] === '' ? '' : self::STATUSES[$filters['status']],
            'Sorted by' => self::SORTS[$filters['sort']],
        ]);

        return ListTools::printPage('Promo codes', $lines, $headings, $rows);
    }

    public function store(Request $request)
    {
        abort_unless(Admin::current(), 403);

        $data = $this->validated($request);

        PromoCode::create($data);

        return redirect()->route('payment.admin.promo-codes')->with('status', 'Promo code ' . $data['code'] . ' created.');
    }

    public function update(Request $request, PromoCode $promoCode)
    {
        abort_unless(Admin::current(), 403);

        $data = $this->validated($request, $promoCode->id);

        $promoCode->update($data);

        return redirect()->route('payment.admin.promo-codes', $this->back($request))->with('status', 'Promo code ' . $promoCode->code . ' updated.');
    }

    public function deactivate(Request $request, PromoCode $promoCode)
    {
        abort_unless(Admin::current(), 403);

        $promoCode->starts_at = $promoCode->ends_at;
        $promoCode->save();

        return redirect()->route('payment.admin.promo-codes', $this->back($request))->with('status', 'Promo code ' . $promoCode->code . ' deactivated.');
    }

    public function reactivate(Request $request, PromoCode $promoCode)
    {
        abort_unless(Admin::current(), 403);

        if ($promoCode->status() !== 'Deactivated' || $promoCode->ends_at->isPast()) {
            return redirect()->route('payment.admin.promo-codes', $this->back($request, ['edit' => $promoCode->id]))
                ->withErrors(['code' => 'Set a new start and end date, then save to bring this code back.']);
        }

        $promoCode->starts_at = now();
        $promoCode->save();

        return redirect()->route('payment.admin.promo-codes', $this->back($request))->with('status', 'Promo code ' . $promoCode->code . ' reactivated.');
    }

    private function back(Request $request, array $extra = [])
    {
        $filters = array_filter($request->only(self::FILTER_KEYS), fn ($value) => $value !== null && $value !== '');

        return ['page' => max(1, $request->integer('page'))] + $extra + $filters;
    }

    private function filters(Request $request)
    {
        return [
            'q' => ListTools::text($request->query('q')),
            'status' => ListTools::pick($request->query('status'), self::STATUSES, ''),
            'sort' => ListTools::pick($request->query('sort'), self::SORTS, 'newest'),
        ];
    }

    private function listQuery(array $filters)
    {
        $query = PromoCode::withUseCount();

        if ($filters['q'] !== '') {
            $query->where('code', 'like', '%' . $filters['q'] . '%');
        }

        if ($filters['status'] !== '') {
            $ids = PromoCode::withUseCount()->get()
                ->filter(function ($code) use ($filters) {
                    $status = $code->status();

                    if ($status === 'Expired' || $status === 'Used up') {
                        $status = 'Ended';
                    }

                    return strtolower($status) === $filters['status'];
                })
                ->pluck('id');

            $query->whereIn('id', $ids);
        }

        if ($filters['sort'] === 'oldest') {
            $query->orderBy('id');
        } elseif ($filters['sort'] === 'code') {
            $query->orderBy('code')->orderBy('id');
        } elseif ($filters['sort'] === 'ends-soon') {
            $query->orderBy('ends_at')->orderBy('id');
        } else {
            $query->orderByDesc('id');
        }

        return $query;
    }

    private function listRows(array $filters)
    {
        $headings = ['Code', 'Deal', 'Starts', 'Ends', 'Used', 'Max uses', 'Status'];
        $rows = [];

        foreach ($this->listQuery($filters)->get() as $code) {
            $deal = $code->discount_type === 'percent' ? (float) $code->discount_value . '% off court' : 'RM' . number_format($code->discount_value, 2) . ' off';

            $rows[] = [$code->code, $deal, $code->starts_at->format('Y-m-d H:i'), $code->ends_at->format('Y-m-d H:i'), $code->usesCount(), $code->max_uses ?? 'No limit', $code->status()];
        }

        return [$headings, $rows];
    }

    private function validated(Request $request, $id = null)
    {
        foreach (['starts', 'ends'] as $name) {
            $date = $request->input($name . '_date');
            $time = $request->input($name . '_time');

            if (is_string($date) && $date !== '' && is_string($time) && $time !== '') {
                $request->merge([$name . '_at' => $date . ' ' . $time]);
            }
        }

        $data = $request->validate($this->rules($request, $id), $this->messages($request), $this->attributes());

        return Arr::except($data, ['starts_date', 'starts_time', 'ends_date', 'ends_time']);
    }

    private function rules(Request $request, $id = null)
    {
        $maxValue = $request->input('discount_type') === 'percent' ? 100 : 99999999;

        return [
            'starts_date' => ['nullable', 'date_format:Y-m-d'],
            'starts_time' => ['nullable', 'required_with:starts_date', 'date_format:H:i'],
            'ends_date' => ['nullable', 'date_format:Y-m-d'],
            'ends_time' => ['nullable', 'required_with:ends_date', 'date_format:H:i'],
            'code' => ['required', 'regex:/^[A-Z0-9]+$/', 'max:32', Rule::unique('promo_codes', 'code')->ignore($id)],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => ['required', 'numeric', 'gt:0', 'max:' . $maxValue],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
        ];
    }

    private function messages(Request $request)
    {
        $tooBig = 'That amount is too large.';

        if ($request->input('discount_type') === 'percent') {
            $tooBig = "A percent discount can't be more than 100.";
        }

        return [
            'code.required' => 'Enter a code.',
            'code.regex' => 'Use capital letters and numbers only, like SPRING10.',
            'code.max' => 'Keep the code to 32 characters or fewer.',
            'code.unique' => 'That code already exists. Pick another one.',
            'discount_type.required' => 'Pick a type.',
            'discount_type.in' => 'Pick a type.',
            'discount_value.required' => 'Enter how much the code takes off.',
            'discount_value.numeric' => 'Enter a number, like 10 or 5.50.',
            'discount_value.gt' => 'The value must be more than 0.',
            'discount_value.max' => $tooBig,
            'starts_date.date_format' => 'Pick a real start date.',
            'starts_time.required_with' => 'Pick a start time.',
            'starts_time.date_format' => 'Pick a real start time.',
            'ends_date.date_format' => 'Pick a real end date.',
            'ends_time.required_with' => 'Pick an end time.',
            'ends_time.date_format' => 'Pick a real end time.',
            'starts_at.required' => 'Pick when the code starts.',
            'starts_at.date' => 'Pick a real start date and time.',
            'ends_at.required' => 'Pick when the code ends.',
            'ends_at.date' => 'Pick a real end date and time.',
            'ends_at.after' => 'The end must be after the start.',
            'max_uses.integer' => 'Enter a whole number, like 50.',
            'max_uses.min' => 'Max uses must be at least 1.',
        ];
    }

    private function attributes()
    {
        return [
            'code' => 'code',
            'discount_type' => 'type',
            'discount_value' => 'value',
            'starts_at' => 'start',
            'ends_at' => 'end',
            'max_uses' => 'max uses',
        ];
    }
}
