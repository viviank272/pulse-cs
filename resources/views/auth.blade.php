@php
    $tab = request('tab') === 'signup' ? 'signup' : 'signin';

    $highlights = [
        ['value' => '+18%', 'label' => 'Net retention'],
        ['value' => '−42%', 'label' => 'Time to flag risk'],
        ['value' => '92',   'label' => 'CSAT'],
    ];

    $tabActive   = 'bg-white text-gray-900 border border-gray-200 shadow-sm';
    $tabInactive = 'text-gray-500 hover:text-gray-900';
    $field       = 'w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500';
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $tab === 'signup' ? 'Create account' : 'Sign in' }} — Pulse CS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900 antialiased">
    <div class="min-h-screen flex">

        {{-- Left panel --}}
        <div class="hidden lg:flex w-1/2 bg-slate-900 text-slate-300 flex-col justify-between p-12">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded bg-indigo-600 flex items-center justify-center text-white text-sm font-bold">P</div>
                <span class="text-white font-semibold">Pulse CS</span>
            </div>

            <div class="max-w-md">
                <h1 class="text-4xl font-bold text-white leading-tight mb-5">Customer success that scales with your book of business.</h1>
                <p class="text-slate-400 mb-10">Track health, run playbooks, catch churn signals early, and give your customers a portal that earns the renewal.</p>

                <div class="grid grid-cols-3 gap-4">
                    @foreach ($highlights as $item)
                        <div class="border border-slate-700 rounded-lg p-4">
                            <p class="text-xl font-bold text-white">{{ $item['value'] }}</p>
                            <p class="text-xs text-slate-400 mt-1">{{ $item['label'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <p class="text-xs text-slate-500">&copy; Pulse CS</p>
        </div>

        {{-- Right panel --}}
        <div class="w-full lg:w-1/2 flex items-center justify-center p-8">
            <div class="w-full max-w-sm">
                <h2 class="text-3xl font-bold mb-2">Welcome back</h2>
                <p class="text-gray-500 mb-6">Sign in to manage your customer success workflows.</p>

                {{-- Tabs --}}
                <div class="grid grid-cols-2 gap-1 bg-gray-100 rounded-lg p-1 mb-6">
                    <a href="{{ route('auth', ['tab' => 'signin']) }}"
                       class="text-center px-3 py-2 rounded-md text-sm font-medium {{ $tab === 'signin' ? $tabActive : $tabInactive }}">Sign in</a>
                    <a href="{{ route('auth', ['tab' => 'signup']) }}"
                       class="text-center px-3 py-2 rounded-md text-sm font-medium {{ $tab === 'signup' ? $tabActive : $tabInactive }}">Create account</a>
                </div>

                {{-- Error messages --}}
                @if ($errors->any())
                    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-3 py-2.5 text-sm text-red-700">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                {{-- Form --}}
                @if ($tab === 'signup')
                    <form method="POST" action="{{ route('register') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-sm font-medium mb-1.5">Full name</label>
                            <input type="text" name="name" value="{{ old('name') }}" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1.5">Work email</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1.5">Password</label>
                            <input type="password" name="password" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1.5">Confirm password</label>
                            <input type="password" name="password_confirmation" class="{{ $field }}">
                        </div>

                        <button type="submit" class="w-full bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg py-2.5 text-sm font-semibold">
                            Create account
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('login') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-sm font-medium mb-1.5">Email</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1.5">Password</label>
                            <input type="password" name="password" class="{{ $field }}">
                        </div>

                        <button type="submit" class="w-full bg-indigo-900 hover:bg-indigo-800 text-white rounded-lg py-2.5 text-sm font-semibold">
                            Sign in
                        </button>
                    </form>
                @endif

                {{-- Divider --}}
                <div class="flex items-center gap-3 my-5">
                    <div class="flex-1 h-px bg-gray-200"></div>
                    <span class="text-xs text-gray-400">or</span>
                    <div class="flex-1 h-px bg-gray-200"></div>
                </div>

                <button type="button" class="w-full border border-gray-200 bg-white hover:bg-gray-50 rounded-lg py-2.5 text-sm font-medium flex items-center justify-center gap-2">
                    <span class="text-base">G</span> Continue with Google
                </button>

                <p class="text-xs text-gray-400 text-center mt-5">
                    By signing in you agree to our terms.
                    <a href="{{ route('dashboard') }}" class="underline hover:text-gray-600">Back to home</a>
                </p>
            </div>
        </div>

    </div>
</body>
</html>