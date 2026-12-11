{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
@extends('layouts.guest')

@section('title', 'Reset password')
@section('aside-title', 'Locked out? It happens.')
@section('aside-text', 'Reset links work once and expire after 60 minutes.')

@section('content')

    <h1 class="mb-3">Reset your password.</h1>
    <p class="text-body-secondary mb-4">Enter the email you sign in with and we send you a reset link.</p>
    <form action="{{ route('password.email') }}" method="post" class="mb-4">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" autocomplete="email" required>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <button type="submit" class="btn btn-primary w-100 mb-3">Send reset link</button>
        @if (session('status'))
            <div class="alert alert-success d-flex gap-2 mb-0" role="status">
                <i class="bi bi-check-lg" aria-hidden="true"></i>
                <div class="text-body">
                    <div class="fw-medium text-success">Check your inbox</div>
                    {{ session('status') }}
                </div>
            </div>
        @endif
    </form>

    <p class="small text-body-secondary mb-0">Remembered it? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
