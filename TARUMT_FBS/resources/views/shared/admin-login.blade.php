{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
@extends('layouts.guest')

@section('title', 'Admin sign in')
@section('aside-title', 'Run the courts from one desk.')
@section('aside-text', 'Admin accounts are set up by the Sports Unit. Sign in with your admin email to manage bookings, facilities and payments.')

@section('content')
    <p class="small text-primary text-uppercase mb-2">Admin</p>
    <h1 class="mb-3">Admin sign in.</h1>
    <p class="text-body-secondary mb-4">For Sports Unit and facility staff only. Members sign in on the member page.</p>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @error('account')
        <div class="alert alert-warning" role="alert">{{ $message }} <a href="{{ route('login') }}">Member sign in</a></div>
    @enderror

    @error('access')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <form action="{{ route('admin-login.submit') }}" method="post">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">Admin email</label>
            <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror required>
            @error('email')
                <div id="email-error" class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="mb-4">
            <label for="password" class="form-label">Password</label>
            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror required>
            @error('password')
                <div id="password-error" class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <button type="submit" class="btn btn-primary w-100">Sign in to admin</button>
    </form>

    <p class="small text-body-secondary mt-4 mb-0">Not an admin? <a href="{{ route('login') }}">Member sign in</a></p>
@endsection
