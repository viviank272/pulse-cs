<?php

namespace Database\Seeders;

use App\Models\Milestone;
use App\Models\Objective;
use App\Models\Release;
use App\Models\Theme;
use Illuminate\Database\Seeder;

class RoadmapSeeder extends Seeder
{
    public function run(): void
    {
        // Objectives
        $objectives = [
            ['Complete software integrations', 2027, 'Q1', 'Draft'],
            ['Grow enterprise ARR 30%', 2026, 'Q3', 'On Track'],
            ['Improve platform reliability to 99.95%', 2026, 'Q3', 'At Risk'],
            ['Lift new-user activation to 55%', 2026, 'Q3', 'On Track'],
        ];

        foreach ($objectives as [$title, $year, $quarter, $status]) {
            Objective::updateOrCreate(['title' => $title], compact('year', 'quarter', 'status'));
        }

        $objectiveIds = Objective::pluck('id', 'title');

        // Themes — start/end dates drive the Gantt bars.
        $themes = [
            ['Performance & Scale',     '#3b82f6', 'Improve platform reliability to 99.95%', '2026-07-01', '2026-10-15'],
            ['Enterprise Readiness',    '#a855f7', 'Grow enterprise ARR 30%',                '2026-07-01', '2026-11-15'],
            ['Onboarding & Activation', '#10b981', 'Lift new-user activation to 55%',        '2026-07-01', '2026-09-10'],
            ['Hardware integrations',   '#6366f1', 'Complete software integrations',         '2026-07-01', '2026-07-20'],
            ['Mobile Experience',       '#f97316', null,                                     '2026-08-01', '2026-10-01'],
        ];

        foreach ($themes as [$name, $color, $objective, $start, $end]) {
            Theme::updateOrCreate(['name' => $name], [
                'color' => $color,
                'objective_id' => $objective ? ($objectiveIds[$objective] ?? null) : null,
                'start_date' => $start,
                'end_date' => $end,
            ]);
        }

        // Releases
        $releases = [
            ['v2027.1',                '2026-07-09', 'Planned'],
            ['v2.0 – Enterprise',      '2026-08-15', 'In Progress'],
            ['v2.1 – Fast & Reliable', '2026-09-30', 'Planned'],
            ['v2.2 – Activation',      '2026-11-15', 'Planned'],
        ];

        foreach ($releases as [$name, $target, $status]) {
            Release::updateOrCreate(['name' => $name], [
                'target_date' => $target,
                'status' => $status,
            ]);
        }

        $themeIds = Theme::pluck('id', 'name');
        $releaseIds = Release::pluck('id', 'name');

        // Milestones
        $milestones = [
            ['SSO beta with 3 design partners', '2026-07-28', 'In Progress', 'v2.0 – Enterprise',      'Enterprise Readiness'],
            ['Audit log GA',                    '2026-08-15', 'Upcoming',    'v2.0 – Enterprise',      'Enterprise Readiness'],
            ['p95 API latency Q3 target',       '2026-09-15', 'Upcoming',    'v2.1 – Fast & Reliable', 'Performance & Scale'],
            ['Launch event',                    '2026-09-25', 'Upcoming',    null,                     null],
            ['New onboarding checklist',        '2026-10-20', 'Upcoming',    'v2.2 – Activation',      'Onboarding & Activation'],
        ];

        foreach ($milestones as [$name, $date, $status, $release, $theme]) {
            Milestone::updateOrCreate(['name' => $name], [
                'date' => $date,
                'status' => $status,
                'release_id' => $release ? ($releaseIds[$release] ?? null) : null,
                'theme_id' => $theme ? ($themeIds[$theme] ?? null) : null,
            ]);
        }

        // Backlog items grouped by the theme and release they belong to.
        $assignments = [
            'Enterprise Readiness' => ['v2.0 – Enterprise', [
                'Enterprise SSO', 'SSO configuration UI', 'SSO login redirect loop for Azure tenants',
                'Session cookie expires early on Safari', 'Investigate flaky SSO E2E tests',
                'As an admin I can invite users via SCIM', 'Audit log data model', 'Show audit log to admins',
                'Export audit log to CSV', 'Wire audit export CSV job', 'Admin can filter audit log by action',
                'Audit log timestamps off by TZ on export', 'Show blocked reason on audit failure',
                'As an admin I get weekly audit digest email', 'Slack notifications for audit events',
                'Cancel: extra audit export formats',
            ]],
            'Performance & Scale' => ['v2.1 – Fast & Reliable', [
                'Distributed cache rollout', 'Cache warmer background job', 'Rate limiter v2',
                'Rate limiter counts internal jobs', 'Add feature flag for rate limiter v2',
                'Add Prom metrics for rate limiter', 'Investigate Redis vs Dragonfly for cache tier',
                'Evaluate OpenTelemetry pipeline', 'Consolidate auth middleware', 'Admin can revoke user sessions',
            ]],
            'Onboarding & Activation' => ['v2.2 – Activation', [
                'Guided onboarding checklist', 'Checklist component with progress state',
                'Checklist state resets on reload', 'Onboarding sample data seeder',
                'Show welcome banner on empty dashboard', 'Design review: onboarding checklist v2',
                'Instrument onboarding funnel', 'Copy improvements for onboarding checklist',
            ]],
            'Mobile Experience' => [null, [
                'Native mobile app foundations', 'Mobile-responsive dashboard',
                'Mobile nav overlaps content on iOS 18',
            ]],
            'Hardware integrations' => ['v2027.1', [
                'Multitenancy functionality', 'Fix Quickbooks bug',
            ]],
        ];

        foreach ($assignments as $theme => [$release, $titles]) {
            \App\Models\BacklogItem::whereIn('title', $titles)->update([
                'theme_id' => $themeIds[$theme] ?? null,
                'release_id' => $release ? ($releaseIds[$release] ?? null) : null,
            ]);
        }
    }
}