<?php

namespace App\Http\Controllers;

use App\Models\Milestone;
use App\Models\Objective;
use App\Models\Release;
use App\Models\Theme;
use Illuminate\Http\Request;

class RoadmapController extends Controller
{
    public function storeObjective(Request $request)
    {
         Objective::create($request->validateWithBag('objective', [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'quarter' => ['required', 'in:Full year,Q1,Q2,Q3,Q4'],
        ]) + ['status' => 'Draft']);

        return back();
    }

    public function storeTheme(Request $request)
    {
        Theme::create($request->validateWithBag('theme', [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'objective_id' => ['nullable', 'exists:objectives,id'],
            'color' => ['required', 'string', 'max:7'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]));

        return back();
    }

    public function storeRelease(Request $request)
    {
        Release::create($request->validateWithBag('release', [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'target_date' => ['nullable', 'date'],
            'released_on' => ['nullable', 'date'],
            'status' => ['required', 'in:Planned,In Progress,Released'],
        ]));

        return back();
    }

    public function storeMilestone(Request $request)
    {
        Milestone::create($request->validateWithBag('milestone', [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'date' => ['nullable', 'date'],
            'status' => ['required', 'in:Upcoming,In Progress,At Risk,Done'],
            'release_id' => ['nullable', 'exists:releases,id'],
            'theme_id' => ['nullable', 'exists:themes,id'],
        ]));

        return back();
    }

    public function index(Request $request)
    {
        $tabs = [
            'timeline'   => ['label' => 'Timeline / Gantt', 'hint' => 'Visual timeline of themes, releases, and milestones.'],
            'quarterly'  => ['label' => 'Quarterly',        'hint' => 'Quarter-by-quarter breakdown of objectives, releases, and milestones.'],
            'releases'   => ['label' => 'Releases',         'hint' => 'Every planned and shipped release.'],
            'milestones' => ['label' => 'Milestones',       'hint' => 'Date-based checkpoints across the roadmap.'],
            'themes'     => ['label' => 'Themes',           'hint' => 'Initiative buckets and what they contain.'],
            'objectives' => ['label' => 'Objectives',       'hint' => 'Strategic goals the roadmap ladders up to.'],
            'portfolio'  => ['label' => 'Portfolio',        'hint' => 'Cross-product view of all roadmaps.'],
        ];

        $activeTab = array_key_exists($request->query('tab'), $tabs) ? $request->query('tab') : 'timeline';

        $themes = Theme::with(['objective', 'items'])->orderBy('start_date')->get();
        $releases = Release::with(['items', 'milestones'])->orderBy('target_date')->get();
        $milestones = Milestone::with(['release', 'theme'])->orderBy('date')->get();
        $objectives = Objective::with('themes.items')->orderBy('year')->orderBy('quarter')->get();

        // Timeline spans the month of the earliest date through the month of the latest.
        $allDates = $themes->pluck('start_date')
            ->merge($themes->pluck('end_date'))
            ->merge($releases->pluck('target_date'))
            ->merge($milestones->pluck('date'))
            ->filter();

        $timelineStart = $allDates->min()?->copy()->startOfMonth() ?? now()->startOfMonth();
        $timelineEnd = $allDates->max()?->copy()->endOfMonth() ?? now()->addMonths(9)->endOfMonth();

        $months = [];
        for ($month = $timelineStart->copy(); $month->lte($timelineEnd); $month->addMonth()) {
            $months[] = $month->format("M y");
        }

        return view('roadmap', [
            'tabs' => $tabs,
            'activeTab' => $activeTab,
            'themes' => $themes,
            'releases' => $releases,
            'milestones' => $milestones,
            'objectives' => $objectives,
            'months' => $months,
            'timelineStart' => $timelineStart,
            'timelineEnd' => $timelineEnd,
        ]);
    }
}