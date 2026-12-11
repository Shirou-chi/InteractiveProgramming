{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@php $day = date('D j M', strtotime($grid['date'])); @endphp
@if (empty($grid['rows']))
    <p class="text-body-secondary mb-0" role="status">{{ $facility->units->where('is_active', true)->isEmpty() ? 'This facility has no units to book right now.' : 'No times left on this day, or the facility is closed. Pick another day.' }}</p>
@else
    <div class="m2-grid" role="region" aria-label="Times on {{ $day }}" tabindex="0">
        <table class="m2-grid-table mb-0">
            <caption class="visually-hidden">Free and taken times on {{ $day }}</caption>
            <thead>
                <tr>
                    <th scope="col" class="m2-grid-unit small fw-medium text-body-secondary">Unit</th>
                    @foreach ($grid['hours'] as $hour)
                        <th scope="col" class="small fw-medium text-body-secondary text-center font-monospace">{{ $hour }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($grid['rows'] as $row)
                    <tr>
                        <th scope="row" class="m2-grid-unit fw-medium">{{ $row['unit'] }}</th>
                        @foreach ($row['cells'] as $cell)
                            @if ($cell['reason'] === 'Past')
                                <td data-unit="{{ $row['unitID'] }}" data-hour="{{ $cell['hour'] }}" class="m2-cell m2-cell-past" aria-disabled="true" title="Past">Past<span class="visually-hidden"> at {{ $cell['hour'] }}</span></td>
                            @elseif ($cell['free'])
                                <td data-unit="{{ $row['unitID'] }}" data-hour="{{ $cell['hour'] }}" class="m2-cell m2-cell-free">{{ $grid['shared'] ? $cell['spotsLeft'] . ' left' : 'Free' }}<span class="visually-hidden"> at {{ $cell['hour'] }}</span></td>
                            @elseif ($cell['reason'] === 'Full')
                                <td data-unit="{{ $row['unitID'] }}" data-hour="{{ $cell['hour'] }}" class="m2-cell m2-cell-taken" title="Full">Full<span class="visually-hidden"> at {{ $cell['hour'] }}</span></td>
                            @else
                                <td data-unit="{{ $row['unitID'] }}" data-hour="{{ $cell['hour'] }}" class="m2-cell m2-cell-taken" title="{{ $cell['reason'] }}">Taken<span class="visually-hidden"> at {{ $cell['hour'] }}: {{ $cell['reason'] }}</span></td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
