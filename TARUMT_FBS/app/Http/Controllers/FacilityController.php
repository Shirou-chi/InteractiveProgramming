<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Facility;
use App\Models\Member;
use App\Models\Unit;
use App\Patterns\Facility\FacilityTypeService;
use App\Services\AvailabilityService;
use App\Services\EligibilityClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class FacilityController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'q' => 'nullable|string|max:100',
            'category' => 'nullable|integer',
            'mine' => 'nullable|boolean',
        ]);

        $q = $data['q'] ?? null;
        $category = $data['category'] ?? null;
        $mine = (bool) ($data['mine'] ?? false);

        $query = Facility::with(['units', 'prices'])
            ->when($q, function ($query) use ($q) {
                $query->where('name', 'like', '%' . $q . '%');
            })
            ->when($category, function ($query) use ($category) {
                $query->where('category_id', $category);
            });

        $member = $request->user() ? Member::current() : null;

        if ($mine) {
            $eligibility = $member ? EligibilityClient::check($member->user_id, 'M2') : null;
            $role = $eligibility['role'] ?? ($member ? $member->accountType() : 'public');
            $blocked = ! empty($eligibility['banned']) || ($eligibility['accountStatus'] ?? 'active') !== 'active';

            if ($blocked) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas('prices', function ($query) use ($role) {
                    $query->where('role', $role);
                });

                if (in_array($role, ['alumni', 'public'])) {
                    $query->where('allow_' . $role, true);
                }
            }
        }

        $venueCount = (clone $query)->distinct()->count('building');
        $facilities = $query->orderBy('id')->paginate(12)->withQueryString();

        $venues = $facilities->getCollection()->groupBy('building')->map(function ($items) {
            return $items->groupBy(fn ($facility) => $facility->floorName());
        });

        return view('facility.browse', [
            'venues' => $venues,
            'facilityPages' => $facilities,
            'total' => $facilities->total(),
            'venueCount' => $venueCount,
            'categories' => Category::orderBy('name')->get(),
            'q' => $q,
            'category' => $category,
            'mine' => $mine,
            'viewerRole' => $member ? $member->accountType() : 'public',
        ]);
    }

    public function search(Request $request)
    {
        $q = trim($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '');

        if ($q === '') {
            return response()->json(['results' => []]);
        }

        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
        $results = [];

        $facilities = Facility::active()
            ->where(fn ($query) => $query->whereRaw("name like ? escape '!'", [$like])->orWhereRaw("building like ? escape '!'", [$like]))
            ->orderBy('name')
            ->limit(8)
            ->get();

        foreach ($facilities as $facility) {
            $results[] = ['name' => $facility->name . ', ' . $facility->building, 'type' => 'Facility', 'url' => route('facility.detail', $facility)];
        }

        $units = Unit::with('facility')
            ->where('is_active', true)
            ->whereRaw("name like ? escape '!'", [$like])
            ->whereHas('facility', fn ($query) => $query->where('is_active', true))
            ->orderBy('facility_id')
            ->orderBy('id')
            ->limit(8)
            ->get();

        foreach ($units as $unit) {
            $results[] = ['name' => $unit->facility->name . ' ' . $unit->name, 'type' => 'Court', 'url' => route('facility.detail', $unit->facility)];
        }

        return response()->json(['results' => array_slice($results, 0, 8)]);
    }

    public function show(Request $request, Facility $facility)
    {
        abort_unless($facility->is_active, 404);
        $validator = Validator::make($request->query(), ['date' => $this->dateRule()]);

        $date = $validator->fails() ? today()->toDateString() : $request->query('date');

        $facility->load(['units', 'prices', 'equipment']);

        $bookingLabel = FacilityTypeService::creatorFor($facility)->bookingLabel();

        $member = $request->user() ? Member::current() : null;
        $eligibility = $member ? EligibilityClient::check($member->user_id, 'M2') : null;
        $yourPrice = null;

        if ($eligibility) {
            $yourPrice = AvailabilityService::priceFor($facility, $eligibility['role'] ?? '', AvailabilityService::dayType($date));
        }

        return view('facility.detail', [
            'facility' => $facility,
            'bookingLabel' => $bookingLabel,
            'date' => $date,
            'grid' => AvailabilityService::scheduleGrid($facility, $date),
            'eligibility' => $eligibility,
            'yourPrice' => $yourPrice,
            'prices' => $this->priceRows($facility),
            'rules' => $this->rules($facility, $bookingLabel),
        ]);
    }

    public function schedule(Request $request, Facility $facility)
    {
        abort_unless($facility->is_active, 404);
        $validator = Validator::make($request->query(), ['date' => $this->dateRule()]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Pick a date from today to ' . today()->addDays(7)->toDateString() . '.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $facility->load('units');

        return response()->json([
            'facilityID' => $facility->id,
            'facility' => $facility->name,
        ] + AvailabilityService::scheduleGrid($facility, $request->query('date')));
    }

    public function photo(Request $request, Facility $facility)
    {
        $path = $request->query->has('photoIndex')
            ? ($facility->gallery_photos[$request->integer('photoIndex')] ?? null)
            : $facility->photo;

        if ($path === null || ! str_starts_with($path, 'facility-photos/') || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    private function dateRule(): string
    {
        return 'required|date_format:Y-m-d|after_or_equal:today|before_or_equal:' . today()->addDays(7)->toDateString();
    }

    private function priceRows(Facility $facility): array
    {
        $rows = [];

        foreach ($facility->bookableRoles() as $role) {
            $rows[] = [
                'role' => $role,
                'weekday' => $facility->priceLabel($role, 'weekday'),
                'weekend' => $facility->priceLabel($role, 'weekend'),
            ];
        }

        return $rows;
    }

    private function rules(Facility $facility, string $bookingLabel): array
    {
        return [
            ['icon' => 'bi-clock', 'text' => 'Open ' . substr($facility->opens_at, 0, 5) . '-' . substr($facility->closes_at, 0, 5) . '.'],
            ['icon' => 'bi-activity', 'text' => 'Bookings are ' . $bookingLabel . '.'],
            ['icon' => 'bi-people', 'text' => $this->whoCanBook($facility)],
            ['icon' => 'bi-grid', 'text' => $this->modeRule($facility)],
            ['icon' => 'bi-qr-code-scan', 'text' => 'Check in at the ' . $facility->building . ' counter. After 15 minutes the booking is released.'],
            ['icon' => 'bi-arrow-counterclockwise', 'text' => 'Cancel before 17:00 on the day for a full refund.'],
        ];
    }

    private function whoCanBook(Facility $facility): string
    {
        $roles = $facility->bookableRoles();

        if (empty($roles)) {
            return 'Events only: request an event to book.';
        }

        return 'Who can book: ' . implode(', ', array_map('ucfirst', $roles)) . '.';
    }

    private function modeRule(Facility $facility): string
    {
        if ($facility->booking_mode === 'shared') {
            return 'Shared session: you book one spot and share the space with others.';
        }

        return 'You book a whole unit for your group.';
    }
}
