@extends('layouts.app')

@php
    // Display-only maps. Data now comes from SprintController.
    $sprintStatusColors = [
        'planning' => 'bg-gray-100 text-gray-600',
        'active' => 'bg-blue-100 text-blue-700',
        'completed' => 'bg-green-100 text-green-700',
    ];

    $tagColors = [
        'epic' => 'bg-purple-50 text-purple-600',
        'feature' => 'bg-blue-50 text-blue-600',
        'bug' => 'bg-red-50 text-red-600',
        'user_story' => 'bg-teal-50 text-teal-600',
        'tech_debt' => 'bg-amber-50 text-amber-600',
        'spike' => 'bg-pink-50 text-pink-600',
        'task' => 'bg-gray-100 text-gray-600',
        'refined' => 'bg-indigo-50 text-indigo-600',
        'ready' => 'bg-blue-50 text-blue-600',
        'new' => 'bg-gray-100 text-gray-600',
        'in_progress' => 'bg-amber-50 text-amber-600',
        'in_review' => 'bg-purple-50 text-purple-600',
        'done' => 'bg-green-50 text-green-600',
        'urgent' => 'bg-red-50 text-red-600',
        'high' => 'bg-amber-50 text-amber-600',
        'medium' => 'bg-blue-50 text-blue-600',
        'low' => 'bg-gray-100 text-gray-600',
    ];

    // "User Story" -> "user_story", so it matches the map above.
    $tagKey = fn ($value) => strtolower(str_replace(' ', '_', $value));

    $modalField = 'w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500';

    // --- Charts, all derived from the selected sprint ---
    $plannedPoints = $current->planned_points;
    $completedPoints = $current->completed_points;

    $burndownDays = [];
    for ($date = $current->start_date->copy(); $date->lte($current->end_date); $date->addDay()) {
        $burndownDays[] = $date->format('M j');
    }
    $lastDay = max(count($burndownDays) - 1, 1);

    // Ideal falls linearly to zero; remaining is what is still outstanding today.
    $idealPoints = [];
    foreach ($burndownDays as $i => $day) {
        $idealPoints[] = round($plannedPoints * (1 - $i / $lastDay), 1);
    }
    $remainingPoints = array_fill(0, count($burndownDays), $plannedPoints - $completedPoints);

    $burndownSeries = [
        ['label' => 'Ideal',     'color' => '#64748b', 'values' => $idealPoints],
        ['label' => 'Remaining', 'color' => '#6366f1', 'values' => $remainingPoints],
    ];

    $burnupSeries = [
        ['label' => 'Ideal',     'color' => '#64748b', 'values' => array_map(fn ($v) => round($plannedPoints - $v, 1), $idealPoints)],
        ['label' => 'Completed', 'color' => '#10b981', 'values' => array_fill(0, count($burndownDays), $completedPoints)],
        ['label' => 'Scope',     'color' => '#6366f1', 'values' => array_fill(0, count($burndownDays), $plannedPoints)],
    ];

    // Chart geometry.
    $chartMax = 60;
    $chartLeft = 70;
    $chartRight = 720;
    $chartTop = 30;
    $chartBottom = 210;
    $chartStep = ($chartRight - $chartLeft) / $lastDay;

    $chartX = fn ($i) => round($chartLeft + $i * $chartStep, 1);
    $chartY = fn ($value) => round($chartBottom - ($value / $chartMax) * ($chartBottom - $chartTop), 1);
