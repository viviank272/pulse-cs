<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Alert;
use App\Models\Task;

class DashboardController extends Controller
{
    public function index()
    {
        $active = Account::whereNot('status', 'Churned')->get();

        $stats = [
            [
                'label' => 'Active ARR',
                'value' => '$' . round($active->sum('arr') / 1000000, 1) . 'M',
            ],
            [
                'label' => 'Active customers',
                'value' => $active->count(),
            ],
            [
                'label' => 'Avg. health',
                'value' => $active->count() ? (int) round($active->avg('health')) : 0,
            ],
            [
                'label' => 'At risk',
                'value' => Account::where('status', 'At Risk')->count(),
            ],
        ];

        return view('dashboard', [
            'stats' => $stats,
            'topAccounts' => Account::whereNot('status', 'Churned')->orderByDesc('arr')->take(8)->get(),
            'alerts' => Alert::open()->with('account')->orderBy('id')->take(5)->get(),
            'tasks' => Task::whereNot('status', 'Completed')->with('account')->orderBy('due_date')->take(5)->get(),
        ]);
    }
}