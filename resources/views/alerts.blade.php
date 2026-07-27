@extends('layouts.app')

@php
    // Display-only maps. Data now comes from AlertController.
    $severityColors = [
        'Critical' => 'bg-red-100 text-red-700',
        'Warning' => 'bg-amber-100 text-amber-700',
        'Info' => 'bg-blue-100 text-blue-700',
    ];

    $statusColors = [
        'Open' => 'bg-gray-100 text-gray-700',
        'Acknowledged' => 'bg-blue-100 text-blue-700',
        'Resolved' => 'bg-green-100 text-green-700',
    ];
@endphp

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold">Alerts</h1>
            <p class="text-gray-500">Risk and renewal signals across your portfolio.</p>
        </div>
        <button onclick="document.getElementById('new-alert-modal').showModal()"
        class="bg-slate-900 text-white text-sm px-4 py-2 rounded-md">
    + New alert
</button>
    </div>

    <div class="space-y-4">
        @foreach ($alerts as $alert)
            <div class="bg-white border border-gray-200 rounded-lg px-5 py-4 flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-2 mb-2">
                        <span class="px-2 py-0.5 rounded text-xs font-medium {{ $severityColors[$alert->severity] }}">
                            {{ $alert->severity }}
                        </span>
                        <span class="px-2 py-0.5 rounded text-xs font-medium {{ $statusColors[$alert->status] }}">
                            {{ $alert->status }}
                        </span>
                        <span class="text-xs text-gray-400">{{ $alert->tag }}</span>
                    </div>
                    <p class="font-semibold text-sm">{{ $alert->title }}</p>
                    <p class="text-gray-500 text-sm mt-0.5">{{ $alert->detail }}</p>
                    <a href="{{ route('accounts', ['q' => $alert->account?->name]) }}" class="text-indigo-600 text-sm mt-1 inline-block">
                        {{ $alert->account?->name ?? 'No account' }} →
                    </a>
                </div>

                @if ($alert->status !== 'Resolved')
                    <form method="POST" action="{{ route('alerts.resolve', $alert) }}" class="shrink-0">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="border border-gray-200 text-sm px-4 py-2 rounded-md flex items-center gap-1 hover:bg-gray-50">
                            ✓ Resolve
                        </button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
    {{-- New alert modal --}}
    <dialog id="new-alert-modal" @if ($errors->any()) open @endif
        style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); margin: 0; width: 530px; max-width: 90vw; max-height: 85vh;"
        class="rounded-lg p-0 backdrop:bg-black/50">
        <form method="post" action="{{ route('alerts.store') }}" class="p-6">
            @csrf
            <div class="flex items-center justify-between mb-5">
                <h2 class="text-lg font-semibold">New alert</h2>
                <button type="button" onclick="document.getElementById('new-alert-modal').close()"
                        class="text-gray-400 hover:text-gray-600">✕</button>
            </div>

            @if ($errors->any())
                <div class="bg-red-50 border border-red-200 rounded-md p-3 mb-4">
                    <ul class="text-xs text-red-700 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Title</label>
                    <input type="text" name="title" value="{{ old('title') }}" class="w-full border border-gray-200 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    @error('title') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Account</label>
                    <select name="account_id" class="w-full border border-gray-200 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="">Select account</option>
                        @foreach ($accountOptions as $option)
                            <option value="{{ $option->id }}" @selected(old('account_id') == $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </div>

               <div class="grid grid-cols-2 gap-3">
    <div>
        <label class="block text-sm font-medium mb-1">Type</label>
        <select name="tag" class="w-full border border-gray-200 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            @foreach (['churn risk', 'health drop', 'low usage', 'renewal upcoming', 'support escalation', 'milestone'] as $tag)
                <option @selected(old('tag') === $tag)>{{ $tag }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Severity</label>
        <select name="severity" class="w-full border border-gray-200 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            @foreach (['Info', 'Warning', 'Critical'] as $severity)
                <option @selected(old('severity', 'Warning') === $severity)>{{ $severity }}</option>
            @endforeach
        </select>
    </div>
</div>

                <div>
                    <label class="block text-sm font-medium mb-1">Description</label>
                    <textarea name="detail" rows="3" class="w-full border border-gray-200 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('detail') }}</textarea>
                </div>
            </div>

            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="document.getElementById('new-alert-modal').close()"
                        class="px-4 py-2 rounded-md border border-gray-200 text-sm hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-md bg-slate-900 text-white text-sm hover:bg-slate-800">
                    Create alert
                </button>
            </div>
        </form>
    </dialog>
@endsection
