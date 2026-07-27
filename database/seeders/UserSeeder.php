<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin', 'csm', 'customer'] as $name) {
            Role::updateOrCreate(['name' => $name]);
        }

        $roleIds = Role::pluck('id', 'name');

        // Columns: name, email, roles
        $users = [
            ['Billy Rukanga', 'billyrukanga.br@gmail.com', ['customer', 'admin', 'csm']],
            ['Phaisal', 'phaisal@streamlinehealth.org', ['customer', 'admin']],
            ['Samuel Mugisha', 'samuel.gisha@gmail.com', ['admin']],
            ['Gentle Mugisha', 'techteam@adminie.com', ['admin']],
            ['Vivian Komuhendo', 'viviankomuhendo@gmail.com', ['customer', 'admin']],
        ];

        foreach ($users as [$name, $email, $roles]) {
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make('password'),
            ]);

            // sync replaces the pivot rows, so re-seeding can't duplicate them.
            $user->roles()->sync(collect($roles)->map(fn ($role) => $roleIds[$role])->all());
        }

        // A couple of assigned items so the workload report has something to group by.
        $samuel = User::where('email', 'samuel.gisha@gmail.com')->first();

        \App\Models\BacklogItem::whereIn('title', [
            'Multitenancy functionality',
            'Fix Quickbooks bug',
        ])->update(['assignee_id' => $samuel->id]);
    }
}