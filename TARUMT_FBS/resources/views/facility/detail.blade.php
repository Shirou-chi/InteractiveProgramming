@extends('layouts.member')

@section('title', $facility->name)

@php
    $lowest = $facility->lowestPaidPrice();
    $per = $facility->booking_mode === 'shared' ? 'session' : 'hour';
    $activeUnits = $facility->units->where('is_active', true);
    $slotsByUnit = collect($slots)->groupBy('unit');
    $isToday = $date === today()->toDateString();
    $banned = $eligibility && ! empty($eligibility['banned']);

    if ($yourPrice === null) {
        $yourPriceLabel = 'Not open to your role';
    } elseif ($yourPrice > 0) {
        $yourPriceLabel = 'RM' . $yourPrice . ' per ' . $per;
    } else {
        $yourPriceLabel = 'Free';
    }
@endphp

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">{{ $facility->name }}</h1>
            <p class="text-body-secondary mb-0">{{ $facility->building }}, {{ $facility->floorName() }} · {{ $facility->sizeLabel() }} · {{ $bookingLabel }} · {{ $activeUnits->min('min_pax') }}-{{ $activeUnits->max('max_pax') }} players</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($banned)
                <span class="btn btn-secondary disabled" aria-disabled="true">Request for an event</span>
                <span class="btn btn-primary disabled" aria-disabled="true">See times and book</span>
            @else
                <a href="{{ route('booking.event-request') }}" class="btn btn-secondary">Request for an event</a>
                <a href="{{ route('booking.grid', $facility) }}" class="btn btn-primary">See times and book</a>
            @endif
        </div>
    </header>

    @if ($banned)
        <div class="alert alert-danger" role="alert">
            You are banned from booking
            @if ($eligibility['banUntil'] ?? null)
                until {{ date('j M Y, H:i', strtotime($eligibility['banUntil'])) }}.
            @else
                until further notice.
            @endif
        </div>
    @endif

    <div class="row g-2 g-md-3 mb-4 mb-md-5">
        <div class="col-12">
            @if ($facility->photoUrl())
                <img src="{{ $facility->photoUrl() }}" alt="{{ $facility->name }}, {{ $facility->building }}" class="m2-photo-lg rounded-4">
            @else
                <div class="m2-photo-lg rounded-4 photo-tile-placeholder m2-dashed" role="img" aria-label="No photo yet"></div>
            @endif
        </div>
    </div>

    <div class="row g-4 g-xl-5">
        <div class="col-lg-5 card-stack order-lg-last">
            <section class="card" aria-labelledby="today-title">
                <div class="card-body">
                    <h2 id="today-title" class="h3 mb-2">{{ $isToday ? "Today's times" : 'Times on ' . date('D j M', strtotime($date)) }}</h2>
                    <form method="get" action="{{ route('facility.detail', $facility) }}" class="d-flex flex-wrap align-items-end gap-2 mb-3">
                        <div>
                            <label for="date" class="form-label">Date</label>
                            <input type="date" id="date" name="date" class="form-control" value="{{ $date }}" min="{{ today()->toDateString() }}" max="{{ today()->addDays(7)->toDateString() }}" required>
                        </div>
                        <button type="submit" class="btn btn-secondary">Show</button>
                    </form>
                    @forelse ($slotsByUnit as $unit => $unitSlots)
                        <div class="py-2 {{ $loop->last ? '' : 'border-bottom' }}">
                            <p class="fw-semibold mb-2">{{ $unit }}</p>
                            <ul class="list-unstyled d-flex flex-wrap column-gap-3 row-gap-1 small font-monospace mb-0">
                                @foreach ($unitSlots as $slot)
                                    <li class="{{ $slot['available'] ? 'text-body' : 'text-warning' }}">{{ substr($slot['startsAt'], 11, 5) }}-{{ substr($slot['endsAt'], 11, 5) }}{{ $slot['available'] && $slot['spotsLeft'] !== null ? ' · ' . $slot['spotsLeft'] . ' spots' : '' }}{{ $slot['reason'] ? ' · ' . $slot['reason'] : '' }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @empty
                        <p class="text-body-secondary mb-0">No times on this day.</p>
                    @endforelse
                </div>
                @if (! $banned && $facility->prices->isNotEmpty())
                    <div class="card-footer small px-4 py-3">
                        <a href="{{ route('booking.grid', ['facility' => $facility, 'date' => $date]) }}" class="text-body">Book a time on {{ date('D j M', strtotime($date)) }}</a>
                    </div>
                @endif
            </section>

            <section class="card" aria-labelledby="rules-title">
                <div class="card-body">
                    <h2 id="rules-title" class="h3 mb-2">Rules</h2>
                    <ul class="list-unstyled mb-0">
                        @foreach (array_slice($rules, 0, 5) as $rule)
                            <li class="d-flex align-items-start gap-3 py-2">
                                <i class="bi {{ $rule['icon'] }} text-body-secondary" aria-hidden="true"></i>
                                <span>{{ $rule['text'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <ul id="more-rules" class="collapse list-unstyled mb-0">
                        @foreach (array_slice($rules, 5) as $rule)
                            <li class="d-flex align-items-start gap-3 py-2">
                                <i class="bi {{ $rule['icon'] }} text-body-secondary" aria-hidden="true"></i>
                                <span>{{ $rule['text'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <button class="btn btn-link p-0 mt-2 text-body text-decoration-underline" type="button"
                            data-bs-toggle="collapse" data-bs-target="#more-rules" aria-expanded="false" aria-controls="more-rules">
                        More rules ({{ count($rules) - 5 }})
                    </button>
                </div>
            </section>
        </div>

        <div class="col-lg-7 card-stack">
            <section class="card" aria-labelledby="price-title">
                <div class="card-body">
                    <h2 id="price-title" class="h3 mb-3">Price</h2>
                    @if ($eligibility)
                        <p class="fs-5 fw-semibold mb-3">Your price: {{ $yourPriceLabel }}</p>
                    @elseif (auth()->guest())
                        <p class="small text-body-secondary mb-3"><a href="{{ route('login') }}">Log in</a> to see your own price. See all prices below.</p>
                    @else
                        <p class="small text-body-secondary mb-3">We can't load your price right now. See all prices below.</p>
                    @endif
                    <div class="money-row">
                        <span>Students and staff</span>
                        <span class="money-row-amount fs-3">Free</span>
                    </div>
                    @if ($facility->prices->isEmpty())
                        <p class="mt-2 mb-0">Events only. Request an event for a quote.</p>
                    @elseif ($lowest)
                        <div class="money-row">
                            <span>Alumni and public, from</span>
                            <span class="money-row-amount fs-3">RM{{ $lowest }} <span class="fs-6 text-body-secondary">/ {{ $per }}</span></span>
                        </div>
                    @endif
                    <p class="small text-body-secondary mt-2 mb-3">Before SST 6% and the RM2.00 platform fee. Checkout shows the full total first.</p>

                    <button class="btn btn-link p-0 text-body text-decoration-underline" type="button"
                            data-bs-toggle="collapse" data-bs-target="#all-prices" aria-expanded="{{ $eligibility ? 'false' : 'true' }}" aria-controls="all-prices">
                        All prices
                    </button>
                    <div id="all-prices" class="collapse {{ $eligibility ? '' : 'show' }}">
                        <div class="table-responsive mt-3">
                            <table class="table align-middle text-nowrap mb-0">
                                <thead>
                                    <tr class="overline">
                                        <th scope="col">Role</th>
                                        <th scope="col" class="text-end">Weekday</th>
                                        <th scope="col" class="text-end">Weekend</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($prices as $row)
                                        <tr>
                                            <th scope="row" class="fw-normal">
                                                <x-status-badge :type="$row['role']" />
                                            </th>
                                            @foreach (['weekday', 'weekend'] as $band)
                                                <td class="text-end {{ $row[$band] === 'Not open' ? 'text-body-secondary' : 'font-monospace' }}">{{ $row[$band] }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card flex-grow-0" aria-labelledby="rent-title">
                <div class="card-body">
                    <h2 id="rent-title" class="h3 mb-2">Rent at the counter</h2>
                    @forelse ($facility->equipment as $item)
                        <div class="money-row money-row-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            <span>{{ $item->name }}</span>
                            <span class="money-row-amount">RM{{ $item->rental_price }}</span>
                            <span class="small text-body-secondary">{{ $item->stock }} left</span>
                        </div>
                    @empty
                        <p class="text-body-secondary mb-0">Nothing to rent here.</p>
                    @endforelse
                </div>
                <div class="card-footer small text-body-secondary px-4 py-3">
                    Something broken? <a href="{{ route('facility.report-damage', ['facility' => $facility->id]) }}" class="text-body">Report damage</a>
                </div>
            </section>
        </div>
    </div>
@endsection
