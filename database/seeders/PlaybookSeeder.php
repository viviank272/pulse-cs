<?php

namespace Database\Seeders;

use App\Models\Playbook;
use Illuminate\Database\Seeder;

class PlaybookSeeder extends Seeder
{
    public function run(): void
    {
        $playbooks = [
            [
                'name' => 'New customer onboarding',
                'description' => 'Kickoff playbook for the first 30 days of a new account.',
                'trigger' => 'status:onboarding',
                'steps' => [
                    ['Welcome call', 3, 'high'],
                    ['Technical setup review', 7, 'medium'],
                    ['Success plan draft', 14, 'high'],
                    ['30-day check-in', 30, 'medium'],
                ],
            ],
            [
                'name' => 'At-risk recovery',
                'description' => 'Run when health drops below 50.',
                'trigger' => 'health:lt:50',
                'steps' => [
                    ['Executive escalation', 1, 'urgent'],
                    ['Root cause discovery', 5, 'high'],
                    ['Recovery plan', 10, 'high'],
                ],
            ],
            [
                'name' => 'Renewal preparation',
                'description' => 'Engage executive sponsor 90 days before renewal.',
                'trigger' => 'renewal:90d',
                'steps' => [
                    ['Usage business review', 14, 'medium'],
                    ['Renewal proposal', 30, 'high'],
                    ['Executive alignment', 21, 'high'],
                ],
            ],
            [
                'name' => 'Data migration',
                'description' => 'Data migration',
                'trigger' => 'onboarding',
                'steps' => [
                    ['Raise the ticket', 7, 'medium'],
                    ['Get the price', 7, 'medium'],
                ],
            ],
        ];

        foreach ($playbooks as $data) {
            $playbook = Playbook::updateOrCreate(['name' => $data['name']], [
                'description' => $data['description'],
                'trigger' => $data['trigger'],
                'status' => 'Active',
            ]);

            // Rebuild steps on each run so re-seeding can't duplicate them.
            $playbook->steps()->delete();

            foreach ($data['steps'] as $position => [$title, $dueInDays, $priority]) {
                $playbook->steps()->create([
                    'title' => $title,
                    'due_in_days' => $dueInDays,
                    'priority' => $priority,
                    'position' => $position,
                ]);
            }
        }
    }
}