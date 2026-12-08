@extends('layouts.admin')

@section('title', 'Admins')

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Admins</h1>
        <p class="text-body-secondary mb-0">Create facility admin accounts and choose which facilities each account manages. Changes are recorded in the <a href="{{ route('member.admin.audit-log') }}">audit log</a>.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success mb-4" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->createAdmin->any())
        <div class="alert alert-danger mb-4" role="alert">Check the new admin details below.</div>
    @endif
    @if ($errors->assignment->any())
        <div class="alert alert-danger mb-4" role="alert">{{ $errors->assignment->first() }}</div>
    @endif
    @if ($errors->resetPassword->any())
        <div class="alert alert-danger mb-4" role="alert">Check the new password below.</div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-xl-4">
            <section class="card" aria-labelledby="create-admin-title">
                <div class="card-body">
                    <h2 id="create-admin-title" class="h3 mb-2">Add facility admin</h2>
                    <p class="small text-body-secondary mb-4">Set an initial password and give it to the new admin securely. Use an inbox they can access if email verification or 2FA is added later.</p>
                    <form action="{{ route('member.admin.admins.store') }}" method="post" class="row g-3">
                        @csrf
                        <div class="col-12">
                            <label for="admin-name" class="form-label">Full name</label>
                            <input id="admin-name" name="name" type="text" class="form-control @error('name', 'createAdmin') is-invalid @enderror" value="{{ old('name') }}" maxlength="150" autocomplete="off" required>
                            @error('name', 'createAdmin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="admin-email" class="form-label">Email</label>
                            <input id="admin-email" name="email" type="email" class="form-control @error('email', 'createAdmin') is-invalid @enderror" value="{{ old('email') }}" maxlength="254" autocomplete="off" required>
                            @error('email', 'createAdmin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="admin-password" class="form-label">Initial password</label>
                            <input id="admin-password" name="password" type="password" class="form-control @error('password', 'createAdmin') is-invalid @enderror" minlength="8" maxlength="25" pattern=".*[A-Z].*" autocomplete="new-password" aria-describedby="admin-password-requirements" required>
                            @error('password', 'createAdmin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <x-password-requirements id="admin-password-requirements" input="admin-password" />
                        </div>
                        <div class="col-12">
                            <label for="admin-password-confirmation" class="form-label">Confirm initial password</label>
                            <input id="admin-password-confirmation" name="password_confirmation" type="password" class="form-control" minlength="8" maxlength="25" autocomplete="new-password" required>
                        </div>
                        <fieldset class="col-12">
                            <legend class="form-label fs-6">Facilities</legend>
                            @forelse ($facilities as $facility)
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="facility_ids[]" value="{{ $facility->id }}" id="create-facility-{{ $facility->id }}" @checked($errors->createAdmin->any() && in_array($facility->id, array_map('intval', (array) old('facility_ids', [])), true))>
                                    <label class="form-check-label" for="create-facility-{{ $facility->id }}">{{ $facility->name }} <span class="small text-body-secondary">· {{ $facility->building }}</span></label>
                                </div>
                            @empty
                                <p class="small text-body-secondary mb-0">Add a facility before creating a facility admin.</p>
                            @endforelse
                            @error('facility_ids', 'createAdmin') <p class="text-danger small mt-2 mb-0">{{ $message }}</p> @enderror
                        </fieldset>
                        <div class="col-12"><button type="submit" class="btn btn-primary" @disabled($facilities->isEmpty())>Create admin</button></div>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-xl-8 card-stack">
            <h2 class="h3 mb-0">Facility admins <span class="small text-body-secondary">({{ $admins->total() }})</span></h2>
            @forelse ($admins as $admin)
                @php
                    $selectedIds = (string) old('editing_admin') === (string) $admin->user_id
                        ? array_map('intval', (array) old('facility_ids', []))
                        : $admin->facilities->pluck('id')->all();
                @endphp
                <section class="card" aria-labelledby="admin-{{ $admin->user_id }}-title">
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
                            <div>
                                <h3 id="admin-{{ $admin->user_id }}-title" class="h4 mb-1">{{ $admin->user->name }}</h3>
                                <p class="text-body-secondary small mb-0">{{ $admin->user->email }}</p>
                            </div>
                            <x-status-badge :type="$admin->revoked_at ? 'danger' : 'confirmed'" :label="$admin->revoked_at ? 'Revoked' : 'Active'" />
                        </div>
                        <p class="small text-body-secondary mb-3">Assigned {{ $admin->facilities->count() }} {{ \Illuminate\Support\Str::plural('facility', $admin->facilities->count()) }}.</p>
                        <form action="{{ $admin->revoked_at ? route('member.admin.admins.restore', $admin) : route('member.admin.admins.facilities.update', $admin) }}" method="post">
                            @csrf
                            @if (! $admin->revoked_at) @method('PUT') @endif
                            <input type="hidden" name="editing_admin" value="{{ $admin->user_id }}">
                            <fieldset class="mb-3">
                                <legend class="form-label fs-6">Managed facilities</legend>
                                <div class="row row-cols-1 row-cols-md-2 g-2">
                                    @foreach ($facilities as $facility)
                                        <div class="col"><div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="facility_ids[]" value="{{ $facility->id }}" id="admin-{{ $admin->user_id }}-facility-{{ $facility->id }}" @checked(in_array($facility->id, $selectedIds, true))>
                                            <label class="form-check-label" for="admin-{{ $admin->user_id }}-facility-{{ $facility->id }}">{{ $facility->name }} <span class="small text-body-secondary">· {{ $facility->building }}</span></label>
                                        </div></div>
                                    @endforeach
                                </div>
                            </fieldset>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-primary btn-sm" @disabled($facilities->isEmpty())>{{ $admin->revoked_at ? 'Restore access' : 'Save facilities' }}</button>
                            </div>
                        </form>
                        @unless ($admin->revoked_at)
                            <form action="{{ route('member.admin.admins.revoke', $admin) }}" method="post" class="mt-3" onsubmit="return confirm('Revoke this facility admin account?')">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-sm">Revoke access</button>
                            </form>
                        @endunless
                        <details class="mt-3" @if ($errors->resetPassword->any() && (string) old('editing_admin') === (string) $admin->user_id) open @endif>
                            <summary class="small">Reset this admin's password</summary>
                            <form action="{{ route('member.admin.admins.password.update', $admin) }}" method="post" class="row g-3 mt-1">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="editing_admin" value="{{ $admin->user_id }}">
                                <div class="col-md-6">
                                    <label for="admin-{{ $admin->user_id }}-password" class="form-label">New password</label>
                                    <input id="admin-{{ $admin->user_id }}-password" name="password" type="password" class="form-control @if ($errors->resetPassword->any() && (string) old('editing_admin') === (string) $admin->user_id) is-invalid @endif" minlength="8" maxlength="25" pattern=".*[A-Z].*" autocomplete="new-password" aria-describedby="admin-{{ $admin->user_id }}-password-requirements" required>
                                    @if ($errors->resetPassword->any() && (string) old('editing_admin') === (string) $admin->user_id)
                                        <div class="invalid-feedback">{{ $errors->resetPassword->first('password') }}</div>
                                    @endif
                                    <x-password-requirements :id="'admin-'.$admin->user_id.'-password-requirements'" :input="'admin-'.$admin->user_id.'-password'" />
                                </div>
                                <div class="col-md-6">
                                    <label for="admin-{{ $admin->user_id }}-password-confirmation" class="form-label">Confirm new password</label>
                                    <input id="admin-{{ $admin->user_id }}-password-confirmation" name="password_confirmation" type="password" class="form-control" minlength="8" maxlength="25" autocomplete="new-password" required>
                                </div>
                                <div class="col-12"><button type="submit" class="btn btn-secondary btn-sm">Save new password</button></div>
                            </form>
                        </details>
                    </div>
                </section>
            @empty
                <div class="card"><div class="card-body text-body-secondary">No facility admins yet. Add one using the form.</div></div>
            @endforelse

            @if ($admins->hasPages())
                <nav class="d-flex align-items-center gap-2" aria-label="Admins pages">
                    <span class="small text-body-secondary me-auto">{{ $admins->firstItem() }}–{{ $admins->lastItem() }} of {{ $admins->total() }}</span>
                    @if ($admins->onFirstPage()) <span class="btn btn-secondary btn-sm disabled">Previous</span>
                    @else <a href="{{ $admins->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a> @endif
                    @if ($admins->hasMorePages()) <a href="{{ $admins->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
                    @else <span class="btn btn-secondary btn-sm disabled">Next</span> @endif
                </nav>
            @endif
        </div>
    </div>
@endsection
