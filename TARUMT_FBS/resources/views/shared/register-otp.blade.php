{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
@extends('layouts.guest')

@section('title', 'Verify email')

@section('content')
    @include('shared.partials.register-steps', ['step' => 2])

    <h1 class="mb-3">Check your inbox.</h1>
    @if (session('registration.email'))
        <p class="text-body-secondary mb-4">We sent a 6-digit code to {{ session('registration.email') }}. It expires in 10 minutes.</p>

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        <form action="{{ route('register.verify') }}" method="post">
            @csrf
            <div class="mb-3">
                <label for="code" class="form-label">Verification code</label>
                <input type="text" id="code" name="code" class="form-control font-monospace @error('code') is-invalid @enderror" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"
                       @error('code') aria-invalid="true" aria-describedby="code-error" @enderror required autofocus>
                @error('code')
                    <div id="code-error" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <button type="submit" class="btn btn-primary w-100">Verify and continue</button>
        </form>

        <form action="{{ route('register.resend') }}" method="post" class="mt-3">
            @csrf
            @php $resendSeconds = max(0, (int) session('registration.resend_available_at', 0) - now()->timestamp); @endphp
            <button type="submit" class="btn btn-link p-0" data-resend-seconds="{{ $resendSeconds }}" @disabled($resendSeconds > 0)>Send a new code{{ $resendSeconds > 0 ? ' in '.$resendSeconds.'s' : '' }}</button>
            @error('resend') <div class="small text-danger mt-1" role="alert">{{ $message }}</div> @enderror
        </form>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const button = document.querySelector('[data-resend-seconds]');
                if (!button) return;
                const until = Date.now() + Number(button.dataset.resendSeconds) * 1000;
                const tick = () => {
                    const seconds = Math.max(0, Math.ceil((until - Date.now()) / 1000));
                    button.disabled = seconds > 0;
                    button.textContent = seconds > 0 ? `Send a new code in ${seconds}s` : 'Send a new code';
                    if (seconds > 0) window.setTimeout(tick, 250);
                };
                tick();
            });
        </script>
    @else
        <p class="text-body-secondary">Start by choosing your account type and email.</p>
    @endif

    <p class="small mt-3 mb-0"><a href="{{ route('register') }}">Wrong email? Start again</a></p>
@endsection
