{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
@extends('layouts.member')

@section('title', 'My refunds')

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">My refunds</h1>
        <p class="text-body-secondary mb-0">Every refund you have asked for, newest first.</p>
    </header>

    @if ($hasFilters || $refunds->total() > 0)
        <form method="get" action="{{ route('payment.refunds') }}" class="row g-3 align-items-end mb-4" data-live-list="#refund-results">
            <div class="col-lg-4">
                <label for="refund-search" class="form-label">Search</label>
                <input type="search" id="refund-search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Facility or unit" maxlength="100" autocomplete="off">
            </div>
            <x-dropdown label="Status" name="status" id="refund-status" :options="\App\Http\Controllers\RefundController::STATUSES" :selected="$filters['status']" class="col-sm-6 col-lg-2" />
            <x-date-picker name="from" id="refund-from" label="From" :value="$filters['from']" class="col-sm-6 col-lg-2" />
            <x-date-picker name="to" id="refund-to" label="To" :value="$filters['to']" class="col-sm-6 col-lg-2" />
            <x-dropdown label="Sort by" name="sort" id="refund-sort" :options="\App\Http\Controllers\RefundController::SORTS" :selected="$filters['sort']" class="col-sm-6 col-lg-2" />
            <div class="col-auto d-flex flex-wrap align-items-center gap-2">
                <noscript><button type="submit" class="btn btn-primary">Apply</button></noscript>
                <a href="{{ route('payment.refunds') }}" class="btn btn-secondary">Reset</a>
                <a href="{{ route('payment.refunds.export', array_filter($filters, fn ($value) => $value !== null && $value !== '')) }}" data-export="{{ route('payment.refunds.export') }}" class="btn btn-secondary">Export CSV</a>
                <a href="{{ route('payment.refunds.print', array_filter($filters, fn ($value) => $value !== null && $value !== '')) }}" data-export="{{ route('payment.refunds.print') }}" target="_blank" rel="noopener" class="btn btn-secondary">Export PDF</a>
            </div>
        </form>
    @endif

    <div id="refund-results">
        @include('payment.partials.refunds-list')
    </div>
@endsection
