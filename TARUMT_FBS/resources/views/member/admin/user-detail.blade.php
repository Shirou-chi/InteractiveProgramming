@extends('layouts.admin')

@section('title', $user->name)

@section('content')
    @php $alumni = $user->member->alumniProfile; @endphp
    <header class="mb-4 mb-md-5">
        <a href="{{ route('member.admin.users') }}" class="d-inline-block small text-body-secondary mb-2"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Users</a>
        <h1 class="mb-2">{{ $user->name }}</h1>
        <p class="text-body-secondary mb-0">{{ $user->email }} · {{ $user->member->member_no }} · joined {{ $user->member->joined_at?->format('d M Y') ?? 'unknown' }}</p>
    </header>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-xl-7 card-stack">
            <section class="card" aria-labelledby="details-title">
                <div class="card-body">
                    <h2 id="details-title" class="h3 mb-2">Member details</h2>
                    <dl class="mb-0">
                        <div class="money-row py-3 border-bottom"><dt class="fw-normal text-body-secondary">Member number</dt><dd class="mb-0 font-monospace">{{ $user->member->member_no }}</dd></div>
                        <div class="money-row py-3 border-bottom"><dt class="fw-normal text-body-secondary">Phone</dt><dd class="mb-0">{{ $user->member->phone_number ?: '—' }}</dd></div>
                        <div class="money-row py-3 border-bottom"><dt class="fw-normal text-body-secondary">Bookings</dt><dd class="mb-0">{{ $user->member->bookings_count }}</dd></div>
                        <div class="money-row py-3 border-bottom"><dt class="fw-normal text-body-secondary">No-shows</dt><dd class="mb-0">{{ $user->member->no_shows_count }}</dd></div>
                        @if ($user->member->studentProfile)
                            <div class="money-row py-3 border-bottom"><dt class="fw-normal text-body-secondary">Student ID</dt><dd class="mb-0">{{ $user->member->studentProfile->student_id }}</dd></div>
                            <div class="money-row py-3"><dt class="fw-normal text-body-secondary">Programme</dt><dd class="mb-0">{{ $user->member->studentProfile->programme }}</dd></div>
                        @elseif ($user->member->staffProfile)
                            <div class="money-row py-3 border-bottom"><dt class="fw-normal text-body-secondary">Staff ID</dt><dd class="mb-0">{{ $user->member->staffProfile->staff_id }}</dd></div>
                            <div class="money-row py-3"><dt class="fw-normal text-body-secondary">Department</dt><dd class="mb-0">{{ $user->member->staffProfile->department }}</dd></div>
                        @elseif ($alumni)
                            <div class="money-row py-3 border-bottom"><dt class="fw-normal text-body-secondary">Alumni ID</dt><dd class="mb-0">{{ $alumni->alumni_id }}</dd></div>
                            <div class="money-row py-3 border-bottom"><dt class="fw-normal text-body-secondary">Programme</dt><dd class="mb-0">{{ $alumni->former_programme }}</dd></div>
                            <div class="money-row py-3 border-bottom"><dt class="fw-normal text-body-secondary">Graduation year</dt><dd class="mb-0">{{ $alumni->graduation_year }}</dd></div>
                            <div class="money-row py-3"><dt class="fw-normal text-body-secondary">Alumni ID status</dt><dd class="mb-0"><x-status-badge :type="$alumni->reviewStatus() === 'verified' ? 'confirmed' : ($alumni->reviewStatus() === 'rejected' ? 'danger' : 'pending')" :label="ucfirst($alumni->reviewStatus())" /></dd></div>
                        @endif
                    </dl>
                </div>
            </section>
        </div>

        <div class="col-xl-5 card-stack">
            @if ($alumni)
                <section class="card" aria-labelledby="alumni-review-title">
                    <div class="card-body">
                        <h2 id="alumni-review-title" class="h3 mb-2">Alumni ID review</h2>
                        @if ($alumni->reviewStatus() === 'pending')
                            <p class="small text-body-secondary">Check the submitted Alumni ID, programme and graduation year against campus records before deciding. No document was uploaded during registration.</p>
                            <form action="{{ route('member.admin.alumni.approve', $user) }}" method="post">
                                @csrf
                                <label for="alumni-review-reason" class="form-label">Reason (saved in audit log)</label>
                                <div class="mb-3">
                                    <textarea id="alumni-review-reason" name="reason" class="form-control @error('reason') is-invalid @enderror" rows="3" minlength="5" maxlength="1000" @error('reason') aria-invalid="true" aria-describedby="alumni-review-reason-error" @enderror required>{{ old('reason') }}</textarea>
                                    @error('reason')
                                        <div id="alumni-review-reason-error" class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="submit" class="btn btn-primary">Approve Alumni ID</button>
                                    <button type="submit" formaction="{{ route('member.admin.alumni.reject', $user) }}" class="btn btn-outline-danger">Reject Alumni ID</button>
                                </div>
                            </form>
                        @else
                            <p class="mb-2">{{ $alumni->reviewStatus() === 'verified' ? 'Approved' : 'Rejected' }} by {{ $alumni->reviewStatus() === 'verified' ? ($alumni->verifier?->user?->name ?? 'Unknown admin') : ($alumni->rejecter?->user?->name ?? 'Unknown admin') }} on {{ ($alumni->verified_at ?? $alumni->rejected_at)?->format('d M Y H:i') }}.</p>
                            <p class="small text-body-secondary mb-0">Reason: {{ $alumni->review_reason ?: 'No reason recorded' }}</p>
                        @endif
                    </div>
                </section>
            @endif
            <section class="card" aria-labelledby="account-title">
                <div class="card-body">
                    <h2 id="account-title" class="h3 mb-2">Account</h2>
                    <dl class="mb-0">
                        <div class="money-row py-3 border-bottom"><dt class="fw-normal text-body-secondary">Role</dt><dd class="mb-0"><x-status-badge :type="$user->member->accountType()" /></dd></div>
                        <div class="money-row py-3"><dt class="fw-normal text-body-secondary">Status</dt><dd class="mb-0"><x-status-badge :type="$user->status === 'active' ? 'confirmed' : 'danger'" :label="ucfirst($user->status)" /></dd></div>
                    </dl>
                </div>
            </section>

            @if ($user->admin?->revoked_at === null && $user->admin !== null)
                <div class="alert alert-info">This account has administrator access and cannot be suspended here.</div>
            @else
                <section class="card" aria-labelledby="account-action-title">
                    <div class="card-body">
                        <h2 id="account-action-title" class="h3 mb-2">{{ $user->status === 'suspended' ? 'Restore account' : 'Suspend account' }}</h2>
                        <p class="small text-body-secondary">{{ $user->status === 'suspended' ? 'Restoring allows this member to sign in again.' : 'Suspending blocks new sign-ins and access to protected member pages. Existing bookings are not changed.' }}</p>
                        <form action="{{ route($user->status === 'suspended' ? 'member.admin.users.restore' : 'member.admin.users.suspend', $user) }}" method="post">
                            @csrf
                            <label for="action-reason" class="form-label">Reason (saved in audit log)</label>
                            <div class="mb-3">
                                <textarea id="action-reason" name="reason" class="form-control @error('reason') is-invalid @enderror" rows="3" minlength="5" maxlength="1000" @error('reason') aria-invalid="true" aria-describedby="action-reason-error" @enderror required>{{ old('reason') }}</textarea>
                                @error('reason')
                                    <div id="action-reason-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <button type="submit" class="btn {{ $user->status === 'suspended' ? 'btn-primary' : 'btn-outline-danger' }}">{{ $user->status === 'suspended' ? 'Restore account' : 'Suspend account' }}</button>
                        </form>
                    </div>
                </section>
            @endif
        </div>
    </div>
@endsection
