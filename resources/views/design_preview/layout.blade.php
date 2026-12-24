<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Design Preview | Maxcare Clinics')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/maxcare-design-system.css') }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@0.475.0/dist/umd/lucide.min.js"></script>
    @stack('head')
</head>
<body class="mc-theme min-h-screen flex flex-col">

    <!-- Compact Review Switcher Bar -->
    <div class="bg-[#182B28] text-white text-xs px-4 py-2 border-b border-white/10">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded-full bg-[#C6A66B] text-[#182B28] font-bold uppercase text-[10px]">Design Mockup Preview</span>
                <span class="text-white/75 hidden sm:inline">Connected to live Maxcare database — awaiting your approval before full rollout</span>
            </div>
            <div class="flex items-center gap-2 font-semibold">
                <a href="{{ route('design-preview.system') }}" class="px-2.5 py-1 rounded-lg transition {{ request()->routeIs('design-preview.system') ? 'bg-white text-[#063833]' : 'text-white/80 hover:bg-white/10' }}">1. Design System</a>
                <a href="{{ route('design-preview.homepage') }}" class="px-2.5 py-1 rounded-lg transition {{ request()->routeIs('design-preview.homepage') ? 'bg-white text-[#063833]' : 'text-white/80 hover:bg-white/10' }}">2. Homepage</a>
                <a href="{{ route('design-preview.admin') }}" class="px-2.5 py-1 rounded-lg transition {{ request()->routeIs('design-preview.admin') ? 'bg-white text-[#063833]' : 'text-white/80 hover:bg-white/10' }}">3. Admin Portal</a>
                <a href="{{ route('home') }}" class="px-2.5 py-1 rounded-lg text-[#C6A66B] hover:underline">Current Site &rarr;</a>
            </div>
        </div>
    </div>

    @yield('content')

    <x-ui.toast />

    <script>
        if (window.lucide) { lucide.createIcons(); }
    </script>
    @stack('scripts')
</body>
</html>
