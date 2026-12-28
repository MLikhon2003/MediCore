<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="MLikhon2003">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-mc.seo-meta
        title="Staff Registration"
        description="Provision a MediCore Hospital clinical or administrative staff workspace account."
        robots="noindex, nofollow"
    />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-mc-bg text-mc-ink antialiased flex items-center justify-center p-space-8">
    @php
        $selectedRole = old('role', 'doctor');
        $isDoctorSelected = $selectedRole === 'doctor';
    @endphp
    <main class="w-full max-w-xl bg-mc-white rounded-7 border border-mc-ink shadow-sm p-space-11">
        <div class="mb-space-9">
            <a href="{{ route('login') }}" class="text-sm font-medium text-mc-link underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link rounded-sm">Back to portal sign in</a>
            <h1 class="mt-space-5 font-display text-3xl font-semibold text-mc-ink">Staff registration</h1>
            <p class="mt-space-2 text-sm text-mc-ink/75">Create a clinical or administrative workspace account for MediCore Hospital.</p>
        </div>

        <div class="mb-space-8 rounded-lg border border-mc-ink bg-mc-surface-pink p-space-6 text-xs text-mc-ink">
            <strong>Role scope notice:</strong> This form provisions non-patient hospital staff accounts (Doctor, Receptionist, or Administrator). Patients should register through <a href="{{ route('register') }}" class="text-mc-link underline">patient account registration</a>.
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

        <form id="staff-registration-form" method="POST" action="{{ route('register.staff.store') }}" class="space-y-space-8">
            @csrf

            <div>
                <label for="role" class="block text-sm font-medium mb-space-2">Staff role</label>
                <select id="role" name="role" required
                    class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                    <option value="doctor" @selected($selectedRole === 'doctor')>Doctor</option>
                    <option value="receptionist" @selected($selectedRole === 'receptionist')>Receptionist</option>
                    <option value="admin" @selected($selectedRole === 'admin')>Administrator</option>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-7">
                <div>
                    <label for="name" class="block text-sm font-medium mb-space-2">Full name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required placeholder="Dr. Rafiqul Islam"
                        class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium mb-space-2">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required placeholder="staff@medicore.local"
                        class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium mb-space-2">Password</label>
                    <input id="password" name="password" type="password" required minlength="8"
                        class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium mb-space-2">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8"
                        class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                </div>
            </div>

            <fieldset id="doctor-profile-fields" class="rounded-lg border border-mc-ink bg-mc-surface-indigo p-space-8 space-y-space-6 {{ $isDoctorSelected ? '' : 'hidden' }}" @disabled(! $isDoctorSelected)>
                <legend class="px-space-3 font-display text-base font-semibold text-mc-ink">Doctor clinical profile</legend>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-6">
                    <div class="sm:col-span-2">
                        <label for="department_id" class="block text-sm font-medium mb-space-2">Department</label>
                        <select id="department_id" name="department_id" required @disabled(! $isDoctorSelected)
                            class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link disabled:bg-mc-light disabled:opacity-60">
                            <option value="">Select department</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}" @selected((string) old('department_id') === (string) $dept->id)>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="qualification" class="block text-sm font-medium mb-space-2">Qualification</label>
                        <input id="qualification" name="qualification" type="text" value="{{ old('qualification') }}" required placeholder="MBBS, FCPS (Medicine)" @disabled(! $isDoctorSelected)
                            class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link disabled:bg-mc-light disabled:opacity-60">
                    </div>
                    <div>
                        <label for="specialization" class="block text-sm font-medium mb-space-2">Specialization</label>
                        <input id="specialization" name="specialization" type="text" value="{{ old('specialization') }}" required placeholder="Interventional Cardiology" @disabled(! $isDoctorSelected)
                            class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link disabled:bg-mc-light disabled:opacity-60">
                    </div>
                    <div>
                        <label for="registration_no" class="block text-sm font-medium mb-space-2">BMDC / Registration number</label>
                        <input id="registration_no" name="registration_no" type="text" value="{{ old('registration_no') }}" required placeholder="BMDC-A-51209" @disabled(! $isDoctorSelected)
                            class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link disabled:bg-mc-light disabled:opacity-60">
                    </div>
                    <div>
                        <label for="consultation_fee_bdt" class="block text-sm font-medium mb-space-2">Consultation fee (BDT)</label>
                        <input id="consultation_fee_bdt" name="consultation_fee_bdt" type="number" step="0.01" min="0" value="{{ old('consultation_fee_bdt', '1000.00') }}" required @disabled(! $isDoctorSelected)
                            class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link disabled:bg-mc-light disabled:opacity-60">
                    </div>
                </div>
            </fieldset>

            @if (filled(config('services.staff_registration.invite_code')))
                <div>
                    <label for="invite_code" class="block text-sm font-medium mb-space-2">Staff access code</label>
                    <input id="invite_code" name="invite_code" type="password" required autocomplete="off"
                        class="w-full rounded-md border border-mc-ink bg-mc-white px-space-7 py-space-6 text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                </div>
            @endif

            <button id="staff-submit-btn" type="submit"
                class="w-full inline-flex items-center justify-center gap-space-4 rounded-lg bg-mc-primary border border-mc-ink px-space-10 py-space-7 text-base font-semibold text-mc-ink shadow-sm transition duration-fast hover:bg-mc-surface-lavender active:translate-x-[1px] active:translate-y-[1px] disabled:bg-mc-light disabled:opacity-60 disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link focus-visible:ring-offset-2">
                <svg id="staff-submit-spinner" class="hidden h-4 w-4 animate-spin text-mc-ink" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                </svg>
                <span id="staff-submit-label">Register staff account</span>
            </button>
        </form>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var roleSelect = document.getElementById('role');
            var doctorFieldset = document.getElementById('doctor-profile-fields');
            var doctorFieldIds = ['department_id', 'qualification', 'specialization', 'registration_no', 'consultation_fee_bdt'];
            var form = document.getElementById('staff-registration-form');
            var submitBtn = document.getElementById('staff-submit-btn');
            var submitSpinner = document.getElementById('staff-submit-spinner');
            var submitLabel = document.getElementById('staff-submit-label');

            function syncDoctorFields() {
                if (!roleSelect || !doctorFieldset) return;
                var isDoctor = roleSelect.value === 'doctor';
                doctorFieldset.disabled = !isDoctor;
                doctorFieldset.classList.toggle('hidden', !isDoctor);
                doctorFieldIds.forEach(function (id) {
                    var el = document.getElementById(id);
                    if (el) {
                        el.disabled = !isDoctor;
                    }
                });
            }

            if (roleSelect) {
                roleSelect.addEventListener('change', syncDoctorFields);
                syncDoctorFields();
            }

            if (form && submitBtn) {
                form.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitBtn.setAttribute('aria-busy', 'true');
                    if (submitSpinner) submitSpinner.classList.remove('hidden');
                    if (submitLabel) submitLabel.textContent = 'Creating account...';
                });
            }
        });
    </script>
</body>
</html>
