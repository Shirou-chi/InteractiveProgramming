{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
@extends('layouts.member')

@section('title', 'Event payment')

@php
    $place = $booking->unit->facility->name . ' ' . $booking->unit->name;
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Pay for {{ $booking->purpose }}</h1>
        <p class="text-body-secondary mb-0">{{ $place }} · {{ $booking->dateText() }}, {{ $booking->starts_at->format('H:i') }}-{{ $booking->ends_at->format('H:i') }}</p>
    </header>

    @if (! $parts)
        <div class="alert alert-info" role="status">
            <i class="bi bi-hourglass-split me-2" aria-hidden="true"></i>Waiting for admin approval. You can pay the deposit once the sports office approves your request.
        </div>
    @else
    @php
        $summary = [
            ['label' => $place . ' · ' . ucfirst($booking->booking_as) . ' rate', 'amount' => (float) $deposit->subtotal + (float) $balance->subtotal],
            ['label' => 'SST 6%', 'amount' => (float) $deposit->sst + (float) $balance->sst],
            ['label' => 'Platform fee', 'amount' => (float) $deposit->fee + (float) $balance->fee],
        ];
        $sameDue = $deposit->due_at->format('Y-m-d H:i') === $balance->due_at->format('Y-m-d H:i');
    @endphp

    @if (session('warning'))
        <div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    @foreach ($parts as $part)
        @if ($part['remind'])
            <div class="alert alert-warning" role="status">
                <i class="bi bi-bell me-2" aria-hidden="true"></i>Reminder: your {{ strtolower($part['title']) }} of RM{{ number_format($part['payment']->amount, 2) }} is due {{ $part['payment']->due_at->format('D j M, H:i') }}.
            </div>
        @endif
    @endforeach

    <div class="row g-4 g-xl-5">
        <div class="col-lg-7">
            <section class="card h-100" aria-labelledby="plan-title">
                <div class="card-body">
                    <h2 id="plan-title" class="h3 mb-3">Payment plan</h2>
                    @if ($sameDue)
                        <p class="fw-semibold mb-0">Due {{ $deposit->due_at->format('D j M, H:i') }}</p>
                        <p class="small text-body-secondary mb-2">The deposit and the balance are both due then.</p>
                    @endif
                    @foreach ($parts as $part)
                        <div class="py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            <div class="money-row money-row-3">
                                <div>
                                    <p class="fw-semibold mb-0">{{ $part['title'] }}</p>
                                    @unless ($sameDue)
                                        <p class="small mb-0 {{ $part['overdue'] ? 'text-danger' : ($part['canPay'] ? 'text-warning' : 'text-body-secondary') }}">
                                            Due {{ $part['payment']->due_at->format('D j M, H:i') }}{{ $part['payment']->type === 'balance' ? ', 7 days before the event' : '' }}
                                        </p>
                                    @endunless
                                </div>
                                <span class="money-row-amount fs-5">RM{{ number_format($part['payment']->amount, 2) }}</span>
                                <x-status-badge :type="$part['pill'][0]" :label="$part['pill'][1]" />
                            </div>
                            @if ($part['canPay'])
                                <p class="small text-body-secondary mt-2 mb-3">Pay by then to keep the date.</p>
                                <a href="{{ route('payment.checkout', ['payment' => $part['payment']->id]) }}" class="btn btn-primary">Pay {{ strtolower($part['payment']->type) }} RM{{ number_format($part['payment']->amount, 2) }}</a>
                            @elseif ($part['overdue'])
                                <p class="small text-danger mt-2 mb-0">This part is overdue. Please contact the sports office.</p>
                            @endif
                        </div>
                    @endforeach

                    <button class="btn btn-link p-0 mt-2 text-body text-decoration-underline" type="button"
                            data-bs-toggle="collapse" data-bs-target="#plan-more" aria-expanded="false" aria-controls="plan-more">
                        More details
                    </button>
                    <ul id="plan-more" class="collapse small text-body-secondary mt-3 mb-0 ps-3">
                        <li>Booking <span class="font-monospace">#{{ $booking->id }}</span>.</li>
                        <li>The deposit is due 14 days after approval, or 7 days before the event if that comes first. The balance is due 7 days before the event.</li>
                        <li>Each part gets at least 24 hours to pay.</li>
                        <li>This page shows a reminder 3 days before each deadline.</li>
                    </ul>
                </div>
                <div class="card-footer small text-body-secondary d-flex gap-2 px-4 py-3">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Missed a deadline? Please contact the sports office.</span>
                </div>
            </section>
        </div>

        <div class="col-lg-5">
            <section class="card h-100" aria-labelledby="summary-title">
                <div class="card-body d-flex flex-column">
                    <h2 id="summary-title" class="h3 mb-3">Summary</h2>
                    <dl class="mb-0 flex-grow-1 d-flex flex-column">
                        @foreach ($summary as $line)
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">{{ $line['label'] }}</dt>
                                <dd class="money-row-amount mb-0">RM{{ number_format($line['amount'], 2) }}</dd>
                            </div>
                        @endforeach
                        <div class="money-row py-2 border-top mt-2">
                            <dt class="fw-normal">Event total</dt>
                            <dd class="money-row-amount mb-0">RM{{ number_format($total, 2) }}</dd>
                        </div>
                        <div class="money-row py-2 mb-2">
                            <dt class="fw-normal text-body-secondary">Paid so far</dt>
                            <dd class="money-row-amount mb-0">RM{{ number_format($paid, 2) }}</dd>
                        </div>
                        <div class="money-row pt-3 mt-auto border-top">
                            <dt class="fw-semibold">Left to pay</dt>
                            <dd class="money-row-amount fs-3 mb-0">RM{{ number_format($total - $paid, 2) }}</dd>
                        </div>
                    </dl>
                </div>
            </section>
        </div>
    </div>
    @endif
@endsection
