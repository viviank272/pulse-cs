<?php

namespace App\Http\Controllers;

use App\Models\BacklogItem;
use App\Models\Sprint;
use Illuminate\Http\Request;

class SprintController extends Controller
{
    public function store(Request $request)
    {
        $data = $this->validateSprint($request);

        $sprint = Sprint::create($data);

        return redirect()->route('sprints', ['sprint' => $sprint->id]);
    }

    public function update(Request $request, Sprint $sprint)
    {
        $sprint->update($this->validateSprint($request));

        return back();
    }

    public function destroy(Sprint $sprint)
    {
        // Items return to the backlog rather than being deleted.
        $sprint->delete();

        return redirect()->route('sprints');
    }

    private function validateSprint(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'goal' => ['nullable', 'string'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'capacity' => ['nullable', 'integer', 'min:0', 'max:500'],
            'status' => ['required', 'in:planning,active,completed'],
        ]);
    }

    public function index(Request $request)
    {
        $tabs = [
            'backlog'       => 'Sprint backlog',
            'burndown'      => 'Burndown',
            'burnup'        => 'Burnup',
            'review'        => 'Review',
            'retrospective' => 'Retrospective',
        ];

        $activeTab = array_key_exists($request->query('tab'), $tabs) ? $request->query('tab') : 'backlog';

        $sprints = Sprint::orderByDesc('start_date')->get();

        // Selected sprint comes from ?sprint=, defaulting to the most recent.
        $current = $sprints->firstWhere('id', (int) $request->query('sprint')) ?? $sprints->first();
        $current->load('items');

        // Velocity across completed sprints only.
        $completed = Sprint::where('status', 'completed')->with('items')->orderBy('start_date')->get();
        $avgVelocity = $completed->count() > 0
            ? round($completed->avg(fn ($sprint) => $sprint->completed_points), 1)
            : 0;

        return view('sprints', [
            'sprints' => $sprints,
            'current' => $current,
            'availableBacklog' => BacklogItem::open()->unassigned()->orderBy('title')->get(),
            'avgVelocity' => $avgVelocity,
            'tabs' => $tabs,
            'activeTab' => $activeTab,
        ]);
    }
}