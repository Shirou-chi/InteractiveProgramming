{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
@extends('layouts.member')

@section('title', 'Booking paused')

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Booking paused</h1>
            @if ($ban->ends_at)
                <p class="text-body-secondary mb-0">You can book again from {{ $ban->ends_at->format('D j M, H:i') }}.</p>
            @else
                <p class="text-body-secondary mb-0">This ban has no end date. Appeal it to book again.</p>
            @endif
        </div>
        <a href="{{ route('member.penalty') }}" class="btn btn-primary">Appeal this ban</a>
    </header>

    <div class="row g-4 g-xl-5">
        <div class="col-lg-6">
            <section class="alert alert-danger rounded-4 h-100 p-4 mb-0" aria-labelledby="ban-title">
                <h2 id="ban-title" class="d-flex align-items-baseline gap-2 text-danger mb-3">
                    @if ($daysLeft === null)
                        No end date
                    @else
                        <span class="font-heading display-4 fw-bold lh-1">{{ $daysLeft }}</span> {{ Str::plural('day', $daysLeft) }} left
                    @endif
                </h2>
                <p class="text-body mb-3">{{ $ban->reason }}. You can still look at times and keep your other bookings.</p>
                <a href="{{ route('member.penalty') }}" class="btn btn-secondary">See penalty</a>
            </section>
        </div>

        @if ($facility)
            <div class="col-lg-6">
                <section class="card h-100" aria-labelledby="view-title">
                    <div class="card-body">
                        <h2 id="view-title" class="h3 mb-1">{{ $facility->name }}</h2>
                        <p class="text-body-secondary mb-3">Next open hour: {{ $nextHour->format('D j M') }} · <span class="font-monospace">{{ $nextHour->format('H:i') }}</span> · view only</p>
                        <div class="row row-cols-2 row-cols-sm-3 g-2 opacity-75">
                            @foreach ($courts as $court)
                                <div class="col">
                                    <x-slot-cell :state="$court['state']" :time="$court['unit']->name" :label="$court['label']" disabled />
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="card-footer small text-body-secondary px-4 py-3">
                        @if ($ban->ends_at)
                            <i class="bi bi-lock me-1" aria-hidden="true"></i> Booking unlocks automatically on {{ $ban->ends_at->format('D j M') }}.
                        @else
                            <i class="bi bi-lock me-1" aria-hidden="true"></i> Booking stays locked until an admin lifts the ban.
                        @endif
                    </div>
                </section>
            </div>
        @endif
    </div>
@endsection
