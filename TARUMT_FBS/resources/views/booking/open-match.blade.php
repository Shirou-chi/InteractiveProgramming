@extends('layouts.member')

@section('title', 'Open matches')

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Open matches</h1>
            <p class="text-body-secondary mb-0">Join a court someone already booked.</p>
        </div>
        <a href="{{ route('booking.post-spare') }}" class="btn btn-primary">Post spare places</a>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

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
                    <span class="money-row-amount text-start text-xl-end">{{ $match->target_pax - $names->count() }} left</span>
                    @if ($isMine)
                        <span class="btn btn-secondary btn-sm disabled" aria-disabled="true">Your match</span>
                    @elseif ($joined)
                        <span class="btn btn-secondary btn-sm disabled" aria-disabled="true">Joined</span>
                    @else
                        <form action="{{ route('booking.open-match.join', ['match' => $match->id]) }}" method="post">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm" data-busy-label="Joining…" aria-label="Join {{ $court }}, {{ $booking->starts_at->format('D j M H:i') }}">Join</button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="text-body-secondary py-4 mb-0">No open matches right now.</p>
            @endforelse
        </div>
        @if ($matches->isNotEmpty())
            <div class="card-footer small text-body-secondary px-4 py-3">
                <i class="bi bi-people me-1" aria-hidden="true"></i>
                That's all for now. Post spare places on your own booking and others can join.
            </div>
        @endif
    </section>
@endsection
