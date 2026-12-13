{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
@extends('layouts.admin')

@section('title', 'Audit log')

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Audit log</h1>
        <p class="text-body-secondary mb-0">Recorded account and Alumni ID review actions with their reasons.</p>
    </header>

    <form class="row g-2 align-items-end mb-4" action="{{ route('member.admin.audit-log') }}" method="get" role="search" data-live-list="#audit-results" data-live-full-page data-live-selects>
        <div class="col-md-6">
            <label for="log-search" class="form-label">Search records</label>
            <input type="search" id="log-search" name="q" class="form-control" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Admin, action, member or reason">
        </div>
        <div class="col-md-3">
            <label for="action-filter" class="form-label">Action</label>
            <select id="action-filter" name="action" class="form-select">
                <option value="">All actions</option>
                @foreach (['Suspended account', 'Restored account', 'Approved Alumni ID', 'Rejected Alumni ID', 'Resubmitted Alumni ID', 'Updated profile', 'Changed password', 'Bootstrapped super admin', 'Created facility admin', 'Updated facility admin', 'Reset facility admin password', 'Revoked facility admin', 'Restored facility admin', 'Approved appeal', 'Rejected appeal', 'Sent notification'] as $action)
                    <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <noscript><button type="submit" class="btn btn-primary">Apply</button></noscript>
            <a href="{{ route('member.admin.audit-log') }}" class="btn btn-secondary">Clear</a>
        </div>
    </form>

    <div id="audit-results" aria-live="polite">
    <div class="card mb-4"><div class="table-responsive">
        <table class="table align-middle small mb-0">
            <thead><tr>
                <th scope="col" class="overline ps-4 py-3">When</th>
                <th scope="col" class="overline py-3">Actor</th>
                <th scope="col" class="overline py-3">Action</th>
                <th scope="col" class="overline py-3">Record</th>
                <th scope="col" class="overline pe-4 py-3">Reason</th>
            </tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="ps-4 py-3 font-monospace text-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                        <td>{{ $log->user?->name ?? 'Deleted user' }}</td>
                        <td>{{ $log->action }}</td>
                        <td>{{ $log->target }}</td>
                        <td class="pe-4">{{ $log->reason ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-body-secondary py-5">No audit records match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>

    <nav class="d-flex align-items-center gap-2" aria-label="Audit log pages">
        <span class="small text-body-secondary me-auto">{{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }} of {{ $logs->total() }}</span>
        @if ($logs->onFirstPage())
            <span class="btn btn-secondary btn-sm disabled">Previous</span>
        @else
            <a href="{{ $logs->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a>
        @endif
        @if ($logs->hasMorePages())
            <a href="{{ $logs->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
        @else
            <span class="btn btn-secondary btn-sm disabled">Next</span>
        @endif
    </nav>
    </div>
@endsection
