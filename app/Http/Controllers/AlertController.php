<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Alert;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function resolve(Alert $alert)
    {
        $alert->update(['status' => 'Resolved']);

        return back();
    }

    public function index()
    {
        return view('alerts', [
            'alerts' => Alert::with('account')->orderBy('id')->get(),
            'accountOptions' => Account::orderBy('name')->get(),
        ]);
    }

    public function resolveAll()
    {
        Alert::open()->update(['status' => 'Resolved']);

        return back();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'account_id' => ['nullable', 'exists:accounts,id'],
            'tag' => ['required', 'string', 'max:255'],
            'severity' => ['required', 'in:Info,Warning,Critical'],
            'detail' => ['nullable', 'string'],
        ]);

        Alert::create($data + ['status' => 'Open']);

        return back();
    }
}