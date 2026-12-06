{{-- Module: M1 Member & Access | Owner: Pee Yong Qin | Screen 1.02 Penalty and appeal (banned state) --}}
@extends('layouts.member')

@section('title', 'Penalty')

@php
    // Dummy data (Aisyah Rahman, Student): 3-day ban after a no-show
    $ban = [
        'daysLeft' => 1,
        'ends'     => 'Tue 24 Nov 2026, 23:59',
    ];

    $details = [
        ['label' => 'Reason', 'text' => 'No-show, not checked in within 15 min'],
        ['label' => 'Booking', 'text' => 'Badminton Court 3 · Sat 21 Nov, 19:00'],
        ['label' => 'Penalty', 'text' => '3-day booking ban · PN-2611-0187'],
    ];

    // Earlier penalties: month, what happened, pill colour, pill text
    $history = [
        ['month' => 'Sep', 'text' => 'Late equipment return · racket 40 min late', 'type' => 'no-show', 'result' => 'Appeal rejected'],
        ['month' => 'Mar', 'text' => '3-day ban · no-show at Gym Session 2', 'type' => 'confirmed', 'result' => 'Appeal approved'],
    ];

    $reasons = [
        "I was there but couldn't check in",
        'The facility was closed or unsafe',
        'Medical or family emergency',
        'Something else',
    ];

    $story = 'I arrived at 19:05 but the counter QR scanner was down. Staff told me to wait, and by 19:20 the court was given away. Tan Jia Wei was with me.';
@endphp

@section('content')
    {{-- Page header: the big red "1 day left" (the page's one hero number), then the title and when the ban ends.
         The big number is hidden from screen readers; the h1 says it in words instead. --}}
    <header class="d-flex align-items-start align-items-md-end gap-3 gap-md-4 mb-4 mb-md-5">
        <span class="m1-ban-num text-danger" aria-hidden="true">{{ $ban['daysLeft'] }}</span>
        <div>
            <p class="font-heading fs-3 fw-medium text-danger mb-1" aria-hidden="true">day left</p>
            <h1 class="mb-2">Booking paused<span class="visually-hidden">, {{ $ban['daysLeft'] }} day left</span></h1>
            <p class="text-body-secondary mb-0">Ends {{ $ban['ends'] }}. You can still browse and keep your other bookings.</p>
        </div>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: why you were paused (earlier penalties behind "More details").
             Right: the appeal form with the one main action. Both cards grow to one bottom line (card-stack). --}}
        <div class="col-lg-7 card-stack">
            <section class="card" aria-labelledby="why-title">
                <div class="card-body">
                    <h2 id="why-title" class="h3 mb-2">What happened</h2>
                    <dl class="mb-3">
                        @foreach ($details as $item)
                            <div class="py-3 border-bottom">
                                <dt class="overline mb-1">{{ $item['label'] }}</dt>
                                <dd class="mb-0">{{ $item['text'] }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <button class="btn btn-link p-0 text-body text-decoration-underline" type="button"
                            data-bs-toggle="collapse" data-bs-target="#penalty-history" aria-expanded="false" aria-controls="penalty-history">
                        More details: earlier penalties ({{ count($history) }})
                    </button>
                    <div id="penalty-history" class="collapse">
                        @foreach ($history as $row)
                            {{-- month + what happened | result badge --}}
                            <div class="money-row py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                                <span>
                                    <span class="d-block">{{ $row['text'] }}</span>
                                    <small class="text-body-secondary">{{ $row['month'] }}</small>
                                </span>
                                <x-status-badge :type="$row['type']" :label="$row['result']" />
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="card-footer small text-body-secondary d-flex gap-2 px-4 py-3">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Recorded by the Booking module at 19:16 when Court 3 was released.</span>
                </div>
            </section>
        </div>

        <div class="col-lg-5 card-stack">
            {{-- Prototype: sending only reloads the page. Add method="post", @csrf and name="" when the backend exists. --}}
            <form class="card" action="{{ route('member.penalty') }}" method="get" aria-labelledby="appeal-title">
                <div class="card-body">
                    <h2 id="appeal-title" class="h3 mb-1">Appeal once</h2>
                    <p class="small text-body-secondary mb-3">An admin replies within 2 working days.</p>
                    <x-dropdown label="Reason" name="reason" id="appeal-reason" :options="$reasons" class="mb-3" />
                    <div class="mb-3">
                        <label for="appeal-text" class="form-label">What happened</label>
                        <textarea id="appeal-text" class="form-control" rows="5" maxlength="500" aria-describedby="appeal-count" required>{{ $story }}</textarea>
                        <p id="appeal-count" class="font-monospace small text-body-secondary mt-2 mb-0">{{ strlen($story) }} / 500</p>
                    </div>
                    {{-- The real file input is hidden; the dashed box is its label --}}
                    <label class="dropzone d-flex align-items-center gap-2 px-3 py-2 mb-0 small text-body-secondary">
                        <input type="file" class="visually-hidden" accept="image/*">
                        <i class="bi bi-upload" aria-hidden="true"></i> Add a photo (optional)
                    </label>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-primary w-100">Send appeal</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Character counter under "What happened"
        var appealText = document.getElementById('appeal-text');
        appealText.addEventListener('input', function () {
            document.getElementById('appeal-count').textContent = appealText.value.length + ' / 500';
        });
    </script>
@endpush
