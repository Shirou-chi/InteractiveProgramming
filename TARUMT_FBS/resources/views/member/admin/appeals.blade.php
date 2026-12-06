{{-- Module: M1 Member & Access | Owner: Pee Yong Qin | Screen 1.05 Appeal review --}}
@extends('layouts.admin')

@section('title', 'Appeals')

@php
    // Dummy data (Nurul Huda, Sports Office admin). The first appeal is open on the right.
    $waiting = [
        ['initials' => 'AR', 'name' => 'Aisyah Rahman', 'what' => 'No-show · Badminton Court 3', 'age' => '2 h'],
        ['initials' => 'TJ', 'name' => 'Tan Jia Wei', 'what' => 'Late return · 2 rackets', 'age' => '5 h'],
        ['initials' => 'NI', 'name' => 'Nur Izzati', 'what' => 'No-show · Gym Session 1', 'age' => '1 d'],
        ['initials' => 'KL', 'name' => 'Kevin Lau', 'what' => 'Damaged futsal ball', 'age' => '1 d'],
        ['initials' => 'PD', 'name' => 'Priya Devi', 'what' => 'No-show · Swimming Pool', 'age' => '2 d'],
    ];

    $appeal = [
        'code'    => 'PN-2611-0187',
        'name'    => 'Aisyah Rahman',
        'role'    => 'student',
        'penalty' => '3-day ban · ends 24 Nov 23:59',
        'record'  => 'Court 3 · 19:00 · not scanned · released 19:16',
        'reason'  => "I was there but couldn't check in",
        'story'   => 'I arrived at 19:05 but the counter QR scanner was down. Staff told me to wait, and by 19:20 the court was given away. Tan Jia Wei was with me.',
    ];
@endphp

@section('content')
    {{-- Page header: full width, then the columns start --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Appeals</h1>
        <p class="text-body-secondary mb-0">{{ count($waiting) }} waiting, newest first. Open one, read the evidence, then approve or reject.</p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: the waiting list. Right: the open appeal with the one main action.
             card-stack on both: the shorter card grows, so both cards share a top and bottom edge. --}}
        <div class="col-lg-5 col-xl-4 card-stack">
            <section class="card" aria-labelledby="waiting-title">
                <div class="card-body">
                    <h2 id="waiting-title" class="h3 mb-3">Waiting</h2>
                    <nav class="d-flex flex-column gap-1" aria-label="Appeals">
                        @foreach ($waiting as $item)
                            {{-- The open appeal is the selected one: lime border --}}
                            <a href="{{ route('member.admin.appeals') }}"
                               class="d-flex align-items-center gap-3 p-3 text-body text-decoration-none rounded-4 {{ $loop->first ? 'border border-primary bg-body-secondary' : '' }}"
                               @if ($loop->first) aria-current="true" @endif>
                                <span class="avatar" aria-hidden="true">{{ $item['initials'] }}</span>
                                <span class="flex-grow-1 lh-sm">
                                    <span class="d-block mb-1">{{ $item['name'] }}</span>
                                    <small class="text-body-secondary">{{ $item['what'] }}</small>
                                </span>
                                <span class="small text-body-secondary text-nowrap">{{ $item['age'] }}</span>
                            </a>
                        @endforeach
                    </nav>
                </div>
            </section>
        </div>

        <div class="col-lg-7 col-xl-8 card-stack">
            {{-- Prototype: both buttons reload the list. Add method="post", @csrf and name="" when the backend exists. --}}
            <form class="card" action="{{ route('member.admin.appeals') }}" method="get" aria-labelledby="appeal-name">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-1">
                        <h2 id="appeal-name" class="h3 mb-0">{{ $appeal['name'] }}</h2>
                        <x-status-badge :type="$appeal['role']" />
                    </div>
                    <p class="font-monospace small text-body-secondary mb-3">{{ $appeal['code'] }}</p>

                    <dl class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <dt class="overline mb-1">Penalty</dt>
                            <dd class="mb-0">{{ $appeal['penalty'] }}</dd>
                        </div>
                        <div class="col-sm-6">
                            <dt class="overline mb-1">Record</dt>
                            <dd class="mb-0">{{ $appeal['record'] }}</dd>
                        </div>
                    </dl>

                    {{-- What the member wrote --}}
                    <blockquote class="border-start border-3 ps-3 mb-4">
                        <p class="overline mb-1">Member's reason: "{{ $appeal['reason'] }}"</p>
                        <p class="mb-0">{{ $appeal['story'] }}</p>
                    </blockquote>

                    {{-- Evidence from the counter --}}
                    <div class="alert alert-info d-flex gap-3 mb-4">
                        <i class="bi bi-info-circle fs-5" aria-hidden="true"></i>
                        <div>
                            <div class="fw-medium">Counter log · Sat 21 Nov</div>
                            <span class="small text-body">Skyfield scanner offline 18:58-19:24 (ticket IT-5521).</span>
                        </div>
                    </div>

                    <label for="appeal-reply" class="form-label">Reply to member</label>
                    <input type="text" id="appeal-reply" class="form-control" value="Thanks Aisyah. The scanner was down at that time, so we lifted the ban." required>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <button type="submit" class="btn btn-primary">Approve and lift ban</button>
                    <button type="submit" class="btn btn-secondary">Reject appeal</button>
                </div>
            </form>
        </div>
    </div>
@endsection
