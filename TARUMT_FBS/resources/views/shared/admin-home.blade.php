{{-- Module: Shared | Owner: whole team | Screen S.08 Admin shell: Sports Office landing --}}
@extends('layouts.admin')

@section('title', 'Sports Office')

@php
    // Dummy open items for Nurul Huda (Sports Office admin). The header counts them, so there's no scoreboard.

    $openItems = [
        ['code' => 'AP-2611-0031', 'what' => 'No-show appeal · Aisyah Rahman', 'module' => 'Appeals', 'status' => 'pending', 'route' => 'member.admin.appeals'],
        ['code' => 'AP-2611-0029', 'what' => 'Late cancel appeal · Lim Wei Jie', 'module' => 'Appeals', 'status' => 'pending', 'route' => 'member.admin.appeals'],
        ['code' => 'RF-2611-0112', 'what' => 'Futsal Court 1 closed for Tarcian Run · RM134.50', 'module' => 'Refunds', 'status' => 'pending', 'route' => 'payment.admin.refunds'],
        ['code' => 'RF-2611-0108', 'what' => 'Badminton Court 3 cancelled · RM17.90', 'module' => 'Refunds', 'status' => 'pending', 'route' => 'payment.admin.refunds'],
        ['code' => 'EV-2611-0007', 'what' => 'Inter-faculty Futsal Cup · Sat 19 Dec', 'module' => 'Event requests', 'status' => 'pending', 'route' => 'booking.admin.event-approval'],
        ['code' => 'DR-2611-0015', 'what' => 'Torn net · Badminton Court 4', 'module' => 'Damage reports', 'status' => 'pending', 'route' => 'facility.admin.damage-reports'],
        ['code' => 'U-A19-04432', 'what' => 'Alumni ID to verify · Daniel Wong', 'module' => 'Users', 'status' => 'pending', 'route' => 'member.admin.user-detail'],
    ];
@endphp

@section('content')
    {{-- Page header: full width, then the one list --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Sports Office overview</h1>
        <p class="text-body-secondary mb-0">{{ count($openItems) }} items waiting on you today. Open an item to review it.</p>
    </header>

    {{-- Open items (the table scrolls sideways inside the card on phones) --}}
    <section class="card" aria-labelledby="open-title">
        <div class="card-body pb-0">
            <h2 id="open-title" class="h3 mb-0">Open items</h2>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr class="overline">
                        <th scope="col" class="ps-4">Code</th>
                        <th scope="col">Item</th>
                        <th scope="col" class="d-none d-md-table-cell">Module</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($openItems as $item)
                        <tr>
                            <td class="ps-4 font-monospace small text-body-secondary text-nowrap">{{ $item['code'] }}</td>
                            <td>{{ $item['what'] }}</td>
                            <td class="text-body-secondary d-none d-md-table-cell">{{ $item['module'] }}</td>
                            <td><x-status-badge :type="$item['status']" /></td>
                            <td class="text-end pe-4"><a href="{{ route($item['route']) }}" class="btn btn-secondary btn-sm">Review</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
