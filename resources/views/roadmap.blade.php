@extends('layouts.app')

@php
    // Bar and marker positions are now real date maths, not hand-tuned percentages.
    $totalDays = max($timelineStart->diffInDays($timelineEnd), 1);

    $pct = function ($date) use ($timelineStart, $totalDays) {
        if (! $date) {
            return 0;
        }
        return round($timelineStart->diffInDays($date) / $totalDays * 100, 2);
    };

    $todayPct = $pct(now());

    $pieces = [
        ['icon' => '◎', 'name' => 'Objective', 'color' => 'text-indigo-600', 'text' => "The strategic goal —> why we're doing the work."],
        ['icon' => '⚐', 'name' => 'Theme',     'color' => 'text-blue-600',   'text' => "An initiative bucket —> what area we're investing in."],
        ['icon' => '🚀', 'name' => 'Release',  'color' => 'text-sky-600',    'text' => 'A planned version —> what actually ships.'],
        ['icon' => '⚑', 'name' => 'Milestone', 'color' => 'text-purple-600', 'text' => 'A date-based checkpoint —> when something important happens.'],
    ];

    $flow = [
        ['label' => 'Objectives', 'color' => 'text-indigo-600'],
        ['label' => 'Themes', 'color' => 'text-teal-600'],
        ['label' => 'Releases & Backlog items', 'color' => 'text-blue-600'],
        ['label' => 'Milestones', 'color' => 'text-purple-600'],
    ];

    // Quarterly view: group by the quarter each date falls in.
    $quarterOf = fn ($date) => 'Q' . ceil($date->month / 3) . ' ' . $date->year;

    $quarters = collect([$objectives->pluck('year'), [now()->year]])
        ->flatten()->unique()->sort()
        ->flatMap(fn ($year) => collect([1, 2, 3, 4])->map(fn ($q) => "Q{$q} {$year}"))
        ->values();

    $roadmapStatusBadge = [
        'Planned' => 'bg-gray-100 text-gray-600',
        'In Progress' => 'bg-blue-100 text-blue-700',
        'Released' => 'bg-green-100 text-green-700',
        'Upcoming' => 'bg-gray-100 text-gray-600',
        'At Risk' => 'bg-amber-100 text-amber-700',
        'Done' => 'bg-green-100 text-green-700',
        'On Track' => 'bg-green-100 text-green-700',
        'Draft' => 'bg-gray-100 text-gray-600',
    ];

    $modalField = 'w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500';

    // Modal dropdown options, pulled from the same collections the page renders.
    $themeNames = $themes->pluck('name');
    $releaseNames = $releases->pluck('name');
    $objectiveTitles = $objectives->pluck('title');
    $ownerOptions = ['Billy Rukanga', 'Phaisal', 'Samuel Mugisha', 'Gentle Mugisha', 'Vivian Komuhendo'];
