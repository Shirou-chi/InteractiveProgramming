{{-- Module: M1 Member & Access | Owner: Pee Yong Qin | Screen 1.01 Profile: Alumni ID and family --}}
@extends('layouts.member')

@section('title', 'Profile')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data (Daniel Wong, Alumni)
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

    $family = [
        ['name' => 'Grace Wong', 'relation' => 'Spouse'],
        ['name' => 'Ethan Wong', 'relation' => 'Child · 9'],
        ['name' => 'Chloe Wong', 'relation' => 'Child · 6'],
    ];

    // Active booking ban. Daniel is Active (no ban), so null and the banner is hidden.
    // Backend: fill it when the member has a ban, e.g. $ban = ['ends' => 'Tue 24 Nov, 23:59'];
    // (shows "Booking paused until Tue 24 Nov, 23:59 · View penalty", like 1.02 /penalties)
    $ban = null;
@endphp

@section('content')
    {{-- Active penalty: a warning bar above everything, linking to the penalty page --}}
    @if ($ban)
        <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2 mb-4" role="status">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
            <span>Booking paused until {{ $ban['ends'] }}</span>
            <span aria-hidden="true">·</span>
            <a href="{{ route('member.penalty') }}" class="alert-link">View penalty</a>
        </div>
    @endif

    {{-- Page header: who you are + your photo, then the one main action (saves the Details form below) --}}
    <header class="d-flex flex-wrap align-items-center gap-3 gap-md-4 mb-4 mb-md-5">
        {{-- data-user-avatar = the initials. app.js swaps in the member's photo when they picked one.
             data-photo-input on the file input below = whose photo an upload saves (same initials). --}}
        <span class="avatar pill-alumni m1-avatar-xl" aria-hidden="true" data-user-avatar="{{ $member['initials'] }}">{{ $member['initials'] }}</span>
        <div class="flex-grow-1">
            <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                <h1 class="mb-0">{{ $member['name'] }}</h1>
                <x-status-badge type="alumni" />
            </div>
            <p class="text-body-secondary mb-3">{{ $member['email'] }} · member since {{ $member['since'] }}</p>

            {{-- Profile photo: the file input sits inside its button-styled label. app.js previews it, checks the size
                 and type, and shows the error below. --}}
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
        {{-- Left: your Alumni ID, then your details. Right: family members.
             card-stack on both columns: the last card in the shorter column grows, so both end on one line. --}}
        <div class="col-lg-7 card-stack">
            <section class="card m1-alumni-card" aria-labelledby="alumni-title">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <h2 id="alumni-title" class="h3 mb-0">Alumni ID</h2>
                        <x-status-badge type="confirmed" label="Verified" />
                    </div>
                    <p class="font-monospace fs-2 mb-1">{{ $alumniId['code'] }}</p>
                    <p class="small mb-3">{{ $alumniId['course'] }} · {{ $alumniId['verified'] }}</p>

                    {{-- Extras behind a collapse: what the card shows in its other two states --}}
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

            <section class="card" aria-labelledby="details-title">
                <div class="card-body">
                    <h2 id="details-title" class="h3 mb-3">Details</h2>
                    {{-- Prototype: saving only reloads the page. Add method="post", @csrf and name="" when the backend exists. --}}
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

        <div class="col-lg-5 card-stack">
            <section class="card" aria-labelledby="family-title">
                <div class="card-body">
                    <h2 id="family-title" class="h3 mb-2">Family members</h2>
                    <p class="small text-body-secondary mb-2">Staff and Alumni can bring a spouse and children. Add them once, then tick them when you book a court.</p>
                    @foreach ($family as $person)
                        <button type="button" class="d-flex align-items-center gap-3 w-100 py-3 bg-transparent border-0 text-body text-start {{ $loop->last ? '' : 'border-bottom' }}"
                                data-bs-toggle="modal" data-bs-target="#family-modal" aria-label="Edit {{ $person['name'] }}">
                            <span class="flex-grow-1">
                                <span class="d-block fw-medium">{{ $person['name'] }}</span>
                                <span class="small text-body-secondary">{{ $person['relation'] }}</span>
                            </span>
                            <i class="bi bi-chevron-right text-body-secondary" aria-hidden="true"></i>
                        </button>
                    @endforeach
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="button" class="btn btn-secondary w-100" data-bs-toggle="modal" data-bs-target="#family-modal">Add family member</button>
                </div>
            </section>
        </div>
    </div>

    {{-- Add / edit family member --}}
    <div class="modal fade" id="family-modal" tabindex="-1" aria-labelledby="family-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" action="{{ route('member.profile') }}" method="get">
                <div class="modal-header">
                    <h2 class="modal-title fs-3" id="family-modal-title">Family member</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="family-name" class="form-label">Full name</label>
                        <input type="text" id="family-name" class="form-control" placeholder="e.g. Grace Wong" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-7">
                            <x-dropdown label="Relationship" name="relation" id="family-relation" :options="['Spouse', 'Child']" />
                        </div>
                        <div class="col-5">
                            <label for="family-age" class="form-label">Age</label>
                            <input type="number" id="family-age" class="form-control" min="0" max="120">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
@endsection
