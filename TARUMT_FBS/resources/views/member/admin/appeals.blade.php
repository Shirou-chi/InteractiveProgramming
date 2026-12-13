{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
@extends('layouts.admin')

@section('title', 'Appeals')

@php
    $types = \App\Services\PenaltyService::TYPES;
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Appeals</h1>
        <p class="text-body-secondary mb-0">{{ $waitingTotal }} waiting, newest first. Review the member's reason before making a decision.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="row row-cols-2 g-3 g-md-4 mb-4">
        <div class="col">
            <div class="card h-100"><div class="card-body">
                <span class="score-num d-block mb-2">{{ number_format($waitingTotal) }}</span>
                <span class="small">Waiting for review</span>
            </div></div>
        </div>
        <div class="col">
            <div class="card h-100"><div class="card-body">
                <span class="score-num d-block mb-2">{{ number_format($closedTotal) }}</span>
                <span class="small">Closed appeals</span>
            </div></div>
        </div>
    </div>

    <section class="card mb-4" aria-labelledby="no-show-title">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="me-auto">
                <h2 id="no-show-title" class="h4 mb-1">No-show recovery</h2>
                <p class="small text-body-secondary mb-0">No-shows are normally processed automatically. Retry records missing a booking ban.</p>
            </div>
            <form action="{{ route('member.admin.appeals.import-no-shows') }}" method="post">
                @csrf
                <button type="submit" class="btn btn-secondary">Import no-shows</button>
            </form>
            <a href="{{ route('booking.admin.check-in') }}#no-show-records" class="small">View no-show records</a>
        </div>
    </section>

    <form class="row g-2 align-items-end mb-4" action="{{ route('member.admin.appeals') }}" method="get" role="search" data-live-list="#appeals-results" data-live-full-page>
        <div class="col-md-8">
            <label for="appeal-search" class="form-label">Search appeals</label>
            <input type="search" id="appeal-search" name="q" class="form-control" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Member, email, penalty or reason">
        </div>
        <div class="col-md-4 d-flex gap-2">
            <noscript><button type="submit" class="btn btn-primary">Search</button></noscript>
            <a href="{{ route('member.admin.appeals') }}" class="btn btn-secondary">Clear</a>
        </div>
    </form>

    <div id="appeals-results" aria-live="polite">
        @if ($selected)
            @php
                $penalty = $selected->penalty;
                $appealUser = $penalty->member->user;
                [$reason, $story] = array_pad(explode("\n", $selected->explanation, 2), 2, '');
            @endphp
            <section id="appeal-detail" class="card mb-4 {{ request()->filled('appeal') ? '' : 'd-none' }}" aria-labelledby="appeal-name">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-1">
                        <h2 id="appeal-name" class="h3 mb-0">
                            <a href="{{ route('member.admin.user-detail', $appealUser->id) }}" class="text-body">{{ $appealUser->name }}</a>
                        </h2>
                        <x-status-badge :type="$penalty->member->accountType()" />
                        <x-status-badge :type="$selected->status === 'pending' ? 'pending' : ($selected->status === 'approved' ? 'confirmed' : ($selected->status === 'expired' ? 'neutral' : 'cancelled'))" :label="Str::ucfirst($selected->status)" />
                    </div>
                    <p class="font-monospace small text-body-secondary mb-4">Penalty #{{ $penalty->id }} · appeal sent {{ $selected->created_at->format('j M Y, H:i') }}</p>

                    <dl class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <dt class="overline mb-1">Penalty</dt>
                            <dd class="mb-0">
                                {{ $types[$penalty->type] ?? $penalty->type }}{{ $penalty->type === 'ban' && $penalty->ends_at ? ' · ' . $penalty->length() . ' ban · ends ' . $penalty->ends_at->format('j M H:i') : '' }}{{ $penalty->type === 'fine' ? ' · RM' . number_format($penalty->amount, 2) : '' }}
                            </dd>
                        </div>
                        <div class="col-sm-6">
                            <dt class="overline mb-1">Record</dt>
                            <dd class="mb-0">{{ $penalty->reason }}</dd>
                        </div>
                    </dl>

                    <blockquote class="border-start border-3 ps-3 mb-4">
                        <p class="overline mb-1">Member's reason: "{{ $reason }}"</p>
                        <p class="mb-0" style="white-space: pre-line">{{ $story }}</p>
                    </blockquote>

                    @if ($selected->status === 'pending')
                        <form action="{{ route('member.admin.appeals.approve', $selected->id) }}" method="post">
                            @csrf
                            <label for="appeal-reply" class="form-label">Reply to member (optional, sent with the decision)</label>
                            <input type="text" id="appeal-reply" name="reply" class="form-control" maxlength="255" value="{{ old('reply') }}">
                            <div class="d-flex flex-wrap gap-2 mt-4">
                                <button type="submit" class="btn btn-primary">Approve and lift penalty</button>
                                <button type="submit" formaction="{{ route('member.admin.appeals.reject', $selected->id) }}" class="btn btn-secondary">Reject appeal</button>
                            </div>
                        </form>
                    @else
                        <p class="small text-body-secondary mb-0">{{ $selected->reviewer ? 'Reviewed by ' . $selected->reviewer->user->name . ' · ' : '' }}{{ $selected->updated_at->format('j M Y, H:i') }}</p>
                        @if ($selected->status === 'expired')
                            <p class="small text-body-secondary mt-2 mb-0">The booking ban ended before this appeal was reviewed, so it closed automatically.</p>
                        @endif
                    @endif
                </div>
            </section>
        @endif

        <section class="card mb-4" aria-labelledby="waiting-title">
            <div class="card-body pb-0 d-flex align-items-center justify-content-between gap-3">
                <h2 id="waiting-title" class="h3 mb-3">Waiting</h2>
                <span class="small text-body-secondary mb-3">{{ number_format($pending->total()) }} matching</span>
            </div>
            <div class="table-responsive d-none d-md-block">
                <table class="table align-middle small mb-0">
                    <thead><tr>
                        <th scope="col" class="overline ps-4 py-3">Member</th>
                        <th scope="col" class="overline py-3">Penalty</th>
                        <th scope="col" class="overline py-3">Appeal reason</th>
                        <th scope="col" class="overline py-3">Sent</th>
                        <th scope="col" class="pe-4"><span class="visually-hidden">Actions</span></th>
                    </tr></thead>
                    <tbody>
                        @forelse ($pending as $item)
                            @php
                                $itemUser = $item->penalty->member->user;
                                $itemReason = Str::before($item->explanation, "\n");
                            @endphp
                            <tr class="{{ $selected?->id === $item->id ? 'table-active' : '' }}">
                                <td class="ps-4"><div class="d-flex align-items-center gap-3">
                                    <span class="avatar" aria-hidden="true">{{ strtoupper(mb_substr($itemUser->name, 0, 2)) }}</span>
                                    <div class="lh-sm"><div>{{ $itemUser->name }}</div><small class="text-body-secondary">{{ $itemUser->email }}</small></div>
                                </div></td>
                                <td><span class="d-block">{{ $types[$item->penalty->type] ?? $item->penalty->type }}</span><small class="text-body-secondary">{{ Str::limit($item->penalty->reason, 55) }}</small></td>
                                <td>{{ Str::limit($itemReason, 55) }}</td>
                                <td class="text-nowrap">{{ $item->created_at->format('d M Y') }}</td>
                                <td class="pe-4 text-end"><a href="{{ route('member.admin.appeals', ['appeal' => $item->id] + request()->only('q', 'page', 'decided_page')) }}#appeal-detail" class="btn btn-secondary btn-sm" data-appeal-modal-link>Review</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-body-secondary py-5">{{ empty($filters['q']) ? 'No appeals waiting.' : 'No waiting appeals match this search.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="list-group list-group-flush d-md-none">
                @forelse ($pending as $item)
                    @php
                        $itemUser = $item->penalty->member->user;
                        $itemReason = Str::before($item->explanation, "\n");
                    @endphp
                    <div class="list-group-item px-4 py-3 {{ $selected?->id === $item->id ? 'bg-body-secondary' : '' }}">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <div class="fw-medium">{{ $itemUser->name }}</div>
                            <span class="small text-body-secondary text-nowrap">{{ $item->created_at->format('d M Y') }}</span>
                        </div>
                        <p class="small text-body-secondary mb-1">{{ $types[$item->penalty->type] ?? $item->penalty->type }} · {{ Str::limit($item->penalty->reason, 80) }}</p>
                        <p class="small mb-3">Member's reason: {{ Str::limit($itemReason, 80) }}</p>
                        <a href="{{ route('member.admin.appeals', ['appeal' => $item->id] + request()->only('q', 'page', 'decided_page')) }}#appeal-detail" class="btn btn-secondary btn-sm" data-appeal-modal-link>Review appeal</a>
                    </div>
                @empty
                    <p class="text-center text-body-secondary px-4 py-5 mb-0">{{ empty($filters['q']) ? 'No appeals waiting.' : 'No waiting appeals match this search.' }}</p>
                @endforelse
            </div>
            <nav class="card-footer d-flex align-items-center gap-2" aria-label="Waiting appeals pages">
                <span class="small text-body-secondary me-auto">{{ $pending->firstItem() ?? 0 }}–{{ $pending->lastItem() ?? 0 }} of {{ $pending->total() }}</span>
                @if ($pending->onFirstPage())
                    <span class="btn btn-secondary btn-sm disabled">Previous</span>
                @else
                    <a href="{{ $pending->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a>
                @endif
                @if ($pending->hasMorePages())
                    <a href="{{ $pending->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
                @else
                    <span class="btn btn-secondary btn-sm disabled">Next</span>
                @endif
            </nav>
        </section>

        <section class="card mb-4" aria-labelledby="closed-title">
            <div class="card-body pb-0 d-flex align-items-center justify-content-between gap-3">
                <h2 id="closed-title" class="h3 mb-3">Closed</h2>
                <span class="small text-body-secondary mb-3">{{ number_format($decided->total()) }} matching</span>
            </div>
            <div class="table-responsive d-none d-md-block">
                <table class="table align-middle small mb-0">
                    <thead><tr>
                        <th scope="col" class="overline ps-4 py-3">Member</th>
                        <th scope="col" class="overline py-3">Penalty</th>
                        <th scope="col" class="overline py-3">Decision</th>
                        <th scope="col" class="overline py-3">Updated</th>
                        <th scope="col" class="pe-4"><span class="visually-hidden">Actions</span></th>
                    </tr></thead>
                    <tbody>
                        @forelse ($decided as $item)
                            @php $itemUser = $item->penalty->member->user; @endphp
                            <tr class="{{ $selected?->id === $item->id ? 'table-active' : '' }}">
                                <td class="ps-4"><div class="d-flex align-items-center gap-3">
                                    <span class="avatar" aria-hidden="true">{{ strtoupper(mb_substr($itemUser->name, 0, 2)) }}</span>
                                    <div class="lh-sm"><div>{{ $itemUser->name }}</div><small class="text-body-secondary">{{ $itemUser->email }}</small></div>
                                </div></td>
                                <td><span class="d-block">{{ $types[$item->penalty->type] ?? $item->penalty->type }}</span><small class="text-body-secondary">{{ Str::limit($item->penalty->reason, 55) }}</small></td>
                                <td><x-status-badge :type="$item->status === 'approved' ? 'confirmed' : ($item->status === 'expired' ? 'neutral' : 'cancelled')" :label="Str::ucfirst($item->status)" /></td>
                                <td class="text-nowrap">{{ $item->updated_at->format('d M Y') }}</td>
                                <td class="pe-4 text-end"><a href="{{ route('member.admin.appeals', ['appeal' => $item->id] + request()->only('q', 'page', 'decided_page')) }}#appeal-detail" class="btn btn-secondary btn-sm" data-appeal-modal-link>View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-body-secondary py-5">{{ empty($filters['q']) ? 'No closed appeals yet.' : 'No closed appeals match this search.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="list-group list-group-flush d-md-none">
                @forelse ($decided as $item)
                    @php $itemUser = $item->penalty->member->user; @endphp
                    <div class="list-group-item px-4 py-3 {{ $selected?->id === $item->id ? 'bg-body-secondary' : '' }}">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <div class="fw-medium">{{ $itemUser->name }}</div>
                            <x-status-badge :type="$item->status === 'approved' ? 'confirmed' : ($item->status === 'expired' ? 'neutral' : 'cancelled')" :label="Str::ucfirst($item->status)" />
                        </div>
                        <p class="small text-body-secondary mb-1">{{ $types[$item->penalty->type] ?? $item->penalty->type }} · {{ Str::limit($item->penalty->reason, 80) }}</p>
                        <p class="small text-body-secondary mb-3">Updated {{ $item->updated_at->format('d M Y') }}</p>
                        <a href="{{ route('member.admin.appeals', ['appeal' => $item->id] + request()->only('q', 'page', 'decided_page')) }}#appeal-detail" class="btn btn-secondary btn-sm" data-appeal-modal-link>View decision</a>
                    </div>
                @empty
                    <p class="text-center text-body-secondary px-4 py-5 mb-0">{{ empty($filters['q']) ? 'No closed appeals yet.' : 'No closed appeals match this search.' }}</p>
                @endforelse
            </div>
            <nav class="card-footer d-flex align-items-center gap-2" aria-label="Closed appeals pages">
                <span class="small text-body-secondary me-auto">{{ $decided->firstItem() ?? 0 }}–{{ $decided->lastItem() ?? 0 }} of {{ $decided->total() }}</span>
                @if ($decided->onFirstPage())
                    <span class="btn btn-secondary btn-sm disabled">Previous</span>
                @else
                    <a href="{{ $decided->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a>
                @endif
                @if ($decided->hasMorePages())
                    <a href="{{ $decided->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
                @else
                    <span class="btn btn-secondary btn-sm disabled">Next</span>
                @endif
            </nav>
        </section>
    </div>

    <div class="modal fade" id="appeal-modal" tabindex="-1" aria-labelledby="appeal-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h4" id="appeal-modal-title">Appeal details</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" data-appeal-modal-body>
                    <p class="text-body-secondary mb-0" role="status">Loading appeal…</p>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modalElement = document.getElementById('appeal-modal');
            const modalBody = modalElement.querySelector('[data-appeal-modal-body]');
            const modal = window.bootstrap.Modal.getOrCreateInstance(modalElement);
            let request;

            document.addEventListener('click', async (event) => {
                const link = event.target.closest('a[data-appeal-modal-link]');
                if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

                event.preventDefault();
                request?.abort();
                request = new AbortController();
                modalBody.innerHTML = '<p class="text-body-secondary mb-0" role="status">Loading appeal…</p>';
                modal.show();

                try {
                    const response = await fetch(link.href, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        signal: request.signal,
                    });
                    if (!response.ok || response.redirected) throw new Error('Unable to load appeal');

                    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                    const detail = page.getElementById('appeal-detail');
                    if (!detail) throw new Error('Appeal details missing');

                    detail.id = 'appeal-modal-detail';
                    detail.classList.remove('card', 'mb-4', 'd-none');
                    detail.setAttribute('aria-labelledby', 'appeal-modal-name');
                    detail.querySelector('#appeal-name').id = 'appeal-modal-name';
                    const reply = detail.querySelector('#appeal-reply');
                    if (reply) reply.id = 'appeal-modal-reply';
                    const replyLabel = detail.querySelector('label[for="appeal-reply"]');
                    if (replyLabel) replyLabel.htmlFor = 'appeal-modal-reply';
                    modalBody.replaceChildren(detail);
                } catch (error) {
                    if (error.name !== 'AbortError') window.location.assign(link.href);
                }
            });

            modalElement.addEventListener('hidden.bs.modal', () => request?.abort());
        });
    </script>
@endpush
