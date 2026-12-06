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
    $types = ['% off court', 'RM off', 'Free platform fee'];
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
    {{-- Page header: title + one-line lead --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Promo codes</h1>
        <p class="text-body-secondary mb-0">3 codes live. Codes take money off the base price before SST; members see a discount line at checkout.</p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: list of codes. Both cards are h-100, so they share a top and bottom edge from 992 px. --}}
        <div class="col-xl-7">
            <section class="card h-100" aria-labelledby="codes-title">
                <div class="card-body">
                    <h2 id="codes-title" class="h3 mb-3">All codes</h2>
                    {{-- Filter chips (radio buttons). Prototype: they don't filter the table yet. --}}
                    <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Filter codes">
                        @foreach ($filters as $filter)
                            <input type="radio" class="btn-check" name="filter" id="filter-{{ $loop->index }}" @checked($loop->first)>
                            <label class="btn btn-sm chip" for="filter-{{ $loop->index }}">{{ $filter }}</label>
                        @endforeach
                    </div>

                    {{-- Wide table: on phones it scrolls inside this wrapper, not the page.
                         position-relative keeps the hidden switch labels inside the wrapper too. --}}
                    <div class="table-responsive position-relative">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Code</th>
                                    <th scope="col">Deal</th>
                                    <th scope="col" class="text-end">Live</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($codes as $code)
                                    <tr>
                                        <td class="text-nowrap">
                                            <span class="d-block font-monospace fw-medium {{ $code['live'] ? '' : 'text-body-secondary' }}">{{ $code['code'] }}</span>
                                            <small class="text-body-secondary">Used <span class="font-monospace">{{ $code['used'] }}</span></small>
                                        </td>
                                        <td>
                                            <span class="d-block">{{ $code['deal'] }}</span>
                                            <small class="text-body-secondary">{{ $code['who'] }} · {{ $code['dates'] }}</small>
                                        </td>
                                        <td class="text-end">
                                            @if ($code['live'])
                                                <div class="form-check form-switch d-inline-block mb-0">
                                                    <input class="form-check-input fs-4" type="checkbox" role="switch" id="live-{{ $code['code'] }}" checked>
                                                    <label class="visually-hidden" for="live-{{ $code['code'] }}">{{ $code['code'] }} is live</label>
                                                </div>
                                            @else
                                                <x-status-badge type="cancelled" label="Ended" />
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>

        {{-- Right: new code form with a live checkout preview. Create button pinned in the card footer. --}}
        <div class="col-xl-5">
            {{-- Prototype: the form only reloads this screen --}}
            <form action="{{ route('payment.admin.promo-codes') }}" method="get" class="card h-100" aria-labelledby="new-title">
                <div class="card-body">
                    <h2 id="new-title" class="h3 mb-3">New code</h2>
                    <div class="mb-3">
                        <label for="new-code" class="form-label">Code</label>
                        <input type="text" id="new-code" name="code" class="form-control is-invalid" value="RAYA20" aria-describedby="new-code-error">
                        <div id="new-code-error" class="invalid-feedback">RAYA20 was used in 2025. Codes can't be reused.</div>
                    </div>
                    {{-- Side by side only when the card is wide enough (1200 px+) --}}
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-xl-7">
                            <x-dropdown label="Type" name="type" :options="$types" />
                        </div>
                        <div class="col-12 col-xl-5">
                            <label for="value" class="form-label">Value</label>
                            <input type="text" id="value" name="value" class="form-control" value="20%">
                        </div>
                    </div>
                    <fieldset class="mb-3">
                        <legend class="form-label fs-6 mb-2">Who can use it</legend>
                        @foreach ($roles as $role => $checked)
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" id="role-{{ $role }}" name="roles[]" value="{{ $role }}" @checked($checked)>
                                <label class="form-check-label" for="role-{{ $role }}">{{ $role }}</label>
                            </div>
                        @endforeach
                    </fieldset>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label for="starts" class="form-label">Starts</label>
                            <input type="text" id="starts" name="starts" class="form-control" value="1 Apr 2027">
                        </div>
                        <div class="col-6">
                            <label for="ends" class="form-label">Ends</label>
                            <input type="text" id="ends" name="ends" class="form-control" value="14 Apr 2027">
                        </div>
                    </div>

                    {{-- Extra: what an Alumni badminton booking would cost with this code --}}
                    <button class="btn btn-link p-0 text-body text-decoration-underline" type="button"
                            data-bs-toggle="collapse" data-bs-target="#preview-more" aria-expanded="false" aria-controls="preview-more">
                        Checkout preview
                    </button>
                    <dl id="preview-more" class="collapse small mt-2 mb-0">
                        @foreach ($preview as $line)
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">{{ $line['label'] }}</dt>
                                <dd class="money-row-amount mb-0 {{ $line['colour'] }}">{{ $line['amount'] }}</dd>
                            </div>
                        @endforeach
                        <div class="money-row pt-2 border-top">
                            <dt class="fw-semibold">Total</dt>
                            <dd class="money-row-amount fs-5 mb-0">RM14.72</dd>
                        </div>
                    </dl>
                </div>
                <div class="card-footer px-4 py-3">
                    {{-- Disabled while the code has an error --}}
                    <button type="submit" class="btn btn-primary w-100" disabled>Create code</button>
                </div>
            </form>
        </div>
    </div>
@endsection
