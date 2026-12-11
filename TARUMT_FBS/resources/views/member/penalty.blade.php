{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
@extends('layouts.member')

@section('title', 'Penalties')

@section('content')
    @if ($ban && $ban->ends_at)
        @php $daysLeft = max(1, (int) ceil(now()->diffInDays($ban->ends_at))); @endphp
        <header class="d-flex align-items-start align-items-md-end gap-3 gap-md-4 mb-4 mb-md-5">
            <span class="m1-ban-num text-danger" aria-hidden="true">{{ $daysLeft }}</span>
            <div>
                <p class="font-heading fs-3 fw-medium text-danger mb-1" aria-hidden="true">{{ Str::plural('day', $daysLeft) }} left</p>
                <h1 class="mb-2">Booking paused<span class="visually-hidden">, {{ $daysLeft }} {{ Str::plural('day', $daysLeft) }} left</span></h1>
                <p class="text-body-secondary mb-0">Ends {{ $ban->ends_at->format('D d M Y, H:i') }}. You can still browse and keep your other bookings.</p>
            </div>
        </header>
    @elseif ($ban)
        <header class="mb-4 mb-md-5">
            <h1 class="mb-2 text-danger">Booking paused</h1>
            <p class="text-body-secondary mb-0">This ban stays until an admin lifts it. You can still browse and keep your other bookings.</p>
        </header>
    @else
        <header class="mb-4 mb-md-5">
            <h1 class="mb-2">Penalties</h1>
            <p class="text-body-secondary mb-0">No booking ban right now. You can book as normal.</p>
        </header>
    @endif

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->hasAny(['appeal', 'reason']))
        <div class="alert alert-danger" role="alert">{{ $errors->first('appeal') ?: $errors->first('reason') }}</div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-lg-7 card-stack">
            <section class="card" aria-labelledby="list-title">
                <div class="card-body">
                    <h2 id="list-title" class="h3 mb-2">Your penalties</h2>
                    @forelse ($penalties as $penalty)
                        @php [$badgeType, $badgeLabel] = $penalty->badge(); @endphp
                        <div class="py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <span>
                                    <span class="d-block">{{ \App\Services\PenaltyService::TYPES[$penalty->type] ?? Str::ucfirst($penalty->type) }} · {{ $penalty->reason }}</span>
                                    <small class="text-body-secondary">
                                        @if ($penalty->type === 'fine')
                                            RM{{ number_format($penalty->amount, 2) }} ·
                                        @endif
                                        @if ($penalty->type === 'ban' && $penalty->ends_at)
                                            {{ $penalty->length() }} ban · ends {{ $penalty->ends_at->format('d M Y H:i') }} ·
                                        @endif
                                        @if ($penalty->booking)
                                            {{ $penalty->booking->unit->facility->name }} {{ $penalty->booking->unit->name }} · {{ $penalty->booking->starts_at->format('D d M, H:i') }} ·
                                        @endif
                                        recorded {{ $penalty->created_at->format('d M Y') }}
                                    </small>
                                </span>
                                <x-status-badge :type="$badgeType" :label="$badgeLabel" />
                            </div>
                            @if ($appealable->contains('id', $penalty->id) && $selected && $selected->id !== $penalty->id)
                                <a href="{{ route('member.penalty', array_filter(['appeal' => $penalty->id, 'page' => request('page')])) }}" class="small">Appeal this one</a>
                            @endif
                        </div>
                    @empty
                        <p class="text-body-secondary mb-0">No penalties on your account.</p>
                    @endforelse
                    @if ($penalties->hasPages())
                        <nav class="d-flex align-items-center gap-2 mt-3" aria-label="Penalty pages">
                            <span class="small text-body-secondary me-auto">{{ $penalties->firstItem() }}–{{ $penalties->lastItem() }} of {{ $penalties->total() }}</span>
                            @if ($penalties->onFirstPage()) <span class="btn btn-secondary btn-sm disabled">Previous</span>
                            @else <a href="{{ $penalties->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a> @endif
                            @if ($penalties->hasMorePages()) <a href="{{ $penalties->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
                            @else <span class="btn btn-secondary btn-sm disabled">Next</span> @endif
                        </nav>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-lg-5 card-stack">
            @if ($selected)
                <form class="card" action="{{ route('member.penalty.appeal', $selected->id) }}" method="post" aria-labelledby="appeal-title">
                    @csrf
                    <div class="card-body">
                        <h2 id="appeal-title" class="h3 mb-1">Appeal once</h2>
                        <p class="small text-body-secondary mb-3">For: {{ $selected->reason }}. An admin replies within 2 working days.</p>
                        <x-dropdown label="Reason" name="reason" id="appeal-reason" :options="\App\Services\PenaltyService::APPEAL_REASONS[$selected->type]" :selected="old('reason')" class="mb-3" />
                        <div class="mb-0">
                            <label for="appeal-text" class="form-label">What happened</label>
                            <textarea id="appeal-text" name="explanation" class="form-control @error('explanation') is-invalid @enderror" rows="5" minlength="20" maxlength="1000"
                                      aria-describedby="@error('explanation') appeal-error @enderror appeal-hint appeal-count" @error('explanation') aria-invalid="true" @enderror required>{{ old('explanation') }}</textarea>
                            @error('explanation')
                                <div id="appeal-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="d-flex justify-content-between gap-3 mt-2">
                                <p id="appeal-hint" class="small text-body-secondary mb-0">At least 20 characters</p>
                                <p id="appeal-count" class="font-monospace small text-body-secondary mb-0">{{ mb_strlen(old('explanation', '')) }} / 1000</p>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer px-4 py-3">
                        <button type="submit" class="btn btn-primary w-100">Send appeal</button>
                    </div>
                </form>
            @else
                <section class="card" aria-labelledby="appeal-title">
                    <div class="card-body">
                        <h2 id="appeal-title" class="h3 mb-1">Appeal once</h2>
                        @if ($waitingAppeal)
                            <p class="text-body-secondary mb-0">Your appeal is waiting for an admin. You'll get a notification when it is decided.</p>
                        @else
                            <p class="text-body-secondary mb-0">Nothing to appeal right now. Each active penalty gets one appeal.</p>
                        @endif
                    </div>
                </section>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        var appealText = document.getElementById('appeal-text');
        if (appealText) {
            appealText.addEventListener('input', function () {
                document.getElementById('appeal-count').textContent = appealText.value.length + ' / 1000';
            });
        }
    </script>
@endpush
