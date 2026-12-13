<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DamageReport;
use App\Models\Facility;
use App\Services\PhotoUpload;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FacilityAdminController extends Controller
{
    public function index(Request $request)
    {
        $facilities = Facility::with([
            'units' => fn ($query) => $query->orderBy('id'),
            'units.damageReports' => fn ($query) => $query->where('status', DamageReport::ASSIGNED),
            'units.closures' => fn ($query) => $query->whereNotNull('damage_report_id')->where('ends_at', '>', now())->orderBy('starts_at'),
        ])
            ->withCount('units')->orderBy('building')->orderBy('id')->get();
        $facilitiesPerPage = 50;
        $facilityPage = max(1, $request->integer('page', 1));
        if ($request->filled('facility') && ! $request->filled('page')) {
            $index = $facilities->search(fn ($facility) => $facility->id === $request->integer('facility'));
            if ($index !== false) {
                $facilityPage = intdiv($index, $facilitiesPerPage) + 1;
            }
        }
        $facilityPages = new LengthAwarePaginator(
            $facilities->forPage($facilityPage, $facilitiesPerPage)->values(),
            $facilities->count(),
            $facilitiesPerPage,
            $facilityPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );
        $selected = $facilities->firstWhere('id', $request->integer('facility')) ?? $facilityPages->getCollection()->first() ?? $facilities->first();

        $tree = $facilityPages->getCollection()->groupBy('building')->map(function ($items) {
            return $items->groupBy(fn ($facility) => $facility->floorName() ?: 'No units yet');
        });
        $floors = $facilities->mapWithKeys(fn ($facility) => [
            $facility->id => $facility->units->pluck('floor')->filter()->unique()->implode(' / '),
        ]);

        $sortByName = $request->query('sort', 'name') !== 'id';
        $page = max(1, $request->integer('page', 1));
        $allUnits = $selected?->units ?? collect();
        $allUnits = $sortByName
            ? $allUnits->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values()
            : $allUnits->sortBy('id')->values();
        $perPage = 10;
        $units = new LengthAwarePaginator(
            $allUnits->forPage($page, $perPage)->values(),
            $allUnits->count(),
            $perPage,
            min($page, max(1, (int) ceil($allUnits->count() / $perPage))),
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('facility.admin.facilities', [
            'tree' => $tree,
            'floors' => $floors,
            'facilities' => $facilities,
            'facilityPages' => $facilityPages,
            'pickerOptions' => $facilities
                ->mapWithKeys(fn ($facility) => [$facility->id => $facility->name . ' · ' . $facility->building])
                ->all(),
            'selected' => $selected,
            'editingUnit' => $selected?->units->firstWhere('id', $request->integer('unit')),
            'units' => $units,
            'unitDefaults' => $selected?->units->first(),
            'sortByName' => $sortByName,
            'categories' => Category::withCount('facilities')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $rules = $this->rules() + [
            'opens_at' => ['required', 'date_format:H:i'],
            'closes_at' => ['required', 'date_format:H:i', 'after:opens_at'],
            'photos' => ['nullable', 'array', 'max:' . Facility::MAX_PHOTOS],
            'photos.*' => PhotoUpload::rules(),
        ];

        $data = $request->validateWithBag('newFacility', $rules, $this->messages(), $this->attributes());
        // Student and staff book for free, so seed their prices with the facility.
        // Without price rows the member view has no bookable slots, only events.
        $facility = DB::transaction(function () use ($request, $data) {
            $facility = Facility::create($this->facilityData($request, $data));
            foreach (['student', 'staff'] as $role) {
                foreach (['weekday', 'weekend'] as $dayType) {
                    $facility->prices()->firstOrCreate(['role' => $role, 'day_type' => $dayType], ['amount' => 0]);
                }
            }

            return $facility;
        });
        $this->appendPhotos($facility, $request->file('photos', []));

        return redirect()->route('facility.admin.facilities', ['facility' => $facility->id])
            ->with('status', 'Facility ' . $facility->name . ' added. Add its units below.');
    }

    public function update(Request $request, Facility $facility)
    {
        $gallery = $facility->gallery_photos ?? [];
        $rules = $this->rules() + [
            'photos' => ['nullable', 'array', 'max:' . max(0, Facility::MAX_PHOTOS - count($facility->gallery_photos ?? []))],
            'photos.*' => PhotoUpload::rules(),
            'remove_gallery_photos' => ['nullable', 'array'],
            'remove_gallery_photos.*' => ['required', 'integer', Rule::in(array_keys($gallery))],
        ];
        $data = $request->validate($rules, $this->messages(), $this->attributes());
        $removeIndices = array_unique(array_map('intval', $data['remove_gallery_photos'] ?? []));
        unset($data['remove_gallery_photos']);

        $removedPaths = [];
        foreach ($removeIndices as $index) {
            if (array_key_exists($index, $gallery)) {
                $removedPaths[] = $gallery[$index];
                unset($gallery[$index]);
            }
        }

        $facility->update($this->facilityData($request, $data, $facility->photo));
        if ($removeIndices !== []) {
            $facility->update(['gallery_photos' => array_values($gallery)]);
            foreach ($removedPaths as $path) {
                PhotoUpload::delete($path, 'facility-photos');
            }
        }
        $this->appendPhotos($facility, $request->file('photos', []));

        return redirect()->route('facility.admin.facilities', ['facility' => $facility->id])
            ->with('status', 'Facility ' . $facility->name . ' saved.');
    }

    public function destroy(Facility $facility)
    {
        if ($this->isInUse($facility)) {
            return redirect()->route('facility.admin.facilities', ['facility' => $facility->id])
                ->with('error', $facility->name . ' has bookings or damage reports, so it cannot be deleted.');
        }

        DB::transaction(function () use ($facility) {
            $facility->closures()->delete();
            $facility->prices()->delete();
            $facility->equipment()->delete();
            $facility->units()->delete();
            $facility->delete();
        });

        PhotoUpload::delete($facility->photo, 'facility-photos');

        return redirect()->route('facility.admin.facilities')->with('status', 'Facility ' . $facility->name . ' deleted.');
    }

    public function status(Request $request, Facility $facility)
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $active = (bool) $data['is_active'];

        if (! $active && $facility->units()->whereHas('bookings', function ($query) {
            \App\Services\AvailabilityService::onlyTaken($query);
            $query->where('starts_at', '>', now());
        })->exists()) {
            return redirect()->route('facility.admin.facilities', ['facility' => $facility->id])
                ->with('error', $facility->name . ' has upcoming bookings and cannot be deactivated.');
        }

        $facility->update(['is_active' => $active]);

        return redirect()->route('facility.admin.facilities', ['facility' => $facility->id])
            ->with('status', $facility->name . ($active ? ' reactivated.' : ' deactivated.'));
    }

    private function appendPhotos(Facility $facility, array $photos): void
    {
        if ($photos === []) {
            return;
        }

        $gallery = $facility->gallery_photos ?? [];
        $cover = $facility->photo;

        foreach ($photos as $photo) {
            $path = PhotoUpload::store($photo, 'facility-photos');

            if ($cover === null) {
                $cover = $path;
            } else {
                $gallery[] = $path;
            }
        }

        $facility->update(['photo' => $cover, 'gallery_photos' => $gallery]);
    }

    private function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'building' => ['required', Rule::in(Facility::VENUES)],
            'booking_mode' => ['required', 'in:unit,shared'],
            'allow_alumni' => ['nullable', 'boolean'],
            'allow_public' => ['nullable', 'boolean'],
            'photo' => PhotoUpload::rules(),
        ];
    }

    private function messages(): array
    {
        return [
            'category_id.required' => 'Pick a category.',
            'building.required' => 'Pick a venue.',
            'booking_mode.required' => 'Pick a booking mode.',
            'closes_at.after' => 'Pick a closing time after the opening time.',
        ];
    }

    private function attributes(): array
    {
        return [
            'category_id' => 'category',
            'building' => 'venue',
            'booking_mode' => 'booking mode',
            'opens_at' => 'opening time',
            'closes_at' => 'closing time',
        ];
    }

    private function facilityData(Request $request, array $data, ?string $oldPhoto = null): array
    {
        $data['allow_alumni'] = $request->boolean('allow_alumni');
        $data['allow_public'] = $request->boolean('allow_public');
        unset($data['photo'], $data['photos']);

        if ($request->hasFile('photo')) {
            $data['photo'] = PhotoUpload::store($request->file('photo'), 'facility-photos', $oldPhoto);
        }

        return $data;
    }

    private function isInUse(Facility $facility): bool
    {
        $unitIds = $facility->units()->pluck('id');

        return $facility->bookings()->exists() || DamageReport::whereIn('unit_id', $unitIds)->exists();
    }
}
