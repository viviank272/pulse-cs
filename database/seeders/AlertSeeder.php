<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Alert;
use Illuminate\Database\Seeder;

class AlertSeeder extends Seeder
{
    public function run(): void
    {
        // Columns: severity, status, tag, title, detail, account
        $alerts = [
            ['Critical', 'Open', 'health drop', 'Health score dropped 18 points', 'Atlas Robotics went from 59 to 41 in 30 days.', 'Atlas Robotics'],
            ['Warning', 'Open', 'low usage', 'Weekly active users down 38%', 'Usage decline across the engineering org.', 'Atlas Robotics'],
            ['Critical', 'Open', 'churn risk', 'High churn risk', 'Vertex Media: NPS -22, no logins from primary contact in 21 days.', 'Vertex Media'],
            ['Info', 'Open', 'renewal upcoming', 'Renewal in 95 days', 'Start renewal motion for Northwind.', 'Northwind Logistics'],
            ['Warning', 'Open', 'support escalation', 'Three P1 tickets this week', 'Helios Solar opened 3 P1 tickets in 7 days.', 'Helios Solar'],
            ['Info', 'Acknowledged', 'milestone', 'Reached 90+ health', 'Tidewater Bank crossed a 90 health score.', 'Tidewater Bank'],
            ['Critical', 'Resolved', 'churn risk', 'Account churned', 'Cinder Studios did not renew.', 'Cinder Studios'],
        ];

        $accountIds = Account::pluck('id', 'name');

        foreach ($alerts as [$severity, $status, $tag, $title, $detail, $account]) {
            Alert::updateOrCreate(['title' => $title], [
                'severity' => $severity,
                'status' => $status,
                'tag' => $tag,
                'detail' => $detail,
                'account_id' => $accountIds[$account] ?? null,
            ]);
        }
    }
}