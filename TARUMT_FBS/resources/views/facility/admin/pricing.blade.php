{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@extends('layouts.admin')

@section('title', 'Pricing')

@section('content')
    <header class="mb-4">
        <h1 class="mb-1">Pricing</h1>
        <p class="text-body-secondary mb-0">Only facilities that allow alumni or public bookings appear here.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($facility)
        @php
            $per = $facility->booking_mode === 'shared' ? 'session' : 'hour';
        @endphp

        <form id="pricing-facility-form" method="get" action="{{ route('facility.admin.pricing') }}" class="card mb-4">
            <div class="card-body">
                <x-facility-picker id="pricing-facility" name="facility" class="flex-grow-1" :facilities="$facilities" :selected="$facility->id" />
            </div>
        </form>

        <form id="pricing-form" class="card" data-focus-error method="post" action="{{ route('facility.admin.pricing.update', $facility) }}" aria-labelledby="rates-title">
            @csrf
            @method('PUT')
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap mb-3">
                    <div>
                        <h2 id="rates-title" class="h3 mb-1">{{ $facility->name }}</h2>
                        <p class="text-body-secondary mb-0">{{ $facility->building }}</p>
                    </div>
                    <x-status-badge type="neutral" :label="'RM per ' . $per" />
                </div>

                <div class="border rounded-3 p-3 mb-4">
                    <div class="fw-semibold">Students and staff · Free</div>
                    <p class="small text-body-secondary mb-0">Always RM0.00 on weekdays and weekends.</p>
                </div>

                <h3 class="h4 mb-1">Alumni and public rates</h3>
                <p id="paid-rates-hint" class="small text-body-secondary mb-3">Enter 0.00 for free. An unset rate means bookings for that role and day are unavailable. Checkout adds 6% SST and a RM2.00 platform fee.</p>

                <div class="row g-3">
                    @foreach ($paidRoles as $role)
                        <div class="col-12 col-lg-6">
                            <fieldset class="border rounded-3 p-3 h-100" @disabled(! $facility->{'allow_' . $role})>
                                <legend class="float-none w-auto px-1 mb-0 fs-6 fw-semibold">{{ ucfirst($role) }}</legend>
                                <div class="row g-3">
                                    @foreach ($dayTypes as $dayType)
                                        @php
                                            $field = 'prices.' . $role . '.' . $dayType;
                                            $fieldId = 'price-' . $role . '-' . $dayType;
                                            $price = $facility->prices->where('role', $role)->where('day_type', $dayType)->first();
                                        @endphp
                                        <div class="col-12 col-sm-6">
                                            <label for="{{ $fieldId }}" class="form-label">{{ ucfirst($dayType) }}<span class="visually-hidden"> {{ $role }} rate</span></label>
                                            <div class="input-group has-validation">
                                                <span class="input-group-text" aria-hidden="true">RM</span>
                                                <input id="{{ $fieldId }}" name="prices[{{ $role }}][{{ $dayType }}]" class="form-control font-monospace @error($field) is-invalid @enderror"
                                                       value="{{ old($field, $price?->amount) }}" inputmode="decimal" placeholder="{{ $facility->{'allow_' . $role} ? 'Unset' : 'Unavailable' }}"
                                                       aria-describedby="paid-rates-hint{{ $errors->has($field) ? ' ' . $fieldId . '-error' : '' }}" @error($field) aria-invalid="true" @enderror>
                                                @error($field)
                                                    <div id="{{ $fieldId }}-error" class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                @unless ($facility->{'allow_' . $role})
                                    <p class="small text-body-secondary mt-3 mb-0">Enable {{ ucfirst($role) }} bookings in facility settings to edit these rates.</p>
                                @endunless
                            </fieldset>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end flex-wrap gap-2 px-4 py-3">
                <a href="{{ route('facility.admin.pricing', ['facility' => $facility->id]) }}" class="btn btn-secondary">Discard changes</a>
                <button type="submit" class="btn btn-primary">Save prices</button>
            </div>
        </form>
    @else
        <section class="card">
            <div class="card-body">
                <p class="mb-2">No facilities allow alumni or public bookings.</p>
                <a href="{{ route('facility.admin.facilities') }}">Manage facility access</a>
            </div>
        </section>
    @endif
@endsection

@push('scripts')
    <script>
        document.querySelector('#pricing-facility-form input[name="facility"]')?.addEventListener('change', (event) => {
            if (event.target.value) event.target.form.requestSubmit();
        });
    </script>
@endpush
