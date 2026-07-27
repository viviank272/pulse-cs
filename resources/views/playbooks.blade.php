@extends('layouts.app')

@php
    // Display-only map. Data now comes from PlaybookController.
    $priorityColors = [
        'medium' => 'text-gray-500',
        'high' => 'text-amber-600',
        'urgent' => 'text-red-600',
        'low' => 'text-gray-400',
    ];
@endphp

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold">Playbooks</h1>
            <p class="text-gray-500">Reusable workflows your team runs against accounts.</p>
        </div>
        <button onclick="document.getElementById('new-playbook-modal').showModal()"
                class="bg-slate-900 text-white text-sm px-4 py-2 rounded-md">
            + New playbook
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach ($playbooks as $playbook)
            <div class="bg-white border border-gray-200 rounded-lg p-5">
                <div class="flex items-center justify-between mb-2">
                    <h2 class="font-semibold">{{ $playbook->name }}</h2>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="px-2 py-0.5 rounded-full text-xs bg-green-100 text-green-700">{{ $playbook->status }}</span>
                        <form method="post" action="{{ route('playbooks.destroy', $playbook) }}"
                              onsubmit="return confirm('delete this playbook and its steps?')">
                            @csrf
                            @method('delete')
                            <button type="submit" class="text-gray-300 hover:text-red-600" title="delete">🗑</button>
                        </form>
                    </div>
                </div>
                <p class="text-gray-500 text-sm mb-1">{{ $playbook->description }}</p>
                <p class="text-indigo-600 text-xs font-mono mb-4">{{ $playbook->trigger }}</p>

                <div class="space-y-3">
                    @foreach ($playbook->steps as $i => $step)
                        <div class="flex items-start gap-3">
                            <span class="shrink-0 w-5 h-5 rounded-full bg-gray-100 text-gray-600 text-xs flex items-center justify-center mt-0.5">
                                {{ $i + 1 }}
                            </span>
                            <div>
                                <p class="text-sm font-medium">{{ $step->title }}</p>
                                <p class="text-xs text-gray-400">
                                    {{ $step->due_label }} · <span class="{{ $priorityColors[$step->priority] }}">{{ $step->priority }}</span>
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    {{-- New playbook modal --}}
    <dialog id="new-playbook-modal"
            style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); margin: 0; width: 650px; max-width: 90vw; max-height: 85vh;"
            class="rounded-lg p-0 backdrop:bg-black/50 overflow-y-auto">
        <form method="post" action="{{ route('playbooks.store') }}" class="p-6">
            @csrf
            <div class="flex items-center justify-between mb-5">
                <h2 class="text-lg font-semibold">New playbook</h2>
                <button type="button" onclick="document.getElementById('new-playbook-modal').close()"
                        class="text-gray-400 hover:text-gray-600">✕</button>
            </div>

            @if ($errors->any())
                <div class="bg-red-50 border border-red-200 rounded-md p-3 mb-4">
                    <ul class="text-xs text-red-700 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="w-full border border-gray-200 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Description</label>
                    <textarea name="description" rows="2" class="w-full border border-gray-200 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('description') }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Trigger (optional)</label>
                    <input type="text" name="trigger" value="{{ old('trigger') }}" placeholder="e.g. onboarding_started" class="w-full border border-gray-200 rounded-md px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-medium">Steps</label>
                        <button type="button" onclick="addPlaybookStep()"
                                class="flex items-center gap-1 border border-gray-200 rounded-md px-3 py-1.5 text-sm hover:bg-gray-50">
                            + Add step
                        </button>
                    </div>
                    <div id="playbook-steps" class="space-y-2"></div>
                </div>
            </div>

            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="document.getElementById('new-playbook-modal').close()"
                        class="px-4 py-2 rounded-md border border-gray-200 text-sm hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-md bg-indigo-900 text-white text-sm font-semibold hover:bg-indigo-800">
                    Create playbook
                </button>
            </div>
        </form>
    </dialog>

    <script>
        const playbookSteps = document.getElementById('playbook-steps');

        function addPlaybookStep() {
            const index = playbookSteps.children.length + 1;
            const row = document.createElement('div');
            row.className = 'flex items-center gap-2';
            const i = playbookSteps.children.length;
            row.innerHTML = `
                <input type="text" name="steps[${i}][title]" placeholder="Step ${index} title"
                       class="flex-1 border border-gray-200 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <input type="number" name="steps[${i}][due_in_days]" value="7"
                       class="w-20 border border-gray-200 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <select name="steps[${i}][priority]" class="w-32 border border-gray-200 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option>medium</option>
                    <option>high</option>
                    <option>urgent</option>
                </select>
                <button type="button" onclick="this.parentElement.remove()"
                        class="text-gray-400 hover:text-red-600 px-1">🗑</button>
            `;
            playbookSteps.appendChild(row);
        }

        // Start with one empty step row, matching the prototype.
        addPlaybookStep();
    </script>
@endsection