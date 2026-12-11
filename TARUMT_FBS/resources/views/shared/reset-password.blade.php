{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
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
            <input type="password" id="new-password" name="password" class="form-control @error('password') is-invalid @enderror" minlength="8" maxlength="64" pattern=".*[A-Z].*" aria-describedby="reset-password-requirements @error('password') reset-password-error @enderror" @error('password') aria-invalid="true" @enderror autocomplete="new-password" required>
            @error('password')
                <div id="reset-password-error" class="invalid-feedback">{{ $message }}</div>
            @enderror
            <x-password-requirements id="reset-password-requirements" input="new-password" />
        </div>
        <div class="mb-4">
            <label for="confirm-password" class="form-label">Confirm new password</label>
            <input type="password" id="confirm-password" name="password_confirmation" class="form-control @error('password_confirmation') is-invalid @enderror" minlength="8" maxlength="64" autocomplete="new-password" @error('password_confirmation') aria-invalid="true" aria-describedby="confirm-password-error" @enderror required>
            @error('password_confirmation')
                <div id="confirm-password-error" class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <button type="submit" class="btn btn-primary w-100">Save new password</button>
    </form>
@endsection
