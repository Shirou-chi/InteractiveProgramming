{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
@extends('layouts.member')

@section('title', 'Your share')

@php
    $booking = $payment->booking;
    $booker = $booking->member->user->name;
    $shares = $payment->shares->where('status', '!=', 'expired');
    $paidShares = $shares->where('status', 'paid');
    $paidAmount = $paidShares->sum('amount');
    $percent = (int) round($paidAmount / $payment->amount * 100);
    $iPaid = $shares->where('member_id', $memberId)->where('status', 'paid')->isNotEmpty();
    $match = $booking->openMatch;
    $restShare = $match ? $shares->where('member_id', $booking->member_id)->firstWhere('status', 'pending') : null;
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">{{ $match ? 'Open match' : 'Split bill' }}: {{ $booking->unit->facility->name }} {{ $booking->unit->name }}</h1>
        <p class="text-body-secondary mb-0">
            @if ($match)
                {{ $booking->starts_at->format('D j M, H:i') }} ·
                @if ($payment->status === 'paid')
                    <span class="text-success">full, booking confirmed</span>
                @else
                    <span class="text-warning">Waiting for players: {{ $paidShares->count() }} of {{ $match->target_pax }} paid · deadline {{ $booking->starts_at->copy()->subHours(\App\Services\OpenMatchSeats::DEADLINE_HOURS)->format('D j M, H:i') }}</span>
                @endif
            @else
            {{ $booking->starts_at->format('D j M, H:i') }} · {{ $isBooker ? 'You' : $booker }} split the bill ·
            @if ($payment->status === 'paid')
                <span class="text-success">fully paid</span>
            @elseif ($deadlinePassed)
                <span class="text-danger">deadline passed {{ $payment->due_at->format('D j M, H:i') }}</span>
            @elseif ($payment->due_at)
                <span class="text-warning">due {{ $payment->due_at->format('D j M, H:i') }}</span>
            @endif
            @endif
        </p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-lg-7">
            <section class="card h-100" aria-labelledby="who-title">
                <div class="card-body">
                    <h2 id="who-title" class="h3 mb-3">Who has paid</h2>
                    <div class="money-row mb-2">
                        <span class="text-body-secondary">RM{{ number_format($paidAmount, 2) }} of RM{{ number_format($payment->amount, 2) }} paid</span>
                        <span class="small text-body-secondary">{{ $paidShares->count() }} of {{ $shares->count() }} shares</span>
                    </div>
                    <div class="progress m4-progress-thin mb-2" role="progressbar" aria-label="Amount paid" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: {{ $percent }}%"></div>
                    </div>

                    <ul class="list-unstyled mb-0">
                        @foreach ($shares as $share)
                            <li class="money-row py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                                <span>
                                    <span class="fw-medium">{{ $share->member->user->name }}{{ $share->member_id === $memberId ? ' (you)' : '' }}</span>
                                    <small class="d-block text-body-secondary">{{ $share->member_id === $booking->member_id ? 'Booker' : 'Player' }}</small>
                                </span>
                                <span class="text-end">
                                    <span class="money-row-amount d-block mb-1">RM{{ number_format($share->amount, 2) }}</span>
                                    <x-status-badge :type="$share->status === 'paid' ? 'paid' : 'unpaid'" />
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="card-footer small text-body-secondary d-flex gap-2 px-4 py-3">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    @if ($match && $isBooker)
                        <span>If the match isn't full by the deadline, you pay for the empty seats. If fewer than {{ $booking->unit->min_pax }} players have paid, it's cancelled and everyone is refunded.</span>
                    @elseif ($match)
                        <span>Your place is held while you pay. If the match isn't full by the deadline, {{ $booker }} pays for the empty seats.</span>
                    @elseif ($isBooker)
                        <span>Ask your friends to open Split status to pay. If someone doesn't pay by the deadline, you pay the rest.</span>
                    @elseif ($iPaid)
                        <span>If someone doesn't pay by the deadline, {{ $booker }} pays the rest.</span>
                    @else
                        <span>Pay your share before the deadline. If someone doesn't pay by then, {{ $booker }} pays the rest.</span>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-lg-5">
            @if ($myShare)
                <form action="{{ route('payment.split.pay-share', $myShare->id) }}" method="post" class="card" aria-labelledby="share-title">
                    @csrf
                    <div class="card-body d-flex flex-column">
                        <h2 id="share-title" class="h3 mb-3">Your share</h2>
                        <dl class="mb-3">
                            <div class="money-row pt-3 mt-2 border-top">
                                <dt class="fw-semibold">You pay</dt>
                                <dd class="money-row-amount fs-3 mb-0">RM{{ number_format($myShare->amount, 2) }}</dd>
                            </div>
                        </dl>
                        <x-dropdown label="Pay with" name="method" id="pay-with" :options="$methods" class="mt-auto" />
                    </div>
                    <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                        <button type="submit" class="btn btn-primary flex-grow-1" data-busy-label="Starting payment…">{{ $restShare && $isBooker ? 'Pay for empty seats' : 'Pay my share' }} RM{{ number_format($myShare->amount, 2) }}</button>
                    </div>
                </form>
            @elseif ($iPaid && $payment->status === 'pending')
                <p class="text-body-secondary">You've paid your share.</p>
            @elseif ($payment->status === 'pending' && ! $isBooker && $deadlinePassed)
                <p class="text-body-secondary">The deadline has passed, so {{ $booker }} pays the rest.</p>
            @endif

            @if ($isBooker && ! $match && $payment->status === 'pending' && $deadlinePassed && $othersUnpaid)
                <form action="{{ route('payment.split.pay-rest', ['payment' => $payment->id]) }}" method="post" class="mt-3">
                    @csrf
                    <button type="submit" class="btn btn-secondary w-100">Pay the rest myself</button>
                </form>
            @endif
        </div>
    </div>
@endsection
