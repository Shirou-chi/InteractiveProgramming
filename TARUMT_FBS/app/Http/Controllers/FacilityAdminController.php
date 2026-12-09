<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Facility;
use App\Models\Unit;
use App\Services\BookingRules;
use App\Services\PhotoUpload;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class FacilityAdminController extends Controller
{
    public const UNITS_PER_PAGE = 10;

    public function index(Request $request)
    {
        $facilities = Facility::withCount('units')
            ->orderBy('building')->orderBy('id')->get();
        $floors = Unit::query()->select('facility_id', 'floor')->distinct()->orderBy('floor')->get()
            ->groupBy('facility_id')->map(fn ($units) => $units->pluck('floor')->implode(' / '));
        $selected = $facilities->firstWhere('id', $request->integer('facility')) ?? $facilities->first();

        $tree = $facilities->groupBy('building')->map(function ($items) use ($floors) {
            return $items->groupBy(fn ($facility) => $floors->get($facility->id) ?: 'No units yet');
        });

        $editingUnit = $selected?->units()->find($request->integer('unit'));
        $sortByName = $request->query('sort', 'name') !== 'id';
        $namedUnits = $sortByName ? $selected?->unitsInNameOrder() : null;
        $page = $request->integer('page', 1);
        if ($editingUnit && ! $request->filled('page')) {
            $before = $namedUnits !== null
                ? (int) $namedUnits->search(fn ($unit) => $unit->is($editingUnit))
                : $selected->units()->where('id', '<', $editingUnit->id)->count();
            $page = intdiv($before, self::UNITS_PER_PAGE) + 1;
        }

        $total = $namedUnits?->count() ?? $selected?->units_count ?? 0;
        $lastPage = max(1, (int) ceil($total / self::UNITS_PER_PAGE));
        $page = max(1, min($page, $lastPage));
        $units = $namedUnits !== null
            ? new LengthAwarePaginator($namedUnits->forPage($page, self::UNITS_PER_PAGE), $total, self::UNITS_PER_PAGE, $page, ['path' => $request->url()])
            : $selected?->units()->orderBy('id')->paginate(self::UNITS_PER_PAGE, page: $page);
        $units?->appends(['facility' => $selected->id] + ($sortByName ? ['sort' => 'name'] : []))->fragment('facility-units');
        $unitDefaults = $editingUnit ?? $selected?->units()->latest('id')->first();

        return view('facility.admin.facilities', [
            'tree' => $tree,
            'selected' => $selected,
            'floors' => $floors,
            'units' => $units,
            'sortByName' => $sortByName,
            'editingUnit' => $editingUnit,
            'unitDefaults' => $unitDefaults,
            'categories' => Category::withCount('facilities')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $rules = $this->rules() + [
            'opens_at' => ['required', 'date_format:H:i'],
            'closes_at' => ['required', 'date_format:H:i', 'after:opens_at'],
        ];

        $data = $request->validateWithBag('newFacility', $rules, $this->messages(), $this->attributes());
        $files = $data['photos'] ?? (isset($data['photo']) ? [$data['photo']] : []);
        $paths = [];

        try {
            foreach ($files as $file) {
                $paths[] = PhotoUpload::store($file, 'facility-photos');
            }
            $facility = Facility::create($this->facilityData($request, $data) + [
                'photo' => $paths[0] ?? null,
                'gallery_photos' => array_slice($paths, 1),
            ]);
        } catch (Throwable $error) {
            foreach ($paths as $path) {
                PhotoUpload::delete($path, 'facility-photos');
            }
            throw $error;
        }

        return redirect()->route('facility.admin.facilities', ['facility' => $facility->id])
            ->with('status', 'Facility ' . $facility->name . ' added. Add its units below.');
    }

    public function update(Request $request, Facility $facility)
    {
        $data = $request->validate($this->rules(), $this->messages(), $this->attributes());
        $facilityData = $this->facilityData($request, $data);
        $newCover = null;
        $gallery = [];

        try {
            if (isset($data['photo'])) {
                $newCover = PhotoUpload::store($data['photo'], 'facility-photos');
            }
            foreach ($data['photos'] ?? [] as $file) {
                $gallery[] = PhotoUpload::store($file, 'facility-photos');
            }

            $replacedCover = DB::transaction(function () use ($facility, $facilityData, $newCover, $gallery) {
                $current = Facility::lockForUpdate()->findOrFail($facility->id);
                $oldCover = $current->photo;
                if ($newCover !== null || ($oldCover === null && $gallery !== [])) {
                    $facilityData['photo'] = $newCover ?? array_shift($gallery);
                }
                if ($gallery !== []) {
                    $facilityData['gallery_photos'] = array_merge($current->gallery_photos ?? [], $gallery);
                }

                $current->update($facilityData);

                return $newCover !== null ? $oldCover : null;
            });
        } catch (Throwable $error) {
            PhotoUpload::delete($newCover, 'facility-photos');
            foreach ($gallery as $path) {
                PhotoUpload::delete($path, 'facility-photos');
            }
            throw $error;
        }

        PhotoUpload::delete($replacedCover, 'facility-photos');

        return redirect()->route('facility.admin.facilities', ['facility' => $facility->id])
            ->with('status', 'Facility ' . $facility->name . ' saved.');
    }

    public function updateStatus(Request $request, Facility $facility)
    {
        $request->validate(['is_active' => ['required', 'boolean']]);
        $active = $request->boolean('is_active');

        $saved = DB::transaction(function () use ($facility, $active) {
            $current = Facility::lockForUpdate()->findOrFail($facility->id);
            if ($current->is_active && ! $active && BookingRules::bookingsBlockingDeactivation()
                ->whereHas('unit', fn ($query) => $query->where('facility_id', $current->id))->exists()) {
                return false;
            }

            $current->update(['is_active' => $active]);

            return true;
        });

        $redirect = redirect()->route('facility.admin.facilities', ['facility' => $facility->id]);
        if (! $saved) {
            return $redirect->with('error', 'Resolve current or upcoming bookings before deactivating ' . $facility->name . '.');
        }

        return $redirect->with('status', $facility->name . ($active ? ' is now active.' : ' is now inactive.'));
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
            'photos' => ['nullable', 'array', 'list', 'max:' . Facility::MAX_PHOTOS],
            'photos.*' => ['required', ...PhotoUpload::rules()],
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
            'photos.*' => 'photo',
        ];
    }

    private function facilityData(Request $request, array $data): array
    {
        $data['allow_alumni'] = $request->boolean('allow_alumni');
        $data['allow_public'] = $request->boolean('allow_public');
        return Arr::except($data, ['photo', 'photos']);
    }
}
