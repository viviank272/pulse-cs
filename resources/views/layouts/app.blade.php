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
                    </div>
                </details>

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
                        <a href="{{ route('team') }}"
   class="flex items-center gap-2 px-2 py-2 rounded text-sm {{ request()->routeIs('team') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">
   Team &amp; roles
</a>
                    </div>
                </details>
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
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" id="notif-toggle" title="Notifications"
                            class="p-1.5 rounded text-slate-400 hover:text-white hover:bg-slate-800">🔔</button>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Sign out"
                                class="p-1.5 rounded text-slate-400 hover:text-white hover:bg-slate-800">⇥</button>
                    </form>
                </div>

                {{-- Notifications popover --}}
                <div id="notif-panel"
                     class="hidden absolute bottom-full left-3 mb-2 w-72 bg-white text-gray-900 rounded-xl border border-gray-200 shadow-xl z-50">
                    <div class="flex items-start justify-between p-3">
                        <div>
                            <p class="font-semibold text-sm">Notifications</p>
                            <p class="text-xs text-gray-500">You're all caught up</p>
                        </div>
                        <button type="button" class="flex items-center gap-1.5 text-xs text-gray-400 hover:text-gray-600">
                            ✓✓ Mark all read
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-1 bg-gray-100 rounded-lg p-1 mx-3">
                        <button type="button" data-notif-tab="all"
                                class="text-center px-2 py-1 rounded-md text-xs font-medium text-gray-500">All</button>
                        <button type="button" data-notif-tab="unread"
                                class="text-center px-2 py-1 rounded-md text-xs font-medium bg-white text-gray-900 shadow-sm">Unread</button>
                    </div>

                    <div class="py-7 text-center">
                        <p class="text-2xl text-gray-300 mb-1">🗋</p>
                        <p class="text-xs text-gray-500" id="notif-empty">No unread notifications</p>
                    </div>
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
            const empty = document.getElementById('notif-empty');
            const tabs = panel.querySelectorAll('[data-notif-tab]');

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

                    empty.textContent = tab.dataset.notifTab === 'unread'
                        ? 'No unread notifications'
                        : 'No notifications';
                });
            });
        })();
    </script>
</body>
</html>