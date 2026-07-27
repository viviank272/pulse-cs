<?php

namespace App\Http\Controllers;

use App\Models\BacklogItem;
use Illuminate\Http\Request;

class BacklogController extends Controller
{
    public function index(Request $request)
    {
        $types = ['All types', 'Bug', 'Task', 'Epic', 'User Story', 'Feature', 'Tech Debt', 'Spike'];
        $statuses = ['All statuses', 'New', 'Ready', 'In Progress', 'In Review', 'Refined', 'Done', 'Cancelled'];

        $typeFilter = in_array($request->query('type'), $types, true) ? $request->query('type') : 'All types';
        $statusFilter = in_array($request->query('status'), $statuses, true) ? $request->query('status') : 'All statuses';
        $search = trim($request->query('q', ''));

        $items = BacklogItem::query()
            ->when($typeFilter !== 'All types', fn ($query) => $query->where('type', $typeFilter))
            ->when($statusFilter !== 'All statuses', fn ($query) => $query->where('status', $statusFilter))
            ->when($search !== '', function ($query) use ($search) {
                // Tags are JSON, so they're matched as text alongside the title.
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('tags', 'like', "%{$search}%");
                });
            })
            ->orderBy('id')
            ->get();

        return view('backlog', [
            'items' => $items,
            'types' => $types,
            'statuses' => $statuses,
            'typeFilter' => $typeFilter,
            'statusFilter' => $statusFilter,
            // Epics and features are the only valid parents in the New item modal.
            'parentOptions' => BacklogItem::whereIn('type', ['Epic', 'Feature'])->orderBy('title')->get(),
            'assigneeOptions' => \App\Models\User::orderBy('name')->get(),
            'themeOptions' => \App\Models\Theme::orderBy('name')->get(),
            'releaseOptions' => \App\Models\Release::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:Bug,Task,Epic,User Story,Feature,Tech Debt,Spike'],
            'status' => ['required', 'in:New,Ready,In Progress,In Review,Refined,Done,Cancelled'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'acceptance_criteria' => ['nullable', 'string'],
            'priority' => ['required', 'in:Low,Medium,High,Urgent'],
            'points' => ['nullable', 'integer', 'min:0', 'max:100'],
            'due_date' => ['nullable', 'date'],
            'assignee_id' => ['nullable', 'exists:users,id'],
            'parent_id' => ['nullable', 'exists:backlog_items,id'],
            'tags' => ['nullable', 'string'],
            'theme_id' => ['nullable', 'exists:themes,id'],
            'release_id' => ['nullable', 'exists:releases,id'],
        ]);

        // "frontend, api" -> ['frontend', 'api']
        $data['tags'] = collect(explode(',', $data['tags'] ?? ''))
            ->map(fn ($tag) => trim($tag))
            ->filter()
            ->values()
            ->all();

        $data['points'] = $data['points'] ?? 0;

        BacklogItem::create($data);

        return back();
    }
}