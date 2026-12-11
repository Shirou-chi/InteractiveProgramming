{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@extends('layouts.member')

@section('title', 'Report damage')

@php
    $facilityOptions = [];
    $unitOptions = [];
    $unitFacilities = [];
    foreach ($facilities as $facility) {
        $facilityOptions[$facility->id] = $facility->name . ' · ' . $facility->building;
        foreach ($facility->units as $unit) {
            $unitOptions[$unit->id] = $facility->name . ' · ' . $unit->name;
            $unitFacilities[$unit->id] = $facility->id;
        }
    }

    $bookingOptions = [];
    $bookingPlaces = [];
    foreach ($bookings as $booking) {
        $bookingOptions[$booking->id] = $booking->unit->facility->name . ' · ' . $booking->unit->name . ' · ' . $booking->starts_at->format('D j M H:i');
        $bookingPlaces[$booking->id] = [
            'facility' => $booking->unit->facility->name . ' · ' . $booking->unit->facility->building,
            'unit' => $booking->unit->name,
        ];
    }

    if (in_array(old('mode'), ['booking', 'spotted'], true)) {
        $mode = old('mode');
    }

    $pickedBooking = is_numeric(old('booking_id')) ? (int) old('booking_id') : $bookingId;
    $pickedPlace = $bookingPlaces[$pickedBooking] ?? ['facility' => 'Pick a booking first', 'unit' => 'Pick a booking first'];

    $nextSteps = [
        ['when' => 'After submitting', 'title' => 'Pending review', 'text' => 'An admin checks the report. The unit remains bookable for now.'],
        ['when' => 'If confirmed', 'title' => 'Under repair', 'text' => 'The unit is closed to new bookings until the repair is resolved.'],
        ['when' => 'When fixed', 'title' => 'Resolved', 'text' => 'The repair closure ends and the unit can be booked again.'],
    ];
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Report damage</h1>
        <p class="text-body-secondary mb-0">An admin reviews your report before closing the unit. Reporting never costs you anything.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-lg-7">
            <section class="card h-100" aria-labelledby="form-title">
                <div class="card-body pb-0">
                    <h2 id="form-title" class="h3 mb-3">What's broken?</h2>
                    @error('mode')
                        <div class="alert alert-danger" role="alert">{{ $message }}</div>
                    @enderror
                    <div class="d-flex flex-wrap gap-2" role="tablist" aria-label="How do you want to report?">
                        <button type="button" id="mode-booking-tab" @class(['btn btn-sm chip', 'active' => $mode === 'booking']) data-bs-toggle="tab" data-bs-target="#mode-booking"
                                role="tab" aria-controls="mode-booking" aria-selected="{{ $mode === 'booking' ? 'true' : 'false' }}" @if ($mode !== 'booking') tabindex="-1" @endif>Report for my booking</button>
                        <button type="button" id="mode-spotted-tab" @class(['btn btn-sm chip', 'active' => $mode === 'spotted']) data-bs-toggle="tab" data-bs-target="#mode-spotted"
                                role="tab" aria-controls="mode-spotted" aria-selected="{{ $mode === 'spotted' ? 'true' : 'false' }}" @if ($mode !== 'spotted') tabindex="-1" @endif>Spotted damage</button>
                    </div>
                </div>

                <div class="tab-content">
                    <div id="mode-booking" @class(['tab-pane', 'active' => $mode === 'booking']) role="tabpanel" aria-labelledby="mode-booking-tab" tabindex="0">
                        @if ($bookings->isEmpty())
                            <div class="card-body">
                                <p class="text-body-secondary mb-0">You have no bookings from the last 7 days or coming up. Use Spotted damage instead.</p>
                            </div>
                        @else
                            <form method="post" action="{{ route('facility.report-damage.store') }}" enctype="multipart/form-data" @if ($mode === 'booking') data-focus-error @endif>
                                @csrf
                                <input type="hidden" name="mode" value="booking">
                                <div class="card-body">
                                    <div class="mb-3">
                                        <x-dropdown label="Booking" name="booking_id" id="booking" :options="$bookingOptions" :selected="$pickedBooking"
                                                    placeholder="Pick a booking" :error="$mode === 'booking' ? $errors->first('booking_id') : null" />
                                    </div>
                                    <div class="row g-3 mb-3">
                                        <div class="col-sm-6">
                                            <label for="booking-facility" class="form-label">Facility <i class="bi bi-lock small text-body-secondary" aria-hidden="true"></i></label>
                                            <input type="text" id="booking-facility" class="form-control bg-body-secondary" value="{{ $pickedPlace['facility'] }}" readonly data-booking-facility>
                                        </div>
                                        <div class="col-sm-6">
                                            <label for="booking-unit" class="form-label">Unit <i class="bi bi-lock small text-body-secondary" aria-hidden="true"></i></label>
                                            <input type="text" id="booking-unit" class="form-control bg-body-secondary" value="{{ $pickedPlace['unit'] }}" readonly data-booking-unit>
                                        </div>
                                    </div>
                                    @include('facility.partials.damage-fields', ['prefix' => 'booking-', 'showErrors' => $mode === 'booking'])
                                </div>
                                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                                    <button type="submit" class="btn btn-primary">Send report</button>
                                    <a href="{{ route('facility.browse') }}" class="btn btn-secondary">Cancel</a>
                                </div>
                            </form>
                        @endif
                    </div>

                    <div id="mode-spotted" @class(['tab-pane', 'active' => $mode === 'spotted']) role="tabpanel" aria-labelledby="mode-spotted-tab" tabindex="0">
                        <form method="post" action="{{ route('facility.report-damage.store') }}" enctype="multipart/form-data" @if ($mode === 'spotted') data-focus-error @endif>
                            @csrf
                            <input type="hidden" name="mode" value="spotted">
                            <div class="card-body">
                                <div class="row g-3 mb-3">
                                    <div class="col-sm-6">
                                        <x-dropdown label="Facility" name="facility_id" id="facility" :options="$facilityOptions" :selected="old('facility_id', $facilityId)"
                                                    placeholder="Pick a facility" :error="$mode === 'spotted' ? $errors->first('facility_id') : null" />
                                    </div>
                                    <div class="col-sm-6">
                                        <x-dropdown label="Unit" name="unit_id" id="unit" :options="$unitOptions" :selected="old('unit_id')"
                                                    placeholder="Pick a unit" :error="$mode === 'spotted' ? $errors->first('unit_id') : null" :filters="$unitFacilities" filter-by="facility" />
                                    </div>
                                </div>
                                @include('facility.partials.damage-fields', ['prefix' => '', 'showErrors' => $mode === 'spotted'])
                            </div>
                            <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                                <button type="submit" class="btn btn-primary">Send report</button>
                                <a href="{{ route('facility.browse') }}" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-lg-5">
            <section class="card h-100" aria-labelledby="next-title">
                <div class="card-body">
                    <h2 id="next-title" class="h3 mb-2">What happens next</h2>
                    <ol class="list-unstyled mb-0">
                        @foreach ($nextSteps as $step)
                            <li class="py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                                <span class="d-block small text-body-secondary mb-1">{{ $step['when'] }}</span>
                                <span class="d-block fw-medium">{{ $step['title'] }}</span>
                                <span class="d-block text-body-secondary">{{ $step['text'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        </div>
    </div>

    <section class="card mt-4 mt-xl-5" aria-labelledby="mine-title">
        <div class="card-body">
            <h2 id="mine-title" class="h3 mb-2">Your recent reports</h2>
            @forelse ($reports as $report)
                <div class="d-flex align-items-center gap-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                    <div class="flex-grow-1">
                        <p class="fw-medium mb-0">{{ $report->unit->facility->name }} · {{ $report->unit->name }}</p>
                        <p class="small text-body-secondary mb-0">{{ $report->description }}</p>
                        <p class="small text-body-secondary mb-0"><span class="font-monospace">{{ $report->code() }}</span> · {{ $report->created_at->diffForHumans() }}</p>
                    </div>
                    <x-status-badge :type="\App\Models\DamageReport::BADGES[$report->status][0]" :label="\App\Models\DamageReport::BADGES[$report->status][1]" />
                </div>
            @empty
                <p class="text-body-secondary mb-0">You haven't reported anything yet.</p>
            @endforelse
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-damage-photo]').forEach(function (input) {
                input.addEventListener('change', function () {
                    input.closest('label').querySelector('[data-photo-name]').textContent = input.files.length ? input.files[0].name : 'Add photo';
                });
            });

            var places = @json($bookingPlaces);
            var picker = document.getElementById('booking');

            if (picker) {
                var dropdown = picker.closest('.form-dropdown');
                dropdown.querySelector('.dropdown-menu').addEventListener('click', function () {
                    var place = places[dropdown.querySelector('input[type="hidden"]').value];
                    if (place) {
                        document.querySelector('[data-booking-facility]').value = place.facility;
                        document.querySelector('[data-booking-unit]').value = place.unit;
                    }
                });
            }
        });
    </script>
@endpush
