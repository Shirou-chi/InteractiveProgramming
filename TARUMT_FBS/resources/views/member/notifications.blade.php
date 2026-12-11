{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
@extends('layouts.member')

@section('title', 'Notifications')

@php
    $looks = [
        'booking_reminder' => ['icon' => 'bi-clock', 'colour' => 'info'],
        'event_decision' => ['icon' => 'bi-calendar-check', 'colour' => 'success'],
        'open_match' => ['icon' => 'bi-people', 'colour' => 'primary'],
        'split_request' => ['icon' => 'bi-credit-card', 'colour' => 'warning'],
        'ban' => ['icon' => 'bi-slash-circle', 'colour' => 'danger'],
        'account' => ['icon' => 'bi-person-check', 'colour' => 'secondary'],
    ];
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Notifications</h1>
        <p class="text-body-secondary mb-0">Booking reminders, event decisions, open-match joins, split payments and ban notices.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-lg-8 card-stack">
            <section class="card" aria-label="Notification list">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <nav class="d-flex flex-wrap gap-2" aria-label="Filter notifications">
                            <a href="{{ route('member.notifications') }}" class="btn btn-sm chip {{ $unreadOnly ? '' : 'active' }}"
                               @if (! $unreadOnly) aria-current="page" @endif>All · {{ $totalCount }}</a>
                            <a href="{{ route('member.notifications', ['filter' => 'unread']) }}" class="btn btn-sm chip {{ $unreadOnly ? 'active' : '' }}"
                               @if ($unreadOnly) aria-current="page" @endif>Unread · {{ $unreadCount }}</a>
                        </nav>
                        @if ($unreadCount > 0)
                            <form action="{{ route('member.notifications.read-all') }}" method="post" class="ms-auto">
                                @csrf
                                <button type="submit" class="btn btn-secondary btn-sm">Mark all read</button>
                            </form>
                        @endif
                    </div>

                    @forelse ($groups as $group => $items)
                        <h2 class="overline mt-4 mb-1">{{ $group }}</h2>
                        @foreach ($items as $item)
                            @php
                                $look = $looks[$item->type] ?? ['icon' => 'bi-bell', 'colour' => 'secondary'];
                                $unread = $item->read_at === null;
                                $time = $item->created_at->timezone('Asia/Kuala_Lumpur');
                                $link = $item->link();
                            @endphp
                            <div id="n{{ $item->id }}" class="d-flex align-items-start gap-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                                <span class="font-monospace small text-body-secondary m1-time pt-1">{{ $group === 'Today' ? $time->format('H:i') : $time->format('j M') }}</span>
                                <span class="d-none d-md-inline-flex rounded-3 p-2 bg-{{ $look['colour'] }}-subtle text-{{ $look['colour'] }}" aria-hidden="true">
                                    <i class="bi {{ $look['icon'] }} fs-5"></i>
                                </span>
                                <div class="flex-grow-1">
                                    <div class="{{ $unread ? 'fw-medium' : '' }}">
                                        @if ($link)
                                            <a href="{{ route('member.notifications.open', $item->id) }}" class="link-body-emphasis">{{ $item->message }}</a>
                                        @else
                                            {{ $item->message }}
                                        @endif
                                        @if ($unread)
                                            <span class="dot text-info ms-2 d-none d-md-inline-block"></span><span class="visually-hidden">(unread)</span>
                                        @endif
                                    </div>
                                    <small class="text-body-secondary">{{ $types[$item->type] ?? $item->type }}</small>
                                </div>
                                @if ($unread)
                                    <form action="{{ route('member.notifications.read', $item->id) }}" method="post">
                                        @csrf
                                        <button type="submit" class="btn btn-link btn-sm p-0 text-nowrap">Mark read</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    @empty
                        <p class="text-body-secondary mt-4 mb-0">{{ $unreadOnly ? 'No unread notifications.' : 'No notifications yet.' }}</p>
                    @endforelse

                    @if ($notifications->hasPages())
                        <div class="d-flex gap-2 mt-3">
                            @if ($notifications->previousPageUrl())
                                <a href="{{ $notifications->previousPageUrl() }}" class="btn btn-secondary btn-sm">Newer</a>
                            @endif
                            @if ($notifications->nextPageUrl())
                                <a href="{{ $notifications->nextPageUrl() }}" class="btn btn-secondary btn-sm">Show older</a>
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-lg-4 card-stack">
            <button class="btn btn-secondary w-100 d-md-none" type="button" data-bs-toggle="collapse" data-bs-target="#email-prefs" aria-expanded="false" aria-controls="email-prefs">
                <i class="bi bi-envelope me-1" aria-hidden="true"></i> Email preferences
            </button>
            <div class="collapse d-md-flex flex-column" id="email-prefs">
                <form class="card flex-grow-1" action="{{ route('member.notifications.preferences') }}" method="post" aria-labelledby="email-title">
                    @csrf
                    <div class="card-body">
                        <h2 id="email-title" class="h3 mb-1">Email me about</h2>
                        <p class="small text-body-secondary mb-2">Everything shows here. Pick what also goes to your inbox.</p>
                        <p class="small text-body-secondary mb-2">Alumni and account decisions, changes to bookings you joined, and ban notices are always emailed.</p>
                        @foreach ($emailTypes as $type => $label)
                            <div class="d-flex align-items-center justify-content-between py-3 border-bottom">
                                <label for="pref-{{ $type }}">{{ $label }}</label>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input fs-4" type="checkbox" role="switch" id="pref-{{ $type }}" name="email[{{ $type }}]" value="1" @checked($emailOn[$type] ?? false)>
                                </div>
                            </div>
                        @endforeach
                        <div class="d-flex align-items-center justify-content-between pt-3">
                            <span>Ban and appeal notices</span>
                            <span class="small text-body-secondary">Always on</span>
                        </div>
                    </div>
                    <div class="card-footer px-4 py-3">
                        <button type="submit" class="btn btn-secondary w-100">Save preferences</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
