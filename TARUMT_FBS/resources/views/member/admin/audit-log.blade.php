{{-- Module: M1 Member & Access | Owner: Pee Yong Qin | Screen 1.06 Audit log --}}
@extends('layouts.admin')

@section('title', 'Audit log')

@php
    // Dummy data. 'code' = true shows the record in mono (penalty and Alumni ID codes).
    $filters = [
        ['id' => 'all', 'label' => 'All actions'],
        ['id' => 'roles', 'label' => 'Roles'],
        ['id' => 'penalties', 'label' => 'Penalties'],
        ['id' => 'prices', 'label' => 'Prices'],
        ['id' => 'week', 'label' => 'Last 7 days'],
    ];

    $log = [
        ['when' => '23 Nov 16:42', 'admin' => 'Nurul Huda', 'action' => 'Approved appeal', 'record' => 'PN-2611-0187', 'code' => true, 'change' => 'Ban lifted early (was to 24 Nov)'],
        ['when' => '23 Nov 15:10', 'admin' => 'Nurul Huda', 'action' => 'Verified Alumni ID', 'record' => 'A19-04432', 'code' => true, 'change' => 'Pending → Verified'],
        ['when' => '23 Nov 11:03', 'admin' => 'Ahmad Faiz', 'action' => 'Changed role', 'record' => 'Siti Aminah', 'code' => false, 'change' => 'Public → Staff'],
        ['when' => '22 Nov 21:28', 'admin' => 'System', 'action' => 'Created penalty', 'record' => 'PN-2611-0186', 'code' => true, 'change' => 'Damaged futsal ball · RM25'],
        ['when' => '22 Nov 09:15', 'admin' => 'Ahmad Faiz', 'action' => 'Updated price', 'record' => 'Futsal · Public · Weekend', 'code' => false, 'change' => 'RM140.00 → RM150.00'],
        ['when' => '21 Nov 18:02', 'admin' => 'Nurul Huda', 'action' => 'Added closure', 'record' => 'Futsal Court · 29 Nov', 'code' => false, 'change' => 'Closed due to Tarcian Run'],
        ['when' => '20 Nov 14:47', 'admin' => 'Nurul Huda', 'action' => 'Suspended account', 'record' => 'Rajesh Kumar', 'code' => false, 'change' => 'Active → Suspended'],
        ['when' => '20 Nov 10:20', 'admin' => 'Ahmad Faiz', 'action' => 'Renamed unit', 'record' => 'Badminton · Court 1 (Copy)', 'code' => false, 'change' => '→ Court 5'],
    ];
@endphp

@section('content')
    {{-- Page header: full width. Read-only page, so the only action is the export. --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Audit log</h1>
            <p class="text-body-secondary mb-0">Every change to users, roles, penalties, prices and facilities. Read-only, kept for 2 years.</p>
        </div>
        <button type="button" class="btn btn-secondary">Export CSV</button>
    </header>

    {{-- Search + filter chips. Prototype: the search reloads the page, chips don't filter yet. --}}
    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
        <form class="position-relative flex-grow-1 m1-search" role="search" action="{{ route('member.admin.audit-log') }}" method="get">
            <label for="log-search" class="visually-hidden">Search admin, member or record ID</label>
            <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3 text-body-secondary" aria-hidden="true"></i>
            <input type="search" id="log-search" name="q" class="form-control ps-5" placeholder="Search admin, member or record ID">
        </form>
        <div class="d-flex flex-wrap gap-2" role="group" aria-label="Filter changes">
            @foreach ($filters as $filter)
                <input type="radio" class="btn-check" name="filter" id="filter-{{ $filter['id'] }}" @checked($loop->first)>
                <label class="btn btn-sm chip" for="filter-{{ $filter['id'] }}">{{ $filter['label'] }}</label>
            @endforeach
        </div>
    </div>

    {{-- Log table (scrolls sideways inside the card on phones) --}}
    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle small mb-0">
                <thead>
                    <tr>
                        <th scope="col" class="overline ps-4 py-3">When</th>
                        <th scope="col" class="overline py-3">Admin</th>
                        <th scope="col" class="overline py-3">Action</th>
                        <th scope="col" class="overline py-3">Record</th>
                        <th scope="col" class="overline pe-4 py-3">Change</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($log as $row)
                        <tr>
                            <td class="ps-4 py-3 font-monospace text-nowrap">{{ $row['when'] }}</td>
                            <td class="text-nowrap">{{ $row['admin'] }}</td>
                            <td class="text-nowrap">{{ $row['action'] }}</td>
                            <td class="text-nowrap {{ $row['code'] ? 'font-monospace' : '' }}">{{ $row['record'] }}</td>
                            <td class="pe-4 text-nowrap">{{ $row['change'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
