@extends('layouts.guest')

@section('title', 'Set new password')
@section('aside-title', 'Locked out? It happens.')
@section('aside-text', 'Reset links work once and expire after 60 minutes.')

@section('content')

    <h1 class="mb-3">Set a new password.</h1>
    <p class="text-body-secondary mb-4">Choose a new password for {{ $email }}.</p>

    @if ($errors->hasAny(['email', 'token']))
        <div class="alert alert-danger d-flex gap-2" role="alert">
            <i class="bi bi-slash-circle" aria-hidden="true"></i>
            <div class="text-body">
                This reset link is invalid or has expired. <a href="{{ route('forgot-password') }}">Ask for a new link</a>
            </div>
        </div>
    @endif

    <form action="{{ route('password.update') }}" method="post">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $email }}">
        <div class="mb-3">
            <label for="new-password" class="form-label">New password</label>
            <input type="password" id="new-password" name="password" class="form-control @error('password') is-invalid @enderror" minlength="10" aria-describedby="new-password-help" autocomplete="new-password" required>
            <div id="new-password-help" class="form-text">At least 10 characters, including a letter and a number.</div>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="mb-4">
            <label for="confirm-password" class="form-label">Confirm new password</label>
            <input type="password" id="confirm-password" name="password_confirmation" class="form-control" minlength="10" autocomplete="new-password" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Save new password</button>
    </form>
@endsection
