{{-- Module: M2 Facility & Schedule | Owner: Ching Yong Le | Screen 2.10 Equipment stock and returns --}}
@extends('layouts.admin')

@section('title', 'Equipment')

@php
    // Dummy data: Sports Complex counter. mark = what the admin picked (returned | late | damaged | null)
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
    {{-- Page header: full width. Today's counts sit in the lead line instead of a scoreboard. --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Equipment: Sports Complex counter</h1>
            <p class="text-body-secondary mb-0">23 items out now · 2 late today · 3 damaged this month. Late or damaged returns add a penalty to the member's profile.</p>
        </div>
        <button type="button" class="btn btn-secondary">Add item</button>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: mark today's returns (the main task). Right: stock. Both cards are h-100, so they end on one line. --}}
        <div class="col-xl-8">
            <form class="card h-100" method="get" action="{{ route('facility.admin.equipment') }}" aria-labelledby="due-title">
                <div class="card-body">
                    <h2 id="due-title" class="h3 mb-2">Due back today</h2>
                    @foreach ($dueBack as $row)
                        <div class="d-flex flex-wrap align-items-center gap-3 py-3 border-bottom">
                            <span class="avatar">{{ $row['initials'] }}</span>
                            <div class="flex-grow-1">
                                <p class="fw-medium mb-0">{{ $row['name'] }}</p>
                                <p class="small text-body-secondary mb-0">{{ $row['items'] }}</p>
                            </div>
                            <span class="small {{ $row['late'] ? 'text-warning' : 'text-body-secondary' }}">Due <span class="font-monospace">{{ $row['due'] }}</span></span>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Return for {{ $row['name'] }}">
                                @foreach ($marks as $key => $label)
                                    <input type="radio" class="btn-check" name="mark[{{ $loop->parent->index }}]" value="{{ $key }}"
                                           id="mark-{{ $loop->parent->index }}-{{ $key }}" autocomplete="off" @checked($row['mark'] === $key)>
                                    <label class="btn btn-secondary m2-mark-{{ $key }}" for="mark-{{ $loop->parent->index }}-{{ $key }}">{{ $label }}</label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    {{-- Result of marking Kevin Lau's ball as damaged --}}
                    <div class="alert alert-danger d-flex gap-3 mt-4 mb-0" role="status">
                        <i class="bi bi-slash-circle fs-5" aria-hidden="true"></i>
                        <div>
                            <p class="fw-semibold mb-0">Kevin Lau · futsal ball damaged</p>
                            <p class="text-body mb-0">RM25.00 repair fee and a 7-day rental ban go to his profile. He can appeal.</p>
                        </div>
                    </div>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-primary">Save returns</button>
                </div>
            </form>
        </div>

        <div class="col-xl-4">
            <section class="card h-100" aria-labelledby="stock-title">
                <div class="card-body">
                    <h2 id="stock-title" class="h3 mb-2">Stock</h2>
                    {{-- name | free / total, right-aligned so the numbers line up --}}
                    @foreach ($stock as $item)
                        <div class="money-row py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            <span>{{ $item['name'] }}</span>
                            <span class="money-row-amount {{ $item['low'] ? 'text-warning' : '' }}">{{ $item['free'] }} / {{ $item['total'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="card-footer small text-body-secondary px-4 py-3">Free now / total stock</div>
            </section>
        </div>
    </div>
@endsection
