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
            <button type="submit" class="btn btn-link p-0">Send a new code</button>
        </form>
    @else
        <p class="text-body-secondary">Start by choosing your account type and email.</p>
    @endif

    <p class="small mt-3 mb-0"><a href="{{ route('register') }}">Wrong email? Start again</a></p>
@endsection
