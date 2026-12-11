{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
@extends('layouts.admin')

@section('title', 'Members')

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Members</h1>
        <p class="text-body-secondary mb-0">{{ number_format($counts['total']) }} members. Account changes are recorded in the <a href="{{ route('member.admin.audit-log') }}">audit log</a>.</p>
    </header>

    <div class="row row-cols-2 row-cols-md-4 g-3 g-md-4 mb-4 mb-md-5">
        @foreach ([
            ['number' => $counts['total'], 'label' => 'Members', 'colour' => ''],
            ['number' => $counts['pending'], 'label' => 'Alumni IDs pending', 'colour' => 'text-warning'],
            ['number' => $counts['suspended'], 'label' => 'Suspended', 'colour' => 'text-danger'],
            ['number' => $counts['new'], 'label' => 'New this month', 'colour' => 'text-primary'],
        ] as $score)
            <div class="col"><div class="card h-100"><div class="card-body">
                <span class="score-num d-block mb-2 {{ $score['colour'] }}">{{ number_format($score['number']) }}</span>
                <span class="small">{{ $score['label'] }}</span>
            </div></div></div>
        @endforeach
    </div>

    <form class="row g-2 align-items-end mb-4" action="{{ route('member.admin.users') }}" method="get" role="search" data-live-list="#member-results" data-live-full-page data-live-selects>
        <div class="col-md-6">
            <label for="user-search" class="form-label">Search member</label>
            <input type="search" id="user-search" name="q" class="form-control" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Name, email, member or campus ID">
        </div>
        <div class="col-6 col-md-2">
            <label for="role-filter" class="form-label">Role</label>
            <select id="role-filter" name="role" class="form-select">
                <option value="">All roles</option>
                @foreach (['student' => 'Student', 'staff' => 'Staff', 'alumni' => 'Alumni', 'public' => 'Public'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['role'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="status-filter" class="form-label">Status</label>
            <select id="status-filter" name="status" class="form-select">
                <option value="">All statuses</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>Suspended</option>
                <option value="pending-alumni" @selected(($filters['status'] ?? '') === 'pending-alumni')>Alumni ID pending</option>
                <option value="verified-alumni" @selected(($filters['status'] ?? '') === 'verified-alumni')>Alumni ID verified</option>
                <option value="rejected-alumni" @selected(($filters['status'] ?? '') === 'rejected-alumni')>Alumni ID rejected</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <noscript><button type="submit" class="btn btn-primary">Apply</button></noscript>
            <a href="{{ route('member.admin.users') }}" class="btn btn-secondary">Clear</a>
        </div>
    </form>

    <div id="member-results" aria-live="polite">
    <div class="card mb-4">
        <div class="table-responsive position-relative">
            <table class="table align-middle small mb-0">
                <thead><tr>
                    <th scope="col" class="overline ps-4 py-3">Member</th>
                    <th scope="col" class="overline py-3">Role</th>
                    <th scope="col" class="overline py-3">Alumni ID</th>
                    <th scope="col" class="overline py-3">Status</th>
                    <th scope="col" class="overline py-3">Joined</th>
                    <th scope="col" class="pe-4"><span class="visually-hidden">Actions</span></th>
                </tr></thead>
                <tbody>
                    @forelse ($users as $user)
                        @php $role = $user->member->accountType(); @endphp
                        <tr>
                            <td class="ps-4"><div class="d-flex align-items-center gap-3">
                                <span class="avatar pill-{{ $role }}" aria-hidden="true">{{ strtoupper(mb_substr($user->name, 0, 2)) }}</span>
                                <div class="lh-sm"><div>{{ $user->name }}</div><small class="text-body-secondary">{{ $user->email }}</small></div>
                            </div></td>
                            <td><x-status-badge :type="$role" /></td>
                            <td>
                                @if ($user->member->alumniProfile)
                                    @php $alumniStatus = $user->member->alumniProfile->reviewStatus(); @endphp
                                    <x-status-badge :type="$alumniStatus === 'verified' ? 'confirmed' : ($alumniStatus === 'rejected' ? 'danger' : 'pending')" :label="ucfirst($alumniStatus)" />
                                    <small class="d-block text-body-secondary mt-1 font-monospace">{{ $user->member->alumniProfile->alumni_id }}</small>
                                @else
                                    <span class="text-body-secondary">—</span>
                                @endif
                            </td>
                            <td><x-status-badge :type="$user->status === 'active' ? 'confirmed' : 'danger'" :label="ucfirst($user->status)" /></td>
                            <td class="text-nowrap">{{ $user->member->joined_at?->format('d M Y') ?? '—' }}</td>
                            <td class="pe-4 text-end"><a href="{{ route('member.admin.user-detail', $user) }}" class="btn btn-secondary btn-sm">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-body-secondary py-5">No members match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <nav class="d-flex align-items-center gap-2" aria-label="Members pages">
        <span class="small text-body-secondary me-auto">{{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} of {{ $users->total() }}</span>
        @if ($users->onFirstPage())
            <span class="btn btn-secondary btn-sm disabled">Previous</span>
        @else
            <a href="{{ $users->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a>
        @endif
        @if ($users->hasMorePages())
            <a href="{{ $users->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
        @else
            <span class="btn btn-secondary btn-sm disabled">Next</span>
        @endif
    </nav>
    </div>
@endsection
