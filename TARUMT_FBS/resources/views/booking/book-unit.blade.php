@extends('layouts.member')

@section('title', 'Pick a court')

@php
    $pickedDate = $startsAt->format('D j M');
    $timeText = $startsAt->format('H:i') . '-' . $endsAt->format('H:i');
    $free = $rate !== null && (float) $rate === 0.0;
    $paxUnit = $picked['unit'] ?? null;
    $minPax = $paxUnit ? max(1, $paxUnit->min_pax) : 1;
    $maxPax = $paxUnit ? max($minPax, $paxUnit->max_pax) : 1;
    $players = min($maxPax, max(1, (int) old('players', $minPax)));
    $idRows = min($maxPax - 1, 20);
    $oldIds = array_slice(array_values(old('player_ids', [])), 0, $players - 1);
    $known = 1 + count(array_filter($oldIds, fn ($id) => trim((string) $id) !== ''));
    $openPlaces = max(0, (int) old('open_places', 0));
    $short = max(0, $minPax - max($players, $known + $openPlaces));
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Pick a court</h1>
        <p class="text-body-secondary mb-0">{{ $facility->name }} · Tap an open court, pick the length, then {{ $free ? 'confirm' : 'continue to payment' }}.</p>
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
        <div class="col-lg-8 col-xl-7">
            <section class="card" aria-labelledby="courts-title">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-3">
                        <h2 id="courts-title" class="h3 mb-0">Courts on {{ $pickedDate }} · {{ $startsAt->format('H:i') }}</h2>
                        <a href="{{ route('booking.grid', ['facility' => $facility->id, 'date' => $startsAt->toDateString()]) }}">Change date</a>
                    </div>

                    <div data-slot-grid="#court-pick">
                        <div class="m3-slots" role="group" aria-label="Courts at {{ $startsAt->format('H:i') }}">
                            @foreach ($courts as $court)
                                @php
                                    $isPicked = $picked && $court['unit']->id === $picked['unit']->id;
                                    $isTaken = in_array($court['state'], ['booked', 'closed']) && $court['label'] !== 'Past';
                                    $otherTimes = $isTaken ? route('booking.alternatives', ['unit' => $court['unit']->id, 'starts_at' => $startsAt->format('Y-m-d H:i'), 'hours' => 1]) : null;
                                @endphp
                                <x-slot-cell :state="$isPicked ? 'selected' : $court['state']" :time="$court['unit']->name" :label="$court['label']" :href="$otherTimes" data-text="{{ $pickedDate }} · {{ $timeText }}" data-unit-id="{{ $court['unit']->id }}" />
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-lg-4 col-xl-5">
            <form action="{{ route('booking.store') }}" method="post" id="court-pick" class="card h-100" aria-labelledby="pick-title"
                  data-confirm-title="Book {{ $picked['unit']->name ?? 'this court' }}?" data-confirm="{{ $facility->name }} · {{ $pickedDate }} from {{ $startsAt->format('H:i') }}. {{ $free ? 'It is confirmed straight away.' : 'You pay at checkout next.' }}" data-confirm-ok="{{ $free ? 'Confirm booking' : 'Continue to payment' }}">
                @csrf
                <input type="hidden" name="unit_id" id="unit-id" value="{{ $picked['unit']->id ?? '' }}">
                <input type="hidden" name="starts_at" value="{{ $startsAt->format('Y-m-d H:i') }}">
                <div class="card-body d-flex flex-column">
                    <div role="status">
                        <h2 id="pick-title" class="h3 mb-1" data-summary-time>{{ $picked ? $picked['unit']->name : 'No open court' }}</h2>
                        <p class="text-body-secondary mb-4" data-summary-text>{{ $pickedDate }} · {{ $timeText }}</p>
                    </div>

                    <fieldset class="mb-3">
                        <legend class="form-label">Length</legend>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="hours" id="length-1" value="1" checked>
                                <label class="btn btn-secondary m3-pick w-100" for="length-1">1 hour</label>
                            </div>
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="hours" id="length-2" value="2" @disabled(! $canBookTwo)>
                                <label class="btn btn-secondary m3-pick w-100" for="length-2">2 hours</label>
                            </div>
                        </div>
                        @unless ($canBookTwo)
                            <p class="small text-body-secondary mt-2 mb-0">{{ $facility->name }} closes at {{ substr($facility->closes_at, 0, 5) }}, so only 1 hour is left.</p>
                        @endunless
                    </fieldset>

                    @if ($maxPax > 1)
                        <div class="mb-4" data-players data-min="{{ $minPax }}" data-max="{{ $maxPax }}">
                            <label for="players" class="form-label">How many players?</label>
                            <input type="number" id="players" name="players" class="form-control @error('players') is-invalid @enderror" value="{{ $players }}" min="1" max="{{ $maxPax }}" data-error-max="Up to {{ $maxPax }} players" inputmode="numeric" required aria-describedby="players-help @error('players') players-error @enderror">
                            @error('players')
                                <div id="players-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <p id="players-help" class="form-text mb-0">Count yourself too. {{ $facility->name }} {{ $minPax > 1 ? 'needs at least ' . $minPax . ' players.' : 'takes up to ' . $maxPax . ' players.' }}</p>

                            <fieldset class="mt-3" data-id-rows @if ($players < 2) hidden @endif>
                                <legend class="form-label">Other players' student or staff IDs</legend>
                                <p class="small text-body-secondary mb-2">Add the ones you know. Leave the rest empty.</p>
                                @for ($i = 0; $i < $idRows; $i++)
                                    <div class="mb-2" data-id-row="{{ $i }}" @if ($i >= $players - 1) hidden @endif>
                                        <label for="player-id-{{ $i }}" class="form-label small mb-1">Player {{ $i + 2 }} ID (optional)</label>
                                        <input type="text" id="player-id-{{ $i }}" name="player_ids[]" class="form-control @error('player_ids.' . $i) is-invalid @enderror" value="{{ old('player_ids.' . $i) }}" maxlength="32" autocomplete="off" autocapitalize="characters" aria-describedby="player-name-{{ $i }}" data-player-id>
                                        <p id="player-name-{{ $i }}" class="small mt-1 mb-0 {{ $errors->has('player_ids.' . $i) ? 'text-danger' : 'text-body-secondary' }}" aria-live="polite">{{ $errors->first('player_ids.' . $i) }}</p>
                                    </div>
                                @endfor
                            </fieldset>

                            <div class="mt-3">
                                <label for="open-places" class="form-label">Open places for others to join</label>
                                <input type="number" id="open-places" name="open_places" class="form-control @error('open_places') is-invalid @enderror" value="{{ $openPlaces }}" min="0" max="{{ $maxPax - $known }}" inputmode="numeric" aria-describedby="open-help @error('open_places') open-error @enderror">
                                @error('open_places')
                                    <div id="open-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <p id="open-help" class="form-text mb-0">These go on Open matches so other members can join you. Up to <span data-open-max>{{ $maxPax - $known }}</span>. Leave 0 to keep the court to yourselves.</p>
                                <p class="small text-warning mt-1 mb-0" data-short @if ($short === 0) hidden @endif aria-live="polite">You're <span data-short-count>{{ $short }}</span> short of {{ $minPax }}. Add players or open places.</p>
                            </div>
                        </div>
                    @endif

                    <dl class="mb-0 mt-auto">
                        <div class="money-row py-2">
                            <dt class="fw-normal text-body-secondary">Court · per hour</dt>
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
                    <button type="submit" class="btn btn-primary w-100 mb-2" data-busy-label="Booking…" @disabled(! $picked)>{{ $free ? 'Confirm booking' : 'Continue to payment' }}</button>
                    <p class="small text-body-secondary text-center mb-0">{{ $free ? 'Your booking is confirmed straight away.' : 'Your booking stays pending until it is paid.' }}</p>
                </div>
            </form>
        </div>
    </div>

    <x-confirm-modal />
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-unit-id]').forEach(function (slot) {
                slot.addEventListener('click', function () {
                    document.getElementById('unit-id').value = slot.dataset.unitId;
                    document.getElementById('court-pick').dataset.confirmTitle = 'Book ' + slot.querySelector('.slot-time').textContent.trim() + '?';
                });
            });

            const box = document.querySelector('[data-players]');

            if (!box) {
                return;
            }

            const players = document.getElementById('players');
            const open = document.getElementById('open-places');
            const minPax = Number(box.dataset.min);
            const maxPax = Number(box.dataset.max);

            function showPlayers() {
                const count = Math.min(maxPax, Math.max(1, Number(players.value) || 1));
                let known = 1;

                document.querySelectorAll('[data-id-row]').forEach(function (row) {
                    row.hidden = Number(row.dataset.idRow) >= count - 1;
                    if (!row.hidden && row.querySelector('input').value.trim()) {
                        known++;
                    }
                });
                document.querySelector('[data-id-rows]').hidden = count < 2;

                open.max = maxPax - known;
                document.querySelector('[data-open-max]').textContent = maxPax - known;

                const short = minPax - Math.max(count, known + (Number(open.value) || 0));
                document.querySelector('[data-short]').hidden = short <= 0;
                document.querySelector('[data-short-count]').textContent = short;
            }

            players.addEventListener('input', showPlayers);
            open.addEventListener('input', showPlayers);
            document.querySelectorAll('[data-player-id]').forEach(function (input) {
                input.addEventListener('input', showPlayers);
            });

            document.querySelectorAll('[data-player-id]').forEach(function (input) {
                input.addEventListener('change', function () {
                    const line = document.getElementById(input.getAttribute('aria-describedby'));
                    input.classList.remove('is-invalid', 'is-valid');
                    line.className = 'small mt-1 mb-0 text-body-secondary';
                    line.textContent = input.value.trim() ? 'Checking…' : '';

                    if (!input.value.trim()) {
                        return;
                    }

                    const url = '{{ route('booking.player') }}?facility={{ $facility->id }}&id=' + encodeURIComponent(input.value.trim());

                    fetch(url, { headers: { Accept: 'application/json' } })
                        .then(function (response) {
                            return response.json();
                        })
                        .then(function (result) {
                            input.classList.add(result.ok ? 'is-valid' : 'is-invalid');
                            line.className = 'small mt-1 mb-0 ' + (result.ok ? 'text-success' : 'text-danger');
                            line.textContent = result.ok ? 'Found: ' + result.name : (result.message || 'Check the ID and try again.');
                        })
                        .catch(function () {
                            line.textContent = 'Could not check this ID right now. We check it again when you book.';
                        });
                });
            });
        });
    </script>
@endpush
