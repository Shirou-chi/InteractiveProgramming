{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@extends('layouts.member')

@section('title', $facility->name)

@php
    $per = $facility->booking_mode === 'shared' ? 'session' : 'hour';
    $activeUnits = $facility->units->where('is_active', true);
    $isToday = $date === today()->toDateString();
    $banned = $eligibility && ! empty($eligibility['banned']);
    $galleryPhotos = collect();

    if ($coverPhoto = $facility->photoUrl()) {
        $galleryPhotos->push(['src' => $coverPhoto, 'alt' => $facility->name . ' cover photo']);
    }

    $galleryPhotoNumber = 0;
    foreach ($facility->galleryPhotoUrls() as $url) {
        $galleryPhotoNumber++;
        $galleryPhotos->push(['src' => $url, 'alt' => $facility->name . ' gallery photo ' . $galleryPhotoNumber]);
    }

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
                <a href="{{ route('booking.event-request', ['facility' => $facility->id, 'from' => 'facility']) }}" class="btn btn-secondary">Request for an event</a>
                <a href="{{ route('booking.grid', $facility) }}" class="btn btn-primary">See times and book</a>
            @endif
        </div>
    </header>

    @if ($facility->equipment->isNotEmpty() && ! $banned)
        <div class="alert alert-info d-flex flex-wrap align-items-center gap-3 mb-4" role="note">
            <i class="bi bi-bag-plus fs-4" aria-hidden="true"></i>
            <div class="flex-grow-1">
                <strong>Equipment rental is available here.</strong>
                <span class="d-block small">After your booking is confirmed, find it in My bookings and choose Rent equipment. The rental will be linked to that booking.</span>
            </div>
        </div>
    @endif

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

    @if ($galleryPhotos->isNotEmpty())
        <section class="mb-4 mb-md-5" aria-labelledby="facility-gallery-title">
            <div class="d-flex align-items-end justify-content-between gap-3 mb-3">
                <div>
                    <h2 id="facility-gallery-title" class="h3 mb-1">Photos</h2>
                    <p class="small text-body-secondary mb-0">{{ $galleryPhotos->count() }} {{ $galleryPhotos->count() === 1 ? 'photo' : 'photos' }} · Select a photo to view it larger</p>
                </div>
            </div>
            <div class="public-facility-gallery-grid">
                @foreach ($galleryPhotos as $photo)
                    <div class="public-facility-gallery-item">
                        <x-facility-photo-thumbnail class="public-gallery-photo" :src="$photo['src']" :alt="$photo['alt']" image-class="public-gallery-image" />
                    </div>
                @endforeach
            </div>
            <x-facility-photo-viewer />
        </section>
    @endif

    <section class="card mb-4 mb-md-5" aria-labelledby="today-title" data-live-schedule="{{ route('facility.schedule', ['facility' => $facility, 'date' => $date]) }}">
        <div class="card-body">
            <h2 id="today-title" class="h3 mb-2">{{ $isToday ? "Today's times" : 'Times on ' . date('D j M', strtotime($date)) }}</h2>
            <form method="get" action="{{ route('facility.detail', $facility) }}" id="date-form" class="d-flex flex-wrap align-items-end gap-2 mb-3">
                <x-date-picker name="date" label="Date" :value="$date" :min="today()->toDateString()" :max="today()->addDays(7)->toDateString()" required />
                <noscript><button type="submit" class="btn btn-secondary">Show</button></noscript>
            </form>
            @include('facility.partials.schedule-grid', ['grid' => $grid])
        </div>
        @if (! $banned && $facility->prices->isNotEmpty())
            <div class="card-footer small px-4 py-3">
                <a href="{{ route('booking.grid', ['facility' => $facility, 'date' => $date]) }}" class="text-body">Book a time on {{ date('D j M', strtotime($date)) }}</a>
            </div>
        @endif
    </section>

    <div class="row g-4 g-xl-5">
        <div class="col-lg-5 card-stack order-lg-last">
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

@push('scripts')
    <script>
        document.getElementById('date-form').addEventListener('change', function (event) {
            event.currentTarget.requestSubmit();
        });
    </script>
@endpush
