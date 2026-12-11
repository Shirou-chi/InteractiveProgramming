{{-- Author: TAR UMT FBS team (M1-M4) --}}
@extends('layouts.admin')

@section('title', 'Sports Office')

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Sports Office overview</h1>
        <p class="text-body-secondary mb-0">{{ $total }} {{ Str::plural('item', $total) }} waiting on you. Open an item to review it.</p>
    </header>

    <section class="card mb-4" aria-labelledby="today-title">
        <div class="card-body d-flex flex-wrap align-items-center gap-4">
            <h2 id="today-title" class="h3 mb-0 me-auto">Today</h2>
            <span><span class="font-heading fw-bold fs-3">{{ $bookingsToday }}</span> <span class="text-body-secondary">{{ Str::plural('booking', $bookingsToday) }}</span></span>
            <span><span class="font-heading fw-bold fs-3">{{ $checkedInToday }}</span> <span class="text-body-secondary">checked in</span></span>
            <a href="{{ route('booking.admin.check-in') }}" class="btn btn-secondary btn-sm">QR check-in</a>
        </div>
    </section>

    <section class="card" aria-labelledby="open-title">
        <div class="card-body {{ $items->isEmpty() ? '' : 'pb-0' }}">
            <h2 id="open-title" class="h3 mb-0">Open items</h2>
            @if ($items->isEmpty())
                <p class="text-body-secondary mt-3 mb-0">Nothing to review right now.</p>
            @endif
        </div>
        @if ($items->isNotEmpty())
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr class="overline">
                            <th scope="col" class="ps-4">Count</th>
                            <th scope="col">Item</th>
                            <th scope="col" class="d-none d-md-table-cell">Module</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td class="ps-4 font-monospace text-nowrap">{{ $item['count'] }}</td>
                                <td>{{ $item['what'] }}</td>
                                <td class="text-body-secondary d-none d-md-table-cell">{{ $item['module'] }}</td>
                                <td><x-status-badge type="pending" /></td>
                                <td class="text-end pe-4"><a href="{{ $item['url'] }}" class="btn btn-secondary btn-sm">Review</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
