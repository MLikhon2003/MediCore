<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="MLikhon2003">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-mc.seo-meta
        title="MediCore Hospital Portal"
        description="Secure hospital operations workspace for authorized users."
        :canonical="url('/login')"
        robots="noindex, nofollow"
    />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Inter:wght@400;500;600&family=Manrope:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/print.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-mc-bg text-mc-ink font-sans antialiased">
    <div class="min-h-screen flex flex-col lg:flex-row">
        <aside class="no-print w-full lg:w-[240px] shrink-0 bg-mc-white border-b lg:border-b-0 lg:border-r border-mc-ink p-space-8 flex flex-col justify-between">
            <div>
                <a href="{{ route('home') }}" class="flex items-center gap-space-5 font-display text-lg font-semibold text-mc-ink">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-mc-primary border border-mc-ink text-sm font-semibold">M</span>
                    <span>MediCore</span>
                </a>
                <p class="mt-space-4 text-xs font-medium text-mc-ink/70">
                    Signed in as {{ auth()->user()->name }} ({{ ucfirst(auth()->user()->role) }})
                </p>

                <nav aria-label="Portal navigation" class="mt-space-10 space-y-space-3">
                    <a href="{{ route('doctors.index') }}" class="block rounded-md px-space-6 py-space-5 text-sm font-medium hover:bg-mc-surface-indigo">
                        Doctor directory
                    </a>

                    @if (auth()->user()->role === 'patient')
                        <a href="{{ route('patient.dashboard') }}" class="block rounded-md px-space-6 py-space-5 text-sm font-medium {{ request()->routeIs('patient.dashboard') ? 'bg-mc-surface-lavender border border-mc-ink' : 'hover:bg-mc-surface-indigo' }}">
                            My serials &amp; bookings
                        </a>
                        <a href="{{ route('patient.visits') }}" class="block rounded-md px-space-6 py-space-5 text-sm font-medium {{ request()->routeIs('patient.visits') ? 'bg-mc-surface-lavender border border-mc-ink' : 'hover:bg-mc-surface-indigo' }}">
                            Vitals &amp; visit history
                        </a>
                        <a href="{{ route('patient.invoices') }}" class="block rounded-md px-space-6 py-space-5 text-sm font-medium {{ request()->routeIs('patient.invoices') ? 'bg-mc-surface-lavender border border-mc-ink' : 'hover:bg-mc-surface-indigo' }}">
                            My invoices
                        </a>
                    @elseif (auth()->user()->role === 'receptionist')
                        <a href="{{ route('receptionist.dashboard') }}" class="block rounded-md px-space-6 py-space-5 text-sm font-medium {{ request()->routeIs('receptionist.dashboard') ? 'bg-mc-surface-lavender border border-mc-ink' : 'hover:bg-mc-surface-indigo' }}">
                            OPD queue &amp; walk-ins
                        </a>
                        <a href="{{ route('receptionist.beds') }}" class="block rounded-md px-space-6 py-space-5 text-sm font-medium {{ request()->routeIs('receptionist.beds') ? 'bg-mc-surface-lavender border border-mc-ink' : 'hover:bg-mc-surface-indigo' }}">
                            IPD ward &amp; bed board
                        </a>
                    @elseif (auth()->user()->role === 'doctor')
                        <a href="{{ route('doctor.queue') }}" class="block rounded-md px-space-6 py-space-5 text-sm font-medium {{ request()->routeIs('doctor.queue', 'doctor.consultations.*') ? 'bg-mc-surface-lavender border border-mc-ink' : 'hover:bg-mc-surface-indigo' }}">
                            Live serial queue
                        </a>
                        <a href="{{ route('doctor.shifts') }}" class="block rounded-md px-space-6 py-space-5 text-sm font-medium {{ request()->routeIs('doctor.shifts') ? 'bg-mc-surface-lavender border border-mc-ink' : 'hover:bg-mc-surface-indigo' }}">
                            Multi-shift schedule
                        </a>
                    @elseif (auth()->user()->role === 'admin')
                        <a href="{{ route('admin.dashboard') }}" class="block rounded-md px-space-6 py-space-5 text-sm font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-mc-surface-lavender border border-mc-ink' : 'hover:bg-mc-surface-indigo' }}">
                            Admin governance
                        </a>
                        <a href="{{ route('receptionist.dashboard') }}" class="block rounded-md px-space-6 py-space-5 text-sm font-medium {{ request()->routeIs('receptionist.dashboard') ? 'bg-mc-surface-lavender border border-mc-ink' : 'hover:bg-mc-surface-indigo' }}">
                            Front desk queue
                        </a>
                    @endif
                </nav>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="mt-space-10 pt-space-8 border-t border-mc-ink/20">
                @csrf
                <button type="submit" class="w-full rounded-md border border-mc-ink bg-mc-light px-space-6 py-space-5 text-sm font-medium text-mc-ink hover:bg-mc-surface-pink">
                    Sign out
                </button>
            </form>
        </aside>

        <main class="flex-1 min-w-0 p-space-8 lg:p-space-11">
            <div class="max-w-[1280px] mx-auto space-y-space-8">
                @if (session('status'))
                    <div role="status" class="no-print rounded-lg border border-mc-ink bg-mc-surface-lavender px-space-8 py-space-6 text-sm font-medium text-mc-ink shadow-sm">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="no-print rounded-lg border border-mc-ink bg-mc-surface-pink px-space-8 py-space-6 text-sm text-mc-ink">
                        <ul class="list-disc pl-space-8 space-y-space-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('portal_content')
            </div>
        </main>
    </div>
    <x-mc.ai-drawer />
</body>
</html>
