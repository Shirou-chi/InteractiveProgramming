{{-- Module: M2 Facility & Schedule | Owner: Ching Yong Le | Screen 2.05 Facilities and units --}}
@extends('layouts.admin')

@section('title', 'Facilities & units')

@php
    // Dummy data: the full venue tree for KL Setapak (venue > floor > facility => number of units),
    // from the GateTic venue table in UIUX/SCREENS.md. 18 facilities, the same as the category counts below.
    // Court counts match the browse page (2.01); facilities without a court count there are shown as 1 unit.
    $tree = [
        'Sports Complex' => [
            'Ground Floor' => ['Badminton Hall' => 5, 'Squash' => 3],
            '1st Floor' => ['Gymnasium' => 1],
            'Roof Top' => ['Tennis' => 3, 'Pickleball' => 4],
        ],
        'Skyfield Arena' => [
            '1st Floor' => ['Gymnasium' => 1],
            '6th Floor' => ['Futsal' => 1, 'Pickleball' => 4, 'Track' => 1, 'Football Field' => 1],
        ],
        'Club House' => [
            'Ground Floor' => ['Swimming Pool' => 1, 'Squash' => 2, 'Snooker' => 1, 'Martial Art Foyer' => 1],
            'Ground & 1st Floor' => ['Gymnasium' => 1],
            '1st Floor' => ['Karaoke Room' => 1],
        ],
        'Outdoor Facilities' => [
            'Ground Floor' => ['Basketball 3x3' => 1, 'Basketball full court' => 1],
        ],
    ];
    // The facility open on the right (highlighted in the tree)
    $selected = ['venue' => 'Sports Complex', 'floor' => 'Ground Floor', 'facility' => 'Badminton Hall'];

    $roles = ['Student', 'Staff', 'Alumni', 'Public', 'Guests'];

    // Facility categories: every facility belongs to one. count = how many facilities use it.
    // The counts add up to 18, the same as the venue tree above (5 + 5 + 6 + 2).
    $categories = [
        ['name' => 'Sports', 'about' => 'Courts, pools, gyms and the track', 'count' => 14],
        ['name' => 'Recreation', 'about' => 'Snooker, Karaoke, Martial Art Foyer and more', 'count' => 4],
        ['name' => 'Discussion Room', 'about' => 'Small rooms for group study', 'count' => 0],
    ];

    // Choices for the "Add facility" form (venue and floor names from the GateTic venue table)
    $venues = ['Sports Complex', 'Skyfield Arena', 'Club House', 'Outdoor Facilities'];
    $floors = ['Ground Floor', '1st Floor', '6th Floor', 'Roof Top'];

    // Unit status: bookable or blocked by an open damage report (2.09)
    $units = [
        ['name' => 'Court 1', 'blocked' => false, 'max' => 8],
        ['name' => 'Court 2', 'blocked' => false, 'max' => 8],
        ['name' => 'Court 3', 'blocked' => true, 'max' => 8],
        ['name' => 'Court 4', 'blocked' => false, 'max' => 8],
        ['name' => 'Court 5', 'blocked' => false, 'max' => 8],
    ];
@endphp

