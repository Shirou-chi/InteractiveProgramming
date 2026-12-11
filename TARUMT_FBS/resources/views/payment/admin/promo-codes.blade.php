{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
@extends('layouts.admin')

@section('title', 'Promo codes')

@php
    $types = ['percent' => '% off court', 'fixed' => 'RM off'];
    $selectedType = old('discount_type', $editing?->discount_type) ?? 'percent';
    $newCodeUrl = route('payment.admin.promo-codes', request()->except('edit'));
@endphp

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <p class="section-mark mb-2"><span class="section-mark-num">01</span>Promo codes</p>
            <h1 class="mb-2">Promo codes</h1>
            <p class="text-body-secondary mb-0">{{ $activeCount }} codes live. Codes take money off the base price before SST; members see a discount line at checkout.</p>
        </div>
        @include('payment.admin.partials.export-menu', [
            'csv' => route('payment.admin.promo-codes.export', array_filter($filters, fn ($value) => $value !== '')),
            'pdf' => route('payment.admin.promo-codes.print', array_filter($filters, fn ($value) => $value !== '')),
            'csvBase' => route('payment.admin.promo-codes.export'),
            'pdfBase' => route('payment.admin.promo-codes.print'),
        ])
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-xl-7">
            <section class="card h-100" aria-labelledby="codes-title">
                <div class="card-body">
                    <h2 id="codes-title" class="section-mark mb-3"><span class="section-mark-num">02</span>All codes</h2>

                    <form method="get" action="{{ route('payment.admin.promo-codes') }}" class="filter-bar mb-3" data-live-list="#promo-results">
                        <div class="search-field">
                            <label for="promo-search" class="visually-hidden">Search by code</label>
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="search" id="promo-search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Search by code" maxlength="100" autocomplete="off">
                        </div>
                        <x-dropdown inline label="Status" name="status" id="promo-status" :options="array_merge(\App\Http\Controllers\PromoCodeController::STATUSES, ['' => 'All'])" :selected="$filters['status']" class="filter-sort" />
                        <x-dropdown inline label="Sort" name="sort" id="promo-sort" :options="\App\Http\Controllers\PromoCodeController::SORTS" :selected="$filters['sort']" class="filter-sort" />
                        <noscript><button type="submit" class="btn btn-primary btn-sm">Apply</button></noscript>
                        <a href="{{ route('payment.admin.promo-codes') }}" class="small fw-semibold ms-1" data-clear-filters @unless ($filters['q'] !== '' || $filters['status'] !== '') hidden @endunless>Clear filters</a>
                    </form>

                    <div id="promo-results">
                        @include('payment.admin.partials.promo-list')
                    </div>
                </div>
            </section>
        </div>

        <div class="col-xl-5">
            @if ($editing)
                <form action="{{ route('payment.admin.promo-codes.update', $editing) }}" method="post" class="card h-100" aria-labelledby="new-title">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="page" value="{{ $codes->currentPage() }}">
                    @foreach (\App\Http\Controllers\PromoCodeController::FILTER_KEYS as $key)
                        <input type="hidden" name="{{ $key }}" value="{{ $filters[$key] }}">
                    @endforeach
            @else
                <form action="{{ route('payment.admin.promo-codes.store') }}" method="post" class="card h-100" aria-labelledby="new-title">
                    @csrf
            @endif
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h2 id="new-title" class="h3 mb-0">{{ $editing ? 'Edit code' : 'New code' }}</h2>
                        @if ($editing)
                            <a href="{{ $newCodeUrl }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New code</a>
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="new-code" class="form-label">Code</label>
                        <input type="text" id="new-code" name="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $editing?->code) }}"
                               @error('code') aria-invalid="true" aria-describedby="new-code-error" @enderror>
                        @error('code')
                            <div id="new-code-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-12">
                            <x-dropdown label="Type" name="discount_type" :options="$types" :selected="$selectedType" :error="$errors->first('discount_type')" />
                        </div>
                        <div class="col-12">
                            <label for="value" class="form-label">Value</label>
                            <div class="input-group has-validation">
                                <input type="text" inputmode="decimal" id="value" name="discount_value" class="form-control @error('discount_value') is-invalid @enderror" value="{{ old('discount_value', $editing ? (float) $editing->discount_value : '') }}"
                                       @error('discount_value') aria-invalid="true" aria-describedby="value-error" @enderror>
                                <span id="value-unit" class="input-group-text">{{ $selectedType === 'fixed' ? 'RM' : '%' }}</span>
                                @error('discount_value')
                                    <div id="value-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <x-date-picker name="starts_date" id="starts" label="Starts on" :value="old('starts_date', $editing?->starts_at->format('Y-m-d'))" :error="$errors->first('starts_date') ?: $errors->first('starts_at')" class="col-7" />
                        <x-time-picker name="starts_time" id="starts-time" label="At" mode="admin" :step="1" :value="old('starts_time', $editing?->starts_at->format('H:i'))" :error="$errors->first('starts_time')" class="col-5" />
                    </div>
                    <div class="row g-3 mb-3">
                        <x-date-picker name="ends_date" id="ends" label="Ends on" :value="old('ends_date', $editing?->ends_at->format('Y-m-d'))" :error="$errors->first('ends_date') ?: $errors->first('ends_at')" class="col-7" />
                        <x-time-picker name="ends_time" id="ends-time" label="At" mode="admin" :step="1" :value="old('ends_time', $editing?->ends_at->format('H:i'))" :error="$errors->first('ends_time')" class="col-5" />
                    </div>
                    <div class="mb-3">
                        <label for="max-uses" class="form-label">Max uses (leave empty for no limit)</label>
                        <input type="text" inputmode="numeric" id="max-uses" name="max_uses" class="form-control @error('max_uses') is-invalid @enderror" value="{{ old('max_uses', $editing?->max_uses) }}"
                               @error('max_uses') aria-invalid="true" aria-describedby="max-uses-error" @enderror>
                        @error('max_uses')
                            <div id="max-uses-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="card-footer d-grid gap-2 d-sm-flex flex-sm-row-reverse px-4 py-3">
                    <button type="submit" class="btn btn-primary">{{ $editing ? 'Save changes' : 'Create code' }}</button>
                    @if ($editing)
                        <a href="{{ $newCodeUrl }}" class="btn btn-secondary">Cancel</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <x-confirm-modal />
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('#discount_type ~ .dropdown-menu .dropdown-item').forEach(function (item) {
            item.addEventListener('click', function () {
                document.getElementById('value-unit').textContent = item.dataset.value === 'fixed' ? 'RM' : '%';
            });
        });
    </script>
@endpush
