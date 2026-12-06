{{-- Module: Shared | Owner: whole team | Register progress steps (S.04, S.05). Use: @include('shared.partials.register-steps', ['step' => 2]) --}}
@php
    $steps = [1 => 'Account type', 2 => 'Verify email', 3 => 'Your details'];
@endphp
<ol class="list-unstyled d-flex flex-wrap align-items-center gap-2 mb-4 small" aria-label="Sign-up progress">
    @foreach ($steps as $number => $name)
        <li class="d-flex align-items-center gap-2 {{ $number === $step ? 'fw-medium' : 'text-body-secondary' }}"
            @if ($number === $step) aria-current="step" @endif>
            <span class="step-num {{ $number <= $step ? 'active' : '' }}">
                @if ($number < $step)
                    <i class="bi bi-check-lg" aria-hidden="true"></i><span class="visually-hidden">Done:</span>
                @else
                    {{ $number }}
                @endif
            </span>
            {{ $name }}
            @if (! $loop->last)
                <span class="step-line {{ $number < $step ? 'active' : '' }}" aria-hidden="true"></span>
            @endif
        </li>
    @endforeach
</ol>