@section('content')
    {{-- Page header: full width, then the two columns start --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Facilities and units</h1>
            <p class="text-body-secondary mb-0">Pick a facility to change its settings and units. Unit names must be unique inside a facility.</p>
        </div>
        <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#facility-modal">Add facility</button>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: venue tree. Its card is h-100, so it ends on the same line as the right column. --}}
        <div class="col-xl-4">
            <nav class="card h-100" aria-label="Venues and facilities">
                <div class="card-body">
                    <h2 class="h3 mb-3">KL Setapak</h2>
                    {{-- Every venue and floor is open, so the whole campus is visible at once --}}
                    <ul class="list-unstyled mb-0">
                        @foreach ($tree as $venue => $venueFloors)
                            @php
                                // How many facilities this venue has (all its floors added up)
                                $venueCount = 0;
                                foreach ($venueFloors as $facilities) {
                                    $venueCount += count($facilities);
                                }
                            @endphp
                            <li>
                                <div class="d-flex align-items-center gap-2 py-1 px-2 fw-medium">
                                    <i class="bi bi-building small text-body-secondary" aria-hidden="true"></i>
                                    <span class="flex-grow-1">{{ $venue }}</span>
                                    <span class="small text-body-secondary">{{ $venueCount }}</span>
                                </div>
                                <ul class="list-unstyled ps-3 mb-2">
                                    @foreach ($venueFloors as $floor => $facilities)
                                        <li>
                                            <div class="pt-1 px-2 small text-body-secondary">{{ $floor }}</div>
                                            <ul class="list-unstyled ps-2">
                                                @foreach ($facilities as $name => $unitCount)
                                                    @php $active = $venue === $selected['venue'] && $floor === $selected['floor'] && $name === $selected['facility']; @endphp
                                                    <li>
                                                        <a href="{{ route('facility.admin.facilities') }}" class="d-flex align-items-center gap-2 py-1 px-2 lh-sm text-body text-decoration-none rounded-2 border {{ $active ? 'border-primary' : 'border-0' }}"
                                                           @if ($active) aria-current="true" @endif>
                                                            <i class="bi bi-grid {{ $active ? 'text-primary' : 'text-body-secondary' }}" aria-hidden="true"></i>
                                                            <span class="flex-grow-1">{{ $name }}</span>
                                                            <span class="small text-body-secondary">{{ $unitCount }}<span class="visually-hidden"> units</span></span>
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

        {{-- Right: the open facility's settings, then its units. card-stack: the last card grows if this column is shorter. --}}
        <div class="col-xl-8 card-stack">
            <form id="facility-form" class="card" method="get" action="{{ route('facility.admin.facilities') }}" aria-labelledby="facility-title">
                <div class="card-body">
                    <h2 id="facility-title" class="h3 mb-1">Badminton Hall</h2>
                    <p class="small text-body-secondary mb-3">Sports Complex › Ground Floor</p>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6 col-xxl-3">
                            <x-dropdown label="Category" name="category" :options="array_column($categories, 'name')" />
                        </div>
                        <div class="col-md-6 col-xxl-3">
                            <x-dropdown label="Booking mode" name="mode" :options="['Unit-Based', 'Shared']" />
                        </div>
                        <div class="col-md-6 col-xxl-3">
                            <x-dropdown label="Session length" name="length" :options="['1-2 hours', '1 hour', '2 hours']" />
                        </div>
                        <div class="col-md-6 col-xxl-3">
                            <label for="players" class="form-label">Players per unit</label>
                            <input id="players" name="players" class="form-control" value="2-8">
                        </div>
                    </div>
                    <fieldset>
                        <legend class="form-label fs-6">Who can book</legend>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach ($roles as $role)
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="role-{{ $loop->index }}" name="roles[]" value="{{ $role }}" checked>
                                    <label class="form-check-label" for="role-{{ $loop->index }}">{{ $role }}</label>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-primary">Save facility</button>
                </div>
            </form>

            <section class="card" aria-labelledby="units-title">
                <div class="card-body">
                    <h2 id="units-title" class="h3 mb-2">Units <span class="text-body-secondary fw-normal">· {{ count($units) }}</span></h2>
                    {{-- A table keeps the status and max columns lined up. relative: keeps the hidden link text inside the scroll box. --}}
                    <div class="table-responsive position-relative">
                        <table class="table align-middle text-nowrap mb-0">
                            <thead>
                                <tr class="overline">
                                    <th scope="col">Unit</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-end">Max players</th>
                                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($units as $unit)
                                    <tr>
                                        <th scope="row" class="fw-medium">{{ $unit['name'] }}</th>
                                        <td>
                                            @if ($unit['blocked'])
                                                <x-status-badge type="warning" label="Blocked · damage" />
                                            @else
                                                <x-status-badge type="success" label="Bookable" />
                                            @endif
                                        </td>
                                        <td class="text-end font-monospace">{{ $unit['max'] }}</td>
                                        <td class="text-end"><a href="#" class="text-body">Edit<span class="visually-hidden"> {{ $unit['name'] }}</span></a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Add a unit: shows the duplicate-name error state --}}
                <div class="card-footer px-4 py-3">
                    <h3 class="h4 mb-3">Add a unit</h3>
                    <form method="get" action="{{ route('facility.admin.facilities') }}" class="row g-3 align-items-start">
                        <div class="col-md-5">
                            <label for="unit-name" class="form-label">Unit name</label>
                            <input id="unit-name" name="unit" class="form-control is-invalid" value="Court 1" aria-describedby="unit-name-error">
                            <div id="unit-name-error" class="invalid-feedback">"Court 1" already exists in Badminton Hall. Try "Court 6".</div>
                        </div>
                        <div class="col-md-4">
                            <x-dropdown label="Copy settings from" name="copy" id="copy-from" :options="array_column($units, 'name')" selected="Court 4" />
                        </div>
                        <div class="col-md-3 d-grid pt-md-4 mt-md-2">
                            <button type="submit" class="btn btn-secondary" disabled>Add unit</button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>

    {{-- Categories: full width under the two columns. A table keeps the count and buttons lined up. --}}
    <section class="card mt-4 mt-xl-5" aria-labelledby="categories-title">
        <div class="card-body">
            <h2 id="categories-title" class="h3 mb-1">Categories <span class="text-body-secondary fw-normal">· {{ count($categories) }}</span></h2>
            <p class="small text-body-secondary mb-2">Every facility belongs to one category. Members filter by it and reports group revenue by it.</p>
            <div class="table-responsive position-relative">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr class="overline">
                            <th scope="col">Category</th>
                            <th scope="col" class="text-end text-nowrap">Facilities</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <th scope="row" class="fw-normal">
                                    <span class="fw-medium">{{ $category['name'] }}</span>
                                    <span class="d-block small text-body-secondary">{{ $category['about'] }}</span>
                                    @if ($category['count'] === 0)
                                        <span class="d-block small text-warning">No facilities yet. Pick this category in a facility's settings to add one.</span>
                                    @endif
                                </th>
                                <td class="text-end font-monospace">{{ $category['count'] }}</td>
                                <td>
                                    {{-- Buttons stack on phones so the description keeps its width.
                                         Both open one shared modal; data-name / data-about fill it in (script at the bottom). --}}
                                    <div class="d-flex flex-column flex-md-row justify-content-end gap-2">
                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#category-edit-modal"
                                                data-name="{{ $category['name'] }}" data-about="{{ $category['about'] }}">Edit<span class="visually-hidden"> {{ $category['name'] }}</span></button>
                                        <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#category-delete-modal"
                                                data-name="{{ $category['name'] }}">Delete<span class="visually-hidden"> {{ $category['name'] }}</span></button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Add a category: name + short description --}}
        <div class="card-footer px-4 py-3">
            <h3 class="h4 mb-3">Add a category</h3>
            <form method="get" action="{{ route('facility.admin.facilities') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="category-name" class="form-label">Name</label>
                    <input id="category-name" name="category_name" class="form-control" placeholder="e.g. Study Room" required>
                </div>
                <div class="col-md-5">
                    <label for="category-about" class="form-label">Short description</label>
                    <input id="category-about" name="category_about" class="form-control" placeholder="e.g. Quiet rooms in the library">
                </div>
                <div class="col-md-3 d-grid">
                    <button type="submit" class="btn btn-secondary">Add category</button>
                </div>
            </form>
        </div>
    </section>

    {{-- Add facility modal (opened by the "Add facility" button in the page header) --}}
    <div class="modal fade" id="facility-modal" tabindex="-1" aria-labelledby="facility-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            {{-- Prototype: saving reloads this page. Add method="post" and @csrf when the backend exists. --}}
            <form class="modal-content" method="get" action="{{ route('facility.admin.facilities') }}">
                <div class="modal-header px-4">
                    <h2 class="modal-title fs-3" id="facility-modal-title">Add facility</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="new-name" class="form-label">Facility name</label>
                            <input id="new-name" name="name" class="form-control" placeholder="e.g. Table Tennis" required>
                        </div>
                        <div class="col-md-6">
                            <x-dropdown label="Category" name="new_category" id="new-category" :options="array_column($categories, 'name')" />
                        </div>
                        <div class="col-md-6">
                            <x-dropdown label="Venue" name="venue" id="new-venue" :options="$venues" />
                        </div>
                        <div class="col-md-6">
                            <x-dropdown label="Floor" name="floor" id="new-floor" :options="$floors" />
                        </div>
                        <div class="col-md-6">
                            <x-dropdown label="Booking mode" name="new_mode" id="new-mode" :options="['Unit-Based', 'Shared']" />
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="new-opens" class="form-label">Opens</label>
                            <input type="time" id="new-opens" name="opens" class="form-control" value="09:00">
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="new-closes" class="form-label">Closes</label>
                            <input type="time" id="new-closes" name="closes" class="form-control" value="21:00">
                        </div>
                        <fieldset class="col-12">
                            <legend class="form-label fs-6">Who can book</legend>
                            <div class="d-flex flex-wrap gap-3">
                                @foreach ($roles as $role)
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" id="new-role-{{ $loop->index }}" name="new_roles[]" value="{{ $role }}" checked>
                                        <label class="form-check-label" for="new-role-{{ $loop->index }}">{{ $role }}</label>
                                    </div>
                                @endforeach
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

    {{-- Edit category modal: one for all rows. The script below copies the clicked row's name and description in. --}}
    <div class="modal fade" id="category-edit-modal" tabindex="-1" aria-labelledby="category-edit-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            {{-- Prototype: saving reloads this page. Add method="post" and @csrf when the backend exists. --}}
            <form class="modal-content" method="get" action="{{ route('facility.admin.facilities') }}">
                <div class="modal-header px-4">
                    <h2 class="modal-title fs-3" id="category-edit-title">Edit category</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit-category-name" class="form-label">Name</label>
                        <input id="edit-category-name" name="category_name" class="form-control" required>
                    </div>
                    <label for="edit-category-about" class="form-label">Short description</label>
                    <input id="edit-category-about" name="category_about" class="form-control">
                </div>
                <div class="modal-footer bg-body px-4 rounded-bottom-4">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save category</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete category modal: one for all rows. The script below puts the clicked row's name in the question. --}}
    <div class="modal fade" id="category-delete-modal" tabindex="-1" aria-labelledby="category-delete-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="get" action="{{ route('facility.admin.facilities') }}">
                <div class="modal-header px-4">
                    <h2 class="modal-title fs-3" id="category-delete-title">Delete <span data-category-name>this category</span>?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-0">Facilities in it must move to another category first. This can't be undone.</p>
                </div>
                <div class="modal-footer bg-body px-4 rounded-bottom-4">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete category</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Category Edit / Delete: Bootstrap fires "show.bs.modal" with the clicked button as event.relatedTarget,
        // so we read that row's data-name / data-about and fill the shared modal before it opens.
        document.getElementById('category-edit-modal').addEventListener('show.bs.modal', function (event) {
            document.getElementById('edit-category-name').value = event.relatedTarget.dataset.name;
            document.getElementById('edit-category-about').value = event.relatedTarget.dataset.about;
        });
        document.getElementById('category-delete-modal').addEventListener('show.bs.modal', function (event) {
            document.querySelector('[data-category-name]').textContent = event.relatedTarget.dataset.name;
        });
    </script>
@endpush
