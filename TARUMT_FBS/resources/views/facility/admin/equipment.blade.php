{{-- Module: M2 Facility & Schedule | Owner: Ching Yong Le | Screen 2.10 Equipment stock and returns --}}
@extends('layouts.admin')

@section('title', 'Equipment')

@php
    // Dummy data: Sports Complex counter. mark = what the admin picked (returned | late | damaged | null)
    $counts = [
        ['value' => 23, 'label' => 'out now', 'colour' => ''],
        ['value' => 2, 'label' => 'late today', 'colour' => 'text-warning'],
        ['value' => 3, 'label' => 'damaged this month', 'colour' => 'text-danger'],
        ['value' => 2, 'label' => 'grip tapes left', 'colour' => 'text-warning'],
    ];

    $dueBack = [
        ['initials' => 'AR', 'name' => 'Aisyah Rahman', 'items' => '2 × Yonex racket', 'due' => '20:15', 'late' => false, 'mark' => 'returned'],
        ['initials' => 'LW', 'name' => 'Lim Wei Jie', 'items' => '1 × Shuttle tube', 'due' => '20:15', 'late' => false, 'mark' => null],
        ['initials' => 'TJ', 'name' => 'Tan Jia Wei', 'items' => '2 × Yonex racket', 'due' => '19:15', 'late' => true, 'mark' => 'late'],
        ['initials' => 'KL', 'name' => 'Kevin Lau', 'items' => '1 × Futsal ball', 'due' => '19:15', 'late' => true, 'mark' => 'damaged'],
    ];
    $marks = ['returned' => 'Returned', 'late' => 'Late', 'damaged' => 'Damaged'];

    // Stock: free now / total. low = show in amber
    $stock = [
        ['name' => 'Yonex racket', 'free' => 14, 'total' => 20, 'low' => false],
        ['name' => 'Shuttle tube (6)', 'free' => 30, 'total' => 42, 'low' => false],
        ['name' => 'Futsal ball', 'free' => 7, 'total' => 10, 'low' => false],
        ['name' => 'Pickleball paddle', 'free' => 14, 'total' => 16, 'low' => false],
        ['name' => 'Grip tape', 'free' => 2, 'total' => 2, 'low' => true],
    ];
@endphp

@section('content')
    <x-page-header number="01" overline="Equipment · Sports Complex counter" title="23 items out right now.">
        <p class="fs-5 text-body-secondary w-100 mb-0">Late or damaged returns create a penalty on the member's profile.</p>
        <button type="button" class="btn btn-secondary">Add item</button>
    </x-page-header>

    {{-- Scoreboard --}}
    <div class="score-cols mb-5">
        @foreach ($counts as $count)
            <div>
                <div class="score-num {{ $count['colour'] }}">{{ $count['value'] }}</div>
                <div class="small mt-2">{{ $count['label'] }}</div>
            </div>
        @endforeach
    </div>

    <div class="row gx-4 gx-md-5 gy-5">
        {{-- 02 Due back today: mark each return --}}
        <section class="col-xl-8" aria-label="Due back today">
            <x-section-heading number="02" overline="Due back today" class="mb-0" />
            <form method="get" action="{{ route('facility.admin.equipment') }}">
                @foreach ($dueBack as $row)
                    <div class="d-flex flex-wrap align-items-center gap-3 py-4 border-bottom">
                        <span class="avatar">{{ $row['initials'] }}</span>
                        <div class="flex-grow-1">
                            <div class="fw-medium">{{ $row['name'] }}</div>
                            <small class="text-body-secondary">{{ $row['items'] }}</small>
                        </div>
                        <span class="font-monospace fs-5 {{ $row['late'] ? 'text-warning' : '' }}">DUE {{ $row['due'] }}</span>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Return for {{ $row['name'] }}">
                            @foreach ($marks as $key => $label)
                                <input type="radio" class="btn-check" name="mark[{{ $loop->parent->index }}]" value="{{ $key }}"
                                       id="mark-{{ $loop->parent->index }}-{{ $key }}" autocomplete="off" @checked($row['mark'] === $key)>
                                <label class="btn btn-secondary m2-mark-{{ $key }}" for="mark-{{ $loop->parent->index }}-{{ $key }}">{{ $label }}</label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </form>

            {{-- Result of marking Kevin Lau's ball as damaged --}}
            <div class="alert alert-danger d-flex gap-3 mt-4 mb-0" role="status">
                <i class="bi bi-slash-circle fs-5" aria-hidden="true"></i>
                <div>
                    <div class="fw-semibold">Kevin Lau · futsal ball damaged</div>
                    <div class="text-body">RM25.00 repair fee and a 7-day rental ban go to his profile. He can appeal.</div>
                </div>
            </div>
        </section>

        {{-- 03 Stock --}}
        <section class="col-xl-4" aria-label="Stock">
            <x-section-heading number="03" overline="Stock" class="mb-0" />
            @foreach ($stock as $item)
                <div class="d-flex justify-content-between gap-3 py-4 border-bottom">
                    <span>{{ $item['name'] }}</span>
                    <span class="font-monospace {{ $item['low'] ? 'text-warning' : '' }}">{{ $item['free'] }} / {{ $item['total'] }}</span>
                </div>
            @endforeach
        </section>
    </div>
@endsection
