{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
@extends('layouts.guest')

@section('title', 'Change admin password')
@section('aside-title', 'Keep your admin account secure.')
@section('aside-text', 'Choose a password only you know before managing the facility booking system.')

@section('content')
    <p class="small text-primary text-uppercase mb-2">Admin account</p>
    <h1 class="mb-3">Change your password.</h1>
    @if ($required)
        <div class="alert alert-info mb-4" role="status">Your account has a temporary password. Change it before using the admin dashboard. You'll sign in again after saving.</div>
    @else
        <p class="text-body-secondary mb-4">You will sign in again after changing your password.</p>
    @endif

    <form action="{{ route('admin.password.update') }}" method="post">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <label for="current-password" class="form-label">Current password</label>
            <input id="current-password" name="current_password" type="password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password" @error('current_password') aria-invalid="true" aria-describedby="current-password-error" @enderror required autofocus>
            @error('current_password') <div id="current-password-error" class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="mb-3">
            <label for="new-password" class="form-label">New password</label>
            <input id="new-password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" minlength="8" maxlength="64" pattern=".*[A-Z].*" aria-describedby="admin-password-requirements @error('password') new-password-error @enderror" @error('password') aria-invalid="true" @enderror required>
            @error('password') <div id="new-password-error" class="invalid-feedback">{{ $message }}</div> @enderror
            <x-password-requirements id="admin-password-requirements" input="new-password" />
        </div>
        <div class="mb-4">
            <label for="confirm-password" class="form-label">Confirm new password</label>
            <input id="confirm-password" name="password_confirmation" type="password" class="form-control @error('password_confirmation') is-invalid @enderror" autocomplete="new-password" minlength="8" maxlength="64" @error('password_confirmation') aria-invalid="true" aria-describedby="confirm-password-error" @enderror required>
            @error('password_confirmation') <div id="confirm-password-error" class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        @if ($required)
            <button type="submit" class="btn btn-primary w-100">Save new password</button>
        @else
            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary">Save new password</button>
                <a href="{{ route('admin-home') }}" class="btn btn-secondary">Back to admin home</a>
            </div>
        @endif
    </form>

    <form action="{{ route('logout') }}" method="post" class="mt-3">
        @csrf
        <button type="submit" class="btn btn-link p-0">Sign out</button>
    </form>
@endsection
