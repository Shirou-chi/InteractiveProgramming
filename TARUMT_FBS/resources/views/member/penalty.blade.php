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
    <div class="row gx-4 gx-md-5 gy-5">
        <div class="col-lg-8">
            {{-- 01 Booking paused --}}
            <section aria-labelledby="ban-title" class="mb-5">
                <x-section-heading number="01" overline="Booking paused" class="mb-4" />
                <div class="d-flex align-items-end gap-4 mb-5">
                    <span class="m1-ban-num text-danger" aria-hidden="true">{{ $ban['daysLeft'] }}</span>
                    <div>
                        <h1 id="ban-title" class="h2 fw-medium text-danger mb-2">
                            <span class="visually-hidden">{{ $ban['daysLeft'] }}</span> day left
                        </h1>
                        <p class="mb-1">Ends {{ $ban['ends'] }}</p>
                        <p class="small text-body-secondary mb-0">You can still browse and keep your other bookings.</p>
                    </div>
                </div>

                <dl class="score-cols mb-3">
                    @foreach ($details as $item)
                        <div>
                            <dt class="overline fw-medium mb-2">{{ $item['label'] }}</dt>
                            <dd class="mb-0">{{ $item['text'] }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="small text-body-secondary mb-0">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i> Recorded by the Booking module at 19:16 when Court 3 was released.
                </p>
            </section>

            {{-- 03 History --}}
            <section aria-label="Penalty history">
                <x-section-heading number="03" overline="History" class="mb-3" />
                @foreach ($history as $row)
                    <div class="d-flex flex-wrap align-items-center gap-3 py-4 border-bottom">
                        <span class="font-monospace text-uppercase text-body-secondary">{{ $row['month'] }}</span>
                        <span class="flex-grow-1">{{ $row['text'] }}</span>
                        <x-status-badge :type="$row['type']" :label="$row['result']" />
                    </div>
                @endforeach
            </section>
        </div>

        {{-- 02 Appeal once --}}
        <section class="col-lg-4" aria-label="Appeal">
            <x-section-heading number="02" overline="Appeal once" class="mb-4" />
            {{-- Prototype: sending only reloads the page. Add method="post", @csrf and name="" when the backend exists. --}}
            <form class="card" action="{{ route('member.penalty') }}" method="get">
                <div class="card-body">
                    <div class="mb-3">
                        <label for="appeal-reason" class="form-label">Reason</label>
                        <select id="appeal-reason" class="form-select">
                            @foreach ($reasons as $reason)
                                <option>{{ $reason }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="appeal-text" class="form-label">What happened</label>
                        <textarea id="appeal-text" class="form-control" rows="5" maxlength="500" aria-describedby="appeal-count" required>{{ $story }}</textarea>
                        <p id="appeal-count" class="font-monospace small text-body-tertiary mt-2 mb-0">{{ strlen($story) }} / 500</p>
                    </div>
                    {{-- The real file input is hidden; the dashed box is its label --}}
                    <label class="m1-dropzone d-flex align-items-center gap-2 px-3 py-2 mb-3 small text-body-secondary">
                        <input type="file" class="visually-hidden" accept="image/*">
                        <i class="bi bi-upload" aria-hidden="true"></i> Add a photo (optional)
                    </label>
                    <button type="submit" class="btn btn-primary w-100 mb-3">Send appeal</button>
                    <p class="small text-body-secondary mb-0">An admin replies within 2 working days.</p>
                </div>
            </form>
        </section>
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
