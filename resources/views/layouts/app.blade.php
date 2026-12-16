<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="MLikhon2003">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'MediCore Hospital — Trusted Multi-Specialty Hospital & Clinic')</title>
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
