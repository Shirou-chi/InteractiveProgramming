@extends('layouts.admin')

@section('title', 'Refunds')

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Refunds</h1>
            <p class="text-body-secondary mb-0">{{ $pendingCount }} {{ Str::plural('request', $pendingCount) }} waiting.</p>
        </div>
        @if ($anyRefunds)
            <div class="d-flex gap-2">
                <a href="{{ route('payment.admin.refunds.export', array_filter($filters)) }}" data-export="{{ route('payment.admin.refunds.export') }}" class="btn btn-secondary"><i class="bi bi-filetype-csv me-1" aria-hidden="true"></i>Export CSV</a>
                <a href="{{ route('payment.admin.refunds.print', array_filter($filters)) }}" data-export="{{ route('payment.admin.refunds.print') }}" target="_blank" rel="noopener" class="btn btn-secondary"><i class="bi bi-printer me-1" aria-hidden="true"></i>Export PDF</a>
            </div>
        @endif
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if (! $anyRefunds)
        <p class="text-body-secondary">No refund requests yet. Members can ask for a refund from their payment history.</p>
    @else
        @php
            $chips = [
                ['status' => 'pending', 'label' => 'Pending', 'value' => $pendingCount],
                ['status' => 'approved', 'label' => 'Approved', 'value' => 'RM' . number_format($approvedTotal, 2)],
                ['status' => 'rejected', 'label' => 'Rejected', 'value' => $rejectedCount],
            ];
            $facilityVenues = \App\Models\Facility::pluck('building', 'id')->all();
        @endphp

        <form method="get" action="{{ route('payment.admin.refunds') }}" class="mb-4" data-live-list="#refund-results">
            <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Filter by status">
                @foreach ($chips as $chip)
                    @php
                        $on = $filters['status'] === $chip['status'];
                        $chipQuery = array_merge($filters, ['status' => $on ? '' : $chip['status']]);
                    @endphp
                    <a href="{{ route('payment.admin.refunds', array_filter($chipQuery)) }}" class="btn chip {{ $on ? 'active' : '' }}"
                       data-chip-for="status" data-chip-value="{{ $chip['status'] }}" @if ($on) aria-current="true" @endif>
                        {{ $chip['label'] }} <span class="font-monospace ms-1">{{ $chip['value'] }}</span>
                    </a>
                @endforeach
            </div>

            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-4 col-xl-3">
                    <label for="refund-search" class="form-label">Member</label>
                    <input type="search" id="refund-search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Search by member name" maxlength="100" autocomplete="off">
                </div>
                <div class="col-auto d-md-none">
                    <button type="button" class="btn btn-secondary" data-bs-toggle="offcanvas" data-bs-target="#refund-filters" aria-controls="refund-filters">
                        <i class="bi bi-sliders me-1" aria-hidden="true"></i>Filters
                    </button>
                </div>
                <div class="col-md-8 col-xl-9">
                    <div class="offcanvas-md offcanvas-bottom h-auto" tabindex="-1" id="refund-filters" aria-labelledby="refund-filters-title">
                        <div class="offcanvas-header d-md-none">
                            <h2 class="offcanvas-title h4" id="refund-filters-title">Filters</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#refund-filters" aria-label="Close"></button>
                        </div>
                        <div class="offcanvas-body">
                            <div class="row g-3 w-100">
                                <x-dropdown label="Status" name="status" id="refund-status" :options="\App\Http\Controllers\RefundController::STATUSES" :selected="$filters['status']" class="col-6 col-md-4 col-xl-2" />
                                <x-dropdown label="Venue" name="venue" id="refund-venue" :options="\App\Support\ListTools::venueOptions()" :selected="$filters['venue']" class="col-6 col-md-4 col-xl-2" />
                                <x-dropdown label="Facility" name="facility" id="refund-facility" :options="\App\Support\ListTools::facilityOptions()" :selected="$filters['facility']" :filters="$facilityVenues" filter-by="refund-venue" class="col-6 col-md-4 col-xl-2" />
                                <x-date-picker name="from" id="refund-from" label="From" :value="$filters['from']" class="col-6 col-md-4 col-xl-2" />
                                <x-date-picker name="to" id="refund-to" label="To" :value="$filters['to']" class="col-6 col-md-4 col-xl-2" />
                                <x-dropdown label="Sort by" name="sort" id="refund-sort" :options="\App\Http\Controllers\RefundController::ADMIN_SORTS" :selected="$filters['sort']" class="col-6 col-md-4 col-xl-2" />
                                <div class="col-12 d-flex align-items-center gap-2">
                                    <noscript><button type="submit" class="btn btn-primary">Apply</button></noscript>
                                    <a href="{{ route('payment.admin.refunds') }}" class="btn btn-secondary">Reset</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <div id="refund-results">
            @include('payment.admin.partials.refunds-list')
        </div>
    @endif

    <x-confirm-modal />
@endsection
