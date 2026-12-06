{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.11 Open match browse and join --}}
@extends('layouts.member')

@section('title', 'Open matches')

@php
    // Dummy data: courts with spare places this week. players = initials of who's in (host first), size = total places.
    $filters = ['All sports', 'Pickleball', 'Badminton', 'Futsal', 'Tennis'];

    $matches = [
        ['day' => 'Wed 25', 'time' => '18:00', 'court' => 'Pickleball Court 2', 'level' => 'Beginner', 'host' => 'Daniel Wong',
         'players' => ['DW', 'LW', 'TJ'], 'size' => 4, 'price' => 'Free', 'joined' => false],
        ['day' => 'Tue 24', 'time' => '20:00', 'court' => 'Badminton Court 1', 'level' => 'Intermediate', 'host' => 'Chong Mei Ling',
         'players' => ['CM', 'AR'], 'size' => 4, 'price' => 'RM4.48', 'joined' => true],
        ['day' => 'Fri 27', 'time' => '19:00', 'court' => 'Futsal Court', 'level' => 'Casual', 'host' => 'Kevin Lau',
         'players' => ['KL', 'DW', 'LW', 'TJ', 'SA', 'RK'], 'size' => 10, 'price' => 'RM13.45', 'joined' => false],
        ['day' => 'Sat 28', 'time' => '09:00', 'court' => 'Tennis Court 1', 'level' => 'Advanced', 'host' => 'Tan Jia Wei',
         'players' => ['TJ'], 'size' => 4, 'price' => 'RM6.25', 'joined' => false],
    ];
@endphp

@section('content')
    {{-- Page header + the one main action --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Open matches</h1>
            <p class="text-body-secondary mb-0">Join a court someone already booked. You pay only your share.</p>
        </div>
        <a href="{{ route('booking.post-spare') }}" class="btn btn-primary">Post spare places</a>
    </header>

    {{-- Filter chips. Prototype: they don't filter yet. --}}
    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Filter matches">
        @foreach ($filters as $filter)
            <a href="{{ route('booking.open-match') }}" class="btn btn-sm chip {{ $loop->first ? 'active' : '' }}"
               @if ($loop->first) aria-current="page" @endif>{{ $filter }}</a>
        @endforeach
    </nav>

    <section class="card" aria-label="Matches this week">
        <div class="card-body py-0">
            @foreach ($matches as $match)
                {{-- time | court | players | price | Join. .m3-match keeps the same columns on every row (see theme.scss). --}}
                <article class="m3-match py-4 {{ $loop->last ? '' : 'border-bottom' }}">
                    <div>
                        <span class="d-block font-monospace text-uppercase small text-body-secondary">{{ $match['day'] }}</span>
                        <span class="font-heading fs-1 fw-bold lh-1">{{ $match['time'] }}</span>
                    </div>
                    <div>
                        <h2 class="h3 fw-medium mb-2">{{ $match['court'] }}</h2>
                        <span class="d-flex flex-wrap align-items-center gap-2 small text-body-secondary">
                            <x-status-badge type="neutral" :label="$match['level']" /> host {{ $match['host'] }}
                        </span>
                    </div>
                    {{-- Filled seats show initials, empty seats are dashed circles. The line under them says the same for screen readers. --}}
                    <div class="m3-match-players">
                        <div class="d-flex flex-wrap gap-1 mb-2" aria-hidden="true">
                            @foreach ($match['players'] as $initials)
                                <span class="avatar">{{ $initials }}</span>
                            @endforeach
                            @for ($i = count($match['players']); $i < $match['size']; $i++)
                                <span class="avatar avatar-empty"></span>
                            @endfor
                        </div>
                        <span class="font-monospace small text-body-secondary">{{ count($match['players']) }} of {{ $match['size'] }} players</span>
                    </div>
                    <span class="money-row-amount text-start text-xl-end">{{ $match['price'] }}</span>
                    @if ($match['joined'])
                        <button type="button" class="btn btn-secondary btn-sm">Joined · leave</button>
                    @else
                        <a href="{{ $match['price'] === 'Free' ? route('booking.my-bookings') : route('payment.checkout') }}" class="btn btn-secondary btn-sm"
                           aria-label="Join {{ $match['court'] }}, {{ $match['day'] }} {{ $match['time'] }}">Join</a>
                    @endif
                </article>
            @endforeach
        </div>
        <div class="card-footer small text-body-secondary px-4 py-3">
            <i class="bi bi-people me-1" aria-hidden="true"></i>
            That's all for this week. Post spare places on your own booking and others can join.
        </div>
    </section>
@endsection
