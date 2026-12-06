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

    // Stock per item: which facility it's for, free now, total. low = show in amber. The total is editable.
    $stock = [
        ['name' => 'Yonex racket', 'facility' => 'Badminton Hall', 'free' => 14, 'total' => 20, 'low' => false],
        ['name' => 'Shuttle tube (6)', 'facility' => 'Badminton Hall', 'free' => 30, 'total' => 42, 'low' => false],
        ['name' => 'Futsal ball', 'facility' => 'Futsal Court', 'free' => 7, 'total' => 10, 'low' => false],
        ['name' => 'Pickleball paddle', 'facility' => 'Pickleball', 'free' => 14, 'total' => 16, 'low' => false],
        ['name' => 'Grip tape', 'facility' => 'Badminton Hall', 'free' => 2, 'total' => 2, 'low' => true],
    ];

    // Facilities an item can belong to ("Add item" form)
    $facilities = ['Badminton Hall', 'Squash', 'Gymnasium', 'Tennis', 'Pickleball', 'Futsal Court'];
@endphp

@section('content')
    {{-- Page header: full width. Today's counts sit in the lead line instead of a scoreboard. --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Equipment: Sports Complex counter</h1>
            <p class="text-body-secondary mb-0">23 items out now · 2 late today · 3 damaged this month. Late or damaged returns add a penalty to the member's profile.</p>
        </div>
        <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#item-modal">Add item</button>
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
            <form class="card h-100" method="get" action="{{ route('facility.admin.equipment') }}" aria-labelledby="stock-title">
                <div class="card-body">
                    <h2 id="stock-title" class="h3 mb-2">Stock</h2>
                    {{-- name + facility + free now | total stock box, right-aligned so the boxes line up.
                         The <label> wraps the text, so clicking the item name puts focus in its box. --}}
                    @foreach ($stock as $item)
                        <div class="money-row py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            <label for="stock-{{ $loop->index }}">
                                <span class="d-block">{{ $item['name'] }}</span>
                                <span class="small text-body-secondary">{{ $item['facility'] }} ·</span>
                                <span class="small {{ $item['low'] ? 'text-warning' : 'text-body-secondary' }}">{{ $item['free'] }} free</span>
                            </label>
                            <input type="number" id="stock-{{ $loop->index }}" name="stock[{{ $loop->index }}]" class="form-control m2-qty text-end font-monospace"
                                   value="{{ $item['total'] }}" min="0">
                        </div>
                    @endforeach
                </div>
                <div class="card-footer d-flex flex-wrap align-items-center justify-content-between gap-2 px-4 py-3">
                    <span class="small text-body-secondary">Free now · box = total stock</span>
                    <button type="submit" class="btn btn-secondary btn-sm">Save stock</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Add item modal (opened by the "Add item" button in the page header) --}}
    <div class="modal fade" id="item-modal" tabindex="-1" aria-labelledby="item-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            {{-- Prototype: saving reloads this page. Add method="post" and @csrf when the backend exists. --}}
            <form class="modal-content" method="get" action="{{ route('facility.admin.equipment') }}">
                <div class="modal-header px-4">
                    <h2 class="modal-title fs-3" id="item-modal-title">Add item</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="item-name" class="form-label">Item name</label>
                            <input id="item-name" name="name" class="form-control" placeholder="e.g. Exercise mat" required>
                        </div>
                        <div class="col-sm-6">
                            <x-dropdown label="Facility" name="facility" id="item-facility" :options="$facilities" />
                        </div>
                        <div class="col-sm-6">
                            <label for="item-stock" class="form-label">Stock count</label>
                            <input type="number" id="item-stock" name="stock" class="form-control" value="10" min="0">
                        </div>
                        <div class="col-sm-6">
                            <label for="item-price" class="form-label">Rental price per booking</label>
                            <div class="input-group">
                                <span class="input-group-text">RM</span>
                                <input type="number" id="item-price" name="price" class="form-control" value="5.00" min="0" step="0.50">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <label for="item-late" class="form-label">Late fee</label>
                            <div class="input-group">
                                <span class="input-group-text">RM</span>
                                <input type="number" id="item-late" name="late_fee" class="form-control" value="5.00" min="0" step="0.50">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-body px-4 rounded-bottom-4">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add item</button>
                </div>
            </form>
        </div>
    </div>
@endsection
