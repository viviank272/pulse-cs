@extends('layouts.app')

@php
    // Display-only maps. Data and filtering now live in BacklogController.
    $typeColors = [
        'Bug' => 'bg-red-50 text-red-600 border-red-200',
        'Task' => 'bg-white text-gray-600 border-gray-300',
        'Epic' => 'bg-purple-50 text-purple-600 border-purple-200',
        'User Story' => 'bg-teal-50 text-teal-600 border-teal-200',
        'Feature' => 'bg-blue-50 text-blue-600 border-blue-200',
        'Tech Debt' => 'bg-amber-50 text-amber-600 border-amber-200',
        'Spike' => 'bg-pink-50 text-pink-600 border-pink-200',
    ];

    $statusBorder = [
        'Done' => 'border-l-green-500',
        'In Progress' => 'border-l-amber-500',
        'Ready' => 'border-l-blue-500',
        'New' => 'border-l-gray-300',
        'In Review' => 'border-l-purple-500',
        'Refined' => 'border-l-indigo-500',
        'Cancelled' => 'border-l-gray-300',
    ];

    $statusBadge = [
        'Done' => 'bg-green-100 text-green-700',
        'In Progress' => 'bg-amber-100 text-amber-700',
        'Ready' => 'bg-blue-100 text-blue-700',
        'New' => 'bg-gray-100 text-gray-700',
        'In Review' => 'bg-purple-100 text-purple-700',
        'Refined' => 'bg-indigo-100 text-indigo-700',
        'Cancelled' => 'bg-gray-100 text-gray-400 line-through',
    ];

    $priorityBadge = [
        'Urgent' => 'bg-red-100 text-red-700',
        'High' => 'bg-amber-100 text-amber-700',
        'Medium' => 'bg-blue-100 text-blue-700',
        'Low' => 'bg-gray-100 text-gray-600',
    ];

    // Modal options.
    $modalTypes = array_slice($types, 1);
    $modalStatuses = array_slice($statuses, 1);
    
    $modalField = 'w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500';
