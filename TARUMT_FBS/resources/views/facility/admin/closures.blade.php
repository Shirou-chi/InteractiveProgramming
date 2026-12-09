@extends('layouts.admin')

@section('title', 'Closures')

@php
    $viewParams = $past ? ['view' => 'past'] : [];
    $buildingOptions = $facilities->pluck('building')->merge(\App\Models\Facility::VENUES)->filter()->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)
        ->mapWithKeys(fn ($building) => [$building => $building])->all();
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Closures</h1>
        <p class="text-body-secondary mb-0">Block booking slots for a facility or its units. Members see the reason on the booking grid.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <nav class="nav nav-pills gap-2 mb-4" aria-label="Closure lists">
        <a href="{{ route('facility.admin.closures') }}" @class(['nav-link', 'active' => ! $past]) @if (! $past) aria-current="page" @endif>Active and upcoming</a>
        <a href="{{ route('facility.admin.closures', ['view' => 'past']) }}" @class(['nav-link', 'active' => $past]) @if ($past) aria-current="page" @endif>Past closures</a>
    </nav>

    <div class="row align-items-start g-4">
        <div class="col-12 col-xxl-8">
            <section class="card" aria-labelledby="closure-list-title">
                <div class="card-body">
                    <h2 id="closure-list-title" class="h3 mb-3">{{ $past ? 'Closure history' : 'Scheduled closures' }}</h2>
                    <div class="row g-3">
                        <div class="col-sm">
                            <label for="closure-search" class="form-label">Search</label>
                            <input type="search" id="closure-search" class="form-control" placeholder="Facility, unit or reason">
                        </div>
                        <div class="col-sm">
                            <x-dropdown label="Venue" name="filter_building" id="closure-filter" :options="['' => 'Any venue'] + $buildingOptions" />
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col" class="ps-4">Facility / unit</th>
                                <th scope="col">Start</th>
                                <th scope="col">End</th>
                                <th scope="col">Reason</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="pe-4 text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="closure-rows">
                            @foreach ($closures as $closure)
                                <tr data-building="{{ $closure->facility->building }}" @class(['table-active' => $editing?->id === $closure->id])>
                                    <th scope="row" class="ps-4">
                                        <span class="d-block">{{ $closure->facility->name }}</span>
                                        <span class="small fw-normal text-body-secondary">{{ $closure->facility->building }} · {{ $closure->unit?->name ?? 'All units' }}</span>
                                    </th>
                                    <td class="text-nowrap">
                                        <time datetime="{{ $closure->starts_at->toIso8601String() }}"><span class="d-block">{{ $closure->starts_at->format('d M Y') }}</span><span class="small text-body-secondary">{{ $closure->starts_at->format('H:i') }}</span></time>
                                    </td>
                                    <td class="text-nowrap">
                                        @if ($closure->damageReports->isNotEmpty() && ! $past)
                                            <span>Until resolved</span>
                                        @else
                                            <time datetime="{{ $closure->ends_at->toIso8601String() }}"><span class="d-block">{{ $closure->ends_at->format('d M Y') }}</span><span class="small text-body-secondary">{{ $closure->ends_at->format('H:i') }}</span></time>
                                        @endif
                                    </td>
                                    <td class="text-break">{{ $closure->reason }}</td>
                                    <td class="text-nowrap">
                                        @if ($past)
                                            <x-status-badge type="neutral" label="Ended" />
                                        @elseif ($closure->starts_at->lte($now))
                                            <x-status-badge type="warning" label="Active" />
                                        @else
                                            <x-status-badge type="info" label="Upcoming" />
                                        @endif
                                    </td>
                                    <td class="pe-4 text-end">
                                        <div class="d-flex justify-content-end gap-2">
                                            @if ($closure->damageReports->isNotEmpty())
                                                <a href="{{ route('facility.admin.damage-reports', ['report' => $closure->damageReports->first()->id]) }}" class="btn btn-sm btn-secondary">View report</a>
                                            @else
                                                <a href="{{ route('facility.admin.closures', $viewParams + ['edit' => $closure->id]) }}#closure-form" class="btn btn-sm btn-secondary">Edit<span class="visually-hidden"> {{ $closure->facility->name }} · {{ $closure->unit?->name ?? 'All units' }}</span></a>
                                            @endif
                                            @if (! $past && $closure->damageReports->isEmpty())
                                                <form action="{{ route('facility.admin.closures.destroy', $closure) }}" method="post" onsubmit="return confirm('Reopen now and remove this closure?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger text-nowrap">Reopen now</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            <tr id="closure-empty" @if ($closures->isNotEmpty()) hidden @endif>
                                <td colspan="6" class="px-4 py-4 text-body-secondary" role="status">{{ $closures->isNotEmpty() ? 'No closures match your filters.' : ($past ? 'No past closures.' : 'No upcoming closures.') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div class="col-12 col-xxl-4">
            <form id="closure-form" class="card" method="post" action="{{ $editing ? route('facility.admin.closures.update', $editing) : route('facility.admin.closures.store') }}" aria-labelledby="closure-form-title" data-focus-error>
                @csrf
                @if ($editing)
                    @method('PUT')
                @endif
                <div class="card-body">
                    <h2 id="closure-form-title" class="h3 mb-3">{{ $editing ? 'Edit closure' : 'New closure' }}</h2>
                    @if ($editing)
                        <p class="mb-3 text-body-secondary">{{ $editing->facility->name }} · {{ $editing->unit?->name ?? 'All units' }}</p>
                    @else
                        <x-facility-picker class="mb-3" id="closure-facility" :facilities="$facilities" :selected="old('facility_id')" :error="$errors->first('facility_id')" />

                        <fieldset class="mb-3">
                            <legend class="form-label float-none">Units</legend>
                            <div class="form-check">
                                <input id="closure-all-units" type="radio" class="form-check-input" name="unit_scope" value="all" @checked(old('unit_scope', 'all') === 'all')>
                                <label for="closure-all-units" class="form-check-label">Whole facility (all units)</label>
                            </div>
                            <div class="form-check">
                                <input id="closure-selected-units" type="radio" class="form-check-input" name="unit_scope" value="selected" @checked(old('unit_scope') === 'selected')>
                                <label for="closure-selected-units" class="form-check-label">Select units</label>
                            </div>

                            <div id="closure-unit-options" class="border rounded p-3 mt-2 overflow-auto" style="max-height: 12rem" hidden>
                                @foreach ($facilities as $facility)
                                    @foreach ($facility->units as $unit)
                                        <div class="form-check" data-facility="{{ $facility->id }}" hidden>
                                            <input id="closure-unit-{{ $unit->id }}" type="checkbox" class="form-check-input" name="unit_ids[]" value="{{ $unit->id }}" @checked(in_array($unit->id, (array) old('unit_ids', []))) disabled>
                                            <label for="closure-unit-{{ $unit->id }}" class="form-check-label">{{ $unit->name }}</label>
                                        </div>
                                    @endforeach
                                @endforeach
                                <p id="closure-no-units" class="small text-body-secondary mb-0" role="status" hidden></p>
                            </div>
                            @if ($errors->has('unit_ids') || $errors->has('unit_ids.*'))
                                <p class="small text-danger mb-0 mt-2" data-closure-unit-error>{{ $errors->first('unit_ids') ?: $errors->first('unit_ids.*') }}</p>
                            @endif
                        </fieldset>
                    @endif

                    <div class="row g-3 mb-3">
                        @foreach (['starts_at' => 'Start', 'ends_at' => 'End'] as $field => $label)
                            <div class="col-sm-6 col-xxl-12">
                                <label for="closure-{{ $field }}" class="form-label">{{ $label }}</label>
                                <input type="datetime-local" id="closure-{{ $field }}" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror" value="{{ old($field, $editing?->{$field}->format('Y-m-d\TH:i')) }}" @unless ($editing) min="{{ $now->copy()->startOfDay()->format('Y-m-d\TH:i') }}" @endunless required @error($field) aria-invalid="true" aria-describedby="closure-{{ $field }}-error" @enderror>
                                @error($field)
                                    <div id="closure-{{ $field }}-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    <label for="closure-reason" class="form-label">Reason shown on the booking grid</label>
                    <textarea id="closure-reason" name="reason" class="form-control @error('reason') is-invalid @enderror" rows="3" maxlength="255" required @error('reason') aria-invalid="true" aria-describedby="closure-reason-error" @enderror>{{ old('reason', $editing?->reason) }}</textarea>
                    @error('reason')
                        <div id="closure-reason-error" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 px-4 py-3">
                    @if ($editing)
                        <a href="{{ route('facility.admin.closures', $viewParams) }}" class="btn btn-secondary">Cancel</a>
                    @else
                        <button type="button" id="closure-clear" class="btn btn-secondary">Clear</button>
                    @endif
                    <button type="submit" class="btn btn-primary">Save closure</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const closureSearch = document.getElementById('closure-search');
        const buildingFilter = document.getElementById('closure-filter').closest('.form-dropdown');
        const closureRows = [...document.querySelectorAll('#closure-rows tr[data-building]')];
        const searchableRows = closureRows.map((row) => ({
            row,
            text: [...row.cells].slice(0, 4).map((cell) => cell.textContent.trim()).join(' ').toLowerCase(),
        }));

        function filterClosures() {
            const building = buildingFilter.querySelector('input').value;
            const terms = closureSearch.value.trim().toLowerCase().split(/\s+/);
            let hasMatch = false;

            for (const { row, text } of searchableRows) {
                const matches = (!building || row.dataset.building === building) && terms.every((term) => text.includes(term));
                row.hidden = !matches;
                hasMatch ||= matches;
            }

            document.getElementById('closure-empty').hidden = hasMatch;
        }

        closureSearch.addEventListener('input', filterClosures);
        buildingFilter.addEventListener('click', filterClosures);
        filterClosures();

        const facilitySearch = document.getElementById('closure-facility');
        if (facilitySearch) {
            const form = facilitySearch.form;
            const facilityId = form.elements.facility_id;
            const selectedUnits = document.getElementById('closure-selected-units');
            const unitOptions = document.getElementById('closure-unit-options');
            const unitRows = [...unitOptions.querySelectorAll('[data-facility]')];
            const noUnits = document.getElementById('closure-no-units');

            function updateUnits() {
                unitOptions.hidden = !selectedUnits.checked;
                let hasUnits = false;
                for (const row of unitRows) {
                    const belongsToFacility = row.dataset.facility === facilityId.value;
                    const checkbox = row.querySelector('input');
                    hasUnits ||= belongsToFacility;
                    row.hidden = !belongsToFacility;
                    checkbox.disabled = !selectedUnits.checked || !belongsToFacility;
                    if (!belongsToFacility) checkbox.checked = false;
                }

                noUnits.hidden = hasUnits;
                noUnits.textContent = facilityId.value ? 'This facility has no units.' : 'Choose a facility to see its units.';
            }

            facilityId.addEventListener('change', updateUnits);

            for (const scope of form.elements.unit_scope) scope.addEventListener('change', updateUnits);
            document.getElementById('closure-clear').addEventListener('click', () => {
                facilitySearch.value = '';
                form.elements.unit_scope.value = 'all';
                form.elements.starts_at.value = '';
                form.elements.ends_at.value = '';
                form.elements.reason.value = '';

                for (const field of form.querySelectorAll('.is-invalid')) {
                    field.classList.remove('is-invalid');
                    field.removeAttribute('aria-invalid');
                    field.removeAttribute('aria-describedby');
                }
                form.querySelector('[data-closure-unit-error]')?.setAttribute('hidden', '');
                facilitySearch.dispatchEvent(new Event('input'));
                facilitySearch.focus();
            });
            updateUnits();
        }
    </script>
@endpush
