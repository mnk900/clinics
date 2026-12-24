<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Operations Desk') | Maxcare Clinics Platform</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        mc: {
                            teal: '#063833',
                            red: '#A70000',
                            ivory: '#F7F5F0',
                            gold: '#C6A66B',
                            ink: '#182B28',
                            body: '#53615D',
                            border: '#E6E9E5',
                            whatsapp: '#128C7E',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        heading: ['Plus Jakarta Sans', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="{{ asset('css/maxcare-design-system.css') }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@0.475.0/dist/umd/lucide.min.js"></script>
    @stack('head')
</head>
@php
    $user = Auth::user();
    $roleName = $user?->getRoleNames()->first() ?? 'Staff';
    $initials = collect(explode(' ', trim($user?->name ?? 'S')))->map(fn ($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('');
@endphp
<body class="mc-theme bg-[#F7F5F0] text-[#53615D] font-sans antialiased min-h-screen flex"
      x-data="{ sidebarOpen: false, collapsed: localStorage.getItem('mc_admin_collapsed') === '1' }"
      x-init="$watch('collapsed', val => localStorage.setItem('mc_admin_collapsed', val ? '1' : '0'))">

    <!-- Mobile Overlay -->
    <div x-show="sidebarOpen" @click="sidebarOpen = false" x-cloak class="fixed inset-0 bg-[#182B28]/55 z-40 lg:hidden"></div>

    <!-- Collapsible 20-Item Role-Scoped Operations Sidebar (#063833) -->
    <aside :class="[
                collapsed ? 'lg:w-20' : 'lg:w-64',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
           ]"
           class="fixed lg:static inset-y-0 left-0 z-50 w-64 bg-[#063833] text-white/85 flex flex-col min-h-screen border-r border-white/10 flex-shrink-0 transition-all duration-200">

        <!-- Brand & Collapse Toggle -->
        <div class="h-16 px-4 border-b border-white/10 flex items-center justify-between gap-2">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 overflow-hidden">
                <div class="w-9 h-9 bg-white rounded-xl p-1 flex items-center justify-center overflow-hidden shrink-0">
                    <img src="{{ asset(\App\Models\ClinicSetting::getValue('site_logo', 'images/logo.png')) }}" alt="Maxcare Clinics Logo" class="h-full w-full object-contain">
                </div>
                <div x-show="!collapsed" class="overflow-hidden">
                    <span class="mc-heading font-extrabold text-sm text-white tracking-tight block leading-tight">MAXCARE</span>
                    <span class="text-[10px] text-[#C6A66B] font-semibold uppercase tracking-wider truncate block">Operations Desk</span>
                </div>
            </a>
            <button type="button" @click="collapsed = !collapsed" aria-label="Toggle sidebar width" class="hidden lg:inline-flex p-1.5 rounded-lg hover:bg-white/10 text-white/70 hover:text-white transition">
                <i data-lucide="panel-left-close" aria-hidden="true" class="w-4 h-4" x-show="!collapsed"></i>
                <i data-lucide="panel-left-open" aria-hidden="true" class="w-4 h-4" x-show="collapsed" x-cloak></i>
            </button>
            <button type="button" @click="sidebarOpen = false" aria-label="Close menu" class="lg:hidden text-white/70 hover:text-white text-xl leading-none px-1">&times;</button>
        </div>

        <!-- Active Staff Identity -->
        <div class="px-4 py-3 bg-white/5 border-b border-white/10 flex items-center gap-3" :class="collapsed ? 'justify-center px-2' : ''">
            <div class="w-9 h-9 rounded-full bg-[#C6A66B] text-[#182B28] font-extrabold flex items-center justify-center text-xs shrink-0">
                {{ $initials }}
            </div>
            <div x-show="!collapsed" class="overflow-hidden">
                <div class="text-xs font-bold text-white truncate">{{ $user?->name }}</div>
                <div class="text-[11px] text-[#C6A66B] font-medium truncate">{{ $roleName }}</div>
            </div>
        </div>

        <!-- Role-Specific 20-Item Navigation -->
        @php
            $navClass = fn (bool $active) => $active
                ? 'flex items-center gap-3 px-3 py-2 rounded-xl bg-white/15 text-white font-semibold transition'
                : 'flex items-center gap-3 px-3 py-2 rounded-xl hover:bg-white/10 text-white/80 hover:text-white transition';
        @endphp
        <nav aria-label="Admin Navigation" class="flex-1 px-2.5 py-3 space-y-0.5 text-xs font-medium overflow-y-auto">
            {{-- 1. Dashboard --}}
            @can('dashboard.view')
            <a href="{{ route('admin.dashboard') }}" title="Dashboard" class="{{ $navClass(request()->routeIs('admin.dashboard')) }}">
                <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.dashboard') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Dashboard</span>
            </a>
            @endcan

            {{-- Unified Patient Enquiry CRM --}}
            @can('crm.enquiries.view_followup')
            <a href="{{ route('admin.enquiries.index') }}" title="Enquiry CRM" class="{{ $navClass(request()->routeIs('admin.enquiries.*')) }}">
                <i data-lucide="inbox" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.enquiries.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Enquiry CRM</span>
            </a>
            @endcan

            {{-- CLINICAL & PATIENT OPERATIONS --}}
            @if($user->canAny(['appointments.view', 'international.cases.view_manage', 'quotations.draft_send', 'quotations.verify_clinical', 'patients.identity.view']))
            <div x-show="!collapsed" class="pt-3 pb-1 px-3 text-[10px] font-bold text-white/45 uppercase tracking-wider">Clinical &amp; Patients</div>
            @endif

            {{-- 8. Local Appointments --}}
            @can('appointments.view')
            <a href="{{ route('admin.appointments.index') }}" title="Local Appointments" class="{{ $navClass(request()->routeIs('admin.appointments.*')) }}">
                <i data-lucide="calendar" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.appointments.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Local Appointments</span>
            </a>
            @endcan

            {{-- 9. International Patients --}}
            @can('international.cases.view_manage')
            <a href="{{ route('admin.international.index') }}" title="International Patients" class="{{ $navClass(request()->routeIs('admin.international.*')) }}">
                <i data-lucide="globe" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.international.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">International Patients</span>
            </a>
            @endcan

            {{-- 10. Treatment Quotations --}}
            @if($user->canAny(['international.cases.view_manage', 'quotations.draft_send', 'quotations.verify_clinical', 'quotations.approve_commercial']))
            <a href="{{ route('admin.quotations.index') }}" title="Treatment Quotations" class="{{ $navClass(request()->routeIs('admin.quotations.*')) }}">
                <i data-lucide="file-spreadsheet" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.quotations.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Treatment Quotations</span>
            </a>
            @endif

            {{-- 14. Patient Records --}}
            @can('patients.identity.view')
            <a href="{{ route('admin.patients.index') }}" title="Patient Records" class="{{ $navClass(request()->routeIs('admin.patients.*')) }}">
                <i data-lucide="users" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.patients.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Patient Records</span>
            </a>
            @endcan

            {{-- MEDICAL & DENTAL CAMPS --}}
            @if($user->canAny(['camps.manage', 'camps.registrations.view', 'qr.scan']))
            <div x-show="!collapsed" class="pt-3 pb-1 px-3 text-[10px] font-bold text-white/45 uppercase tracking-wider">Medical Camps</div>
            @endif

            {{-- 11. Medical Camps --}}
            @can('camps.manage')
            <a href="{{ route('admin.camps.index') }}" title="Medical Camps" class="{{ $navClass(request()->routeIs('admin.camps.index', 'admin.camps.show', 'admin.camps.analytics')) }}">
                <i data-lucide="tent" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.camps.index', 'admin.camps.show') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Medical Camps</span>
            </a>
            @endcan

            {{-- 12. Camp Registrations --}}
            @if($user->canAny(['camps.manage', 'camps.registrations.view']))
            <a href="{{ route('admin.camps.visitors') }}" title="Camp Registrations" class="{{ $navClass(request()->routeIs('admin.camps.visitors')) }}">
                <i data-lucide="clipboard-list" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.camps.visitors') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Camp Registrations</span>
            </a>
            @endif

            {{-- 13. QR Scanner --}}
            @can('qr.scan')
            <a href="{{ route('scanner.index') }}" title="QR Scanner" class="{{ $navClass(request()->routeIs('scanner.*')) }}">
                <i data-lucide="qr-code" class="w-4 h-4 shrink-0 {{ request()->routeIs('scanner.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">QR Scanner</span>
            </a>
            @endcan

            {{-- WEBSITE & CLINICAL CATALOG --}}
            @if($user->canAny(['cms.pages.draft', 'cms.pages.publish', 'catalog.categories.manage', 'catalog.services.draft', 'catalog.services.publish', 'doctors.profiles.manage', 'gallery.draft', 'gallery.publish', 'testimonials.moderate', 'content.verify_clinical']))
            <div x-show="!collapsed" class="pt-3 pb-1 px-3 text-[10px] font-bold text-white/45 uppercase tracking-wider">Website &amp; Catalog</div>
            @endif

            {{-- 2. Website Management --}}
            @if($user->canAny(['cms.pages.draft', 'cms.pages.publish', 'seo.manage']))
            <a href="{{ route('admin.cms.index') }}" title="Website Management" class="{{ $navClass(request()->routeIs('admin.cms.*')) }}">
                <i data-lucide="file-text" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.cms.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Website Management</span>
            </a>
            @endif

            {{-- 3. Specialties --}}
            @if($user->canAny(['catalog.categories.manage', 'seo.manage']))
            <a href="{{ route('admin.specialties.index') }}" title="Specialties" class="{{ $navClass(request()->routeIs('admin.specialties.*')) }}">
                <i data-lucide="layers" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.specialties.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Specialties</span>
            </a>
            @endif

            {{-- 4. Treatments --}}
            @if($user->canAny(['catalog.services.draft', 'catalog.services.publish', 'content.verify_clinical']))
            <a href="{{ route('admin.services.index') }}" title="Treatments" class="{{ $navClass(request()->routeIs('admin.services.*')) }}">
                <i data-lucide="activity" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.services.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Treatments</span>
            </a>
            @endif

            {{-- 5. Doctors --}}
            @can('doctors.profiles.manage')
            <a href="{{ route('admin.doctors.index') }}" title="Doctors" class="{{ $navClass(request()->routeIs('admin.doctors.*')) }}">
                <i data-lucide="user-check" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.doctors.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Doctors</span>
            </a>
            @endcan

            {{-- 6. Patient Transformations --}}
            @if($user->canAny(['gallery.draft', 'gallery.publish', 'content.verify_clinical']))
            <a href="{{ route('admin.gallery.index') }}" title="Patient Transformations" class="{{ $navClass(request()->routeIs('admin.gallery.*')) }}">
                <i data-lucide="images" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.gallery.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Patient Transformations</span>
            </a>
            @endif

            {{-- 7. Testimonials --}}
            @can('testimonials.moderate')
            <a href="{{ route('admin.testimonials.index') }}" title="Testimonials" class="{{ $navClass(request()->routeIs('admin.testimonials.*')) }}">
                <i data-lucide="message-square-quote" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.testimonials.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Testimonials</span>
            </a>
            @endcan

            {{-- SYSTEM, REPORTING & GOVERNANCE --}}
            @if($user->canAny(['notifications.templates.manage', 'notifications.logs.view', 'reports.operational_aggregated', 'reports.marketing_utm_funnels', 'users.roles.manage', 'audit_logs.view', 'settings.branding_hours.manage', 'settings.system.manage']))
            <div x-show="!collapsed" class="pt-3 pb-1 px-3 text-[10px] font-bold text-white/45 uppercase tracking-wider">Governance &amp; System</div>
            @endif

            {{-- 15. Notifications --}}
            @if($user->canAny(['notifications.templates.manage', 'notifications.logs.view']))
            <a href="{{ route('admin.notifications.index') }}" title="Notifications" class="{{ $navClass(request()->routeIs('admin.notifications.*')) }}">
                <i data-lucide="bell" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.notifications.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Notifications</span>
            </a>
            @endif

            {{-- 16. Reports --}}
            @if($user->canAny(['reports.operational_aggregated', 'reports.marketing_utm_funnels']))
            <a href="{{ route('admin.reports.index') }}" title="Reports" class="{{ $navClass(request()->routeIs('admin.reports.*')) }}">
                <i data-lucide="bar-chart-3" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.reports.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Reports</span>
            </a>
            @endif

            {{-- 17. User Management --}}
            @can('users.roles.manage')
            <a href="{{ route('admin.users.index') }}" title="User Management" class="{{ $navClass(request()->routeIs('admin.users.*')) }}">
                <i data-lucide="user-cog" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.users.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">User Management</span>
            </a>
            @endcan

            {{-- 18. Roles and Permissions --}}
            @can('users.roles.manage')
            <a href="{{ route('admin.roles.index') }}" title="Roles and Permissions" class="{{ $navClass(request()->routeIs('admin.roles.*')) }}">
                <i data-lucide="key-round" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.roles.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Roles &amp; Permissions</span>
            </a>
            @endcan

            {{-- 19. Audit Logs --}}
            @can('audit_logs.view')
            <a href="{{ route('admin.audit-logs.index') }}" title="Audit Logs" class="{{ $navClass(request()->routeIs('admin.audit-logs.*')) }}">
                <i data-lucide="scroll-text" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.audit-logs.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">Audit Logs</span>
            </a>
            @endcan

            {{-- 20. System Settings --}}
            @if($user->canAny(['settings.branding_hours.manage', 'settings.system.manage']))
            <a href="{{ route('admin.settings.index') }}" title="System Settings" class="{{ $navClass(request()->routeIs('admin.settings.*')) }}">
                <i data-lucide="sliders" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.settings.*') ? 'text-[#C6A66B]' : '' }}"></i>
                <span x-show="!collapsed" class="truncate">System Settings</span>
            </a>
            @endif
        </nav>

        <!-- Sidebar Footer -->
        <div class="p-3 border-t border-white/10 space-y-2">
            <a href="{{ route('admin.account.security') }}" title="Account Security & 2FA" class="flex items-center justify-center lg:justify-start gap-2 text-xs text-white/75 hover:text-[#C6A66B] py-2 px-3 rounded-xl hover:bg-white/5 transition {{ request()->routeIs('admin.account.*') ? 'bg-white/10 text-[#C6A66B]' : '' }}">
                <i data-lucide="shield-check" class="w-4 h-4 shrink-0"></i>
                <span x-show="!collapsed">Account Security &amp; 2FA</span>
            </a>
            <a href="{{ route('home') }}" target="_blank" title="View Live Website" class="flex items-center justify-center lg:justify-start gap-2 text-xs text-white/75 hover:text-[#C6A66B] py-2 px-3 rounded-xl hover:bg-white/5 transition">
                <i data-lucide="external-link" class="w-4 h-4 shrink-0"></i>
                <span x-show="!collapsed">View Live Website</span>
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" title="Sign Out" class="w-full flex items-center justify-center gap-2 bg-white/10 hover:bg-[#A70000] text-white font-semibold text-xs py-2.5 px-3 rounded-xl transition">
                    <i data-lucide="log-out" class="w-4 h-4 shrink-0"></i>
                    <span x-show="!collapsed">Sign Out</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Admin Workspace -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="h-16 bg-white border-b border-[#E6E9E5] px-4 sm:px-8 flex items-center justify-between gap-4 sticky top-0 z-30">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="sidebarOpen = true" aria-label="Open sidebar" class="lg:hidden p-2 rounded-xl border border-[#E6E9E5] text-[#182B28] hover:bg-[#F7F5F0]">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div class="min-w-0">
                    <x-ui.breadcrumb :items="[
                        ['label' => 'Operations', 'url' => route('admin.dashboard')],
                        ['label' => trim($__env->yieldContent('title', 'Dashboard'))],
                    ]" />
                </div>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <x-ui.badge variant="ivory" class="hidden sm:inline-flex">
                    <span class="w-2 h-2 rounded-full bg-[#063833]"></span> Rawalpindi HQ
                </x-ui.badge>
                <span class="hidden md:inline text-xs font-medium text-[#53615D]">{{ now()->format('D, M d, Y') }}</span>

                <x-ui.dropdown>
                    <x-slot:trigger>
                        <button type="button" class="flex items-center gap-2 px-2.5 py-1.5 rounded-xl border border-[#E6E9E5] hover:bg-[#F7F5F0] transition">
                            <span class="w-7 h-7 rounded-full bg-[#063833] text-white text-xs font-bold flex items-center justify-center">{{ $initials }}</span>
                            <span class="text-xs font-semibold text-[#182B28] hidden sm:inline max-w-[120px] truncate">{{ $user?->name }}</span>
                            <i data-lucide="chevron-down" aria-hidden="true" class="w-3.5 h-3.5 text-[#53615D]"></i>
                        </button>
                    </x-slot:trigger>
                    <div class="px-4 py-2 border-b border-[#E6E9E5]">
                        <div class="text-xs font-bold text-[#182B28]">{{ $user?->name }}</div>
                        <div class="text-[11px] text-[#8B6E36]">{{ $roleName }}</div>
                    </div>
                    <a href="{{ route('home') }}" target="_blank" class="block px-4 py-2 hover:bg-[#F7F5F0]">Public Website</a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full text-left px-4 py-2 text-[#A70000] hover:bg-[#FDF2F2] font-semibold">Sign Out</button>
                    </form>
                </x-ui.dropdown>
            </div>
        </header>

        <x-ui.toast />

        <div class="px-4 sm:px-8 pt-6 space-y-3">
            @if (session('success'))
                <x-ui.alert variant="success" title="Saved" :dismissible="true">{{ session('success') }}</x-ui.alert>
            @endif
            @if (session('error'))
                <x-ui.alert variant="danger" title="Action Blocked" :dismissible="true">{{ session('error') }}</x-ui.alert>
            @endif
            @if ($errors->any())
                <x-ui.alert variant="danger" title="Please resolve the following">
                    @foreach ($errors->all() as $error) <div>&bull; {{ $error }}</div> @endforeach
                </x-ui.alert>
            @endif
        </div>

        <main class="p-4 sm:p-8 flex-1">
            @yield('content')
        </main>
    </div>

    <script>
        if (window.lucide) { lucide.createIcons(); }
    </script>
    @stack('scripts')
</body>
</html>
