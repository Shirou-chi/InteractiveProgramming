<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Price;
use App\Support\AdminFacilityAccess;
use Illuminate\Http\Request;

class PricingController extends Controller
{
    private const FREE_ROLES = ['student', 'staff'];

    private const PAID_ROLES = ['alumni', 'public'];

    private const DAY_TYPES = ['weekday', 'weekend'];

    public function index(Request $request)
    {
        $facilities = AdminFacilityAccess::scope(Facility::with('prices'), 'id')->orderBy('building')->orderBy('id')->get();
        $facility = $facilities->firstWhere('id', $request->integer('facility')) ?? $facilities->first();

        if (! $facility) {
            abort(404);
        }

        return view('facility.admin.pricing', [
            'facilities' => $facilities,
            'facility' => $facility,
            'paidRoles' => self::PAID_ROLES,
            'dayTypes' => self::DAY_TYPES,
        ]);
    }

    public function update(Request $request, Facility $facility)
    {
        AdminFacilityAccess::authorize($facility->id);
        $rules = ['members_can_book' => ['nullable', 'boolean']];
        $names = [];

        foreach (self::PAID_ROLES as $role) {
            foreach (self::DAY_TYPES as $dayType) {
                $rules['prices.' . $role . '.' . $dayType] = ['nullable', 'numeric', 'min:0', 'max:9999.99'];
                $names['prices.' . $role . '.' . $dayType] = ucfirst($role) . ' ' . $dayType . ' price';
            }
        }

        $data = $request->validate($rules, [], $names);

        $freeAmount = $request->boolean('members_can_book') ? 0 : null;

        foreach (self::FREE_ROLES as $role) {
            foreach (self::DAY_TYPES as $dayType) {
                $this->savePrice($facility, $role, $dayType, $freeAmount);
            }
        }

        foreach (self::PAID_ROLES as $role) {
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
