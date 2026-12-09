@extends('layouts.admin')

@section('title', 'Opening hours')

@section('content')
    <header class="mb-4">
        <h1 class="mb-1">Opening hours</h1>
        <p class="text-body-secondary mb-0">Set daily opening and closing times for each facility.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    <form id="schedule-facility-form" method="get" action="{{ route('facility.admin.schedule') }}" class="card mb-4">
        <div class="card-body">
            <x-facility-picker id="schedule-facility" name="facility" :facilities="$facilities" :selected="$facility->id" />
        </div>
    </form>

    <div class="row g-4">
        <div class="col-xl-5">
            <form id="schedule-form" class="card h-100" data-focus-error method="post" action="{{ route('facility.admin.schedule.update', $facility) }}" aria-labelledby="hours-title">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <h2 id="hours-title" class="h3 mb-1">{{ $facility->name }}</h2>
                    <p class="text-body-secondary mb-4">{{ $facility->building }} · {{ $bookingLabel }}</p>
                    <h3 class="h5 mb-3">Daily hours</h3>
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
                    <p class="small text-body-secondary mt-3 mb-0">These hours apply every day. Upcoming bookings must fit within the new hours.</p>
                </div>
                <div class="card-footer d-flex flex-wrap justify-content-end gap-2 px-4 py-3">
                    <a href="{{ route('facility.admin.schedule', ['facility' => $facility->id]) }}" class="btn btn-secondary">Discard changes</a>
                    <button type="submit" class="btn btn-primary">Save hours</button>
                </div>
            </form>
        </div>

        <div class="col-xl-7">
            <section class="card h-100" aria-labelledby="slots-title">
                <div class="card-body">
                    <h2 id="slots-title" class="h3 mb-1">Booking slots</h2>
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

@push('scripts')
    <script>
        document.querySelector('#schedule-facility-form input[name="facility"]')?.addEventListener('change', (event) => {
            if (event.target.value) event.target.form.requestSubmit();
        });
    </script>
@endpush
