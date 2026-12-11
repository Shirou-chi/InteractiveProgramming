{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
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
            <div class="alert alert-danger" role="alert">Check the fields marked below.</div>
        @endif

        <form action="{{ route('register.complete') }}" method="post">
            @csrf
            <div class="mb-3">
                <label for="name" class="form-label">Full name</label>
                <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" maxlength="150" autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror required>
                @error('name')
                    <div id="name-error" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            @if ($role === 'student')
                <div class="mb-3">
                    <label for="student-id" class="form-label">Student ID</label>
                    <input type="text" id="student-id" name="student_id" class="form-control @error('student_id') is-invalid @enderror" value="{{ old('student_id') }}" maxlength="32" @error('student_id') aria-invalid="true" aria-describedby="student-id-error" @enderror required>
                    @error('student_id')
                        <div id="student-id-error" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="programme" class="form-label">Programme</label>
                    <input type="text" id="programme" name="programme" class="form-control @error('programme') is-invalid @enderror" value="{{ old('programme') }}" maxlength="150" @error('programme') aria-invalid="true" aria-describedby="programme-error" @enderror required>
                    @error('programme')
                        <div id="programme-error" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            @elseif ($role === 'staff')
                <div class="mb-3">
                    <label for="staff-id" class="form-label">Staff ID</label>
                    <input type="text" id="staff-id" name="staff_id" class="form-control @error('staff_id') is-invalid @enderror" value="{{ old('staff_id') }}" maxlength="32" @error('staff_id') aria-invalid="true" aria-describedby="staff-id-error" @enderror required>
                    @error('staff_id')
                        <div id="staff-id-error" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="department" class="form-label">Department</label>
                    <input type="text" id="department" name="department" class="form-control @error('department') is-invalid @enderror" value="{{ old('department') }}" maxlength="150" @error('department') aria-invalid="true" aria-describedby="department-error" @enderror required>
                    @error('department')
                        <div id="department-error" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            @elseif ($role === 'alumni')
                <div class="mb-3">
                    <label for="alumni-id" class="form-label">Alumni ID</label>
                    <input type="text" id="alumni-id" name="alumni_id" class="form-control @error('alumni_id') is-invalid @enderror" value="{{ old('alumni_id') }}" placeholder="A19-04432" maxlength="32" @error('alumni_id') aria-invalid="true" aria-describedby="alumni-id-error" @enderror required>
                    @error('alumni_id')
                        <div id="alumni-id-error" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="graduation-year" class="form-label">Graduation year</label>
                    <input type="number" id="graduation-year" name="graduation_year" class="form-control @error('graduation_year') is-invalid @enderror" value="{{ old('graduation_year') }}" min="1950" max="{{ now()->year }}" @error('graduation_year') aria-invalid="true" aria-describedby="graduation-year-error" @enderror required>
                    @error('graduation_year')
                        <div id="graduation-year-error" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="former-programme" class="form-label">Former programme</label>
                    <input type="text" id="former-programme" name="former_programme" class="form-control @error('former_programme') is-invalid @enderror" value="{{ old('former_programme') }}" maxlength="150" @error('former_programme') aria-invalid="true" aria-describedby="former-programme-error" @enderror required>
                    @error('former_programme')
                        <div id="former-programme-error" class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <p class="small text-body-secondary">The Sports Office will review your Alumni ID after registration. You can check the result on your profile page.</p>
            @endif

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" minlength="8" maxlength="64" pattern=".*[A-Z].*" autocomplete="new-password"
                       aria-describedby="password-requirements @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror required>
                @error('password')
                    <div id="password-error" class="invalid-feedback">{{ $message }}</div>
                @enderror
                <x-password-requirements id="password-requirements" input="password" />
            </div>
            <div class="mb-4">
                <label for="password-confirmation" class="form-label">Confirm password</label>
                <input type="password" id="password-confirmation" name="password_confirmation" class="form-control @error('password_confirmation') is-invalid @enderror" minlength="8" maxlength="64" autocomplete="new-password" @error('password_confirmation') aria-invalid="true" aria-describedby="password-confirmation-error" @enderror required>
                @error('password_confirmation')
                    <div id="password-confirmation-error" class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <button type="submit" class="btn btn-primary w-100">Create account</button>
        </form>
    @else
        <p class="text-body-secondary">Verify your email before entering your details.</p>
        <a href="{{ route('register') }}" class="btn btn-primary">Start registration</a>
    @endif
@endsection
