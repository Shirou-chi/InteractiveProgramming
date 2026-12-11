{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
@extends('layouts.admin')

@section('title', 'Admins')

@section('content')
    <header class="mb-4">
        <h1 class="mb-2">Admin management</h1>
        <p class="text-body-secondary mb-0">Manage facility admin accounts and access to all facilities. Changes are recorded in the <a href="{{ route('member.admin.audit-log') }}">audit log</a>.</p>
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

    <div class="row g-3 mb-4" aria-label="Facility admin account summary">
        <div class="col-sm-4"><div class="card h-100"><div class="card-body"><div class="small text-body-secondary mb-1">Facility admins</div><div class="h2 mb-0">{{ $counts['total'] }}</div></div></div></div>
        <div class="col-sm-4"><div class="card h-100"><div class="card-body"><div class="small text-body-secondary mb-1">Active</div><div class="h2 mb-0">{{ $counts['active'] }}</div></div></div></div>
        <div class="col-sm-4"><div class="card h-100"><div class="card-body"><div class="small text-body-secondary mb-1">Revoked</div><div class="h2 mb-0">{{ $counts['revoked'] }}</div></div></div></div>
    </div>

    <details class="card mb-4 admin-create-toggle" @if ($errors->createAdmin->any()) open @endif>
        <summary class="card-body d-flex align-items-center justify-content-between gap-3" style="cursor: pointer;">
            <span>
                <strong id="create-admin-title" class="h4 d-block mb-1">Add facility admin</strong>
                <span class="small text-body-secondary">Create an account with a temporary password.</span>
            </span>
            <span class="btn btn-primary btn-sm"><span class="when-closed">Open form</span><span class="when-open">Close form</span></span>
        </summary>
        <div class="card-body border-top">
            <p class="small text-body-secondary mb-4">We will email the temporary password to the new admin, who must change it when they first sign in.</p>
            <div class="row"><div class="col-xl-8">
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
            </div></div>
        </div>
    </details>

    <section aria-labelledby="facility-admins-title">
        <form action="{{ route('member.admin.admins') }}" method="get" class="card mb-4" role="search" data-live-list="#admin-account-results" data-live-full-page data-live-selects>
            <div class="card-body"><div class="row g-3 align-items-end">
                <div class="col-md-6 col-lg-7">
                    <label for="facility-admin-search" class="form-label">Search by name or email</label>
                    <input id="facility-admin-search" name="q" type="search" class="form-control" value="{{ $filters['q'] }}" maxlength="100" placeholder="Enter a name or email">
                </div>
                <div class="col-md-3 col-lg-3">
                    <label for="admin-status" class="form-label">Status</label>
                    <select id="admin-status" name="status" class="form-select">
                        <option value="" @selected($filters['status'] === '')>All statuses</option>
                        <option value="active" @selected($filters['status'] === 'active')>Active</option>
                        <option value="revoked" @selected($filters['status'] === 'revoked')>Revoked</option>
                    </select>
                </div>
                <div class="col-md-3 col-lg-2 d-flex gap-2">
                    <noscript><button type="submit" class="btn btn-primary">Search</button></noscript>
                    <a href="{{ route('member.admin.admins') }}" class="btn btn-secondary" data-clear-filters @if ($filters['q'] === '' && $filters['status'] === '') hidden @endif>Clear</a>
                </div>
            </div></div>
        </form>
        <div id="admin-account-results" aria-live="polite">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3">
            <div>
                <h2 id="facility-admins-title" class="h3 mb-1">Facility admins</h2>
                <p class="small text-body-secondary mb-0">{{ $admins->total() }} {{ $admins->total() === 1 ? 'account' : 'accounts' }}{{ $filters['q'] !== '' || $filters['status'] !== '' ? ' match your filters' : '' }}</p>
            </div>
        </div>
        <div class="card-stack">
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
                        <p class="small text-body-secondary mb-2">{{ $admin->revoked_at ? 'Access revoked' : 'Access to all facilities' }} | Added {{ $admin->granted_at?->format('d M Y') ?? 'date unavailable' }}</p>
                        <details @if ($editing && ($errors->editAdmin->any() || $errors->resetPassword->any())) open @endif>
                            <summary class="small fw-semibold" style="cursor: pointer;">Manage account</summary>
                            <div class="border-top mt-3 pt-3">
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
                        </details>
                    </div>
                </section>
            @empty
                <div class="card"><div class="card-body text-body-secondary">{{ $filters['q'] !== '' || $filters['status'] !== '' ? 'No admins match your search. Try a different name, email, or status.' : 'No facility admins yet. Use Add facility admin to create one.' }}</div></div>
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
    </section>
@endsection
