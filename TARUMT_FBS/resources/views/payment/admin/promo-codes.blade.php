@extends('layouts.admin')

@section('title', 'Promo codes')

@php
    $types = ['percent' => '% off court', 'fixed' => 'RM off'];
    $selectedType = old('discount_type', $editing?->discount_type) ?? 'percent';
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
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($codes as $code)
                                    @php
                                        $status = $code->status();

                                        $isEditing = $editing?->id === $code->id;
                                    @endphp
                                    <tr @class(['table-active' => $isEditing]) @if ($isEditing) aria-current="true" @endif>
                                        <td>
                                            <span class="d-block font-monospace fw-medium {{ in_array($status, ['Expired', 'Deactivated', 'Used up']) ? 'text-body-secondary' : '' }}">{{ $code->code }}</span>
                                            <small class="d-block text-body-secondary text-nowrap">Used <span class="font-monospace">{{ $code->usesCount() }} / {{ $code->max_uses ?? '∞' }}</span></small>
                                            <div class="d-flex flex-wrap gap-2 mt-2">
                                                <a href="{{ route('payment.admin.promo-codes', ['page' => $codes->currentPage(), 'edit' => $code->id]) }}#new-title" class="btn btn-sm btn-secondary">Edit</a>
                                                @if (in_array($status, ['Active', 'Scheduled']))
                                                    <form action="{{ route('payment.admin.promo-codes.deactivate', $code) }}" method="post"
                                                          data-confirm-title="Deactivate {{ $code->code }}?" data-confirm="Members can't use it from now." data-confirm-ok="Deactivate">
                                                        @csrf
                                                        <input type="hidden" name="page" value="{{ $codes->currentPage() }}">
                                                        <button type="submit" class="btn btn-sm btn-secondary">Deactivate</button>
                                                    </form>
                                                @endif
                                                @if ($status === 'Deactivated' && $code->ends_at->isFuture())
                                                    <form action="{{ route('payment.admin.promo-codes.reactivate', $code) }}" method="post">
                                                        @csrf
                                                        <input type="hidden" name="page" value="{{ $codes->currentPage() }}">
                                                        <button type="submit" class="btn btn-sm btn-secondary">Reactivate</button>
                                                    </form>
                                                @endif
                                            </div>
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
                                                <x-status-badge type="cancelled" :label="$status" />
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($codes->hasPages())
                        <nav class="d-flex align-items-center gap-2 mt-3" aria-label="Promo code pages">
                            <span class="small text-body-secondary me-auto">{{ $codes->firstItem() }}–{{ $codes->lastItem() }} of {{ $codes->total() }}</span>
                            @if ($codes->onFirstPage()) <span class="btn btn-secondary btn-sm disabled">Previous</span>
                            @else <a href="{{ $codes->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a> @endif
                            @if ($codes->hasMorePages()) <a href="{{ $codes->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
                            @else <span class="btn btn-secondary btn-sm disabled">Next</span> @endif
                        </nav>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-xl-5">
            @if ($editing)
                <form action="{{ route('payment.admin.promo-codes.update', $editing) }}" method="post" class="card h-100" aria-labelledby="new-title">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="page" value="{{ $codes->currentPage() }}">
            @else
                <form action="{{ route('payment.admin.promo-codes.store') }}" method="post" class="card h-100" aria-labelledby="new-title">
                    @csrf
            @endif
                <div class="card-body">
                    <h2 id="new-title" class="h3 mb-3">{{ $editing ? 'Edit code' : 'New code' }}</h2>
                    <div class="mb-3">
                        <label for="new-code" class="form-label">Code</label>
                        <input type="text" id="new-code" name="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $editing?->code) }}"
                               @error('code') aria-invalid="true" aria-describedby="new-code-error" @enderror>
                        @error('code')
                            <div id="new-code-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-12">
                            <x-dropdown label="Type" name="discount_type" :options="$types" :selected="$selectedType" :error="$errors->first('discount_type')" />
                        </div>
                        <div class="col-12">
                            <label for="value" class="form-label">Value</label>
                            <div class="input-group has-validation">
                                <input type="text" inputmode="decimal" id="value" name="discount_value" class="form-control @error('discount_value') is-invalid @enderror" value="{{ old('discount_value', $editing ? (float) $editing->discount_value : '') }}"
                                       @error('discount_value') aria-invalid="true" aria-describedby="value-error" @enderror>
                                <span id="value-unit" class="input-group-text">{{ $selectedType === 'fixed' ? 'RM' : '%' }}</span>
                                @error('discount_value')
                                    <div id="value-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="starts" class="form-label">Starts</label>
                        <input type="datetime-local" id="starts" name="starts_at" class="form-control @error('starts_at') is-invalid @enderror" value="{{ old('starts_at', $editing?->starts_at->format('Y-m-d\TH:i')) }}"
                               @error('starts_at') aria-invalid="true" aria-describedby="starts-error" @enderror>
                        @error('starts_at')
                            <div id="starts-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="ends" class="form-label">Ends</label>
                        <input type="datetime-local" id="ends" name="ends_at" class="form-control @error('ends_at') is-invalid @enderror" value="{{ old('ends_at', $editing?->ends_at->format('Y-m-d\TH:i')) }}"
                               @error('ends_at') aria-invalid="true" aria-describedby="ends-error" @enderror>
                        @error('ends_at')
                            <div id="ends-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="max-uses" class="form-label">Max uses (leave empty for no limit)</label>
                        <input type="text" inputmode="numeric" id="max-uses" name="max_uses" class="form-control @error('max_uses') is-invalid @enderror" value="{{ old('max_uses', $editing?->max_uses) }}"
                               @error('max_uses') aria-invalid="true" aria-describedby="max-uses-error" @enderror>
                        @error('max_uses')
                            <div id="max-uses-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="card-footer d-grid gap-2 d-sm-flex flex-sm-row-reverse px-4 py-3">
                    <button type="submit" class="btn btn-primary">{{ $editing ? 'Save changes' : 'Create code' }}</button>
                    @if ($editing)
                        <a href="{{ route('payment.admin.promo-codes', ['page' => $codes->currentPage()]) }}" class="btn btn-secondary">Cancel</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <x-confirm-modal />
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('#discount_type ~ .dropdown-menu .dropdown-item').forEach(function (item) {
            item.addEventListener('click', function () {
                document.getElementById('value-unit').textContent = item.dataset.value === 'fixed' ? 'RM' : '%';
            });
        });
    </script>
@endpush
