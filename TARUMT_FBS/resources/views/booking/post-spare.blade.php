{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.12 Post spare places --}}
@extends('layouts.member')

@section('title', 'Post spare places')

@php
    // Dummy data: Daniel Wong's free Pickleball Court 2 booking, Wed 25 Nov 18:00, limit 4 (he + 2 friends)
    // Simplify pass: the form is shown on the page (it used to open in a modal on load).
    $levels = ['Beginner friendly', 'Intermediate', 'Advanced', 'Casual, any level'];
@endphp

@section('content')
    {{-- Page header --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Post spare places</h1>
        <p class="text-body-secondary mb-0">Let other members join your court. They show up on Open matches.</p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: the form, with the one main action in its footer. Both cards are h-100 (same top and bottom). --}}
        <div class="col-lg-7">
            {{-- Prototype: posting goes back to the open matches list --}}
            <form action="{{ route('booking.open-match') }}" method="get" class="card h-100" aria-labelledby="post-title">
                <div class="card-body">
                    <h2 id="post-title" class="h3 mb-3">Places to share</h2>

                    <fieldset class="mb-3">
                        <legend class="form-label">Spare places</legend>
                        <div class="d-flex gap-2 mb-1">
                            @foreach ([1, 2, 3] as $places)
                                <input type="radio" class="btn-check" name="places" id="places-{{ $places }}" value="{{ $places }}" @checked($places === 1)>
                                <label class="btn btn-secondary m3-pick px-4" for="places-{{ $places }}">{{ $places }}</label>
                            @endforeach
                        </div>
                        <div class="form-text">You + 2 friends already. 1 place left before the limit.</div>
                    </fieldset>

                    <x-dropdown label="Level" name="level" :options="$levels" class="mb-3" />

                    <div class="d-flex align-items-center justify-content-between gap-3 border-top border-bottom py-3 mb-3">
                        <label for="split-cost">
                            Split the cost with joiners
                            <span id="split-help" class="d-block small text-body-secondary">Free court, nothing to split</span>
                        </label>
                        <div class="form-check form-switch fs-4 mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="split-cost" name="split" aria-describedby="split-help">
                        </div>
                    </div>

                    <label for="note" class="form-label">Note (optional)</label>
                    <input type="text" id="note" name="note" class="form-control" value="Bring your own paddle, we have balls.">
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <button type="submit" class="btn btn-primary">Post 1 place</button>
                    <a href="{{ route('booking.open-match') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>

        {{-- Right: the booking you're posting places for --}}
        <div class="col-lg-5">
            <section class="card h-100" aria-labelledby="booking-title">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-start gap-2 mb-3">
                        <h2 id="booking-title" class="h3 me-auto mb-0">Pickleball Court 2</h2>
                        <x-status-badge type="confirmed" />
                    </div>
                    <dl class="mb-0">
                        <div class="money-row py-2 border-bottom">
                            <dt class="fw-normal text-body-secondary">When</dt>
                            <dd class="money-row-amount mb-0">Wed 25 Nov · 18:00</dd>
                        </div>
                        <div class="money-row py-2 border-bottom">
                            <dt class="fw-normal text-body-secondary">Players now</dt>
                            <dd class="mb-0">You + 2 friends</dd>
                        </div>
                        <div class="money-row py-2">
                            <dt class="fw-normal text-body-secondary">Court limit</dt>
                            <dd class="mb-0">4 players</dd>
                        </div>
                    </dl>
                </div>
            </section>
        </div>
    </div>
@endsection
