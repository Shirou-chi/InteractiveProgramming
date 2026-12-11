{{-- Author: TAR UMT FBS team (M1-M4) --}}
@extends('layouts.guest')

@section('title', "Can't open this page")

@php
    $reason = $exception->getMessage();
    if ($reason === '' || $reason === 'This action is unauthorized.') {
        $reason = "Your account doesn't have access to this page.";
    }

    $user = auth()->user();
    if ($user?->can('access-admin')) {
        $homeUrl = route('admin-home');
    } elseif ($user?->can('access-member')) {
        $homeUrl = route('home');
    } else {
        $homeUrl = route('landing');
    }
@endphp

@section('content')
    <h1 class="mb-3">You can't open this page</h1>
    <p class="text-body-secondary mb-4">{{ $reason }}</p>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ $homeUrl }}" class="btn btn-primary">Home</a>
        @auth
            <form action="{{ route('logout') }}" method="post">
                @csrf
                <button type="submit" class="btn btn-secondary">Sign out</button>
            </form>
        @endauth
    </div>
@endsection
