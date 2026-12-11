{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
@extends('layouts.guest')

@section('title', 'Create account')

@php
    $accountTypes = [
        ['tarumt', 'Student or staff', ['student', 'staff'], 'Use your @tarc.edu.my or @student.tarc.edu.my email. We send a 6-digit code.', 'TAR UMT email', 'Student emails end in @student.tarc.edu.my'],
        ['alumni', 'Alumni', ['alumni'], 'Use your email, then enter your Alumni ID after verification.', 'Email', 'Any email you check often'],
        ['public', 'Public guest', ['public'], 'Book facilities open to the public, like Badminton and Futsal.', 'Email', 'Any email you check often'],
    ];
@endphp

@section('content')
    @include('shared.partials.register-steps', ['step' => 1])

    <h1 class="mb-4">Who are you?</h1>

    @error('account_type')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <form action="{{ route('register.send-code') }}" method="post">
        @csrf
        <fieldset class="mb-4">
            <legend class="visually-hidden">Account type</legend>
            @foreach ($accountTypes as $type)
                <label class="d-flex gap-3 py-3 border-bottom" for="type-{{ $type[0] }}">
                    <span class="flex-grow-1">
                        <span class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="h4 mb-0">{{ $type[1] }}</span>
                            @foreach ($type[2] as $role)
                                <x-status-badge :type="$role" />
                            @endforeach
                        </span>
                        <span class="d-block small text-body-secondary">{{ $type[3] }}</span>
                    </span>
                    <input class="form-check-input fs-3 flex-shrink-0 mt-0" type="radio" name="account_type" id="type-{{ $type[0] }}" value="{{ $type[0] }}"
                           data-email-label="{{ $type[4] }}" data-email-help="{{ $type[5] }}" @checked(old('account_type', 'tarumt') === $type[0])>
                </label>
            @endforeach
        </fieldset>

        <div class="mb-4">
            <label for="email" id="email-label" class="form-label">TAR UMT email</label>
            <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}"
                   aria-describedby="@error('email') email-error @enderror email-help" @error('email') aria-invalid="true" @enderror autocomplete="email" maxlength="254" required>
            @error('email')
                <div id="email-error" class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div id="email-help" class="form-text">Student emails end in @student.tarc.edu.my</div>
        </div>

        <button type="submit" class="btn btn-primary w-100">Send verification code</button>
    </form>

    <p class="small text-body-secondary mt-4 mb-0">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
@endsection

@push('scripts')
    <script>
        function showAccountType(radio) {
            document.getElementById('email-label').textContent = radio.dataset.emailLabel;
            document.getElementById('email-help').textContent = radio.dataset.emailHelp;
        }

        document.querySelectorAll('input[name="account_type"]').forEach((radio) => {
            radio.addEventListener('change', () => showAccountType(radio));
        });

        window.addEventListener('pageshow', () => {
            showAccountType(document.querySelector('input[name="account_type"]:checked'));
        });
    </script>
@endpush
