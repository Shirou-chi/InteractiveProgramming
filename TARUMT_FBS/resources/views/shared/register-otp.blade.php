@extends('layouts.guest')

@php
    $isRegister = $flow === 'register';
@endphp

@section('title', $isRegister ? 'Verify email' : 'Sign-in code')

@section('content')
    @if ($isRegister)
        @include('shared.partials.register-steps', ['step' => 2])
    @endif

    <h1 class="mb-3">{{ $isRegister ? 'Check your inbox.' : 'Enter your sign-in code.' }}</h1>
    <p class="text-body-secondary mb-4">We sent a 6-digit code to {{ $email }}. It expires in 10 minutes.</p>

    <form action="{{ $isRegister ? route('register-otp') : route('login.verify') }}" method="post">
        @csrf
        <fieldset class="mb-3">
            <legend class="visually-hidden">6-digit code</legend>
            <div class="d-flex gap-2">
                @for ($i = 0; $i < 6; $i++)
                    <label for="otp-{{ $i }}" class="visually-hidden">Digit {{ $i + 1 }}</label>
                    <input type="text" id="otp-{{ $i }}" name="digits[]" class="form-control otp-input"
                           inputmode="numeric" maxlength="1" autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}" required
                           @if ($i === 0) autofocus @endif>
                @endfor
            </div>
        </fieldset>

        <p class="small text-body-secondary mb-3">
            <i class="bi bi-clock me-1" aria-hidden="true"></i> Didn't get it?
            <button type="submit" form="resend-form" class="btn btn-link btn-sm p-0 align-baseline">Resend code</button>
            @if (session('status'))
                <span class="d-block text-success mt-1" role="status">{{ session('status') }}</span>
            @endif
            @error('resend')
                <span class="d-block text-danger mt-1">{{ $message }}</span>
            @enderror
        </p>

        @error('code')
            <div class="alert alert-danger d-flex gap-2" role="alert">
                <i class="bi bi-slash-circle" aria-hidden="true"></i>
                <div class="text-body">
                    <div class="fw-medium text-danger">That code didn't match</div>
                    {{ $message }}
                </div>
            </div>
        @enderror

        <button type="submit" class="btn btn-primary w-100">Verify and continue</button>
    </form>

    <form id="resend-form" action="{{ $isRegister ? route('register-otp.resend') : route('login.verify.resend') }}" method="post">
        @csrf
    </form>

    @if ($isRegister)
        <p class="small mt-3 mb-0"><a href="{{ route('register') }}">Wrong email? Go back</a></p>
    @else
        <p class="small mt-3 mb-0"><a href="{{ route($flow === 'admin-login' ? 'admin-login' : 'login') }}">Not you? Sign in again</a></p>
    @endif
@endsection

@push('scripts')
    <script>
        const otpInputs = document.querySelectorAll('.otp-input');

        otpInputs.forEach((input, i) => {
            input.addEventListener('input', () => {
                if (input.value && otpInputs[i + 1]) {
                    otpInputs[i + 1].focus();
                }
            });

            input.addEventListener('paste', (event) => {
                const digits = event.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);
                event.preventDefault();
                digits.split('').forEach((digit, j) => {
                    otpInputs[j].value = digit;
                });
            });
        });
    </script>
@endpush
