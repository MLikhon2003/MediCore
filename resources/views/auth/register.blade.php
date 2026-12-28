<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="MLikhon2003">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-mc.seo-meta
        title="Patient Registration & Walk-In Claim"
        description="Register a MediCore Hospital patient account to book sequential doctor serials online or claim an existing walk-in clinic slip."
    />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-mc-bg text-mc-ink antialiased flex items-center justify-center p-space-8">
    <main class="w-full max-w-xl bg-mc-white rounded-7 border border-mc-ink shadow-sm p-space-11">
        <div class="mb-space-10">
            <a href="{{ route('home') }}" class="text-sm font-medium text-mc-link underline">Back to MediCore Hospital</a>
            <h1 class="mt-space-5 font-display text-3xl font-semibold text-mc-ink">Create patient account</h1>
            <p class="mt-space-2 text-sm text-mc-ink/75">Book sequential doctor serials online or claim an existing walk-in hospital slip.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-space-8 rounded-lg border border-mc-ink bg-mc-surface-pink p-space-7 text-sm text-mc-ink">
                <ul class="list-disc pl-space-8 space-y-space-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}" class="space-y-space-8">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-7">
                <div>
                    <label for="name" class="block text-sm font-medium mb-space-2">Full name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required
                        class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base">
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium mb-space-2">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required
                        class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base">
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium mb-space-2">Phone number</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" required placeholder="01711000000"
                        class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base">
                </div>
                <div>
                    <label for="date_of_birth" class="block text-sm font-medium mb-space-2">Date of birth</label>
                    <input id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth') }}" required
                        class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base">
                </div>
                <div>
                    <label for="gender" class="block text-sm font-medium mb-space-2">Gender</label>
                    <select id="gender" name="gender" required
                        class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base">
                        <option value="female" @selected(old('gender') === 'female')>Female</option>
                        <option value="male" @selected(old('gender') === 'male')>Male</option>
                        <option value="other" @selected(old('gender') === 'other')>Other</option>
                    </select>
                </div>
                <div>
                    <label for="blood_group" class="block text-sm font-medium mb-space-2">Blood group (optional)</label>
                    <input id="blood_group" name="blood_group" type="text" value="{{ old('blood_group') }}" placeholder="B+"
                        class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base">
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium mb-space-2">Password</label>
                    <input id="password" name="password" type="password" required
                        class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium mb-space-2">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required
                        class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base">
                </div>
            </div>

            <details class="rounded-lg border border-mc-ink bg-mc-surface-indigo p-space-8" @if(old('patient_code') || old('claim_code')) open @endif>
                <summary class="cursor-pointer font-medium text-sm text-mc-ink">
                    Have a Walk-In Hospital Slip? Merge your past visits & vitals
                </summary>
                <div class="mt-space-7 grid grid-cols-1 sm:grid-cols-2 gap-space-7">
                    <div>
                        <label for="patient_code" class="block text-sm font-medium mb-space-2">Patient code</label>
                        <input id="patient_code" name="patient_code" type="text" value="{{ old('patient_code') }}" placeholder="PAT-2026-00001"
                            class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base uppercase">
                    </div>
                    <div>
                        <label for="claim_code" class="block text-sm font-medium mb-space-2">6-character claim code</label>
                        <input id="claim_code" name="claim_code" type="text" value="{{ old('claim_code') }}" placeholder="K9X2M4" maxlength="6"
                            class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base uppercase">
                    </div>
                </div>
            </details>

            <button type="submit"
                class="w-full rounded-full bg-mc-primary border border-mc-ink px-space-10 py-space-7 text-base font-semibold text-mc-ink shadow-sm transition duration-fast hover:bg-mc-surface-lavender">
                Register patient account
            </button>
        </form>
    </main>
</body>
</html>
