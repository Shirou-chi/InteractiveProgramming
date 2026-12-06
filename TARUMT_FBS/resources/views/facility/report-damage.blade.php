{{-- Module: M2 Facility & Schedule | Owner: Ching Yong Le | Screen 2.03 Report damage --}}
@extends('layouts.member')

@section('title', 'Report damage')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Daniel Wong reports a torn net on Badminton Court 3
    $facilities = ['Badminton Hall', 'Squash', 'Gymnasium', 'Tennis', 'Pickleball'];
    $units = ['Court 1', 'Court 2', 'Court 3', 'Court 4', 'Court 5'];
    $damageTypes = ['Net or posts', 'Floor or lines', 'Lights', 'Equipment', 'Something else'];
    $photos = ['net_tear_1.jpg', 'net_tear_2.jpg'];

    $nextSteps = [
        ['when' => 'Now', 'title' => 'Court 3 is blocked', 'text' => "New bookings can't pick it."],
        ['when' => 'Within 1 day', 'title' => 'An admin is assigned', 'text' => 'You get a notification.'],
        ['when' => 'When fixed', 'title' => 'Court 3 reopens', 'text' => 'Bookings that were moved stay where they are.'],
    ];
@endphp

@section('content')
    {{-- Page header: full width, then the two columns start --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Report damage</h1>
        <p class="text-body-secondary mb-0">The unit stays blocked until the Sports Office marks it fixed. Reporting never costs you anything.</p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: the form. Its send button sits in the card footer. Both cards are h-100, so they end on one line. --}}
        <div class="col-lg-7">
            {{-- Prototype form: sends you to My Bookings --}}
            <form class="card h-100" method="get" action="{{ route('booking.my-bookings') }}" aria-labelledby="form-title">
                <div class="card-body">
                    <h2 id="form-title" class="h3 mb-3">What's broken?</h2>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <x-dropdown label="Facility" name="facility" :options="$facilities" />
                        </div>
                        <div class="col-sm-6">
                            <x-dropdown label="Unit" name="unit" :options="$units" selected="Court 3" />
                        </div>
                        <div class="col-12">
                            <x-dropdown label="What's damaged" name="damage" :options="$damageTypes" />
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Describe it</label>
                        <textarea id="description" name="description" class="form-control" rows="4">Net on Court 3 is torn near the left post, about 30 cm. The shuttle goes through it.</textarea>
                    </div>

                    {{-- Uploaded photos + add photo box --}}
                    <p class="form-label">Photos</p>
                    <div class="d-flex flex-wrap gap-3 mb-4">
                        @foreach ($photos as $photo)
                            <div class="m2-file d-flex align-items-end gap-2 p-3 rounded-2 bg-body-secondary small text-body-secondary">
                                <i class="bi bi-file-earmark-text fs-5" aria-hidden="true"></i><span class="text-truncate">{{ $photo }}</span>
                            </div>
                        @endforeach
                        {{-- The real file input is hidden inside the dashed box (its label), so the box shows the lime focus ring --}}
                        <label class="dropzone m2-file d-flex flex-column align-items-center justify-content-center gap-1 small text-body-secondary">
                            <input type="file" name="photo" accept="image/*" class="visually-hidden">
                            <i class="bi bi-upload fs-5 text-body" aria-hidden="true"></i>Add photo
                        </label>
                    </div>

                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" id="block-now" name="block" checked>
                        <label class="form-check-label" for="block-now">Not safe to play: block the court now</label>
                    </div>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <button type="submit" class="btn btn-primary">Send report</button>
                    <a href="{{ route('facility.detail') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>

        {{-- Right: what happens after you send it --}}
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
@endsection
