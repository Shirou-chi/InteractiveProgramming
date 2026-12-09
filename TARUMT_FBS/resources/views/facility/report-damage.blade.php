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
            <form class="card h-100" method="post" action="{{ route('facility.report-damage.store') }}" enctype="multipart/form-data" aria-labelledby="form-title" data-focus-error>
                @csrf
                <div class="card-body">
                    <h2 id="form-title" class="h3 mb-3">What's broken?</h2>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <x-dropdown label="Facility" name="facility_id" id="facility" :options="$facilityOptions" :selected="old('facility_id', $facilityId)"
                                        placeholder="Pick a facility" :error="$errors->first('facility_id')" />
                        </div>
                        <div class="col-sm-6">
                            <x-dropdown label="Unit" name="unit_id" id="unit" :options="$unitOptions" :selected="old('unit_id')"
                                        placeholder="Pick a unit" :error="$errors->first('unit_id')" :filters="$unitFacilities" filter-by="facility" />
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Describe it</label>
                        <textarea id="description" name="description" class="form-control @error('description') is-invalid @enderror" rows="4" maxlength="255" placeholder="e.g. Net is torn near the left post, about 30 cm."
                                  @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description') }}</textarea>
                        @error('description')
                            <div id="description-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <p class="form-label">Photo (optional, JPG, PNG or WebP, up to 2 MB)</p>
                    <div class="d-flex flex-wrap gap-3 mb-2">
                        <label class="dropzone m2-file d-flex flex-column align-items-center justify-content-center gap-1 small text-body-secondary">
                            <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="visually-hidden" data-damage-photo
                                   @error('photo') aria-invalid="true" aria-describedby="photo-error" @enderror>
                            <i class="bi bi-upload fs-5 text-body" aria-hidden="true"></i><span class="text-truncate mw-100 px-2" data-photo-name>Add photo</span>
                        </label>
                    </div>
                    @error('photo')
                        <div id="photo-error" class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <button type="submit" class="btn btn-primary">Send report</button>
                    <a href="{{ route('facility.browse') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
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
            var input = document.querySelector('[data-damage-photo]');
            input.addEventListener('change', function () {
                document.querySelector('[data-photo-name]').textContent = input.files.length ? input.files[0].name : 'Add photo';
            });
        });
    </script>
@endpush
