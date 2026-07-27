@extends('layouts.app')

@php
    // $stats and $flow come from MetricsController. Definitions are static copy.
    $definitions = [
        ['title' => 'Total backlog', 'text' => 'All items created, including open, done, and cancelled work.'],
        ['title' => 'Backlog growth (30d)', 'text' => 'Items created minus items completed in the last 30 days. Positive growth means the backlog is expanding.'],
        ['title' => 'Completion rate', 'text' => 'Share of all backlog items that have reached done status.'],
        ['title' => 'Lead time', 'text' => 'Average days from creation to completion. Measures total time from request to delivery.'],
        ['title' => 'Cycle time', 'text' => 'Average days from when work starts (in progress) until it is done. Measures active delivery speed.'],
        ['title' => 'Velocity', 'text' => 'Average story points completed across completed sprints.'],
        ['title' => 'Sprint success rate', 'text' => 'Percentage of sprints where completed points reached at least 80% of committed points.'],
        ['title' => 'Technical debt', 'text' => 'Percentage of open backlog items classified as technical debt.'],
        ['title' => 'Feature completion', 'text' => 'Percentage of feature items that have been completed.'],
        ['title' => 'Escaped defects (30d)', 'text' => 'Bugs created in the last 30 days. A proxy for defects found after work was considered complete.'],
    ];
@endphp

@section('content')
    <h1 class="text-2xl font-bold">Product metrics</h1>
    <p class="text-gray-500 mb-6">Delivery health across backlog and sprints.</p>

    {{-- Stat cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 mb-6">
        @foreach ($stats as $stat)
            <div class="bg-white rounded-lg border border-gray-200 p-4">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-xs text-gray-500">{{ $stat['label'] }}</p>
                    <span class="text-gray-400">{{ $stat['icon'] }}</span>
                </div>
                <p class="text-xl font-bold mb-1">{{ $stat['value'] }}</p>
                <p class="text-xs text-indigo-600">{{ $stat['sub'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- About the backlog metrics --}}
    <details open class="bg-white border border-gray-200 rounded-lg p-5 mb-6">
        <summary class="flex items-center justify-between cursor-pointer list-none">
            <span class="font-semibold text-sm">ⓘ About the backlog metrics</span>
            <span class="text-gray-400">⌄</span>
        </summary>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-5 mt-5">
            @foreach ($definitions as $def)
                <div>
                    <p class="font-semibold text-sm mb-1">{{ $def['title'] }}</p>
                    <p class="text-sm text-gray-500">{{ $def['text'] }}</p>
                </div>
            @endforeach
        </div>
    </details>

    {{-- Charts --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Backlog flow bar chart --}}
        <div class="bg-white border border-gray-200 rounded-lg p-5">
            <h2 class="font-semibold text-sm mb-4">Backlog flow (last 4 weeks)</h2>
            @php
                $flowMax = max(10, (int) ceil(max(array_column($flow, 'value')) / 10) * 10);
                $flowSlot = 360 / count($flow);
            @endphp
            <svg viewBox="0 0 420 220" class="w-full h-56">
                @foreach (range(0, $flowMax, $flowMax / 4) as $val)
                    @php $y = 190 - ($val / $flowMax) * 170; @endphp
                    <line x1="40" y1="{{ $y }}" x2="400" y2="{{ $y }}" stroke="#f1f5f9" />
                    <text x="30" y="{{ $y + 4 }}" font-size="11" fill="#94a3b8" text-anchor="end">{{ (int) $val }}</text>
                @endforeach

                @foreach ($flow as $i => $week)
                    @php
                        $centre = 40 + $i * $flowSlot + $flowSlot / 2;
                        $height = ($week['value'] / $flowMax) * 170;
                    @endphp
                    @if ($week['value'] > 0)
                        <rect x="{{ $centre - 20 }}" y="{{ 190 - $height }}" width="40" height="{{ $height }}" fill="#6366f1" rx="3" />
                    @endif
                    <text x="{{ $centre }}" y="208" font-size="11" fill="#94a3b8" text-anchor="middle">{{ $week['label'] }}</text>
                @endforeach

                <line x1="40" y1="190" x2="400" y2="190" stroke="#e2e8f0" />
            </svg>
        </div>

        {{-- Velocity by sprint line chart --}}
        <div class="bg-white border border-gray-200 rounded-lg p-5">
            <h2 class="font-semibold text-sm mb-4">Velocity by sprint</h2>
            @php
                $velMax = 60;
                $velY = fn ($value) => 190 - ($value / $velMax) * 170;
                $velX = fn ($i) => count($sprints) > 1
                    ? 70 + $i * (300 / (count($sprints) - 1))
                    : 220;
            @endphp
            <svg viewBox="0 0 420 220" class="w-full h-56">
                @foreach ([0, 15, 30, 45, 60] as $val)
                    <line x1="40" y1="{{ $velY($val) }}" x2="400" y2="{{ $velY($val) }}" stroke="#f1f5f9" />
                    <text x="30" y="{{ $velY($val) + 4 }}" font-size="11" fill="#94a3b8" text-anchor="end">{{ $val }}</text>
                @endforeach

                @if ($sprints->count())
                    @php
                        $planned = $sprints->map(fn ($s) => $s->planned_points)->values();
                        $completed = $sprints->map(fn ($s) => $s->completed_points)->values();
                        $avgPlanned = round($planned->avg(), 1);
                        $points = fn ($values) => collect($values)->map(fn ($v, $i) => $velX($i) . ',' . $velY($v))->join(' ');
                    @endphp

                    {{-- average commitment --}}
                    <line x1="70" y1="{{ $velY($avgPlanned) }}" x2="370" y2="{{ $velY($avgPlanned) }}"
                          stroke="#f59e0b" stroke-width="2" stroke-dasharray="6,4" />

                    <polyline points="{{ $points($planned) }}" fill="none" stroke="#3b82f6" stroke-width="2" />
                    <polyline points="{{ $points($completed) }}" fill="none" stroke="#10b981" stroke-width="2" />

                    @foreach ($sprints as $i => $sprint)
                        <circle cx="{{ $velX($i) }}" cy="{{ $velY($sprint->planned_points) }}" r="4" fill="#3b82f6" />
                        <circle cx="{{ $velX($i) }}" cy="{{ $velY($sprint->completed_points) }}" r="4" fill="#10b981" />
                        <text x="{{ $velX($i) }}" y="208" font-size="11" fill="#94a3b8" text-anchor="middle">{{ $sprint->name }}</text>
                    @endforeach
                @endif

                <line x1="40" y1="190" x2="400" y2="190" stroke="#e2e8f0" />
            </svg>
        </div>
    </div>
@endsection