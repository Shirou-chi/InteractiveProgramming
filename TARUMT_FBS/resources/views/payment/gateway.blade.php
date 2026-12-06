{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.02 Simulated payment gateway --}}
{{-- No layout: this is the "bank's" page, so no rail or nav (Figma 4.02). It reuses the shared <head> partial. --}}
@section('title', 'Payment gateway')

@php
    // Dummy data: the test payment for Daniel Wong's checkout (4.01)
    $amount = 'RM17.90';
    $reference = 'PAY-2611-88213';
    $banks = ['Maybank2u', 'CIMB Clicks', 'RHB Now', 'Public Bank', 'Hong Leong Connect'];
    $results = [
        ['id' => 'approve', 'label' => 'Approve'],
        ['id' => 'decline', 'label' => 'Decline'],
        ['id' => 'timeout', 'label' => 'Time out'],
    ];
@endphp

<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    @include('layouts.partials.head')
</head>
<body>
    {{-- Test mode banner: full-width bar across the top --}}
    <div class="alert alert-warning rounded-0 border-0 border-bottom border-warning text-center small mb-0" role="note">
        <i class="bi bi-exclamation-triangle me-2" aria-hidden="true"></i>Simulated gateway for BMIT3173. Test mode, no real money moves.
    </div>

    <main id="main" class="container px-3 py-4 py-md-5">
        {{-- Page header: who you're paying and how much --}}
        <header class="mb-4 mb-md-5">
            <h1 class="mb-2">Pay {{ $amount }}</h1>
            <p class="text-body-secondary mb-0">PaySim FPX to TAR UMT Facility Booking</p>
        </header>

        <div class="row g-4 g-xl-5">
            {{-- Left: payment details. Both cards are h-100, so they share a top and bottom edge from 992 px. --}}
            <div class="col-lg-5">
                <section class="card h-100" aria-labelledby="details-title">
                    <div class="card-body">
                        <h2 id="details-title" class="h3 mb-3">Payment details</h2>
                        <dl class="mb-0">
                            <div class="money-row py-2 border-bottom">
                                <dt class="fw-normal text-body-secondary">Amount</dt>
                                <dd class="money-row-amount mb-0">{{ $amount }}</dd>
                            </div>
                            <div class="money-row py-2 border-bottom">
                                <dt class="fw-normal text-body-secondary">Reference</dt>
                                <dd class="money-row-amount mb-0">{{ $reference }}</dd>
                            </div>
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">Session expires in</dt>
                                <dd class="money-row-amount text-warning mb-0">09:42</dd>
                            </div>
                        </dl>
                    </div>
                </section>
            </div>

            {{-- Right: bank login form. Prototype: "Approve" moves to the success screen. --}}
            <div class="col-lg-7">
                <form id="gateway-form" action="{{ route('payment.success') }}" method="get" class="card h-100">
                    <div class="card-body">
                        <h2 class="h3 mb-3">Log in to your bank</h2>
                        <x-dropdown label="Your bank" name="bank" :options="$banks" class="mb-3" />
                        <div class="mb-3">
                            <label for="username" class="form-label">Test username</label>
                            <input type="text" id="username" class="form-control" value="test.user" autocomplete="off">
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Test password</label>
                            <input type="password" id="password" class="form-control" value="password" autocomplete="off">
                        </div>

                        {{-- Pick what the fake bank should answer --}}
                        <fieldset>
                            <legend class="form-label fs-6 mb-2">Pick a test result</legend>
                            <div class="btn-group w-100" role="group">
                                @foreach ($results as $result)
                                    <input type="radio" class="btn-check" name="result" id="result-{{ $result['id'] }}" value="{{ $result['id'] }}" @checked($loop->first)>
                                    <label class="btn btn-outline-light fw-normal" for="result-{{ $result['id'] }}">{{ $result['label'] }}</label>
                                @endforeach
                            </div>
                        </fieldset>

                        {{-- Decline / time-out message (Bootstrap toast, shown by the script below) --}}
                        <div id="gateway-toast" class="toast w-100 mt-3" role="alert" aria-live="assertive" aria-atomic="true" data-bs-autohide="false">
                            <div class="d-flex align-items-start gap-3 p-3">
                                <i class="bi bi-exclamation-triangle text-danger fs-5" aria-hidden="true"></i>
                                <span id="gateway-toast-text" class="flex-grow-1">Bank declined the test payment. You weren't charged.</span>
                                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                            </div>
                        </div>
                    </div>
                    {{-- Actions pinned to the bottom of the card --}}
                    <div class="card-footer d-flex gap-2 px-4 py-3">
                        <a href="{{ route('payment.checkout') }}" class="btn btn-secondary">Back</a>
                        <button type="submit" class="btn btn-primary flex-grow-1">Pay {{ $amount }}</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        // Simulated bank: "Approve" submits the form (goes to 4.03).
        // "Decline" or "Time out" stays here and shows the toast instead.
        document.addEventListener('DOMContentLoaded', function () {
            var form = document.getElementById('gateway-form');
            var toast = bootstrap.Toast.getOrCreateInstance(document.getElementById('gateway-toast'));
            var messages = {
                decline: 'Bank declined the test payment. You weren\'t charged.',
                timeout: 'The bank didn\'t answer in time. You weren\'t charged, try again.'
            };

            form.addEventListener('submit', function (event) {
                var result = form.querySelector('input[name="result"]:checked').value;
                if (result !== 'approve') {
                    event.preventDefault();
                    document.getElementById('gateway-toast-text').textContent = messages[result];
                    toast.show();
                }
            });
        });
    </script>
</body>
</html>
