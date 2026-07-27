@extends('layouts.app')

@php
    // Display-only maps. Data and filtering now live in AccountController.
    $statusColors = [
        'Active' => 'bg-green-100 text-green-700',
        'At Risk' => 'bg-amber-100 text-amber-700',
        'Onboarding' => 'bg-blue-100 text-blue-700',
        'Churned' => 'bg-red-100 text-red-700',
    ];

    $healthColor = function ($score) {
        if ($score >= 70) return 'text-green-600';
        if ($score >= 50) return 'text-amber-600';
        return 'text-red-600';
    };
@endphp

@section('content')
    <h1 class="text-2xl font-bold">Accounts</h1>
    <p class="text-gray-500 mb-6">{{ $accounts->count() }} of {{ $totalAccounts }} customer accounts</p>

    <div class="bg-white rounded-lg border border-gray-200">
        <form method="GET" action="{{ route('accounts') }}" class="p-5 flex flex-wrap gap-3 items-center border-b border-gray-100">
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Search accounts..."
                class="flex-1 min-w-[200px] border border-gray-200 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
            <div class="flex gap-2">
                @foreach ($filters as $filter)
                    <button
                        type="submit"
                        name="status"
                        value="{{ $filter }}"
                        class="px-3 py-2 rounded-md text-sm border
                            {{ $activeFilter === $filter ? 'bg-slate-900 text-white border-slate-900' : 'border-gray-200 text-gray-700 hover:bg-gray-50' }}">
                        {{ $filter }}
                    </button>
                @endforeach
            </div>
        </form>

        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-gray-500 border-b border-gray-100">
                    <th class="py-3 px-5 font-normal">Account</th>
                    <th class="py-3 font-normal">Status</th>
                    <th class="py-3 font-normal">Health</th>
                    <th class="py-3 font-normal">Region</th>
                    <th class="py-3 font-normal">ARR</th>
                    <th class="py-3 px-5 font-normal">Renewal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($accounts as $account)
                    <tr class="border-b border-gray-50 last:border-0 hover:bg-gray-50">
                        <td class="py-3 px-5">
                            <p class="font-medium">{{ $account->name }}</p>
                            <p class="text-gray-500 text-xs">{{ $account->industry }} · {{ $account->employees_label }} employees</p>
                        </td>
                        <td>
                            <span class="px-2 py-0.5 rounded-full text-xs {{ $statusColors[$account->status] }}">
                                {{ $account->status }}
                            </span>
                        </td>
                        <td>
                            <span class="{{ $healthColor($account->health) }}">● {{ $account->health }}</span>
                        </td>
                        <td class="text-indigo-600">{{ $account->region }}</td>
                        <td class="font-medium">{{ $account->arr_label }}</td>
                        <td class="px-5 text-gray-500">{{ $account->renewal_label }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-gray-400">No accounts match your search.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection