@extends('layouts.app')



@section('content')
    <h1 class="text-2xl font-bold">Team &amp; roles</h1>
    <p class="text-gray-500 mb-6">Grant admin, CSM, or customer access. Admins can do everything; CSMs work the CS portal; customers see only their linked account.</p>

    {{-- Role summary cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        @foreach ($summary as $card)
            <div class="bg-white rounded-lg border border-gray-200 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-gray-100 flex items-center justify-center text-gray-500">{{ $card['icon'] }}</div>
                <div>
                    <p class="text-sm text-gray-500">{{ $card['label'] }}</p>
                    <p class="text-xl font-bold">{{ $card['value'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- User table --}}
    <div class="bg-white rounded-lg border border-gray-200 p-5">
        <form method="GET" class="mb-5">
            <input type="text" name="q" value="{{ $q }}" placeholder="Search by name or email..."
                   class="w-full max-w-md border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </form>

        <table class="w-full">
            <thead>
                <tr class="border-b border-gray-200 text-left">
                    <th class="pb-3 text-xs font-medium text-gray-500 uppercase tracking-wide">User</th>
                    <th class="pb-3 text-xs font-medium text-gray-500 uppercase tracking-wide">Roles</th>
                    <th class="pb-3 text-xs font-medium text-gray-500 uppercase tracking-wide">Grant</th>
                    <th class="pb-3 text-xs font-medium text-gray-500 uppercase tracking-wide">Linked account</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr class="border-b border-gray-100">
                        <td class="py-4 pr-4 align-middle">
                            <p class="font-semibold text-sm">{{ $user->name }}</p>
                            <p class="text-xs text-indigo-600">{{ $user->email }}</p>
                        </td>
                        <td class="py-4 pr-4 align-middle">
                            <div class="flex flex-wrap gap-2">
                                @foreach ($user->roles as $role)
                                    <span class="inline-flex items-center gap-1.5 bg-gray-100 border border-gray-200 rounded-md px-2 py-1 text-xs text-gray-700">
                                        {{ $role->name }}
                                        <form method="post" action="{{ route('team.roles.remove', [$user, $role]) }}" class="inline">
                                            @csrf
                                            @method('delete')
                                            <button type="submit" class="text-gray-400 hover:text-gray-600">&times;</button>
                                        </form>
                                    </span>
                                @endforeach
                            </div>
                        </td>
                        <td class="py-4 pr-4 align-middle">
                            <form method="post" action="{{ route('team.roles.add', $user) }}">
                                @csrf
                                <select name="role" onchange="this.form.submit()" class="w-40 border border-gray-200 rounded-lg px-3 py-2 text-sm text-gray-500">
                                    <option value="">Add role</option>
                                    @foreach ($roleOptions as $role)
                                        <option>{{ $role }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                        <td class="py-4 align-middle">
                            <form method="POST" action="{{ route('team.account', $user) }}">
                                @csrf
                                @method('PATCH')
                                <select name="account_id" onchange="this.form.submit()" class="w-56 border border-gray-200 rounded-lg px-3 py-2 text-sm text-gray-500">
                                    <option value="">&mdash; No account &mdash;</option>
                                    @foreach ($accountOptions as $account)
                                        <option value="{{ $account->id }}" {{ $user->account_id === $account->id ? 'selected' : '' }}>{{ $account->name }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-8 text-center text-sm text-gray-500">No users match that search.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection