@props(['id', 'input'])

<div id="{{ $id }}" class="password-requirements mt-2" data-password-requirements data-password-input="{{ $input }}" hidden>
    <p class="password-requirements-title small mb-2" data-password-title data-met="false" aria-live="polite">Please create a password that meets all requirements below.</p>
    <ul class="list-unstyled small mb-0">
        @foreach ([
            ['rule' => 'min', 'label' => 'At least 8 characters', 'met' => false],
            ['rule' => 'max', 'label' => 'No more than 25 characters', 'met' => true],
            ['rule' => 'uppercase', 'label' => 'At least 1 uppercase letter', 'met' => false],
        ] as $requirement)
            <li class="password-requirements-item" data-password-rule="{{ $requirement['rule'] }}" data-met="{{ $requirement['met'] ? 'true' : 'false' }}">
                <span class="password-requirements-icon" aria-hidden="true"><i class="bi {{ $requirement['met'] ? 'bi-check' : 'bi-x' }}"></i></span>
                <span><span class="visually-hidden" data-password-rule-status>{{ $requirement['met'] ? 'Met: ' : 'Not met: ' }}</span>{{ $requirement['label'] }}</span>
            </li>
        @endforeach
    </ul>
</div>
