<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Price;
use Illuminate\Http\Request;

class PricingController extends Controller
{
    private const FREE_ROLES = ['student', 'staff'];

    private const PAID_ROLES = ['alumni', 'public'];

    private const DAY_TYPES = ['weekday', 'weekend'];

    public function index(Request $request)
    {
        $facilities = Facility::with('prices')
            ->where(fn ($query) => $query->where('allow_alumni', true)->orWhere('allow_public', true))
            ->orderBy('building')->orderBy('id')->get();
        $facility = $facilities->firstWhere('id', $request->integer('facility'));
        if (! $facility && $request->filled('facility')) {
            $facility = Facility::with('prices')->find($request->integer('facility'));
        }
        $facility ??= $facilities->first();

        $data = [
            'facilities' => $facilities,
            'facility' => $facility,
            'paidRoles' => self::PAID_ROLES,
            'dayTypes' => self::DAY_TYPES,
        ];

        if ($request->ajax()) {
            return view('facility.admin.partials.pricing-content', $data);
        }

        return view('facility.admin.pricing', $data);
    }

    public function update(Request $request, Facility $facility)
    {
        $rules = ['members_can_book' => ['nullable', 'boolean']];
        $names = [];

        foreach (self::PAID_ROLES as $role) {
            if (! $facility->{'allow_' . $role}) {
                continue;
            }

            foreach (self::DAY_TYPES as $dayType) {
                $rules['prices.' . $role . '.' . $dayType] = ['nullable', 'numeric', 'min:0', 'max:9999.99'];
                $names['prices.' . $role . '.' . $dayType] = ucfirst($role) . ' ' . $dayType . ' price';
            }
        }

        $data = $request->validate($rules, [], $names);

        $freeAmount = 0;

        foreach (self::FREE_ROLES as $role) {
            foreach (self::DAY_TYPES as $dayType) {
                $this->savePrice($facility, $role, $dayType, $freeAmount);
            }
        }

        foreach (self::PAID_ROLES as $role) {
            if (! $facility->{'allow_' . $role}) {
                continue;
            }

            foreach (self::DAY_TYPES as $dayType) {
                $this->savePrice($facility, $role, $dayType, $data['prices'][$role][$dayType] ?? null);
            }
        }

        return redirect()->route('facility.admin.pricing', ['facility' => $facility->id])
            ->with('status', 'Prices for ' . $facility->name . ' saved.');
    }

    private function savePrice(Facility $facility, string $role, string $dayType, $amount): void
    {
        $match = ['facility_id' => $facility->id, 'role' => $role, 'day_type' => $dayType];

        if ($amount === null) {
            Price::where($match)->delete();

            return;
        }

        Price::updateOrCreate($match, ['amount' => $amount]);
    }
}
