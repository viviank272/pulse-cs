<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Pulse CS' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900 antialiased">
    <div class="flex min-h-screen">

        {{-- Sidebar --}}
        <aside class="w-60 shrink-0 bg-slate-900 text-slate-300 flex flex-col">
            <div class="px-5 py-5 flex items-center gap-2">
                <div class="w-7 h-7 rounded bg-indigo-600 flex items-center justify-center text-white text-sm font-bold">P</div>
                <span class="text-white font-semibold">Pulse CS</span>
            </div>

            <nav class="flex-1 px-3 space-y-6 overflow-y-auto">
                <details open class="group">
                    <summary class="flex items-center justify-between px-2 mb-2 cursor-pointer list-none">
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Customer Success</span>
                        <span class="text-slate-500 text-xs group-open:rotate-180 transition-transform">⌄</span>
                    </summary>
                    <div class="space-y-1">
                        <a href="{{ route('dashboard') }}"
                           class="flex items-center gap-2 px-2 py-2 rounded text-sm {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">
                            Dashboard
                        </a>
                        @if (auth()->user()->hasAnyRole(['admin', 'csm']))
                        <a href="{{ route('accounts') }}"
                           class="flex items-center gap-2 px-2 py-2 rounded text-sm {{ request()->routeIs('accounts') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">
                            Accounts
                        </a>
                        <a href="{{ route('tasks') }}"
                           class="flex items-center gap-2 px-2 py-2 rounded text-sm {{ request()->routeIs('tasks') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">
                            Tasks
                        </a>
                        <a href="{{ route('alerts') }}"
                           class="flex items-center gap-2 px-2 py-2 rounded text-sm {{ request()->routeIs('alerts') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">
                            Alerts
                        </a>
                        <a href="{{ route('playbooks') }}"
                           class="flex items-center gap-2 px-2 py-2 rounded text-sm {{ request()->routeIs('playbooks') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">
                            Playbooks
                        </a>
                        @endif
                    </div>
                </details>

                @if (auth()->user()->hasAnyRole(['admin', 'csm']))
                <details open class="group">
                    <summary class="flex items-center justify-between px-2 mb-2 cursor-pointer list-none">
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Software Development</span>
                        <span class="text-slate-500 text-xs group-open:rotate-180 transition-transform">⌄</span>
                    </summary>
                    <div class="space-y-1">
                        <a href="{{ route('backlog') }}"
                           class="flex items-center gap-2 px-2 py-2 rounded text-sm {{ request()->routeIs('backlog') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">
                            Backlog
                        </a>
                        <a href="{{ route('sprints') }}"
                           class="flex items-center gap-2 px-2 py-2 rounded text-sm {{ request()->routeIs('sprints') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">
                            Sprints
                        </a>
                        <a href="{{ route('roadmap') }}"
                           class="flex items-center gap-2 px-2 py-2 rounded text-sm {{ request()->routeIs('roadmap') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">
                            Roadmap
                        </a>
                        <a href="{{ route('metrics') }}"
                           class="flex items-center gap-2 px-2 py-2 rounded text-sm {{ request()->routeIs('metrics') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">
                            Metrics
                        </a>
                        <a href="{{ route('reports') }}"
                           class="flex items-center gap-2 px-2 py-2 rounded text-sm {{ request()->routeIs('reports') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">
                            Reports
                        </a>
                        @if (auth()->user()->hasRole('admin'))
                        <a href="{{ route('team') }}"
                           class="flex items-center gap-2 px-2 py-2 rounded text-sm {{ request()->routeIs('team') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">
                            Team &amp; roles
                        </a>
                        @endif
                    </div>
                </details>
                @endif
            </nav>
            

            <div class="relative px-3 py-4 border-t border-slate-800">
                <div class="flex items-center gap-2 mb-3">
                    <div class="w-8 h-8 rounded-full bg-slate-700 flex items-center justify-center text-white text-xs font-semibold shrink-0">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="text-xs min-w-0 flex-1">
                        <p class="text-white font-medium truncate">{{ auth()->user()->name }}</p>
                        <p class="text-slate-500 truncate">{{ auth()->user()->email }}</p>
                    </div>
                    <button type="button" id="notif-toggle" title="Notifications"
                            class="relative shrink-0 p-1.5 rounded text-slate-400 hover:text-white hover:bg-slate-800">🔔
                        @if ($openAlertCount > 0)
                            <span class="absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 flex items-center justify-center rounded-full bg-red-500 text-white text-[10px] font-semibold leading-none">{{ $openAlertCount }}</span>
                        @endif
                    </button>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center gap-2 px-2 py-2 rounded text-sm text-slate-400 hover:text-white hover:bg-slate-800">
                        <span>⇥</span> Log out
                    </button>
                </form>

                {{-- Notifications popover --}}
                <div id="notif-panel"
                     class="hidden absolute bottom-full left-3 mb-2 w-72 bg-white text-gray-900 rounded-xl border border-gray-200 shadow-xl z-50">
                    <div class="flex items-start justify-between p-3">
                        <div>
                            <p class="font-semibold text-sm">Notifications</p>
                            <p class="text-xs text-gray-500">{{ $openAlertCount > 0 ? $openAlertCount.' need attention' : "You're all caught up" }}</p>
                        </div>
                          @if ($openAlertCount > 0)
                            <form method="post" action="{{ route('alerts.resolveAll')}}">
                                @csrf
                                <button type="submit" class="flex items-center gap-1.5 text-xs text-gray-400 hover:text-gray-600">
                                    ✓✓ Mark all read
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-1 bg-gray-100 rounded-lg p-1 mx-3">
                        <button type="button" data-notif-tab="all"
                                class="text-center px-2 py-1 rounded-md text-xs font-medium text-gray-500">All</button>
                        <button type="button" data-notif-tab="unread"
                                class="text-center px-2 py-1 rounded-md text-xs font-medium bg-white text-gray-900 shadow-sm">Unread</button>
                    </div>

                    {{-- Unread = open alerts --}}
                    <div id="notif-unread" class="max-h-72 overflow-y-auto">
                        @forelse ($openAlerts as $alert)
                            <a href="{{ route('alerts') }}" class="block px-3 py-2.5 border-t border-gray-100 hover:bg-gray-50">
                                <div class="flex items-start gap-2">
                                    <span class="mt-1.5 w-2 h-2 rounded-full shrink-0 {{ $alert->severity === 'Critical' ? 'bg-red-500' : ($alert->severity === 'Warning' ? 'bg-amber-500' : 'bg-blue-500') }}"></span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-gray-900 truncate">{{ $alert->title }}</p>
                                        <p class="text-xs text-gray-500 truncate">{{ $alert->detail }}</p>
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div class="py-7 text-center">
                                <p class="text-2xl text-gray-300 mb-1">🗋</p>
                                <p class="text-xs text-gray-500">No unread notifications</p>
                            </div>
                        @endforelse
                    </div>

                    {{-- All = recent alerts --}}
                    <div id="notif-all" class="hidden max-h-72 overflow-y-auto">
                        @forelse ($allAlerts as $alert)
                            <a href="{{ route('alerts') }}" class="block px-3 py-2.5 border-t border-gray-100 hover:bg-gray-50">
                                <div class="flex items-start gap-2">
                                    <span class="mt-1.5 w-2 h-2 rounded-full shrink-0 {{ $alert->severity === 'Critical' ? 'bg-red-500' : ($alert->severity === 'Warning' ? 'bg-amber-500' : 'bg-blue-500') }}"></span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-gray-900 truncate">{{ $alert->title }}</p>
                                        <p class="text-xs text-gray-500 truncate">{{ $alert->detail }}</p>
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div class="py-7 text-center">
                                <p class="text-2xl text-gray-300 mb-1">🗋</p>
                                <p class="text-xs text-gray-500">No notifications</p>
                            </div>
                        @endforelse
                    </div>

                    <a href="{{ route('alerts') }}" class="block text-center text-xs text-indigo-600 hover:text-indigo-800 py-2 border-t border-gray-100">View all alerts</a>
                </div>
            </div>
        </aside>

        {{-- Main content --}}
        <main class="flex-1 p-8">
            {{ $slot ?? '' }}
            @yield('content')
        </main>

    </div>

    <script>
        (function () {
            const toggle = document.getElementById('notif-toggle');
            const panel = document.getElementById('notif-panel');
            const tabs = panel.querySelectorAll('[data-notif-tab]');
            const unreadList = document.getElementById('notif-unread');
            const allList = document.getElementById('notif-all');

            const active = 'bg-white text-gray-900 shadow-sm';
            const inactive = 'text-gray-500';

            toggle.addEventListener('click', function (event) {
                event.stopPropagation();
                panel.classList.toggle('hidden');
            });

            // Clicking anywhere outside closes the panel.
            document.addEventListener('click', function (event) {
                if (!panel.contains(event.target)) {
                    panel.classList.add('hidden');
                }
            });

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    tabs.forEach(function (other) {
                        other.className = other.className.replace(active, '').replace(inactive, '').trim() + ' ' + inactive;
                    });
                    tab.className = tab.className.replace(inactive, '').trim() + ' ' + active;

                    const showUnread = tab.dataset.notifTab === 'unread';
                    unreadList.classList.toggle('hidden', !showUnread);
                    allList.classList.toggle('hidden', showUnread);
                });
            });
        })();
    </script>
</body>
</html>