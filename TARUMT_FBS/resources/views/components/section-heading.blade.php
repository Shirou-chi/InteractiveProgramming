{{-- Module: Shared | Owner: whole team | Component: numbered section label: lime "01", short line, mono overline --}}
{{-- Use: <x-section-heading number="02" overline="Tonight" /> --}}
@props(['number', 'overline'])
<div {{ $attributes->merge(['class' => 'section-heading']) }}>
    <span class="section-heading-num">{{ $number }}</span>
    <span class="section-heading-line" aria-hidden="true"></span>
    <span class="overline text-body">{{ $overline }}</span>
</div>
