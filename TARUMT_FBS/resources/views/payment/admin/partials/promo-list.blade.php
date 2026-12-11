{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
@if ($codes->isEmpty())
    <p class="text-body-secondary mb-0">{{ $hasFilters ? 'No promo codes match these filters.' : 'No promo codes yet. Create one with the form.' }}</p>
@endif

<div class="table-responsive position-relative @if ($codes->isEmpty()) d-none @endif">
    <table class="table align-middle mb-0">
        <thead>
            <tr>
                <th scope="col">Code</th>
                <th scope="col">Deal</th>
                <th scope="col">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($codes as $code)
                @php
                    $status = $code->status();

                    $isEditing = $editing?->id === $code->id;
                @endphp
                <tr @class(['position-relative', 'table-active' => $isEditing]) @if ($isEditing) aria-current="true" @endif>
                    <td>
                        <a href="{{ route('payment.admin.promo-codes', array_merge(request()->except(['page', 'edit']), ['page' => $codes->currentPage(), 'edit' => $code->id])) }}#new-title" class="d-block font-monospace fw-medium stretched-link {{ in_array($status, ['Expired', 'Deactivated', 'Used up']) ? 'text-body-secondary' : '' }}">{{ $code->code }}</a>
                        <small class="d-block text-body-secondary text-nowrap">Used <span class="font-monospace">{{ $code->usesCount() }} / {{ $code->max_uses ?? '∞' }}</span></small>
                        <div class="d-flex flex-wrap gap-2 mt-2 position-relative z-2">
                            @if (in_array($status, ['Active', 'Scheduled']))
                                <form action="{{ route('payment.admin.promo-codes.deactivate', $code) }}" method="post"
                                      data-confirm-title="Deactivate {{ $code->code }}?" data-confirm="Members can't use it from now." data-confirm-ok="Deactivate">
                                    @csrf
                                    <input type="hidden" name="page" value="{{ $codes->currentPage() }}">
                                    @foreach (\App\Http\Controllers\PromoCodeController::FILTER_KEYS as $key)
                                        <input type="hidden" name="{{ $key }}" value="{{ $filters[$key] }}">
                                    @endforeach
                                    <button type="submit" class="btn btn-sm btn-secondary">Deactivate</button>
                                </form>
                            @endif
                            @if ($status === 'Deactivated' && $code->ends_at->isFuture())
                                <form action="{{ route('payment.admin.promo-codes.reactivate', $code) }}" method="post">
                                    @csrf
                                    <input type="hidden" name="page" value="{{ $codes->currentPage() }}">
                                    @foreach (\App\Http\Controllers\PromoCodeController::FILTER_KEYS as $key)
                                        <input type="hidden" name="{{ $key }}" value="{{ $filters[$key] }}">
                                    @endforeach
                                    <button type="submit" class="btn btn-sm btn-secondary">Reactivate</button>
                                </form>
                            @endif
                        </div>
                    </td>
                    <td>
                        <span class="d-block">
                            @if ($code->discount_type === 'percent')
                                {{ (float) $code->discount_value }}% off court
                            @else
                                RM{{ number_format($code->discount_value, 2) }} off
                            @endif
                        </span>
                        <small class="text-body-secondary">{{ $code->starts_at->format('j M Y H:i') }} to {{ $code->ends_at->format('j M Y H:i') }}</small>
                    </td>
                    <td>
                        @if ($status === 'Active')
                            <x-status-badge type="success" label="Active" />
                        @elseif ($status === 'Scheduled')
                            <x-status-badge type="pending" label="Scheduled" />
                        @else
                            <x-status-badge type="cancelled" :label="$status" />
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if ($codes->hasPages())
    <nav class="d-flex align-items-center gap-2 mt-3" aria-label="Promo code pages">
        <span class="small text-body-secondary me-auto">{{ $codes->firstItem() }}–{{ $codes->lastItem() }} of {{ $codes->total() }}</span>
        @if ($codes->onFirstPage()) <span class="btn btn-secondary btn-sm disabled">Previous</span>
        @else <a href="{{ $codes->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a> @endif
        @if ($codes->hasMorePages()) <a href="{{ $codes->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
        @else <span class="btn btn-secondary btn-sm disabled">Next</span> @endif
    </nav>
@endif
