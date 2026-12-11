{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@extends('layouts.admin')

@section('title', 'Opening hours')

@section('content')
    <header class="mb-4">
        <h1 class="mb-1">Opening hours</h1>
        <p class="text-body-secondary mb-0">Set daily opening and closing times for each facility.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    <form id="schedule-facility-form" method="get" action="{{ route('facility.admin.schedule') }}" class="card mb-4" data-live-list="#schedule-results">
        <div class="card-body">
            <x-facility-picker id="schedule-facility" name="facility" :facilities="$facilities" :selected="$facility->id" />
        </div>
    </form>

    <div id="schedule-results" data-live-list-time-pickers>
        @include('facility.admin.partials.schedule-content')
    </div>
@endsection
