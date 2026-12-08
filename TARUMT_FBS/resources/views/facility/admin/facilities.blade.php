@extends('layouts.admin')

@section('title', 'Facilities & units')

@php
    $categoryOptions = $categories->pluck('name', 'id')->all();
    $modes = ['unit' => 'Unit-Based', 'shared' => 'Shared'];
    $fromEdit = $errors->any();
    $fromNew = $errors->newFacility->any();
    $fromUnit = $errors->unit->any();
    $lastUnit = $selected?->units->last();
    $pickerOptions = $tree->flatten()->mapWithKeys(fn ($facility) => [$facility->id => $facility->name . ' · ' . $facility->building])->all();
@endphp

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Facilities and units</h1>
            <p class="text-body-secondary mb-0">Pick a facility to change its settings and units. Unit names must be unique inside a facility.</p>
        </div>
        @can('access-super-admin')
            <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#facility-modal">Add facility</button>
        @endcan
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
                                                            <span class="small text-body-secondary">{{ $facility->units->count() }}<span class="visually-hidden"> units</span></span>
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
                </div>
            </nav>
        </div>

        <div class="col-xl-8 card-stack">
            @if ($selected)
                <form id="facility-form" class="card" method="post" action="{{ route('facility.admin.facilities.update', $selected) }}" enctype="multipart/form-data" aria-labelledby="facility-title" data-focus-error>
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <h2 id="facility-title" class="h3 mb-1">{{ $selected->name }}</h2>
                        <p class="small text-body-secondary mb-3">{{ $selected->building }} › {{ $selected->floorName() ?: 'No units yet' }}</p>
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
                            <div class="col-12">
                                <label for="photo" class="form-label">Photo (JPG, PNG or WebP, up to 2 MB)</label>
                                <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp" class="form-control @error('photo') is-invalid @enderror"
                                       @error('photo') aria-invalid="true" aria-describedby="photo-error" @enderror>
                                @error('photo')
                                    <div id="photo-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                @if ($selected->photoUrl())
                                    <img src="{{ $selected->photoUrl() }}" alt="Current photo of {{ $selected->name }}" class="rounded-2 mt-2" height="80">
                                @endif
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
                        <button type="submit" form="facility-delete-form" class="btn btn-outline-danger ms-auto">Delete facility</button>
                    </div>
                </form>
                <form id="facility-delete-form" method="post" action="{{ route('facility.admin.facilities.destroy', $selected) }}" onsubmit="return confirm('Delete this facility and its units?')">
                    @csrf
                    @method('DELETE')
                </form>

                <section class="card" aria-labelledby="units-title">
                    <div class="card-body">
                        <h2 id="units-title" class="h3 mb-2">Units <span class="text-body-secondary fw-normal">· {{ $selected->units->count() }}</span></h2>
                        <div class="table-responsive position-relative">
                            <table class="table align-middle text-nowrap mb-0">
                                <thead>
                                    <tr class="overline">
                                        <th scope="col">Unit</th>
                                        <th scope="col">Status</th>
                                        <th scope="col" class="text-end">Players</th>
                                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($selected->units as $unit)
                                        <tr>
                                            <th scope="row" class="fw-medium">{{ $unit->name }} <span class="small text-body-secondary fw-normal">{{ $unit->floor }}</span></th>
                                            <td>
                                                @if ($unit->is_active)
                                                    <x-status-badge type="success" label="Bookable" />
                                                @else
                                                    <x-status-badge type="warning" label="Inactive" />
                                                @endif
                                            </td>
                                            <td class="text-end font-monospace">{{ $unit->min_pax }}-{{ $unit->max_pax }}</td>
                                            <td class="text-end">
                                                <a href="{{ route('facility.admin.facilities', ['facility' => $selected->id, 'unit' => $unit->id]) }}" class="btn btn-sm btn-secondary">Edit<span class="visually-hidden"> {{ $unit->name }}</span></a>
                                                <form action="{{ route('facility.admin.units.destroy', $unit) }}" method="post" class="d-inline" onsubmit="return confirm('Delete this unit?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete<span class="visually-hidden"> {{ $unit->name }}</span></button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card-footer px-4 py-3">
                        <h3 class="h4 mb-3">{{ $editingUnit ? 'Edit ' . $editingUnit->name : 'Add a unit' }}</h3>
                        @if ($editingUnit)
                            <form method="post" action="{{ route('facility.admin.units.update', $editingUnit) }}" class="row g-3 align-items-start" data-focus-error>
                                @method('PUT')
                        @else
                            <form method="post" action="{{ route('facility.admin.units.store', $selected) }}" class="row g-3 align-items-start" data-focus-error>
                        @endif
                            @csrf
                            <div class="col-md-4">
                                <label for="unit-name" class="form-label">Unit name</label>
                                <input id="unit-name" name="name" class="form-control @error('name', 'unit') is-invalid @enderror" value="{{ $fromUnit ? old('name') : $editingUnit?->name }}"
                                       @error('name', 'unit') aria-invalid="true" aria-describedby="unit-name-error" @enderror>
                                @error('name', 'unit')
                                    <div id="unit-name-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-2">
                                <label for="unit-floor" class="form-label">Floor</label>
                                <input id="unit-floor" name="floor" class="form-control @error('floor', 'unit') is-invalid @enderror" value="{{ $fromUnit ? old('floor') : ($editingUnit ?? $lastUnit)?->floor }}" @error('floor', 'unit') aria-invalid="true" aria-describedby="unit-floor-error" @enderror>
                                @error('floor', 'unit')
                                    <div id="unit-floor-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-6 col-md-3">
                                <label for="unit-min" class="form-label">Min players</label>
                                <input type="number" id="unit-min" name="min_pax" min="1" class="form-control @error('min_pax', 'unit') is-invalid @enderror" value="{{ $fromUnit ? old('min_pax') : ($editingUnit ?? $lastUnit)?->min_pax }}" @error('min_pax', 'unit') aria-invalid="true" aria-describedby="unit-min-error" @enderror>
                                @error('min_pax', 'unit')
                                    <div id="unit-min-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-6 col-md-3">
                                <label for="unit-max" class="form-label">Max players</label>
                                <input type="number" id="unit-max" name="max_pax" min="1" class="form-control @error('max_pax', 'unit') is-invalid @enderror" value="{{ $fromUnit ? old('max_pax') : ($editingUnit ?? $lastUnit)?->max_pax }}" @error('max_pax', 'unit') aria-invalid="true" aria-describedby="unit-max-error" @enderror>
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
                                    <a href="{{ route('facility.admin.facilities', ['facility' => $selected->id]) }}" class="btn btn-link">Cancel</a>
                                @endif
                            </div>
                        </form>
                    </div>
                </section>
            @else
                <p class="text-body-secondary">@can('access-super-admin')No facilities yet. Use Add facility to create the first one.@else No facilities are assigned to your account yet. Contact the Super Admin.@endcan</p>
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

    @can('access-super-admin')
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
                            <label for="new-opens" class="form-label">Opens</label>
                            <input type="time" id="new-opens" name="opens_at" class="form-control @error('opens_at', 'newFacility') is-invalid @enderror" value="{{ $fromNew ? old('opens_at') : '09:00' }}" @error('opens_at', 'newFacility') aria-invalid="true" aria-describedby="new-opens-error" @enderror>
                            @error('opens_at', 'newFacility')
                                <div id="new-opens-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="new-closes" class="form-label">Closes</label>
                            <input type="time" id="new-closes" name="closes_at" class="form-control @error('closes_at', 'newFacility') is-invalid @enderror" value="{{ $fromNew ? old('closes_at') : '21:00' }}" @error('closes_at', 'newFacility') aria-invalid="true" aria-describedby="new-closes-error" @enderror>
                            @error('closes_at', 'newFacility')
                                <div id="new-closes-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="new-photo" class="form-label">Photo (optional)</label>
                            <input type="file" id="new-photo" name="photo" accept=".jpg,.jpeg,.png,.webp" class="form-control @error('photo', 'newFacility') is-invalid @enderror" @error('photo', 'newFacility') aria-invalid="true" aria-describedby="new-photo-error" @enderror>
                            @error('photo', 'newFacility')
                                <div id="new-photo-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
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
    @endcan
@endsection

@if ($fromNew)
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('facility-modal')).show();
            });
        </script>
    @endpush
@endif
