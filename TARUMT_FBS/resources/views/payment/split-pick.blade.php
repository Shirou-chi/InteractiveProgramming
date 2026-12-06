{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.04 Split payment: pick players --}}
@extends('layouts.member')

@section('title', 'Split the bill')
@section('user-initials', 'CM')
@section('user-name', 'Chong Mei Ling')

@php
    // Dummy data: Chong Mei Ling (Alumni) splits Badminton Court 1 (RM17.90).
    // Starts with 3 players; "Add" puts Tan Jia Wei in and the script makes it 3 x RM4.48 + RM4.46.
    $totalSen = 1790; // total in sen (RM17.90), whole numbers avoid rounding errors
    $players = [
        ['initials' => 'CM', 'name' => 'Chong Mei Ling (you)', 'role' => 'alumni', 'sub' => 'Booker · pays any unpaid share at the deadline', 'share' => '5.97'],
        ['initials' => 'AR', 'name' => 'Aisyah Rahman', 'role' => 'student', 'sub' => 'aisyah.rahman@student.tarc.edu.my', 'share' => '5.97'],
        ['initials' => 'LW', 'name' => 'Lim Wei Jie', 'role' => 'student', 'sub' => 'limwj-wm22@student.tarc.edu.my', 'share' => '5.96'],
    ];
    $searchResult = ['initials' => 'TJ', 'name' => 'Tan Jia Wei', 'role' => 'student', 'sub' => 'tanjw-wm22@student.tarc.edu.my'];
    $othersPay = 'RM11.93'; // RM17.90 - RM5.97
    $deadlines = ['Tue 24 Nov, 12:00', 'Tue 24 Nov, 09:00', 'Mon 23 Nov, 21:00'];
@endphp

@section('content')
    <x-section-heading number="01" overline="Split the bill" />
    <h1 class="display-2 mb-2">RM17.90 ÷ <span id="player-count">{{ count($players) }}</span></h1>
    <p class="text-body-secondary mb-4 mb-md-5">Badminton Court 1 · Tue 24 Nov, 20:00-21:00</p>

    {{-- Prototype: the form only moves to the share status screen --}}
    <form action="{{ route('payment.split-status') }}" method="get" class="row gx-4 gx-md-5 gy-5">
        {{-- Left: search and player list --}}
        <section class="col-lg-7 col-xl-8" aria-label="Players">
            <label for="player-search" class="visually-hidden">Search members by name or email</label>
            <div class="position-relative col-xl-8 mb-2">
                <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3 text-body-secondary" aria-hidden="true"></i>
                <input type="search" id="player-search" class="form-control ps-5 border-primary" value="tan jia" placeholder="Search members by name or email">
            </div>

            {{-- Search result --}}
            <div class="d-flex align-items-center gap-3 py-3 border-bottom mb-4">
                <span class="avatar">{{ $searchResult['initials'] }}</span>
                <span class="flex-grow-1 small text-break">{{ $searchResult['name'] }} · {{ $searchResult['sub'] }}</span>
                <button type="button" id="add-player" class="btn btn-secondary btn-sm">Add</button>
            </div>

            <ul id="player-list" class="list-unstyled mb-3">
                @foreach ($players as $player)
                    <li class="d-flex align-items-center gap-3 py-3 border-bottom">
                        <span class="avatar">{{ $player['initials'] }}</span>
                        <span class="flex-grow-1">
                            <span class="d-flex flex-wrap align-items-center gap-2"><span class="fw-medium">{{ $player['name'] }}</span> <x-status-badge :type="$player['role']" /></span>
                            <small class="d-block text-body-secondary text-break">{{ $player['sub'] }}</small>
                        </span>
                        <span class="fs-1 font-heading fw-bold" data-share>{{ $player['share'] }}</span>
                    </li>
                @endforeach
            </ul>
            <p class="small text-body-secondary mb-0"><i class="bi bi-info-circle me-2" aria-hidden="true"></i>Shares round up to the next sen. The last player pays the rest, so the total stays RM17.90.</p>

            {{-- Row the "Add" button copies into the list --}}
            <template id="new-player">
                <li class="d-flex align-items-center gap-3 py-3 border-bottom">
                    <span class="avatar">{{ $searchResult['initials'] }}</span>
                    <span class="flex-grow-1">
                        <span class="d-flex flex-wrap align-items-center gap-2"><span class="fw-medium">{{ $searchResult['name'] }}</span> <x-status-badge :type="$searchResult['role']" /></span>
                        <small class="d-block text-body-secondary text-break">{{ $searchResult['sub'] }}</small>
                    </span>
                    <span class="fs-1 font-heading fw-bold" data-share></span>
                </li>
            </template>
        </section>

        {{-- Right: deadline and what you pay now --}}
        <aside class="col-lg-5 col-xl-4" aria-label="Deadline and totals">
            <x-section-heading number="02" overline="Deadline" />
            <label for="deadline" class="form-label">Everyone pays by</label>
            <select id="deadline" name="deadline" class="form-select">
                @foreach ($deadlines as $deadline)
                    <option>{{ $deadline }}</option>
                @endforeach
            </select>
            <p class="form-text mb-3">8 hours before the game. The court is held until then.</p>

            <div class="score-row">
                <span class="score-num text-primary" id="my-share">RM{{ $players[0]['share'] }}</span>
                <span class="text-end">you pay now</span>
            </div>
            <div class="score-row mb-3">
                <span class="score-num" id="others-pay">{{ $othersPay }}</span>
                <span class="text-end"><span class="d-block">others pay</span><small class="text-body-secondary"><span id="request-count">{{ count($players) - 1 }}</span> requests</small></span>
            </div>
            <button type="submit" class="btn btn-primary w-100">Pay <span id="pay-amount">RM{{ $players[0]['share'] }}</span> and send requests</button>
        </aside>
    </form>
@endsection

@push('scripts')
    <script>
        // Split the total between everyone in the list.
        // Each share is rounded UP to the sen, and the last player pays what's left,
        // so 4 players = 3 x RM4.48 + RM4.46 and the total is always exactly RM17.90.
        var totalSen = {{ $totalSen }};

        function recomputeShares() {
            var shares = document.querySelectorAll('#player-list [data-share]');
            var count = shares.length;
            var eachSen = Math.ceil(totalSen / count);
            var lastSen = totalSen - eachSen * (count - 1);

            shares.forEach(function (share, index) {
                var sen = (index === count - 1) ? lastSen : eachSen;
                share.textContent = (sen / 100).toFixed(2);
            });

            // The booker (first row) pays now; the others get a request each
            document.getElementById('player-count').textContent = count;
            document.getElementById('my-share').textContent = 'RM' + (eachSen / 100).toFixed(2);
            document.getElementById('pay-amount').textContent = 'RM' + (eachSen / 100).toFixed(2);
            document.getElementById('others-pay').textContent = 'RM' + ((totalSen - eachSen) / 100).toFixed(2);
            document.getElementById('request-count').textContent = count - 1;
        }

        // "Add": copy the template row into the list once, then recompute
        document.getElementById('add-player').addEventListener('click', function () {
            var row = document.getElementById('new-player').content.cloneNode(true);
            document.getElementById('player-list').appendChild(row);
            recomputeShares();
            this.disabled = true;
            this.textContent = 'Added';
        });
    </script>
@endpush
