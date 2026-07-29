@extends('layouts.app')

@php
    $tabs = [
        'sprint'    => 'Sprint',
        'product'   => 'Product progress',
        'release'   => 'Release',
        'velocity'  => 'Velocity',
        'workload'  => 'Team workload',
        'aging'     => 'Backlog aging',
        'debt'      => 'Technical debt',
        'roadmap'   => 'Roadmap',
        'executive' => 'Executive summary',
    ];

    // Chart geometry only. Data comes from ReportController.
    $pieCx = 250;
    $pieCy = 150;
    $pieR = 95;
    $pieTotal = array_sum(array_column($statusBreakdown ?? [], 'value'));
    $pieAngle = -90;

    foreach ($statusBreakdown ?? [] as $i => $slice) {
        $sweep = $pieTotal > 0 ? $slice['value'] / $pieTotal * 360 : 0;
        $mid = $pieAngle + $sweep / 2;

        $point = fn ($angle, $radius) => [
            round($pieCx + $radius * cos(deg2rad($angle)), 2),
            round($pieCy + $radius * sin(deg2rad($angle)), 2),
        ];

        [$x1, $y1] = $point($pieAngle, $pieR);
        [$x2, $y2] = $point($pieAngle + $sweep, $pieR);
        $largeArc = $sweep > 180 ? 1 : 0;

        $statusBreakdown[$i]['path'] = "M {$pieCx},{$pieCy} L {$x1},{$y1} A {$pieR},{$pieR} 0 {$largeArc},1 {$x2},{$y2} Z";
        [$statusBreakdown[$i]['leaderX1'], $statusBreakdown[$i]['leaderY1']] = $point($mid, $pieR - 2);
        [$statusBreakdown[$i]['leaderX2'], $statusBreakdown[$i]['leaderY2']] = $point($mid, $pieR + 16);
        [$statusBreakdown[$i]['labelX'], $statusBreakdown[$i]['labelY']] = $point($mid, $pieR + 30);

        $pieAngle += $sweep;
    }

    $barValues = array_column($workByType ?? [], 'value') ?: [0];
    $barMax = max(4, (int) ceil(max($barValues) / 2) * 2);
    $barLeft = 45;
    $barRight = 540;
    $barTop = 30;
    $barBottom = 210;
    $barSlot = count($workByType ?? []) > 0 ? ($barRight - $barLeft) / count($workByType) : 1;
    $barY = fn ($value) => round($barBottom - ($value / $barMax) * ($barBottom - $barTop), 2);

    $lineValues = array_merge(...(array_column($deliverySeries ?? [], 'values') ?: [[0]]));
    $lineMax = max(10, (int) ceil(max($lineValues ?: [0]) / 10) * 10);
    $lineLeft = 60;
    $lineRight = 980;
    $lineTop = 25;
    $lineBottom = 215;
    $lineLast = max(count($deliveryWeeks ?? [1]) - 1, 1);
    $lineStep = ($lineRight - $lineLeft) / $lineLast;

    $lineX = fn ($i) => round($lineLeft + $i * $lineStep, 2);
    $lineY = fn ($value) => round($lineBottom - ($value / $lineMax) * ($lineBottom - $lineTop), 2);

    $linePoints = function (array $values) use ($lineX, $lineY) {
        $points = [];
        foreach ($values as $i => $value) {
            $points[] = $lineX($i) . ',' . $lineY($value);
        }
        return implode(' ', $points);
    };


    // Grouped bar geometry.
    $velMax = 60;
    $velLeft = 60;
    $velRight = 980;
    $velTop = 25;
    $velBottom = 220;
    $velBarWidth = 78;

    // Horizontal bar geometry for team workload.
    $wlValues = array_merge(array_column($workload ?? [], 'points'), [0]);
    $wlMax = max(30, (int) ceil(max($wlValues) / 30) * 30);
    $wlLeft = 160;
    $wlRight = 980;
    $wlTop = 30;
    $wlRowHeight = 100;
    $wlBarHeight = 26;
    $wlBottom = $wlTop + max(count($workload ?? []), 1) * $wlRowHeight;

    $wlX = fn ($value) => round($wlLeft + ($value / $wlMax) * ($wlRight - $wlLeft), 2);
    $wlRowCentre = fn ($i) => round($wlTop + $i * $wlRowHeight + $wlRowHeight / 2, 2);

    $workloadSeries = [
        ['key' => 'items',      'label' => 'Items',       'color' => '#3b82f6'],
        ['key' => 'points',     'label' => 'Points',      'color' => '#a855f7'],
        ['key' => 'inProgress', 'label' => 'In progress', 'color' => '#f59e0b'],
    ];

    // Age distribution geometry.
    $ageValues = array_column($ageBuckets ?? [], 'value') ?: [0];
    $ageMax = max(6, (int) ceil(max($ageValues) / 6) * 6);
    $ageLeft = 60;
    $ageRight = 980;
    $ageTop = 25;
    $ageBottom = 215;
    $ageSlot = ($ageRight - $ageLeft) / max(count($ageBuckets ?? []), 1);

    $ageY = fn ($value) => round($ageBottom - ($value / $ageMax) * ($ageBottom - $ageTop), 2);
    $ageCentre = fn ($i) => round($ageLeft + $i * $ageSlot + $ageSlot / 2, 2);

    // Tech debt chart geometry.
    $debtValues = array_column($debtByPriority ?? [], 'value') ?: [0];
    $debtMax = max(1, max($debtValues));
    $debtLeft = 55;
    $debtRight = 470;
    $debtTop = 25;
    $debtBottom = 225;
    $debtSlot = ($debtRight - $debtLeft) / max(count($debtByPriority ?? []), 1);

    $debtY = fn ($value) => round($debtBottom - ($value / $debtMax) * ($debtBottom - $debtTop), 2);
    $debtCentre = fn ($i) => round($debtLeft + $i * $debtSlot + $debtSlot / 2, 2);

    $debtPriorityBadge = [
        'Urgent' => 'border-red-200 text-red-600',
        'High'   => 'border-gray-200 text-gray-700',
        'Medium' => 'border-gray-200 text-gray-700',
        'Low'    => 'border-gray-200 text-gray-500',
    ];

    $velocitySeries = [
        ['key' => 'planned_points',   'label' => 'Committed', 'color' => '#3b82f6'],
        ['key' => 'completed_points', 'label' => 'Completed', 'color' => '#22c55e'],
        ['key' => 'capacity',         'label' => 'Capacity',  'color' => '#f59e0b'],
    ];

    $velSlot = ($velocitySprints ?? collect())->count() > 0
        ? ($velRight - $velLeft) / $velocitySprints->count()
        : $velRight - $velLeft;

    $velY = fn ($value) => round($velBottom - ($value / $velMax) * ($velBottom - $velTop), 2);
    $velCentre = fn ($i) => round($velLeft + $i * $velSlot + $velSlot / 2, 2);

