@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <h1 class="mb-3">Welcome back.</h1>
    <p class="text-body-secondary mb-4">Students and Staff use their TAR UMT email. Alumni and Public guests use the email they registered with.</p>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('login.submit') }}" method="post">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" autocomplete="email" required>
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required>
        </div>
        <div class="d-flex align-items-center mb-4">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
                <label class="form-check-label" for="remember">Keep me signed in</label>
            </div>
            <a href="{{ route('forgot-password') }}" class="small ms-auto">Forgot password?</a>
        </div>
        <button type="submit" class="btn btn-primary w-100 mb-3">Sign in</button>
    </form>

    <p class="small text-body-secondary mt-4 mb-0">New here? <a href="{{ route('register') }}">Create an account</a></p>
    <p class="small text-body-secondary mt-2 mb-0">Staff? <a href="{{ route('admin-login') }}">Admin sign in</a></p>
@endsection
