{{-- Module: Shared | Owner: whole team | Screen S.03 Login --}}
@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <x-section-heading number="01" overline="Sign in" />
    <h1 class="mb-3">Welcome back.</h1>
    <p class="text-body-secondary mb-4">Students and Staff use their TAR UMT email. Alumni and Public guests use the email they registered with.</p>

    {{-- Prototype: the form only moves to the next screen. Add method="post", @csrf and name="" when the backend exists. --}}
    <form action="{{ route('home') }}" method="get">
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" class="form-control" value="aisyah.rahman@student.tarc.edu.my" autocomplete="email" required>
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" id="password" class="form-control" value="password12" autocomplete="current-password" required>
        </div>
        <div class="d-flex align-items-center mb-4">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" id="remember" checked>
                <label class="form-check-label" for="remember">Keep me signed in</label>
            </div>
            <a href="{{ route('forgot-password') }}" class="ms-auto small">Forgot password?</a>
        </div>
        <button type="submit" class="btn btn-primary w-100 mb-3">Sign in</button>
        <a href="{{ route('register-otp') }}" class="btn btn-secondary w-100">Email me a one-time code instead</a>
    </form>

    <p class="small text-body-secondary mt-4 mb-0">New here? <a href="{{ route('register') }}">Create an account</a></p>
@endsection
