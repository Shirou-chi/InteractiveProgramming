{{-- Author: TAR UMT FBS team (M1-M4) --}}
@extends('layouts.member')

@section('title', 'Home')

@php
    $next = $bookings->first();
@endphp

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">{{ now('Asia/Kuala_Lumpur')->hour < 12 ? 'Good morning' : (now('Asia/Kuala_Lumpur')->hour < 18 ? 'Good afternoon' : 'Good evening') }}, {{ auth()->user()?->name ?? 'Member' }}.</h1>
            @if ($next)
                <p class="text-body-secondary mb-0">Your next booking is on {{ $next->starts_at->format('D j M') }} at {{ $next->starts_at->format('H:i') }}.</p>
            @else
                <p class="text-body-secondary mb-0">You have no upcoming bookings.</p>
            @endif
        </div>
        <a href="{{ route('facility.browse') }}" class="btn btn-primary">Book a court</a>
    </header>

    <div class="row g-4 g-xl-5">
        <section class="col-lg-7 d-flex flex-column" aria-labelledby="next-up">
            <h2 id="next-up" class="h3 mb-3">Next up</h2>
            @if ($next && isset($unpaid[$next->id]))
                <div class="card flex-grow-1">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                            <span class="text-body-secondary small">{{ $next->unit->facility->name }} · {{ $next->unit->facility->building }}</span>
                            <x-status-badge type="pending" label="Not paid" />
                        </div>
                        <p class="h3 mb-1">{{ $next->unit->name }}, {{ $next->starts_at->format('D j M') }}</p>
                        <p class="text-body-secondary mb-3">{{ $next->starts_at->format('H:i') }}-{{ $next->ends_at->format('H:i') }}</p>
                        <p class="text-warning mb-4">Not paid. Pay by {{ $unpaid[$next->id]['by']->format('H:i') }} or the court is released.</p>
                        <div class="d-flex flex-wrap gap-2 mt-auto">
                            <a href="{{ $unpaid[$next->id]['url'] }}" class="btn btn-primary">Pay now</a>
                            <a href="{{ route('booking.manage', ['booking' => $next->id]) }}" class="btn btn-secondary">Reschedule or cancel</a>
                        </div>
                    </div>
                </div>
            @elseif ($next)
                <x-ticket :facility="$next->unit->facility->name" :venue="$next->unit->facility->building" :start="$next->starts_at->format('H:i')" :end="$next->ends_at->format('H:i')"
                          :court="Str::after($next->unit->name, 'Court ')" :check-in-by="$next->starts_at->copy()->addMinutes(15)->format('H:i')"
                          :code="'BK-' . str_pad($next->id, 5, '0', STR_PAD_LEFT)" :status="str_replace('_', '-', $next->status)" class="flex-grow-1">
                    <a href="{{ route('booking.show-ticket', ['booking' => $next->id]) }}" class="btn btn-secondary">Open ticket</a>
                    @if (in_array($next->status, ['pending', 'confirmed']) && $next->starts_at->isFuture())
                        <a href="{{ route('booking.manage', ['booking' => $next->id]) }}" class="btn btn-secondary">Reschedule or cancel</a>
                    @endif
                </x-ticket>
            @else
                <div class="card flex-grow-1">
                    <div class="card-body">
                        <p class="text-body-secondary mb-3">No upcoming bookings yet.</p>
                        <a href="{{ route('facility.browse') }}" class="btn btn-secondary">Find a court</a>
                    </div>
                </div>
            @endif
            @if ($bookings->count() > 1)
                <div class="card mt-4">
                    <ul class="list-group list-group-flush">
                        @foreach ($bookings->skip(1) as $booking)
                            <li class="list-group-item bg-transparent money-row py-3 px-4">
                                <span>
                                    <span class="d-block">{{ $booking->unit->facility->name }} {{ $booking->unit->name }}</span>
                                    <small class="text-body-secondary">{{ $booking->starts_at->format('D j M, H:i') }}-{{ $booking->ends_at->format('H:i') }}</small>
                                    @if (isset($unpaid[$booking->id]))
                                        <small class="d-block text-warning">Not paid. Pay by {{ $unpaid[$booking->id]['by']->format('H:i') }} or the court is released.</small>
                                    @endif
                                </span>
                                @if (isset($unpaid[$booking->id]))
                                    <a href="{{ $unpaid[$booking->id]['url'] }}" class="btn btn-primary btn-sm">Pay now</a>
                                @else
                                    <a href="{{ route('booking.show-ticket', ['booking' => $booking->id]) }}" class="btn btn-secondary btn-sm">Open ticket</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

        <div class="col-lg-5 card-stack">
            <section aria-labelledby="to-do">
                <div class="d-flex align-items-baseline justify-content-between gap-3 mb-3">
                    <h2 id="to-do" class="h3 mb-0">To do</h2>
                    <a href="{{ route('payment.history') }}" class="small">View payments</a>
                </div>
                <div class="d-flex flex-column gap-3">
                    @if ($ban)
                        <div class="card">
                            <div class="card-body d-flex align-items-center gap-3">
                                <i class="bi bi-slash-circle fs-4 text-danger" aria-hidden="true"></i>
                                <div class="flex-grow-1">
                                    <p class="fw-medium mb-0">You can't book right now</p>
                                    <p class="small text-body-secondary mb-0">Booking ban {{ $ban->ends_at ? 'until ' . $ban->ends_at->format('D j M, H:i') : 'with no end date' }}</p>
                                </div>
                                <a href="{{ route('member.penalty') }}" class="btn btn-secondary">View</a>
                            </div>
                        </div>
                    @endif

                    @foreach ($unpaid as $item)
                        @php
                            $unpaidBooking = $item['booking'];
                        @endphp
                        <div class="card">
                            <div class="card-body d-flex align-items-center gap-3">
                                <i class="bi bi-credit-card fs-4 text-warning" aria-hidden="true"></i>
                                <div class="flex-grow-1">
                                    <p class="fw-medium mb-0">Pay for {{ $unpaidBooking->unit->facility->name }} {{ $unpaidBooking->unit->name }}</p>
                                    <p class="small text-body-secondary mb-0">Not paid. Pay by {{ $item['by']->format('H:i') }} or the court is released.</p>
                                </div>
                                <a href="{{ $item['url'] }}" class="btn btn-secondary" aria-label="Pay for {{ $unpaidBooking->unit->facility->name }} {{ $unpaidBooking->unit->name }}">Pay</a>
                            </div>
                        </div>
                    @endforeach

                    @foreach ($shares as $share)
                        @php
                            $shareBooking = $share->payment->booking;
                        @endphp
                        <div class="card">
                            <div class="card-body d-flex align-items-center gap-3">
                                <i class="bi bi-credit-card fs-4 text-warning" aria-hidden="true"></i>
                                <div class="flex-grow-1">
                                    <p class="fw-medium mb-0">Pay your share: <span class="font-monospace">RM{{ number_format($share->amount, 2) }}</span></p>
                                    <p class="small text-body-secondary mb-0">
                                        {{ $shareBooking->unit->facility->name }} {{ $shareBooking->unit->name }}, split by {{ $shareBooking->member->user->name }}
                                        @if ($share->payment->due_at)
                                            · due {{ $share->payment->due_at->format('D H:i') }}
                                        @endif
                                    </p>
                                </div>
                                <a href="{{ route('payment.split-status', ['payment' => $share->payment_id]) }}" class="btn btn-secondary" aria-label="Pay your share, RM{{ number_format($share->amount, 2) }}">Pay</a>
                            </div>
                        </div>
                    @endforeach

                    @if (! $ban && $shares->isEmpty() && $unpaid === [])
                        <div class="card">
                            <div class="card-body">
                                <p class="text-body-secondary mb-0">Nothing to do right now.</p>
                            </div>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>

    @if ($facilities->isNotEmpty())
        <section class="d-none d-md-block mt-5" aria-labelledby="book-again">
            <h2 id="book-again" class="h3 mb-3">Facilities</h2>
            <div class="row row-cols-2 row-cols-xl-4 g-4">
                @foreach ($facilities as $facility)
                    <div class="col">
                        <a href="{{ route('facility.detail', $facility) }}" class="card h-100 text-body text-decoration-none overflow-hidden">
                            <span class="ratio ratio-16x9">
                                @if ($facility->photoUrl())
                                    <img src="{{ $facility->photoUrl() }}" alt="" class="object-fit-cover">
                                @else
                                    <span class="photo-tile-placeholder"></span>
                                @endif
                            </span>
                            <span class="card-body">
                                <span class="d-block fw-semibold">{{ $facility->name }}</span>
                                <span class="d-block small text-body-secondary">{{ $facility->building }}{{ $facility->floorName() ? ' ' . $facility->floorName() : '' }} · {{ $facility->sizeLabel() }}</span>
                            </span>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($notifications->isNotEmpty())
        <section class="d-none d-md-block mt-5" aria-labelledby="activity">
            <div class="d-flex align-items-baseline justify-content-between gap-3 mb-3">
                <h2 id="activity" class="h3 mb-0">Activity</h2>
                <a href="{{ route('member.notifications') }}" class="small">All notifications</a>
            </div>
            <div class="card">
                <ul class="list-group list-group-flush">
                    @foreach ($notifications as $notification)
                        <li class="list-group-item bg-transparent px-4 py-3">
                            <div class="row g-3 align-items-center">
                                <span class="col-2 col-xl-1 font-monospace text-body-secondary">{{ $notification->created_at->isToday() ? $notification->created_at->format('H:i') : $notification->created_at->format('D') }}</span>
                                <span class="col-auto"><span class="dot text-primary" aria-hidden="true"></span></span>
                                <span class="col">
                                    @if ($notification->link())
                                        <a href="{{ route('member.notifications.open', $notification->id) }}" class="d-block fw-medium link-body-emphasis">{{ $notification->message }}</a>
                                    @else
                                        <span class="d-block fw-medium">{{ $notification->message }}</span>
                                    @endif
                                </span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
@endsection
