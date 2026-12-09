<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\PromoCode;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PromoCodeController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Admin::current(), 403);

        $codes = PromoCode::orderByDesc('id')->paginate(10)->withQueryString();
        $activeCount = PromoCode::where('starts_at', '<=', now())->where('ends_at', '>', now())->count();
        $editing = PromoCode::find($request->integer('edit'));

        return view('payment.admin.promo-codes', compact('codes', 'activeCount', 'editing'));
    }

    public function store(Request $request)
    {
        abort_unless(Admin::current(), 403);

        $data = $request->validate($this->rules($request), $this->messages($request), $this->attributes());

        PromoCode::create($data);

        return redirect()->route('payment.admin.promo-codes')->with('status', 'Promo code ' . $data['code'] . ' created.');
    }

    public function update(Request $request, PromoCode $promoCode)
    {
        abort_unless(Admin::current(), 403);

        $data = $request->validate($this->rules($request, $promoCode->id), $this->messages($request), $this->attributes());

        $promoCode->update($data);

        return redirect()->route('payment.admin.promo-codes', ['page' => max(1, $request->integer('page'))])->with('status', 'Promo code ' . $promoCode->code . ' updated.');
    }

    public function deactivate(Request $request, PromoCode $promoCode)
    {
        abort_unless(Admin::current(), 403);

        $promoCode->starts_at = $promoCode->ends_at;
        $promoCode->save();

        return redirect()->route('payment.admin.promo-codes', ['page' => max(1, $request->integer('page'))])->with('status', 'Promo code ' . $promoCode->code . ' deactivated.');
    }

    public function reactivate(Request $request, PromoCode $promoCode)
    {
        abort_unless(Admin::current(), 403);

        $page = max(1, $request->integer('page'));

        if ($promoCode->status() !== 'Deactivated' || $promoCode->ends_at->isPast()) {
            return redirect()->route('payment.admin.promo-codes', ['page' => $page, 'edit' => $promoCode->id])
                ->withErrors(['code' => 'Set a new start and end date, then save to bring this code back.']);
        }

        $promoCode->starts_at = now();
        $promoCode->save();

        return redirect()->route('payment.admin.promo-codes', ['page' => $page])->with('status', 'Promo code ' . $promoCode->code . ' reactivated.');
    }

    private function rules(Request $request, $id = null)
    {
        $maxValue = $request->input('discount_type') === 'percent' ? 100 : 99999999;

        return [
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
