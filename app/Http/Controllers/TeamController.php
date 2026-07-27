<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    public function addRole(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => ['required', 'exists:roles,name'],
        ]);

        $roleId = \App\Models\Role::where('name', $data['role'])->value('id');

        // syncWithoutDetaching adds the role without dropping existing ones.
        $user->roles()->syncWithoutDetaching([$roleId]);

        return back();
    }

    public function removeRole(User $user, \App\Models\Role $role)
    {
        $user->roles()->detach($role->id);

        return back();
    }

    public function setAccount(Request $request, User $user)
    {
        $data = $request->validate([
            'account_id' => ['nullable', 'exists:accounts,id'],
        ]);

        $user->update(['account_id' => $data['account_id'] ?: null]);

        return back();
    }

    public function index(Request $request)
    {
        $search = trim($request->query('q', ''));

        $users = User::with(['roles', 'account'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('id')
            ->get();

        // Counts come from the roles table, so they ignore the search filter.
        $roles = Role::withCount('users')->get()->keyBy('name');

        return view('team', [
            'users' => $users,
            'q' => $search,
            'summary' => [
                ['label' => 'Admins',    'value' => $roles['admin']->users_count ?? 0,    'icon' => '🛡'],
                ['label' => 'CSMs',      'value' => $roles['csm']->users_count ?? 0,      'icon' => '👥'],
                ['label' => 'Customers', 'value' => $roles['customer']->users_count ?? 0, 'icon' => '🏢'],
            ],
            'roleOptions' => Role::orderBy('name')->pluck('name'),
            'accountOptions' => Account::orderBy('name')->get(),
        ]);
    }
}