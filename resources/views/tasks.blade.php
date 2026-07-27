@extends('layouts.app')

@php
    // Display-only maps. Data now comes from TaskController.
    $priorityColors = [
        'Medium' => 'bg-gray-100 text-gray-700',
        'High' => 'bg-amber-100 text-amber-700',
        'Urgent' => 'bg-red-100 text-red-700',
        'Low' => 'bg-gray-100 text-gray-600',
    ];

    

    $modalField = 'w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500';
@endphp

@section('content')
    <div class="flex items-center justify-between mb-1">
        <div>
            <h1 class="text-2xl font-bold">Tasks</h1>
            <p class="text-gray-500">All open work across your portfolio.</p>
        </div>
        <button onclick="document.getElementById('newTaskModal').showModal()"
                class="bg-slate-900 text-white text-sm px-4 py-2 rounded-md flex items-center gap-1">
            + New task
        </button>
    </div>

    {{-- Open --}}
    <div class="mt-8">
        <p class="text-sm text-gray-500 mb-3">Open ({{ count($open) }})</p>
        <div class="space-y-3">
            @foreach ($open as $task)
                <div class="bg-white border border-gray-200 rounded-lg px-5 py-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <form method="post" action="{{ route('tasks.advance', $task) }}">
                            @csrf
                            @method('patch')
                            <button type="submit" class="w-4 h-4 rounded border border-gray-300 hover:border-indigo-500 block" title="advance status"></button>
                        </form>
                        <div>
                            <p class="font-medium text-sm">{{ $task->title }}</p>
                            <p class="text-indigo-600 text-xs">{{ $task->account?->name ?? 'No account' }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="px-2 py-0.5 rounded text-xs {{ $priorityColors[$task->priority] }}">{{ $task->priority }}</span>
                        <span class="text-gray-400 text-xs w-16 text-right">{{ $task->due_label }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- In Progress --}}
    <div class="mt-8">
        <p class="text-sm text-gray-500 mb-3">In Progress ({{ count($inProgress) }})</p>
        <div class="space-y-3">
            @foreach ($inProgress as $task)
                <div class="bg-white border border-gray-200 rounded-lg px-5 py-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <form method="post" action="{{ route('tasks.advance', $task) }}">
                            @csrf
                            @method('patch')
                            <button type="submit" class="w-4 h-4 rounded border border-gray-300 hover:border-indigo-500 block" title="advance status"></button>
                        </form>
                        <div>
                            <p class="font-medium text-sm">{{ $task->title }}</p>
                            <p class="text-indigo-600 text-xs">{{ $task->account?->name ?? 'No account' }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="px-2 py-0.5 rounded text-xs {{ $priorityColors[$task->priority] }}">{{ $task->priority }}</span>
                        <span class="text-gray-400 text-xs w-16 text-right">{{ $task->due_label }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Completed --}}
    <div class="mt-8">
        <p class="text-sm text-gray-500 mb-3">Completed ({{ count($completed) }})</p>
        <div class="space-y-3">
            @foreach ($completed as $task)
                <div class="bg-white border border-gray-200 rounded-lg px-5 py-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <form method="post" action="{{ route('tasks.advance', $task) }}">
                            @csrf
                            @method('patch')
                            <button type="submit" class="w-4 h-4 rounded bg-indigo-600 text-white text-xs leading-none block" title="reopen">✓</button>
                        </form>
                        <div>
                            <p class="font-medium text-sm line-through text-gray-400">{{ $task->title }}</p>
                            <p class="text-indigo-600 text-xs">{{ $task->account?->name ?? 'No account' }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="px-2 py-0.5 rounded text-xs {{ $priorityColors[$task->priority] }}">{{ $task->priority }}</span>
                        <span class="text-gray-400 text-xs w-16 text-right">{{ $task->due_label }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    {{-- New task modal --}}
    <dialog id="newTaskModal" class="rounded-xl backdrop:bg-black/40" @if ($errors->any()) open @endif
            style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); margin: 0; width: 510px;">
        <form method="POST" action="{{ route('tasks.store') }}" class="p-6">
            @csrf
            <div class="flex items-start justify-between mb-5">
                <h2 class="text-lg font-bold">New task</h2>
                <button onclick="document.getElementById('newTaskModal').close()"
                        class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Title</label>
                    <input type="text" name="title" value="{{ old('title') }}" class="{{ $modalField }}">
                    @error('title') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Account</label>
                    <select name="account_id" class="{{ $modalField }}">
                        <option value="">Select account</option>
                        @foreach ($accountOptions as $option)
                            <option value="{{ $option->id }}" @selected(old('account_id') == $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Priority</label>
                        <select name="priority" class="{{ $modalField }}">
                            @foreach (['Low', 'Medium', 'High', 'Urgent'] as $priority)
                                <option @selected(old('priority', 'Medium') === $priority)>{{ $priority }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Due date</label>
                        <input type="date" name="due_date" value="{{ old('due_date') }}" class="{{ $modalField }}">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Assign to</label>
                    <select name="assignee_id" class="{{ $modalField }}">
                        <option value="">Unassigned</option>
                        @foreach ($assigneeOptions as $option)
                            <option value="{{ $option->id }}" @selected(old('assignee_id') == $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Description</label>
                    <textarea name="description" rows="3" class="{{ $modalField }} resize-none">{{ old('description') }}</textarea>
                </div>
            </div>

            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="document.getElementById('newTaskModal').close()"
                        class="border border-gray-200 rounded-lg px-4 py-2 text-sm font-medium hover:bg-gray-50">Cancel</button>
                <button type="submit"
                        class="bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg px-4 py-2 text-sm font-semibold">Create task</button>
            </div>
        </form>
    </dialog>
@endsection
