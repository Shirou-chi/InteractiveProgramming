{{-- Module: Shared | Owner: whole team | Screen S.06 Forgot password (send link + set new password) --}}
@extends('layouts.guest')

@section('title', 'Reset password')
@section('aside-title', 'Locked out? It happens.')
@section('aside-text', 'Reset links work once and expire after 30 minutes.')

@section('content')
    {{-- Prototype: forms only move to the next screen. Add method="post", @csrf and name="" when the backend exists. --}}

    {{-- 01 Ask for the link --}}
    <x-section-heading number="01" overline="Reset password" />
    <h1 class="mb-4">Send me a reset link.</h1>
    <form action="{{ route('forgot-password') }}" method="get" class="mb-5">
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" class="form-control" value="daniel.wong88@gmail.com" autocomplete="email" required>
        </div>
        <button type="submit" class="btn btn-primary w-100 mb-3">Send reset link</button>
        <div class="alert alert-success d-flex gap-2 mb-0" role="status">
            <i class="bi bi-check-lg" aria-hidden="true"></i>
            <div class="text-body">
                <div class="fw-medium text-success">Check daniel.wong88@gmail.com</div>
                If an account exists for this email, the link is on its way.
            </div>
        </div>
    </form>

    {{-- 02 Set the new password (opened from the email link) --}}
    <x-section-heading number="02" overline="From the email link" />
    <form action="{{ route('login') }}" method="get">
        <div class="mb-3">
            <label for="new-password" class="form-label">New password</label>
            <input type="password" id="new-password" class="form-control" value="newpassword1" aria-describedby="new-password-help" autocomplete="new-password" required>
            <div id="new-password-help" class="form-text">At least 10 characters, with a number</div>
        </div>
        <div class="mb-4">
            <label for="confirm-password" class="form-label">Confirm new password</label>
            <input type="password" id="confirm-password" class="form-control" value="newpassword1" autocomplete="new-password" required>
        </div>
        <button type="submit" class="btn btn-secondary w-100">Save new password</button>
    </form>
@endsection
