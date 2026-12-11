{{-- Author: TAR UMT FBS team (M1-M4) --}}
@props(['auto' => false])

@php
    $window = \App\Http\Controllers\CheckInController::WINDOW_MINUTES;
    $cutOff = \App\Http\Controllers\BookingController::CUT_OFF_HOURS;
    $steps = [
        ['icon' => 'bi-grid', 'title' => 'Book a court', 'text' => 'Pick a date, then a time, then a court.', 'link' => ['Browse facilities', route('facility.browse')]],
        ['icon' => 'bi-qr-code', 'title' => 'Your QR ticket', 'text' => "Each booking has a QR ticket in Bookings. Check in at the counter from your start time until {$window} minutes after."],
        ['icon' => 'bi-ticket-perforated', 'title' => 'Change of plans', 'text' => "Reschedule or cancel from My bookings, up to {$cutOff} hours before the start time. If you paid, cancelling refunds you automatically."],
        ['icon' => 'bi-credit-card', 'title' => 'Payments', 'text' => 'Receipts, refunds, and anything still to pay are in Payments. Your Profile has a link to it too.'],
    ];
@endphp

<div class="modal fade" id="member-tour" tabindex="-1" role="dialog" aria-labelledby="member-tour-title-1" aria-hidden="true" data-member-tour @if ($auto) data-tour-auto @endif>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body p-4">
                <div class="d-flex align-items-center gap-2 mb-4">
                    <span class="d-flex gap-1" aria-hidden="true">
                        @foreach ($steps as $step)
                            <span class="dot {{ $loop->first ? 'text-primary' : 'text-body-tertiary' }}" data-tour-dot></span>
                        @endforeach
                    </span>
                    <span class="overline" data-tour-count>Step 1 of {{ count($steps) }}</span>
                </div>
                <div aria-live="polite">
                    @foreach ($steps as $step)
                        <div data-tour-step @unless ($loop->first) hidden @endunless>
                            <span class="m1-profile-stat-icon mb-3" aria-hidden="true"><i class="bi {{ $step['icon'] }}"></i></span>
                            <h2 class="h3 mb-2" id="member-tour-title-{{ $loop->iteration }}">{{ $step['title'] }}</h2>
                            <p class="text-body-secondary mb-0">{{ $step['text'] }}</p>
                            @isset($step['link'])
                                <a href="{{ $step['link'][1] }}" class="d-inline-block fw-semibold mt-3" data-tour-link>{{ $step['link'][0] }}<i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a>
                            @endisset
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer justify-content-between px-4">
                <button type="button" class="btn btn-link text-body-secondary fw-semibold text-decoration-none" data-bs-dismiss="modal">Skip</button>
                <div class="d-flex gap-2 m-0">
                    <button type="button" class="btn btn-secondary" data-tour-back hidden>Back</button>
                    <button type="button" class="btn btn-primary" data-tour-next>Next</button>
                </div>
            </div>
        </div>
    </div>
</div>
