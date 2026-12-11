{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
@extends('layouts.admin')

@section('title', 'Refunds')

@php
    $waitingTitle = $pendingCount === 0 ? 'No requests waiting' : $pendingCount . ' ' . Str::plural('request', $pendingCount) . ' waiting';
    $chips = [
        ['status' => 'pending', 'label' => 'Pending', 'value' => $pendingCount, 'colour' => 'text-warning'],
        ['status' => 'approved', 'label' => 'Approved', 'value' => 'RM' . number_format($approvedTotal, 2), 'colour' => 'text-success'],
        ['status' => 'rejected', 'label' => 'Rejected', 'value' => $rejectedCount, 'colour' => 'text-danger'],
    ];
    $statusOptions = array_merge(\App\Http\Controllers\RefundController::STATUSES, ['' => 'All']);
    $facilityVenues = \App\Models\Facility::pluck('building', 'id')->all();
    $filterCount = count(array_filter([$filters['status'], $filters['venue'], $filters['facility'], $filters['from'] . $filters['to']]));
@endphp

@section('content')
    <header class="refund-top d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <p class="section-mark mb-2"><span class="section-mark-num">01</span>Refunds</p>
            <h1 class="mb-2">{{ $waitingTitle }}</h1>
            <p class="text-body-secondary mb-0 d-none d-md-block">Members ask for refunds from their payment history. Check each one, then approve or reject it.</p>
        </div>
        <div class="d-none d-md-block">
            @include('payment.admin.partials.export-menu', [
                'csv' => route('payment.admin.refunds.export', array_filter($filters, fn ($value) => $value !== '')),
                'pdf' => route('payment.admin.refunds.print', array_filter($filters, fn ($value) => $value !== '')),
                'csvBase' => route('payment.admin.refunds.export'),
                'pdfBase' => route('payment.admin.refunds.print'),
                'disabled' => ! $anyRefunds,
            ])
        </div>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if (! $anyRefunds)
        <div class="d-flex flex-wrap gap-2 mb-4">
            @foreach ($chips as $chip)
                <span class="status-chip"><span class="dot {{ $chip['colour'] }}"></span> {{ $chip['label'] }} <span class="status-chip-value">{{ $chip['value'] }}</span></span>
            @endforeach
        </div>
        <div class="card">
            <div class="card-body text-center py-5">
                <h2 class="h4 mb-2">No refund requests yet</h2>
                <p class="text-body-secondary mx-auto mb-0 empty-text">Members ask for a refund from their payment history. New requests show up here, newest first.</p>
            </div>
        </div>
    @else
        <form method="get" action="{{ route('payment.admin.refunds') }}" class="refund-top" data-live-list="#refund-results">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-4" role="group" aria-label="Filter by status">
                @foreach ($chips as $chip)
                    @php
                        $on = $filters['status'] === $chip['status'];
                        $chipQuery = array_merge($filters, ['status' => $on ? '' : $chip['status']]);
                    @endphp
                    <a href="{{ route('payment.admin.refunds', array_filter($chipQuery, fn ($value) => $value !== '')) }}" class="status-chip {{ $on ? 'active' : '' }}"
                       data-chip-for="status" data-chip-value="{{ $chip['status'] }}" @if ($on) aria-current="true" @endif>
                        <span class="dot {{ $chip['colour'] }}"></span> {{ $chip['label'] }} <span class="status-chip-value">{{ $chip['value'] }}</span>
                    </a>
                @endforeach
                <a href="{{ route('payment.admin.refunds') }}" class="small fw-semibold ms-2" data-clear-filters @unless ($hasFilters) hidden @endunless>Clear filters</a>
            </div>

            <div class="filter-bar mb-4">
                <div class="search-field">
                    <label for="refund-search" class="visually-hidden">Search member name</label>
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" id="refund-search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Search member name" maxlength="100" autocomplete="off">
                </div>
                <button type="button" class="form-select form-dropdown-toggle text-start filter-sheet-toggle d-md-none" data-bs-toggle="offcanvas" data-bs-target="#refund-filters" aria-controls="refund-filters">
                    <span class="form-dropdown-label">Filters</span> <span data-filter-count="#refund-filters">{{ $filterCount }} on</span>
                </button>
                <div class="offcanvas-md offcanvas-bottom filter-sheet" tabindex="-1" id="refund-filters" aria-labelledby="refund-filters-title">
                    <div class="offcanvas-header d-md-none">
                        <h2 class="offcanvas-title h4" id="refund-filters-title">Filters</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#refund-filters" aria-label="Close"></button>
                    </div>
                    <div class="offcanvas-body">
                        <x-dropdown inline label="Status" name="status" id="refund-status" :options="$statusOptions" :selected="$filters['status']" />
                        <x-dropdown inline label="Venue" name="venue" id="refund-venue" :options="\App\Support\ListTools::venueOptions()" :selected="$filters['venue']" />
                        <x-dropdown inline label="Facility" name="facility" id="refund-facility" :options="\App\Support\ListTools::facilityOptions()" :selected="$filters['facility']" :filters="$facilityVenues" filter-by="refund-venue" />
                        <x-date-range id="refund-dates" :from="$filters['from']" :to="$filters['to']" />
                        <noscript><button type="submit" class="btn btn-primary">Apply</button></noscript>
                        <button type="button" class="btn btn-primary d-md-none" data-bs-dismiss="offcanvas" data-bs-target="#refund-filters">Show results</button>
                    </div>
                </div>
                <x-dropdown inline label="Sort" name="sort" id="refund-sort" :options="\App\Http\Controllers\RefundController::ADMIN_SORTS" :selected="$filters['sort']" class="filter-sort" />
            </div>
        </form>

        <div id="refund-results">
            @include('payment.admin.partials.refunds-list')
        </div>
    @endif

    <x-confirm-modal />
@endsection
