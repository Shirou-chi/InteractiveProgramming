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
        ['when' => '< 1 day', 'title' => 'An admin is assigned', 'text' => 'You get a notification.'],
        ['when' => 'Fixed', 'title' => 'Court 3 reopens', 'text' => 'Bookings that were moved stay where they are.'],
    ];
@endphp

@section('content')
    <div class="row gx-4 gx-md-5 gy-5">
        {{-- 01 The form --}}
        <div class="col-lg-8">
            <x-page-header number="01" overline="Report damage" title="Something broken?" class="mb-4">
                <p class="fs-5 text-body-secondary mb-0 col-xl-10">The unit stays blocked until the Sports Office marks it fixed. Reporting never costs you anything.</p>
            </x-page-header>

            {{-- Prototype form: sends you to My Bookings --}}
            <form method="get" action="{{ route('booking.my-bookings') }}">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="facility" class="form-label">Facility</label>
                        <select id="facility" name="facility" class="form-select">
                            @foreach ($facilities as $facility)
                                <option @selected($loop->first)>{{ $facility }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="unit" class="form-label">Unit</label>
                        <select id="unit" name="unit" class="form-select">
                            @foreach ($units as $unit)
                                <option @selected($unit === 'Court 3')>{{ $unit }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="damage" class="form-label">What's damaged</label>
                        <select id="damage" name="damage" class="form-select">
                            @foreach ($damageTypes as $type)
                                <option @selected($loop->first)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="description" class="form-label">Describe it</label>
                    <textarea id="description" name="description" class="form-control" rows="4">Net on Court 3 is torn near the left post, about 30 cm. The shuttle goes through it.</textarea>
                </div>

                {{-- Uploaded photos + add photo box --}}
                <div class="d-flex flex-wrap gap-3 mb-4">
                    @foreach ($photos as $photo)
                        <div class="m2-file d-flex align-items-end gap-2 p-3 rounded-2 bg-body-secondary small text-body-secondary">
                            <i class="bi bi-file-earmark-text fs-5" aria-hidden="true"></i><span class="text-truncate">{{ $photo }}</span>
                        </div>
                    @endforeach
                    <label for="photo" class="m2-file m2-dashed d-flex flex-column align-items-center justify-content-center gap-1 rounded-2 small text-body-secondary">
                        <i class="bi bi-upload fs-5 text-body" aria-hidden="true"></i>Add photo
                    </label>
                    <input id="photo" type="file" name="photo" accept="image/*" class="visually-hidden">
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" id="block-now" name="block" checked>
                    <label class="form-check-label" for="block-now">Not safe to play: block the court now</label>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Send report</button>
                    <a href="{{ route('facility.detail') }}" class="btn btn-link text-decoration-none">Cancel</a>
                </div>
            </form>
        </div>

        {{-- 02 What happens next --}}
        <aside class="col-lg-4" aria-label="What happens next">
            <x-section-heading number="02" overline="What happens next" />
            @foreach ($nextSteps as $step)
                <div class="d-flex align-items-center gap-4 py-4 border-bottom">
                    <span class="col-3 col-md-2 col-lg-3 text-nowrap font-monospace text-primary text-uppercase">{{ $step['when'] }}</span>
                    <span>
                        <span class="d-block fw-medium">{{ $step['title'] }}</span>
                        <small class="text-body-secondary">{{ $step['text'] }}</small>
                    </span>
                </div>
            @endforeach
        </aside>
    </div>
@endsection
