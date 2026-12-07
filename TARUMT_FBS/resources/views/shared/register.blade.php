@extends('layouts.guest')

@section('title', 'Create account')

@php
    $accountTypes = [
        ['tarumt', 'Student or staff', ['student', 'staff'], 'Use your @tarc.edu.my or @student.tarc.edu.my email. We send a 6-digit code.', 'TAR UMT email', 'Student emails end in @student.tarc.edu.my'],
        ['alumni', 'Alumni', ['alumni'], 'Any email, then your Alumni ID. The Sports Office checks it once.', 'Email', 'Any email you check often'],
        ['public', 'Public guest', ['public'], 'Book facilities open to the public, like Badminton and Futsal.', 'Email', 'Any email you check often'],
    ];
@endphp

@section('content')
    @include('shared.partials.register-steps', ['step' => 1])

    <h1 class="mb-4">Who are you?</h1>

    <form action="{{ route('register') }}" method="post">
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
            @error('account_type')
                <div class="text-danger small mt-2">{{ $message }}</div>
            @enderror
        </fieldset>

        <div class="mb-3">
            <label for="name" class="form-label">Full name</label>
            <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" autocomplete="name" required>
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="email" id="email-label" class="form-label">TAR UMT email</label>
            <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" aria-describedby="email-help" autocomplete="email" required>
            <div id="email-help" class="form-text">Student emails end in @student.tarc.edu.my</div>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" aria-describedby="password-help" autocomplete="new-password" required>
            <div id="password-help" class="form-text">At least 8 characters</div>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label for="password-confirmation" class="form-label">Confirm password</label>
            <input type="password" id="password-confirmation" name="password_confirmation" class="form-control" autocomplete="new-password" required>
        </div>

        <div id="alumni-fields" class="mb-4" hidden>
            <label for="alumni-id" class="form-label">Alumni ID</label>
            <input type="text" id="alumni-id" name="alumni_id" class="form-control font-monospace @error('alumni_id') is-invalid @enderror" value="{{ old('alumni_id') }}" placeholder="A19-04432" aria-describedby="alumni-id-help">
            <div id="alumni-id-help" class="form-text">Format: A, your graduation year, then 5 digits, e.g. A19-04432</div>
            @error('alumni_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

            <label class="dropzone d-flex align-items-center gap-2 px-3 py-2 mt-3 small text-body-secondary">
                <input type="file" class="visually-hidden" accept="image/jpeg,image/png,application/pdf">
                <i class="bi bi-upload" aria-hidden="true"></i> Graduation certificate (optional, JPG, PNG or PDF)
            </label>
            <p class="small text-body-secondary mt-2 mb-0">An admin checks your Alumni ID once (usually 1-2 working days), then it stays on your profile.</p>
        </div>

        <button type="submit" class="btn btn-primary w-100">Send verification code</button>
    </form>

    <p class="small text-body-secondary mt-4 mb-0">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
@endsection

@push('scripts')
    <script>
        function showAccountType(radio) {
            const isAlumni = radio.value === 'alumni';
            document.getElementById('alumni-fields').hidden = !isAlumni;
            document.getElementById('alumni-id').required = isAlumni;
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
