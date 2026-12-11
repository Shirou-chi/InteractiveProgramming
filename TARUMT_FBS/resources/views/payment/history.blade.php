{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
@extends('layouts.member')

@section('title', 'Payments')

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Payments</h1>
        <p class="text-body-secondary mb-0">RM{{ number_format($paidThisYear, 2) }} paid this year. Every payment and refund on your account. <a href="{{ route('payment.refunds') }}" class="fw-medium text-body">My refunds</a> · <a href="{{ route('payment.booking-lookup') }}" class="fw-medium text-body">Look up a booking</a></p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    @if ($hasFilters || $payments->total() > 0 || $friendShares->isNotEmpty())
        <form method="get" action="{{ route('payment.history') }}" class="row g-3 align-items-end mb-4" data-live-list="#payment-results">
            <div class="col-lg-4">
                <label for="payment-search" class="form-label">Search</label>
                <input type="search" id="payment-search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Facility, unit or receipt no" maxlength="100" autocomplete="off">
            </div>
            <x-dropdown label="Type" name="type" id="payment-type" :options="\App\Http\Controllers\PaymentHistoryController::TYPES" :selected="$filters['type']" class="col-sm-6 col-lg-2" />
            <x-dropdown label="Status" name="status" id="payment-status" :options="\App\Http\Controllers\PaymentHistoryController::STATUSES" :selected="$filters['status']" class="col-sm-6 col-lg-2" />
            <x-date-picker name="from" id="payment-from" label="From" :value="$filters['from']" class="col-sm-6 col-lg-2" />
            <x-date-picker name="to" id="payment-to" label="To" :value="$filters['to']" class="col-sm-6 col-lg-2" />
            <x-dropdown label="Sort by" name="sort" id="payment-sort" :options="\App\Http\Controllers\PaymentHistoryController::SORTS" :selected="$filters['sort']" class="col-sm-6 col-lg-3" />
            <div class="col-auto d-flex flex-wrap align-items-center gap-2">
                <noscript><button type="submit" class="btn btn-primary">Apply</button></noscript>
                <a href="{{ route('payment.history') }}" class="btn btn-secondary">Reset</a>
                <a href="{{ route('payment.history.export', array_filter($filters, fn ($value) => $value !== null && $value !== '')) }}" data-export="{{ route('payment.history.export') }}" class="btn btn-secondary">Export CSV</a>
                <a href="{{ route('payment.history.print', array_filter($filters, fn ($value) => $value !== null && $value !== '')) }}" data-export="{{ route('payment.history.print') }}" target="_blank" rel="noopener" class="btn btn-secondary">Export PDF</a>
            </div>
        </form>
    @endif

    <div id="payment-results">
        @include('payment.partials.history-list')
    </div>
@endsection
