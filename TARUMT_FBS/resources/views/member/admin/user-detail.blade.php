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
    <x-page-header number="01" overline="Users / Daniel Wong" :title="$user['name']">
        <p class="text-body-secondary w-100 mb-0">{{ $user['meta'] }}</p>
        <button type="button" class="btn btn-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#role-modal">Change role</button>
        <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#suspend-modal">Suspend account</button>
    </x-page-header>

    <div class="row gx-4 gx-md-5 gy-5">
        {{-- 02 Alumni ID check --}}
        <section class="col-lg-8" aria-label="Alumni ID check">
            <x-section-heading number="02" overline="Alumni ID check" class="mb-4" />
            <dl class="mb-4">
                @foreach ($alumniCheck as $row)
                    <div class="py-3 border-bottom">
                        <dt class="overline fw-medium mb-1">{{ $row['label'] }}</dt>
                        <dd class="mb-0 {{ $row['big'] ? 'font-heading fs-2 fw-medium' : '' }}">{{ $row['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
            {{-- Prototype: both buttons go back to the users list --}}
            <form class="d-flex flex-wrap gap-2" action="{{ route('member.admin.users') }}" method="get">
                <button type="submit" class="btn btn-primary">Approve Alumni ID</button>
                <button type="submit" class="btn btn-secondary">Reject · ask to resubmit</button>
            </form>
        </section>

        {{-- 03 Account --}}
        <section class="col-lg-4" aria-label="Account">
            <x-section-heading number="03" overline="Account" class="mb-3" />
            <dl class="mb-0">
                <div class="d-flex justify-content-between align-items-center py-4 border-bottom">
                    <dt class="fw-normal text-body-secondary">Role</dt>
                    <dd class="mb-0"><x-status-badge type="alumni" /></dd>
                </div>
                <div class="d-flex justify-content-between align-items-center py-4 border-bottom">
                    <dt class="fw-normal text-body-secondary">Status</dt>
                    <dd class="mb-0"><x-status-badge type="confirmed" label="Active" /></dd>
                </div>
                <div class="d-flex justify-content-between align-items-center py-4 border-bottom">
                    <dt class="fw-normal text-body-secondary">Family members</dt>
                    <dd class="mb-0">3</dd>
                </div>
            </dl>
        </section>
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
                    <div class="mb-3">
                        <label for="new-role" class="form-label">New role</label>
                        <select id="new-role" class="form-select">
                            @foreach ($roles as $role)
                                <option @selected($role === 'Staff')>{{ $role }}</option>
                            @endforeach
                        </select>
                    </div>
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
        var roleSelect = document.getElementById('new-role');
        roleSelect.addEventListener('change', function () {
            document.getElementById('role-submit').textContent = 'Change to ' + roleSelect.value;
            document.getElementById('staff-warning').classList.toggle('d-none', roleSelect.value !== 'Staff');
        });
    </script>
@endpush
