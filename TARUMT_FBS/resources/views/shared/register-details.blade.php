@extends('layouts.guest')

@section('title', 'Your details')

@php
    $email = session('registration.email');
    $accountType = session('registration.type');
    $role = $accountType === 'tarumt'
        ? (str_ends_with((string) $email, '@student.tarc.edu.my') ? 'student' : 'staff')
        : $accountType;
@endphp

@section('content')
    @include('shared.partials.register-steps', ['step' => 3])

    <h1 class="mb-3">Your details.</h1>

    @if ($email && session('registration.verified_at'))
        <p class="text-body-secondary mb-4">Email verified: {{ $email }}</p>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <p class="mb-1">Please check these details:</p>
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('register.complete') }}" method="post">
            @csrf
            <div class="mb-3">
                <label for="name" class="form-label">Full name</label>
                <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" maxlength="150" autocomplete="name" required>
            </div>

            @if ($role === 'student')
                <div class="mb-3">
                    <label for="student-id" class="form-label">Student ID</label>
                    <input type="text" id="student-id" name="student_id" class="form-control" value="{{ old('student_id') }}" maxlength="32" required>
                </div>
                <div class="mb-3">
                    <label for="programme" class="form-label">Programme</label>
                    <input type="text" id="programme" name="programme" class="form-control" value="{{ old('programme') }}" maxlength="150" required>
                </div>
            @elseif ($role === 'staff')
                <div class="mb-3">
                    <label for="staff-id" class="form-label">Staff ID</label>
                    <input type="text" id="staff-id" name="staff_id" class="form-control" value="{{ old('staff_id') }}" maxlength="32" required>
                </div>
                <div class="mb-3">
                    <label for="department" class="form-label">Department</label>
                    <input type="text" id="department" name="department" class="form-control" value="{{ old('department') }}" maxlength="150" required>
                </div>
            @elseif ($role === 'alumni')
                <div class="mb-3">
                    <label for="alumni-id" class="form-label">Alumni ID</label>
                    <input type="text" id="alumni-id" name="alumni_id" class="form-control" value="{{ old('alumni_id') }}" placeholder="A19-04432" maxlength="32" required>
                </div>
                <div class="mb-3">
                    <label for="graduation-year" class="form-label">Graduation year</label>
                    <input type="number" id="graduation-year" name="graduation_year" class="form-control" value="{{ old('graduation_year') }}" min="1950" max="{{ now()->year }}" required>
                </div>
                <div class="mb-3">
                    <label for="former-programme" class="form-label">Former programme</label>
                    <input type="text" id="former-programme" name="former_programme" class="form-control" value="{{ old('former_programme') }}" maxlength="150" required>
                </div>
                <p class="small text-body-secondary">The Sports Office will review your Alumni ID after registration. You can check the result on your profile page.</p>
            @endif

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" class="form-control" minlength="10" autocomplete="new-password" required>
                <div class="form-text">At least 10 characters, including a letter and a number.</div>
            </div>
            <div class="mb-4">
                <label for="password-confirmation" class="form-label">Confirm password</label>
                <input type="password" id="password-confirmation" name="password_confirmation" class="form-control" minlength="10" autocomplete="new-password" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Create account</button>
        </form>
    @else
        <p class="text-body-secondary">Verify your email before entering your details.</p>
        <a href="{{ route('register') }}" class="btn btn-primary">Start registration</a>
    @endif
@endsection
