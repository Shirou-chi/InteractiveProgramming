@extends('layouts.admin')

@section('title', 'Closures')

@php
    $facilityOptions = [];
    $unitOptions = ['' => 'All units'];
    $unitFacilities = [];
    foreach ($facilities as $facility) {
        $facilityOptions[$facility->id] = $facility->name . ' · ' . $facility->building;
        foreach ($facility->units as $unit) {
            $unitOptions[$unit->id] = $facility->name . ' · ' . $facility->building . ' · ' . $unit->name;
            $unitFacilities[$unit->id] = $facility->id;
        }
    }
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Closures</h1>
        <p class="text-body-secondary mb-0">Members see your reason on the grid instead of "Fully booked".</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-xl-7">
            <section class="card h-100" aria-labelledby="list-title">
                <div class="card-body">
                    <h2 id="list-title" class="h3 mb-2">Scheduled closures <span class="text-body-secondary fw-normal">· {{ $closures->total() }} upcoming</span></h2>

                    @forelse ($closures as $closure)
                        <div class="d-flex align-items-center gap-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            <div class="flex-grow-1">
                                <p class="fw-semibold mb-0">{{ $closure->facility->name }} · {{ $closure->unit?->name ?? 'All units' }}</p>
                                <p class="small text-body-secondary mb-0">{{ $closure->facility->building }} · {{ $closure->starts_at->format('D j M H:i') }} to {{ $closure->ends_at->format('D j M H:i') }}</p>
                                <p class="small text-warning mb-0">"{{ $closure->reason }}"</p>
                            </div>
                            <form action="{{ route('facility.admin.closures.destroy', $closure) }}" method="post" onsubmit="return confirm('Reopen now and remove this closure?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Reopen now</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-body-secondary mb-0">No upcoming closures.</p>
                    @endforelse
                    @include('facility.partials.pager', ['items' => $closures, 'label' => 'Closure pages'])
                </div>
            </section>
        </div>

        <div class="col-xl-5">
            <form class="card h-100" method="post" action="{{ route('facility.admin.closures.store') }}" aria-labelledby="new-title" data-focus-error>
                @csrf
                <div class="card-body">
                    <h2 id="new-title" class="h3 mb-3">New closure</h2>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6 col-xl-12 col-xxl-6">
                            <x-dropdown label="Facility" name="facility_id" id="closure-facility" :options="$facilityOptions" :selected="old('facility_id')"
                                        placeholder="Pick a facility" :error="$errors->first('facility_id')" />
                        </div>
                        <div class="col-sm-6 col-xl-12 col-xxl-6">
                            <x-dropdown label="Units" name="unit_id" id="closure-unit" :options="$unitOptions" :selected="old('unit_id')"
                                        :error="$errors->first('unit_id')" :filters="$unitFacilities" filter-by="closure-facility" />
                        </div>
                        <div class="col-12 col-sm-6 col-xl-12 col-xxl-6">
                            <label for="closure-from" class="form-label">From</label>
                            <input type="datetime-local" id="closure-from" name="starts_at" class="form-control @error('starts_at') is-invalid @enderror" value="{{ old('starts_at') }}" @error('starts_at') aria-invalid="true" aria-describedby="closure-from-error" @enderror>
                            @error('starts_at')
                                <div id="closure-from-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-sm-6 col-xl-12 col-xxl-6">
                            <label for="closure-to" class="form-label">To</label>
                            <input type="datetime-local" id="closure-to" name="ends_at" class="form-control @error('ends_at') is-invalid @enderror" value="{{ old('ends_at') }}" @error('ends_at') aria-invalid="true" aria-describedby="closure-to-error" @enderror>
                            @error('ends_at')
                                <div id="closure-to-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="closure-reason" class="form-label">Reason members see</label>
                        <input id="closure-reason" name="reason" class="form-control @error('reason') is-invalid @enderror" value="{{ old('reason') }}" maxlength="255" placeholder="e.g. Pool maintenance: water treatment" @error('reason') aria-invalid="true" aria-describedby="closure-reason-error" @enderror>
                        @error('reason')
                            <div id="closure-reason-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-primary">Add closure</button>
                </div>
            </form>
        </div>
    </div>
@endsection
