{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
@extends('layouts.member')

@section('title', 'Post spare places')

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Post spare places</h1>
        <p class="text-body-secondary mb-0">Let other members join your court. They show up on Open matches.</p>
    </header>

    @error('booking_id')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    @if (! $picked)
        <div class="card">
            <div class="card-body">
                @if ($alreadyListed)
                    <p class="text-body-secondary mb-3">Your upcoming courts are already listed in Open matches.</p>
                    <a href="{{ route('booking.open-match') }}" class="btn btn-primary">View open matches</a>
                @else
                    <p class="text-body-secondary mb-3">You have no upcoming court booking to share.</p>
                    <a href="{{ route('booking.grid') }}" class="btn btn-primary">Book a court</a>
                @endif
            </div>
        </div>
    @else
        @php
            $court = $picked->unit->facility->name . ' ' . $picked->unit->name;
            $spare = $picked->unit->max_pax - $players;
        @endphp
        <div class="row g-4 g-xl-5">
            <div class="col-lg-7">
                <form action="{{ route('booking.post-spare.store') }}" method="post" class="card h-100" aria-labelledby="post-title">
                    @csrf
                    <input type="hidden" name="booking_id" value="{{ $picked->id }}">
                    <div class="card-body">
                        <h2 id="post-title" class="h3 mb-3">Places to share</h2>

                        @if ($bookings->count() > 1)
                            <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Your bookings">
                                @foreach ($bookings as $booking)
                                    <a href="{{ route('booking.post-spare', ['booking' => $booking->id]) }}" class="btn btn-sm chip {{ $booking->id === $picked->id ? 'active' : '' }}"
                                       @if ($booking->id === $picked->id) aria-current="page" @endif>{{ $booking->unit->facility->name }} {{ $booking->unit->name }} · {{ $booking->starts_at->format('D j M H:i') }}</a>
                                @endforeach
                            </nav>
                        @endif

                        @if ($spare < 1)
                            <p class="text-body-secondary mb-0">{{ $court }} is already at its limit of {{ $picked->unit->max_pax }} players.</p>
                        @else
                            <fieldset class="mb-0" aria-describedby="@error('target_pax') places-error @enderror places-help">
                                <legend class="form-label">Spare places</legend>
                                <div class="d-flex flex-wrap gap-2 mb-1">
                                    @for ($places = 1; $places <= $spare; $places++)
                                        <input type="radio" class="btn-check" name="target_pax" id="places-{{ $places }}" value="{{ $players + $places }}" @checked($places === 1)>
                                        <label class="btn btn-secondary m3-pick px-4" for="places-{{ $places }}">{{ $places }}</label>
                                    @endfor
                                </div>
                                @error('target_pax')
                                    <p class="small text-danger mt-2 mb-0" id="places-error">{{ $message }}</p>
                                @enderror
                                <div class="form-text" id="places-help">{{ $players }} {{ Str::plural('player', $players) }} already. {{ $spare }} {{ Str::plural('place', $spare) }} left before the limit.</div>
                            </fieldset>
                        @endif
                    </div>
                    <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                        <button type="submit" class="btn btn-primary" data-busy-label="Posting…" @disabled($spare < 1)>Post places</button>
                        <a href="{{ route('booking.open-match') }}" class="btn btn-secondary">Back to matches</a>
                    </div>
                </form>
            </div>

            <div class="col-lg-5">
                <section class="card h-100" aria-labelledby="booking-title">
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-start gap-2 mb-3">
                            <h2 id="booking-title" class="h3 me-auto mb-0">{{ $court }}</h2>
                            <x-status-badge :type="$picked->status" />
                        </div>
                        <dl class="mb-0">
                            <div class="money-row py-2 border-bottom">
                                <dt class="fw-normal text-body-secondary">When</dt>
                                <dd class="money-row-amount mb-0">{{ $picked->starts_at->format('D j M · H:i') }}</dd>
                            </div>
                            <div class="money-row py-2 border-bottom">
                                <dt class="fw-normal text-body-secondary">Players now</dt>
                                <dd class="mb-0">{{ $players }}</dd>
                            </div>
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">Court limit</dt>
                                <dd class="mb-0">{{ $picked->unit->max_pax }} players</dd>
                            </div>
                        </dl>
                    </div>
                </section>
            </div>
        </div>
    @endif
@endsection
