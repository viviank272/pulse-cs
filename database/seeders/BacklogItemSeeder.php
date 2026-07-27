<?php

namespace Database\Seeders;

use App\Models\BacklogItem;
use Illuminate\Database\Seeder;

class BacklogItemSeeder extends Seeder
{
    public function run(): void
    {
        // Columns: type, title, tags, status, priority, points
        $items = [
            ['Bug', 'SSO login redirect loop for Azure tenants', ['sso', 'bug'], 'Done', 'Urgent', 3],
            ['Bug', 'Session cookie expires early on Safari', ['safari', 'auth'], 'In Progress', 'Urgent', 3],
            ['Bug', 'Checklist state resets on reload', ['onboarding', 'bug'], 'Done', 'High', 2],
            ['Bug', 'Rate limiter counts internal jobs', ['perf', 'bug', 'blocked'], 'In Progress', 'High', 2],
            ['Task', 'Wire audit export CSV job', ['audit'], 'Done', 'High', 3],
            ['Epic', 'Distributed cache rollout', ['perf', 'cache'], 'Refined', 'High', 13],
            ['User Story', 'Show audit log to admins', ['audit'], 'Done', 'High', 8],
            ['Feature', 'Audit log data model', ['audit'], 'Done', 'High', 5],
            ['Epic', 'Enterprise SSO', ['sso', 'enterprise'], 'Done', 'High', 13],
            ['Feature', 'Export audit log to CSV', ['audit', 'export'], 'In Progress', 'High', 5],
            ['Epic', 'Guided onboarding checklist', ['onboarding'], 'In Progress', 'High', 13],
            ['Bug', 'Audit log timestamps off by TZ on export', ['audit', 'bug'], 'Done', 'High', 2],
            ['Feature', 'SSO configuration UI', ['sso'], 'Done', 'High', 8],
            ['Tech Debt', 'Multitenancy functionality', [], 'New', 'High', 2],
            ['User Story', 'Fix Quickbooks bug', [], 'New', 'High', 2],
            ['Task', 'Add Prom metrics for rate limiter', ['observability', 'perf'], 'Done', 'Medium', 2],
            ['Bug', 'Mobile nav overlaps content on iOS 18', ['mobile', 'bug'], 'Ready', 'Medium', 2],
            ['Feature', 'Cache warmer background job', ['perf', 'cache'], 'Ready', 'Medium', 5],
            ['Task', 'Add feature flag for rate limiter v2', ['perf', 'flag'], 'Done', 'Medium', 1],
            ['User Story', 'Admin can filter audit log by action', ['audit'], 'In Review', 'Medium', 3],
            ['Feature', 'Onboarding sample data seeder', ['onboarding'], 'In Progress', 'Medium', 5],
            ['User Story', 'Show blocked reason on audit failure', ['audit', 'blocked'], 'In Progress', 'Medium', 3],
            ['User Story', 'Show welcome banner on empty dashboard', ['onboarding'], 'Done', 'Medium', 3],
            ['Task', 'Design review: onboarding checklist v2', ['design'], 'Ready', 'Medium', 2],
            ['User Story', 'Admin can revoke user sessions', ['security'], 'Ready', 'Medium', 5],
            ['User Story', 'As an admin I can invite users via SCIM', ['scim'], 'Done', 'Medium', 8],
            ['Tech Debt', 'Consolidate auth middleware', ['refactor'], 'Done', 'Medium', 5],
            ['Spike', 'Investigate Redis vs Dragonfly for cache tier', ['perf', 'spike'], 'Done', 'Medium', 3],
            ['Feature', 'Mobile-responsive dashboard', ['mobile', 'ui'], 'Ready', 'Medium', 8],
            ['Feature', 'Rate limiter v2', ['perf'], 'In Progress', 'Medium', 8],
            ['Task', 'Instrument onboarding funnel', ['analytics'], 'Ready', 'Medium', 3],
            ['User Story', 'Checklist component with progress state', ['onboarding', 'ui'], 'In Review', 'Medium', 5],
            ['Spike', 'Evaluate OpenTelemetry pipeline', ['observability'], 'Ready', 'Medium', 3],
            ['Epic', 'Native mobile app foundations', ['mobile', 'foundation'], 'New', 'Medium', 21],
            ['Spike', 'Investigate flaky SSO E2E tests', ['testing', 'spike'], 'Ready', 'Low', 2],
            ['Feature', 'Cancel: extra audit export formats', ['audit'], 'Cancelled', 'Low', 3],
            ['Feature', 'Copy improvements for onboarding checklist', ['copy'], 'Done', 'Low', 2],
            ['User Story', 'As an admin I get weekly audit digest email', ['email', 'audit'], 'Refined', 'Low', 3],
            ['Feature', 'Slack notifications for audit events', ['integrations'], 'Refined', 'Low', 5],
        ];

        // Seeded 12 days back so the aging report has the same shape as the prototype.
        $createdAt = now()->subDays(12);

        foreach ($items as [$type, $title, $tags, $status, $priority, $points]) {
            $item = BacklogItem::updateOrCreate(['title' => $title], [
                'type' => $type,
                'tags' => $tags,
                'status' => $status,
                'priority' => $priority,
                'points' => $points,
            ]);

            // created_at is guarded, so it's set explicitly rather than mass assigned.
            $item->forceFill(['created_at' => $createdAt])->save();
        }
    }
}