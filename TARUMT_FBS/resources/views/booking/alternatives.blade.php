{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
@extends('layouts.member')

@section('title', 'Slot taken')

@php
    if ($rate === null || $moving) {
        $price = '';
    } elseif ((float) $rate === 0.0) {
        $price = 'Free';
    } else {
        $price = 'RM' . number_format($rate * $hours, 2);
    }

    $sameOptions = [];
    foreach ($sameUnit as $startsAt) {
        if ($startsAt->isSameDay($wanted)) {
            $gap = (int) abs($wanted->diffInHours($startsAt));
            $why = 'Same day, ' . $gap . ' h ' . ($startsAt->lt($wanted) ? 'earlier' : 'later');
        } else {
            $gap = (int) abs($wanted->copy()->startOfDay()->diffInDays($startsAt->copy()->startOfDay()));
            $why = $gap . ' ' . Str::plural('day', $gap) . ' ' . ($startsAt->lt($wanted) ? 'earlier' : 'later');
        }

        $sameOptions[] = ['when' => $startsAt, 'unit' => $unit, 'why' => $why];
    }

    $otherOptions = [];
    foreach ($otherUnits as $other) {
        $otherOptions[] = ['when' => $wanted, 'unit' => $other, 'why' => 'Same time'];
    }

    $groups = [[$unit->name . ', nearest times', $sameOptions]];

    if (! $moving) {
        $groups[] = ['Other courts at the same time', $otherOptions];
    }
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">{{ $wanted->format('H:i') }} is not free</h1>
        <p class="text-body-secondary mb-0">{{ $facility->name }} {{ $unit->name }}, {{ $wanted->format('D j M') }}. Here's what's closest{{ $moving ? ' to move your booking to' : '' }}.</p>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            {{ $errors->first() }}
            @if (session('day_booking'))
                <a href="{{ session('day_booking') }}">Open that booking</a>
            @endif
            @foreach (session('unpaid_holds', []) as $hold)
                <div>{{ $hold['label'] }} (<a href="{{ $hold['pay'] }}" data-confirm-title="Pay for {{ $hold['label'] }}?" data-confirm="You check the total and pay on the next page." data-confirm-ok="Go to payment">Pay now</a> / <a href="{{ $hold['cancel'] }}">Cancel</a>)</div>
            @endforeach
        </div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-lg-8 card-stack">
            @foreach ($groups as $group)
                <section class="card" aria-label="{{ $group[0] }}">
                    <div class="card-body pb-2">
                        <h2 class="h3 mb-2">{{ $group[0] }}</h2>
                        @forelse ($group[1] as $option)
                            <form action="{{ $moving ? route('booking.reschedule', ['booking' => $moving->id]) : route('booking.store') }}" method="post" class="money-row money-row-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}"
                                  data-confirm-title="{{ $moving ? 'Move to' : 'Book' }} {{ $option['unit']->name }}, {{ $option['when']->format('D j M · H:i') }}?" data-confirm="{{ $moving ? 'Your booking moves to this time.' : ($price === 'Free' ? '' : 'You pay at checkout next.') }}" data-confirm-ok="{{ $moving ? 'Move here' : 'Book' }}">
                                @csrf
                                <input type="hidden" name="unit_id" value="{{ $option['unit']->id }}">
                                <input type="hidden" name="starts_at" value="{{ $option['when']->format('Y-m-d H:i') }}">
                                <input type="hidden" name="hours" value="{{ $hours }}">
                                <div>
                                    <p class="fw-semibold mb-0">{{ $option['when']->format('D j M · H:i') }}</p>
                                    <p class="small text-body-secondary mb-0">{{ $facility->name }} {{ $option['unit']->name }} · {{ $option['why'] }}</p>
                                </div>
                                <span class="money-row-amount">{{ $price }}</span>
                                <button type="submit" data-busy-label="{{ $moving ? 'Moving…' : 'Booking…' }}" class="btn btn-sm {{ $loop->parent->first && $loop->first ? 'btn-primary' : 'btn-secondary' }}">{{ $moving ? 'Move here' : 'Book' }}</button>
                            </form>
                        @empty
                            <p class="text-body-secondary py-3 mb-0">Nothing free on the days open for booking. New days open at {{ \App\Services\BookingRules::RELEASE_TIME }}.</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>

        <div class="col-lg-4 card-stack">
            <section class="card" aria-labelledby="grid-title">
                <div class="card-body">
                    <h2 id="grid-title" class="h3 mb-2">See every time</h2>
                    <p class="text-body-secondary">Go back to the week view to pick another day or time.</p>
                    @if ($moving)
                        <a href="{{ route('booking.manage', ['booking' => $moving->id]) }}" class="btn btn-secondary">Back to times</a>
                    @else
                        <a href="{{ route('booking.grid', ['facility' => $facility->id, 'date' => $wanted->toDateString()]) }}" class="btn btn-secondary">Back to times</a>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <x-confirm-modal />
@endsection
