{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@extends('layouts.member')

@section('title', 'Facilities')

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Facilities</h1>
        <p class="text-body-secondary mb-0">{{ $total }} {{ Str::plural('facility', $total) }} in {{ $venues->count() }} {{ Str::plural('venue', $venues->count()) }}. Students and staff book for free. Prices shown are the lowest for alumni and public, before SST and the platform fee.</p>
    </header>

    <form class="mb-5" role="search" action="{{ route('facility.browse') }}">
        <div class="d-flex gap-2 mb-3">
            <div class="position-relative flex-grow-1">
                <label for="facility-search" class="visually-hidden">Search facilities</label>
                <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3 text-body-secondary" aria-hidden="true"></i>
                <input id="facility-search" type="search" name="q" value="{{ $q }}" maxlength="100" class="form-control ps-5" placeholder="Badminton, gym, pool...">
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2" role="group" aria-label="Category">
            <input type="radio" class="btn-check" name="category" id="category-filter-all" value="" @checked($category === null) onchange="this.form.submit()">
            <label class="btn btn-sm chip" for="category-filter-all">All categories</label>
            @foreach ($categories as $item)
                <input type="radio" class="btn-check" name="category" id="category-filter-{{ $item->id }}" value="{{ $item->id }}" @checked($category == $item->id) onchange="this.form.submit()">
                <label class="btn btn-sm chip" for="category-filter-{{ $item->id }}">{{ $item->name }}</label>
            @endforeach
            <div class="form-check form-switch mb-0 ms-sm-2">
                <input class="form-check-input" type="checkbox" role="switch" id="only-mine" name="mine" value="1" @checked($mine) onchange="this.form.submit()">
                <label class="form-check-label small" for="only-mine">Only what I can book</label>
            </div>
        </div>
    </form>

    @forelse ($venues as $venue => $floors)
        @php $count = $floors->sum(fn ($items) => $items->count()); @endphp
        <section class="mb-5" aria-labelledby="venue-{{ $loop->index }}">
            <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-3">
                <h2 id="venue-{{ $loop->index }}" class="h3 mb-0">{{ $venue }}</h2>
                <span class="small text-body-secondary">{{ $count }} {{ Str::plural('facility', $count) }} · {{ $floors->count() }} {{ Str::plural('floor', $floors->count()) }}</span>
            </div>

            <div class="card px-3 px-md-4 pb-2">
                @foreach ($floors as $floor => $facilities)
                    <h3 class="d-flex align-items-center gap-3 fs-6 fw-medium text-primary mb-0 pt-4 pb-1">
                        {{ $venue }} · {{ $floor }}
                        <span class="flex-grow-1 border-top border-primary border-opacity-25" aria-hidden="true"></span>
                    </h3>
                    <ul class="list-unstyled mb-0">
                        @foreach ($facilities as $facility)
                            @php
                                $lowest = $facility->lowestPaidPrice();
                                $eventsOnly = $facility->prices->isEmpty();
                                $restricted = ! $eventsOnly && empty($facility->outsiderRoles());
                                $viewerLocked = $restricted && ! in_array($viewerRole, ['student', 'staff']);
                            @endphp
                            <li class="py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                                <div class="row g-3 align-items-center">
                                    <div class="col-auto">
                                        @if ($facility->photoUrl())
                                            <img src="{{ $facility->photoUrl() }}" alt="{{ $facility->name }}, {{ $venue }}"
                                                 class="m2-thumb rounded-2" width="88" height="60" loading="lazy">
                                        @else
                                            <div class="m2-thumb rounded-2 photo-tile-placeholder m2-dashed" role="img" aria-label="No photo yet"></div>
                                        @endif
                                    </div>
                                    <div class="col">
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                            <h4 class="mb-0">{{ $facility->name }}</h4>
                                            @if ($facility->booking_mode === 'shared')
                                                <x-status-badge type="shared" label="Shared session" />
                                            @endif
                                            @if ($restricted)
                                                <x-status-badge type="staff" label="Students & Staff only" />
                                            @endif
                                        </div>
                                        <p class="small text-body-secondary mb-0">{{ $facility->sizeLabel() }}</p>
                                    </div>
                                    <div class="col-6 col-md-3 col-xl-2 text-md-end">
                                        @if ($eventsOnly)
                                            <x-status-badge type="info" label="Events only" />
                                        @elseif ($lowest)
                                            <span class="money-row-amount">RM{{ $lowest }} {{ $facility->booking_mode === 'shared' ? '/ session' : '/ h' }}</span>
                                        @elseif (! $viewerLocked)
                                            <span class="money-row-amount">Free</span>
                                        @endif
                                    </div>
                                    <div class="col-6 col-md-4 col-xl-3 text-end">
                                        @if ($eventsOnly)
                                            <a href="{{ route('booking.event-request') }}" class="btn btn-sm btn-secondary">Request for an event</a>
                                        @else
                                            <a href="{{ route('facility.detail', $facility) }}" class="btn btn-sm btn-secondary">See times</a>
                                            @if ($viewerLocked)
                                                <span class="d-block small text-body-secondary mt-1"><i class="bi bi-lock me-1" aria-hidden="true"></i>You can't book this</span>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </section>
    @empty
        <p class="text-body-secondary">No facilities match your search.</p>
    @endforelse

    @if ($facilityPages->hasPages())
        <div class="mt-4">{{ $facilityPages->links('pagination::bootstrap-5') }}</div>
    @endif
@endsection