@endphp

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold">Product Roadmap</h1>
            <p class="text-gray-500">Strategy → themes → releases. Plan, align, and track visually.</p>
        </div>
        <div class="flex gap-2">
            <button onclick="document.getElementById('objectiveModal').showModal()"
                    class="bg-slate-900 text-white text-sm px-3 py-2 rounded-md">+ Objective</button>
            <button onclick="document.getElementById('themeModal').showModal()"
                    class="border border-gray-200 text-sm px-3 py-2 rounded-md bg-white">+ Theme</button>
            <button onclick="document.getElementById('releaseModal').showModal()"
                    class="border border-gray-200 text-sm px-3 py-2 rounded-md bg-white">+ Release</button>
            <button onclick="document.getElementById('milestoneModal').showModal()"
                    class="border border-gray-200 text-sm px-3 py-2 rounded-md bg-white">+ Milestone</button>
        </div>
    </div>

    {{-- Explainer --}}

    <details open id="roadmap-explainer" class="group bg-white border border-gray-200 rounded-xl p-5 mb-6">
        <summary class="flex items-center justify-between cursor-pointer list-none">
            <span class="flex items-center gap-2 font-semibold text-sm">
                <span class="text-gray-400">ⓘ</span> How roadmap pieces fit together
            </span>
            <span class="flex items-center gap-3 text-gray-400">
                <span class="group-open:rotate-180 transition-transform">⌃</span>
                <span onclick="event.preventDefault(); document.getElementById('roadmap-explainer').classList.add('hidden')"
                      class="hover:text-gray-600" title="Hide">👁</span>
            </span>
        </summary>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-5">
            @foreach ($pieces as $piece)
                <div class="border border-gray-200 rounded-lg p-4">
                    <p class="flex items-center gap-2 font-semibold text-sm mb-2">
                        <span class="{{ $piece['color'] }}">{{ $piece['icon'] }}</span> {{ $piece['name'] }}
                    </p>
                    <p class="text-sm text-gray-500 leading-relaxed">{{ $piece['text'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-2 mt-5 text-sm">
            <span class="font-semibold">Relationship flow:</span>
            @foreach ($flow as $i => $step)
                @if ($i > 0)
                    <span class="text-gray-300">→</span>
                @endif
                <span class="{{ $step['color'] }}">{{ $step['label'] }}</span>
            @endforeach
        </div>
    </details>

    {{-- Tabs --}}
    <div class="flex gap-1 border-b border-gray-200 mb-5 overflow-x-auto">
        @foreach ($tabs as $key => $tab)
            <div class="relative group">
                <a href="{{ route('roadmap', ['tab' => $key]) }}"
                   class="block px-4 py-2 text-sm whitespace-nowrap {{ $activeTab === $key ? 'border-b-2 border-slate-900 font-medium' : 'text-gray-500 hover:text-gray-900' }}">
                    {{ $tab['label'] }}
                </a>
                <span class="pointer-events-none absolute left-0 bottom-full mb-1 hidden group-hover:block z-10
                             w-64 bg-indigo-900 text-white text-xs rounded-md px-3 py-2 text-center shadow-lg">
                    {{ $tab['hint'] }}
                </span>
            </div>
        @endforeach
    </div>

    {{-- Gantt --}}
    @if ($activeTab === 'timeline')
    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
        <div class="grid" style="grid-template-columns: 220px 1fr;">

            {{-- Header row --}}
            <div class="border-b border-r border-gray-100 px-4 py-3 text-xs font-medium text-gray-500">Track</div>
            <div class="relative border-b border-gray-100 py-3">
                <div class="flex">
                    @foreach ($months as $month)
                        <div class="flex-1 text-xs text-gray-500 text-center">{{ $month }}</div>
                    @endforeach
                </div>
            </div>

            {{-- THEMES section label --}}
            <div class="border-b border-r border-gray-100 bg-gray-50 px-4 py-2 text-xs font-semibold text-gray-500 tracking-wider">THEMES</div>
            <div class="border-b border-gray-100 bg-gray-50"></div>

            @foreach ($themes as $theme)
                <div class="border-b border-r border-gray-100 px-4 py-4">
                    <p class="text-sm font-medium">{{ $theme->name }}</p>
                    <p class="text-xs text-gray-400">Initiative</p>
                </div>
                <div class="relative border-b border-gray-100 py-4">
                    {{-- gridlines --}}
                    <div class="absolute inset-0 flex">
                        @foreach ($months as $m)
                            <div class="flex-1 border-r border-gray-50"></div>
                        @endforeach
                    </div>
                    {{-- today line --}}
                    <div class="absolute top-0 bottom-0 border-l border-indigo-300" style="left: {{ $todayPct }}%;"></div>
                    {{-- bar --}}
                    <div class="absolute h-6 rounded-full flex items-center px-2"
                         style="left: {{ $pct($theme->start_date) }}%; width: {{ max($pct($theme->end_date) - $pct($theme->start_date), 1) }}%; top: 8px; background: {{ $theme->color }};">
                        <span class="text-white text-xs font-medium truncate">{{ $theme->name }}</span>
                    </div>
                </div>
            @endforeach

            {{-- RELEASES section label --}}
            <div class="border-b border-r border-gray-100 bg-gray-50 px-4 py-2 text-xs font-semibold text-gray-500 tracking-wider">RELEASES</div>
            <div class="border-b border-gray-100 bg-gray-50"></div>

            @foreach ($releases as $release)
                <div class="border-b border-r border-gray-100 px-4 py-4">
                    <p class="text-sm font-medium">{{ $release->name }}</p>
                    <p class="text-xs text-gray-400">{{ $release->status }}</p>
                </div>
                <div class="relative border-b border-gray-100 py-4">
                    <div class="absolute inset-0 flex">
                        @foreach ($months as $m)
                            <div class="flex-1 border-r border-gray-50"></div>
                        @endforeach
                    </div>
                    <div class="absolute top-0 bottom-0 border-l border-indigo-300" style="left: {{ $todayPct }}%;"></div>
                    <div class="absolute w-6 h-6 rounded-full bg-blue-500 flex items-center justify-center -ml-3"
                         style="left: {{ $pct($release->target_date) }}%; top: 8px;">
                        <span class="text-white text-xs font-bold">v</span>
                    </div>
                </div>
            @endforeach

            {{-- MILESTONES row --}}
            <div class="border-r border-gray-100 px-4 py-4">
                <p class="text-sm font-medium">Milestones</p>
            </div>
            <div class="relative py-4">
                <div class="absolute inset-0 flex">
                    @foreach ($months as $m)
                        <div class="flex-1 border-r border-gray-50"></div>
                    @endforeach
                </div>
                <div class="absolute top-0 bottom-0 border-l border-indigo-300" style="left: {{ $todayPct }}%;"></div>
                @foreach ($milestones as $milestone)
                    <div class="absolute flex flex-col items-center" style="left: {{ $pct($milestone->date) }}%; top: 4px;">
                        <span class="text-indigo-600">▾</span>
                        <span class="text-[10px] text-gray-500 whitespace-nowrap -ml-6">{{ $milestone->name }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <p class="text-xs text-gray-400 mt-3">
        Bars show themes, releases, and backlog items with target dates. Milestones anchor the bottom lane.
    </p>

    @elseif ($activeTab === 'quarterly')
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5">
            @foreach ($quarters as $quarter)
                @php
                    $quarterReleases = $releases->filter(fn ($r) => $r->target_date && $quarterOf($r->target_date) === $quarter);
                    $quarterMilestones = $milestones->filter(fn ($m) => $m->date && $quarterOf($m->date) === $quarter);
                    $quarterObjectives = $objectives->filter(fn ($o) =>
                        $o->quarter === 'Full year'
                            ? str_contains($quarter, (string) $o->year)
                            : "{$o->quarter} {$o->year}" === $quarter
                    );
                @endphp

                @if ($quarterReleases->count() || $quarterMilestones->count() || $quarterObjectives->count())
                    <div class="bg-white border border-gray-200 rounded-xl p-5">
                        <h2 class="font-bold mb-5">{{ $quarter }}</h2>

                        <div class="space-y-5">
                            <div>
                                <p class="flex items-center gap-2 text-sm font-medium mb-2"><span class="text-indigo-600">◎</span> Objectives</p>
                                @forelse ($quarterObjectives as $objective)
                                    <div class="flex items-center justify-between gap-2 py-1.5 text-sm">
                                        <span class="truncate">{{ $objective->title }}</span>
                                        <span class="px-2 py-0.5 rounded text-xs shrink-0 {{ $roadmapStatusBadge[$objective->status] ?? 'bg-gray-100 text-gray-600' }}">{{ $objective->status }}</span>
                                    </div>
                                @empty
                                    <p class="text-sm text-gray-400 italic">Nothing yet.</p>
                                @endforelse
                            </div>

                            <div>
                                <p class="flex items-center gap-2 text-sm font-medium mb-2"><span class="text-indigo-600">🚀</span> Releases</p>
                                @forelse ($quarterReleases as $release)
                                    <div class="flex items-center justify-between gap-2 py-1.5 text-sm">
                                        <span class="truncate">{{ $release->name }}</span>
                                        <span class="flex items-center gap-2 shrink-0">
                                            <span class="text-xs text-gray-500">{{ $release->target_date->toDateString() }}</span>
                                            <span class="px-2 py-0.5 rounded text-xs {{ $roadmapStatusBadge[$release->status] ?? 'bg-gray-100 text-gray-600' }}">{{ $release->status }}</span>
                                        </span>
                                    </div>
                                @empty
                                    <p class="text-sm text-gray-400 italic">Nothing yet.</p>
                                @endforelse
                            </div>

                            <div>
                                <p class="flex items-center gap-2 text-sm font-medium mb-2"><span class="text-indigo-600">⚑</span> Milestones</p>
                                @forelse ($quarterMilestones as $milestone)
                                    <div class="flex items-center justify-between gap-2 py-1.5 text-sm">
                                        <span class="truncate">{{ $milestone->name }}</span>
                                        <span class="flex items-center gap-2 shrink-0">
                                            <span class="text-xs text-gray-500">{{ $milestone->date->toDateString() }}</span>
                                            <span class="px-2 py-0.5 rounded text-xs {{ $roadmapStatusBadge[$milestone->status] ?? 'bg-gray-100 text-gray-600' }}">{{ $milestone->status }}</span>
                                        </span>
                                    </div>
                                @empty
                                    <p class="text-sm text-gray-400 italic">Nothing yet.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @elseif ($activeTab === 'releases')
        <div class="space-y-5">
            @foreach ($releases as $release)
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <div class="flex items-start justify-between mb-1">
                        <div class="flex items-center gap-2">
                            <span class="text-sky-600">🚀</span>
                            <h3 class="font-semibold">{{ $release->name }}</h3>
                            <span class="px-2 py-0.5 rounded-full text-xs {{ $roadmapStatusBadge[$release->status] ?? 'bg-gray-100 text-gray-600' }}">
                                {{ $release->status }}
                            </span>
                        </div>
                        <div class="flex items-start gap-3">
                            <div class="text-right text-xs text-gray-500">
                                <p>Target: {{ $release->target_date?->toDateString() ?? '—' }}</p>
                                <p>{{ $release->items_done }}/{{ $release->items_total }} items done</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('roadmap', ['tab' => 'releases', 'edit' => $release->id]) }}"
                                   class="text-gray-400 hover:text-gray-600">✎</a>
                                <form method="post" action="{{ route('roadmap.releases.destroy', $release) }}"
                                      onsubmit="return confirm('delete this release? this cannot be undone.')">
                                    @csrf
                                    @method('delete')
                                    <button type="submit" class="text-gray-400 hover:text-red-600">🗑</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <p class="text-gray-500 text-sm mb-4">{{ $release->description }}</p>

                    <div class="flex flex-wrap items-center gap-2 mb-4">
                        @foreach ($release->milestones as $milestone)
                            <span class="flex items-center gap-1 text-xs bg-gray-50 border border-gray-200 rounded-full px-3 py-1">
                                <span class="text-purple-500">📍</span>
                                {{ $milestone->name }} · {{ $milestone->date?->toDateString() }}
                            </span>
                        @endforeach

                        <button onclick="document.getElementById('milestoneReleaseSelect').value='{{ $release->id }}'; document.getElementById('milestoneModal').showModal()"
                                class="text-xs text-gray-500 underline decoration-dotted hover:text-gray-700">
                            {{ $release->milestones->count() ? '+ milestone' : '+ Add milestone' }}
                        </button>
                    </div>

                    <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full bg-indigo-900" style="width: {{ $release->progress_percent }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>


    @elseif ($activeTab === 'milestones')
        <div class="space-y-4">
            @foreach ($milestones as $milestone)
                <div class="bg-white border border-gray-200 rounded-xl p-5 flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex items-center flex-wrap gap-2 mb-1">
                            <span class="text-purple-500 shrink-0">📍</span>
                            <h3 class="font-semibold">{{ $milestone->name }}</h3>
                            <span class="px-2 py-0.5 rounded-full text-xs {{ $roadmapStatusBadge[$milestone->status] ?? 'bg-gray-100 text-gray-600' }}">
                                {{ $milestone->status }}
                            </span>
                            @if ($milestone->release)
                                <span class="px-2 py-0.5 rounded-full text-xs bg-blue-50 text-blue-700">{{ $milestone->release->name }}</span>
                            @endif
                            @if ($milestone->theme)
                                <span class="px-2 py-0.5 rounded-full text-xs border" style="color: {{ $milestone->theme->color }}; border-color: {{ $milestone->theme->color }};">
                                    {{ $milestone->theme->name }}
                                </span>
                            @endif
                        </div>
                        <p class="text-gray-500 text-sm">{{ $milestone->description }}</p>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <span class="text-sm text-gray-500">{{ $milestone->date?->toDateString() ?? '—' }}</span>
                        <a href="{{ route('roadmap', ['tab' => 'milestones', 'edit' => $milestone->id]) }}"
                           class="text-gray-400 hover:text-gray-600">✎</a>
                        <form method="POST" action="{{ route('roadmap.milestones.destroy', $milestone) }}"
                              onsubmit="return confirm('Delete this milestone? This cannot be undone.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-gray-400 hover:text-red-600">🗑</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

    @elseif ($activeTab === 'themes')
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach ($themes->sortBy('name') as $theme)
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background: {{ $theme->color }}"></span>
                            <span class="text-gray-400">⚐</span>
                            <h3 class="font-semibold truncate">{{ $theme->name }}</h3>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('roadmap', ['tab' => 'themes', 'edit' => $theme->id]) }}"
                               class="text-gray-400 hover:text-gray-600">✎</a>
                            <form method="post" action="{{ route('roadmap.themes.destroy', $theme) }}"
                                  onsubmit="return confirm('delete this theme? this cannot be undone.')">
                                @csrf
                                @method('delete')
                                <button type="submit" class="text-gray-400 hover:text-red-600">🗑</button>
                            </form>
                        </div>
                    </div>
                    <p class="text-gray-500 text-sm mb-3">{{ $theme->description }}</p>

                    <p class="text-xs text-gray-500 mb-1">
                        <span class="text-indigo-500">◎</span>
                        Aligned to: <span class="text-indigo-600 font-medium">{{ $theme->objective?->title ?? 'None' }}</span>
                    </p>
                    <p class="text-xs text-gray-500 mb-1">
                        {{ $theme->start_date?->toDateString() ?? '—' }} → {{ $theme->end_date?->toDateString() ?? '—' }}
                    </p>
                    <p class="text-xs text-gray-500">{{ $theme->items->count() }} work items</p>
                </div>
            @endforeach
        </div>

    @elseif ($activeTab === 'objectives')
        <div class="space-y-4">
            @foreach ($objectives as $objective)
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <div class="flex items-start justify-between mb-1">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="text-indigo-600">◎</span>
                            <h3 class="font-semibold truncate">{{ $objective->title }}</h3>
                            <span class="px-2 py-0.5 rounded-full text-xs shrink-0 {{ $roadmapStatusBadge[$objective->status] ?? 'bg-gray-100 text-gray-600' }}">
                                {{ $objective->status }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('roadmap', ['tab' => 'objectives', 'edit' => $objective->id]) }}"
                               class="text-gray-400 hover:text-gray-600">✎</a>
                            <form method="POST" action="{{ route('roadmap.objectives.destroy', $objective) }}"
                                  onsubmit="return confirm('Delete this objective? Aligned themes will be unlinked.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-gray-400 hover:text-red-600">🗑</button>
                            </form>
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 mb-3">
                        {{ $objective->period }} · {{ $objective->themes->count() }} {{ Str::plural('theme', $objective->themes->count()) }} aligned
                    </p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($objective->themes as $theme)
                            <span class="px-2 py-0.5 rounded-full text-xs border" style="color: {{ $theme->color }}; border-color: {{ $theme->color }};">
                                {{ $theme->name }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>


    @elseif ($activeTab === 'portfolio')
        @php
            $onTrack = $objectives->where('status', 'On Track')->count();
            $shipped = $releases->where('status', 'Released')->count();
            $completedMilestones = $milestones->where('status', 'Done')->count();
        @endphp

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <p class="text-xs text-gray-500 tracking-wide mb-2">OBJECTIVES</p>
                <p class="text-2xl font-bold mb-1">{{ $objectives->count() }}</p>
                <p class="text-xs text-gray-500">{{ $onTrack }} on track</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <p class="text-xs text-gray-500 tracking-wide mb-2">THEMES</p>
                <p class="text-2xl font-bold mb-1">{{ $themes->count() }}</p>
                <p class="text-xs text-gray-500">active initiatives</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <p class="text-xs text-gray-500 tracking-wide mb-2">RELEASES</p>
                <p class="text-2xl font-bold mb-1">{{ $releases->count() }}</p>
                <p class="text-xs text-gray-500">{{ $shipped }} shipped</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <p class="text-xs text-gray-500 tracking-wide mb-2">MILESTONES</p>
                <p class="text-2xl font-bold mb-1">{{ $milestones->count() }}</p>
                <p class="text-xs text-gray-500">{{ $completedMilestones }} completed</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            @foreach ($objectives as $objective)
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-indigo-600">◎</span>
                        <h3 class="font-semibold">{{ $objective->title }}</h3>
                        <span class="ml-auto text-xs text-gray-500 shrink-0">{{ $objective->progress_percent }}%</span>
                    </div>
                    <p class="text-xs text-gray-500 mb-3">
                        {{ $objective->themes->count() }} {{ Str::plural('theme', $objective->themes->count()) }}
                        · {{ $objective->items_total }} items
                        · {{ $objective->items_done }} done
                    </p>

                    {{-- Stacked bar: one segment per theme, sized by its share of completed work --}}
                    <div class="h-2 bg-gray-100 rounded-full overflow-hidden flex mb-3">
                        @if ($objective->items_total > 0)
                            @foreach ($objective->themes as $theme)
                                @php
                                    $done = $theme->items->where('status', 'Done')->count();
                                    $segmentWidth = round($done / $objective->items_total * 100, 2);
                                @endphp
                                @if ($segmentWidth > 0)
                                    <div class="h-full" style="width: {{ $segmentWidth }}%; background: {{ $theme->color }};"></div>
                                @endif
                            @endforeach
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @foreach ($objective->themes as $theme)
                            <span class="px-2 py-0.5 rounded-full text-xs border" style="color: {{ $theme->color }}; border-color: {{ $theme->color }};">
                                {{ $theme->name }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

    @else
        <div class="bg-white border border-gray-200 rounded-lg py-12 text-center text-sm text-gray-400">
            {{ $tabs[$activeTab]['label'] }} — not built yet.
        </div>
    @endif

    @php
        $dialogStyle = 'position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); margin: 0; width: 510px; max-width: 92vw;';
    @endphp
    

    {{-- Edit objective --}}
    @if ($editObjective)
    <dialog id="editObjectiveModal" class="rounded-xl backdrop:bg-black/40" open style="{{ $dialogStyle }}">
        <form method="POST" action="{{ route('roadmap.objectives.update', $editObjective) }}" class="p-6">
            @csrf
            @method('PATCH')
            <div class="flex items-start justify-between mb-5">
                <h2 class="text-lg font-bold">Edit strategic objective</h2>
                <a href="{{ route('roadmap', ['tab' => 'objectives']) }}"
                   class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</a>
            </div>

            @if ($errors->objectiveEdit->any())
                <div class="bg-red-50 border border-red-200 rounded-md p-3 mb-4">
                    <ul class="text-xs text-red-700 space-y-1">
                        @foreach ($errors->objectiveEdit->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Title</label>
                    <input type="text" name="title" value="{{ old('title', $editObjective->title) }}" class="{{ $modalField }}">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Description</label>
                    <textarea name="description" rows="3" class="{{ $modalField }} resize-none">{{ old('description', $editObjective->description) }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Year</label>
                        <input type="number" name="year" value="{{ old('year', $editObjective->year) }}" class="{{ $modalField }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Quarter</label>
                        <select name="quarter" class="{{ $modalField }}">
                            @foreach (['Full year', 'Q1', 'Q2', 'Q3', 'Q4'] as $option)
                                <option @selected(old('quarter', $editObjective->quarter) === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 mt-6">
                <a href="{{ route('roadmap', ['tab' => 'objectives']) }}"
                   class="border border-gray-200 rounded-lg px-4 py-2 text-sm font-medium hover:bg-gray-50">Cancel</a>
                <button type="submit"
                        class="bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg px-4 py-2 text-sm font-semibold">Save changes</button>
            </div>
        </form>
    </dialog>
    @endif

    
    {{-- New objective --}}
    <dialog id="objectiveModal" class="rounded-xl backdrop:bg-black/40" @if ($errors->objective->any()) open @endif style="{{ $dialogStyle }}">
        <form method="POST" action="{{ route('roadmap.objectives.store') }}" class="p-6">
            @csrf
            <div class="flex items-start justify-between mb-5">
                <h2 class="text-lg font-bold">New strategic objective</h2>
                <button onclick="document.getElementById('objectiveModal').close()"
                        class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>

            @if ($errors->objective->any())
                <div class="bg-red-50 border border-red-200 rounded-md p-3 mb-4">
                    <ul class="text-xs text-red-700 space-y-1">
                        @foreach ($errors->objective->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Title</label>
                    <input type="text" name="title" value="{{ old('title', '', 'objective') }}" class="{{ $modalField }}">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Description</label>
                    <textarea name="description" rows="3" class="{{ $modalField }} resize-none">{{ old('description') }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Year</label>
                        <input type="number" name="year" value="{{ old('year', now()->year) }}" class="{{ $modalField }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Quarter</label>
                        <select name="quarter" class="{{ $modalField }}">
                            @foreach (['Full year', 'Q1', 'Q2', 'Q3', 'Q4'] as $option)
                                <option @selected(old('quarter') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="document.getElementById('objectiveModal').close()"
                        class="border border-gray-200 rounded-lg px-4 py-2 text-sm font-medium hover:bg-gray-50">Cancel</button>
                <button type="submit"
                        class="bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg px-4 py-2 text-sm font-semibold">Create</button>
            </div>
        </form>
    </dialog>
    


    {{-- Edit theme --}}
    @if ($editTheme)
    <dialog id="editThemeModal" class="rounded-xl backdrop:bg-black/40" open style="{{ $dialogStyle }}">
        <form method="POST" action="{{ route('roadmap.themes.update', $editTheme) }}" class="p-6">
            @csrf
            @method('PATCH')
            <div class="flex items-start justify-between mb-5">
                <h2 class="text-lg font-bold">Edit theme / initiative</h2>
                <a href="{{ route('roadmap', ['tab' => 'themes']) }}"
                   class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</a>
            </div>

            @if ($errors->themeEdit->any())
                <div class="bg-red-50 border border-red-200 rounded-md p-3 mb-4">
                    <ul class="text-xs text-red-700 space-y-1">
                        @foreach ($errors->themeEdit->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Name</label>
                    <input type="text" name="name" value="{{ old('name', $editTheme->name) }}" class="{{ $modalField }}">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Description</label>
                    <textarea name="description" rows="3" class="{{ $modalField }} resize-none">{{ old('description', $editTheme->description) }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Aligned to objective</label>
                        <select name="objective_id" class="{{ $modalField }}">
                            <option value="">None</option>
                            @foreach ($objectives as $objective)
                                <option value="{{ $objective->id }}" @selected(old('objective_id', $editTheme->objective_id) == $objective->id)>{{ $objective->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Color</label>
                        <input type="color" name="color" value="{{ old('color', $editTheme->color) }}" class="w-full h-[38px] border border-gray-200 rounded-lg px-1 cursor-pointer">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Start</label>
                        <input type="date" name="start_date" value="{{ old('start_date', $editTheme->start_date?->toDateString()) }}" class="{{ $modalField }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">End</label>
                        <input type="date" name="end_date" value="{{ old('end_date', $editTheme->end_date?->toDateString()) }}" class="{{ $modalField }}">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 mt-6">
                <a href="{{ route('roadmap', ['tab' => 'themes']) }}"
                   class="border border-gray-200 rounded-lg px-4 py-2 text-sm font-medium hover:bg-gray-50">Cancel</a>
                <button type="submit"
                        class="bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg px-4 py-2 text-sm font-semibold">Save changes</button>
            </div>
        </form>
    </dialog>
    @endif


    {{-- New theme --}}
    <dialog id="themeModal" class="rounded-xl backdrop:bg-black/40" @if ($errors->theme->any()) open @endif style="{{ $dialogStyle }}">
        <form method="POST" action="{{ route('roadmap.themes.store') }}" class="p-6">
            @csrf
            <div class="flex items-start justify-between mb-5">
                <h2 class="text-lg font-bold">New theme / initiative</h2>
                <button onclick="document.getElementById('themeModal').close()"
                        class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>

            @if ($errors->theme->any())
                <div class="bg-red-50 border border-red-200 rounded-md p-3 mb-4">
                    <ul class="text-xs text-red-700 space-y-1">
                        @foreach ($errors->theme->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="{{ $modalField }}">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Description</label>
                    <textarea name="description" rows="3" class="{{ $modalField }} resize-none">{{ old('description') }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Aligned to objective</label>
                        <select name="objective_id" class="{{ $modalField }}">
                            <option value="">None</option>
                            @foreach ($objectives as $objective)
                                <option value="{{ $objective->id }}" @selected(old('objective_id') == $objective->id)>{{ $objective->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Color</label>
                        <input type="color" name="color" value="{{ old('color', '#6366f1') }}" class="w-full h-[38px] border border-gray-200 rounded-lg px-1 cursor-pointer">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Start</label>
                        <input type="date" name="start_date" value="{{ old('start_date') }}" class="{{ $modalField }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">End</label>
                        <input type="date" name="end_date" value="{{ old('end_date') }}" class="{{ $modalField }}">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="document.getElementById('themeModal').close()"
                        class="border border-gray-200 rounded-lg px-4 py-2 text-sm font-medium hover:bg-gray-50">Cancel</button>
                <button type="submit"
                        class="bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg px-4 py-2 text-sm font-semibold">Create</button>
            </div>
        </form>
    </dialog>
    

    {{-- Edit release --}}
    @if ($editRelease)
    <dialog id="editReleaseModal" class="rounded-xl backdrop:bg-black/40" open style="{{ $dialogStyle }}">
        <form method="POST" action="{{ route('roadmap.releases.update', $editRelease) }}" class="p-6">
            @csrf
            @method('PATCH')
            <div class="flex items-start justify-between mb-5">
                <h2 class="text-lg font-bold">Edit release</h2>
                <a href="{{ route('roadmap', ['tab' => 'releases']) }}"
                   class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</a>
            </div>

            @if ($errors->releaseEdit->any())
                <div class="bg-red-50 border border-red-200 rounded-md p-3 mb-4">
                    <ul class="text-xs text-red-700 space-y-1">
                        @foreach ($errors->releaseEdit->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Name (e.g. v1.2, Spring Release)</label>
                    <input type="text" name="name" value="{{ old('name', $editRelease->name) }}" class="{{ $modalField }}">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Description</label>
                    <textarea name="description" rows="3" class="{{ $modalField }} resize-none">{{ old('description', $editRelease->description) }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Target date</label>
                        <input type="date" name="target_date" value="{{ old('target_date', $editRelease->target_date?->toDateString()) }}" class="{{ $modalField }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Released on</label>
                        <input type="date" name="released_on" value="{{ old('released_on', $editRelease->released_on?->toDateString()) }}" class="{{ $modalField }}">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Status</label>
                    <select name="status" class="{{ $modalField }}">
                        @foreach (['Planned', 'In Progress', 'Released'] as $option)
                            <option @selected(old('status', $editRelease->status) === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex justify-end gap-3 mt-6">
                <a href="{{ route('roadmap', ['tab' => 'releases']) }}"
                   class="border border-gray-200 rounded-lg px-4 py-2 text-sm font-medium hover:bg-gray-50">Cancel</a>
                <button type="submit"
                        class="bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg px-4 py-2 text-sm font-semibold">Save changes</button>
            </div>
        </form>
    </dialog>
    @endif

    {{-- Plan new release --}}
    <dialog id="releaseModal" class="rounded-xl backdrop:bg-black/40" @if ($errors->release->any()) open @endif style="{{ $dialogStyle }}">
        <form method="POST" action="{{ route('roadmap.releases.store') }}" class="p-6">
            @csrf
            <div class="flex items-start justify-between mb-5">
                <h2 class="text-lg font-bold">Plan new release</h2>
                <button onclick="document.getElementById('releaseModal').close()"
                        class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>

            @if ($errors->release->any())
                <div class="bg-red-50 border border-red-200 rounded-md p-3 mb-4">
                    <ul class="text-xs text-red-700 space-y-1">
                        @foreach ($errors->release->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Name (e.g. v1.2, Spring Release)</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="{{ $modalField }}">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Description</label>
                    <textarea name="description" rows="3" class="{{ $modalField }} resize-none">{{ old('description') }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Target date</label>
                        <input type="date" name="target_date" value="{{ old('target_date') }}" class="{{ $modalField }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Released on</label>
                        <input type="date" name="released_on" value="{{ old('released_on') }}" class="{{ $modalField }}">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Status</label>
                    <select name="status" class="{{ $modalField }}">
                        @foreach (['Planned', 'In Progress', 'Released'] as $option)
                            <option @selected(old('status') === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="document.getElementById('releaseModal').close()"
                        class="border border-gray-200 rounded-lg px-4 py-2 text-sm font-medium hover:bg-gray-50">Cancel</button>
                <button type="submit"
                        class="bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg px-4 py-2 text-sm font-semibold">Create</button>
            </div>
        </form>
    </dialog>
    


    {{-- Edit milestone --}}
    @if ($editMilestone)
    <dialog id="editMilestoneModal" class="rounded-xl backdrop:bg-black/40" open style="{{ $dialogStyle }}">
        <form method="POST" action="{{ route('roadmap.milestones.update', $editMilestone) }}" class="p-6">
            @csrf
            @method('PATCH')
            <div class="flex items-start justify-between mb-5">
                <h2 class="text-lg font-bold">Edit milestone</h2>
                <a href="{{ route('roadmap', ['tab' => 'milestones']) }}"
                   class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</a>
            </div>

            @if ($errors->milestoneEdit->any())
                <div class="bg-red-50 border border-red-200 rounded-md p-3 mb-4">
                    <ul class="text-xs text-red-700 space-y-1">
                        @foreach ($errors->milestoneEdit->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Name</label>
                    <input type="text" name="name" value="{{ old('name', $editMilestone->name) }}" class="{{ $modalField }}">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Description</label>
                    <textarea name="description" rows="3" class="{{ $modalField }} resize-none">{{ old('description', $editMilestone->description) }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Date</label>
                        <input type="date" name="date" value="{{ old('date', $editMilestone->date?->toDateString()) }}" class="{{ $modalField }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Status</label>
                        <select name="status" class="{{ $modalField }}">
                            @foreach (['Upcoming', 'In Progress', 'At Risk', 'Done'] as $option)
                                <option @selected(old('status', $editMilestone->status) === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Release</label>
                        <select name="release_id" class="{{ $modalField }}">
                            <option value="">None</option>
                            @foreach ($releases as $release)
                                <option value="{{ $release->id }}" @selected(old('release_id', $editMilestone->release_id) == $release->id)>{{ $release->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Theme</label>
                        <select name="theme_id" class="{{ $modalField }}">
                            <option value="">None</option>
                            @foreach ($themes as $theme)
                                <option value="{{ $theme->id }}" @selected(old('theme_id', $editMilestone->theme_id) == $theme->id)>{{ $theme->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 mt-6">
                <a href="{{ route('roadmap', ['tab' => 'milestones']) }}"
                   class="border border-gray-200 rounded-lg px-4 py-2 text-sm font-medium hover:bg-gray-50">Cancel</a>
                <button type="submit"
                        class="bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg px-4 py-2 text-sm font-semibold">Save changes</button>
            </div>
        </form>
    </dialog>
    @endif

    {{-- New milestone --}}
    <dialog id="milestoneModal" class="rounded-xl backdrop:bg-black/40" @if ($errors->milestone->any()) open @endif style="{{ $dialogStyle }}">
        <form method="POST" action="{{ route('roadmap.milestones.store') }}" class="p-6">
            @csrf
            <div class="flex items-start justify-between mb-5">
                <h2 class="text-lg font-bold">New milestone</h2>
                <button onclick="document.getElementById('milestoneModal').close()"
                        class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>

            @if ($errors->milestone->any())
                <div class="bg-red-50 border border-red-200 rounded-md p-3 mb-4">
                    <ul class="text-xs text-red-700 space-y-1">
                        @foreach ($errors->milestone->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="{{ $modalField }}">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Description</label>
                    <textarea name="description" rows="3" class="{{ $modalField }} resize-none">{{ old('description') }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Date</label>
                        <input type="date" name="date" value="{{ old('date') }}" class="{{ $modalField }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Status</label>
                        <select name="status" class="{{ $modalField }}">
                            @foreach (['Upcoming', 'In Progress', 'At Risk', 'Done'] as $option)
                                <option @selected(old('status') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Release</label>
                        <select name="release_id" id="milestoneReleaseSelect" class="{{ $modalField }}">
                            <option value="">None</option>
                            @foreach ($releases as $release)
                                <option value="{{ $release->id }}" @selected(old('release_id') == $release->id)>{{ $release->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Theme</label>
                        <select name="theme_id" class="{{ $modalField }}">
                            <option value="">None</option>
                            @foreach ($themes as $theme)
                                <option value="{{ $theme->id }}" @selected(old('theme_id') == $theme->id)>{{ $theme->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="document.getElementById('milestoneModal').close()"
                        class="border border-gray-200 rounded-lg px-4 py-2 text-sm font-medium hover:bg-gray-50">Cancel</button>
                <button type="submit"
                        class="bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg px-4 py-2 text-sm font-semibold">Create</button>
            </div>
        </form>
    </dialog>
@endsection