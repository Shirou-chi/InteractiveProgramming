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

    <form action="{{ route('register-otp') }}" method="get">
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
                           data-email-label="{{ $type[4] }}" data-email-help="{{ $type[5] }}" @checked($loop->first)>
                </label>
            @endforeach
        </fieldset>

        <div class="mb-4">
            <label for="email" id="email-label" class="form-label">TAR UMT email</label>
            <input type="email" id="email" class="form-control" value="aisyah.rahman@student.tarc.edu.my" aria-describedby="email-help" autocomplete="email" required>
            <div id="email-help" class="form-text">Student emails end in @student.tarc.edu.my</div>
        </div>

        <div id="alumni-fields" class="mb-4" hidden>
            <label for="alumni-id" class="form-label">Alumni ID</label>
            <input type="text" id="alumni-id" class="form-control font-monospace" placeholder="A19-04432" aria-describedby="alumni-id-help">
            <div id="alumni-id-help" class="form-text">Format: A, your graduation year, then 5 digits, e.g. A19-04432</div>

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
