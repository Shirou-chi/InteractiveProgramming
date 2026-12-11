{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
@extends('layouts.member')

@section('title', 'Open matches')

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Open matches</h1>
        <p class="text-body-secondary mb-0">Join a court someone already booked. To share your own court, set the players when you book it.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @php
        $sameName = $facilities->countBy('name');
    @endphp
    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Filter by sport">
        <a href="{{ route('booking.open-match') }}" class="btn btn-sm chip {{ $picked ? '' : 'active' }}" @unless ($picked) aria-current="page" @endunless>All sports</a>
        @foreach ($facilities as $facility)
            <a href="{{ route('booking.open-match', ['facility' => $facility->id]) }}" class="btn btn-sm chip {{ $picked === $facility->id ? 'active' : '' }}"
               @if ($picked === $facility->id) aria-current="page" @endif>{{ $facility->name }}{{ $sameName[$facility->name] > 1 ? ' · ' . $facility->building : '' }}</a>
        @endforeach
    </nav>

    <section class="card" aria-label="Matches this week">
        <div class="card-body py-0">
            @forelse ($matches as $match)
                @php
                    $booking = $match->booking;
                    $names = $booking->bookingParticipants->map(fn ($participant) => $participant->member->user->name)->prepend($booking->member->user->name);
                    $isMine = $booking->member_id == $member->user_id;
                    $joined = $booking->bookingParticipants->contains('member_id', $member->user_id);
                    $court = $booking->unit->facility->name . ' ' . $booking->unit->name;
                    $initials = $names->map(fn ($name) => collect(explode(' ', $name))->take(2)->map(fn ($word) => strtoupper(substr($word, 0, 1)))->implode(''));
                    $heldPayment = $booking->status === 'pending' ? $booking->payments->firstWhere('status', 'pending') : null;
                    $seatPrice = $heldPayment ? 'RM' . number_format(\App\Services\OpenMatchSeats::seatSen($heldPayment->amount, $match->target_pax) / 100, 2) : null;
                @endphp
                <article class="m3-match py-4 {{ $loop->last ? '' : 'border-bottom' }}">
                    <div>
                        <span class="d-block font-monospace text-uppercase small text-body-secondary">{{ $booking->starts_at->format('D j') }}</span>
                        <span class="font-heading fs-1 fw-bold lh-1">{{ $booking->starts_at->format('H:i') }}</span>
                    </div>
                    <div>
                        <h2 class="h3 fw-medium mb-2">{{ $court }}</h2>
                        <span class="small text-body-secondary">host {{ $booking->member->user->name }}</span>
                    </div>
                    <div class="m3-match-players">
                        <div class="d-flex flex-wrap gap-1 mb-2" aria-hidden="true">
                            @foreach ($names as $k => $name)
                                <span class="avatar" title="{{ $name }}">{{ $initials[$k] }}</span>
                            @endforeach
                            @for ($i = $names->count(); $i < $match->target_pax; $i++)
                                <span class="avatar avatar-empty"></span>
                            @endfor
                        </div>
                        <span class="font-monospace small text-body-secondary">{{ $names->count() }} of {{ $match->target_pax }} players</span>
                        <span class="visually-hidden">: {{ $names->implode(', ') }}</span>
                    </div>
                    <span class="money-row-amount text-start text-xl-end">{{ $match->target_pax - $names->count() }} left
                        @if ($seatPrice)
                            <small class="d-block fw-normal text-body-secondary">{{ $seatPrice }} per seat</small>
                        @endif
                    </span>
                    @if ($isMine)
                        <span class="btn btn-secondary btn-sm disabled" aria-disabled="true">Your match</span>
                    @elseif ($joined)
                        <form action="{{ route('booking.open-match.leave', ['match' => $match->id]) }}" method="post" data-confirm-title="Leave {{ $court }}, {{ $booking->starts_at->format('D j M H:i') }}?" data-confirm="Your place opens for others. You can't leave within 2 hours of the start." data-confirm-ok="Leave match">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm" data-busy-label="Leaving…" aria-label="Leave {{ $court }}, {{ $booking->starts_at->format('D j M H:i') }}">Leave</button>
                        </form>
                    @else
                        <form action="{{ route('booking.open-match.join', ['match' => $match->id]) }}" method="post" data-confirm-title="Join {{ $court }}, {{ $booking->starts_at->format('D j M H:i') }}?" @if ($seatPrice) data-confirm="You play with {{ $booking->member->user->name }}. You have 15 minutes to pay for your seat, then you can leave until 2 hours before the start." data-confirm-ok="Pay {{ $seatPrice }} for your seat" @else data-confirm="You play with {{ $booking->member->user->name }}. It goes into My bookings, and you can't leave within 2 hours of the start." data-confirm-ok="Join match" @endif>
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm" data-busy-label="Joining…" aria-label="Join {{ $court }}, {{ $booking->starts_at->format('D j M H:i') }}">Join</button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="text-body-secondary py-4 mb-0">{{ $picked ? 'No open matches for this sport right now.' : 'No open matches right now.' }}</p>
            @endforelse
        </div>
        @if ($matches->hasPages())
            <nav class="card-footer d-flex align-items-center gap-2 px-4 py-3" aria-label="Match pages">
                <span class="small text-body-secondary me-auto">{{ $matches->firstItem() }}–{{ $matches->lastItem() }} of {{ $matches->total() }}</span>
                @if ($matches->onFirstPage()) <span class="btn btn-secondary btn-sm disabled">Previous</span>
                @else <a href="{{ $matches->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a> @endif
                @if ($matches->hasMorePages()) <a href="{{ $matches->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
                @else <span class="btn btn-secondary btn-sm disabled">Next</span> @endif
            </nav>
        @endif
    </section>

    <x-confirm-modal />
@endsection
