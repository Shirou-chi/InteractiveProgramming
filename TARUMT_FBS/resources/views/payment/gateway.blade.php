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
    <div class="alert alert-warning rounded-0 border-0 border-bottom border-warning text-center font-monospace text-uppercase small mb-0" role="note">
        <i class="bi bi-exclamation-triangle me-2" aria-hidden="true"></i>Simulated gateway · BMIT3173 test mode · No real money
    </div>

    <main id="main" class="container px-3 py-4 py-md-5">
        <div class="row gx-4 gx-md-5 gy-4 justify-content-center">
            {{-- Left: amount and reference --}}
            <div class="col-lg-5 col-xl-4 pt-lg-5">
                <p class="font-monospace text-uppercase text-info mb-2">PaySim FPX</p>
                <p class="display-2 mb-2">{{ $amount }}</p>
                <p class="text-body-secondary mb-4">to TAR UMT Facility Booking</p>
                <dl class="mb-0">
                    <div class="d-flex justify-content-between py-3 border-bottom small">
                        <dt class="fw-normal text-body-secondary">Reference</dt>
                        <dd class="font-monospace mb-0">{{ $reference }}</dd>
                    </div>
                    <div class="d-flex justify-content-between py-3 border-bottom small">
                        <dt class="fw-normal text-body-secondary">Session expires</dt>
                        <dd class="font-monospace text-warning mb-0">09:42</dd>
                    </div>
                </dl>
            </div>

            {{-- Right: bank login form. Prototype: "Approve" moves to the success screen. --}}
            <div class="col-lg-6 col-xl-5 offset-xl-1">
                <form id="gateway-form" action="{{ route('payment.success') }}" method="get" class="card shadow">
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label for="bank" class="form-label">Your bank</label>
                            <select id="bank" name="bank" class="form-select">
                                @foreach ($banks as $bank)
                                    <option>{{ $bank }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="username" class="form-label">Test username</label>
                            <input type="text" id="username" class="form-control" value="test.user" autocomplete="off">
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Test password</label>
                            <input type="password" id="password" class="form-control" value="password" autocomplete="off">
                        </div>

                        {{-- Pick what the fake bank should answer --}}
                        <fieldset class="mb-3">
                            <legend class="overline mb-2">Pick a test result</legend>
                            <div class="btn-group w-100" role="group">
                                @foreach ($results as $result)
                                    <input type="radio" class="btn-check" name="result" id="result-{{ $result['id'] }}" value="{{ $result['id'] }}" @checked($loop->first)>
                                    <label class="btn btn-outline-light fw-normal" for="result-{{ $result['id'] }}">{{ $result['label'] }}</label>
                                @endforeach
                            </div>
                        </fieldset>

                        <div class="row g-2">
                            <div class="col-6"><a href="{{ route('payment.checkout') }}" class="btn btn-secondary w-100">Back</a></div>
                            <div class="col-6"><button type="submit" class="btn btn-primary w-100">Pay {{ $amount }}</button></div>
                        </div>

                        {{-- Decline / time-out message (Bootstrap toast, shown by the script below) --}}
                        <div id="gateway-toast" class="toast w-100 mt-3" role="alert" aria-live="assertive" aria-atomic="true" data-bs-autohide="false">
                            <div class="d-flex align-items-start gap-3 p-3">
                                <i class="bi bi-exclamation-triangle text-danger fs-5" aria-hidden="true"></i>
                                <span id="gateway-toast-text" class="flex-grow-1">Bank declined the test payment. You weren't charged.</span>
                                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                            </div>
                        </div>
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