@endphp

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold">Backlog</h1>
            <p class="text-gray-500">Plan, prioritize, and track product work.</p>
        </div>
        <button onclick="document.getElementById('newItemModal').showModal()"
                class="bg-slate-900 text-white text-sm px-4 py-2 rounded-md">
            + New item
        </button>
    </div>

    <form method="GET" action="{{ route('backlog') }}" class="flex flex-wrap gap-3 mb-5">
        <input
            type="text"
            name="q"
            value="{{ request('q') }}"
            placeholder="Search title or label..."
            class="flex-1 min-w-[220px] border border-gray-200 rounded-md px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
        >
        <select name="type" onchange="this.form.submit()"
                class="border border-gray-200 rounded-md px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            @foreach ($types as $t)
                <option value="{{ $t }}" {{ $typeFilter === $t ? 'selected' : '' }}>{{ $t }}</option>
            @endforeach
        </select>
        <select name="status" onchange="this.form.submit()"
                class="border border-gray-200 rounded-md px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            @foreach ($statuses as $s)
                <option value="{{ $s }}" {{ $statusFilter === $s ? 'selected' : '' }}>{{ $s }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="px-4 py-2 bg-slate-900 text-white rounded-md text-sm">Filter</button></noscript>
    </form>

    <div class="space-y-3">
        @forelse ($items as $item)
            <div class="bg-white border border-gray-200 border-l-4 {{ $statusBorder[$item->status] }} rounded-lg px-5 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="shrink-0 px-2 py-0.5 rounded text-xs font-medium border {{ $typeColors[$item->type] }}">
                        {{ $item->type }}
                    </span>
                    <div class="min-w-0">
                        <p class="font-medium text-sm truncate">{{ $item->title }}</p>
                        @if (count($item->tags ?? []))
                            <div class="flex gap-1 mt-1">
                                @foreach ($item->tags as $tag)
                                    <span class="text-xs text-gray-400 bg-gray-50 px-1.5 py-0.5 rounded">{{ $tag }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <span class="px-2 py-0.5 rounded text-xs font-medium {{ $statusBadge[$item->status] }}">
                        {{ $item->status }}
                    </span>
                    <span class="px-2 py-0.5 rounded text-xs font-medium {{ $priorityBadge[$item->priority] }}">
                        {{ $item->priority }}
                    </span>
                    <span class="text-gray-500 text-xs w-8 text-right">{{ $item->points }}pt</span>
                </div>
            </div>
        @empty
            <div class="bg-white border border-gray-200 rounded-lg py-10 text-center text-gray-400">
                No items match your search.
            </div>
        @endforelse
    </div>
    {{-- New backlog item modal --}}
    <dialog id="newItemModal" class="rounded-xl backdrop:bg-black/40 overflow-y-auto" @if ($errors->any()) open @endif
            style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); margin: 0; width: 670px; max-width: 92vw; max-height: 85vh;">
        <form method="POST" action="{{ route('backlog.store') }}" class="p-6">
            @csrf
            <div class="flex items-start justify-between mb-5">
                <h2 class="text-lg font-bold">New backlog item</h2>
                <button onclick="document.getElementById('newItemModal').close()"
                        class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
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
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Type</label>
                        <select name="type" class="{{ $modalField }}">
                            @foreach ($modalTypes as $option)
                                <option @selected(old('type', 'User Story') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Status</label>
                        <select name="status" class="{{ $modalField }}">
                            @foreach ($modalStatuses as $option)
                                <option @selected(old('status', 'New') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Title</label>
                    <input type="text" name="title" value="{{ old('title') }}" class="{{ $modalField }}">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Description</label>
                    <textarea name="description" rows="3" placeholder="Rich text supported (markdown-friendly)" class="{{ $modalField }} resize-none">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Acceptance criteria</label>
                    <textarea name="acceptance_criteria" rows="3" placeholder="- Given … when … then …" class="{{ $modalField }} resize-none">{{ old('acceptance_criteria') }}</textarea>
                </div>

                <div class="grid grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Priority</label>
                        <select name="priority" class="{{ $modalField }}">
                            @foreach (['Medium', 'Urgent', 'High', 'Low'] as $option)
                                <option @selected(old('priority', 'Medium') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Story points</label>
                        <input type="number" name="points" value="{{ old('points') }}" class="{{ $modalField }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Due date</label>
                        <input type="date" name="due_date" value="{{ old('due_date') }}" class="{{ $modalField }}">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Assignee</label>
                        <select name="assignee_id" class="{{ $modalField }}">
                            <option value="">Unassigned</option>
                            @foreach ($assigneeOptions as $option)
                                <option value="{{ $option->id }}" @selected(old('assignee_id') == $option->id)>{{ $option->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Parent (epic/feature)</label>
                        <select name="parent_id" class="{{ $modalField }}">
                            <option value="">None</option>
                            @foreach ($parentOptions as $option)
                                <option value="{{ $option->id }}" @selected(old('parent_id') == $option->id)>{{ $option->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Labels / tags (comma-separated)</label>
                    <input type="text" name="tags" value="{{ old('tags') }}" placeholder="frontend, api, mobile" class="{{ $modalField }}">
                </div>

                <div class="border-t border-gray-200 pt-4">
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-4">Roadmap</p>

                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium mb-1.5">Theme</label>
                            <select name="theme_id" class="{{ $modalField }}">
                                <option value="">None</option>
                                @foreach ($themeOptions as $option)
                                    <option value="{{ $option->id }}" @selected(old('theme_id') == $option->id)>{{ $option->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1.5">Release</label>
                            <select name="release_id" class="{{ $modalField }}">
                                <option value="">None</option>
                                @foreach ($releaseOptions as $option)
                                    <option value="{{ $option->id }}" @selected(old('release_id') == $option->id)>{{ $option->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1.5">Target start</label>
                            <input type="date" class="{{ $modalField }}">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1.5">Target end</label>
                            <input type="date" class="{{ $modalField }}">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Custom fields (JSON)</label>
                    <textarea rows="3" placeholder='{"sprint": "S-24", "epic_owner": "PM"}' class="{{ $modalField }} font-mono resize-none"></textarea>
                </div>
            </div>

            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="document.getElementById('newItemModal').close()"
                        class="border border-gray-200 rounded-lg px-4 py-2 text-sm font-medium hover:bg-gray-50">Cancel</button>
                <button type="submit"
                        class="bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg px-4 py-2 text-sm font-semibold">Create item</button>
            </div>
        </form>
    </dialog>
@endsection
