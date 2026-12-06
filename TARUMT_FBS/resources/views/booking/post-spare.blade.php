{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.12 Post spare places --}}
@extends('layouts.member')

@section('title', 'Post spare places')

@php
    // Dummy data: Daniel Wong's free Pickleball Court 2 booking, Wed 25 Nov 18:00, limit 4 (he + 2 friends)
    $levels = ['Beginner friendly', 'Intermediate', 'Advanced', 'Casual, any level'];
@endphp

@section('content')
    <x-page-header number="01" overline="Open matches" title="Join a court that's already booked.">
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#post-modal">Post spare places</button>
        <a href="{{ route('booking.open-match') }}" class="btn btn-link btn-sm fw-semibold text-decoration-none">Back to open matches</a>
    </x-page-header>

    {{-- Behind the modal (and after closing it): the booking you're posting places for --}}
    <div class="card col-lg-8 col-xl-6">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="me-auto">
                <p class="font-monospace small text-uppercase text-body-secondary mb-1">Wed 25 Nov · 18:00 · Limit 4</p>
                <h2 class="h3 fw-medium mb-1">Pickleball Court 2</h2>
                <small class="text-body-secondary">You + 2 friends · 1 place left before the limit</small>
            </div>
            <x-status-badge type="confirmed" />
        </div>
    </div>

    {{-- Post spare places modal (opens when the page loads, see script below) --}}
    <div class="modal fade" id="post-modal" tabindex="-1" aria-labelledby="post-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            {{-- Prototype: posting goes back to the open matches list --}}
            <form action="{{ route('booking.open-match') }}" method="get" class="modal-content overflow-hidden">
                <div class="modal-header px-4">
                    <h2 class="modal-title h3 fw-medium" id="post-title">Post spare places</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="font-monospace small text-uppercase text-body-secondary mb-3">Pickleball Court 2 · Wed 25 Nov · 18:00 · Limit 4</p>

                    <fieldset class="mb-3">
                        <legend class="form-label">Spare places</legend>
                        <div class="d-flex gap-2 mb-1">
                            @foreach ([1, 2, 3] as $places)
                                <input type="radio" class="btn-check" name="places" id="places-{{ $places }}" value="{{ $places }}" @checked($places === 1)>
                                <label class="btn btn-secondary m3-pick px-4" for="places-{{ $places }}">{{ $places }}</label>
                            @endforeach
                        </div>
                        <div class="form-text">You + 2 friends already. 1 place left before the limit.</div>
                    </fieldset>

                    <label for="level" class="form-label">Level</label>
                    <select id="level" class="form-select mb-4">
                        @foreach ($levels as $level)
                            <option>{{ $level }}</option>
                        @endforeach
                    </select>

                    <div class="d-flex align-items-center justify-content-between gap-3 border-bottom pb-3 mb-3">
                        <label for="split-cost">
                            Split the cost with joiners
                            <span id="split-help" class="d-block small text-body-secondary">Free court, nothing to split</span>
                        </label>
                        <div class="form-check form-switch fs-4 mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="split-cost" aria-describedby="split-help">
                        </div>
                    </div>

                    <label for="note" class="form-label">Note (optional)</label>
                    <input type="text" id="note" class="form-control" value="Bring your own paddle, we have balls.">
                </div>
                <div class="modal-footer bg-body-secondary px-4">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Post 1 place</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // This screen is the form itself, so open the modal straight away
        document.addEventListener('DOMContentLoaded', function () {
            new bootstrap.Modal(document.getElementById('post-modal')).show();
        });
    </script>
@endpush
