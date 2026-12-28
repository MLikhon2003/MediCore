<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="MLikhon2003">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $yieldPlain = static fn (string $section): ?string => ($val = $__env->yieldContent($section)) !== ''
            ? htmlspecialchars_decode($val, ENT_QUOTES)
            : null;
    @endphp
    <x-mc.seo-meta
        :seo="$seo ?? []"
        :title="$yieldPlain('seo_title') ?? $yieldPlain('title')"
        :description="$yieldPlain('seo_description')"
        :canonical="$yieldPlain('seo_canonical')"
        :type="$yieldPlain('seo_type')"
        :image="$yieldPlain('seo_image')"
        :keywords="$yieldPlain('seo_keywords')"
        :robots="$yieldPlain('seo_robots')"
        :is-home="request()->routeIs('home')"
    />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Inter:wght@400;500;600&family=Manrope:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/print.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-mc-bg text-mc-ink font-sans antialiased">
    @yield('content')
    <x-mc.ai-drawer />
</body>
</html>
