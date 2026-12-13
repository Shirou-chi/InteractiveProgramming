{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@php
    $badges = \App\Models\DamageReport::BADGES;
@endphp

@forelse ($reports as $report)
    @php $active = $selected && $report->id === $selected->id; @endphp
    <a href="{{ route('facility.admin.damage-reports', array_filter(['status' => $status, 'report' => $report->id, 'page' => $reports->currentPage()])) }}"
       class="d-flex align-items-center gap-3 p-3 text-body text-decoration-none {{ $active ? 'border border-primary rounded-4 bg-body-secondary' : ($loop->last ? '' : 'border-bottom') }}"
       @if ($active) aria-current="true" @endif>
        <span class="flex-grow-1">
            <span class="d-block fw-medium">{{ $report->unit->facility->name }} · {{ $report->unit->name }}</span>
            <span class="d-block small text-body-secondary">{{ $report->description }}</span>
            <span class="d-block small text-body-secondary"><span class="font-monospace">{{ $report->code() }}</span> · {{ $report->reporter->user->name }} · {{ $report->created_at->diffForHumans(null, true) }}</span>
        </span>
        <x-status-badge :type="$badges[$report->status][0]" :label="$badges[$report->status][1]" />
    </a>
@empty
    <p class="text-body-secondary mb-0">No reports here.</p>
@endforelse

@include('facility.partials.pager', ['items' => $reports, 'label' => 'Report pages'])
