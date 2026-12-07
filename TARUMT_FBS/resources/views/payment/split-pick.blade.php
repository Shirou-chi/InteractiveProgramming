@extends('layouts.member')

@section('title', 'Split the bill')
@section('user-initials', 'CM')
@section('user-name', 'Chong Mei Ling')

@php
    $totalSen = 1790;
    $players = [
        ['initials' => 'CM', 'name' => 'Chong Mei Ling (you)', 'role' => 'alumni', 'sub' => 'Booker · pays any unpaid share at the deadline', 'share' => '5.97'],
        ['initials' => 'AR', 'name' => 'Aisyah Rahman', 'role' => 'student', 'sub' => 'aisyah.rahman@student.tarc.edu.my', 'share' => '5.97'],
        ['initials' => 'LW', 'name' => 'Lim Wei Jie', 'role' => 'student', 'sub' => 'limwj-wm22@student.tarc.edu.my', 'share' => '5.96'],
    ];
    $searchResult = ['initials' => 'TJ', 'name' => 'Tan Jia Wei', 'role' => 'student', 'sub' => 'tanjw-wm22@student.tarc.edu.my'];
    $othersPay = 'RM11.93';
    $deadlines = ['Tue 24 Nov, 12:00', 'Tue 24 Nov, 09:00', 'Mon 23 Nov, 21:00'];
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Split RM17.90 between <span id="player-count">{{ count($players) }}</span> players</h1>
        <p class="text-body-secondary mb-0">Badminton Court 1 · Tue 24 Nov, 20:00-21:00</p>
    </header>

    <form action="{{ route('payment.split-status') }}" method="get" class="row g-4 g-xl-5">
        <div class="col-lg-7">
            <section class="card h-100" aria-labelledby="players-title">
                <div class="card-body">
                    <h2 id="players-title" class="h3 mb-3">Players</h2>
                    <label for="player-search" class="form-label">Add a member by name or email</label>
                    <div class="position-relative mb-2">
                        <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3 text-body-secondary" aria-hidden="true"></i>
                        <input type="search" id="player-search" class="form-control ps-5" value="tan jia" placeholder="Search members">
                    </div>

                    <div class="d-flex align-items-center gap-3 py-3">
                        <span class="avatar">{{ $searchResult['initials'] }}</span>
                        <span class="flex-grow-1 small text-break">{{ $searchResult['name'] }} · {{ $searchResult['sub'] }}</span>
                        <button type="button" id="add-player" class="btn btn-secondary btn-sm">Add</button>
                    </div>

                    <ul id="player-list" class="list-unstyled mb-0">
                        @foreach ($players as $player)
                            <li class="money-row py-3 border-top">
                                <span class="d-flex align-items-center gap-3">
                                    <span class="avatar">{{ $player['initials'] }}</span>
                                    <span>
                                        <span class="d-flex flex-wrap align-items-center gap-2"><span class="fw-medium">{{ $player['name'] }}</span> <x-status-badge :type="$player['role']" /></span>
                                        <small class="d-block text-body-secondary text-break">{{ $player['sub'] }}</small>
                                    </span>
                                </span>
                                <span class="text-end text-nowrap"><span class="small text-body-secondary me-1">RM</span><span class="font-heading fs-2 fw-bold" data-share>{{ $player['share'] }}</span></span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="card-footer small text-body-secondary d-flex gap-2 px-4 py-3">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Shares round up to the next sen. The last player pays the rest, so the total stays RM17.90.</span>
                </div>

                <template id="new-player">
                    <li class="money-row py-3 border-top">
                        <span class="d-flex align-items-center gap-3">
                            <span class="avatar">{{ $searchResult['initials'] }}</span>
                            <span>
                                <span class="d-flex flex-wrap align-items-center gap-2"><span class="fw-medium">{{ $searchResult['name'] }}</span> <x-status-badge :type="$searchResult['role']" /></span>
                                <small class="d-block text-body-secondary text-break">{{ $searchResult['sub'] }}</small>
                            </span>
                        </span>
                        <span class="text-end text-nowrap"><span class="small text-body-secondary me-1">RM</span><span class="font-heading fs-2 fw-bold" data-share></span></span>
                    </li>
                </template>
            </section>
        </div>

        <div class="col-lg-5">
            <section class="card h-100" aria-labelledby="summary-title">
                <div class="card-body d-flex flex-column">
                    <h2 id="summary-title" class="h3 mb-3">Summary</h2>
                    <x-dropdown label="Everyone pays by" name="deadline" :options="$deadlines" />
                    <p class="form-text mb-3">8 hours before the game. The court is held until then.</p>

                    <dl class="mb-0 mt-auto">
                        <div class="score-row flex-row-reverse pt-0">
                            <dt class="fw-medium text-end">You pay now</dt>
                            <dd class="score-num text-primary mb-0" id="my-share">RM{{ $players[0]['share'] }}</dd>
                        </div>
                        <div class="score-row flex-row-reverse border-bottom-0 pb-0">
                            <dt class="fw-normal text-end">
                                Others pay
                                <small class="d-block text-body-secondary"><span id="request-count">{{ count($players) - 1 }}</span> requests</small>
                            </dt>
                            <dd class="font-heading fs-1 fw-bold mb-0" id="others-pay">{{ $othersPay }}</dd>
                        </div>
                    </dl>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-primary w-100">Pay <span id="pay-amount">RM{{ $players[0]['share'] }}</span> and send requests</button>
                </div>
            </section>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        var totalSen = {{ $totalSen }};

        function toRinggit(sen) {
            return 'RM' + (sen / 100).toFixed(2);
        }

        function recomputeShares() {
            var shares = document.querySelectorAll('#player-list [data-share]');
            var count = shares.length;
            var eachSen = Math.ceil(totalSen / count);
            var lastSen = totalSen - eachSen * (count - 1);

            shares.forEach(function (share, index) {
                var sen = (index === count - 1) ? lastSen : eachSen;
                share.textContent = (sen / 100).toFixed(2);
            });

            document.getElementById('player-count').textContent = count;
            document.getElementById('my-share').textContent = toRinggit(eachSen);
            document.getElementById('pay-amount').textContent = toRinggit(eachSen);
            document.getElementById('others-pay').textContent = toRinggit(totalSen - eachSen);
            document.getElementById('request-count').textContent = count - 1;
        }

        document.getElementById('add-player').addEventListener('click', function () {
            var row = document.getElementById('new-player').content.cloneNode(true);
            document.getElementById('player-list').appendChild(row);
            recomputeShares();
            this.disabled = true;
            this.textContent = 'Added';
        });
    </script>
@endpush
