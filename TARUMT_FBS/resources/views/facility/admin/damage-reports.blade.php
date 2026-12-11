{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@extends('layouts.admin')

@section('title', 'Damage reports')

@php
    $badges = \App\Models\DamageReport::BADGES;
    $filters = ['' => 'All', 'open' => 'Pending', 'assigned' => 'Under repair', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed'];
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Damage reports</h1>
        <p class="text-body-secondary mb-0">{{ $counts['open'] ?? 0 }} pending · {{ $counts['assigned'] ?? 0 }} under repair · {{ $counts['resolved'] ?? 0 }} resolved. Confirmed reports create unit closures.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-xl-5">
            <section class="card h-100" aria-labelledby="queue-title">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h2 id="queue-title" class="h3 mb-0">Queue</h2>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($filters as $value => $text)
                                <a href="{{ route('facility.admin.damage-reports', $value ? ['status' => $value] : []) }}" class="btn btn-sm chip {{ $status === ($value ?: null) ? 'active' : '' }}"
                                   @if ($status === ($value ?: null)) aria-current="true" @endif>{{ $text }}</a>
                            @endforeach
                        </div>
                    </div>
                    @forelse ($reports as $report)
                        @php $active = $report->id === $selected->id; @endphp
                        <a href="{{ route('facility.admin.damage-reports', ['status' => $status, 'report' => $report->id, 'page' => $reports->currentPage()]) }}"
                           class="d-flex align-items-center gap-3 p-3 text-body text-decoration-none {{ $active ? 'border border-primary rounded-4 bg-body-secondary' : ($loop->last ? '' : 'border-bottom') }}"
                           @if ($active) aria-current="true" @endif>
                            <span class="flex-grow-1">
                                <span class="d-block fw-medium">{{ $report->unit->facility->name }} · {{ $report->unit->name }}</span>
                                <span class="d-block small text-body-secondary">{{ $report->description }}</span>
                                <span class="d-block small text-body-secondary"><span class="font-monospace">{{ $report->code() }}</span> · {{ $report->reporter->user->name }} · {{ $report->created_at->diffForHumans(null, true) }}</span>
                            </span>
                            <x-status-badge :type="$badges[$report->status][0]" :label="$badges[$report->status][1]" />
                        </a>
                    @empty
                        <p class="text-body-secondary mb-0">No reports here.</p>
                    @endforelse
                    @include('facility.partials.pager', ['items' => $reports, 'label' => 'Report pages'])
                </div>
            </section>
        </div>

        <div class="col-xl-7">
            @if ($selected)
                <form class="card h-100" method="post" action="{{ $selected->status === 'assigned' ? route('facility.admin.damage-reports.maintenance', $selected) : route('facility.admin.damage-reports.assign', $selected) }}" aria-labelledby="report-title" data-focus-error>
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <p class="small text-body-secondary mb-1"><span class="font-monospace">{{ $selected->code() }}</span> · reported {{ $selected->created_at->diffForHumans() }}</p>
                        <h2 id="report-title" class="h3 mb-3">{{ $selected->unit->facility->name }} · {{ $selected->unit->name }}</h2>
                        <p class="mb-4">{{ $selected->description }}</p>

                        @if ($selected->photo)
                            <div class="d-flex flex-wrap gap-3 mb-4">
                                <x-facility-photo-thumbnail
                                    :src="route('facility.admin.damage-reports.photo', $selected)"
                                    :alt="'Damage photo for ' . $selected->unit->name"
                                    image-class="m2-file object-fit-cover rounded-2 bg-body-secondary" />
                            </div>
                        @endif

                        <dl class="row g-0 mb-4">
                            <dt class="col-5 col-sm-4 fw-normal text-body-secondary py-2 border-bottom">Reported by</dt>
                            <dd class="col-7 col-sm-8 mb-0 py-2 border-bottom">{{ $selected->reporter->user->name }}</dd>
                            <dt class="col-5 col-sm-4 fw-normal text-body-secondary py-2 border-bottom">Status</dt>
                            <dd class="col-7 col-sm-8 mb-0 py-2 border-bottom">{{ $badges[$selected->status][1] }}</dd>
                            <dt class="col-5 col-sm-4 fw-normal text-body-secondary py-2">Assigned to</dt>
                            <dd class="col-7 col-sm-8 mb-0 py-2">{{ $selected->assignee?->user->name ?? 'Nobody yet' }}</dd>
                        </dl>

                        @if ($selected->status === 'open')
                            <div class="col-md-8">
                                <x-dropdown label="Assign repair to" name="assigned_to" id="assign" :options="$adminOptions" :selected="old('assigned_to', $selected->assigned_to)"
                                            placeholder="Pick an admin" :error="$errors->first('assigned_to')" />
                            </div>
                        @endif

                        @if (in_array($selected->status, ['open', 'assigned'], true))
                            <section class="mt-4" aria-labelledby="maintenance-window-title">
                                <h3 id="maintenance-window-title" class="h5 mb-1">Maintenance window</h3>
                                <p class="small text-body-secondary mb-3">Choose when the unit will be under repair. New bookings are blocked during this range. Overlapping upcoming bookings will be cancelled when you save. Any paid amount will be sent for refund or queued for refund review if automatic processing is unavailable, and affected users will be notified.</p>
                                @if ($olderMaintenanceWindows)
                                    <p class="small text-warning-emphasis">This report has older booking-specific closures. Saving a range here replaces them with one maintenance closure.</p>
                                @endif
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="maintenance-start" class="form-label">Starts</label>
                                        <input type="datetime-local" id="maintenance-start" name="maintenance_starts_at" class="form-control @error('maintenance_starts_at') is-invalid @enderror"
                                               value="{{ old('maintenance_starts_at', $maintenanceWindow?->starts_at?->format('Y-m-d\\TH:i')) }}" required
                                               @error('maintenance_starts_at') aria-invalid="true" aria-describedby="maintenance-start-error" @enderror>
                                        @error('maintenance_starts_at')
                                            <div id="maintenance-start-error" class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="maintenance-end" class="form-label">Ends</label>
                                        <input type="datetime-local" id="maintenance-end" name="maintenance_ends_at" class="form-control @error('maintenance_ends_at') is-invalid @enderror"
                                               value="{{ old('maintenance_ends_at', $maintenanceWindow?->ends_at?->format('Y-m-d\\TH:i')) }}" required
                                               @error('maintenance_ends_at') aria-invalid="true" aria-describedby="maintenance-end-error" @enderror>
                                        @error('maintenance_ends_at')
                                            <div id="maintenance-end-error" class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="alert alert-warning mt-3 mb-0 d-none" role="status" aria-live="polite" data-maintenance-conflicts
                                     data-url="{{ route('facility.admin.damage-reports.conflicts', $selected) }}">
                                    <strong>Bookings overlap this maintenance window.</strong>
                                    <span class="d-block small mt-1" data-maintenance-conflict-note>Overlapping upcoming bookings will be cancelled when you save. Any paid amount will be refunded or queued for refund review.</span>
                                    <ul class="mb-0 mt-2" data-maintenance-booking-list></ul>
                                </div>
                                <div class="alert alert-success mt-3 mb-0 d-none" role="status" aria-live="polite" data-maintenance-no-conflicts>No existing bookings overlap this maintenance window.</div>
                                <div class="small text-danger mt-2 d-none" role="alert" data-maintenance-error></div>
                            </section>
                        @endif
                    </div>
                    @if (in_array($selected->status, ['open', 'assigned']))
                        <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                            @if ($selected->status === 'open')
                                <button type="submit" class="btn btn-primary" aria-label="Assign repair and schedule maintenance" data-maintenance-submit>Assign &amp; schedule maintenance</button>
                                <button type="button" class="btn btn-secondary" disabled>Mark resolved</button>
                                <button type="submit" class="btn btn-secondary" formaction="{{ route('facility.admin.damage-reports.dismiss', $selected) }}" formnovalidate>Dismiss report</button>
                            @else
                                <button type="submit" class="btn btn-primary" data-maintenance-submit>Save maintenance window</button>
                                <button type="submit" class="btn btn-primary" formaction="{{ route('facility.admin.damage-reports.resolve', $selected) }}" formnovalidate>Mark resolved</button>
                            @endif
                        </div>
                    @endif
                </form>
            @else
                <p class="text-body-secondary">Pick a report from the queue.</p>
            @endif
        </div>
    </div>
    <x-facility-photo-viewer />
@endsection

@push('scripts')
    <script>
        (() => {
            const preview = document.querySelector('[data-maintenance-conflicts]');
            const empty = document.querySelector('[data-maintenance-no-conflicts]');
            const error = document.querySelector('[data-maintenance-error]');
            const list = document.querySelector('[data-maintenance-booking-list]');
            const start = document.querySelector('#maintenance-start');
            const end = document.querySelector('#maintenance-end');
            const submit = document.querySelector('[data-maintenance-submit]');

            if (!preview || !start || !end || !list) return;

            let timer;
            let controller;
            const hideResults = () => {
                preview.classList.add('d-none');
                empty?.classList.add('d-none');
                error?.classList.add('d-none');
                list.replaceChildren();
                if (submit) submit.disabled = false;
            };

            const refresh = async () => {
                clearTimeout(timer);
                controller?.abort();
                hideResults();

                if (!start.value || !end.value || new Date(end.value) <= new Date(start.value)) return;

                controller = new AbortController();
                const params = new URLSearchParams({
                    maintenance_starts_at: start.value,
                    maintenance_ends_at: end.value,
                });

                try {
                    const response = await fetch(`${preview.dataset.url}?${params}`, {
                        headers: { 'Accept': 'application/json' },
                        signal: controller.signal,
                    });
                    const data = await response.json();

                    if (!response.ok) throw new Error(data.message || 'Could not check booking conflicts.');

                    if (data.bookings.length === 0) {
                        empty?.classList.remove('d-none');
                        return;
                    }

                    for (const booking of data.bookings) {
                        const item = document.createElement('li');
                        const state = booking.checkedIn
                            ? 'Already checked in — closure cannot overlap this booking'
                            : booking.inProgress
                                ? 'In progress — choose a later start'
                                : booking.status;
                        item.textContent = `${booking.code} · ${booking.startsAt}–${booking.endsAt} · ${state}`;
                        list.append(item);
                    }
                    const hasCheckedIn = data.bookings.some((booking) => booking.checkedIn);
                    const hasInProgress = data.bookings.some((booking) => booking.inProgress && !booking.checkedIn);
                    if (submit) submit.disabled = hasCheckedIn || hasInProgress;
                    preview.querySelector('[data-maintenance-conflict-note]').textContent = hasCheckedIn
                        ? 'A booking has already checked in. Choose a time range that does not overlap it.'
                        : hasInProgress
                            ? 'A booking is already in progress. Choose a maintenance start after it ends before saving.'
                            : 'Overlapping upcoming bookings will be cancelled when you save. Any paid amount will be refunded or queued for refund review.';
                    preview.classList.remove('d-none');
                } catch (exception) {
                    if (exception.name === 'AbortError') return;
                    error.textContent = exception.message;
                    error.classList.remove('d-none');
                }
            };

            for (const input of [start, end]) {
                input.addEventListener('input', () => {
                    clearTimeout(timer);
                    timer = setTimeout(refresh, 300);
                });
                input.addEventListener('change', refresh);
            }

            if (start.value && end.value) refresh();
        })();
    </script>
@endpush
