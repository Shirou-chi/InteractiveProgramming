{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
@extends('layouts.admin')

@section('title', 'Admins')

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Admins</h1>
        <p class="text-body-secondary mb-0">Create facility admin accounts. Every active facility admin can manage all facilities. Account changes are recorded in the <a href="{{ route('member.admin.audit-log') }}">audit log</a>.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success mb-4" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->createAdmin->any())
        <div class="alert alert-danger mb-4" role="alert">Check the new admin details below.</div>
    @endif
    @if ($errors->editAdmin->any())
        <div class="alert alert-danger mb-4" role="alert">Check the admin name and email below.</div>
    @endif
    @if ($errors->resetPassword->any())
        <div class="alert alert-danger mb-4" role="alert">Check the new password below.</div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-xl-4">
            <section class="card" aria-labelledby="create-admin-title">
                <div class="card-body">
                    <h2 id="create-admin-title" class="h3 mb-2">Add facility admin</h2>
                    <p class="small text-body-secondary mb-4">Set a temporary password. We will email it to the new admin, who must change it when they first sign in.</p>
                    <form action="{{ route('member.admin.admins.store') }}" method="post" class="row g-3">
                        @csrf
                        <div class="col-12">
                            <label for="admin-name" class="form-label">Full name</label>
                            <input id="admin-name" name="name" type="text" class="form-control @error('name', 'createAdmin') is-invalid @enderror" value="{{ $errors->createAdmin->any() ? old('name') : '' }}" maxlength="150" autocomplete="off" @error('name', 'createAdmin') aria-invalid="true" aria-describedby="admin-name-error" @enderror required>
                            @error('name', 'createAdmin') <div id="admin-name-error" class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="admin-email" class="form-label">Email</label>
                            <input id="admin-email" name="email" type="email" class="form-control @error('email', 'createAdmin') is-invalid @enderror" value="{{ $errors->createAdmin->any() ? old('email') : '' }}" maxlength="254" autocomplete="off" @error('email', 'createAdmin') aria-invalid="true" aria-describedby="admin-email-error" @enderror required>
                            @error('email', 'createAdmin') <div id="admin-email-error" class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="admin-password" class="form-label">Temporary password</label>
                            <input id="admin-password" name="password" type="password" class="form-control @error('password', 'createAdmin') is-invalid @enderror" minlength="8" maxlength="64" pattern=".*[A-Z].*" autocomplete="new-password" aria-describedby="admin-password-requirements @error('password', 'createAdmin') admin-password-error @enderror" @error('password', 'createAdmin') aria-invalid="true" @enderror required>
                            @error('password', 'createAdmin') <div id="admin-password-error" class="invalid-feedback">{{ $message }}</div> @enderror
                            <x-password-requirements id="admin-password-requirements" input="admin-password" />
                        </div>
                        <div class="col-12">
                            <label for="admin-password-confirmation" class="form-label">Confirm temporary password</label>
                            <input id="admin-password-confirmation" name="password_confirmation" type="password" class="form-control @error('password_confirmation', 'createAdmin') is-invalid @enderror" minlength="8" maxlength="64" autocomplete="new-password" @error('password_confirmation', 'createAdmin') aria-invalid="true" aria-describedby="admin-password-confirmation-error" @enderror required>
                            @error('password_confirmation', 'createAdmin') <div id="admin-password-confirmation-error" class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12"><button type="submit" class="btn btn-primary">Create admin</button></div>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-xl-8 card-stack">
            <h2 class="h3 mb-0">Facility admins <span class="small text-body-secondary">({{ $admins->total() }})</span></h2>
            @forelse ($admins as $admin)
                @php $editing = (string) old('editing_admin') === (string) $admin->user_id; @endphp
                <section class="card" aria-labelledby="admin-{{ $admin->user_id }}-title">
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
                            <div>
                                <h3 id="admin-{{ $admin->user_id }}-title" class="h4 mb-1">{{ $admin->user->name }}</h3>
                                <p class="text-body-secondary small mb-0">{{ $admin->user->email }}</p>
                            </div>
                            <x-status-badge :type="$admin->revoked_at ? 'danger' : 'confirmed'" :label="$admin->revoked_at ? 'Revoked' : 'Active'" />
                        </div>
                        <p class="small text-body-secondary mb-3">{{ $admin->revoked_at ? 'No access while revoked.' : 'Access to all facilities.' }}</p>
                        <details class="mb-3" @if ($editing && $errors->editAdmin->any()) open @endif>
                            <summary class="small">Edit name and email</summary>
                            <form action="{{ route('member.admin.admins.update', $admin) }}" method="post" class="row g-3 mt-1">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="editing_admin" value="{{ $admin->user_id }}">
                                <div class="col-md-6">
                                    <label for="admin-{{ $admin->user_id }}-name" class="form-label">Full name</label>
                                    <input id="admin-{{ $admin->user_id }}-name" name="name" type="text" class="form-control @if ($editing && $errors->editAdmin->has('name')) is-invalid @endif" value="{{ $editing ? old('name', $admin->user->name) : $admin->user->name }}" maxlength="150" autocomplete="off" @if ($editing && $errors->editAdmin->has('name')) aria-invalid="true" aria-describedby="admin-{{ $admin->user_id }}-name-error" @endif required>
                                    @if ($editing && $errors->editAdmin->has('name'))
                                        <div id="admin-{{ $admin->user_id }}-name-error" class="invalid-feedback">{{ $errors->editAdmin->first('name') }}</div>
                                    @endif
                                </div>
                                <div class="col-md-6">
                                    <label for="admin-{{ $admin->user_id }}-email" class="form-label">Email</label>
                                    <input id="admin-{{ $admin->user_id }}-email" name="email" type="email" class="form-control @if ($editing && $errors->editAdmin->has('email')) is-invalid @endif" value="{{ $editing ? old('email', $admin->user->email) : $admin->user->email }}" maxlength="254" autocomplete="off" @if ($editing && $errors->editAdmin->has('email')) aria-invalid="true" aria-describedby="admin-{{ $admin->user_id }}-email-error" @endif required>
                                    @if ($editing && $errors->editAdmin->has('email'))
                                        <div id="admin-{{ $admin->user_id }}-email-error" class="invalid-feedback">{{ $errors->editAdmin->first('email') }}</div>
                                    @endif
                                </div>
                                <div class="col-md-6">
                                    <label for="admin-{{ $admin->user_id }}-email-confirmation" class="form-label">Confirm new email</label>
                                    <input id="admin-{{ $admin->user_id }}-email-confirmation" name="email_confirmation" type="email" class="form-control" maxlength="254" autocomplete="off" aria-describedby="admin-{{ $admin->user_id }}-email-hint">
                                </div>
                                <div class="col-12"><p id="admin-{{ $admin->user_id }}-email-hint" class="small text-body-secondary mb-0">Only needed when you change the email. We send a notice to the old address, and the new address is used for the next sign in.</p></div>
                                <div class="col-12"><button type="submit" class="btn btn-secondary btn-sm">Save details</button></div>
                            </form>
                        </details>
                        <details class="mt-3" @if ($errors->resetPassword->any() && (string) old('editing_admin') === (string) $admin->user_id) open @endif>
                            <summary class="small">Reset this admin's password</summary>
                            <p class="small text-body-secondary mt-2 mb-0">They must change the temporary password after signing in.</p>
                            <form action="{{ route('member.admin.admins.password.update', $admin) }}" method="post" class="row g-3 mt-1">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="editing_admin" value="{{ $admin->user_id }}">
                                <div class="col-md-6">
                                    <label for="admin-{{ $admin->user_id }}-password" class="form-label">New password</label>
                                    <input id="admin-{{ $admin->user_id }}-password" name="password" type="password" class="form-control @if ($editing && $errors->resetPassword->has('password')) is-invalid @endif" minlength="8" maxlength="64" pattern=".*[A-Z].*" autocomplete="new-password" aria-describedby="admin-{{ $admin->user_id }}-password-requirements @if ($editing && $errors->resetPassword->has('password')) admin-{{ $admin->user_id }}-password-error @endif" @if ($editing && $errors->resetPassword->has('password')) aria-invalid="true" @endif required>
                                    @if ($editing && $errors->resetPassword->has('password'))
                                        <div id="admin-{{ $admin->user_id }}-password-error" class="invalid-feedback">{{ $errors->resetPassword->first('password') }}</div>
                                    @endif
                                    <x-password-requirements :id="'admin-'.$admin->user_id.'-password-requirements'" :input="'admin-'.$admin->user_id.'-password'" />
                                </div>
                                <div class="col-md-6">
                                    <label for="admin-{{ $admin->user_id }}-password-confirmation" class="form-label">Confirm new password</label>
                                    <input id="admin-{{ $admin->user_id }}-password-confirmation" name="password_confirmation" type="password" class="form-control @if ($editing && $errors->resetPassword->has('password_confirmation')) is-invalid @endif" minlength="8" maxlength="64" autocomplete="new-password" @if ($editing && $errors->resetPassword->has('password_confirmation')) aria-invalid="true" aria-describedby="admin-{{ $admin->user_id }}-password-confirmation-error" @endif required>
                                    @if ($editing && $errors->resetPassword->has('password_confirmation'))
                                        <div id="admin-{{ $admin->user_id }}-password-confirmation-error" class="invalid-feedback">{{ $errors->resetPassword->first('password_confirmation') }}</div>
                                    @endif
                                </div>
                                <div class="col-12"><button type="submit" class="btn btn-secondary btn-sm">Save new password</button></div>
                            </form>
                        </details>
                        @if ($admin->revoked_at)
                            <form action="{{ route('member.admin.admins.restore', $admin) }}" method="post" class="mt-3">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-sm">Restore access</button>
                            </form>
                        @endif
                        @unless ($admin->revoked_at)
                            <form action="{{ route('member.admin.admins.revoke', $admin) }}" method="post" class="mt-3" onsubmit="return confirm(@js('Revoke access for '.$admin->user->name."? They lose admin access right away and can't sign in until you restore it."))">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-sm">Revoke access</button>
                            </form>
                        @endunless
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
