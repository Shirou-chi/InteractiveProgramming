@extends('layouts.member')

@section('title', 'Event request')

@php
    $steps = [
        ['You send it', 'Status: Pending'],
        ['Sports Office reviews', 'About 3 working days'],
        ['Approved or rejected', 'You get an email'],
        ['Pay the 50% deposit', 'Within 14 days, sooner for events under 3 weeks away'],
        ['Pay the balance', '7 days before the event'],
    ];

    $prices = [
        ['Price', 'Your hourly rate × hours'],
        ['50% deposit', 'Within 14 days of approval, or by 7 days before the event if sooner'],
        ['Balance', '7 days before the event'],
    ];
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Request a venue for an event</h1>
        <p class="text-body-secondary mb-0">You can start a request from any facility page. The Sports Office replies here, usually within 3 working days.</p>
    </header>

    <div class="row g-4 g-xl-5">
        <div class="col-lg-7">
            <form action="{{ route('booking.event-request.store') }}" method="post" class="card h-100" aria-labelledby="form-title">
                @csrf
                <div class="card-body">
                    <h2 id="form-title" class="h3 mb-3">Your event</h2>

                    <div class="mb-4">
                        <label for="purpose" class="form-label">Event name and purpose</label>
                        <textarea id="purpose" name="purpose" class="form-control @error('purpose') is-invalid @enderror" rows="2" maxlength="255" required @error('purpose') aria-describedby="purpose-error" @enderror>{{ old('purpose') }}</textarea>
                        @error('purpose')
                            <div id="purpose-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <h3 class="h4 mb-3">Venue and time</h3>
                    @if (empty($venues))
                        <p class="text-body-secondary">No venues are open for events right now.</p>
                    @else
                        <x-dropdown label="Venue" name="unit_id" :options="$venues" :selected="old('unit_id')" class="mb-3" />
                        @error('unit_id')
                            <p class="text-danger small mt-n2 mb-3">{{ $message }}</p>
                        @enderror
                    @endif
                    <div class="row g-3 mb-3">
                        <div class="col-sm-4">
                            <label for="event-date" class="form-label">Date</label>
                            <input type="date" id="event-date" name="date" class="form-control @error('date') is-invalid @enderror" value="{{ old('date') }}" min="{{ today()->addDay()->toDateString() }}" required @error('date') aria-describedby="date-error" @enderror>
                            @error('date')
                                <div id="date-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-6 col-sm-4">
                            <label for="time-from" class="form-label">From</label>
                            <input type="time" id="time-from" name="from" class="form-control @error('from') is-invalid @enderror" value="{{ old('from', '09:00') }}" step="3600" required aria-describedby="time-help">
                        </div>
                        <div class="col-6 col-sm-4">
                            <label for="time-to" class="form-label">To</label>
                            <input type="time" id="time-to" name="to" class="form-control @error('to') is-invalid @enderror" value="{{ old('to', '12:00') }}" step="3600" required aria-describedby="time-help">
                        </div>
                    </div>
                    <div id="time-help">
                        @if ($errors->has('from') || $errors->has('to'))
                            <p class="small text-danger mb-1">{{ $errors->first('from') ?: $errors->first('to') }}</p>
                        @endif
                        <p class="small text-body-secondary mb-0">Whole hours only. We check closures and other bookings when you send it.</p>
                    </div>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <button type="submit" class="btn btn-primary" data-busy-label="Sending…" @disabled(empty($venues))>Send request</button>
                    <a href="{{ route('booking.event-status') }}" class="btn btn-secondary">My requests</a>
                </div>
            </form>
        </div>

        <div class="col-lg-5 card-stack">
            <section class="card" aria-labelledby="price-title">
                <div class="card-body">
                    <h2 id="price-title" class="h3 mb-3">If it's approved</h2>
                    <dl class="row g-0 mb-0">
                        @foreach ($prices as $price)
                            <dt class="col-5 fw-normal text-body-secondary py-2 {{ $loop->last ? '' : 'border-bottom' }}">{{ $price[0] }}</dt>
                            <dd class="col-7 mb-0 py-2 {{ $loop->last ? '' : 'border-bottom' }}">{{ $price[1] }}</dd>
                        @endforeach
                    </dl>
                </div>
            </section>

            <section class="card" aria-labelledby="next-title">
                <div class="card-body">
                    <h2 id="next-title" class="h3 mb-2">What happens next</h2>
                    <ol class="mb-0 ps-3">
                        @foreach ($steps as $step)
                            <li class="py-2">
                                {{ $step[0] }}
                                <span class="d-block small text-body-secondary">{{ $step[1] }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        </div>
    </div>
@endsection
