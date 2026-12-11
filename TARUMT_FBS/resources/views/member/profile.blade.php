{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
@extends('layouts.member')

@section('title', 'Profile')
@section('user-initials', strtoupper(mb_substr($user->name, 0, 2)))
@section('user-name', $user->name)

@section('content')
    @php $role = $member->accountType(); @endphp

    @if (session('success'))
        <div class="alert alert-success mb-4" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger mb-4" role="alert">{{ $errors->first() }}</div>
    @endif

    <header class="m1-profile-hero m1-profile-hero-{{ $role }} p-4 p-md-5 mb-4 mb-md-5">
        <div class="d-flex flex-wrap align-items-center gap-3 gap-md-4">
            <span class="avatar pill-{{ $role }} m1-avatar-xl" aria-hidden="true">{{ strtoupper(mb_substr($user->name, 0, 2)) }}</span>
            <div class="flex-grow-1">
                <p class="overline mb-2">Your member profile</p>
                <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                    <h1 class="mb-0">{{ $user->name }}</h1>
                    <x-status-badge :type="$role" />
                </div>
                <p class="text-body-secondary mb-0">{{ $user->email }}</p>
            </div>
            <div class="m1-profile-member-no">
                <span class="overline d-block mb-1">Member number</span>
                <span class="font-monospace fw-medium">{{ $member->member_no }}</span>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-3 gap-md-4 small text-body-secondary mt-4 pt-3 border-top">
            <span><i class="bi bi-calendar3 me-2" aria-hidden="true"></i>Member since {{ $member->joined_at?->format('M Y') ?? 'unknown' }}</span>
            <span><i class="bi bi-shield-check me-2" aria-hidden="true"></i>Email verified {{ $user->email_verified_at?->format('d M Y') }}</span>
            <a href="{{ route('payment.history') }}" class="btn btn-secondary btn-sm ms-sm-auto"><i class="bi bi-credit-card me-2" aria-hidden="true"></i>Payments</a>
            <button type="button" class="btn btn-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#member-tour"><i class="bi bi-signpost-2 me-2" aria-hidden="true"></i>Show the tour again</button>
        </div>
    </header>

    <div class="row row-cols-1 row-cols-sm-3 g-3 mb-4 mb-md-5">
        @foreach ([
            ['value' => $member->bookings_count, 'label' => 'Total bookings', 'icon' => 'bi-calendar-check'],
            ['value' => $upcomingCount, 'label' => 'Upcoming bookings', 'icon' => 'bi-clock-history'],
            ['value' => $member->penalties_count, 'label' => 'Penalties recorded', 'icon' => 'bi-flag', 'url' => route('member.penalty')],
        ] as $stat)
            <div class="col"><div class="card h-100"><div class="card-body d-flex align-items-start justify-content-between gap-3">
                <div><span class="score-num d-block mb-2">{{ number_format($stat['value']) }}</span>@isset($stat['url'])<a href="{{ $stat['url'] }}" class="small stretched-link">{{ $stat['label'] }}</a>@else<span class="small text-body-secondary">{{ $stat['label'] }}</span>@endisset</div>
                <i class="bi {{ $stat['icon'] }} m1-profile-stat-icon" aria-hidden="true"></i>
            </div></div></div>
        @endforeach
    </div>

    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Profile sections">
        <a class="btn btn-secondary btn-sm" href="#details-title">Personal details</a>
        <a class="btn btn-secondary btn-sm" href="#{{ $alumni ? 'alumni-title' : 'membership-title' }}">Membership</a>
        <a class="btn btn-secondary btn-sm" href="#account-title">Account security</a>
    </nav>

    <div class="row g-4 g-xl-5">
        <div class="col-xl-7 card-stack">
            <section class="card" aria-labelledby="details-title">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-person-lines-fill text-primary" aria-hidden="true"></i>
                        <h2 id="details-title" class="h3 mb-0">Personal details</h2>
                    </div>
                    <p class="small text-body-secondary mb-4">Keep your contact details up to date.</p>
                    <form action="{{ route('member.profile.update') }}" method="post" class="row g-3">
                        @csrf
                        @method('PATCH')
                        <div class="col-md-6">
                            <label for="profile-name" class="form-label">Full name</label>
                            <input type="text" id="profile-name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" maxlength="150" autocomplete="name" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="profile-phone" class="form-label">Phone number</label>
                            <input type="tel" id="profile-phone" name="phone_number" class="form-control @error('phone_number') is-invalid @enderror" value="{{ old('phone_number', $member->phone_number) }}" maxlength="20" autocomplete="tel" placeholder="Optional">
                            @error('phone_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="profile-email" class="form-label">Email address</label>
                            <input type="email" id="profile-email" class="form-control" value="{{ $user->email }}" disabled>
                            <p class="form-text mb-0">Your verified email is used to sign in.</p>
                        </div>
                        <div class="col-12 pt-2"><button type="submit" class="btn btn-primary">Save changes</button></div>
                    </form>
                </div>
            </section>

            @if ($alumni)
                @php $status = $alumni->reviewStatus(); @endphp
                <section class="card m1-alumni-card" aria-labelledby="alumni-title">
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <h2 id="alumni-title" class="h3 mb-0">Alumni ID</h2>
                            <x-status-badge :type="$status === 'verified' ? 'confirmed' : ($status === 'rejected' ? 'danger' : 'pending')" :label="ucfirst($status)" />
                        </div>
                        <p class="font-monospace fs-2 mb-1">{{ $alumni->alumni_id }}</p>
                        <p class="small mb-3">{{ $alumni->former_programme }} · graduated {{ $alumni->graduation_year }}</p>

                        @if ($status === 'pending')
                            <p class="small text-body-secondary mb-0">Your Alumni ID is waiting for Sports Office review.</p>
                        @elseif ($status === 'verified')
                            <p class="small text-body-secondary mb-0">Verified {{ $alumni->verified_at?->format('d M Y') }} by {{ $alumni->verifier?->user?->name ?? 'Sports Office' }}.</p>
                        @else
                            <div class="alert alert-warning mb-4" role="status"><strong>Review reason:</strong> {{ $alumni->review_reason ?: 'Please contact the Sports Office.' }}</div>
                            <h3 class="h4 mb-3">Resubmit Alumni ID</h3>
                            <form action="{{ route('member.profile.alumni.resubmit') }}" method="post" class="row g-3">
                                @csrf
                                <div class="col-md-6">
                                    <label for="alumni-id" class="form-label">Alumni ID</label>
                                    <input type="text" id="alumni-id" name="alumni_id" class="form-control @error('alumni_id') is-invalid @enderror" value="{{ old('alumni_id', $alumni->alumni_id) }}" placeholder="A19-04432" maxlength="32" required>
                                    @error('alumni_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="graduation-year" class="form-label">Graduation year</label>
                                    <input type="number" id="graduation-year" name="graduation_year" class="form-control @error('graduation_year') is-invalid @enderror" value="{{ old('graduation_year', $alumni->graduation_year) }}" min="1950" max="{{ now()->year }}" required>
                                    @error('graduation_year') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12">
                                    <label for="former-programme" class="form-label">Former programme</label>
                                    <input type="text" id="former-programme" name="former_programme" class="form-control @error('former_programme') is-invalid @enderror" value="{{ old('former_programme', $alumni->former_programme) }}" maxlength="150" required>
                                    @error('former_programme') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12"><button type="submit" class="btn btn-primary">Submit for review</button></div>
                            </form>
                        @endif
                    </div>
                </section>
            @else
                <section class="card" aria-labelledby="membership-title">
                    <div class="card-body">
                        <h2 id="membership-title" class="h3 mb-3">Membership details</h2>
                        <p class="mb-3"><x-status-badge :type="$role" /></p>
                        @if ($member->studentProfile)
                            <p class="mb-1">Student ID: <span class="font-monospace">{{ $member->studentProfile->student_id }}</span></p>
                            <p class="text-body-secondary mb-0">{{ $member->studentProfile->programme }}</p>
                        @elseif ($member->staffProfile)
                            <p class="mb-1">Staff ID: <span class="font-monospace">{{ $member->staffProfile->staff_id }}</span></p>
                            <p class="text-body-secondary mb-0">{{ $member->staffProfile->department }}</p>
                        @else
                            <p class="text-body-secondary mb-0">Your public member account is active.</p>
                        @endif
                    </div>
                </section>
            @endif
        </div>

        <div class="col-xl-5 card-stack">
            <section class="card" aria-labelledby="next-booking-title">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-calendar-event text-primary" aria-hidden="true"></i>
                        <h2 id="next-booking-title" class="h3 mb-0">Next booking</h2>
                    </div>
                    @if ($nextBooking)
                        <p class="fs-4 fw-semibold mb-1">{{ $nextBooking->unit?->facility?->name ?? 'Facility' }} · {{ $nextBooking->unit?->name ?? 'Unit' }}</p>
                        <p class="text-body-secondary mb-0">{{ $nextBooking->starts_at->format('D, d M Y') }} · {{ $nextBooking->starts_at->format('H:i') }}–{{ $nextBooking->ends_at->format('H:i') }}</p>
                    @else
                        <p class="text-body-secondary mb-0">No upcoming confirmed bookings yet.</p>
                    @endif
                </div>
            </section>

            <section class="card" aria-labelledby="account-title">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-shield-check text-primary" aria-hidden="true"></i>
                        <h2 id="account-title" class="h3 mb-0">Account security</h2>
                    </div>
                    <dl class="mb-0">
                        <div class="money-row py-3 border-bottom"><dt class="fw-normal text-body-secondary">Account</dt><dd class="mb-0"><x-status-badge type="confirmed" label="Active" /></dd></div>
                        <div class="money-row py-3"><dt class="fw-normal text-body-secondary">Email</dt><dd class="mb-0"><x-status-badge type="confirmed" label="Verified" /></dd></div>
                    </dl>
                </div>
            </section>

            <section class="card" aria-labelledby="password-title">
                <div class="card-body">
                    <details @if ($errors->has('current_password') || $errors->has('password') || $errors->has('password_confirmation')) open @endif>
                        <summary id="password-title" style="cursor: pointer"><h2 class="h3 d-inline">Change password</h2></summary>
                        <p class="small text-body-secondary mt-3 mb-4">You will sign in again after changing your password.</p>
                        <form action="{{ route('member.profile.password.update') }}" method="post" class="row g-3">
                        @csrf
                        @method('PATCH')
                        <div class="col-12">
                            <label for="current-password" class="form-label">Current password</label>
                            <input type="password" id="current-password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password" @error('current_password') aria-invalid="true" aria-describedby="current-password-error" @enderror required>
                            @error('current_password') <div id="current-password-error" class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="new-password" class="form-label">New password</label>
                            <input type="password" id="new-password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" aria-describedby="profile-password-requirements @error('password') new-password-error @enderror" @error('password') aria-invalid="true" @enderror minlength="8" maxlength="64" pattern=".*[A-Z].*" required>
                            @error('password') <div id="new-password-error" class="invalid-feedback">{{ $message }}</div> @enderror
                            <x-password-requirements id="profile-password-requirements" input="new-password" />
                        </div>
                        <div class="col-12">
                            <label for="confirm-password" class="form-label">Confirm new password</label>
                            <input type="password" id="confirm-password" name="password_confirmation" class="form-control @error('password_confirmation') is-invalid @enderror" autocomplete="new-password" @error('password_confirmation') aria-invalid="true" aria-describedby="confirm-password-error" @enderror minlength="8" maxlength="64" required>
                            @error('password_confirmation') <div id="confirm-password-error" class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12"><button type="submit" class="btn btn-primary">Change password</button></div>
                        </form>
                    </details>
                </div>
            </section>

            <section class="card" aria-labelledby="appearance-title">
                <div class="card-body">
                    <details>
                    <summary id="appearance-title" style="cursor: pointer"><h2 class="h3 d-inline">Appearance</h2></summary>
                    <div class="mt-3">
                    <p class="small text-body-secondary mb-3">System follows your device setting.</p>
                    <fieldset>
                        <legend class="visually-hidden">Theme</legend>
                        <div class="d-flex gap-2">
                            @foreach (['system' => 'System', 'light' => 'Light', 'dark' => 'Dark'] as $value => $label)
                                <input type="radio" class="btn-check" name="theme" id="theme-{{ $value }}" value="{{ $value }}" data-theme-choice @checked($loop->first)>
                                <label class="btn btn-secondary m3-pick flex-fill" for="theme-{{ $value }}">{{ $label }}</label>
                            @endforeach
                        </div>
                    </fieldset>
                    </div>
                    </details>
                </div>
            </section>
        </div>
    </div>
@endsection
