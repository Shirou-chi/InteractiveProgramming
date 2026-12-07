@extends('layouts.guest')

@section('title', 'Admin sign in')
@section('aside-title', 'Run the courts from one desk.')
@section('aside-text', 'Admin accounts are set up by the Sports Unit. Sign in with your staff email to manage bookings, facilities and payments.')

@section('content')
    <p class="small text-primary text-uppercase mb-2">Admin</p>
    <h1 class="mb-3">Admin sign in.</h1>
    <p class="text-body-secondary mb-4">For Sports Unit and facility staff only. Members sign in on the member page.</p>

    <form action="{{ route('admin-home') }}" method="get">
        <div class="mb-3">
            <label for="email" class="form-label">Staff email</label>
            <input type="email" id="email" class="form-control" value="sports.unit@tarc.edu.my" autocomplete="email" required>
        </div>
        <div class="mb-4">
            <label for="password" class="form-label">Password</label>
            <input type="password" id="password" class="form-control" value="password12" autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Sign in to admin</button>
    </form>

    <p class="small text-body-secondary mt-4 mb-0">Not an admin? <a href="{{ route('login') }}">Member sign in</a></p>
@endsection