@endphp

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold">Sprint planning</h1>
            <p class="text-gray-500">Create sprints, plan capacity, track velocity, and run reviews &amp; retros.</p>
        </div>
        <button onclick="document.getElementById('newSprintModal').showModal()"
                class="bg-slate-900 text-white text-sm px-4 py-2 rounded-md">
            + New sprint
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-[280px_1fr] gap-6">

        {{-- Left: sprint list + velocity --}}
        <div class="space-y-6">
            <div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Sprints</p>
                <div class="space-y-2">
                    @foreach ($sprints as $sprint)
                        <a href="{{ route('sprints', ['sprint' => $sprint->id, 'tab' => $activeTab]) }}"
                           class="block bg-white border rounded-lg px-4 py-3 hover:border-gray-300
                            {{ $sprint->is($current) ? 'border-indigo-500 ring-1 ring-indigo-500' : 'border-gray-200' }}">
                            <div class="flex items-center justify-between">
                                <p class="font-semibold text-sm">{{ $sprint->name }}</p>
                                <span class="px-2 py-0.5 rounded text-xs {{ $sprintStatusColors[$sprint->status] }}">
                                    {{ $sprint->status }}
                                </span>
                            </div>
                            <p class="text-gray-500 text-xs mt-1">{{ $sprint->date_range }}</p>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-lg p-4">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Velocity (last 5)</p>
                <p class="text-sm">Avg: <span class="font-semibold">{{ $avgVelocity }} pts</span></p>
            </div>
        </div>

        {{-- Right: sprint detail --}}
        <div>
            <div class="bg-white border border-gray-200 rounded-lg p-5 mb-5">
                <div class="flex items-center justify-between mb-1">
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-bold">{{ $current->name }}</h2>
                        <span class="px-2 py-0.5 rounded text-xs {{ $sprintStatusColors[$current->status] }}">{{ $current->status }}</span>
                    </div>
                    <button onclick="document.getElementById('editSprintModal').showModal()"
                            class="border border-gray-200 text-sm px-3 py-1.5 rounded-md hover:bg-gray-50 flex items-center gap-1">
                        ✎ Edit
                    </button>
                </div>
                <p class="text-gray-500 text-sm mb-3">{{ $current->date_range }}</p>
                <p class="text-sm mb-5"><span class="text-gray-500">Goal:</span> {{ $current->goal }}</p>

                <div class="grid grid-cols-3 gap-4 mb-5">
                    <div>
                        <p class="text-xs text-gray-500 mb-1">Planned points</p>
                        <p class="text-xl font-bold">{{ $plannedPoints }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 mb-1">Completed</p>
                        <p class="text-xl font-bold">{{ $completedPoints }} / {{ $plannedPoints }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 mb-1">Capacity</p>
                        <p class="text-xl font-bold">{{ $plannedPoints }} / {{ $current->capacity }}</p>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                        <span>Sprint progress</span>
                        <span>{{ $current->progress_percent }}%</span>
                    </div>
                    <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full bg-indigo-500" style="width: {{ $current->progress_percent }}%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                        <span>Capacity used</span>
                        <span>{{ $current->capacity_percent }}%</span>
                    </div>
                    <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full bg-slate-900" style="width: {{ min($current->capacity_percent, 100) }}%"></div>
                    </div>
                </div>
            </div>

            {{-- Tabs --}}
            <div class="flex gap-1 border-b border-gray-200 mb-5">
                @foreach ($tabs as $key => $tab)
                    <a href="{{ route('sprints', ['tab' => $key, 'sprint' => $current->id]) }}"
                       class="px-4 py-2 text-sm {{ $activeTab === $key ? 'border-b-2 border-slate-900 font-medium' : 'text-gray-500 hover:text-gray-900' }}">
                        {{ $tab }}
                    </a>
                @endforeach
            </div>

            {{-- Sprint backlog / Available backlog --}}
            @if ($activeTab === 'backlog')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-semibold text-sm">In sprint ({{ $current->items->count() }})</h3>
                        <span class="text-gray-500 text-sm">{{ $plannedPoints }} pts</span>
                    </div>
                    <div class="space-y-3 max-h-96 overflow-y-auto">
                        @foreach ($current->items as $item)
                            <div class="flex items-center justify-between border-b border-gray-50 last:border-0 pb-3 last:pb-0">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium truncate">{{ $item->title }}</p>
                                    <div class="flex items-center gap-1 mt-1">
                                        @foreach ([$item->type, $item->status] as $tag)
                                            <span class="text-xs px-1.5 py-0.5 rounded {{ $tagColors[$tagKey($tag)] ?? 'bg-gray-100 text-gray-600' }}">{{ $tagKey($tag) }}</span>
                                        @endforeach
                                        <span class="text-xs text-gray-400">{{ $item->points }} pts</span>
                                    </div>
                                </div>
                                <select class="text-xs border border-gray-200 rounded-md px-2 py-1 shrink-0 ml-2">
                                    <option>Move to...</option>
                                    <option>Backlog</option>
                                    <option>Sprint 24</option>
                                </select>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <h3 class="font-semibold text-sm mb-3">Available backlog</h3>
                    <div class="space-y-3">
                        @foreach ($availableBacklog as $item)
                            <div class="flex items-center justify-between border-b border-gray-50 last:border-0 pb-3 last:pb-0">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-indigo-600 truncate">{{ $item->title }}</p>
                                    <div class="flex items-center gap-1 mt-1">
                                        @foreach ([$item->type, $item->priority] as $tag)
                                            <span class="text-xs px-1.5 py-0.5 rounded {{ $tagColors[$tagKey($tag)] ?? 'bg-gray-100 text-gray-600' }}">{{ $tagKey($tag) }}</span>
                                        @endforeach
                                        <span class="text-xs text-gray-400">{{ $item->points }} pts</span>
                                    </div>
                                </div>
                                <span class="text-gray-400 shrink-0 ml-2">→</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            @elseif ($activeTab === 'burndown')
                @include('partials.sprint-chart', ['days' => $burndownDays, 'series' => $burndownSeries])

            @elseif ($activeTab === 'burnup')
                @include('partials.sprint-chart', ['days' => $burndownDays, 'series' => $burnupSeries])

            @elseif ($activeTab === 'review')
                <div class="bg-white border border-gray-200 rounded-lg p-6">
                    <div class="space-y-5">
                        @foreach (['Summary', 'Demo notes', 'Stakeholder feedback'] as $field)
                            <div>
                                <label class="block text-sm font-medium mb-2">{{ $field }}</label>
                                <textarea rows="3" class="{{ $modalField }} resize-none"></textarea>
                            </div>
                        @endforeach
                    </div>

                    <button class="bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg px-4 py-2.5 text-sm font-semibold mt-6">
                        Save review
                    </button>
                </div>

            @elseif ($activeTab === 'retrospective')
                @php
                    $retroColumns = [
                        ['title' => 'What went well', 'color' => 'text-green-600'],
                        ['title' => 'What to improve', 'color' => 'text-red-600'],
                        ['title' => 'Action items', 'color' => 'text-slate-900'],
                    ];
                @endphp

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    @foreach ($retroColumns as $column)
                        <div class="bg-white border border-gray-200 rounded-lg p-5">
                            <p class="font-semibold text-sm mb-3 {{ $column['color'] }}">{{ $column['title'] }}</p>
                            <textarea rows="8" class="{{ $modalField }} resize-none"></textarea>
                        </div>
                    @endforeach
                </div>

                <button class="bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg px-4 py-2.5 text-sm font-semibold mt-5">
                    Save retrospective
                </button>

            @else
                <div class="bg-white border border-gray-200 rounded-lg py-12 text-center text-sm text-gray-400">
                    {{ $tabs[$activeTab] }} — not built yet.
                </div>
            @endif
        </div>
    </div>
    {{-- Edit sprint modal --}}
    <dialog id="editSprintModal" class="rounded-xl backdrop:bg-black/40"
            style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); margin: 0; width: 510px; max-width: 92vw;">
        <form method="post" action="{{ route('sprints.update', $current) }}" class="p-6">
            @csrf
            @method('PATCH')
            <div class="flex items-start justify-between mb-5">
                <h2 class="text-lg font-bold">Edit sprint</h2>
                <button onclick="document.getElementById('editSprintModal').close()"
                        class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Name</label>
                    <input type="text" name="name" value="{{ $current->name }}" class="{{ $modalField }}">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Goal</label>
                    <textarea name="goal" rows="3" class="{{ $modalField }} resize-none">{{ $current->goal }}</textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Start date</label>
                        <input type="date" name="start_date" value="{{ $current->start_date->toDateString() }}" class="{{ $modalField }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">End date</label>
                        <input type="date" name="end_date" value="{{ $current->end_date->toDateString() }}" class="{{ $modalField }}">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Capacity (points)</label>
                        <input type="number" name="capacity" value="{{ $current->capacity }}" class="{{ $modalField }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Status</label>
                        <select name="status" class="{{ $modalField }}">
                            @foreach (array_keys($sprintStatusColors) as $option)
                                <option {{ $option === $current->status ? 'selected' : '' }}>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between mt-6">
                <div class="flex gap-3 ml-auto">
                    <button type="button" onclick="document.getElementById('editSprintModal').close()"
                            class="border border-gray-200 rounded-lg px-4 py-2 text-sm font-medium hover:bg-gray-50">Cancel</button>
                    <button type="submit"
                            class="bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg px-4 py-2 text-sm font-semibold">Save</button>
                </div>
            </div>
        </form>

        {{-- Delete sits outside the update form — a form can't nest inside another. --}}
        <form method="POST" action="{{ route('sprints.destroy', $current) }}" class="px-6 pb-6 -mt-14"
              onsubmit="return confirm('Delete this sprint? Its items return to the backlog.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="bg-red-600 hover:bg-red-700 text-white rounded-lg px-4 py-2 text-sm font-semibold flex items-center gap-2">
                🗑 Delete
            </button>
        </form>
    </dialog>

    {{-- New sprint modal --}}
    <dialog id="newSprintModal" class="rounded-xl backdrop:bg-black/40" @if ($errors->any()) open @endif
            style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); margin: 0; width: 510px; max-width: 92vw;">
        <form method="POST" action="{{ route('sprints.store') }}" class="p-6">
            @csrf
            @if ($errors->any())
                <div class="bg-red-50 border border-red-200 rounded-md p-3 mb-4">
                    <ul class="text-xs text-red-700 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="flex items-start justify-between mb-5">
                <h2 class="text-lg font-bold">New sprint</h2>
                <button onclick="document.getElementById('newSprintModal').close()"
                        class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="Sprint 12" class="{{ $modalField }}">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Goal</label>
                    <textarea name="goal" rows="3" placeholder="What is this sprint focused on?" class="{{ $modalField }} resize-none">{{ old('goal') }}</textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Start date</label>
                        <input type="date" name="start_date" value="{{ old('start_date') }}" class="{{ $modalField }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">End date</label>
                        <input type="date" name="end_date" value="{{ old('end_date') }}" class="{{ $modalField }}">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Capacity (points)</label>
                        <input type="number" name="capacity" value="{{ old('capacity') }}" placeholder="e.g. 40" class="{{ $modalField }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Status</label>
                        <select name="status" class="{{ $modalField }}">
                            @foreach (array_keys($sprintStatusColors) as $option)
                                <option @selected(old('status') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="document.getElementById('newSprintModal').close()"
                        class="border border-gray-200 rounded-lg px-4 py-2 text-sm font-medium hover:bg-gray-50">Cancel</button>
                <button type="submit"
                        class="bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg px-4 py-2 text-sm font-semibold">Create</button>
            </div>
        </form>
    </dialog>
@endsection