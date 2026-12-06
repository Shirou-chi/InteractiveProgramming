{{-- Module: Shared | Owner: whole team | Screen S.04 Register: choose account type --}}
@extends('layouts.guest')

@section('title', 'Create account')

@php
    // Account types: letter, value, title, role badges, description
    $accountTypes = [
        ['A', 'tarumt', 'Student or staff', ['student', 'staff'], 'Use your @tarc.edu.my or @student.tarc.edu.my email. We send a 6-digit code.'],
        ['B', 'alumni', 'Alumni', ['alumni'], 'Any email, then your Alumni ID. The Sports Office checks it once.'],
        ['C', 'public', 'Public guest', ['public'], 'Book facilities open to the public, like Badminton and Futsal.'],
    ];
@endphp

@section('content')
    @include('shared.partials.register-steps', ['step' => 1])

    <h1 class="mb-4">Who are you?</h1>

    {{-- Prototype: the form only moves to the next screen. Add method="post", @csrf and name="" when the backend exists. --}}
    <form action="{{ route('register-otp') }}" method="get">
        <fieldset class="mb-4">
            <legend class="visually-hidden">Account type</legend>
            @foreach ($accountTypes as $type)
                <label class="d-flex gap-3 py-3 border-bottom" for="type-{{ $type[1] }}">
                    <span class="font-monospace small {{ $loop->first ? 'text-primary' : 'text-body-secondary' }}">{{ $type[0] }}</span>
                    <span class="flex-grow-1">
                        <span class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="h4 mb-0">{{ $type[2] }}</span>
                            @foreach ($type[3] as $role)
                                <x-status-badge :type="$role" />
                            @endforeach
                        </span>
                        <span class="d-block small text-body-secondary">{{ $type[4] }}</span>
                    </span>
                    <input class="form-check-input fs-3 flex-shrink-0 mt-0" type="radio" name="account_type" id="type-{{ $type[1] }}" value="{{ $type[1] }}" @checked($loop->first)>
                </label>
            @endforeach
        </fieldset>

        <div class="mb-4">
            <label for="email" class="form-label">TAR UMT email</label>
            <input type="email" id="email" class="form-control" value="aisyah.rahman@student.tarc.edu.my" aria-describedby="email-help" autocomplete="email" required>
            <div id="email-help" class="form-text">Student emails end in @student.tarc.edu.my</div>
        </div>
        <button type="submit" class="btn btn-primary w-100">Send verification code</button>
    </form>

    <p class="small text-body-secondary mt-4 mb-0">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
