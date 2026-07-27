<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $filters = ['All', 'Active', 'Onboarding', 'At Risk', 'Churned'];

        $activeFilter = in_array($request->query('status'), $filters, true)
            ? $request->query('status')
            : 'All';

        $search = trim($request->query('q', ''));

        $accounts = Account::query()
            ->when($activeFilter !== 'All', fn ($query) => $query->where('status', $activeFilter))
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->get();

        return view('accounts', [
            'accounts' => $accounts,
            'totalAccounts' => Account::count(),
            'filters' => $filters,
            'activeFilter' => $activeFilter,
        ]);
    }
}