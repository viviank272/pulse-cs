<?php

namespace Database\Seeders;

use App\Models\BacklogItem;
use App\Models\Sprint;
use Illuminate\Database\Seeder;

class SprintSeeder extends Seeder
{
    public function run(): void
    {
        // Sprint 25 is the current two-week window; earlier sprints step back from it.
        $currentStart = now()->startOfWeek();

        $sprints = [
            ['name' => 'Sprint 25', 'offset' => 0,   'status' => 'planning',  'capacity' => 44, 'goal' => 'Caching layer rollout + mobile polish.'],
            ['name' => 'Sprint 24', 'offset' => -14, 'status' => 'active',    'capacity' => 44, 'goal' => 'Audit log GA + onboarding checklist v1.'],
            ['name' => 'Sprint 23', 'offset' => -28, 'status' => 'completed', 'capacity' => 40, 'goal' => 'SSO hardening.'],
            ['name' => 'Sprint 22', 'offset' => -42, 'status' => 'completed', 'capacity' => 40, 'goal' => 'Audit log foundations.'],
        ];

        foreach ($sprints as $sprint) {
            $start = $currentStart->copy()->addDays($sprint['offset']);

            Sprint::updateOrCreate(['name' => $sprint['name']], [
                'goal' => $sprint['goal'],
                'start_date' => $start->toDateString(),
                'end_date' => $start->copy()->addDays(11)->toDateString(),
                'capacity' => $sprint['capacity'],
                'status' => $sprint['status'],
            ]);
        }

        // The eight items that made up Sprint 25 in the prototype.
        $sprint25 = Sprint::where('name', 'Sprint 25')->first();

        $inSprint = [
            'Distributed cache rollout',
            'Mobile-responsive dashboard',
            'Fix Quickbooks bug',
            'Slack notifications for audit events',
            'Admin can revoke user sessions',
            'Cache warmer background job',
            'Mobile nav overlaps content on iOS 18',
            'As an admin I get weekly audit digest email',
        ];

        BacklogItem::whereIn('title', $inSprint)->update(['sprint_id' => $sprint25->id]);

        // Completed sprints get done items, so velocity has something to average.
        $sprint23 = Sprint::where('name', 'Sprint 23')->first();
        $sprint22 = Sprint::where('name', 'Sprint 22')->first();

        BacklogItem::whereIn('title', [
            'SSO login redirect loop for Azure tenants',
            'SSO configuration UI',
            'Enterprise SSO',
            'Consolidate auth middleware',
        ])->update(['sprint_id' => $sprint23->id]);

        BacklogItem::whereIn('title', [
            'Audit log data model',
            'Show audit log to admins',
            'Wire audit export CSV job',
            'Audit log timestamps off by TZ on export',
            'As an admin I can invite users via SCIM',
        ])->update(['sprint_id' => $sprint22->id]);
    }
}