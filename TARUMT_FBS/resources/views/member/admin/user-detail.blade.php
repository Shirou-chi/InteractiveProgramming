{{-- Module: M1 Member & Access | Owner: Pee Yong Qin | Screen 1.04b User detail: verify Alumni ID, change role, suspend --}}
@extends('layouts.admin')

@section('title', 'Daniel Wong')

@php
    // Dummy data (Daniel Wong, Alumni, waiting for a new Alumni ID check)
    $user = [
        'first' => 'Daniel',
        'name'  => 'Daniel Wong Kah Leong',
        'meta'  => 'daniel.wong88@gmail.com · joined 2 Feb 2025 · 42 bookings, 1 no-show',
    ];

    $alumniCheck = [
        ['label' => 'Submitted', 'value' => 'A20-11873', 'big' => true],
        ['label' => 'Programme', 'value' => 'Diploma in Information Technology, 2020', 'big' => false],
        ['label' => 'Sent', 'value' => 'Sat 21 Nov, 22:14 · graduation certificate attached', 'big' => false],
    ];

    $roles = ['Student', 'Staff', 'Alumni', 'Public'];
@endphp

@section('content')
    {{-- Page header: back link, name and the key facts in one line --}}
    <header class="mb-4 mb-md-5">
        <a href="{{ route('member.admin.users') }}" class="d-inline-block small text-body-secondary mb-2">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Users
        </a>
        <h1 class="mb-2">{{ $user['name'] }}</h1>
        <p class="text-body-secondary mb-0">{{ $user['meta'] }}</p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: the Alumni ID check with the one main action. Right: account facts and the account actions.
             card-stack on both: the shorter card grows, so both cards share a top and bottom edge. --}}
        <div class="col-xl-7 card-stack">
            <section class="card" aria-labelledby="check-title">
                <div class="card-body">
                    <h2 id="check-title" class="h3 mb-2">Alumni ID check</h2>
                    <dl class="mb-0">
                        @foreach ($alumniCheck as $row)
                            <div class="py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                                <dt class="overline mb-1">{{ $row['label'] }}</dt>
                                <dd class="mb-0 {{ $row['big'] ? 'font-monospace fs-3' : '' }}">{{ $row['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
                {{-- Prototype: both buttons go back to the users list --}}
                <form class="card-footer d-flex flex-wrap gap-2 px-4 py-3" action="{{ route('member.admin.users') }}" method="get">
                    <button type="submit" class="btn btn-primary">Approve Alumni ID</button>
                    <button type="submit" class="btn btn-secondary">Reject · ask to resubmit</button>
                </form>
            </section>
        </div>

        <div class="col-xl-5 card-stack">
            <section class="card" aria-labelledby="account-title">
                <div class="card-body">
                    <h2 id="account-title" class="h3 mb-2">Account</h2>
                    <dl class="mb-0">
                        <div class="money-row py-3 border-bottom">
                            <dt class="fw-normal text-body-secondary">Role</dt>
                            <dd class="mb-0"><x-status-badge type="alumni" /></dd>
                        </div>
                        <div class="money-row py-3 border-bottom">
                            <dt class="fw-normal text-body-secondary">Status</dt>
                            <dd class="mb-0"><x-status-badge type="confirmed" label="Active" /></dd>
                        </div>
                        <div class="money-row py-3">
                            <dt class="fw-normal text-body-secondary">Family members</dt>
                            <dd class="mb-0">3</dd>
                        </div>
                    </dl>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#role-modal">Change role</button>
                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#suspend-modal">Suspend account</button>
                </div>
            </section>
        </div>
    </div>

    {{-- Change role modal --}}
    <div class="modal fade" id="role-modal" tabindex="-1" aria-labelledby="role-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            {{-- Prototype: saving goes back to the users list. Add method="post", @csrf and name="" when the backend exists. --}}
            <form class="modal-content" action="{{ route('member.admin.users') }}" method="get">
                <div class="modal-header px-4">
                    <h2 class="modal-title fs-3" id="role-modal-title">Change role · Daniel Wong</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="small text-body-secondary">Takes effect at once and changes prices on new bookings. Existing bookings keep their price.</p>
                    <x-dropdown label="New role" name="role" id="new-role" :options="$roles" selected="Staff" class="mb-3" />
                    <div class="mb-3">
                        <label for="role-reason" class="form-label">Reason (saved to audit log)</label>
                        <input type="text" id="role-reason" class="form-control" value="Joined TAR UMT as lecturer, staff ID 20611" aria-describedby="role-reason-help" required>
                        <div id="role-reason-help" class="form-text">Required</div>
                    </div>
                    {{-- Shown only when "Staff" is picked --}}
                    <div id="staff-warning">
                        <div class="alert alert-warning d-flex gap-3 mb-0">
                            <i class="bi bi-exclamation-triangle fs-5" aria-hidden="true"></i>
                            <div>
                                <div class="fw-semibold">Staff email not linked yet</div>
                                <span class="small text-body">Ask {{ $user['first'] }} to verify a @tarc.edu.my email first.</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-body px-4 rounded-bottom-4">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="role-submit">Change to Staff</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Suspend modal --}}
    <div class="modal fade" id="suspend-modal" tabindex="-1" aria-labelledby="suspend-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" action="{{ route('member.admin.users') }}" method="get">
                <div class="modal-header px-4">
                    <h2 class="modal-title fs-3" id="suspend-modal-title">Suspend · Daniel Wong</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="small text-body-secondary">{{ $user['first'] }} can't sign in or book until you lift it. Upcoming bookings are cancelled and refunded.</p>
                    <label for="suspend-reason" class="form-label">Reason (saved to audit log)</label>
                    <input type="text" id="suspend-reason" class="form-control" required>
                </div>
                <div class="modal-footer bg-body px-4 rounded-bottom-4">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Suspend account</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Change role: update the button text and show the warning only for Staff
        // (the role picker is the x-dropdown component: each item is a button with the role in data-value)
        document.querySelectorAll('#role-modal .dropdown-item').forEach(function (item) {
            item.addEventListener('click', function () {
                var role = item.dataset.value;
                document.getElementById('role-submit').textContent = 'Change to ' + role;
                document.getElementById('staff-warning').classList.toggle('d-none', role !== 'Staff');
            });
        });
    </script>
@endpush
