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
        'verified' => 'verified by Nurul Huda, 12 Nov 2026',
    ];

    $family = [
        ['id' => '01', 'name' => 'Grace Wong', 'relation' => 'Spouse'],
        ['id' => '02', 'name' => 'Ethan Wong', 'relation' => 'Child · 9'],
        ['id' => '03', 'name' => 'Chloe Wong', 'relation' => 'Child · 6'],
    ];
@endphp

@section('content')
    {{-- 01 Profile header --}}
    <header class="d-flex flex-wrap align-items-center gap-4 mb-5">
        <span class="avatar pill-alumni m1-avatar-xl" aria-hidden="true">{{ $member['initials'] }}</span>
        <div class="flex-grow-1">
            <x-section-heading number="01" overline="Profile" class="mb-2" />
            <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                <h1 class="mb-0">{{ $member['name'] }}</h1>
                <x-status-badge type="alumni" />
            </div>
            <p class="text-body-secondary mb-0">{{ $member['email'] }} · {{ $member['phone'] }} · member since {{ $member['since'] }}</p>
        </div>
        {{-- Submits the Details form below --}}
        <button type="submit" form="profile-form" class="btn btn-primary">Save changes</button>
    </header>

    <div class="row gx-4 gx-md-5 gy-5">
        <div class="col-lg-8">
            {{-- 02 Alumni ID --}}
            <section aria-label="Alumni ID" class="mb-5">
                <x-section-heading number="02" overline="Alumni ID" class="mb-4" />
                <div class="m1-alumni-card row g-0">
                    <div class="col-md-9 p-4">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <span class="font-monospace text-uppercase text-alumni">TAR UMT Alumni ID</span>
                            <x-status-badge type="confirmed" label="Verified" />
                        </div>
                        <p class="display-3 mb-2">{{ $alumniId['code'] }}</p>
                        <p class="small mb-0">{{ $alumniId['course'] }} · {{ $alumniId['verified'] }}</p>
                    </div>
                    {{-- What the other two states look like --}}
                    <div class="col-md-3 m1-alumni-states p-4">
                        <p class="overline mb-2">If pending</p>
                        <x-status-badge type="pending" label="Checking · 1-2 days" class="mb-3" />
                        <p class="overline mb-2">If rejected</p>
                        <x-status-badge type="no-show" label="Not found · resubmit" />
                    </div>
                </div>
            </section>

            {{-- 03 Details --}}
            <section aria-label="Details">
                <x-section-heading number="03" overline="Details" class="mb-4" />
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
            </section>
        </div>

        {{-- 04 Family members --}}
        <section class="col-lg-4" aria-label="Family members">
            <x-section-heading number="04" overline="Family members" class="mb-4" />
            <p class="small text-body-secondary">Alumni may bring a spouse and children. Add them once, pick them at checkout.</p>
            @foreach ($family as $person)
                <button type="button" class="index-row w-100 bg-transparent border-0 border-bottom text-start" data-bs-toggle="modal" data-bs-target="#family-modal">
                    <span class="index-row-id">{{ $person['id'] }}</span>
                    <span class="index-row-title fs-3">{{ $person['name'] }}</span>
                    <span class="small text-body-secondary">{{ $person['relation'] }}</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </button>
            @endforeach
            <button type="button" class="btn btn-secondary w-100 mt-3" data-bs-toggle="modal" data-bs-target="#family-modal">Add family member</button>
        </section>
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
                            <label for="family-relation" class="form-label">Relationship</label>
                            <select id="family-relation" class="form-select">
                                <option>Spouse</option>
                                <option>Child</option>
                            </select>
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
