{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.11 Open match browse and join --}}
@extends('layouts.member')

@section('title', 'Open matches')

@php
    // Dummy data: courts with spare places this week. players = how many are in, size = total places.
    $filters = ['All sports', 'Pickleball', 'Badminton', 'Futsal', 'Tennis'];

    $matches = [
        ['when' => 'Wed 25 Nov · 18:00', 'court' => 'Pickleball Court 2', 'level' => 'Beginner', 'host' => 'Daniel Wong',
         'players' => 3, 'size' => 4, 'price' => 'Free', 'joined' => false],
        ['when' => 'Tue 24 Nov · 20:00', 'court' => 'Badminton Court 1', 'level' => 'Intermediate', 'host' => 'Chong Mei Ling',
         'players' => 2, 'size' => 4, 'price' => 'RM4.48', 'joined' => true],
        ['when' => 'Fri 27 Nov · 19:00', 'court' => 'Futsal Court', 'level' => 'Casual', 'host' => 'Kevin Lau',
         'players' => 6, 'size' => 10, 'price' => 'RM13.45', 'joined' => false],
        ['when' => 'Sat 28 Nov · 09:00', 'court' => 'Tennis Court 1', 'level' => 'Advanced', 'host' => 'Tan Jia Wei',
         'players' => 1, 'size' => 4, 'price' => 'RM6.25', 'joined' => false],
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
        <div class="card-body py-2">
            @foreach ($matches as $match)
                {{-- match | your share | join: fixed columns so prices and buttons line up --}}
                <article class="money-row money-row-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                    <div>
                        <h2 class="h4 mb-1">{{ $match['court'] }}</h2>
                        <p class="small text-body-secondary mb-0">
                            <span class="font-monospace">{{ $match['when'] }}</span> · {{ $match['level'] }} · host {{ $match['host'] }} ·
                            {{ $match['players'] }} of {{ $match['size'] }} players
                        </p>
                    </div>
                    <span class="money-row-amount">{{ $match['price'] }}</span>
                    @if ($match['joined'])
                        <button type="button" class="btn btn-secondary btn-sm">Joined · leave</button>
                    @else
                        <a href="{{ $match['price'] === 'Free' ? route('booking.my-bookings') : route('payment.checkout') }}" class="btn btn-secondary btn-sm"
                           aria-label="Join {{ $match['court'] }}, {{ $match['when'] }}">Join</a>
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
