@extends('layouts.app')

@section('title', 'MediCore Hospital | Multi-Specialty Care, Online Serials & AI HMS')
@section('seo_description', 'Book sequential doctor serials online, track live morning & evening OPD shifts, and manage triage, IPD beds, and multi-currency billing at MediCore Hospital.')
@section('seo_canonical', url('/'))
@section('seo_type', 'website')
@section('seo_image', 'images/medicore/og-preview.png')
@section('seo_keywords', 'MediCore Hospital, Online Doctor Serial, Multi-Specialty Clinic, OPD Shift Booking, IPD Bed Management, AI Hospital Management System')

@section('content')
@php
    $currencyCode = $activeCurrency?->code ?? 'BDT';
@endphp

<div class="relative overflow-x-clip bg-mc-white text-mc-ink p-space-4 md:p-space-6">
    {{-- Section 1 & 2: Rounded Lavender Silk Hero Frame --}}
    <div class="mc-silk-frame mc-silk-bg relative bg-cover bg-center pb-space-14">
        <div class="max-w-[1280px] mx-auto px-space-6 md:px-space-10 pt-space-7">
            <div data-mc-navbar-spacer class="transition-all duration-base ease-standard"></div>
            <header data-mc-navbar class="mc-nav-pill rounded-full bg-mc-white/95 shadow-lg px-space-8 py-space-5 flex flex-wrap items-center justify-between gap-space-6">
                <a href="{{ route('home') }}" class="flex items-center gap-space-5">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-mc-primary font-display text-lg font-semibold text-mc-ink">M</span>
                    <div>
                        <span class="block font-display text-base font-semibold leading-none">MediCore</span>
                        <span class="block text-xs tracking-wider text-mc-ink/70">HOSPITAL</span>
                    </div>
                </a>

                <nav aria-label="Primary navigation" class="hidden md:flex items-center gap-space-8 text-sm font-medium">
                    <a href="#hero" class="hover:text-mc-link transition duration-fast">Home</a>
                    <a href="#about" class="hover:text-mc-link transition duration-fast">About</a>
                    <a href="#departments" class="hover:text-mc-link transition duration-fast">Departments</a>
                    <a href="{{ route('doctors.index', ['currency' => $currencyCode]) }}" class="hover:text-mc-link transition duration-fast">Doctors</a>
                    @auth
                        <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="text-mc-link underline">My portal</a>
                    @else
                        <a href="{{ route('login') }}" class="hover:text-mc-link transition duration-fast">Portal login</a>
                    @endauth
                </nav>

                <div class="flex items-center gap-space-5">
                    <form method="GET" action="{{ route('home') }}" class="inline-flex items-center rounded-full bg-mc-surface-indigo p-space-1">
                        @foreach ($currencies as $curr)
                            <button type="submit" name="currency" value="{{ $curr->code }}"
                                class="rounded-full px-space-4 py-space-1 text-xs font-semibold transition duration-fast {{ $curr->code === $currencyCode ? 'bg-mc-primary text-mc-ink shadow-sm' : 'text-mc-ink/75 hover:text-mc-ink' }}">
                                {{ $curr->code }}
                            </button>
                        @endforeach
                    </form>

                    <a href="{{ route('doctors.index', ['currency' => $currencyCode]) }}"
                        class="inline-flex items-center justify-center rounded-lg bg-mc-primary px-space-8 py-space-5 text-sm font-semibold text-mc-ink transition duration-fast hover:bg-mc-surface-lavender focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-mc-link">
                        Book appointment
                    </a>
                </div>
            </header>

            {{-- Section 2: Hero Display + Floating 3D Assets + Frosted Bento --}}
            <section id="hero" class="pt-space-13">
                <div class="text-center max-w-6xl mx-auto" data-mc-reveal="slideUp">
                    <div class="flex flex-wrap items-center justify-center gap-space-4 md:gap-space-7">
                        <span class="hero-display text-mc-ink tracking-tight">OUR</span>
                        <img src="{{ asset('images/medicore/doctor-character.webp') }}" alt="MediCore 3D Doctor Illustration"
                            data-mc-parallax="-28"
                            class="w-24 h-24 md:w-36 md:h-36 object-contain drop-shadow-md mo-pop">
                        <span class="hero-display text-mc-primary tracking-tight">FOCUS</span>
                    </div>
                    <div class="mt-space-2 flex flex-wrap items-center justify-center gap-space-4 md:gap-space-7">
                        <span class="hero-display text-mc-ink tracking-tight">YOUR</span>
                        <span class="hero-display text-mc-primary tracking-tight">HEALTH</span>
                        <img src="{{ asset('images/medicore/hospital-building.webp') }}" alt="MediCore 3D Hospital Building"
                            data-mc-parallax="-44"
                            class="w-28 h-28 md:w-40 md:h-40 object-contain drop-shadow-md mo-pop">
                    </div>
                </div>

                <div class="mt-space-12 grid grid-cols-1 lg:grid-cols-12 gap-space-8 items-stretch" data-mc-stagger>
                    {{-- Left column: Frosted glass patient trust + CTA --}}
                    <div class="lg:col-span-4 mc-glass-card mc-card-lift rounded-7 p-space-10 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center gap-space-5">
                                <div class="flex -space-x-3 shrink-0">
                                    <img src="{{ asset('images/medicore/patient-1.webp') }}" alt="Patient Chloe Watson" class="w-11 h-11 rounded-full border-2 border-mc-white object-cover">
                                    <img src="{{ asset('images/medicore/patient-2.webp') }}" alt="Patient Marcus Reyes" class="w-11 h-11 rounded-full border-2 border-mc-white object-cover">
                                    <img src="{{ asset('images/medicore/patient-3.webp') }}" alt="Patient Priya Nair" class="w-11 h-11 rounded-full border-2 border-mc-white object-cover">
                                </div>
                                <p class="text-xs font-medium text-mc-ink/80">Trusted by thousands of patients</p>
                            </div>
                            <h2 class="mt-space-9 font-display text-lg font-semibold">Expert doctors and clear next steps, when you need care most.</h2>
                            <p class="mt-space-4 text-sm text-mc-ink/75">
                                Reserve shift-based serial tokens online or claim a walk-in slip to unify your clinical visits.
                            </p>
                        </div>
                        <div class="mt-space-8 flex flex-wrap gap-space-4">
                            <a href="{{ route('doctors.index', ['currency' => $currencyCode]) }}"
                                class="inline-flex items-center justify-center rounded-lg bg-mc-primary px-space-8 py-space-5 text-sm font-semibold text-mc-ink transition duration-fast hover:bg-mc-surface-lavender">
                                Book Appointment
                            </a>
                            <a href="{{ route('register') }}"
                                class="inline-flex items-center justify-center rounded-lg bg-mc-white/90 px-space-7 py-space-5 text-sm font-semibold text-mc-ink transition duration-fast hover:bg-mc-surface-indigo">
                                Claim walk-in slip
                            </a>
                        </div>
                    </div>

                    {{-- Center column: Tall featured dermatologist / lead doctor portrait with concentric arches & dark gradient nameplate --}}
                    @php
                        $heroDoctor = $doctors->firstWhere('avatar_path', '/images/medicore/dr-sarah-mitchell.webp') ?? $doctors->first();
                        $heroDoctorImg = ltrim((string) ($heroDoctor?->avatar_path ?: 'images/medicore/dr-sarah-mitchell.webp'), '/');
                        $heroDoctorName = $heroDoctor?->user?->name ?? 'Dr. Sarah Mitchell';
                        $heroDoctorRole = $heroDoctor?->department?->name ?? $heroDoctor?->specialization ?? 'Dermatology';
                    @endphp
                    <div data-mc-parallax="-18" class="lg:col-span-4 mc-card-lift mc-soft-card relative rounded-7 bg-mc-surface-lavender overflow-hidden min-h-[360px]">
                        <div class="pointer-events-none absolute inset-4 rounded-7 border border-mc-white/40"></div>
                        <div class="pointer-events-none absolute inset-8 rounded-6 border border-mc-white/30"></div>
                        <img src="{{ asset($heroDoctorImg) }}" alt="{{ $heroDoctorName }} — {{ $heroDoctorRole }}"
                            fetchpriority="high" decoding="async"
                            class="mc-img-zoom relative z-10 w-full h-full object-cover min-h-[360px]">
                        <div class="absolute inset-x-0 bottom-0 z-20 h-32 bg-gradient-to-t from-mc-ink/80 via-mc-ink/35 to-transparent flex items-end p-space-7">
                            <div class="flex items-center gap-space-5 text-mc-white">
                                <img src="{{ asset($heroDoctorImg) }}" alt="" class="w-11 h-11 rounded-md border border-mc-white/40 object-cover">
                                <div>
                                    <p class="font-display text-lg font-semibold leading-tight">{{ $heroDoctorName }}</p>
                                    <p class="text-xs text-mc-white/85">{{ $heroDoctorRole }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Right column: Frosted glass stat cards --}}
                    <div class="lg:col-span-4 flex flex-col gap-space-8">
                        <div class="flex-1 mc-glass-card mc-card-lift rounded-7 p-space-10 flex flex-col justify-center text-center">
                            <p class="font-display text-section-heading font-semibold" data-mc-countup="10" data-mc-suffix="+">10+</p>
                            <p class="mt-space-2 text-sm font-medium text-mc-ink/80">Years of Experience</p>
                        </div>
                        <div class="flex-1 mc-glass-card mc-card-lift rounded-7 p-space-10 flex flex-col justify-center text-center">
                            <p class="font-display text-section-heading font-semibold" data-mc-countup="50" data-mc-suffix="+">50+</p>
                            <p class="mt-space-2 text-sm font-medium text-mc-ink/80">Certified Therapy &amp; Medical Doctors</p>
                        </div>
                        <div class="flex-1 mc-glass-card mc-card-lift rounded-7 p-space-10 flex flex-col justify-center text-center">
                            <p class="font-display text-section-heading font-semibold" data-mc-countup="98" data-mc-suffix="%">98%</p>
                            <p class="mt-space-2 text-sm font-medium text-mc-ink/80">Patient Satisfaction Score</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- Section 3: About MediCore Hospital on Pure #FFFFFF Canvas --}}
    <section id="about" class="bg-mc-white py-space-16">
        <div class="max-w-[1280px] mx-auto px-space-6 md:px-space-10 grid grid-cols-1 lg:grid-cols-12 gap-space-11 items-center">
            <div class="lg:col-span-5">
                <p class="inline-flex items-center gap-space-3 text-sm font-medium text-mc-ink/75" data-mc-reveal="slideUp">
                    <span class="mc-starburst text-mc-primary" aria-hidden="true">&#10043;</span>
                    <span>About MediCore Hospital</span>
                </p>
                <h2 data-mc-word-reveal class="mt-space-5 font-display text-section-heading font-semibold">Care Designed Around You</h2>
                <p data-mc-reveal="slideUp" data-mc-delay="100" class="mt-space-6 text-base text-mc-ink/75">
                    MediCore unifies online appointment serials, front-desk walk-in triage, inpatient bed management, and transparent multi-currency billing in one calm clinical experience.
                </p>
                <div class="mt-space-8" data-mc-reveal="slideUp" data-mc-delay="160">
                    <a href="{{ route('doctors.index', ['currency' => $currencyCode]) }}"
                        class="inline-flex items-center justify-center rounded-lg bg-mc-primary px-space-9 py-space-6 text-sm font-semibold text-mc-ink transition duration-fast hover:bg-mc-surface-lavender">
                        Explore specialists
                    </a>
                </div>
            </div>
            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-space-8">
                <div data-mc-parallax="-16" data-mc-reveal="scaleIn" class="mc-soft-card overflow-hidden rounded-7">
                    <img src="{{ asset('images/medicore/about-team.webp') }}" alt="MediCore clinical team in teal scrubs"
                        loading="lazy" decoding="async"
                        class="mc-img-zoom w-full h-80 object-cover">
                </div>
                <div data-mc-parallax="-32" data-mc-reveal="scaleIn" data-mc-delay="120" class="mc-soft-card overflow-hidden rounded-7 sm:mt-space-11">
                    <img src="{{ asset('images/medicore/about-surgery.webp') }}" alt="MediCore modern surgical suite"
                        loading="lazy" decoding="async"
                        class="mc-img-zoom w-full h-80 object-cover">
                </div>
            </div>
        </div>
    </section>

    {{-- Section 4: Metrics Bento & Accreditations Marquee --}}
    <section class="bg-mc-white py-space-15 max-w-[1280px] mx-auto px-space-6 md:px-space-10">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-8 mb-space-11">
            <div>
                <p class="inline-flex items-center gap-space-3 text-sm font-medium text-mc-ink/75" data-mc-reveal="slideUp">
                    <span class="mc-starburst text-mc-primary" aria-hidden="true">&#10043;</span>
                    <span>Hospital Outcomes</span>
                </p>
                <h2 data-mc-word-reveal class="mt-space-4 font-display text-section-heading font-semibold">A Hospital Built Around Patients</h2>
            </div>
            <p data-mc-reveal="slideUp" class="max-w-md text-sm text-mc-ink/75">Zero serial collisions, deterministic vital red-flag triage, and seamless walk-in continuity.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-8" data-mc-stagger>
            <div class="mc-card-lift mc-soft-card rounded-7 bg-mc-bg p-space-10">
                <p class="font-display text-section-heading font-semibold" data-mc-countup="10000" data-mc-suffix="+" data-mc-comma="1">10,000+</p>
                <p class="mt-space-3 text-sm font-medium text-mc-ink/80">Patients treated safely across OPD and inpatient wards</p>
            </div>
            <div class="mc-card-lift mc-soft-card rounded-7 bg-mc-surface-indigo p-space-10">
                <p class="font-display text-section-heading font-semibold" data-mc-countup="15" data-mc-suffix="+ Years">15+ Years</p>
                <p class="mt-space-3 text-sm font-medium text-mc-ink/80">Serving families with evidence-based medical standards</p>
            </div>
            <div class="mc-card-lift mc-soft-card rounded-7 bg-mc-surface-lavender p-space-10">
                <p class="font-display text-section-heading font-semibold" data-mc-countup="50" data-mc-suffix="+ Doctors">50+ Doctors</p>
                <p class="mt-space-3 text-sm font-medium text-mc-ink/80">Dedicated specialists with transparent multi-shift capacity</p>
            </div>
            <div class="mc-card-lift mc-soft-card rounded-7 bg-mc-bg p-space-10">
                <p class="font-display text-section-heading font-semibold" data-mc-countup="98" data-mc-suffix="%">98%</p>
                <p class="mt-space-3 text-sm font-medium text-mc-ink/80">Patient satisfaction with wait-time clarity and billing</p>
            </div>
        </div>

        <div data-mc-reveal="slideUp" class="mt-space-8 rounded-7 bg-mc-bg px-space-8 py-space-6 flex flex-col md:flex-row items-center gap-space-6 text-sm font-medium">
            <span class="shrink-0 font-display text-base font-semibold">Our Accreditations &amp; Partners</span>
            <div class="mc-marquee-viewport flex-1 w-full">
                <div class="mc-marquee-track">
                    @foreach (range(1, 2) as $loopCopy)
                        <span class="rounded-full bg-mc-white px-space-6 py-space-2 shadow-lg whitespace-nowrap">ISO-9001 Clinical Quality</span>
                        <span class="rounded-full bg-mc-surface-indigo px-space-6 py-space-2 whitespace-nowrap">24/7 ICU &amp; Trauma Triage</span>
                        <span class="rounded-full bg-mc-white px-space-6 py-space-2 shadow-lg whitespace-nowrap">Multi-Currency Ledger (BDT / USD / EUR / INR)</span>
                        <span class="rounded-full bg-mc-surface-lavender px-space-6 py-space-2 whitespace-nowrap">Atomic Serial Queue Engine</span>
                        <span class="rounded-full bg-mc-surface-pink px-space-6 py-space-2 whitespace-nowrap">PHI-Scrubbed Clinical Copilot</span>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Section 5: Interactive 3-Column Department Showcase --}}
    @php
        $deptIconMap = [
            'cardiology' => 'organ-heart.webp',
            'neurology' => 'organ-brain.webp',
            'pediatrics' => 'organ-pediatric.webp',
            'orthopedics' => 'organ-joint.webp',
            'dermatology' => 'organ-skin.webp',
            'emergency-care' => 'organ-emergency.webp',
        ];
        $activeDepartments = $departments->values();
        $firstDept = $activeDepartments->first();
        $firstDeptImg = $firstDept ? ($firstDept->icon ?: ($deptIconMap[$firstDept->slug] ?? 'organ-heart.webp')) : 'organ-heart.webp';
        $halfDeptCount = (int) ceil($activeDepartments->count() / 2);
        $leftDepartments = $activeDepartments->slice(0, $halfDeptCount);
        $rightDepartments = $activeDepartments->slice($halfDeptCount);
    @endphp
    <section id="departments" class="bg-mc-white py-space-15" data-department-showcase>
        <div class="max-w-[1280px] mx-auto px-space-6 md:px-space-10">
            <div class="text-center max-w-2xl mx-auto mb-space-11">
                <p class="inline-flex items-center gap-space-3 text-sm font-medium text-mc-ink/75" data-mc-reveal="slideUp">
                    <span class="mc-starburst text-mc-primary" aria-hidden="true">&#10043;</span>
                    <span>Clinical Departments</span>
                </p>
                <h2 data-mc-word-reveal class="mt-space-4 font-display text-section-heading font-semibold">Specialist Care, All in One Place</h2>
                <p data-mc-reveal="slideUp" class="mt-space-4 text-sm text-mc-ink/75">Hover or select any specialty below to preview the department and browse available shifts.</p>
            </div>

            @if ($activeDepartments->isEmpty())
                <div class="rounded-7 bg-mc-surface-indigo p-space-10 text-center text-sm text-mc-ink/75">
                    Clinical departments are being configured. Browse the <a href="{{ route('doctors.index', ['currency' => $currencyCode]) }}" class="text-mc-link underline">Doctor Directory</a>.
                </div>
            @else
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-8 items-center">
                    <div class="lg:col-span-4 space-y-space-6" data-mc-stagger>
                        @foreach ($leftDepartments as $index => $dept)
                            @php $deptImg = $dept->icon ?: ($deptIconMap[$dept->slug] ?? 'organ-heart.webp'); @endphp
                            <button type="button"
                                data-dept-card
                                aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                                data-dept-name="{{ $dept->name }}"
                                data-dept-desc="{{ $dept->description }}"
                                data-dept-img="{{ asset('images/medicore/'.ltrim((string) $deptImg, '/')) }}"
                                data-dept-url="{{ route('doctors.index', ['department_id' => $dept->id, 'currency' => $currencyCode]) }}"
                                class="w-full text-center rounded-7 mc-soft-card p-space-9 transition duration-base ease-standard {{ $index === 0 ? 'bg-mc-surface-lavender -translate-y-0.5' : 'bg-mc-white hover:bg-mc-surface-indigo' }}">
                                <p class="font-display text-lg font-semibold">{{ $dept->name }}</p>
                                <p class="mt-space-2 text-sm text-mc-ink/75">{{ $dept->description }}</p>
                                <p class="mt-space-2 text-xs font-semibold text-mc-ink/70">{{ $dept->doctors_count ?? 0 }} specialists</p>
                            </button>
                        @endforeach
                    </div>

                    <div data-mc-reveal="scaleIn" class="lg:col-span-4 rounded-7 mc-soft-card bg-mc-surface-indigo p-space-8 text-center">
                        <div class="overflow-hidden rounded-6 bg-mc-white/60 p-space-6">
                            <img id="dept-showcase-image" src="{{ asset('images/medicore/'.ltrim((string) $firstDeptImg, '/')) }}" alt="{{ $firstDept?->name ?? 'Department' }} 3D anatomical illustration"
                                loading="lazy" decoding="async"
                                class="w-60 h-60 mx-auto object-contain">
                        </div>
                        <h3 id="dept-showcase-title" class="mt-space-6 font-display text-lg font-semibold">{{ $firstDept?->name }}</h3>
                        <p id="dept-showcase-desc" class="mt-space-2 text-sm text-mc-ink/80">{{ $firstDept?->description }}</p>
                        <div class="mt-space-7">
                            <a id="dept-showcase-link" href="{{ route('doctors.index', ['department_id' => $firstDept?->id, 'currency' => $currencyCode]) }}"
                                class="inline-flex items-center justify-center rounded-lg bg-mc-primary px-space-8 py-space-5 text-sm font-semibold text-mc-ink transition duration-fast hover:bg-mc-surface-lavender">
                                View department doctors
                            </a>
                        </div>
                    </div>

                    <div class="lg:col-span-4 space-y-space-6" data-mc-stagger>
                        @foreach ($rightDepartments as $dept)
                            @php $deptImg = $dept->icon ?: ($deptIconMap[$dept->slug] ?? 'organ-heart.webp'); @endphp
                            <button type="button"
                                data-dept-card
                                aria-pressed="false"
                                data-dept-name="{{ $dept->name }}"
                                data-dept-desc="{{ $dept->description }}"
                                data-dept-img="{{ asset('images/medicore/'.ltrim((string) $deptImg, '/')) }}"
                                data-dept-url="{{ route('doctors.index', ['department_id' => $dept->id, 'currency' => $currencyCode]) }}"
                                class="w-full text-center rounded-7 mc-soft-card bg-mc-white hover:bg-mc-surface-indigo p-space-9 transition duration-base ease-standard">
                                <p class="font-display text-lg font-semibold">{{ $dept->name }}</p>
                                <p class="mt-space-2 text-sm text-mc-ink/75">{{ $dept->description }}</p>
                                <p class="mt-space-2 text-xs font-semibold text-mc-ink/70">{{ $dept->doctors_count ?? 0 }} specialists</p>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Section 6: Featured Doctors & 250+ Specialists Silk Bento --}}
    @php
        $featuredList = $doctors
            ->reject(fn ($d) => $heroDoctor && $d->id === $heroDoctor->id)
            ->values();
        if ($featuredList->isEmpty()) {
            $featuredList = $doctors->values();
        }
        $topThreeDoctors = $featuredList->take(3);
        $spotlightDoctor = $featuredList->skip(3)->first() ?? $featuredList->first() ?? $heroDoctor;
    @endphp
    <section class="bg-mc-white py-space-15 max-w-[1280px] mx-auto px-space-6 md:px-space-10">
        <div class="text-center max-w-2xl mx-auto mb-space-11">
            <p class="inline-flex items-center gap-space-3 text-sm font-medium text-mc-ink/75" data-mc-reveal="slideUp">
                <span class="mc-starburst text-mc-primary" aria-hidden="true">&#10043;</span>
                <span>Featured Doctors</span>
            </p>
            <h2 data-mc-word-reveal class="mt-space-4 font-display text-section-heading font-semibold">Meet Our Expert Doctors</h2>
            <p data-mc-reveal="slideUp" class="mt-space-4 text-sm text-mc-ink/75">Experienced specialists working together to deliver safe, clear, and patient-centered care.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-space-8" data-mc-stagger>
            @forelse ($topThreeDoctors as $featured)
                @php $featuredImg = ltrim((string) ($featured->avatar_path ?: 'images/medicore/dr-marcus-lee.webp'), '/'); @endphp
                <a href="{{ route('doctors.index', ['department_id' => $featured->department_id, 'currency' => $currencyCode]) }}" class="mc-card-lift mc-soft-card relative rounded-7 bg-mc-bg overflow-hidden h-80 block">
                    <img src="{{ asset($featuredImg) }}" alt="{{ $featured->user?->name }}" loading="lazy" decoding="async" class="mc-img-zoom w-full h-full object-cover">
                    <div class="absolute inset-x-0 bottom-0 h-28 bg-gradient-to-t from-mc-ink/70 via-mc-ink/20 to-transparent"></div>
                    <div class="absolute inset-x-space-5 bottom-space-5 rounded-xl bg-mc-white/95 backdrop-blur-sm px-space-5 py-space-4 shadow-lg flex items-center gap-space-4">
                        <img src="{{ asset($featuredImg) }}" alt="" loading="lazy" decoding="async" class="w-10 h-10 rounded-md object-cover">
                        <div>
                            <p class="font-display text-base font-semibold leading-tight">{{ $featured->user?->name }}</p>
                            <p class="text-xs text-mc-ink/75">{{ $featured->department?->name ?? $featured->specialization }}</p>
                        </div>
                    </div>
                </a>
            @empty
                <div class="md:col-span-3 rounded-7 bg-mc-bg p-space-10 text-center text-sm text-mc-ink/75">
                    Doctor profiles are being published. Visit the directory for upcoming schedules.
                </div>
            @endforelse
        </div>

        <div class="mt-space-8 grid grid-cols-1 lg:grid-cols-12 gap-space-8" data-mc-stagger>
            <div class="lg:col-span-5 mc-card-lift mc-soft-card mc-silk-bg rounded-7 bg-cover bg-center p-space-11 flex flex-col justify-between">
                <div>
                    <p class="font-display text-section-heading font-semibold" data-mc-countup="250" data-mc-suffix="+">250+</p>
                    <p class="mt-space-2 font-display text-lg font-semibold">Medical Specialists</p>
                    <p class="mt-space-4 text-sm text-mc-ink/80">
                        Coordinated multi-disciplinary consults, morning and evening shifts, and live serial transparency.
                    </p>
                </div>
                <div class="mt-space-8">
                    <a href="{{ route('doctors.index', ['currency' => $currencyCode]) }}"
                        class="inline-flex items-center justify-center rounded-lg bg-mc-primary px-space-8 py-space-5 text-sm font-semibold text-mc-ink transition duration-fast hover:bg-mc-white">
                        Find your specialist
                    </a>
                </div>
            </div>

            @if ($spotlightDoctor)
                @php $spotlightImg = ltrim((string) ($spotlightDoctor->avatar_path ?: 'images/medicore/dr-sarah-ahmed.webp'), '/'); @endphp
                <div class="lg:col-span-7 mc-card-lift mc-soft-card relative rounded-7 bg-mc-bg overflow-hidden min-h-[280px]">
                    <img src="{{ asset($spotlightImg) }}" alt="{{ $spotlightDoctor->user?->name }} — {{ $spotlightDoctor->specialization }}" loading="lazy" decoding="async" class="mc-img-zoom w-full h-80 object-cover">
                    <div class="absolute inset-x-0 bottom-0 h-28 bg-gradient-to-t from-mc-ink/70 via-mc-ink/20 to-transparent"></div>
                    <div class="absolute inset-x-space-6 bottom-space-6 rounded-xl bg-mc-white/95 backdrop-blur-sm px-space-6 py-space-4 shadow-lg flex items-center justify-between gap-space-4">
                        <div class="flex items-center gap-space-4">
                            <img src="{{ asset($spotlightImg) }}" alt="" loading="lazy" decoding="async" class="w-10 h-10 rounded-md object-cover">
                            <div>
                                <p class="font-display text-base font-semibold leading-tight">{{ $spotlightDoctor->user?->name }}</p>
                                <p class="text-xs text-mc-ink/75">{{ $spotlightDoctor->specialization }}</p>
                            </div>
                        </div>
                        <a href="{{ route('doctors.index', ['q' => $spotlightDoctor->user?->name, 'currency' => $currencyCode]) }}" class="text-sm font-semibold text-mc-link underline">Book shift</a>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Section 7: Comprehensive Care 3x2 Services Grid --}}
    <section class="bg-mc-white py-space-15">
        <div class="max-w-[1280px] mx-auto px-space-6 md:px-space-10">
            <div class="max-w-2xl mb-space-11">
                <p class="inline-flex items-center gap-space-3 text-sm font-medium text-mc-ink/75" data-mc-reveal="slideUp">
                    <span class="mc-starburst text-mc-primary" aria-hidden="true">&#10043;</span>
                    <span>Comprehensive Care</span>
                </p>
                <h2 data-mc-word-reveal class="mt-space-4 font-display text-section-heading font-semibold">Integrated Hospital Services</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-space-8" data-mc-stagger>
                @foreach ([
                    ['title' => 'Cardiology', 'tag' => 'ECG & Echo', 'img' => 'svc-cardiology.webp', 'desc' => 'Comprehensive heart care from diagnosis to advanced surgery and rehabilitation.'],
                    ['title' => 'Neurology', 'tag' => 'Stroke Unit', 'img' => 'svc-neurology.webp', 'desc' => 'Expert diagnosis and treatment for brain, spine, and nervous system disorders.'],
                    ['title' => 'Orthopedics', 'tag' => 'Joint Care', 'img' => 'svc-orthopedics.webp', 'desc' => 'Advanced treatment for bones, joints, and muscles to restore movement and strength.'],
                    ['title' => 'Dental Care', 'tag' => 'Oral Surgery', 'img' => 'svc-dental.webp', 'desc' => 'Preventive dentistry, restorative care, and gentle oral surgery.'],
                    ['title' => 'Gynecology', 'tag' => 'Maternal Care', 'img' => 'svc-gynecology.webp', 'desc' => 'Personalized women\'s wellness, prenatal monitoring, and obstetric care.'],
                    ['title' => 'Diagnostic Lab', 'tag' => '24/7 Pathology', 'img' => 'svc-lab.webp', 'desc' => 'Rapid clinical chemistry, hematology, and imaging reporting.'],
                ] as $svc)
                    <article class="mc-card-lift mc-soft-card rounded-7 bg-mc-surface-indigo overflow-hidden">
                        <div class="relative overflow-hidden">
                            <img src="{{ asset('images/medicore/'.$svc['img']) }}" alt="{{ $svc['title'] }} service" loading="lazy" decoding="async" class="mc-img-zoom w-full h-52 object-cover">
                            <span class="absolute bottom-space-4 left-1/2 -translate-x-1/2 rounded-full bg-mc-white/90 backdrop-blur-sm px-space-6 py-space-1 text-xs font-semibold text-mc-ink shadow-lg">
                                {{ $svc['tag'] }}
                            </span>
                        </div>
                        <div class="p-space-8 space-y-space-3">
                            <h3 class="font-display text-lg font-semibold">{{ $svc['title'] }}</h3>
                            <p class="text-sm text-mc-ink/80">{{ $svc['desc'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Section 8: Patient Testimonials & Featured Story --}}
    <section class="bg-mc-white py-space-15 max-w-[1280px] mx-auto px-space-6 md:px-space-10">
        <div class="text-center max-w-xl mx-auto mb-space-11">
            <p class="inline-flex items-center gap-space-3 text-sm font-medium text-mc-ink/75" data-mc-reveal="slideUp">
                <span class="mc-starburst text-mc-primary" aria-hidden="true">&#10043;</span>
                <span>Patient Stories</span>
            </p>
            <h2 data-mc-word-reveal class="mt-space-4 font-display text-section-heading font-semibold">Care Patients Remember</h2>
            <p data-mc-reveal="slideUp" class="mt-space-4 text-sm text-mc-ink/75">Hear how thoughtful care, clear communication, and skilled teams make a meaningful difference.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-space-8" data-mc-stagger>
            @foreach ([
                ['name' => 'Chloe Watson', 'img' => 'patient-1.webp', 'quote' => 'The emergency team acted quickly and kept our family informed throughout the visit.'],
                ['name' => 'Marcus Reyes', 'img' => 'patient-2.webp', 'quote' => 'My test results were explained in plain language, with a clear plan for what to do next.'],
                ['name' => 'Priya Nair', 'img' => 'patient-3.webp', 'quote' => 'I felt respected and supported at every appointment, from diagnosis to recovery.'],
            ] as $testimonial)
                <div class="mc-card-lift mc-soft-card rounded-7 bg-mc-bg p-space-10 flex flex-col justify-between">
                    <div>
                        <p class="text-sm font-semibold text-mc-primary tracking-wider">&#9733;&#9733;&#9733;&#9733;&#9733;</p>
                        <p class="mt-space-5 text-base text-mc-ink/85">"{{ $testimonial['quote'] }}"</p>
                    </div>
                    <div class="mt-space-8 flex items-center gap-space-5">
                        <img src="{{ asset('images/medicore/'.$testimonial['img']) }}" alt="{{ $testimonial['name'] }}" loading="lazy" decoding="async" class="w-11 h-11 rounded-full object-cover">
                        <span class="font-display text-base font-semibold">{{ $testimonial['name'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div data-mc-reveal="scaleIn" class="mt-space-8 mc-soft-card rounded-7 bg-mc-surface-indigo overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            <div class="lg:col-span-7 p-space-11 flex flex-col justify-center">
                <p class="text-xs font-semibold uppercase tracking-wider text-mc-ink/70">Featured patient story</p>
                <blockquote class="mt-space-5 font-display text-2xl font-medium leading-snug">
                    "From emergency triage to my ICU transfer and recovery in a private cabin, every caregiver had my complete medical history ready."
                </blockquote>
                <p class="mt-space-6 text-sm font-semibold">Carla Mendes — Cardiology Inpatient</p>
            </div>
            <div class="lg:col-span-5 overflow-hidden">
                <img src="{{ asset('images/medicore/consultation.webp') }}" alt="MediCore clinical consultation"
                    data-mc-parallax="-20"
                    loading="lazy" decoding="async"
                    class="w-full h-full min-h-[260px] object-cover">
            </div>
        </div>
    </section>

    {{-- Section 9: Rounded Lavender Silk CTA Banner --}}
    <section class="max-w-[1280px] mx-auto px-space-6 md:px-space-10 my-space-8">
        <div class="mc-silk-frame mc-silk-bg py-space-15 px-space-8 bg-cover bg-center text-center">
            <div class="max-w-3xl mx-auto" data-mc-reveal="pop">
                <h2 data-mc-word-reveal class="font-display text-section-heading font-semibold">Your Health Journey Starts Here</h2>
                <p class="mt-space-5 text-base text-mc-ink/80">Book an upcoming morning or evening doctor shift, or claim your walk-in hospital record.</p>
                <div class="mt-space-8 flex flex-wrap justify-center gap-space-5">
                    <a href="{{ route('doctors.index', ['currency' => $currencyCode]) }}"
                        class="inline-flex items-center justify-center rounded-lg bg-mc-primary px-space-9 py-space-6 text-sm font-semibold text-mc-ink transition duration-fast hover:bg-mc-white">
                        Book Appointment
                    </a>
                    <a href="{{ route('register') }}"
                        class="inline-flex items-center justify-center rounded-lg bg-mc-white/90 px-space-9 py-space-6 text-sm font-semibold text-mc-ink shadow-lg transition duration-fast hover:bg-mc-surface-indigo">
                        Patient Portal / Claim Walk-In
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 10: Hospital FAQs (Smooth Height Grid Accordion) --}}
    <section class="bg-mc-white py-space-15 max-w-[1280px] mx-auto px-space-6 md:px-space-10 grid grid-cols-1 lg:grid-cols-12 gap-space-11 items-start">
        <div class="lg:col-span-5 lg:sticky lg:top-space-15">
            <p class="inline-flex items-center gap-space-3 text-sm font-medium text-mc-ink/75" data-mc-reveal="slideUp">
                <span class="mc-starburst text-mc-primary" aria-hidden="true">&#10043;</span>
                <span>Hospital FAQs</span>
            </p>
            <h2 data-mc-word-reveal class="mt-space-4 font-display text-section-heading font-semibold">Frequently Asked Questions</h2>
            <p data-mc-reveal="slideUp" class="mt-space-4 text-sm text-mc-ink/75">Find direct answers about sequential serials, cancellations, walk-in merging, and shifts.</p>
        </div>
        <div class="lg:col-span-7 space-y-space-5" data-mc-stagger>
            @foreach ([
                ['q' => 'How do I book an appointment at MediCore Hospital?', 'a' => 'You can book online from the Doctor Directory, choose your department and morning/evening shift, and receive a sequential serial token (#01, #02...) instantly.', 'open' => true],
                ['q' => 'When can I cancel an online appointment?', 'a' => 'Patients can cancel online up to 2 hours before the shift start time. Within 2 hours, please contact our front desk reception directly.', 'open' => false],
                ['q' => 'How do I claim a walk-in hospital slip online?', 'a' => 'Use your PAT-YYYY-NNNNN patient code and 6-character claim code printed on your 80mm reception slip during registration to merge all past vitals and invoices.', 'open' => false],
                ['q' => 'Can doctors have multiple shifts in a single day?', 'a' => 'Yes. Specialists configure independent Morning and Evening shifts with separate serial limits and live slot availability.', 'open' => false],
            ] as $idx => $faq)
                <div data-mc-faq-item class="rounded-6 bg-mc-bg mc-soft-card p-space-8 {{ $faq['open'] ? 'mc-faq-open' : '' }}">
                    <button type="button" data-mc-faq-trigger aria-expanded="{{ $faq['open'] ? 'true' : 'false' }}"
                        class="w-full text-left flex items-center justify-between gap-space-4 font-display text-base font-semibold text-mc-ink">
                        <span>{{ $faq['q'] }}</span>
                        <span data-mc-faq-icon aria-hidden="true" class="text-lg font-sans font-semibold shrink-0">{{ $faq['open'] ? '−' : '+' }}</span>
                    </button>
                    <div class="mc-faq-grid">
                        <div class="mc-faq-inner">
                            <p class="pt-space-4 text-sm text-mc-ink/80">{{ $faq['a'] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Section 11: Contact & Location --}}
    <section class="bg-mc-white py-space-15 max-w-[1280px] mx-auto px-space-6 md:px-space-10">
        <div class="text-center max-w-2xl mx-auto mb-space-11">
            <p class="inline-flex items-center gap-space-3 text-sm font-medium text-mc-ink/75" data-mc-reveal="slideUp">
                <span class="mc-starburst text-mc-primary" aria-hidden="true">&#10043;</span>
                <span>Contact MediCore Hospital</span>
            </p>
            <h2 data-mc-word-reveal class="mt-space-4 font-display text-section-heading font-semibold">We're Here to Help</h2>
            <p data-mc-reveal="slideUp" class="mt-space-4 text-sm text-mc-ink/75">Contact our team to ask a question, request an appointment, or get help finding the right department.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-8">
            <div class="lg:col-span-5 rounded-7 bg-mc-bg mc-soft-card p-space-10 space-y-space-5 text-sm" data-mc-reveal="slideUp">
                <h3 class="font-display text-lg font-semibold">Hospital campus &amp; hotline</h3>
                <p><strong>Address:</strong> Plot 14, Road 71, Gulshan-2, Dhaka 1212</p>
                <p><strong>Email Desk:</strong> care@medicorehospital.local</p>
                <p><strong>24/7 Emergency Hotline:</strong> +880 1700-999111</p>
            </div>
            <div class="lg:col-span-7 rounded-7 bg-mc-surface-indigo mc-soft-card p-space-10" data-mc-reveal="scaleIn">
                <h3 class="font-display text-lg font-semibold">Quick patient inquiry</h3>
                <div class="mt-space-6 grid grid-cols-1 sm:grid-cols-2 gap-space-6">
                    <input type="text" placeholder="Full Name" aria-label="Full Name" class="rounded-lg bg-mc-white px-space-7 py-space-5 text-sm shadow-lg">
                    <input type="email" placeholder="Your Email" aria-label="Your Email" class="rounded-lg bg-mc-white px-space-7 py-space-5 text-sm shadow-lg">
                </div>
                <textarea rows="3" placeholder="How can our care coordinators help?" aria-label="Inquiry message" class="mt-space-6 w-full rounded-lg bg-mc-white px-space-7 py-space-5 text-sm shadow-lg"></textarea>
                <div class="mt-space-6">
                    <a href="{{ route('doctors.index', ['currency' => $currencyCode]) }}"
                        class="inline-flex items-center justify-center rounded-lg bg-mc-primary px-space-8 py-space-5 text-sm font-semibold text-mc-ink transition duration-fast hover:bg-mc-surface-lavender">
                        Browse doctors instead
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 12: Rounded Lavender Silk Footer --}}
    <footer class="mc-silk-frame mc-silk-bg mt-space-8 bg-cover bg-center py-space-13 px-space-8 md:px-space-11">
        <div class="max-w-[1280px] mx-auto grid grid-cols-1 md:grid-cols-12 gap-space-10 items-start">
            <div class="md:col-span-5 space-y-space-5">
                <p class="font-display text-xl font-semibold">MediCore Hospital</p>
                <p class="text-sm text-mc-ink/80 max-w-sm">
                    MediCore Hospital provides compassionate, coordinated care with clear support for every patient.
                </p>
                <form onsubmit="return false;" class="flex flex-wrap gap-space-3 max-w-sm">
                    <input type="email" placeholder="Your email" aria-label="Newsletter email" class="flex-1 min-w-[180px] rounded-lg bg-mc-white px-space-7 py-space-4 text-sm shadow-lg">
                    <button type="submit" class="rounded-lg bg-mc-primary px-space-8 py-space-4 text-sm font-semibold text-mc-ink transition duration-fast hover:bg-mc-white">
                        Submit
                    </button>
                </form>
            </div>
            <div class="md:col-span-3 space-y-space-3 text-sm">
                <p class="font-semibold">Menu</p>
                <a href="#about" class="block hover:text-mc-link">About</a>
                <a href="#departments" class="block hover:text-mc-link">Departments</a>
                <a href="{{ route('doctors.index', ['currency' => $currencyCode]) }}" class="block hover:text-mc-link">Doctors</a>
            </div>
            <div class="md:col-span-4 space-y-space-3 text-sm">
                <p class="font-semibold">Connect</p>
                <a href="{{ route('login') }}" class="block hover:text-mc-link">Portal sign in</a>
                <a href="{{ route('register') }}" class="block hover:text-mc-link">Patient registration &amp; walk-in claim</a>
                <p class="pt-space-4 text-xs text-mc-ink/70">&copy; {{ date('Y') }} MediCore Hospital &bull; Built by <a href="https://github.com/MLikhon2003" class="text-mc-link underline">MLikhon2003</a>. All rights reserved.</p>
            </div>
        </div>
    </footer>
</div>
@endsection
