{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
@extends('layouts.admin')

@section('title', 'Event approvals')

@php
    if ($picked) {
        $facts = [
            ['When', $picked->dateText() . ' · ' . $picked->starts_at->format('H:i') . '-' . $picked->ends_at->format('H:i')],
            ['Where', $picked->unit->facility->name . ' · ' . $picked->unit->name],
            ['Who', $picked->member->user->name . ' · ' . ucfirst($picked->booking_as)],
        ];
    }
@endphp

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Event requests</h1>
            <p class="text-body-secondary mb-0"><span data-pending-count>{{ $requests->total() }}</span> waiting for a decision. The member pays a 50% deposit after you approve.</p>
        </div>
        <a href="{{ route('booking.admin.event-history') }}" class="btn btn-secondary"><i class="bi bi-clock-history me-1" aria-hidden="true"></i>History</a>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @error('booking')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <div class="row g-4 g-xl-5">
        <div class="col-xl-4">
            <section class="card h-100" aria-labelledby="pending-title">
                <div class="card-body" data-live-pending="{{ route('booking.admin.event-pending', ['booking' => $picked?->id, 'page' => $requests->currentPage()], false) }}">
                    @include('booking.admin.partials.event-pending')
                </div>
            </section>
        </div>

        @if ($picked)
            <div class="col-xl-8">
                <section class="card h-100" aria-labelledby="request-title">
                    <div class="card-body">
                        <p class="font-monospace small text-body-secondary mb-1">EV-{{ str_pad($picked->id, 5, '0', STR_PAD_LEFT) }}</p>
                        <h2 id="request-title" class="h3 mb-3">{{ $picked->purpose }}</h2>

                        <dl class="row g-0 mb-3">
                            @foreach ($facts as $fact)
                                <dt class="col-4 col-sm-3 fw-normal text-body-secondary py-2 border-bottom">{{ $fact[0] }}</dt>
                                <dd class="col-8 col-sm-9 mb-0 py-2 border-bottom">{{ $fact[1] }}</dd>
                            @endforeach
                        </dl>

                        <form id="reject-form" action="{{ route('booking.admin.event-reject', ['booking' => $picked->id]) }}" method="post">
                            @csrf
                            <label for="reason" class="form-label">Reason (needed to reject)</label>
                            <input type="text" id="reason" name="reason" class="form-control @error('reason') is-invalid @enderror" maxlength="255" value="{{ old('reason') }}" @error('reason') aria-describedby="reason-error" autofocus @enderror>
                            @error('reason')
                                <div id="reason-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </form>
                    </div>
                    <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                        <form action="{{ route('booking.admin.event-approve', ['booking' => $picked->id]) }}" method="post">
                            @csrf
                            <button type="submit" class="btn btn-primary" data-busy-label="Approving…">Approve</button>
                        </form>
                        <button type="submit" form="reject-form" class="btn btn-secondary" data-busy-label="Rejecting…">Reject with reason</button>
                    </div>
                </section>
            </div>
        @endif
    </div>
@endsection
