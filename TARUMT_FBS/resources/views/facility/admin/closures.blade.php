{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@extends('layouts.admin')

@section('title', 'Closures')

@php
    $unitFacilities = $facilities->flatMap(fn ($facility) => $facility->units->mapWithKeys(fn ($unit) => [$unit->id => $facility->id]));
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Closures</h1>
        <p class="text-body-secondary mb-0">Members see your reason on the grid instead of "Fully booked".</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-xl-7">
            <section class="card h-100" aria-labelledby="list-title">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                        <h2 id="list-title" class="h3 mb-0">{{ $view === 'past' ? 'Closure history' : 'Scheduled closures' }} <span class="text-body-secondary fw-normal">· {{ $closures->total() }} {{ $view === 'past' ? 'past' : 'upcoming' }}</span></h2>
                        <nav class="nav nav-pills" aria-label="Closure history filter">
                            <a class="nav-link {{ $view === 'upcoming' ? 'active' : '' }}" href="{{ route('facility.admin.closures') }}" @if ($view === 'upcoming') aria-current="page" @endif>Upcoming</a>
                            <a class="nav-link {{ $view === 'past' ? 'active' : '' }}" href="{{ route('facility.admin.closures', ['view' => 'past']) }}" @if ($view === 'past') aria-current="page" @endif>Past</a>
                        </nav>
                    </div>

                    <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th scope="col">Venue and unit</th><th scope="col">Start</th><th scope="col">End</th><th scope="col">Reason</th><th scope="col" class="text-end">Actions</th></tr></thead>
                        <tbody>
                        @forelse ($closures as $closure)
                            <tr>
                                <th scope="row" class="fw-medium">{{ $closure->facility->name }} · {{ $closure->unit?->name ?? 'All units' }}<span class="d-block small text-body-secondary fw-normal">{{ $closure->facility->building }}</span></th>
                                <td class="text-nowrap">{{ $closure->starts_at->format('d M Y, H:i') }}</td>
                                <td class="text-nowrap">{{ $closure->ends_at->format('d M Y, H:i') }}</td>
                                <td>
                                    {{ $closure->reason }}
                                    @if ($closure->damage_report_id)
                                        <span class="d-block small text-body-secondary">Managed by {{ $closure->damageReport?->code() ?? 'damage report' }}</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($closure->damage_report_id)
                                        <span class="small text-body-secondary">Repair-managed</span>
                                    @elseif ($view === 'past')
                                        <a class="btn btn-sm btn-secondary" href="{{ route('facility.admin.closures', ['view' => 'past', 'edit' => $closure->id]) }}">Edit</a>
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal" data-bs-target="#reopen-closure-modal"
                                                data-reopen-url="{{ route('facility.admin.closures.destroy', $closure) }}"
                                                data-reopen-unit="{{ $closure->facility->name }} · {{ $closure->unit?->name ?? 'All units' }}"
                                                data-reopen-venue="{{ $closure->facility->building }}"
                                                data-reopen-start="{{ $closure->starts_at->format('d M Y, H:i') }}"
                                                data-reopen-end="{{ $closure->ends_at->format('d M Y, H:i') }}"
                                                data-reopen-reason="{{ $closure->reason }}">Reopen now</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-body-secondary">{{ $view === 'past' ? 'No past closures.' : 'No upcoming closures.' }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                    </div>
                    @include('facility.partials.pager', ['items' => $closures, 'label' => 'Closure pages'])
                </div>
            </section>
        </div>

        <div class="col-xl-5">
            @if ($editing)
            <form class="card h-100" method="post" action="{{ route('facility.admin.closures.update', $editing) }}" aria-labelledby="new-title" data-focus-error>
                @csrf @method('PUT')
                <div class="card-body">
                    <h2 id="new-title" class="h3 mb-3">Edit closure</h2>
                    <p class="small text-body-secondary">{{ $editing->facility->name }} · {{ $editing->unit?->name ?? 'All units' }} · {{ $editing->facility->building }}</p>
                    <label for="closure-from" class="form-label">Start</label>
                    <input type="datetime-local" id="closure-from" name="starts_at" class="form-control mb-3" value="{{ old('starts_at', $editing->starts_at->format('Y-m-d\TH:i')) }}">
                    <label for="closure-to" class="form-label">End</label>
                    <input type="datetime-local" id="closure-to" name="ends_at" class="form-control mb-3" value="{{ old('ends_at', $editing->ends_at->format('Y-m-d\TH:i')) }}">
                    <label for="closure-reason" class="form-label">Notes</label>
                    <input id="closure-reason" name="reason" class="form-control" value="{{ old('reason', $editing->reason) }}" maxlength="255">
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 px-4 py-3">
                    <a href="{{ route('facility.admin.closures', ['view' => 'past']) }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save changes</button>
                </div>
            </form>
            @else
            <form class="card h-100" method="post" action="{{ route('facility.admin.closures.store') }}" aria-labelledby="new-title" data-focus-error>
                @csrf
                <div class="card-body">
                    <h2 id="new-title" class="h3 mb-3">New closure</h2>
                    <div class="row g-3 mb-3">
                        <div class="col-12">
                            <x-facility-picker label="Venue" name="facility_id" id="closure-facility" :facilities="$facilities" :selected="old('facility_id')" :error="$errors->first('facility_id')" />
                        </div>
                        <div class="col-12">
                            <label for="closure-unit-scope" class="form-label">Units to close</label>
                            <select id="closure-unit-scope" name="unit_scope" class="form-select">
                                <option value="all" @selected(old('unit_scope', 'all') === 'all')>All units in this facility</option>
                                <option value="selected" @selected(old('unit_scope') === 'selected')>Choose specific units</option>
                            </select>
                            <select id="closure-unit-ids" name="unit_ids[]" class="form-select mt-2" multiple size="5" data-closure-unit-picker>
                                @foreach ($facilities as $facility)
                                    @foreach ($facility->units as $unit)
                                        <option value="{{ $unit->id }}" data-facility="{{ $facility->id }}" @selected(in_array($unit->id, old('unit_ids', [])))>{{ $facility->name }} · {{ $unit->name }}</option>
                                    @endforeach
                                @endforeach
                            </select>
                            <small class="form-text">When a whole facility is selected, a closure is created for each of its units.</small>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-12 col-xxl-6">
                            <label for="closure-from" class="form-label">Start</label>
                            <input type="datetime-local" id="closure-from" name="starts_at" class="form-control @error('starts_at') is-invalid @enderror" value="{{ old('starts_at') }}" @error('starts_at') aria-invalid="true" aria-describedby="closure-from-error" @enderror>
                            @error('starts_at')
                                <div id="closure-from-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-sm-6 col-xl-12 col-xxl-6">
                            <label for="closure-to" class="form-label">End</label>
                            <input type="datetime-local" id="closure-to" name="ends_at" class="form-control @error('ends_at') is-invalid @enderror" value="{{ old('ends_at') }}" @error('ends_at') aria-invalid="true" aria-describedby="closure-to-error" @enderror>
                            @error('ends_at')
                                <div id="closure-to-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="closure-reason" class="form-label">Reason members see</label>
                        <input id="closure-reason" name="reason" class="form-control @error('reason') is-invalid @enderror" value="{{ old('reason') }}" maxlength="255" placeholder="e.g. Pool maintenance: water treatment" @error('reason') aria-invalid="true" aria-describedby="closure-reason-error" @enderror>
                        @error('reason')
                            <div id="closure-reason-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-primary">Add closure</button>
                </div>
            </form>
            @endif
        </div>
    </div>

    <div class="modal fade" id="reopen-closure-modal" tabindex="-1" aria-labelledby="reopen-closure-title" aria-describedby="reopen-closure-description" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="reopen-closure-form" method="post">
                    @csrf @method('DELETE')
                    <div class="modal-header">
                        <h2 id="reopen-closure-title" class="modal-title fs-4">Reopen this unit?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p id="reopen-closure-description">This removes the selected closure. These slots can be booked again if no other restrictions apply. Cancelled bookings will not be restored.</p>
                        <dl class="row mb-0">
                            <dt class="col-sm-4">Facility / unit</dt><dd class="col-sm-8" data-reopen-detail="unit"></dd>
                            <dt class="col-sm-4">Venue</dt><dd class="col-sm-8" data-reopen-detail="venue"></dd>
                            <dt class="col-sm-4">Start</dt><dd class="col-sm-8" data-reopen-detail="start"></dd>
                            <dt class="col-sm-4">End</dt><dd class="col-sm-8" data-reopen-detail="end"></dd>
                            <dt class="col-sm-4">Reason</dt><dd class="col-sm-8 text-break" data-reopen-detail="reason"></dd>
                        </dl>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep closure</button>
                        <button type="submit" class="btn btn-primary" data-reopen-confirm disabled>Confirm reopen</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const reopenModal = document.querySelector('#reopen-closure-modal');
        const reopenForm = document.querySelector('#reopen-closure-form');
        const reopenConfirm = reopenModal?.querySelector('[data-reopen-confirm]');
        reopenModal?.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger?.dataset.reopenUrl) return;
            reopenForm.action = trigger.dataset.reopenUrl;
            for (const field of ['unit', 'venue', 'start', 'end', 'reason']) {
                const key = 'reopen' + field[0].toUpperCase() + field.slice(1);
                reopenModal.querySelector('[data-reopen-detail="' + field + '"]').textContent = trigger.dataset[key] || '—';
            }
            reopenConfirm.disabled = false;
        });
        reopenModal?.addEventListener('hidden.bs.modal', () => {
            reopenForm.removeAttribute('action');
            reopenConfirm.disabled = true;
        });

        const facilityInput = document.querySelector('#closure-facility');
        const unitScope = document.querySelector('#closure-unit-scope');
        const unitPicker = document.querySelector('[data-closure-unit-picker]');
        const refreshClosureUnits = () => {
            if (!facilityInput || !unitScope || !unitPicker) return;
            const selectedFacility = facilityInput.closest('[data-facility-picker]')?.querySelector('input[type="hidden"]')?.value;
            unitPicker.classList.toggle('d-none', unitScope.value !== 'selected');
            for (const option of unitPicker.options) {
                option.hidden = Boolean(selectedFacility) && option.dataset.facility !== selectedFacility;
                if (option.hidden) option.selected = false;
            }
        };
        facilityInput?.addEventListener('input', refreshClosureUnits);
        facilityInput?.addEventListener('change', refreshClosureUnits);
        unitScope?.addEventListener('change', refreshClosureUnits);
        refreshClosureUnits();
    </script>
@endpush
