{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
@extends('layouts.admin')

@section('title', 'Event request history')

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Event request history</h1>
            <p class="text-body-secondary mb-0">Approved, rejected and cancelled requests. Pending ones stay on the event requests page.</p>
        </div>
        <a href="{{ route('booking.admin.event-approval') }}" class="btn btn-secondary">Pending requests</a>
    </header>

    <form class="row g-2 align-items-end mb-4" action="{{ route('booking.admin.event-history') }}" method="get" role="search">
        <div class="col-md-6">
            <label for="history-search" class="form-label">Search</label>
            <input type="search" id="history-search" name="q" maxlength="100" class="form-control @error('q') is-invalid @enderror" value="{{ $filters['q'] ?? '' }}" placeholder="Purpose, member name or email, facility"
                   @error('q') aria-describedby="history-search-error" @enderror>
            @error('q')
                <div id="history-search-error" class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-md-3">
            <label for="history-status" class="form-label">Status</label>
            <select id="history-status" name="status" class="form-select @error('status') is-invalid @enderror"
                    @error('status') aria-describedby="history-status-error" @enderror>
                <option value="">All</option>
                <option value="approved" @selected(($filters['status'] ?? '') === 'approved')>Approved</option>
                <option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>Rejected</option>
                <option value="cancelled" @selected(($filters['status'] ?? '') === 'cancelled')>Cancelled or expired</option>
            </select>
            @error('status')
                <div id="history-status-error" class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Apply</button>
            <a href="{{ route('booking.admin.event-history') }}" class="btn btn-secondary">Clear</a>
        </div>
    </form>

    <section class="card" aria-labelledby="history-title">
        <div class="card-body">
            <h2 id="history-title" class="h3 mb-2">Decided requests · {{ $events->total() }}</h2>
            @if ($events->isEmpty())
                <p class="text-body-secondary mb-0">
                    @if (! empty($filters['q']) || ! empty($filters['status']))
                        No requests match this search or status. Try another word or pick All.
                    @else
                        No approved, rejected or cancelled event requests yet.
                    @endif
                </p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col" class="text-body-secondary">Request</th>
                                <th scope="col" class="text-body-secondary d-none d-md-table-cell">Member</th>
                                <th scope="col" class="text-body-secondary d-none d-md-table-cell">Venue</th>
                                <th scope="col" class="text-body-secondary text-end">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($events as $event)
                                <tr>
                                    <td>
                                        <a href="{{ route('booking.admin.event-history.show', ['booking' => $event->id]) }}" class="fw-medium">{{ $event->purpose }}</a>
                                        <span class="d-block small text-body-secondary">
                                            <span class="font-monospace text-nowrap">EV-{{ str_pad($event->id, 5, '0', STR_PAD_LEFT) }}</span>
                                            · {{ $event->starts_at->format('D j M Y') }}
                                            <span class="d-md-none">· {{ $event->member->user->name }} · {{ $event->unit->facility->name }}</span>
                                        </span>
                                    </td>
                                    <td class="d-none d-md-table-cell">
                                        {{ $event->member->user->name }}
                                        <span class="d-block small text-body-secondary">{{ $event->member->user->email }}</span>
                                    </td>
                                    <td class="text-nowrap d-none d-md-table-cell">{{ $event->unit->facility->name }} {{ $event->unit->name }}</td>
                                    <td class="text-end">
                                        @if ($event->status === 'cancelled' && ! $event->approved_by && $event->reject_reason)
                                            <x-status-badge type="failed" label="Rejected" />
                                        @elseif ($event->status === 'cancelled')
                                            <x-status-badge type="cancelled" />
                                        @else
                                            <x-event-badge :event="$event" />
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($events->hasPages())
                <nav class="d-flex align-items-center gap-2 mt-3" aria-label="History pages">
                    <span class="small text-body-secondary me-auto">{{ $events->firstItem() }}–{{ $events->lastItem() }} of {{ $events->total() }}</span>
                    @if ($events->onFirstPage()) <span class="btn btn-secondary btn-sm disabled">Previous</span>
                    @else <a href="{{ $events->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a> @endif
                    @if ($events->hasMorePages()) <a href="{{ $events->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
                    @else <span class="btn btn-secondary btn-sm disabled">Next</span> @endif
                </nav>
            @endif
        </div>
    </section>
@endsection
