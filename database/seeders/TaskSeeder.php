<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Task;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    public function run(): void
    {
        // Columns: title, account, status, priority, due offset in days
        $tasks = [
            ['Quarterly business review', 'Northwind Logistics', 'Open', 'Medium', -10],
            ['Renewal proposal', 'Tidewater Bank', 'Open', 'High', -3],
            ['Technical setup review', 'Lumen Health', 'In Progress', 'Medium', -20],
            ['Root cause discovery interview', 'Atlas Robotics', 'In Progress', 'High', -19],
            ['Usage business review', 'Polaris Aviation', 'In Progress', 'Medium', -6],
            ['Lumen welcome call', 'Lumen Health', 'Completed', 'High', -27],
            ['Schedule executive escalation call', 'Atlas Robotics', 'Completed', 'Urgent', -22],
            ['Recovery plan draft', 'Vertex Media', 'Completed', 'High', -17],
            ['Beacon success plan', 'Beacon Education', 'Completed', 'Medium', -14],
        ];

        // One lookup instead of a query per task.
        $accountIds = Account::pluck('id', 'name');

        foreach ($tasks as [$title, $account, $status, $priority, $dueOffset]) {
            Task::updateOrCreate(['title' => $title], [
                'account_id' => $accountIds[$account] ?? null,
                'status' => $status,
                'priority' => $priority,
                'due_date' => now()->addDays($dueOffset)->toDateString(),
            ]);
        }
    }
}