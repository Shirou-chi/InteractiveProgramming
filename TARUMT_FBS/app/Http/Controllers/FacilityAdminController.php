<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DamageReport;
use App\Models\Facility;
use App\Services\PhotoUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FacilityAdminController extends Controller
{
    public function index(Request $request)
    {
        $facilities = Facility::with('units')->orderBy('building')->orderBy('id')->paginate(12)->withQueryString();
        $selected = Facility::with('units')->find($request->integer('facility')) ?? $facilities->first();

        $tree = $facilities->getCollection()->groupBy('building')->map(function ($items) {
            return $items->groupBy(fn ($facility) => $facility->floorName() ?: 'No units yet');
        });

        return view('facility.admin.facilities', [
            'tree' => $tree,
            'facilityPages' => $facilities,
            'pickerOptions' => Facility::orderBy('building')->orderBy('id')->get()
                ->mapWithKeys(fn ($facility) => [$facility->id => $facility->name . ' · ' . $facility->building])
                ->all(),
            'selected' => $selected,
            'editingUnit' => $selected?->units->firstWhere('id', $request->integer('unit')),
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
        $facility = Facility::create($this->facilityData($request, $data));

        return redirect()->route('facility.admin.facilities', ['facility' => $facility->id])
            ->with('status', 'Facility ' . $facility->name . ' added. Add its units below.');
    }

    public function update(Request $request, Facility $facility)
    {
        $data = $request->validate($this->rules(), $this->messages(), $this->attributes());
        $facility->update($this->facilityData($request, $data, $facility->photo));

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
        unset($data['photo']);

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
