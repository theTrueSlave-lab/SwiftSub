<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset password · SwiftSub</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
    @include('partials.pwa')
    <script>(function(){try{var t=localStorage.getItem('swiftsub-theme');if(t==='dark'||(!t&&window.matchMedia('(prefers-color-scheme: dark)').matches)){document.documentElement.classList.add('dark');}}catch(e){}})();</script>
    <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-100 font-sans antialiased dark:bg-slate-950">
    <div class="flex min-h-screen items-center justify-center p-4">
        <div class="w-full max-w-sm">
            <div class="mb-6 flex flex-col items-center gap-3">
                <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" class="h-16 w-16 rounded-2xl object-cover shadow-float">
                <p class="text-xl font-extrabold tracking-tight text-brand-800 dark:text-white">SwiftSub</p>
            </div>

            <div class="rounded-3xl border border-slate-200/70 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">Forgot your password? 🔑</p>
                <p class="mt-0.5 text-xs text-slate-400">Enter your email and we'll send you a reset link.</p>

                @if (session('status'))
                    <div class="mt-4 rounded-2xl bg-accent-50 px-4 py-3 text-xs font-bold text-accent-600 dark:bg-accent-500/10">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" required autofocus
                               class="mt-1.5 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                        @error('email') <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p> @enderror
                    </div>
                    <button class="w-full rounded-xl bg-brand-800 py-3.5 text-sm font-bold text-white transition hover:bg-brand-900 active:scale-[.98]">
                        Send reset link
                    </button>
                </form>

                <p class="mt-4 text-center text-xs text-slate-400">
                    <a href="{{ route('login') }}" class="font-bold text-accent-500 hover:underline">← Back to login</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
