@extends('layouts.app')

@php
    // Display-only maps. Data now comes from DashboardController.
    $statusColors = [
        'Active' => 'bg-green-100 text-green-700',
        'At Risk' => 'bg-amber-100 text-amber-700',
        'Onboarding' => 'bg-blue-100 text-blue-700',
        'Churned' => 'bg-red-100 text-red-700',
    ];

    $priorityColors = [
        'Urgent' => 'bg-red-100 text-red-700',
        'High' => 'bg-amber-100 text-amber-700',
        'Medium' => 'bg-gray-100 text-gray-700',
        'Low' => 'bg-gray-100 text-gray-600',
    ];

    $healthColor = function ($score) {
        if ($score >= 70) return 'text-green-600';
        if ($score >= 50) return 'text-amber-600';
        return 'text-red-600';
    };
@endphp

@section('content')
    <h1 class="text-2xl font-bold">Dashboard</h1>
    <p class="text-gray-500 mb-6">Your portfolio at a glance.</p>

    {{-- Stat cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @foreach ($stats as $stat)
            <div class="bg-white rounded-lg border border-gray-200 p-5">
                <p class="text-sm text-gray-500 mb-3">{{ $stat['label'] }}</p>
                <p class="text-2xl font-bold">{{ $stat['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Top accounts --}}
        <div class="lg:col-span-2 bg-white rounded-lg border border-gray-200 p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-semibold">Top accounts</h2>
                <a href="{{ route('accounts') }}" class="text-sm text-indigo-600">View all ↗</a>
            </div>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500 border-b border-gray-100">
                        <th class="pb-2 font-normal">Account</th>
                        <th class="pb-2 font-normal">Status</th>
                        <th class="pb-2 font-normal">Health</th>
                        <th class="pb-2 font-normal">ARR</th>
                        <th class="pb-2 font-normal">Renewal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($topAccounts as $account)
                        <tr class="border-b border-gray-50 last:border-0">
                            <td class="py-3">
                                <p class="font-medium">{{ $account->name }}</p>
                                <p class="text-gray-500 text-xs">{{ $account->industry }}</p>
                            </td>
                            <td>
                                <span class="px-2 py-0.5 rounded-full text-xs {{ $statusColors[$account->status] }}">
                                    {{ $account->status }}
                                </span>
                            </td>
                            <td>
                                <span class="{{ $healthColor($account->health) }}">● {{ $account->health }}</span>
                            </td>
                            <td class="font-medium">{{ $account->arr_label }}</td>
                            <td class="text-gray-500">{{ $account->renewal_label }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Open alerts --}}
        <div class="bg-white rounded-lg border border-gray-200 p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-semibold">Open alerts</h2>
                <a href="{{ route('alerts') }}" class="text-sm text-indigo-600">View all</a>
            </div>
            <div class="space-y-3">
                @foreach ($alerts as $alert)
                    <div class="border border-gray-100 rounded-lg p-3">
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-medium text-sm">{{ $alert->title }}</p>
                            <span class="shrink-0 px-2 py-0.5 rounded text-xs
    @if($alert->severity === 'Critical') bg-red-100 text-red-700
    @elseif($alert->severity === 'Warning') bg-amber-100 text-amber-700
    @else bg-blue-100 text-blue-700
    @endif">
                                {{ $alert->severity }}
                            </span>
                        </div>
                        <p class="text-gray-500 text-xs mt-1">{{ $alert->account?->name }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Tasks due soon --}}
    <div class="bg-white rounded-lg border border-gray-200 p-5 mt-6">
        <h2 class="font-semibold mb-4">Tasks due soon</h2>
        <div class="divide-y divide-gray-100">
            @foreach ($tasks as $task)
                <div class="flex items-center justify-between py-3">
                    <div>
                        <p class="font-medium text-sm">{{ $task->title }}</p>
                        <p class="text-gray-500 text-xs">{{ $task->account?->name }}</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="px-2 py-0.5 rounded text-xs {{ $priorityColors[$task->priority] }}">
                            {{ $task->priority }}
                        </span>
                        <span class="text-gray-400 text-xs w-16 text-right">{{ $task->due_label }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection