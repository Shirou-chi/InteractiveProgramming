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
    $missing = max(0, $minPax - $players);
    $fill = old('fill');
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
                <div>{{ $hold['label'] }} (<a href="{{ $hold['pay'] }}">Pay now</a> / <a href="{{ $hold['cancel'] }}">Cancel</a>)</div>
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
            <form action="{{ route('booking.store') }}" method="post" id="court-pick" class="card h-100" aria-labelledby="pick-title">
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
                        <div class="mb-4" data-players data-min="{{ $minPax }}">
                            <label for="players" class="form-label">How many players?</label>
                            <input type="number" id="players" name="players" class="form-control @error('players') is-invalid @enderror" value="{{ $players }}" min="1" max="{{ $maxPax }}" inputmode="numeric" required aria-describedby="players-help @error('players') players-error @enderror">
                            @error('players')
                                <div id="players-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <p id="players-help" class="form-text mb-0">Count yourself too. {{ $facility->name }} {{ $minPax > 1 ? 'needs at least ' . $minPax . ' players.' : 'takes up to ' . $maxPax . ' players.' }}</p>

                            @if ($minPax > 1)
                                <fieldset class="mt-3" data-missing @if ($missing === 0) hidden @endif>
                                    <legend class="form-label">You're <span data-missing-count>{{ $missing }}</span> short. Fill the empty places:</legend>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="fill" id="fill-ids" value="ids" @checked($fill === 'ids')>
                                        <label class="form-check-label" for="fill-ids">Add them by student or staff ID</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="fill" id="fill-match" value="match" @checked($fill === 'match')>
                                        <label class="form-check-label" for="fill-match">Post the empty places as an open match</label>
                                    </div>
                                    @error('fill')
                                        <p class="small text-danger mt-1 mb-0">{{ $message }}</p>
                                    @enderror

                                    <div class="mt-3" data-fill-ids @if ($fill !== 'ids') hidden @endif>
                                        @for ($i = 0; $i < $minPax - 1; $i++)
                                            <div class="mb-2" data-id-row="{{ $i }}" @if ($i >= $missing) hidden @endif>
                                                <label for="player-id-{{ $i }}" class="form-label small mb-1">Player {{ $i + 2 }} student or staff ID</label>
                                                <input type="text" id="player-id-{{ $i }}" name="player_ids[]" class="form-control @error('player_ids.' . $i) is-invalid @enderror" value="{{ old('player_ids.' . $i) }}" maxlength="32" autocomplete="off" autocapitalize="characters" aria-describedby="player-name-{{ $i }}" data-player-id>
                                                <p id="player-name-{{ $i }}" class="small mt-1 mb-0 {{ $errors->has('player_ids.' . $i) ? 'text-danger' : 'text-body-secondary' }}" aria-live="polite">{{ $errors->first('player_ids.' . $i) }}</p>
                                            </div>
                                        @endfor
                                    </div>
                                    <p class="small text-body-secondary mt-2 mb-0" data-fill-match @if ($fill !== 'match') hidden @endif>The empty places go on Open matches so other members can join you.</p>
                                </fieldset>
                            @endif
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
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-unit-id]').forEach(function (slot) {
                slot.addEventListener('click', function () {
                    document.getElementById('unit-id').value = slot.dataset.unitId;
                });
            });

            const box = document.querySelector('[data-players]');
            const missingBox = document.querySelector('[data-missing]');

            if (!box || !missingBox) {
                return;
            }

            const players = document.getElementById('players');
            const idsBox = document.querySelector('[data-fill-ids]');
            const matchText = document.querySelector('[data-fill-match]');

            function showMissing() {
                const missing = Math.max(0, Number(box.dataset.min) - (Number(players.value) || 1));
                missingBox.hidden = missing === 0;
                missingBox.querySelector('[data-missing-count]').textContent = missing;
                document.querySelectorAll('[data-id-row]').forEach(function (row) {
                    row.hidden = Number(row.dataset.idRow) >= missing;
                });
                idsBox.hidden = !document.getElementById('fill-ids').checked;
                matchText.hidden = !document.getElementById('fill-match').checked;
            }

            players.addEventListener('input', showMissing);
            document.querySelectorAll('input[name="fill"]').forEach(function (radio) {
                radio.addEventListener('change', showMissing);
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
