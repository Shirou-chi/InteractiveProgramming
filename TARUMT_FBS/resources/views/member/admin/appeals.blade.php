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
    <div class="row gx-4 gx-md-5 gy-5">
        {{-- 01 Waiting list --}}
        <section class="col-lg-5 col-xl-4" aria-label="Appeals waiting">
            <x-section-heading number="01" overline="Waiting · {{ count($waiting) }}" />
            <nav class="d-flex flex-column" aria-label="Appeals">
                @foreach ($waiting as $item)
                    <a href="{{ route('member.admin.appeals') }}"
                       class="d-flex align-items-center gap-3 p-3 text-body text-decoration-none {{ $loop->first ? 'border border-primary rounded-4 bg-body-secondary' : 'border-bottom' }}"
                       @if ($loop->first) aria-current="true" @endif>
                        <span class="avatar" aria-hidden="true">{{ $item['initials'] }}</span>
                        <span class="flex-grow-1 lh-sm">
                            <span class="d-block mb-1">{{ $item['name'] }}</span>
                            <small class="text-body-secondary">{{ $item['what'] }}</small>
                        </span>
                        <span class="font-monospace text-uppercase text-body-secondary">{{ $item['age'] }}</span>
                    </a>
                @endforeach
            </nav>
        </section>

        {{-- 02 The open appeal --}}
        <section class="col-lg-7 col-xl-8" aria-labelledby="appeal-name">
            <x-section-heading number="02" :overline="$appeal['code']" />
            <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                <h1 id="appeal-name" class="mb-0">{{ $appeal['name'] }}</h1>
                <x-status-badge :type="$appeal['role']" />
            </div>

            <dl class="score-cols mb-4">
                <div>
                    <dt class="overline fw-medium mb-2">Penalty</dt>
                    <dd class="mb-0">{{ $appeal['penalty'] }}</dd>
                </div>
                <div>
                    <dt class="overline fw-medium mb-2">Record</dt>
                    <dd class="mb-0">{{ $appeal['record'] }}</dd>
                </div>
            </dl>

            {{-- What the member wrote --}}
            <blockquote class="border-start border-3 border-primary ps-4 mb-4">
                <p class="overline text-primary mb-2">Member says · "{{ $appeal['reason'] }}"</p>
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

            {{-- Prototype: both buttons reload the list. Add method="post", @csrf and name="" when the backend exists. --}}
            <form action="{{ route('member.admin.appeals') }}" method="get">
                <label for="appeal-reply" class="form-label">Reply to member</label>
                <input type="text" id="appeal-reply" class="form-control mb-3" value="Thanks Aisyah. The scanner was down at that time, so we lifted the ban." required>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Approve and lift ban</button>
                    <button type="submit" class="btn btn-secondary">Reject appeal</button>
                </div>
            </form>
        </section>
    </div>
@endsection
