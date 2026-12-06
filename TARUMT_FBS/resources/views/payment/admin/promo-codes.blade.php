{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.09 Promo code management --}}
@extends('layouts.admin')

@section('title', 'Promo codes')

@php
    // Dummy data: promo codes. 'live' = false shows the code dimmed with an "Ended" badge instead of a switch.
    $codes = [
        ['code' => 'ALUMNI15', 'deal' => '15% off court', 'who' => 'Alumni · all facilities', 'dates' => 'To 31 Dec', 'used' => '212 / 500', 'live' => true],
        ['code' => 'FRESHIE5', 'deal' => 'RM5.00 off', 'who' => 'Students · first booking', 'dates' => 'To 15 Dec', 'used' => '1,048 / ∞', 'live' => true],
        ['code' => 'SUKANWEEK', 'deal' => 'Free platform fee', 'who' => 'Everyone · Skyfield Arena', 'dates' => '1-7 Dec', 'used' => '0 / 2,000', 'live' => true],
        ['code' => 'SUKAN10', 'deal' => '10% off court', 'who' => 'Everyone · all', 'dates' => 'Ended 20 Nov', 'used' => '2,000 / 2,000', 'live' => false],
    ];

    $filters = ['Active · 3', 'Scheduled · 1', 'Ended'];
    $roles = ['Student' => true, 'Staff' => true, 'Alumni' => true, 'Public' => false];

    // Checkout preview for an Alumni badminton booking with RAYA20 (20% off RM15.00)
    $preview = [
        ['label' => 'Court', 'amount' => 'RM15.00', 'colour' => ''],
        ['label' => 'RAYA20 · 20%', 'amount' => '-RM3.00', 'colour' => 'text-success'],
        ['label' => 'SST 6% on RM12.00', 'amount' => 'RM0.72', 'colour' => ''],
        ['label' => 'Platform fee', 'amount' => 'RM2.00', 'colour' => ''],
    ];
@endphp

@section('content')
    <div class="row gx-4 gx-md-5 gy-5">
        {{-- Left: list of codes --}}
        <section class="col-xl-8" aria-labelledby="codes-title">
            <x-section-heading number="01" overline="Promo codes" />
            <h1 id="codes-title" class="mb-3">3 codes live.</h1>
            <p class="text-body-secondary mb-4">Codes take money off the base price before SST. Members see a discount line at checkout.</p>

            <div class="d-flex flex-wrap gap-2 mb-4" role="group" aria-label="Filter codes">
                @foreach ($filters as $filter)
                    <button type="button" class="btn btn-sm rounded-pill {{ $loop->first ? 'btn-primary' : 'btn-secondary' }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $filter }}</button>
                @endforeach
            </div>

            @foreach ($codes as $code)
                <div class="py-4 border-bottom"><div class="row align-items-center gx-3 gy-2">
                    <div class="col-12 col-md-4 h2 mb-0 {{ $code['live'] ? '' : 'text-body-secondary' }}">{{ $code['code'] }}</div>
                    <div class="col">
                        <span class="d-block fw-medium">{{ $code['deal'] }}</span>
                        <small class="d-block text-body-secondary">{{ $code['who'] }}</small>
                        <small class="font-monospace text-uppercase">{{ $code['dates'] }}</small>
                    </div>
                    <div class="col-auto font-monospace small">{{ $code['used'] }}</div>
                    <div class="col-auto">
                        @if ($code['live'])
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input fs-4" type="checkbox" role="switch" id="live-{{ $code['code'] }}" checked>
                                <label class="visually-hidden" for="live-{{ $code['code'] }}">{{ $code['code'] }} is live</label>
                            </div>
                        @else
                            <x-status-badge type="cancelled" label="Ended" />
                        @endif
                    </div>
                </div></div>
            @endforeach
        </section>

        {{-- Right: new code form with a live checkout preview --}}
        <aside class="col-xl-4" aria-label="New code">
            <x-section-heading number="02" overline="New code" />
            {{-- Prototype: the form only reloads this screen --}}
            <form action="{{ route('payment.admin.promo-codes') }}" method="get">
                <div class="mb-3">
                    <label for="new-code" class="form-label">Code</label>
                    <input type="text" id="new-code" name="code" class="form-control is-invalid" value="RAYA20" aria-describedby="new-code-error">
                    <div id="new-code-error" class="invalid-feedback">RAYA20 was used in 2025. Codes can't be reused.</div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label for="type" class="form-label">Type</label>
                        <select id="type" name="type" class="form-select">
                            <option>% off court</option>
                            <option>RM off</option>
                            <option>Free platform fee</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label for="value" class="form-label">Value</label>
                        <input type="text" id="value" name="value" class="form-control" value="20%">
                    </div>
                </div>
                <fieldset class="mb-3">
                    <legend class="visually-hidden">Who can use it</legend>
                    @foreach ($roles as $role => $checked)
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" id="role-{{ $role }}" name="roles[]" value="{{ $role }}" @checked($checked)>
                            <label class="form-check-label" for="role-{{ $role }}">{{ $role }}</label>
                        </div>
                    @endforeach
                </fieldset>
                <div class="row g-3 mb-4">
                    <div class="col-6">
                        <label for="starts" class="form-label">Starts</label>
                        <input type="text" id="starts" name="starts" class="form-control" value="1 Apr 2027">
                    </div>
                    <div class="col-6">
                        <label for="ends" class="form-label">Ends</label>
                        <input type="text" id="ends" name="ends" class="form-control" value="14 Apr 2027">
                    </div>
                </div>

                <p class="overline mb-2">Checkout preview · Alumni badminton</p>
                @foreach ($preview as $line)
                    <div class="d-flex justify-content-between gap-3 py-3 border-bottom small">
                        <span class="text-body-secondary">{{ $line['label'] }}</span>
                        <span class="font-monospace fw-medium {{ $line['colour'] }}">{{ $line['amount'] }}</span>
                    </div>
                @endforeach
                <div class="d-flex justify-content-between align-items-center gap-3 py-3 mb-3">
                    <span class="fw-medium">Total</span>
                    <span class="display-6">RM14.72</span>
                </div>
                {{-- Disabled while the code has an error --}}
                <button type="submit" class="btn btn-secondary w-100" disabled>Create code</button>
            </form>
        </aside>
    </div>
@endsection
