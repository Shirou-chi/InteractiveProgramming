@extends('layouts.member')

@section('title', 'Profile')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    $member = [
        'initials' => 'DW',
        'name'     => 'Daniel Wong Kah Leong',
        'email'    => 'daniel.wong88@gmail.com',
        'phone'    => '+60 12-338 4410',
        'since'    => 'Feb 2025',
    ];

    $alumniId = [
        'code'     => 'A19-04432',
        'course'   => 'Bachelor of Computer Science, 2019',
        'verified' => 'Verified by Nurul Huda, 12 Nov 2026',
    ];

    $ban = null;
@endphp

@section('content')
    @if ($ban)
        <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2 mb-4" role="status">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
            <span>Booking paused until {{ $ban['ends'] }}</span>
            <span aria-hidden="true">·</span>
            <a href="{{ route('member.penalty') }}" class="alert-link">View penalty</a>
        </div>
    @endif

    <header class="d-flex flex-wrap align-items-center gap-3 gap-md-4 mb-4 mb-md-5">
        <span class="avatar pill-alumni m1-avatar-xl" aria-hidden="true" data-user-avatar="{{ $member['initials'] }}">{{ $member['initials'] }}</span>
        <div class="flex-grow-1">
            <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                <h1 class="mb-0">{{ $member['name'] }}</h1>
                <x-status-badge type="alumni" />
            </div>
            <p class="text-body-secondary mb-3">{{ $member['email'] }} · member since {{ $member['since'] }}</p>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <label class="btn btn-secondary btn-sm m1-file-btn mb-0">
                    <input type="file" class="visually-hidden" accept="image/jpeg,image/png" aria-describedby="photo-hint photo-error" data-photo-input="{{ $member['initials'] }}">
                    <i class="bi bi-camera me-1" aria-hidden="true"></i>Upload photo
                </label>
                <button type="button" class="btn btn-link btn-sm text-body" data-photo-remove>Remove</button>
                <span id="photo-hint" class="small text-body-secondary">JPG or PNG, up to 2 MB</span>
            </div>
            <p id="photo-error" class="small text-danger mb-0" role="alert" data-photo-error></p>
        </div>
        <button type="submit" form="profile-form" class="btn btn-primary">Save changes</button>
    </header>

    <div class="row g-4 g-xl-5">
        <div class="col-lg-6">
            <section class="card m1-alumni-card h-100" aria-labelledby="alumni-title">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <h2 id="alumni-title" class="h3 mb-0">Alumni ID</h2>
                        <x-status-badge type="confirmed" label="Verified" />
                    </div>
                    <p class="font-monospace fs-2 mb-1">{{ $alumniId['code'] }}</p>
                    <p class="small mb-3">{{ $alumniId['course'] }} · {{ $alumniId['verified'] }}</p>

                    <button class="btn btn-link p-0 text-body text-decoration-underline" type="button"
                            data-bs-toggle="collapse" data-bs-target="#alumni-more" aria-expanded="false" aria-controls="alumni-more">
                        More details
                    </button>
                    <ul id="alumni-more" class="collapse list-unstyled small mt-3 mb-0">
                        <li class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            While checking: <x-status-badge type="pending" label="Checking · 1-2 days" />
                        </li>
                        <li class="d-flex flex-wrap align-items-center gap-2">
                            If not found: <x-status-badge type="no-show" label="Not found · resubmit" />
                        </li>
                    </ul>
                </div>
            </section>
        </div>

        <div class="col-lg-6">
            <section class="card h-100" aria-labelledby="details-title">
                <div class="card-body">
                    <h2 id="details-title" class="h3 mb-3">Details</h2>
                    <form id="profile-form" action="{{ route('member.profile') }}" method="get" class="row g-3">
                        <div class="col-md-6">
                            <label for="full-name" class="form-label">Full name</label>
                            <input type="text" id="full-name" class="form-control" value="{{ $member['name'] }}" autocomplete="name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="tel" id="phone" class="form-control" value="{{ $member['phone'] }}" autocomplete="tel" required>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-lg-6">
            <section class="card" aria-labelledby="appearance-title">
                <div class="card-body">
                    <h2 id="appearance-title" class="h3 mb-2">Appearance</h2>
                    <fieldset>
                        <legend class="small text-body-secondary mb-3">Pick a theme. System follows your device setting.</legend>
                        <div class="d-flex gap-2">
                            @foreach (['system' => 'System', 'light' => 'Light', 'dark' => 'Dark'] as $value => $label)
                                <input type="radio" class="btn-check" name="theme" id="theme-{{ $value }}" value="{{ $value }}" data-theme-choice @checked($loop->first)>
                                <label class="btn btn-secondary m3-pick flex-fill" for="theme-{{ $value }}">{{ $label }}</label>
                            @endforeach
                        </div>
                    </fieldset>
                </div>
            </section>
        </div>
    </div>
@endsection
