{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.11 Open match browse and join --}}
@extends('layouts.member')

@section('title', 'Open matches')

@php
    // Dummy data: courts with spare places this week. players = initials of who's in, size = total places.
    $filters = ['All sports', 'Pickleball', 'Badminton', 'Futsal', 'Tennis', 'This week'];

    $matches = [
        ['day' => 'Wed 25', 'time' => '18:00', 'court' => 'Pickleball Court 2', 'level' => 'Beginner', 'host' => 'Daniel Wong',
         'players' => ['DW', 'LW', 'TJ'], 'size' => 4, 'price' => 'FREE', 'joined' => false],
        ['day' => 'Tue 24', 'time' => '20:00', 'court' => 'Badminton Court 1', 'level' => 'Intermediate', 'host' => 'Chong Mei Ling',
         'players' => ['DW', 'LW'], 'size' => 4, 'price' => 'RM4.48', 'joined' => true],
        ['day' => 'Fri 27', 'time' => '19:00', 'court' => 'Futsal Court', 'level' => 'Casual', 'host' => 'Kevin Lau',
         'players' => ['DW', 'LW', 'TJ', 'CM', 'AR', 'KL'], 'size' => 10, 'price' => 'RM13.45', 'joined' => false],
        ['day' => 'Sat 28', 'time' => '09:00', 'court' => 'Tennis Court 1', 'level' => 'Advanced', 'host' => 'Tan Jia Wei',
         'players' => ['DW'], 'size' => 4, 'price' => 'RM6.25', 'joined' => false],
    ];
@endphp

@section('content')
    <x-page-header number="01" overline="Open matches" title="Join a court that's already booked.">
        <p class="text-body-secondary w-100 mb-0">Hosts post spare places with a level. You pay only your share.</p>
        <a href="{{ route('booking.post-spare') }}" class="btn btn-secondary btn-sm">Post spare places</a>
    </x-page-header>

    {{-- Filter chips. Prototype: they don't filter yet. --}}
    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Filter matches">
        @foreach ($filters as $filter)
            <a href="{{ route('booking.open-match') }}" class="btn btn-sm rounded-pill {{ $loop->first ? 'btn-primary' : 'btn-secondary' }}"
               @if ($loop->first) aria-current="page" @endif>{{ $filter }}</a>
        @endforeach
    </nav>

    @foreach ($matches as $match)
        <article class="py-4 border-bottom">
            <div class="row align-items-center gx-3 gy-3">
                <div class="col-4 col-md-2 col-xl-auto me-xl-4">
                    <span class="d-block font-monospace text-uppercase small text-body-secondary">{{ $match['day'] }}</span>
                    <span class="font-heading fs-1 fw-bold lh-1">{{ $match['time'] }}</span>
                </div>
                <div class="col-8 col-md-4 col-xl-3">
                    <h2 class="h3 fw-medium mb-1">{{ $match['court'] }}</h2>
                    <span class="d-inline-flex flex-wrap align-items-center gap-2 small text-body-secondary">
                        <span class="pill pill-neutral pill-dot">{{ $match['level'] }}</span> host {{ $match['host'] }}
                    </span>
                </div>
                <div class="col-12 col-md">
                    <div class="d-flex flex-wrap gap-1 mb-1" aria-hidden="true">
                        @foreach ($match['players'] as $initials)
                            <span class="avatar">{{ $initials }}</span>
                        @endforeach
                        @for ($i = count($match['players']); $i < $match['size']; $i++)
                            <span class="avatar m3-avatar-empty"></span>
                        @endfor
                    </div>
                    <span class="font-monospace small text-body-secondary">{{ count($match['players']) }} of {{ $match['size'] }} players</span>
                </div>
                <div class="col-auto ms-auto font-monospace">{{ $match['price'] }}</div>
                <div class="col-auto">
                    @if ($match['joined'])
                        <button type="button" class="btn btn-secondary btn-sm">Joined · leave</button>
                    @else
                        <a href="{{ $match['price'] === 'FREE' ? route('booking.my-bookings') : route('payment.checkout') }}" class="btn btn-primary btn-sm">Join</a>
                    @endif
                </div>
            </div>
        </article>
    @endforeach

    {{-- End of the list (empty state when nothing else is open) --}}
    <p class="d-flex align-items-center gap-3 text-body-secondary mt-5 mb-0">
        <i class="bi bi-people fs-4" aria-hidden="true"></i>
        That's all for this week. Post spare places on your own booking and others can join.
    </p>
@endsection
