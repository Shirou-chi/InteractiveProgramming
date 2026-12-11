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
        <form id="pricing-facility-form" method="get" action="{{ route('facility.admin.pricing') }}" class="card mb-4" data-live-list="#pricing-results">
            <div class="card-body">
                <x-facility-picker id="pricing-facility" name="facility" class="flex-grow-1" :facilities="$facilities" :selected="$facility->id" />
            </div>
        </form>
    @endif

    <div id="pricing-results">
        @include('facility.admin.partials.pricing-content')
    </div>
@endsection
