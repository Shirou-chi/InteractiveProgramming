{{-- Module: M1 Member & Access | Owner: Pee Yong Qin | Screen 1.04 Users: search and manage --}}
@extends('layouts.admin')

@section('title', 'Users')

@php
    // Dummy data (Nurul Huda, Sports Office admin)
    // Scoreboard above the table: number, label, text colour
    $scores = [
        ['number' => '7', 'label' => 'Alumni IDs to verify', 'colour' => 'text-warning'],
        ['number' => '23', 'label' => 'Active bans', 'colour' => 'text-danger'],
        ['number' => '4', 'label' => 'Suspended', 'colour' => ''],
        ['number' => '+214', 'label' => 'New this month', 'colour' => 'text-primary'],
    ];

    // The counts are on the scoreboard, so the chips only keep the one the admin acts on
    $filters = [
        ['id' => 'all', 'label' => 'All roles'],
        ['id' => 'pending', 'label' => 'Alumni ID pending · 7'],
        ['id' => 'banned', 'label' => 'Banned'],
        ['id' => 'suspended', 'label' => 'Suspended'],
    ];

    // alumniId / status: [status-badge type, label] or null for "-"
    $users = [
        ['initials' => 'DW', 'name' => 'Daniel Wong Kah Leong', 'email' => 'daniel.wong88@gmail.com', 'role' => 'alumni',
         'alumniId' => ['pending', 'Pending · A20-11873'], 'status' => ['confirmed', 'Active'], 'last' => 'Sat 21 Nov', 'verify' => true],
        ['initials' => 'AR', 'name' => 'Aisyah Rahman', 'email' => 'aisyah.rahman@student.tarc.edu.my', 'role' => 'student',
         'alumniId' => null, 'status' => ['no-show', 'Banned to 24 Nov'], 'last' => 'Sat 21 Nov', 'verify' => false],
        ['initials' => 'LW', 'name' => 'Lim Wei Jie', 'email' => 'limwj-wm22@student.tarc.edu.my', 'role' => 'student',
         'alumniId' => null, 'status' => ['confirmed', 'Active'], 'last' => 'Wed 25 Nov', 'verify' => false],
        ['initials' => 'SA', 'name' => 'Dr. Siti Aminah', 'email' => 'sitiaminah@tarc.edu.my', 'role' => 'staff',
         'alumniId' => null, 'status' => ['confirmed', 'Active'], 'last' => 'Fri 20 Nov', 'verify' => false],
        ['initials' => 'CM', 'name' => 'Chong Mei Ling', 'email' => 'chong.meiling@gmail.com', 'role' => 'alumni',
         'alumniId' => ['confirmed', 'Verified'], 'status' => ['confirmed', 'Active'], 'last' => 'Tue 24 Nov', 'verify' => false],
        ['initials' => 'RK', 'name' => 'Rajesh Kumar', 'email' => 'rajesh.k@yahoo.com', 'role' => 'public',
         'alumniId' => null, 'status' => ['cancelled', 'Suspended'], 'last' => '14 Oct', 'verify' => false],
    ];
@endphp

@section('content')
    {{-- Page header: full width. The lime action (Verify ID) sits on the row that needs it. --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Members</h1>
            <p class="text-body-secondary mb-0">12,486 members. Every change goes to the audit log.</p>
        </div>
        <button type="button" class="btn btn-secondary">Export CSV</button>
    </header>

    {{-- Scoreboard: one row of equal-height number cards (2 per row on phones, 4 from 768px) --}}
    <div class="row row-cols-2 row-cols-md-4 g-3 g-md-4 mb-4 mb-md-5">
        @foreach ($scores as $score)
            <div class="col">
                <div class="card h-100">
                    <div class="card-body">
                        <span class="score-num d-block mb-2 {{ $score['colour'] }}">{{ $score['number'] }}</span>
                        <span class="small">{{ $score['label'] }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Search + filter chips. Prototype: the search reloads the page, chips don't filter yet. --}}
    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
        <form class="position-relative flex-grow-1 m1-search" role="search" action="{{ route('member.admin.users') }}" method="get">
            <label for="user-search" class="visually-hidden">Search name, email or student ID</label>
            <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3 text-body-secondary" aria-hidden="true"></i>
            <input type="search" id="user-search" name="q" class="form-control ps-5" placeholder="Search name, email or student ID">
        </form>
        <div class="d-flex flex-wrap gap-2" role="group" aria-label="Filter members">
            @foreach ($filters as $filter)
                <input type="radio" class="btn-check" name="filter" id="filter-{{ $filter['id'] }}" @checked($filter['id'] === 'pending')>
                <label class="btn btn-sm chip" for="filter-{{ $filter['id'] }}">{{ $filter['label'] }}</label>
            @endforeach
        </div>
    </div>

    {{-- Members table (scrolls sideways inside the card on phones) --}}
    <div class="card mb-4">
        <div class="table-responsive position-relative">
            <table class="table align-middle small mb-0">
                <thead>
                    <tr>
                        <th scope="col" class="overline ps-4 py-3">Member</th>
                        <th scope="col" class="overline py-3">Role</th>
                        <th scope="col" class="overline py-3">Alumni ID</th>
                        <th scope="col" class="overline py-3">Status</th>
                        <th scope="col" class="overline py-3">Last booking</th>
                        <th scope="col" class="pe-4"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="avatar pill-{{ $user['role'] }}" aria-hidden="true">{{ $user['initials'] }}</span>
                                    <div class="lh-sm">
                                        <div class="text-nowrap">{{ $user['name'] }}</div>
                                        <small class="text-body-secondary">{{ $user['email'] }}</small>
                                    </div>
                                </div>
                            </td>
                            <td><x-status-badge :type="$user['role']" /></td>
                            <td>
                                @if ($user['alumniId'])
                                    <x-status-badge :type="$user['alumniId'][0]" :label="$user['alumniId'][1]" />
                                @else
                                    <span class="text-body-secondary">-</span>
                                @endif
                            </td>
                            <td><x-status-badge :type="$user['status'][0]" :label="$user['status'][1]" /></td>
                            <td class="text-nowrap">{{ $user['last'] }}</td>
                            <td class="pe-4">
                                <div class="d-flex align-items-center justify-content-end gap-1">
                                    @if ($user['verify'])
                                        <a href="{{ route('member.admin.user-detail') }}" class="btn btn-primary btn-sm text-nowrap">Verify ID</a>
                                    @else
                                        <a href="{{ route('member.admin.user-detail') }}" class="btn btn-secondary btn-sm">View</a>
                                    @endif
                                    <div class="dropdown">
                                        <button type="button" class="btn btn-link btn-sm text-body-secondary" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="More actions for {{ $user['name'] }}">
                                            <i class="bi bi-three-dots" aria-hidden="true"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li><a class="dropdown-item" href="{{ route('member.admin.user-detail') }}">Change role</a></li>
                                            <li><a class="dropdown-item" href="{{ route('member.admin.user-detail') }}">Verify Alumni ID</a></li>
                                            <li><a class="dropdown-item text-danger" href="{{ route('member.admin.user-detail') }}">Suspend account</a></li>
                                        </ul>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    <nav class="d-flex align-items-center gap-2" aria-label="Members pages">
        <span class="small text-body-secondary me-auto">1-25 of 12,486</span>
        <button type="button" class="btn btn-secondary btn-sm" disabled>Previous</button>
        <a href="{{ route('member.admin.users') }}" class="btn btn-secondary btn-sm">Next</a>
    </nav>
@endsection
