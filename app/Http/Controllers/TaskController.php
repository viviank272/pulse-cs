<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index()
    {
        // with('account') loads every task's account in one extra query
        // instead of one per row.
        $tasks = Task::with('account')->orderBy('due_date')->get();

        return view('tasks', [
            'open' => $tasks->where('status', 'Open'),
            'inProgress' => $tasks->where('status', 'In Progress'),
            'completed' => $tasks->where('status', 'Completed'),
            'accountOptions' => Account::orderBy('name')->get(),
            'assigneeOptions' => User::orderBy('name')->get(),
        ]);
    }

    public function advance(Task $task)
    {
        // Checkbox cycles the task forward, then back to Open from Completed.
        $next = match ($task->status) {
            'Open' => 'In Progress',
            'In Progress' => 'Completed',
            default => 'Open',
        };

        $task->update(['status' => $next]);

        return back();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'account_id' => ['nullable', 'exists:accounts,id'],
            'assignee_id' => ['nullable', 'exists:users,id'],
            'priority' => ['required', 'in:Low,Medium,High,Urgent'],
            'due_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
        ]);

        Task::create($data + ['status' => 'Open']);

        return back();
    }
}