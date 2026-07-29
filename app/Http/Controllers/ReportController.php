<?php

namespace App\Http\Controllers;

use App\Models\BacklogItem;
use App\Models\Release;
use App\Models\Sprint;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    // Builds [headers, rows] for a tab — shared by CSV and PDF export.
    private function tableFor(string $tab): array
    {
        $data = $this->dataFor($tab);

        return match ($tab) {
            'release' => [
                ['Release', 'Status', 'Target date', 'Items done', 'Items total', 'Progress %'],
                $data['releaseRows']->map(fn ($r) => [$r->name, $r->status, $r->target_date?->todatestring(), $r->items_done, $r->items_total, $r->progress_percent])->all(),
            ],
            'workload' => [
                ['assignee', 'items', 'points', 'in progress'],
                collect($data['workload'])->map(fn ($w) => [$w['name'], $w['items'], $w['points'], $w['inProgress']])->all(),
            ],
            'aging' => [
                ['title', 'type', 'status', 'age (days)'],
                $data['oldestItems']->map(fn ($i) => [$i->title, $i->type, $i->status, $i->age_in_days])->all(),
            ],
            default => [
                ['Metric', 'Value', 'Detail'],
                collect($data[array_key_first(array_filter($data, fn ($v, $k) => str_ends_with($k, 'Stats'), ARRAY_FILTER_USE_BOTH))] ?? [])
                    ->map(fn ($s) => [$s['label'], $s['value'], $s['sub'] ?? ''])->all(),
            ],
        };
    }

    Public function exportCsv(Request $request)
    {
        $tab = array_key_exists($request->query('tab'), $this->tabList()) ? $request->query('tab') : 'sprint';
        [$headers, $rows] = $this->tableFor($tab);

        $filename = "report-{$tab}-" . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads accents correctly
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function exportPdf(Request $request)
    {
        $tab = array_key_exists($request->query('tab'), $this->tabList()) ? $request->query('tab') : 'sprint';
        [$headers, $rows] = $this->tableFor($tab);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.pdf', [
            'title' => $this->tabList()[$tab],
            'headers' => $headers,
            'rows' => $rows,
        ]);

        return $pdf->download("report-{$tab}-" . now()->format('Y-m-d') . '.pdf');
    }

    private function tabList(): array
    {
        return [
            'sprint' => 'Sprint', 'product' => 'Product progress', 'release' => 'Release',
            'velocity' => 'Velocity', 'workload' => 'Team workload', 'aging' => 'Backlog aging',
            'debt' => 'Technical debt', 'roadmap' => 'Roadmap', 'executive' => 'Executive summary',
        ];
    }

    public function index(Request $request)
    {
        $tabs = $this->tabList();

        $active = array_key_exists($request->query('tab'), $tabs) ? $request->query('tab') : 'sprint';

        return view('reports', array_merge([
            'tabs' => $tabs,
            'active' => $active,
        ], $this->dataFor($active, $request->integer('sprint_id') ?: null)));
    }

    // Each tab loads only what it needs.
    private function dataFor(string $tab, ?int $sprintId = null): array
    {
        return match ($tab) {
            'sprint' => $this->sprintReport($sprintId),
            'product' => $this->productReport(),
            'release' => $this->releaseReport(),
            'velocity' => $this->velocityReport(),
            'workload' => $this->workloadReport(),
            'aging' => $this->agingReport(),
            'debt' => $this->debtReport(),
            'roadmap' => $this->roadmapReport(),
            'executive' => $this->executiveReport(),
            default => [],
        };
    }

    private function workloadReport(): array
    {
        $open = BacklogItem::open()->with('assignee')->get();

        // Group by assignee, with unassigned work first.
        $workload = $open->groupBy(fn ($item) => $item->assignee?->name ?? 'Unassigned')
            ->map(fn ($items, $name) => [
                'name' => $name,
                'items' => $items->count(),
                'points' => (int) $items->sum('points'),
                'inProgress' => $items->where('status', 'In Progress')->count(),
            ])
            ->sortByDesc('items')
            ->values()
            ->all();

        $unassigned = collect($workload)->firstWhere('name', 'Unassigned')['items'] ?? 0;

        return [
            'workload' => $workload,
            'workloadStats' => [
                ['label' => 'Open items',             'value' => $open->count(), 'color' => 'text-gray-900'],
                ['label' => 'Team members with work', 'value' => collect($workload)->where('name', '!=', 'Unassigned')->count(), 'color' => 'text-gray-900'],
                ['label' => 'Unassigned',             'value' => $unassigned, 'color' => 'text-amber-500'],
                ['label' => 'Total open points',      'value' => (int) $open->sum('points'), 'color' => 'text-gray-900'],
            ],
        ];
    }

    private function agingReport(): array
    {
        $open = BacklogItem::open()->get();

        $buckets = [
            ['label' => '0–7d',    'min' => 0,   'max' => 7],
            ['label' => '8–30d',   'min' => 8,   'max' => 30],
            ['label' => '31–90d',  'min' => 31,  'max' => 90],
            ['label' => '91–180d', 'min' => 91,  'max' => 180],
            ['label' => '180d+',   'min' => 181, 'max' => PHP_INT_MAX],
        ];

        $ageBuckets = array_map(fn ($bucket) => [
            'label' => $bucket['label'],
            'value' => $open->filter(fn ($item) => $item->age_in_days >= $bucket['min'] && $item->age_in_days <= $bucket['max'])->count(),
        ], $buckets);

        $stale = collect($ageBuckets)->whereIn('label', ['91–180d', '180d+'])->sum('value');
        $veryStale = collect($ageBuckets)->firstWhere('label', '180d+')['value'];

        return [
            'ageBuckets' => $ageBuckets,
            'oldestItems' => $open->sortByDesc('age_in_days')->take(10)->values(),
            'agingStats' => [
                ['label' => 'Open items',         'value' => $open->count(), 'color' => 'text-gray-900'],
                ['label' => 'Stale (>90d)',       'value' => $stale,     'color' => 'text-amber-500'],
                ['label' => 'Very stale (>180d)', 'value' => $veryStale, 'color' => 'text-green-600'],
                ['label' => 'Fresh (<7d)',        'value' => collect($ageBuckets)->firstWhere('label', '0–7d')['value'], 'color' => 'text-gray-900'],
            ],
        ];
    }

    private function debtReport(): array
    {
        $open = BacklogItem::open()->count();
        $debtItems = BacklogItem::open()->ofType('Tech Debt')->orderBy('title')->get();
        $resolved = BacklogItem::ofType('Tech Debt')->where('status', 'Done')->count();

        $priorities = ['urgent', 'high', 'medium', 'low'];
        $debtByPriority = array_map(fn ($priority) => [
            'label' => $priority,
            'value' => $debtItems->filter(fn ($item) => strtolower($item->priority) === $priority)->count(),
        ], $priorities);

        return [
            'debtItems' => $debtItems,
            'debtByPriority' => $debtByPriority,
            'debtStats' => [
                ['label' => 'Open tech debt',    'value' => $debtItems->count(), 'color' => 'text-amber-500'],
                ['label' => 'Resolved',          'value' => $resolved, 'color' => 'text-green-600'],
                ['label' => '% of open backlog', 'value' => ($open ? round($debtItems->count() / $open * 100) : 0) . '%', 'color' => 'text-green-600'],
                ['label' => 'Open points',       'value' => (int) $debtItems->sum('points'), 'color' => 'text-gray-900'],
            ],
        ];
    }

    private function roadmapReport(): array
    {
        $objectives = \App\Models\Objective::with('themes.items')->orderBy('year')->get();
        $themes = \App\Models\Theme::orderBy('name')->get();

        return [
            'roadmapObjectives' => $objectives,
            'roadmapThemes' => $themes,
            'roadmapStats' => [
                ['label' => 'Themes',              'value' => $themes->count(), 'color' => 'text-gray-900'],
                ['label' => 'Objectives',          'value' => $objectives->count(), 'color' => 'text-gray-900'],
                ['label' => 'Objectives on track', 'value' => $objectives->where('status', 'On Track')->count(), 'color' => 'text-green-600'],
                ['label' => 'Objectives at risk',  'value' => $objectives->where('status', 'At Risk')->count(), 'color' => 'text-amber-500'],
            ],
        ];
    }

    private function executiveReport(): array
    {
        $total = BacklogItem::count();
        $done = BacklogItem::where('status', 'Done')->count();
        $open = BacklogItem::open()->count();

        $completedLast30 = BacklogItem::where('status', 'Done')->where('updated_at', '>=', now()->subDays(30))->count();
        $newBugs = BacklogItem::ofType('Bug')->where('created_at', '>=', now()->subDays(30))->count();

        $completedSprints = Sprint::where('status', 'completed')->with('items')->get();
        $avgVelocity = $completedSprints->count() ? round($completedSprints->avg->completed_points, 1) : 0;

        $releases = Release::all();
        $shipped = $releases->where('status', 'Released')->count();

        $objectives = \App\Models\Objective::all();
        $onTrack = $objectives->count() ? round($objectives->where('status', 'On Track')->count() / $objectives->count() * 100) : 0;

        return [
            'executiveStats' => [
                ['label' => 'Total backlog',      'value' => $total, 'sub' => "{$open} open", 'color' => 'text-gray-900'],
                ['label' => 'Completion rate',    'value' => ($total ? round($done / $total * 100) : 0) . '%', 'sub' => '', 'color' => 'text-amber-500'],
                ['label' => 'Velocity',           'value' => number_format($avgVelocity, 1), 'sub' => 'avg pts / sprint', 'color' => 'text-gray-900'],
                ['label' => 'Completed (30d)',    'value' => $completedLast30, 'sub' => '', 'color' => 'text-green-600'],
                ['label' => 'New bugs (30d)',     'value' => $newBugs, 'sub' => '', 'color' => 'text-amber-500'],
                ['label' => 'Releases shipped',   'value' => $shipped, 'sub' => '', 'color' => 'text-gray-900'],
                ['label' => 'Objectives on track','value' => $onTrack . '%', 'sub' => '', 'color' => 'text-amber-500'],
                ['label' => 'Active sprints',     'value' => Sprint::where('status', 'active')->count(), 'sub' => '', 'color' => 'text-gray-900'],
            ],
            'highlights' => [
                ['figure' => $completedLast30 . ' items completed', 'rest' => 'in the last 30 days.'],
                ['figure' => 'Average velocity', 'rest' => 'across ' . $completedSprints->count() . ' completed sprints: ' . number_format($avgVelocity, 1) . ' points.'],
                ['figure' => $open . ' items', 'rest' => 'currently open in the backlog.'],
                ['figure' => $shipped . ' of ' . $releases->count() . ' releases', 'rest' => 'shipped.'],
                ['figure' => $newBugs . ' new bugs', 'rest' => 'reported in the last 30 days.'],
            ],
        ];
    }

    private function sprintReport(?int $sprintId = null): array
    {
        $sprints = Sprint::with('items')->orderByDesc('start_date')->get();
        $current = $sprintId
            ? $sprints->firstWhere('id', $sprintId)
            : $sprints->firstWhere('status', 'active') ?? $sprints->first();

        $items = $current?->items ?? collect();

        $statusBreakdown = [
            ['label' => 'Done',        'value' => $items->where('status', 'Done')->count(),        'color' => '#22c55e'],
            ['label' => 'In progress', 'value' => $items->whereIn('status', ['In Progress', 'In Review'])->count(), 'color' => '#f59e0b'],
            ['label' => 'Not started', 'value' => $items->whereIn('status', ['New', 'Ready', 'Refined'])->count(),  'color' => '#64748b'],
        ];

        $workByType = $items->groupBy('type')
            ->map(fn ($group, $type) => ['label' => strtolower($type), 'value' => $group->count()])
            ->values()->all();

        return [
            'reportSprints' => $sprints,
            'currentSprint' => $current,
            'sprintStats' => [
                ['label' => 'Committed points', 'value' => $current?->planned_points ?? 0,  'sub' => $items->count() . ' items', 'color' => 'text-gray-900'],
                ['label' => 'Completed points', 'value' => $current?->completed_points ?? 0, 'sub' => $items->where('status', 'Done')->count() . '/' . $items->count() . ' done', 'color' => 'text-green-600'],
                ['label' => 'Capacity',         'value' => $current?->capacity ?? 0,         'sub' => '', 'color' => 'text-gray-900'],
                ['label' => 'Completion',       'value' => ($current?->progress_percent ?? 0) . '%', 'sub' => '', 'color' => 'text-gray-900'],
            ],
            'statusBreakdown' => $statusBreakdown,
            'workByType' => $workByType,
        ];
    }

    private function productReport(): array
    {
        $total = BacklogItem::count();
        $done = BacklogItem::where('status', 'Done')->count();

        // Items created and completed per week over the last 12 weeks.
        $weeks = [];
        $created = [];
        $completed = [];

        for ($i = 11; $i >= 0; $i--) {
            $start = now()->subWeeks($i)->startOfWeek();
            $end = $start->copy()->endOfWeek();

            $weeks[] = $start->format('n/j');
            $created[] = BacklogItem::whereBetween('created_at', [$start, $end])->count();
            $completed[] = BacklogItem::where('status', 'Done')->whereBetween('updated_at', [$start, $end])->count();
        }

        // Running total of completed work.
        $cumulative = [];
        $running = 0;
        foreach ($completed as $value) {
            $cumulative[] = $running += $value;
        }

        return [
            'productStats' => [
                ['label' => 'Total items',     'value' => $total, 'color' => 'text-gray-900'],
                ['label' => 'Completed',       'value' => $done,  'color' => 'text-green-600'],
                ['label' => 'Open',            'value' => BacklogItem::open()->count(), 'color' => 'text-gray-900'],
                ['label' => 'Completion rate', 'value' => ($total ? round($done / $total * 100) : 0) . '%', 'color' => 'text-gray-900'],
            ],
            'deliveryWeeks' => $weeks,
            'deliverySeries' => [
                ['label' => 'Created',         'color' => '#3b82f6', 'values' => $created],
                ['label' => 'Completed',       'color' => '#10b981', 'values' => $completed],
                ['label' => 'Cumulative done', 'color' => '#a855f7', 'values' => $cumulative],
            ],
        ];
    }

    private function releaseReport(): array
    {
        $releases = Release::with('items')->orderBy('target_date')->get();

        return [
            'releaseRows' => $releases,
            'releaseStats' => [
                ['label' => 'Total releases', 'value' => $releases->count(), 'color' => 'text-gray-900'],
                ['label' => 'Released',       'value' => $releases->where('status', 'Released')->count(),    'color' => 'text-green-600'],
                ['label' => 'Planned',        'value' => $releases->where('status', 'Planned')->count(),     'color' => 'text-gray-900'],
                ['label' => 'In progress',    'value' => $releases->where('status', 'In Progress')->count(), 'color' => 'text-amber-500'],
            ],
        ];
    }

    private function velocityReport(): array
    {
        $sprints = Sprint::where('status', 'completed')->with('items')->orderBy('start_date')->get();
        $completedValues = $sprints->map(fn ($s) => $s->completed_points);

        $rolling = $completedValues->take(-3);

        return [
            'velocitySprints' => $sprints,
            'velocityStats' => [
                ['label' => 'Completed sprints', 'value' => $sprints->count(), 'sub' => ''],
                ['label' => 'Avg velocity',      'value' => number_format($completedValues->avg() ?? 0, 1), 'sub' => 'pts / sprint'],
                ['label' => 'Rolling 3-sprint',  'value' => number_format($rolling->avg() ?? 0, 1), 'sub' => 'pts / sprint'],
                ['label' => 'Best sprint',       'value' => $completedValues->max() ?? 0, 'sub' => 'pts'],
            ],
        ];
    }
}