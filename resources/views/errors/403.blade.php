<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — Forbidden</title>
    @vite('resources/css/app.css')
</head>
<body class="bg-slate-50">
    <div class="min-h-screen flex items-center justify-center p-6">
        <div class="text-center max-w-sm">
            <p class="text-5xl font-bold text-slate-900">403</p>
            <p class="mt-2 text-lg font-medium text-slate-700">You don't have access to this page</p>
            <p class="mt-1 text-sm text-slate-500">
                {{ $exception->getMessage() ?: 'Your role doesn\'t permit viewing this area.' }}
            </p>
            <a href="{{ route('dashboard') }}"
               class="inline-block mt-6 bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg px-5 py-2.5 text-sm font-semibold">
                Back to dashboard
            </a>
        </div>
    </div>
</body>
</html>