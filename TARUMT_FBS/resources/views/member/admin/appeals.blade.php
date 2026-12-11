{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
@extends('layouts.admin')

@section('title', 'Appeals')

@php
    $types = \App\Services\PenaltyService::TYPES;
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Appeals</h1>
        <p class="text-body-secondary mb-0">{{ $pending->total() }} waiting, newest first. Open one, read the member's side, then approve or reject.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-xl-4 card-stack">
            <form class="card" action="{{ route('member.admin.appeals.import-no-shows') }}" method="post" aria-labelledby="no-show-title">
                @csrf
                <div class="card-body">
                    <h2 id="no-show-title" class="h3 mb-1">No-shows</h2>
                    <p class="small text-body-secondary mb-3">No-shows are normally processed automatically. Use this to retry any records still missing a booking ban.</p>
                    <button type="submit" class="btn btn-secondary w-100">Import no-shows</button>
                    <a href="{{ route('booking.admin.check-in') }}#no-show-records" class="d-block small mt-3">View no-show records</a>
                </div>
            </form>

            @foreach (['Waiting' => $pending, 'Closed' => $decided] as $group => $items)
                <section class="card" aria-labelledby="{{ Str::lower($group) }}-title">
                    <div class="card-body">
                        <h2 id="{{ Str::lower($group) }}-title" class="h3 mb-3">{{ $group }}</h2>
                        @if ($items->isEmpty())
                            <p class="text-body-secondary mb-0">{{ $group === 'Waiting' ? 'No appeals waiting.' : 'No closed appeals yet.' }}</p>
                        @else
                            <nav class="d-flex flex-column gap-1" aria-label="{{ $group }} appeals">
                                @foreach ($items as $item)
                                    @php
                                        $isOpen = $selected && $selected->id === $item->id;
                                        $itemName = $item->penalty->member->user->name;
                                    @endphp
                                    <a href="{{ route('member.admin.appeals', array_filter(['appeal' => $item->id, 'page' => request('page'), 'decided_page' => request('decided_page')])) }}"
                                       class="d-flex align-items-center gap-3 p-3 text-body text-decoration-none rounded-4 {{ $isOpen ? 'border border-primary bg-body-secondary' : '' }}"
                                       @if ($isOpen) aria-current="true" @endif>
                                        <span class="avatar" aria-hidden="true">{{ strtoupper(mb_substr($itemName, 0, 2)) }}</span>
                                        <span class="flex-grow-1 lh-sm">
                                            <span class="d-block mb-1">{{ $itemName }}</span>
                                            <small class="text-body-secondary">{{ $types[$item->penalty->type] ?? $item->penalty->type }} · {{ Str::limit($item->penalty->reason, 40) }}</small>
                                        </span>
                                        @if ($group === 'Waiting')
                                            <span class="small text-body-secondary text-nowrap">{{ $item->created_at->shortAbsoluteDiffForHumans() }}</span>
                                        @else
                                            <x-status-badge :type="$item->status === 'approved' ? 'confirmed' : ($item->status === 'expired' ? 'neutral' : 'cancelled')" :label="Str::ucfirst($item->status)" />
                                        @endif
                                    </a>
                                @endforeach
                            </nav>
                        @endif
                        @if ($items->hasPages())
                            <div class="d-flex gap-2 mt-3">
                                @if ($items->previousPageUrl())
                                    <a href="{{ $items->previousPageUrl() }}" class="btn btn-secondary btn-sm">Newer</a>
                                @endif
                                @if ($items->nextPageUrl())
                                    <a href="{{ $items->nextPageUrl() }}" class="btn btn-secondary btn-sm">Show older</a>
                                @endif
                            </div>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>

        <div class="col-xl-8 align-self-start {{ request()->filled('appeal') ? 'order-first order-xl-0' : '' }}">
            @if ($selected)
                @php
                    $penalty = $selected->penalty;
                    $appealUser = $penalty->member->user;
                    [$reason, $story] = array_pad(explode("\n", $selected->explanation, 2), 2, '');
                @endphp
                <form class="card" action="{{ route('member.admin.appeals.approve', $selected->id) }}" method="post" aria-labelledby="appeal-name">
                    @csrf
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-center gap-3 mb-1">
                            <h2 id="appeal-name" class="h3 mb-0">
                                <a href="{{ route('member.admin.user-detail', $appealUser->id) }}" class="text-body">{{ $appealUser->name }}</a>
                            </h2>
                            <x-status-badge :type="$penalty->member->accountType()" />
                        </div>
                        <p class="font-monospace small text-body-secondary mb-3">Penalty #{{ $penalty->id }} · appeal sent {{ $selected->created_at->format('j M Y, H:i') }}</p>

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
                            <label for="appeal-reply" class="form-label">Reply to member (optional, sent with the decision)</label>
                            <input type="text" id="appeal-reply" name="reply" class="form-control" maxlength="255" value="{{ old('reply') }}">
                        @else
                            <p class="mb-0">
                                <x-status-badge :type="$selected->status === 'approved' ? 'confirmed' : ($selected->status === 'expired' ? 'neutral' : 'cancelled')" :label="Str::ucfirst($selected->status)" />
                                <span class="small text-body-secondary ms-2">{{ $selected->reviewer ? 'by ' . $selected->reviewer->user->name . ' · ' : '' }}{{ $selected->updated_at->format('j M Y, H:i') }}</span>
                            </p>
                            @if ($selected->status === 'expired')
                                <p class="small text-body-secondary mt-2 mb-0">The booking ban ended before this appeal was reviewed, so it closed automatically.</p>
                            @endif
                        @endif
                    </div>
                    @if ($selected->status === 'pending')
                        <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                            <button type="submit" class="btn btn-primary">Approve and lift penalty</button>
                            <button type="submit" formaction="{{ route('member.admin.appeals.reject', $selected->id) }}" class="btn btn-secondary">Reject appeal</button>
                        </div>
                    @endif
                </form>
            @else
                <section class="card">
                    <div class="card-body">
                        <p class="text-body-secondary mb-0">No appeal to review. New appeals show up here.</p>
                    </div>
                </section>
            @endif
        </div>
    </div>
@endsection
