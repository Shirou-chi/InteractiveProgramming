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
                <form class="card h-100" method="post" action="{{ route('facility.admin.damage-reports.assign', $selected) }}" aria-labelledby="report-title" data-focus-error>
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <p class="small text-body-secondary mb-1"><span class="font-monospace">{{ $selected->code() }}</span> · reported {{ $selected->created_at->diffForHumans() }}</p>
                        <h2 id="report-title" class="h3 mb-3">{{ $selected->unit->facility->name }} · {{ $selected->unit->name }}</h2>
                        <p class="mb-4">{{ $selected->description }}</p>

                        @if ($selected->photo)
                            <div class="d-flex flex-wrap gap-3 mb-4">
                                <a href="{{ route('facility.admin.damage-reports.photo', $selected) }}" target="_blank" rel="noopener" class="d-inline-block rounded-2">
                                    <img src="{{ route('facility.admin.damage-reports.photo', $selected) }}" alt="Photo of the damage, opens full size in a new tab" class="m2-file object-fit-cover rounded-2 bg-body-secondary">
                                </a>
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

                        @if ($selected->status === 'open' && $affectedBookings->isNotEmpty())
                            <div class="alert alert-warning" role="alert">
                                <strong>{{ $affectedBookings->count() }} upcoming booking(s) use this unit.</strong>
                                Move or cancel them before confirming damage.
                                <ul class="mb-0 mt-2">
                                    @foreach ($affectedBookings as $booking)
                                        <li>Booking #{{ $booking->id }} · {{ $booking->starts_at->format('d M Y, H:i') }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($selected->status === 'open')
                            <div class="col-md-8">
                                <x-dropdown label="Assign repair to" name="assigned_to" id="assign" :options="$adminOptions" :selected="old('assigned_to', $selected->assigned_to)"
                                            placeholder="Pick an admin" :error="$errors->first('assigned_to')" />
                            </div>
                        @endif
                    </div>
                    @if (in_array($selected->status, ['open', 'assigned']))
                        <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                            @if ($selected->status === 'open')
                                <button type="submit" class="btn btn-primary" aria-label="Assign repair" @disabled($affectedBookings->isNotEmpty())>Assign</button>
                                <button type="button" class="btn btn-secondary" disabled>Mark resolved</button>
                                <button type="submit" class="btn btn-secondary" formaction="{{ route('facility.admin.damage-reports.dismiss', $selected) }}" formnovalidate>Dismiss report</button>
                            @else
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
@endsection
