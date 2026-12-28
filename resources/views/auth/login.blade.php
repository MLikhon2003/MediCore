<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="MLikhon2003">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-mc.seo-meta
        title="Portal Sign In"
        description="Sign in to access your MediCore Hospital patient, receptionist, doctor, or admin portal."
    />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-mc-bg text-mc-ink antialiased flex items-center justify-center p-space-8">
    <main class="w-full max-w-md bg-mc-white rounded-7 border border-mc-ink shadow-sm p-space-11">
        <div class="mb-space-10">
            <a href="{{ route('home') }}" class="text-sm font-medium text-mc-link underline">Back to MediCore Hospital</a>
            <h1 class="mt-space-5 font-display text-3xl font-semibold text-mc-ink">Portal sign in</h1>
            <p class="mt-space-2 text-sm text-mc-ink/75">Access your patient, receptionist, doctor, or admin workspace.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-space-8 rounded-lg border border-mc-ink bg-mc-surface-pink p-space-7 text-sm text-mc-ink">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-space-8">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium mb-space-2">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                    class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium mb-space-2">Password</label>
                <input id="password" name="password" type="password" required
                    class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="inline-flex items-center gap-space-4 cursor-pointer">
                    <input type="checkbox" name="remember" value="1" class="rounded-sm border-mc-ink">
                    <span>Remember me</span>
                </label>
            </div>

            <button type="submit"
                class="w-full rounded-full bg-mc-primary border border-mc-ink px-space-10 py-space-7 text-base font-semibold text-mc-ink shadow-sm transition duration-fast hover:bg-mc-surface-lavender focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link focus-visible:ring-offset-2">
                Sign in
            </button>
        </form>

        <div class="mt-space-9 pt-space-8 border-t border-mc-ink/20 space-y-space-5">
            <p class="text-center text-xs font-medium text-mc-ink/70">New to MediCore? Choose your registration type</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-4">
                <a href="{{ route('register') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-mc-ink bg-mc-white px-space-6 py-space-5 text-sm font-semibold text-mc-ink shadow-sm transition duration-fast hover:bg-mc-bg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link focus-visible:ring-offset-2">
                    Create patient account
                </a>
                <a href="{{ route('register.staff') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-mc-ink bg-mc-surface-indigo px-space-6 py-space-5 text-sm font-semibold text-mc-ink shadow-sm transition duration-fast hover:bg-mc-surface-lavender focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link focus-visible:ring-offset-2">
                    Staff registration
                </a>
            </div>
        </div>
    </main>
</body>
</html>
