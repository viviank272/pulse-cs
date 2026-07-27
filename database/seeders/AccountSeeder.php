<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;

class AccountSeeder extends Seeder
{
    public function run(): void
    {
        // Renewal offsets are kept relative to today so the seeded data
        // reads the same as the prototype whenever you re-run it.
        $accounts = [
            ['name' => 'Atlas Robotics',      'industry' => 'Manufacturing',       'employees' => 2200, 'status' => 'At Risk',    'health' => 41, 'region' => 'North America', 'arr' => 420000, 'renewal_in' => 14],
            ['name' => 'Beacon Education',    'industry' => 'Education',           'employees' => 240,  'status' => 'Onboarding', 'health' => 62, 'region' => 'North America', 'arr' => 42000,  'renewal_in' => 326],
            ['name' => 'Cinder Studios',      'industry' => 'Gaming',              'employees' => 95,   'status' => 'Churned',    'health' => 18, 'region' => 'APAC',          'arr' => 18000,  'renewal_in' => -38],
            ['name' => 'Helios Solar',        'industry' => 'Energy',              'employees' => 420,  'status' => 'Active',     'health' => 76, 'region' => 'EMEA',          'arr' => 96000,  'renewal_in' => 216],
            ['name' => 'Lumen Health',        'industry' => 'Healthcare',          'employees' => 680,  'status' => 'Onboarding', 'health' => 68, 'region' => 'North America', 'arr' => 210000, 'renewal_in' => 296],
            ['name' => 'Northwind Logistics', 'industry' => 'Logistics',           'employees' => 1200, 'status' => 'Active',     'health' => 82, 'region' => 'North America', 'arr' => 180000, 'renewal_in' => 71],
            ['name' => 'Polaris Aviation',    'industry' => 'Travel',              'employees' => 1700, 'status' => 'Active',     'health' => 85, 'region' => 'EMEA',          'arr' => 330000, 'renewal_in' => 36],
            ['name' => 'Quanta Retail',       'industry' => 'Retail',              'employees' => 880,  'status' => 'Active',     'health' => 79, 'region' => 'LATAM',         'arr' => 125000, 'renewal_in' => 121],
            ['name' => 'Tidewater Bank',      'industry' => 'Financial Services',  'employees' => 5400, 'status' => 'Active',     'health' => 91, 'region' => 'EMEA',          'arr' => 780000, 'renewal_in' => 156],
            ['name' => 'Vertex Media',        'industry' => 'Media',               'employees' => 310,  'status' => 'At Risk',    'health' => 34, 'region' => 'APAC',          'arr' => 64000,  'renewal_in' => -3],
        ];

        foreach ($accounts as $account) {
            $offset = $account['renewal_in'];
            unset($account['renewal_in']);

            $account['renewal_date'] = now()->addDays($offset)->toDateString();

            // updateOrCreate keeps re-seeding from duplicating rows.
            Account::updateOrCreate(['name' => $account['name']], $account);
        }
    }
}