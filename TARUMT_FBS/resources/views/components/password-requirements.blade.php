{{-- Author: Pee Yong Qin (M1 Member & Access) --}}
@props(['id', 'input'])

<div id="{{ $id }}" class="password-requirements mt-2" data-password-requirements data-password-input="{{ $input }}">
    <p class="password-requirements-title small mb-2" data-password-title data-met="none" aria-live="polite">Please create a password that meets all requirements below.</p>
    <ul class="list-unstyled small mb-0">
        @foreach ([
            ['rule' => 'min', 'label' => 'At least 8 characters'],
            ['rule' => 'max', 'label' => 'No more than 64 characters'],
            ['rule' => 'uppercase', 'label' => 'At least 1 uppercase letter'],
        ] as $requirement)
            <li class="password-requirements-item" data-password-rule="{{ $requirement['rule'] }}" data-met="none">
                <span class="password-requirements-icon" aria-hidden="true"><i class="bi bi-dot"></i></span>
                <span><span class="visually-hidden" data-password-rule-status></span>{{ $requirement['label'] }}</span>
            </li>
        @endforeach
    </ul>
</div>
