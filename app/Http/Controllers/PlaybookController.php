<?php

namespace App\Http\Controllers;

use App\Models\Playbook;
use Illuminate\Http\Request;

class PlaybookController extends Controller
{
    public function store(request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'trigger' => ['nullable', 'string', 'max:255'],
            'steps' => ['array'],
            'steps.*.title' => ['nullable', 'string', 'max:255'],
            'steps.*.due_in_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'steps.*.priority' => ['nullable', 'in:medium,high,urgent'],
        ]);

        $playbook = playbook::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'trigger' => $data['trigger'] ?? null,
            'status' => 'active',
        ]);

        // rows with no title are ignored — the form always renders one empty row.
        $position = 0;
        foreach ($data['steps'] ?? [] as $step) {
            if (blank($step['title'] ?? null)) {
                continue;
            }

            $playbook->steps()->create([
                'title' => $step['title'],
                'due_in_days' => $step['due_in_days'] ?? 7,
                'priority' => $step['priority'] ?? 'medium',
                'position' => $position++,
            ]);
        }

        return back();
    }

    public function destroy(playbook $playbook)
    {
        // steps go with it — the foreign key cascades.
        $playbook->delete();

        return back();
    }

    public function index()
    {
        return view('playbooks', [
            'playbooks' => Playbook::with('steps')->orderBy('id')->get(),
        ]);
    }
}