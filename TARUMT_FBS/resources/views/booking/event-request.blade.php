@extends('layouts.member')

@section('title', isset($event) ? 'Move event' : 'Event request')

@php
    $event = $event ?? null;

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

    $pickedVenue = $event ? $event->unit_id : (old('unit_id') ?: array_key_first($venues));
    $venueHours = $hours[$pickedVenue] ?? null;
    $from = old('from', $event ? $event->starts_at->format('H:i') : '09:00');
    $to = old('to', $event ? $event->ends_at->format('H:i') : '12:00');
    $date = old('date', $event ? $event->starts_at->toDateString() : '');

    if ($venueHours && ($from < $venueHours['opens'] || $from > $venueHours['lastStart'])) {
        $from = $venueHours['opens'];
    }
    if ($venueHours && ($to < $venueHours['firstEnd'] || $to > $venueHours['closes'])) {
        $to = $venueHours['closes'];
    }

    $venueData = [];
    foreach ($hours as $unitId => $venue) {
        $venueData[$unitId] = ['opens' => $venue['opens'], 'closes' => $venue['closes'], 'hours-text' => $venue['text']];
    }
    $firstHour = $hours ? min(array_map(fn ($venue) => (int) substr($venue['opens'], 0, 2), $hours)) : 9;
    $lastHour = $hours ? max(array_map(fn ($venue) => (int) substr($venue['closes'], 0, 2), $hours)) : 21;
    $hourText = fn ($hour) => \Illuminate\Support\Carbon::createFromTime($hour)->format('g:i A');
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        @if ($event)
            <h1 class="mb-2">Move your event</h1>
            <p class="text-body-secondary mb-0">{{ $event->purpose }} · {{ $event->unit->facility->name }} {{ $event->unit->name }} · now {{ $event->starts_at->format('D j M Y') }}, <span class="font-monospace text-nowrap">{{ $event->starts_at->format('g:i A') }}-{{ $event->ends_at->format('g:i A') }}</span></p>
        @else
            <h1 class="mb-2">Request a venue for an event</h1>
            <p class="text-body-secondary mb-0">You can start a request from any facility page. The Sports Office replies here, usually within 3 working days.</p>
        @endif
        <a href="{{ route('booking.event-status') }}" class="btn btn-secondary btn-sm mt-3">My requests</a>
    </header>

    <div class="row g-4 g-xl-5">
        <div class="col-lg-7">
            <form action="{{ $event ? route('booking.event-reschedule.store', ['booking' => $event->id]) : route('booking.event-request.store') }}" method="post" class="card h-100" aria-labelledby="form-title" data-focus-error
                  data-confirm-title="{{ $event ? 'Move this event?' : 'Send this request?' }}" data-confirm="{{ $event ? 'The new date and time replace the current one.' . ($event->approved_by ? ' Your payment due dates move with it.' : ' The Sports Office reviews it with your request.') : 'The Sports Office reviews it, usually within 3 working days. If it is approved, you pay a 50% deposit.' }}" data-confirm-ok="{{ $event ? 'Move event' : 'Send request' }}">
                @csrf
                <div class="card-body">
                    <h2 id="form-title" class="h3 mb-3">{{ $event ? 'New date and time' : 'Your event' }}</h2>

                    @if ($event)
                        @if ($event->approved_by)
                            <p class="small text-body-secondary">This event is approved, so its price is set. Keep it {{ $event->starts_at->diffInHours($event->ends_at) }} hours long and on a {{ $event->starts_at->isWeekend() ? 'weekend' : 'weekday' }}. Your payment due dates move with it.</p>
                        @else
                            <p class="small text-body-secondary">The Sports Office reviews the new time with your request.</p>
                        @endif
                    @else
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
                            <x-dropdown label="Venue" name="unit_id" :options="$venues" :selected="old('unit_id')" :option-data="$venueData" class="mb-3" />
                            @error('unit_id')
                                <p class="text-danger small mt-n2 mb-3">{{ $message }}</p>
                            @enderror
                        @endif
                    @endif

                    <div class="row g-3 mb-3">
                        <div class="col-sm-4">
                            <label for="event-date" class="form-label">Date</label>
                            <input type="date" id="event-date" name="date" class="form-control @error('date') is-invalid @enderror" value="{{ $date }}" min="{{ today()->addDay()->toDateString() }}" required @error('date') aria-describedby="date-error" @enderror>
                            @error('date')
                                <div id="date-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-6 col-sm-4">
                            <label for="time-from" class="form-label">From</label>
                            <select id="time-from" name="from" class="form-select @error('from') is-invalid @enderror" required aria-describedby="{{ $errors->has('from') ? 'from-error ' : '' }}time-help" data-hour-from>
                                @for ($hour = $firstHour; $hour < $lastHour; $hour++)
                                    @php $value = sprintf('%02d:00', $hour); @endphp
                                    <option value="{{ $value }}" @selected($value === $from) @disabled($venueHours && ($value < $venueHours['opens'] || $value > $venueHours['lastStart']))>{{ $hourText($hour) }}</option>
                                @endfor
                            </select>
                            @error('from')
                                <div id="from-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-6 col-sm-4">
                            <label for="time-to" class="form-label">To</label>
                            <select id="time-to" name="to" class="form-select @error('to') is-invalid @enderror" required aria-describedby="{{ $errors->has('to') ? 'to-error ' : '' }}time-help" data-hour-to>
                                @for ($hour = $firstHour + 1; $hour <= $lastHour; $hour++)
                                    @php $value = sprintf('%02d:00', $hour); @endphp
                                    <option value="{{ $value }}" @selected($value === $to) @disabled($venueHours && ($value < $venueHours['firstEnd'] || $value > $venueHours['closes']))>{{ $hourText($hour) }}</option>
                                @endfor
                            </select>
                            @error('to')
                                <div id="to-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <p id="time-help" class="small text-body-secondary mb-0">
                        <span data-hours-text>{{ $venueHours['text'] ?? 'Whole hours only.' }}</span>
                        We check closures and other bookings when you send it.
                    </p>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    @if ($event)
                        <button type="submit" class="btn btn-primary" data-busy-label="Moving…">Move event</button>
                        <a href="{{ route('booking.event-status') }}" class="btn btn-secondary">Keep current time</a>
                    @else
                        <button type="submit" class="btn btn-primary" data-busy-label="Sending…" @disabled(empty($venues))>Send request</button>
                    @endif
                </div>
            </form>
        </div>

        @unless ($event)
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
        @endunless
    </div>

    <x-confirm-modal />
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const venue = document.querySelector('input[name="unit_id"]');

            if (!venue) {
                return;
            }

            function limitHours(select, isOpen) {
                select.querySelectorAll('option').forEach(function (option) {
                    option.disabled = !isOpen(option.value);
                });

                if (select.selectedOptions[0] && select.selectedOptions[0].disabled) {
                    const first = select.querySelector('option:not(:disabled)');
                    select.value = first ? first.value : '';
                }
            }

            function showHours() {
                const picked = venue.closest('.form-dropdown').querySelector('.dropdown-item[data-value="' + venue.value + '"]');

                if (!picked || !picked.dataset.opens) {
                    return;
                }

                const opens = picked.dataset.opens;
                const closes = picked.dataset.closes;
                limitHours(document.querySelector('[data-hour-from]'), function (hour) {
                    return hour >= opens && hour < closes;
                });
                limitHours(document.querySelector('[data-hour-to]'), function (hour) {
                    return hour > opens && hour <= closes;
                });
                document.querySelector('[data-hours-text]').textContent = picked.dataset.hoursText;
            }

            venue.closest('.form-dropdown').querySelector('.dropdown-menu').addEventListener('click', showHours);
        });
    </script>
@endpush
