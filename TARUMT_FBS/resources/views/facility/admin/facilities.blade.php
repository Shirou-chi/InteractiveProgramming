{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@extends('layouts.admin')

@section('title', 'Facilities & units')

@php
    $categoryOptions = $categories->pluck('name', 'id')->all();
    $modes = ['unit' => 'Unit-Based', 'shared' => 'Shared'];
    $fromEdit = $errors->any();
    $fromNew = $errors->newFacility->any();
    $fromUnit = $errors->unit->any();
    $sortParams = $sortByName ? ['sort' => 'name'] : [];
    $pageParams = ['facility' => $selected?->id, 'page' => $units?->currentPage()] + $sortParams;
    $newPhotoError = $errors->newFacility->first('photos') ?: $errors->newFacility->first('photos.*');
    $editPhotoError = $errors->first('photos') ?: $errors->first('photos.*');
    $pickerOptions = $tree->flatten()->mapWithKeys(fn ($facility) => [$facility->id => $facility->name . ' · ' . $facility->building])->all();
@endphp

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Facilities and units</h1>
            <p class="text-body-secondary mb-0">Pick a facility to change its settings and units. Unit names must be unique inside a facility.</p>
        </div>
        <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#facility-modal">Add facility</button>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    @if ($selected)
        <form method="get" action="{{ route('facility.admin.facilities') }}" class="row g-2 align-items-end d-md-none mb-4">
            <div class="col">
                <x-dropdown label="Facility" name="facility" id="facility-picker" :options="$pickerOptions" :selected="$selected->id" />
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-secondary">Show</button>
            </div>
        </form>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-xl-4 d-none d-md-block">
            <nav class="card h-100" aria-label="Venues and facilities">
                <div class="card-body">
                    <h2 class="h3 mb-3">KL Setapak</h2>
                    <ul class="list-unstyled mb-0">
                        @foreach ($tree as $venue => $venueFloors)
                            <li>
                                <div class="d-flex align-items-center gap-2 py-1 px-2 fw-medium">
                                    <i class="bi bi-building small text-body-secondary" aria-hidden="true"></i>
                                    <span class="flex-grow-1">{{ $venue }}</span>
                                    <span class="small text-body-secondary">{{ $venueFloors->flatten()->count() }}</span>
                                </div>
                                <ul class="list-unstyled ps-3 mb-2">
                                    @foreach ($venueFloors as $floor => $facilities)
                                        <li>
                                            <div class="pt-1 px-2 small text-body-secondary">{{ $floor }}</div>
                                            <ul class="list-unstyled ps-2">
                                                @foreach ($facilities as $facility)
                                                    @php $active = $facility->id === $selected->id; @endphp
                                                    <li>
                                                        <a href="{{ route('facility.admin.facilities', ['facility' => $facility->id]) }}#facility-form" class="d-flex align-items-center gap-2 py-1 px-2 lh-sm text-body text-decoration-none rounded-2 border {{ $active ? 'border-primary' : 'border-0' }}"
                                                           @if ($active) aria-current="true" @endif>
                                                            <i class="bi bi-grid {{ $active ? 'text-primary' : 'text-body-secondary' }}" aria-hidden="true"></i>
                                                            <span class="flex-grow-1">{{ $facility->name }}</span>
                                                            @unless ($facility->is_active)
                                                                <x-status-badge type="neutral" label="Inactive" />
                                                            @endunless
                                                            <span class="small text-body-secondary">{{ $facility->units_count }}<span class="visually-hidden"> units</span></span>
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                        @endforeach
                    </ul>
                    @if ($facilityPages->hasPages())
                        <div class="pt-3">{{ $facilityPages->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
                    @endif
                </div>
            </nav>
        </div>

        <div class="col-xl-8 card-stack">
            @if ($selected)
                <form id="facility-form" class="card" method="post" action="{{ route('facility.admin.facilities.update', $selected) }}" enctype="multipart/form-data" aria-labelledby="facility-title" data-focus-error>
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h2 id="facility-title" class="h3 mb-1">{{ $selected->name }}</h2>
                            <x-status-badge :type="$selected->is_active ? 'success' : 'neutral'" :label="$selected->is_active ? 'Active' : 'Inactive'" />
                        </div>
                        <p class="small text-body-secondary mb-3">{{ $selected->building }} › {{ $floors->get($selected->id) ?: 'No units yet' }}</p>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Facility name</label>
                                <input id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ $fromEdit ? old('name') : $selected->name }}"
                                       @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                                @error('name')
                                    <div id="name-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <x-dropdown label="Venue" name="building" :options="\App\Models\Facility::VENUES" :selected="$fromEdit ? old('building') : $selected->building"
                                            placeholder="Pick a venue" :error="$errors->first('building')" />
                            </div>
                            <div class="col-md-6">
                                <x-dropdown label="Category" name="category_id" :options="$categoryOptions" :selected="$fromEdit ? old('category_id') : $selected->category_id"
                                            placeholder="Pick a category" :error="$errors->first('category_id')" />
                            </div>
                            <div class="col-md-6">
                                <x-dropdown label="Booking mode" name="booking_mode" :options="$modes" :selected="$fromEdit ? old('booking_mode') : $selected->booking_mode"
                                            placeholder="Pick a booking mode" :error="$errors->first('booking_mode')" />
                            </div>
                            <div class="col-12" data-facility-photo-scope>
                                <label for="photo" class="form-label">Replace cover photo (optional)</label>
                                <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp" class="form-control @error('photo') is-invalid @enderror"
                                       data-facility-cover-input
                                       @error('photo') aria-invalid="true" aria-describedby="photo-error" @enderror>
                                @error('photo')
                                    <div id="photo-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="d-flex flex-column align-items-start gap-1 mt-2 d-none" data-facility-cover-preview>
                                    <x-facility-photo-thumbnail :alt="'Selected replacement cover photo for ' . $selected->name" image-class="m2-thumb rounded-2 object-fit-cover bg-body-secondary" />
                                    <span class="small text-body-secondary">New cover photo</span>
                                    <button type="button" class="btn btn-sm btn-secondary" data-remove-facility-cover>Remove selection</button>
                                </div>
                                @if ($cover = $selected->photoUrl())
                                    <div class="mt-3">
                                        <span class="d-block small text-body-secondary mb-1">Current cover photo</span>
                                        <x-facility-photo-thumbnail :src="$cover" :alt="$selected->name . ' cover photo'" />
                                    </div>
                                @endif
                                <div class="mt-3">
                                    <x-facility-photo-upload id="edit-photos" label="Add photos (optional)" :error="$editPhotoError" :first-photo-cover="$cover === null"
                                                             :max-photos="max(0, \App\Models\Facility::MAX_PHOTOS - count($selected->gallery_photos ?? []))">
                                        <x-slot:savedPhotos>
                                            @if (count($selected->gallery_photos ?? []))
                                                <p class="small text-body-secondary w-100 mb-0">To remove a saved photo, select Remove under it, then save the facility.</p>
                                            @endif
                                            @foreach ($selected->galleryPhotoUrls() as $index => $url)
                                                <div class="d-flex flex-column align-items-center gap-1">
                                                    <x-facility-photo-thumbnail :src="$url" :alt="$selected->name . ' gallery photo ' . $loop->iteration" />
                                                    <label class="form-check small mb-0">
                                                        <input class="form-check-input" type="checkbox" name="remove_gallery_photos[]" value="{{ $index }}">
                                                        <span class="form-check-label">Remove</span>
                                                    </label>
                                                </div>
                                            @endforeach
                                        </x-slot:savedPhotos>
                                        @if ($cover === null)
                                            The first photo becomes the cover if you leave the cover field empty.
                                        @else
                                            New photos go into the gallery.
                                        @endif
                                    </x-facility-photo-upload>
                                </div>
                                <x-facility-photo-viewer />
                            </div>
                        </div>
                        <fieldset>
                            <legend class="form-label fs-6">Who can book</legend>
                            <div class="d-flex flex-wrap gap-3">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="role-student" checked disabled>
                                    <label class="form-check-label" for="role-student">Student</label>
                                </div>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="role-staff" checked disabled>
                                    <label class="form-check-label" for="role-staff">Staff</label>
                                </div>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="role-alumni" name="allow_alumni" value="1" @checked($fromEdit ? old('allow_alumni') : $selected->allow_alumni)>
                                    <label class="form-check-label" for="role-alumni">Alumni</label>
                                </div>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="role-public" name="allow_public" value="1" @checked($fromEdit ? old('allow_public') : $selected->allow_public)>
                                    <label class="form-check-label" for="role-public">Public</label>
                                </div>
                            </div>
                        </fieldset>
                    </div>
                    <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                        <button type="submit" class="btn btn-primary">Save facility</button>
                        <button type="submit" form="facility-status-form" @class(['btn ms-auto', 'btn-outline-danger' => $selected->is_active, 'btn-secondary' => ! $selected->is_active])>
                            {{ $selected->is_active ? 'Deactivate facility' : 'Reactivate facility' }}
                        </button>
                    </div>
                </form>
                <form id="facility-status-form" method="post" action="{{ route('facility.admin.facilities.status', $selected) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_active" value="{{ $selected->is_active ? '0' : '1' }}">
                </form>

                <section id="facility-units" class="card" aria-labelledby="units-title">
                    <div class="card-body pb-2">
                        <h2 id="units-title" class="h3 mb-1">Units</h2>
                        <p class="small text-body-secondary mb-0">{{ $units->total() }} {{ Str::plural('unit', $units->total()) }}</p>
                    </div>
                    <div id="unit-form" class="card-body pt-3 border-bottom">
                        <h2 id="unit-form-title" class="h3 mb-3">{{ $editingUnit ? 'Edit ' . $editingUnit->name : 'Add a unit' }}</h2>
                        <form method="post" action="{{ $editingUnit ? route('facility.admin.units.update', ['unit' => $editingUnit, 'page' => $units->currentPage()] + $sortParams) : route('facility.admin.units.store', ['facility' => $selected] + $sortParams) }}" class="row g-3" data-focus-error>
                            @csrf
                            @if ($editingUnit)
                                @method('PUT')
                            @endif
                            <div class="col-12">
                                <label for="unit-name" class="form-label">Unit name</label>
                                <input id="unit-name" name="name" class="form-control @error('name', 'unit') is-invalid @enderror" value="{{ $fromUnit ? old('name') : $editingUnit?->name }}"
                                       @error('name', 'unit') aria-invalid="true" aria-describedby="unit-name-error" @enderror>
                                @error('name', 'unit')
                                    <div id="unit-name-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="unit-floor" class="form-label">Floor</label>
                                <input id="unit-floor" name="floor" class="form-control @error('floor', 'unit') is-invalid @enderror" value="{{ $fromUnit ? old('floor') : $unitDefaults?->floor }}" @error('floor', 'unit') aria-invalid="true" aria-describedby="unit-floor-error" @enderror>
                                @error('floor', 'unit')
                                    <div id="unit-floor-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-6">
                                <label for="unit-min" class="form-label">Minimum people</label>
                                <input type="number" id="unit-min" name="min_pax" min="1" class="form-control @error('min_pax', 'unit') is-invalid @enderror" value="{{ $fromUnit ? old('min_pax') : $unitDefaults?->min_pax }}" @error('min_pax', 'unit') aria-invalid="true" aria-describedby="unit-min-error" @enderror>
                                @error('min_pax', 'unit')
                                    <div id="unit-min-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-6">
                                <label for="unit-max" class="form-label">Maximum people</label>
                                <input type="number" id="unit-max" name="max_pax" min="1" class="form-control @error('max_pax', 'unit') is-invalid @enderror" value="{{ $fromUnit ? old('max_pax') : $unitDefaults?->max_pax }}" @error('max_pax', 'unit') aria-invalid="true" aria-describedby="unit-max-error" @enderror>
                                @error('max_pax', 'unit')
                                    <div id="unit-max-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="unit-active" name="is_active" value="1" @checked($fromUnit ? old('is_active') : ($editingUnit?->is_active ?? true))>
                                    <label class="form-check-label" for="unit-active">Bookable</label>
                                </div>
                            </div>
                            <div class="col-12 d-flex gap-2">
                                <button type="submit" class="btn btn-secondary">{{ $editingUnit ? 'Save unit' : 'Add unit' }}</button>
                                @if ($editingUnit)
                                    <a href="{{ route('facility.admin.facilities', $pageParams) }}#facility-units" class="btn btn-link">Cancel</a>
                                @else
                                    <button type="button" class="btn btn-secondary" id="clear-unit-form">
                                        <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Clear
                                    </button>
                                @endif
                            </div>
                        </form>
                    </div>
                    <form action="{{ route('facility.admin.facilities') }}#facility-units" method="get" class="d-flex align-items-center justify-content-end gap-2 px-4 py-3">
                        <input type="hidden" name="facility" value="{{ $selected->id }}">
                        <label for="unit-sort" class="small text-nowrap">Sort by</label>
                        <select id="unit-sort" name="sort" class="form-select form-select-sm w-auto" onchange="this.form.requestSubmit()">
                            <option value="name" @selected($sortByName)>Name</option>
                            <option value="id" @selected(! $sortByName)>Unit ID</option>
                        </select>
                        <noscript><button type="submit" class="btn btn-sm btn-secondary">Apply</button></noscript>
                    </form>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col" class="ps-4">Unit ID</th>
                                    <th scope="col">Unit</th>
                                    <th scope="col">Floor</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-end">Capacity</th>
                                    <th scope="col" class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($units as $unit)
                                    <tr @class(['table-active' => $editingUnit?->id === $unit->id])>
                                        <td class="ps-4 font-monospace">{{ $unit->id }}</td>
                                        <th scope="row" class="fw-medium text-nowrap">{{ $unit->name }}</th>
                                        <td class="text-body-secondary text-nowrap">{{ $unit->floor }}</td>
                                        <td class="text-nowrap">
                                            @php
                                                $activeRepairClosure = $unit->closures->first(fn ($closure) => $closure->starts_at->lte(now()) && $closure->ends_at->gt(now()));
                                                $scheduledRepairClosure = $unit->closures->first(fn ($closure) => $closure->starts_at->gt(now()));
                                            @endphp
                                            @if ($activeRepairClosure)
                                                <x-status-badge type="warning" label="Under repair" />
                                            @elseif ($scheduledRepairClosure)
                                                <x-status-badge type="warning" label="Maintenance scheduled" />
                                            @elseif ($unit->damageReports->isNotEmpty())
                                                <x-status-badge type="warning" label="Maintenance window ended" />
                                            @elseif (! $unit->is_active)
                                                <x-status-badge type="warning" label="Inactive" />
                                            @elseif (! $selected->is_active)
                                                <x-status-badge type="neutral" label="Facility inactive" />
                                            @else
                                                <x-status-badge type="success" label="Bookable" />
                                            @endif
                                        </td>
                                        <td class="text-end font-monospace text-nowrap">{{ $unit->min_pax }}–{{ $unit->max_pax }}</td>
                                        <td class="text-end pe-4">
                                            <div class="d-flex justify-content-end gap-2">
                                                <a href="{{ route('facility.admin.facilities', $pageParams + ['unit' => $unit->id]) }}#unit-form" class="btn btn-sm btn-secondary">
                                                    Edit<span class="visually-hidden"> {{ $unit->name }}</span>
                                                </a>
                                                <form action="{{ route('facility.admin.units.status', ['unit' => $unit, 'page' => $units->currentPage()] + $sortParams) }}" method="post">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" name="is_active" value="{{ $unit->is_active ? '0' : '1' }}" @class(['btn btn-sm', 'btn-outline-danger' => $unit->is_active, 'btn-secondary' => ! $unit->is_active])>
                                                        {{ $unit->is_active ? 'Deactivate' : 'Reactivate' }}<span class="visually-hidden"> {{ $unit->name }}</span>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-4 py-4 text-body-secondary">{{ $units->total() ? 'No units on this page.' : 'No units yet.' }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($units->hasPages())
                        <div class="px-4 pt-3">
                            {{ $units->fragment('facility-units')->onEachSide(1)->links('pagination::bootstrap-5') }}
                        </div>
                    @endif
                </section>
            @else
                <p class="text-body-secondary">No facilities yet. Use Add facility to create the first one.</p>
            @endif
        </div>
    </div>

    <section class="card mt-4 mt-xl-5" aria-labelledby="categories-title">
        <div class="card-body">
            <h2 id="categories-title" class="h3 mb-1">Categories <span class="text-body-secondary fw-normal">· {{ $categories->count() }}</span></h2>
            <p class="small text-body-secondary mb-2">Every facility belongs to one category. Members filter by it and reports group revenue by it.</p>
            <div class="table-responsive position-relative">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr class="overline">
                            <th scope="col">Category</th>
                            <th scope="col" class="text-end text-nowrap">Facilities</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <th scope="row" class="fw-medium">{{ $category->name }}</th>
                                <td class="text-end font-monospace">{{ $category->facilities_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <div class="modal fade" id="facility-modal" tabindex="-1" aria-labelledby="facility-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form class="modal-content" method="post" action="{{ route('facility.admin.facilities.store') }}" enctype="multipart/form-data" data-focus-error>
                @csrf
                <div class="modal-header px-4">
                    <h2 class="modal-title fs-3" id="facility-modal-title">Add facility</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="new-name" class="form-label">Facility name</label>
                            <input id="new-name" name="name" class="form-control @error('name', 'newFacility') is-invalid @enderror" placeholder="e.g. Table Tennis" value="{{ $fromNew ? old('name') : '' }}" @error('name', 'newFacility') aria-invalid="true" aria-describedby="new-name-error" @enderror>
                            @error('name', 'newFacility')
                                <div id="new-name-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <x-dropdown label="Category" name="category_id" id="new-category" :options="$categoryOptions" :selected="$fromNew ? old('category_id') : null"
                                        placeholder="Pick a category" :error="$errors->newFacility->first('category_id')" />
                        </div>
                        <div class="col-md-6">
                            <x-dropdown label="Venue" name="building" id="new-building" :options="\App\Models\Facility::VENUES" :selected="$fromNew ? old('building') : null"
                                        placeholder="Pick a venue" :error="$errors->newFacility->first('building')" />
                        </div>
                        <div class="col-md-6">
                            <x-dropdown label="Booking mode" name="booking_mode" id="new-mode" :options="$modes" :selected="$fromNew ? old('booking_mode') : null"
                                        placeholder="Pick a booking mode" :error="$errors->newFacility->first('booking_mode')" />
                        </div>
                        <div class="col-6 col-md-3">
                            <x-time-picker name="opens_at" id="new-opens" label="Opens" mode="admin" :value="$fromNew ? old('opens_at', '09:00') : '09:00'" :error="$errors->newFacility->first('opens_at')" />
                        </div>
                        <div class="col-6 col-md-3">
                            <x-time-picker name="closes_at" id="new-closes" label="Closes" mode="admin" :value="$fromNew ? old('closes_at', '21:00') : '21:00'" :error="$errors->newFacility->first('closes_at')" />
                        </div>
                        <div class="col-12" data-facility-photo-scope>
                            <x-facility-photo-upload id="new-photos" label="Facility photos (optional)" :error="$newPhotoError" :first-photo-cover="true">
                                The first photo is the cover.
                            </x-facility-photo-upload>
                            <x-facility-photo-viewer />
                        </div>
                        <fieldset class="col-12">
                            <legend class="form-label fs-6">Who can book (students and staff always can)</legend>
                            <div class="d-flex flex-wrap gap-3">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="new-role-alumni" name="allow_alumni" value="1" @checked($fromNew && old('allow_alumni'))>
                                    <label class="form-check-label" for="new-role-alumni">Alumni</label>
                                </div>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="new-role-public" name="allow_public" value="1" @checked($fromNew && old('allow_public'))>
                                    <label class="form-check-label" for="new-role-public">Public</label>
                                </div>
                            </div>
                        </fieldset>
                    </div>
                </div>
                <div class="modal-footer bg-body px-4 rounded-bottom-4">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add facility</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('clear-unit-form')?.addEventListener('click', (event) => {
            const form = event.currentTarget.form;
            for (const name of ['name', 'floor', 'min_pax', 'max_pax']) {
                form.elements[name].value = '';
            }
            form.elements.is_active.checked = true;
            for (const field of form.querySelectorAll('.is-invalid')) {
                field.classList.remove('is-invalid');
                field.removeAttribute('aria-invalid');
                field.removeAttribute('aria-describedby');
            }
            form.elements.name.focus();
        });
    </script>
@endpush

@if ($fromNew)
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('facility-modal')).show();
            });
        </script>
    @endpush
@endif
