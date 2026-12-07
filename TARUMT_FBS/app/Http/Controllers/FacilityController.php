<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Facility;
use App\Patterns\Facility\FacilityTypeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FacilityController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'q' => 'nullable|string|max:100',
            'category' => 'nullable|integer',
        ]);

        $q = $data['q'] ?? null;
        $category = $data['category'] ?? null;

        $facilities = Facility::with(['units', 'prices'])
            ->when($q, function ($query) use ($q) {
                $query->where('name', 'like', '%' . $q . '%');
            })
            ->when($category, function ($query) use ($category) {
                $query->where('category_id', $category);
            })
            ->orderBy('id')
            ->get();

        $venues = $facilities->groupBy('building')->map(function ($items) {
            return $items->groupBy(fn ($facility) => $facility->floorName());
        });

        return view('facility.browse', [
            'venues' => $venues,
            'total' => $facilities->count(),
            'categories' => Category::orderBy('name')->get(),
            'q' => $q,
            'category' => $category,
        ]);
    }

    public function show(Facility $facility)
    {
        $facility->load(['units', 'prices', 'equipment']);

        $creator = FacilityTypeService::creatorFor($facility);
        $bookingLabel = $creator->bookingLabel();

        return view('facility.detail', [
            'facility' => $facility,
            'bookingLabel' => $bookingLabel,
            'slots' => $creator->slotsFor($facility, today()->toDateString()),
            'prices' => $this->priceRows($facility),
            'rules' => $this->rules($facility, $bookingLabel),
        ]);
    }

    public function photo(Facility $facility)
    {
        $path = $facility->photo;

        if ($path === null || ! str_starts_with($path, 'facility-photos/') || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, ['X-Content-Type-Options' => 'nosniff']);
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
