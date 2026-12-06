{{-- Module: Shared | Owner: whole team | Screen S.08 Admin shell: Sports Office landing --}}
@extends('layouts.admin')

@section('title', 'Sports Office')

@php
    // Dummy open items for Nurul Huda (Sports Office admin)
    $counts = [
        ['value' => 7, 'label' => 'open items', 'colour' => ''],
        ['value' => 3, 'label' => 'appeals', 'colour' => ''],
        ['value' => 4, 'label' => 'refunds', 'colour' => 'text-primary'],
    ];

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
    <x-page-header number="01" overline="Section index" title="Sports Office overview">
        <p class="text-body-secondary mb-0 col-lg-8">Everything waiting on you today, grouped by module. Open an item to review it.</p>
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

    {{-- 02 Open items table --}}
    <x-section-heading number="02" overline="Open items" />
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr class="overline">
                    <th scope="col">Code</th>
                    <th scope="col">Item</th>
                    <th scope="col" class="d-none d-md-table-cell">Module</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($openItems as $item)
                    <tr>
                        <td class="font-monospace small text-body-secondary text-nowrap">{{ $item['code'] }}</td>
                        <td>{{ $item['what'] }}</td>
                        <td class="text-body-secondary d-none d-md-table-cell">{{ $item['module'] }}</td>
                        <td><x-status-badge :type="$item['status']" /></td>
                        <td class="text-end"><a href="{{ route($item['route']) }}" class="btn btn-secondary btn-sm">Review</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
