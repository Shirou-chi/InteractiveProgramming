{{-- Author: TAR UMT FBS team (M1-M4) --}}
@extends('layouts.guest')

@section('title', 'Too many tries')

@php
    $retryAfter = $exception->getHeaders()['Retry-After'] ?? null;
    $minutes = is_numeric($retryAfter) ? max(1, (int) ceil($retryAfter / 60)) : null;
@endphp

@section('content')
    <h1 class="mb-3">Too many tries</h1>
    <p class="text-body-secondary mb-4">
        Wait a few minutes, then try again.
        @if ($minutes)
            You can try again in about {{ $minutes }} {{ Str::plural('minute', $minutes) }}.
        @endif
    </p>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('login') }}" class="btn btn-primary">Sign in</a>
        <a href="{{ route('landing') }}" class="btn btn-secondary">Home</a>
    </div>
@endsection