@endphp

@section('content')
    <div class="flex items-start justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold">Reports</h1>
            <p class="text-gray-500">Standard delivery, product, and team reports across the backlog.</p>
        </div>
    </div>

    {{-- Tabs (GET query string, same pattern as your filters) --}}
    <div class="flex flex-wrap gap-1 bg-gray-100 rounded-lg p-1 mb-6">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('reports', ['tab' => $key]) }}"
               class="px-3 py-1.5 rounded-md text-sm font-medium {{ $active === $key ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-900' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Export --}}
    <div class="flex justify-end gap-2 mb-6">
        <a href="{{ route('reports.export', ['tab' => $active]) }}" class="border border-gray-200 bg-white rounded-lg px-4 py-2 text-sm font-medium hover:bg-gray-50 flex items-center gap-2">⭳ CSV</a>
        <a href="{{ route('reports.export.pdf', ['tab' => $active]) }}" class="border border-gray-200 bg-white rounded-lg px-4 py-2 text-sm font-medium hover:bg-gray-50 flex items-center gap-2">🗎 PDF</a>
    </div>

    {{-- Tab content --}}
    @if ($active === 'sprint')
        <form method="GET" action="{{ route('reports') }}" class="flex items-center gap-3 mb-6">
            <input type="hidden" name="tab" value="sprint">
            <label class="text-sm text-gray-500">Sprint:</label>
            <select name="sprint_id" onchange="this.form.submit()"
                    class="border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @foreach ($reportSprints as $sprint)
                    <option value="{{ $sprint->id }}" {{ $sprint->is($currentSprint) ? 'selected' : '' }}>{{ $sprint->name }} ({{ $sprint->status }})</option>
                @endforeach
            </select>
        </form>

        {{-- Stat cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
            @foreach ($sprintStats as $stat)
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <p class="text-sm text-gray-500 mb-2">{{ $stat['label'] }}</p>
                    <p class="text-3xl font-bold {{ $stat['color'] }}">{{ $stat['value'] }}</p>
                    <p class="text-xs text-gray-400 mt-1 min-h-4">{{ $stat['sub'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-6">

            {{-- Status breakdown --}}
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h2 class="font-semibold mb-2">Status breakdown</h2>
                <svg viewBox="0 0 500 300" class="w-full">
                    <style>
                        .pie-tip { opacity: 0; }
                        .pie-slice:hover .pie-tip { opacity: 1; }
                        .pie-slice:hover path { opacity: 0.85; }
                    </style>

                    @foreach ($statusBreakdown as $slice)
                        <g class="pie-slice">
                            <path d="{{ $slice['path'] }}" fill="{{ $slice['color'] }}" />
                            <line x1="{{ $slice['leaderX1'] }}" y1="{{ $slice['leaderY1'] }}"
                                  x2="{{ $slice['leaderX2'] }}" y2="{{ $slice['leaderY2'] }}" stroke="{{ $slice['color'] }}" />
                            <text x="{{ $slice['labelX'] }}" y="{{ $slice['labelY'] }}" font-size="13"
                                  fill="{{ $slice['color'] }}" text-anchor="middle">{{ $slice['value'] }}</text>

                            <g class="pie-tip">
                                <rect x="10" y="72" width="150" height="46" rx="4" fill="white" stroke="#e2e8f0" />
                                <text x="85" y="101" font-size="14" fill="#0f172a" text-anchor="middle">
                                    {{ $slice['label'] }} : {{ $slice['value'] }}
                                </text>
                            </g>
                        </g>
                    @endforeach
                </svg>

                <div class="flex items-center justify-center gap-6 text-sm mt-2">
                    @foreach ($statusBreakdown as $slice)
                        <span class="flex items-center gap-2" style="color: {{ $slice['color'] }}">
                            <span class="inline-block w-2.5 h-2.5 rounded-full" style="background: {{ $slice['color'] }}"></span>
                            {{ $slice['label'] }}
                        </span>
                    @endforeach
                </div>
            </div>

            {{-- Work by type --}}
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h2 class="font-semibold mb-4">Work by type</h2>
                <svg viewBox="0 0 560 260" class="w-full">
                    @foreach (range(0, $barMax, $barMax / 4) as $value)
                        <line x1="{{ $barLeft }}" y1="{{ $barY($value) }}" x2="{{ $barRight }}" y2="{{ $barY($value) }}"
                              stroke="#e2e8f0" stroke-dasharray="4,4" />
                        <text x="{{ $barLeft - 12 }}" y="{{ $barY($value) + 4 }}" font-size="11" fill="#94a3b8" text-anchor="end">{{ (int) $value }}</text>
                    @endforeach

                    @foreach ($workByType as $i => $bar)
                        @php $centre = $barLeft + $i * $barSlot + $barSlot / 2; @endphp
                        <rect x="{{ $centre - 28 }}" y="{{ $barY($bar['value']) }}" width="56"
                              height="{{ $barBottom - $barY($bar['value']) }}" fill="#3b82f6" />
                        <text x="{{ $centre }}" y="{{ $barBottom + 22 }}" font-size="11" fill="#64748b" text-anchor="middle">{{ $bar['label'] }}</text>
                    @endforeach

                    <line x1="{{ $barLeft }}" y1="{{ $barBottom }}" x2="{{ $barRight }}" y2="{{ $barBottom }}" stroke="#cbd5e1" />
                    <line x1="{{ $barLeft }}" y1="{{ $barTop }}" x2="{{ $barLeft }}" y2="{{ $barBottom }}" stroke="#cbd5e1" />
                </svg>
            </div>
        </div>

        {{-- Goal --}}
        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <p class="font-semibold mb-3">Goal: Audit log GA + onboarding checklist v1.</p>
            <p class="text-sm text-gray-500">6/29/2026 → 7/10/2026</p>
        </div>

    @elseif ($active === 'product')
        {{-- Stat cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
            @foreach ($productStats as $stat)
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <p class="text-sm text-gray-500 mb-2">{{ $stat['label'] }}</p>
                    <p class="text-3xl font-bold {{ $stat['color'] }}">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Product delivery --}}
        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <h2 class="font-semibold mb-4">Product delivery (last 12 weeks)</h2>

            <svg viewBox="0 0 1020 270" class="w-full">
                <style>
                    .delivery-tip { opacity: 0; }
                    .delivery-week:hover .delivery-tip { opacity: 1; }
                </style>

                {{-- gridlines + y labels --}}
                @foreach (range(0, $lineMax, $lineMax / 4) as $value)
                    <line x1="{{ $lineLeft }}" y1="{{ $lineY($value) }}" x2="{{ $lineRight }}" y2="{{ $lineY($value) }}"
                          stroke="#e2e8f0" stroke-dasharray="4,4" />
                    <text x="{{ $lineLeft - 12 }}" y="{{ $lineY($value) + 4 }}" font-size="11" fill="#94a3b8" text-anchor="end">{{ (int) $value }}</text>
                @endforeach

                {{-- week gridlines + labels --}}
                @foreach ($deliveryWeeks as $i => $week)
                    <line x1="{{ $lineX($i) }}" y1="{{ $lineTop }}" x2="{{ $lineX($i) }}" y2="{{ $lineBottom }}"
                          stroke="#f1f5f9" stroke-dasharray="4,4" />
                    <text x="{{ $lineX($i) }}" y="{{ $lineBottom + 22 }}" font-size="11" fill="#94a3b8" text-anchor="middle">{{ $week }}</text>
                @endforeach

                <line x1="{{ $lineLeft }}" y1="{{ $lineBottom }}" x2="{{ $lineRight }}" y2="{{ $lineBottom }}" stroke="#cbd5e1" />
                <line x1="{{ $lineLeft }}" y1="{{ $lineTop }}" x2="{{ $lineLeft }}" y2="{{ $lineBottom }}" stroke="#cbd5e1" />

                {{-- series --}}
                @foreach ($deliverySeries as $series)
                    <polyline points="{{ $linePoints($series['values']) }}" fill="none" stroke="{{ $series['color'] }}" stroke-width="1.5" />
                    @foreach ($series['values'] as $i => $value)
                        <circle cx="{{ $lineX($i) }}" cy="{{ $lineY($value) }}" r="3.5"
                                fill="white" stroke="{{ $series['color'] }}" stroke-width="1.5" />
                    @endforeach
                @endforeach

                {{-- one hover band per week --}}
                @foreach ($deliveryWeeks as $i => $week)
                    @php $boxX = $i > $lineLast - 4 ? $lineX($i) - 184 : $lineX($i) + 14; @endphp
                    <g class="delivery-week">
                        <rect x="{{ $lineX($i) - $lineStep / 2 }}" y="{{ $lineTop }}"
                              width="{{ $lineStep }}" height="{{ $lineBottom - $lineTop }}" fill="transparent" />

                        <g class="delivery-tip">
                            <rect x="{{ $boxX }}" y="40" width="170" height="112" rx="4" fill="white" stroke="#e2e8f0" />
                            <text x="{{ $boxX + 16 }}" y="66" font-size="13" fill="#0f172a">{{ $week }}</text>
                            @foreach ($deliverySeries as $j => $series)
                                <text x="{{ $boxX + 16 }}" y="{{ 66 + ($j + 1) * 26 }}" font-size="13" fill="{{ $series['color'] }}">
                                    {{ $series['label'] }} : {{ $series['values'][$i] }}
                                </text>
                            @endforeach
                        </g>
                    </g>
                @endforeach
            </svg>

            <div class="flex items-center justify-center gap-8 text-sm mt-2">
                @foreach ($deliverySeries as $series)
                    <span class="flex items-center gap-2" style="color: {{ $series['color'] }}">
                        <span class="inline-block w-2.5 h-2.5 rounded-full border-2 bg-white" style="border-color: {{ $series['color'] }}"></span>
                        {{ $series['label'] }}
                    </span>
                @endforeach
            </div>
        </div>

    @elseif ($active === 'release')
        {{-- Stat cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
            @foreach ($releaseStats as $stat)
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <p class="text-sm text-gray-500 mb-2">{{ $stat['label'] }}</p>
                    <p class="text-3xl font-bold {{ $stat['color'] }}">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Release list --}}
        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <h2 class="font-semibold mb-5">Releases</h2>

            <div class="space-y-4">
                @foreach ($releaseRows as $release)
                    <div class="border border-gray-200 rounded-lg p-5">
                        <div class="flex items-start justify-between mb-4">
                            <div>
                                <p class="font-semibold">{{ $release->name }}</p>
                                <p class="text-sm text-gray-500">Target: {{ $release->target_date?->toDateString() ?? '—' }}</p>
                            </div>
                            <span class="border border-gray-200 rounded-md px-3 py-1 text-xs font-medium shrink-0">{{ $release->status }}</span>
                        </div>

                        <div class="flex items-center gap-4">
                            <div class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full bg-green-500 rounded-full" style="width: {{ $release->progress_percent }}%"></div>
                            </div>
                            <span class="text-sm text-gray-500 shrink-0 w-24 text-right">
                                {{ $release->items_done }}/{{ $release->items_total }} ({{ $release->progress_percent }}%)
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

    @elseif ($active === 'velocity')
        {{-- Stat cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
            @foreach ($velocityStats as $stat)
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <p class="text-sm text-gray-500 mb-2">{{ $stat['label'] }}</p>
                    <p class="text-3xl font-bold">{{ $stat['value'] }}</p>
                    <p class="text-xs text-gray-400 mt-1 min-h-4">{{ $stat['sub'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Velocity by sprint --}}
        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <h2 class="font-semibold mb-4">Velocity by sprint</h2>

            <svg viewBox="0 0 1020 280" class="w-full">
                <style>
                    .vel-tip, .vel-band { opacity: 0; }
                    .vel-sprint:hover .vel-tip { opacity: 1; }
                    .vel-sprint:hover .vel-band { opacity: 1; }
                </style>

                {{-- gridlines + y labels --}}
                @foreach ([0, 15, 30, 45, 60] as $value)
                    <line x1="{{ $velLeft }}" y1="{{ $velY($value) }}" x2="{{ $velRight }}" y2="{{ $velY($value) }}"
                          stroke="#e2e8f0" stroke-dasharray="4,4" />
                    <text x="{{ $velLeft - 12 }}" y="{{ $velY($value) + 4 }}" font-size="11" fill="#94a3b8" text-anchor="end">{{ $value }}</text>
                @endforeach

                @foreach ($velocitySprints as $i => $sprint)
                    <g class="vel-sprint">
                        {{-- highlight band behind the group --}}
                        <rect class="vel-band" x="{{ $velLeft + $i * $velSlot }}" y="{{ $velTop }}"
                              width="{{ $velSlot }}" height="{{ $velBottom - $velTop }}" fill="#e2e8f0" />

                        @foreach ($velocitySeries as $j => $series)
                            @php
                                $value = $sprint->{$series['key']};
                                $x = $velCentre($i) + ($j - 1) * ($velBarWidth + 8) - $velBarWidth / 2;
                            @endphp
                            <rect x="{{ $x }}" y="{{ $velY($value) }}" width="{{ $velBarWidth }}"
                                  height="{{ $velBottom - $velY($value) }}" fill="{{ $series['color'] }}" />
                        @endforeach

                        <text x="{{ $velCentre($i) }}" y="{{ $velBottom + 22 }}" font-size="11" fill="#64748b" text-anchor="middle">{{ $sprint['name'] }}</text>

                        {{-- hover surface, sits above the bars so the whole group is one target --}}
                        <rect x="{{ $velLeft + $i * $velSlot }}" y="{{ $velTop }}"
                              width="{{ $velSlot }}" height="{{ $velBottom - $velTop }}" fill="transparent" />

                        @php $boxX = $i === count($velocitySprints) - 1 ? $velCentre($i) - 190 : $velCentre($i) + 30; @endphp
                        <g class="vel-tip">
                            <rect x="{{ $boxX }}" y="35" width="160" height="120" rx="4" fill="white" stroke="#e2e8f0" />
                            <text x="{{ $boxX + 16 }}" y="63" font-size="14" fill="#0f172a">{{ $sprint['name'] }}</text>
                            @foreach ($velocitySeries as $j => $series)
                                <text x="{{ $boxX + 16 }}" y="{{ 63 + ($j + 1) * 27 }}" font-size="14" fill="{{ $series['color'] }}">
                                    {{ $series['label'] }} : {{ $sprint->{$series['key']} }}
                                </text>
                            @endforeach
                        </g>
                    </g>
                @endforeach

                <line x1="{{ $velLeft }}" y1="{{ $velBottom }}" x2="{{ $velRight }}" y2="{{ $velBottom }}" stroke="#cbd5e1" />
                <line x1="{{ $velLeft }}" y1="{{ $velTop }}" x2="{{ $velLeft }}" y2="{{ $velBottom }}" stroke="#cbd5e1" />
            </svg>

            <div class="flex items-center justify-center gap-8 text-sm mt-2">
                @foreach ($velocitySeries as $series)
                    <span class="flex items-center gap-2" style="color: {{ $series['color'] }}">
                        <span class="inline-block w-3 h-3 rounded-sm" style="background: {{ $series['color'] }}"></span>
                        {{ $series['label'] }}
                    </span>
                @endforeach
            </div>
        </div>

    @elseif ($active === 'workload')
        {{-- Stat cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
            @foreach ($workloadStats as $stat)
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <p class="text-sm text-gray-500 mb-2">{{ $stat['label'] }}</p>
                    <p class="text-3xl font-bold {{ $stat['color'] }}">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Open workload by assignee --}}
        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <h2 class="font-semibold mb-4">Open workload by assignee</h2>

            <svg viewBox="0 0 1020 {{ $wlBottom + 60 }}" class="w-full">
                <style>
                    .wl-tip, .wl-band { opacity: 0; }
                    .wl-row:hover .wl-tip { opacity: 1; }
                    .wl-row:hover .wl-band { opacity: 1; }
                </style>

                {{-- vertical gridlines + x labels --}}
                @foreach (range(0, $wlMax, $wlMax / 4) as $value)
                    <line x1="{{ $wlX($value) }}" y1="{{ $wlTop }}" x2="{{ $wlX($value) }}" y2="{{ $wlBottom }}"
                          stroke="#e2e8f0" stroke-dasharray="4,4" />
                    <text x="{{ $wlX($value) }}" y="{{ $wlBottom + 25 }}" font-size="11" fill="#94a3b8" text-anchor="middle">{{ (int) $value }}</text>
                @endforeach

                @foreach ($workload as $i => $person)
                    <g class="wl-row">
                        {{-- highlight band behind the row --}}
                        <rect class="wl-band" x="{{ $wlLeft }}" y="{{ $wlTop + $i * $wlRowHeight }}"
                              width="{{ $wlRight - $wlLeft }}" height="{{ $wlRowHeight }}" fill="#e2e8f0" />

                        {{-- assignee label, with a tick mark like the prototype --}}
                        <text x="{{ $wlLeft - 16 }}" y="{{ $wlRowCentre($i) + 4 }}" font-size="12" fill="#64748b" text-anchor="end">{{ $person['name'] }}</text>
                        <line x1="{{ $wlLeft - 8 }}" y1="{{ $wlRowCentre($i) }}" x2="{{ $wlLeft }}" y2="{{ $wlRowCentre($i) }}" stroke="#cbd5e1" />

                        @foreach ($workloadSeries as $j => $series)
                            @php
                                $value = $person[$series['key']];
                                $y = $wlRowCentre($i) + ($j - 1) * ($wlBarHeight + 6) - $wlBarHeight / 2;
                            @endphp
                            @if ($value > 0)
                                <rect x="{{ $wlLeft }}" y="{{ $y }}" width="{{ $wlX($value) - $wlLeft }}"
                                      height="{{ $wlBarHeight }}" fill="{{ $series['color'] }}" />
                            @endif
                        @endforeach

                        {{-- hover surface, above the bars so the whole row is one target --}}
                        <rect x="{{ $wlLeft }}" y="{{ $wlTop + $i * $wlRowHeight }}"
                              width="{{ $wlRight - $wlLeft }}" height="{{ $wlRowHeight }}" fill="transparent" />

                        <g class="wl-tip">
                            <rect x="{{ $wlLeft + 60 }}" y="{{ $wlRowCentre($i) - 75 }}" width="180" height="150" rx="4" fill="white" stroke="#e2e8f0" />
                            <text x="{{ $wlLeft + 78 }}" y="{{ $wlRowCentre($i) - 43 }}" font-size="15" fill="#0f172a">{{ $person['name'] }}</text>
                            @foreach ($workloadSeries as $j => $series)
                                <text x="{{ $wlLeft + 78 }}" y="{{ $wlRowCentre($i) - 43 + ($j + 1) * 32 }}" font-size="15" fill="{{ $series['color'] }}">
                                    {{ $series['label'] }} : {{ $person[$series['key']] }}
                                </text>
                            @endforeach
                        </g>
                    </g>
                @endforeach

                <line x1="{{ $wlLeft }}" y1="{{ $wlTop }}" x2="{{ $wlLeft }}" y2="{{ $wlBottom }}" stroke="#94a3b8" />
                <line x1="{{ $wlLeft }}" y1="{{ $wlBottom }}" x2="{{ $wlRight }}" y2="{{ $wlBottom }}" stroke="#cbd5e1" />
            </svg>

            <div class="flex items-center justify-center gap-8 text-sm mt-2">
                @foreach ($workloadSeries as $series)
                    <span class="flex items-center gap-2" style="color: {{ $series['color'] }}">
                        <span class="inline-block w-3 h-3 rounded-sm" style="background: {{ $series['color'] }}"></span>
                        {{ $series['label'] }}
                    </span>
                @endforeach
            </div>
        </div>

    @elseif ($active === 'aging')
        {{-- Stat cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
            @foreach ($agingStats as $stat)
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <p class="text-sm text-gray-500 mb-2">{{ $stat['label'] }}</p>
                    <p class="text-3xl font-bold {{ $stat['color'] }}">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Age distribution --}}
        <div class="bg-white border border-gray-200 rounded-xl p-5 mb-6">
            <h2 class="font-semibold mb-4">Age distribution</h2>

            <svg viewBox="0 0 1020 260" class="w-full">
                @foreach (range(0, $ageMax, $ageMax / 4) as $value)
                    <line x1="{{ $ageLeft }}" y1="{{ $ageY($value) }}" x2="{{ $ageRight }}" y2="{{ $ageY($value) }}"
                          stroke="#e2e8f0" stroke-dasharray="4,4" />
                    <text x="{{ $ageLeft - 12 }}" y="{{ $ageY($value) + 4 }}" font-size="11" fill="#94a3b8" text-anchor="end">{{ (int) $value }}</text>
                @endforeach

                @foreach ($ageBuckets as $i => $bucket)
                    @if ($bucket['value'] > 0)
                        <rect x="{{ $ageCentre($i) - 74 }}" y="{{ $ageY($bucket['value']) }}" width="148"
                              height="{{ $ageBottom - $ageY($bucket['value']) }}" fill="#f59e0b" />
                    @endif
                    <text x="{{ $ageCentre($i) }}" y="{{ $ageBottom + 24 }}" font-size="11" fill="#64748b" text-anchor="middle">{{ $bucket['label'] }}</text>
                @endforeach

                <line x1="{{ $ageLeft }}" y1="{{ $ageBottom }}" x2="{{ $ageRight }}" y2="{{ $ageBottom }}" stroke="#94a3b8" />
                <line x1="{{ $ageLeft }}" y1="{{ $ageTop }}" x2="{{ $ageLeft }}" y2="{{ $ageBottom }}" stroke="#94a3b8" />
            </svg>
        </div>

        {{-- Oldest open items --}}
        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <h2 class="font-semibold mb-5">Oldest open items</h2>

            <div class="space-y-3">
                @foreach ($oldestItems as $item)
                    <div class="border border-gray-200 rounded-lg px-5 py-4 flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <p class="font-semibold text-sm truncate">{{ $item->title }}</p>
                            <p class="text-xs text-gray-500">{{ $item->type }} · <span class="text-indigo-600">{{ $item->status }}</span></p>
                        </div>
                        <span class="border border-gray-200 rounded-md px-3 py-1 text-xs shrink-0">{{ $item->age_in_days }}d old</span>
                    </div>
                @endforeach
            </div>
        </div>

    @elseif ($active === 'debt')
        {{-- Stat cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
            @foreach ($debtStats as $stat)
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <p class="text-sm text-gray-500 mb-2">{{ $stat['label'] }}</p>
                    <p class="text-3xl font-bold {{ $stat['color'] }}">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

            {{-- Open by priority --}}
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h2 class="font-semibold mb-4">Open by priority</h2>

                <svg viewBox="0 0 500 270" class="w-full">
                    @foreach ([0, 0.25, 0.5, 0.75, 1] as $fraction)
                        @php $value = $debtMax * $fraction; @endphp
                        <line x1="{{ $debtLeft }}" y1="{{ $debtY($value) }}" x2="{{ $debtRight }}" y2="{{ $debtY($value) }}"
                              stroke="#e2e8f0" stroke-dasharray="4,4" />
                        <text x="{{ $debtLeft - 10 }}" y="{{ $debtY($value) + 4 }}" font-size="11" fill="#94a3b8" text-anchor="end">
                            {{ $value == (int) $value ? (int) $value : $value }}
                        </text>
                    @endforeach

                    @foreach ($debtByPriority as $i => $bar)
                        @if ($bar['value'] > 0)
                            <rect x="{{ $debtCentre($i) - 38 }}" y="{{ $debtY($bar['value']) }}" width="76"
                                  height="{{ $debtBottom - $debtY($bar['value']) }}" fill="#ef4444" />
                        @endif
                        <text x="{{ $debtCentre($i) }}" y="{{ $debtBottom + 24 }}" font-size="11" fill="#64748b" text-anchor="middle">{{ $bar['label'] }}</text>
                    @endforeach

                    <line x1="{{ $debtLeft }}" y1="{{ $debtBottom }}" x2="{{ $debtRight }}" y2="{{ $debtBottom }}" stroke="#94a3b8" />
                    <line x1="{{ $debtLeft }}" y1="{{ $debtTop }}" x2="{{ $debtLeft }}" y2="{{ $debtBottom }}" stroke="#94a3b8" />
                </svg>
            </div>

            {{-- Open tech debt items --}}
            <div class="bg-white border border-gray-200 rounded-xl p-5">
                <h2 class="font-semibold mb-4">Open tech debt items</h2>

                <div class="space-y-3">
                    @forelse ($debtItems as $item)
                        <div class="border border-gray-200 rounded-lg px-5 py-4 flex items-center justify-between gap-4">
                            <p class="text-sm truncate">{{ $item->title }}</p>
                            <span class="border rounded-md px-3 py-1 text-xs shrink-0 {{ $debtPriorityBadge[$item->priority] ?? 'border-gray-200 text-gray-700' }}">
                                {{ $item->priority }}
                            </span>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400">No open tech debt.</p>
                    @endforelse
                </div>
            </div>
        </div>

    @elseif ($active === 'roadmap')
        {{-- Stat cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
            @foreach ($roadmapStats as $stat)
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <p class="text-sm text-gray-500 mb-2">{{ $stat['label'] }}</p>
                    <p class="text-3xl font-bold {{ $stat['color'] }}">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Objectives progress --}}
        <div class="bg-white border border-gray-200 rounded-xl p-5 mb-6">
            <h2 class="font-semibold mb-5">Objectives progress</h2>

            <div class="space-y-4">
                @foreach ($roadmapObjectives as $objective)
                    <div class="border border-gray-200 rounded-lg p-5">
                        <div class="flex items-start justify-between gap-4 mb-4">
                            <div>
                                <p class="font-semibold">{{ $objective->title }}</p>
                                <p class="text-sm text-indigo-600">{{ $objective->period }}</p>
                            </div>
                            <span class="border border-gray-200 rounded-md px-3 py-1 text-xs font-medium shrink-0">{{ $objective->status }}</span>
                        </div>

                        <div class="flex items-center gap-4">
                            <div class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full bg-green-500 rounded-full" style="width: {{ $objective->progress_percent }}%"></div>
                            </div>
                            <span class="text-sm text-gray-500 shrink-0 w-24 text-right">
                                {{ $objective->items_done }}/{{ $objective->items_total }} ({{ $objective->progress_percent }}%)
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Themes --}}
        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <h2 class="font-semibold mb-5">Themes</h2>

            <div class="flex flex-wrap gap-3">
                @foreach ($roadmapThemes as $theme)
                    <span class="border rounded-full px-4 py-1.5 text-sm" style="color: {{ $theme->color }}; border-color: {{ $theme->color }};">
                        {{ $theme->name }}
                    </span>
                @endforeach
            </div>
        </div>

    @elseif ($active === 'executive')
        {{-- Stat cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
            @foreach ($executiveStats as $stat)
                <div class="bg-white border border-gray-200 rounded-xl p-5">
                    <p class="text-sm text-gray-500 mb-2">{{ $stat['label'] }}</p>
                    <p class="text-3xl font-bold {{ $stat['color'] }}">{{ $stat['value'] }}</p>
                    <p class="text-xs text-gray-400 mt-1 min-h-4">{{ $stat['sub'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Highlights --}}
        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <h2 class="font-semibold mb-5">Highlights</h2>

            <ul class="space-y-3">
                @foreach ($highlights as $highlight)
                    <li class="flex gap-3 text-sm">
                        <span class="text-gray-400">•</span>
                        <span><span class="font-medium">{{ $highlight['figure'] }}</span> {{ $highlight['rest'] }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

    @else
        <div class="bg-white border border-gray-200 rounded-lg p-5">
            <p class="text-sm text-gray-500">{{ $tabs[$active] }} report — not built yet.</p>
        </div>
    @endif
@endsection