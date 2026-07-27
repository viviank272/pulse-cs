<?php

namespace App\Http\Controllers;

use App\Models\BacklogItem;
use App\Models\Sprint;

class MetricsController extends Controller
{
    public function index()
    {
        $total = BacklogItem::count();
        $done = BacklogItem::where('status', 'Done')->count();
        $open = BacklogItem::open()->count();

        $createdLast30 = BacklogItem::where('created_at', '>=', now()->subDays(30))->count();
        $doneLast30 = BacklogItem::where('status', 'Done')->where('updated_at', '>=', now()->subDays(30))->count();

        $completedSprints = Sprint::where('status', 'completed')->with('items')->orderBy('start_date')->get();
        $velocity = $completedSprints->count() ? round($completedSprints->avg->completed_points, 1) : 0;

        // A sprint "succeeds" when it completes at least 80% of what it planned.
        $successful = $completedSprints->filter(fn ($s) => $s->planned_points > 0 && $s->completed_points / $s->planned_points >= 0.8)->count();
        $successRate = $completedSprints->count() ? round($successful / $completedSprints->count() * 100) : 0;

        $techDebtOpen = BacklogItem::open()->ofType('Tech Debt')->count();
        $features = BacklogItem::ofType('Feature')->count();
        $featuresDone = BacklogItem::ofType('Feature')->where('status', 'Done')->count();
        $newBugs = BacklogItem::ofType('Bug')->where('created_at', '>=', now()->subDays(30))->count();

        $stats = [
            ['label' => 'Total backlog', 'value' => $total, 'sub' => "{$open} open", 'icon' => '▤'],
            ['label' => 'Backlog growth (30d)', 'value' => ($createdLast30 - $doneLast30 >= 0 ? '+' : '') . ($createdLast30 - $doneLast30), 'sub' => "{$createdLast30} in / {$doneLast30} out", 'icon' => '↗'],
            ['label' => 'Completion rate', 'value' => ($total ? round($done / $total * 100) : 0) . '%', 'sub' => "{$done}/{$total} done", 'icon' => '◎'],
            // Needs started_at / completed_at timestamps the schema doesn't track yet.
            ['label' => 'Lead time', 'value' => '—', 'sub' => 'not tracked', 'icon' => '⏱'],
            ['label' => 'Cycle time', 'value' => '—', 'sub' => 'not tracked', 'icon' => '📈'],
            ['label' => 'Velocity', 'value' => number_format($velocity, 1), 'sub' => 'avg pts / sprint (' . $completedSprints->count() . ')', 'icon' => '⏲'],
            ['label' => 'Sprint success rate', 'value' => $successRate . '%', 'sub' => "{$successful}/{$completedSprints->count()} sprints ≥80%", 'icon' => '◎'],
            ['label' => 'Technical debt', 'value' => ($open ? round($techDebtOpen / $open * 100) : 0) . '%', 'sub' => "{$techDebtOpen} open items", 'icon' => '🔧'],
            ['label' => 'Feature completion', 'value' => ($features ? round($featuresDone / $features * 100) : 0) . '%', 'sub' => "{$featuresDone}/{$features} features", 'icon' => '✦'],
            ['label' => 'Escaped defects (30d)', 'value' => $newBugs, 'sub' => 'new bugs reported', 'icon' => '🐞'],
        ];

        // Backlog flow: items created per week over the last four weeks.
        $flow = [];
        for ($i = 3; $i >= 0; $i--) {
            $weekStart = now()->subWeeks($i)->startOfWeek();
            $flow[] = [
                'label' => $weekStart->format('n/j'),
                'value' => BacklogItem::whereBetween('created_at', [$weekStart, $weekStart->copy()->endOfWeek()])->count(),
            ];
        }

        return view('metrics', [
            'stats' => $stats,
            'flow' => $flow,
            'sprints' => $completedSprints,
        ]);
    }
}