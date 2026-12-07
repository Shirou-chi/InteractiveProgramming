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

        $codes = PromoCode::withCount('payments')->orderByDesc('id')->get();
        $activeCount = PromoCode::where('starts_at', '<=', now())->where('ends_at', '>', now())->count();
        $editing = PromoCode::find($request->integer('edit'));

        return view('payment.admin.promo-codes', compact('codes', 'activeCount', 'editing'));
    }

    public function store(Request $request)
    {
        abort_unless(Admin::current(), 403);

        $data = $request->validate($this->rules($request));

        PromoCode::create($data);

        return redirect()->route('payment.admin.promo-codes')->with('status', 'Promo code ' . $data['code'] . ' created.');
    }

    public function update(Request $request, PromoCode $promoCode)
    {
        abort_unless(Admin::current(), 403);

        $data = $request->validate($this->rules($request, $promoCode->id));

        $promoCode->update($data);

        return redirect()->route('payment.admin.promo-codes')->with('status', 'Promo code ' . $promoCode->code . ' updated.');
    }

    public function deactivate(PromoCode $promoCode)
    {
        abort_unless(Admin::current(), 403);

        if ($promoCode->starts_at > now()) {
            $promoCode->starts_at = now();
        }

        $promoCode->ends_at = now();
        $promoCode->save();

        return redirect()->route('payment.admin.promo-codes')->with('status', 'Promo code ' . $promoCode->code . ' deactivated.');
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
}
