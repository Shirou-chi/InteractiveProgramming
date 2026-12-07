@extends('layouts.guest')

@section('title', 'Verify email')

@php
    $digits = ['4', '8', '2', '9', '', ''];
    $wrongCode = true;
    $triesLeft = 2;
@endphp

@section('content')
    @include('shared.partials.register-steps', ['step' => 2])

    <h1 class="mb-3">Check your inbox.</h1>
    <p class="text-body-secondary mb-4">We sent a 6-digit code to aisyah.rahman@student.tarc.edu.my. It expires in 10 minutes.</p>

    <form action="{{ route('home') }}" method="get">
        <fieldset class="mb-3">
            <legend class="visually-hidden">6-digit code</legend>
            <div class="d-flex gap-2">
                @foreach ($digits as $i => $digit)
                    <label for="otp-{{ $i }}" class="visually-hidden">Digit {{ $i + 1 }}</label>
                    <input type="text" id="otp-{{ $i }}" class="form-control otp-input" value="{{ $digit }}"
                           inputmode="numeric" maxlength="1" autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                           @if ($i === 4) autofocus @endif>
                @endforeach
            </div>
        </fieldset>

        <p class="small text-body-secondary mb-3">
            <i class="bi bi-clock me-1" aria-hidden="true"></i> Resend code in <span class="font-monospace text-body">0:42</span>
        </p>

        @if ($wrongCode)
            <div class="alert alert-danger d-flex gap-2" role="alert">
                <i class="bi bi-slash-circle" aria-hidden="true"></i>
                <div class="text-body">
                    <div class="fw-medium text-danger">That code didn't match</div>
                    {{ $triesLeft }} tries left. Use the newest email from noreply@tarumt-facilities.my.
                </div>
            </div>
        @endif

        <button type="submit" class="btn btn-primary w-100">Verify and continue</button>
    </form>

    <p class="small mt-3 mb-0"><a href="{{ route('register') }}">Wrong email? Go back</a></p>
@endsection
