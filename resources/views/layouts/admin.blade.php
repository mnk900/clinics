<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Dashboard') | Maxcare Clinics Reception Desk</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        red: { 600: '#DC2626', 700: '#B91C1C', 800: '#991B1B', 900: '#7F1D1D' },
                        rose: { 500: '#F43F5E', 600: '#E11D48', 700: '#BE123C' },
                        emerald: { 500: '#10B981', 600: '#059669', 700: '#047857' },
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="bg-slate-100 text-slate-800 font-sans antialiased min-h-screen flex">

    <!-- Sidebar Navigation -->
    <aside class="w-64 bg-slate-900 text-slate-300 flex flex-col min-h-screen shadow-xl border-r border-slate-800 flex-shrink-0">
        <!-- Sidebar Header / Dynamic Logo -->
        <div class="p-5 border-b border-slate-800 flex items-center gap-3">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                <div class="w-10 h-10 bg-white rounded-xl p-1 border border-slate-700 flex items-center justify-center overflow-hidden shrink-0">
                    <img src="{{ asset(\App\Models\ClinicSetting::getValue('site_logo', 'images/logo.png')) }}" alt="Maxcare Clinics Logo" class="h-full w-full object-contain">
                </div>
                <div class="overflow-hidden">
                    <h4 class="font-extrabold font-heading text-sm text-white tracking-tight leading-tight">MAXCARE <span class="text-rose-500">CLINICS</span></h4>
                    <p class="text-[10px] text-slate-400 truncate">{{ \App\Models\ClinicSetting::getValue('site_tagline', 'Care Comes First, Confidence Follows.') }}</p>
                </div>
            </a>
        </div>

        <!-- Staff Role Info -->
        <div class="px-6 py-4 bg-slate-800/50 border-b border-slate-800 flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-red-700 text-white font-bold flex items-center justify-center text-sm">
                {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}
            </div>
            <div class="overflow-hidden">
                <h5 class="text-sm font-semibold text-white truncate">{{ Auth::user()->name ?? 'Staff User' }}</h5>
                <p class="text-xs text-rose-400 font-medium">Rawalpindi Desk</p>
            </div>
        </div>

        <!-- Nav Links -->
        <nav class="flex-1 px-4 py-6 space-y-1 text-sm font-medium">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'bg-red-700 text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                <i data-lucide="layout-dashboard" class="w-5 h-5"></i> Dashboard Overview
            </a>

            <a href="{{ route('admin.appointments.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('admin.appointments.*') ? 'bg-red-700 text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                <i data-lucide="calendar" class="w-5 h-5"></i> Appointment Queue
            </a>

            <a href="{{ route('admin.blocked-slots.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('admin.blocked-slots.*') ? 'bg-red-700 text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                <i data-lucide="shield-alert" class="w-5 h-5"></i> Schedule Lockouts
            </a>

            <div class="pt-6 pb-2 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Content & Settings</div>

            <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('admin.settings.*') ? 'bg-red-700 text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                <i data-lucide="sliders" class="w-5 h-5"></i> Brand & Settings
            </a>

            <a href="{{ route('admin.services.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('admin.services.*') ? 'bg-red-700 text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                <i data-lucide="activity" class="w-5 h-5"></i> Treatments & Services
            </a>

            <a href="{{ route('admin.doctors.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('admin.doctors.*') ? 'bg-red-700 text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                <i data-lucide="user-check" class="w-5 h-5"></i> Doctors & Specialists
            </a>

            <a href="{{ route('admin.gallery.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('admin.gallery.*') ? 'bg-red-700 text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                <i data-lucide="images" class="w-5 h-5"></i> Before/After Cases
            </a>
        </nav>

        <!-- Sidebar Footer / Logout -->
        <div class="p-4 border-t border-slate-800">
            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-2 text-xs text-slate-400 hover:text-rose-400 py-2 px-3 mb-2 transition">
                <i data-lucide="external-link" class="w-4 h-4"></i> View Live Portal
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 bg-slate-800 hover:bg-rose-900 text-rose-300 font-medium text-xs py-2.5 rounded-lg transition">
                    <i data-lucide="log-out" class="w-4 h-4"></i> Sign Out
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Admin Body -->
    <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">
        
        <!-- Top Navbar -->
        <header class="bg-white border-b border-slate-200 px-8 py-4 flex items-center justify-between shadow-sm">
            <h2 class="text-xl font-bold text-slate-900 font-heading">@yield('title', 'Admin Dashboard')</h2>
            <div class="flex items-center gap-4 text-xs font-semibold text-slate-500">
                <span class="bg-red-50 text-red-800 px-3 py-1 rounded-full border border-red-200 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-red-600 animate-pulse"></span> Rawalpindi Main Branch
                </span>
                <span>{{ date('l, M d, Y') }}</span>
            </div>
        </header>

        <!-- Flash Messages -->
        <div class="px-8 pt-6">
            @if (session('success'))
                <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-900 p-4 rounded-lg shadow-sm flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                        <span class="font-medium text-sm">{{ session('success') }}</span>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-rose-50 border-l-4 border-rose-500 text-rose-900 p-4 rounded-lg shadow-sm">
                    <div class="flex items-center gap-3 mb-2">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-rose-600"></i>
                        <span class="font-bold text-sm">Please resolve the following errors:</span>
                    </div>
                    <ul class="list-disc pl-9 text-xs space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <!-- Content Area -->
        <main class="p-8 flex-1">
            @yield('content')
        </main>

    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
