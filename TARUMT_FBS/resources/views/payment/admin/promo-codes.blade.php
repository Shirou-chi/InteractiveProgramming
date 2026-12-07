@extends('layouts.admin')

@section('title', 'Promo codes')

@php
    $types = ['percent' => '% off court', 'fixed' => 'RM off'];
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Promo codes</h1>
        <p class="text-body-secondary mb-0">{{ $activeCount }} codes live. Codes take money off the base price before SST; members see a discount line at checkout.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-xl-7">
            <section class="card h-100" aria-labelledby="codes-title">
                <div class="card-body">
                    <h2 id="codes-title" class="h3 mb-3">All codes</h2>

                    <div class="table-responsive position-relative">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Code</th>
                                    <th scope="col">Deal</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($codes as $code)
                                    @php
                                        if ($code->ends_at->isPast()) {
                                            $status = 'Expired';
                                        } elseif ($code->starts_at->isFuture()) {
                                            $status = 'Scheduled';
                                        } else {
                                            $status = 'Active';
                                        }
                                    @endphp
                                    <tr>
                                        <td class="text-nowrap">
                                            <span class="d-block font-monospace fw-medium {{ $status === 'Expired' ? 'text-body-secondary' : '' }}">{{ $code->code }}</span>
                                            <small class="text-body-secondary">Used <span class="font-monospace">{{ $code->payments_count }} / {{ $code->max_uses ?? '∞' }}</span></small>
                                        </td>
                                        <td>
                                            <span class="d-block">
                                                @if ($code->discount_type === 'percent')
                                                    {{ (float) $code->discount_value }}% off court
                                                @else
                                                    RM{{ number_format($code->discount_value, 2) }} off
                                                @endif
                                            </span>
                                            <small class="text-body-secondary">{{ $code->starts_at->format('j M Y H:i') }} to {{ $code->ends_at->format('j M Y H:i') }}</small>
                                        </td>
                                        <td>
                                            @if ($status === 'Active')
                                                <x-status-badge type="success" label="Active" />
                                            @elseif ($status === 'Scheduled')
                                                <x-status-badge type="pending" label="Scheduled" />
                                            @else
                                                <x-status-badge type="cancelled" label="Expired" />
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a href="{{ route('payment.admin.promo-codes', ['edit' => $code->id]) }}" class="btn btn-sm btn-secondary">Edit</a>
                                            @if ($status !== 'Expired')
                                                <form action="{{ route('payment.admin.promo-codes.deactivate', $code) }}" method="post" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-secondary">Deactivate</button>
                                                </form>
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

        <div class="col-xl-5">
            @if ($editing)
                <form action="{{ route('payment.admin.promo-codes.update', $editing) }}" method="post" class="card h-100" aria-labelledby="new-title">
                    @csrf
                    @method('PUT')
            @else
                <form action="{{ route('payment.admin.promo-codes.store') }}" method="post" class="card h-100" aria-labelledby="new-title">
                    @csrf
            @endif
                <div class="card-body">
                    <h2 id="new-title" class="h3 mb-3">{{ $editing ? 'Edit code' : 'New code' }}</h2>
                    <div class="mb-3">
                        <label for="new-code" class="form-label">Code</label>
                        <input type="text" id="new-code" name="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $editing?->code) }}" aria-describedby="new-code-error">
                        @error('code')
                            <div id="new-code-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-xl-7">
                            <x-dropdown label="Type" name="discount_type" :options="$types" :selected="old('discount_type', $editing?->discount_type)" />
                            @error('discount_type')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-xl-5">
                            <label for="value" class="form-label">Value</label>
                            <input type="text" id="value" name="discount_value" class="form-control @error('discount_value') is-invalid @enderror" value="{{ old('discount_value', $editing ? (float) $editing->discount_value : '') }}">
                            @error('discount_value')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label for="starts" class="form-label">Starts</label>
                            <input type="datetime-local" id="starts" name="starts_at" class="form-control @error('starts_at') is-invalid @enderror" value="{{ old('starts_at', $editing?->starts_at->format('Y-m-d\TH:i')) }}">
                            @error('starts_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-6">
                            <label for="ends" class="form-label">Ends</label>
                            <input type="datetime-local" id="ends" name="ends_at" class="form-control @error('ends_at') is-invalid @enderror" value="{{ old('ends_at', $editing?->ends_at->format('Y-m-d\TH:i')) }}">
                            @error('ends_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="max-uses" class="form-label">Max uses (leave empty for no limit)</label>
                        <input type="text" id="max-uses" name="max_uses" class="form-control @error('max_uses') is-invalid @enderror" value="{{ old('max_uses', $editing?->max_uses) }}">
                        @error('max_uses')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-primary w-100">{{ $editing ? 'Save changes' : 'Create code' }}</button>
                    @if ($editing)
                        <a href="{{ route('payment.admin.promo-codes') }}" class="btn btn-link w-100 mt-2">Cancel</a>
                    @endif
                </div>
            </form>
        </div>
    </div>
@endsection
