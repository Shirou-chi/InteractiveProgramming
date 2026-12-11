{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
@extends('layouts.member')

@section('title', $facility->name)

@php
    $unit = $units->first();
    $max = $unit->max_pax;
    $free = $rate !== null && (float) $rate === 0.0;
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">{{ $facility->name }}</h1>
        <p class="text-body-secondary mb-0">{{ $facility->building }} {{ $unit->floor }}. You book one spot in a 1-hour session ({{ $max }} spots each).</p>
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
        <div class="col-lg-7">
            <section class="card h-100" aria-labelledby="sessions-title">
                <div class="card-body">
                    <h2 id="sessions-title" class="h3 mb-3">Sessions</h2>
                    <div class="d-flex flex-md-wrap gap-2 overflow-x-auto pb-2 mb-3" role="group" aria-label="Date">
                        @foreach ($days as $i => $day)
                            <button type="button" class="btn chip m3-day" data-day-target="{{ $i }}" aria-pressed="{{ $i === $pickedDay ? 'true' : 'false' }}" @disabled($day['locked'])>
                                <span class="d-block small">{{ $day['name'] }}</span>
                                <span class="d-block fw-semibold">{{ $day['short'] }}</span>
                                <span class="d-block small">{{ $day['status'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    @foreach ($days as $i => $day)
                        <div aria-label="Sessions on {{ $day['label'] }}" role="group" data-day-panel="{{ $i }}" @if ($i !== $pickedDay) hidden @endif>
                            @foreach ($day['cells'] as $s => $cell)
                                @php
                                    $left = $cell['left'];
                                    $barWidth = (int) round(($max - $left) / max($max, 1) * 100);
                                    $isPast = $cell['label'] === 'Past';
                                    $isClosed = $cell['state'] === 'closed';
                                    $sessionName = 'Session ' . ($s + 1);
                                    $sessionTime = $cell['time'] . '-' . $cell['ends'];
                                @endphp
                                <input type="radio" class="btn-check" name="session" id="session-{{ $i }}-{{ $s }}" value="{{ $cell['startsAt'] }}" form="spot-form"
                                       data-name="{{ $sessionName }}" data-date="{{ $day['label'] }}" data-time="{{ $sessionTime }}" data-left="{{ $left }}" data-max="{{ $max }}"
                                       @checked($picked && $i === $pickedDay && $cell['startsAt'] === $picked['startsAt']) @disabled($cell['state'] !== 'free')>
                                <label class="m3-session rounded-3 px-3 py-3 mb-2" for="session-{{ $i }}-{{ $s }}">
                                    <span class="money-row">
                                        <span>
                                            <span class="d-block fw-semibold">{{ $sessionName }} <i class="bi bi-check-lg m3-session-check" aria-hidden="true"></i></span>
                                            <span class="d-block font-monospace small text-body-secondary">{{ $sessionTime }}</span>
                                        </span>
                                        <span class="money-row-amount {{ $cell['state'] !== 'free' ? 'text-body-secondary' : ($left <= 3 ? 'text-warning' : '') }}">{{ $left }} of {{ $max }} left</span>
                                    </span>
                                    @if ($isPast)
                                        <span class="d-block small text-body-secondary mt-2">Past</span>
                                    @elseif ($cell['state'] === 'unreleased')
                                        <span class="d-block small text-body-secondary mt-2">{{ $cell['label'] }}</span>
                                    @elseif ($isClosed)
                                        <span class="d-block small text-warning mt-2">Closed: {{ $cell['label'] }} · <a href="{{ route('booking.alternatives', ['unit' => $unit->id, 'starts_at' => $cell['startsAt'], 'hours' => 1]) }}">See other times</a></span>
                                    @elseif ($left === 0)
                                        <span class="d-block small text-body-secondary mt-2">Full · <a href="{{ route('booking.alternatives', ['unit' => $unit->id, 'starts_at' => $cell['startsAt'], 'hours' => 1]) }}">See other times</a></span>
                                    @else
                                        <span class="progress m3-bar mt-2" role="progressbar" aria-label="{{ $sessionName }} booked" aria-valuenow="{{ $barWidth }}" aria-valuemin="0" aria-valuemax="100">
                                            <span class="progress-bar {{ $left <= 3 ? 'bg-warning' : 'bg-success' }}" style="width: {{ $barWidth }}%"></span>
                                        </span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    @endforeach
                </div>
                <div class="card-footer m3-sticky-bar d-flex d-lg-none align-items-center gap-3 px-3 py-2">
                    <span class="small me-auto" data-bar-text aria-hidden="true">{{ $picked ? $days[$pickedDay]['label'] . ' · ' . $picked['time'] . '-' . $picked['ends'] : 'Pick a session' }}</span>
                    <button type="submit" form="spot-form" class="btn btn-primary text-nowrap" data-bar-book data-busy-label="Booking…" @disabled(! $picked)>{{ $free ? 'Confirm booking' : 'Book my spot' }}</button>
                </div>
            </section>
        </div>

        <div class="col-lg-5">
            <form action="{{ route('booking.store') }}" method="post" id="spot-form" class="card" aria-labelledby="spot-title" data-spot-card
                  data-confirm-title="Book {{ $picked ? $days[$pickedDay]['label'] . ' · ' . $picked['time'] : 'this session' }}?" data-confirm="{{ $facility->name }}, one spot for 1 hour.{{ $free ? '' : ' You pay at checkout next.' }}" data-confirm-ok="{{ $free ? 'Confirm booking' : 'Book my spot' }}">
                @csrf
                <input type="hidden" name="unit_id" value="{{ $unit->id }}">
                <input type="hidden" name="starts_at" id="starts-at" value="{{ $picked['startsAt'] ?? '' }}">
                <div class="card-body d-flex flex-column">
                    <h2 id="spot-title" class="h3 mb-1">Your spot</h2>
                    @if ($picked)
                        <p class="text-body-secondary mb-3" role="status" data-spot-text>{{ $days[$pickedDay]['label'] }} · {{ $picked['time'] }}-{{ $picked['ends'] }}</p>
                        <p class="fw-medium mb-3 {{ $picked['left'] <= 3 ? 'text-warning' : '' }}" data-spot-left>{{ $picked['left'] }} of {{ $max }} spots left</p>
                    @else
                        <p class="text-body-secondary mb-3" role="status" data-spot-text>Pick a session</p>
                        <p class="fw-medium mb-3" data-spot-left hidden></p>
                    @endif

                    <div class="money-row py-2 border-top mb-3">
                        <span class="text-body-secondary">Booking for</span>
                        <span>{{ $member->user->name }} ({{ ucfirst($role) }})</span>
                    </div>

                    <dl class="mb-0">
                        <div class="money-row py-2">
                            <dt class="fw-normal text-body-secondary">Spot · per session</dt>
                            <dd class="money-row-amount mb-0">{{ $free ? 'Free' : ($rate !== null ? 'RM' . number_format($rate, 2) : 'Price unavailable') }}</dd>
                        </div>
                        @unless ($free)
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">SST 6% and platform fee</dt>
                                <dd class="money-row-amount mb-0">At checkout</dd>
                            </div>
                        @endunless
                    </dl>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-primary w-100 mb-2" data-spot-book data-busy-label="Booking…" @disabled(! $picked)>{{ $free ? 'Confirm booking' : 'Book my spot' }}</button>
                    @unless ($free)
                        <p class="small text-body-secondary text-center mb-0">Your spot stays pending until it is paid.</p>
                    @endunless
                </div>
            </form>
        </div>
    </div>

    <x-confirm-modal />
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var barText = document.querySelector('[data-bar-text]');
            var barBook = document.querySelector('[data-bar-book]');

            document.querySelectorAll('input[name="session"]').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    document.getElementById('starts-at').value = radio.value;
                    barText.textContent = radio.dataset.date + ' · ' + radio.dataset.time;
                    barBook.disabled = false;
                });
            });

            document.querySelectorAll('[data-day-target]').forEach(function (day) {
                day.addEventListener('click', function () {
                    if (! document.querySelector('input[name="session"]:checked')) {
                        barText.textContent = 'Pick a session';
                        barBook.disabled = true;
                    }
                });
            });
        });
    </script>
@endpush
