@extends('layouts.admin')

@section('title', 'Opening hours')

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Opening hours: {{ $facility->name }}</h1>
            <p class="text-body-secondary mb-0">{{ $facility->building }}. Every day uses the same opening hours. Bookings are {{ $bookingLabel }}.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="submit" form="schedule-form" class="btn btn-primary">Save schedule</button>
        </div>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    <form method="get" action="{{ route('facility.admin.schedule') }}" class="row g-2 align-items-end d-md-none mb-4">
        <div class="col">
            <x-dropdown label="Facility" name="facility" id="facility-picker" :options="$facilities->mapWithKeys(fn ($item) => [$item->id => $item->name . ' · ' . $item->building])->all()" :selected="$facility->id" />
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-secondary">Show</button>
        </div>
    </form>

    <div class="d-none d-md-flex flex-wrap gap-2 mb-4 mb-md-5" role="group" aria-label="Facility">
        @foreach ($facilities as $item)
            @php $active = $item->id === $facility->id; @endphp
            <a href="{{ route('facility.admin.schedule', ['facility' => $item->id]) }}" class="btn btn-sm chip {{ $active ? 'active' : '' }}"
               @if ($active) aria-current="page" @endif>{{ $item->name }} · {{ $item->building }}</a>
        @endforeach
    </div>

    <div class="row g-4 g-xl-5">
        <div class="col-xl-5">
            <form id="schedule-form" class="card h-100" data-focus-error method="post" action="{{ route('facility.admin.schedule.update', $facility) }}" aria-labelledby="hours-title">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <h2 id="hours-title" class="h3 mb-3">Open times</h2>
                    <div class="row g-3">
                        <div class="col-6">
                            <label for="opens-at" class="form-label">Opens</label>
                            <input type="time" id="opens-at" name="opens_at" class="form-control @error('opens_at') is-invalid @enderror" value="{{ old('opens_at', substr($facility->opens_at, 0, 5)) }}" @error('opens_at') aria-invalid="true" aria-describedby="opens-at-error" @enderror>
                            @error('opens_at')
                                <div id="opens-at-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-6">
                            <label for="closes-at" class="form-label">Closes</label>
                            <input type="time" id="closes-at" name="closes_at" class="form-control @error('closes_at') is-invalid @enderror" value="{{ old('closes_at', substr($facility->closes_at, 0, 5)) }}" @error('closes_at') aria-invalid="true" aria-describedby="closes-at-error" @enderror>
                            @error('closes_at')
                                <div id="closes-at-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <p class="small text-body-secondary mt-3 mb-0">You can't save hours that leave an upcoming booking outside them.</p>
                </div>
            </form>
        </div>

        <div class="col-xl-7">
            <section class="card h-100" aria-labelledby="slots-title">
                <div class="card-body">
                    <h2 id="slots-title" class="h3 mb-1">Slots members see</h2>
                    <p class="small text-body-secondary mb-2">
                        @if ($facility->booking_mode === 'shared')
                            Shared: members book one spot in a fixed 1-hour session.
                        @else
                            Unit-Based: members book a whole unit for 1 hour. Each active unit gets these slots.
                        @endif
                    </p>

                    @forelse ($slots as $slot)
                        <div class="money-row py-2 {{ $loop->last ? '' : 'border-bottom' }}">
                            <span>
                                <span class="fw-medium">{{ $facility->booking_mode === 'shared' ? 'Session' : 'Slot' }} {{ $loop->iteration }}</span>
                                <span class="small font-monospace text-body-secondary text-nowrap ms-2">{{ $slot['starts_at']->format('H:i') }}-{{ $slot['ends_at']->format('H:i') }}</span>
                            </span>
                            @if (isset($slot['spots']))
                                <span class="money-row-amount">{{ $slot['spots'] }} spots</span>
                            @endif
                        </div>
                    @empty
                        <p class="text-body-secondary mb-0">No slots. Add an active unit, or make the opening hours long enough for one slot.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
