@extends('design_preview.layout')

@section('title', 'Admin Portal Redesign Mockup | Maxcare Clinics')

@push('head')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@endpush

@section('content')
<div class="flex-1 flex bg-[#F7F5F0]" x-data="{ collapsed: false, mobileDrawer: false, activeRole: 'Super Administrator' }">

    <!-- Mobile Backdrop -->
    <div x-show="mobileDrawer" @click="mobileDrawer = false" x-cloak class="fixed inset-0 bg-[#182B28]/50 z-40 lg:hidden"></div>

    <!-- Collapsible Clinical Operations Sidebar (Distinct from Public Site) -->
    <aside
        :class="[
            collapsed ? 'lg:w-20' : 'lg:w-64',
            mobileDrawer ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
        ]"
        class="fixed lg:static inset-y-0 left-0 z-50 w-64 bg-[#063833] text-white/85 flex flex-col transition-all duration-200 border-r border-white/10 shrink-0"
    >
        <!-- Brand + Collapse Toggle -->
        <div class="h-16 px-4 border-b border-white/10 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 overflow-hidden">
                <div class="w-9 h-9 rounded-xl bg-white p-1 shrink-0 flex items-center justify-center">
                    <img src="{{ asset(\App\Models\ClinicSetting::getValue('site_logo', 'images/logo.png')) }}" alt="Maxcare Logo" class="h-full w-full object-contain">
                </div>
                <div x-show="!collapsed" class="overflow-hidden">
                    <span class="mc-heading font-extrabold text-sm text-white block leading-tight">MAXCARE</span>
                    <span class="text-[10px] text-[#C6A66B] font-semibold uppercase tracking-wider">Operations Desk</span>
                </div>
            </div>
            <button type="button" @click="collapsed = !collapsed" aria-label="Collapse sidebar" class="hidden lg:inline-flex p-1.5 rounded-lg hover:bg-white/10 text-white/70">
                <i data-lucide="panel-left-close" aria-hidden="true" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Role Preview Switcher (Demonstrates Role-Specific Menus) -->
        <div x-show="!collapsed" class="px-3 py-3 border-b border-white/10">
            <label for="role-sim" class="block text-[10px] uppercase tracking-wider text-white/50 font-semibold mb-1">Preview Role Menu</label>
            <select id="role-sim" x-model="activeRole" class="w-full bg-white/10 border border-white/15 text-white text-xs rounded-lg px-2.5 py-1.5">
                <option class="text-[#182B28]" value="Super Administrator">Super Administrator</option>
                <option class="text-[#182B28]" value="Doctor/Clinician">Doctor / Clinician</option>
                <option class="text-[#182B28]" value="Marketing Manager">Marketing Manager (No PHI)</option>
                <option class="text-[#182B28]" value="Camp Registration Staff">Camp Registration Staff</option>
            </select>
        </div>

        <!-- Navigation Groups -->
        <nav aria-label="Staff Portal Navigation" class="flex-1 px-2.5 py-4 space-y-1 text-xs font-medium overflow-y-auto">
            <a href="{{ route('design-preview.admin') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-white/15 text-white font-semibold">
                <i data-lucide="layout-dashboard" aria-hidden="true" class="w-4 h-4 text-[#C6A66B] shrink-0"></i>
                <span x-show="!collapsed">Dashboard</span>
            </a>

            <template x-if="['Super Administrator', 'Doctor/Clinician'].includes(activeRole)">
                <div class="space-y-1">
                    <a href="{{ route('admin.appointments.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/10 text-white/80">
                        <i data-lucide="calendar" aria-hidden="true" class="w-4 h-4 shrink-0"></i>
                        <span x-show="!collapsed">Local Appointments</span>
                    </a>
                    <a href="{{ route('admin.patients.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/10 text-white/80">
                        <i data-lucide="users" aria-hidden="true" class="w-4 h-4 shrink-0"></i>
                        <span x-show="!collapsed">Patients &amp; PHI Vault</span>
                    </a>
                    <a href="{{ route('admin.international.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/10 text-white/80">
                        <i data-lucide="globe" aria-hidden="true" class="w-4 h-4 shrink-0"></i>
                        <span x-show="!collapsed">International &amp; Quotes</span>
                    </a>
                </div>
            </template>

            <template x-if="['Super Administrator', 'Camp Registration Staff'].includes(activeRole)">
                <div class="space-y-1">
                    <a href="{{ route('admin.camps.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/10 text-white/80">
                        <i data-lucide="tent" aria-hidden="true" class="w-4 h-4 shrink-0"></i>
                        <span x-show="!collapsed">Medical Camps</span>
                    </a>
                    <a href="{{ route('scanner.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/10 text-white/80">
                        <i data-lucide="qr-code" aria-hidden="true" class="w-4 h-4 shrink-0"></i>
                        <span x-show="!collapsed">QR Check-In Scanner</span>
                    </a>
                </div>
            </template>

            <template x-if="['Super Administrator', 'Marketing Manager'].includes(activeRole)">
                <div class="space-y-1 pt-2 border-t border-white/10">
                    <a href="{{ route('admin.services.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/10 text-white/80">
                        <i data-lucide="activity" aria-hidden="true" class="w-4 h-4 shrink-0"></i>
                        <span x-show="!collapsed">Treatments CMS</span>
                    </a>
                    <a href="{{ route('admin.cms.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/10 text-white/80">
                        <i data-lucide="file-text" aria-hidden="true" class="w-4 h-4 shrink-0"></i>
                        <span x-show="!collapsed">Pages, Reviews &amp; SEO</span>
                    </a>
                    <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/10 text-white/80">
                        <i data-lucide="bar-chart-3" aria-hidden="true" class="w-4 h-4 shrink-0"></i>
                        <span x-show="!collapsed">Analytics (Non-PHI)</span>
                    </a>
                </div>
            </template>

            <template x-if="activeRole === 'Super Administrator'">
                <div class="space-y-1 pt-2 border-t border-white/10">
                    <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/10 text-white/80">
                        <i data-lucide="sliders" aria-hidden="true" class="w-4 h-4 shrink-0"></i>
                        <span x-show="!collapsed">Settings &amp; Hours</span>
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/10 text-white/80">
                        <i data-lucide="key-round" aria-hidden="true" class="w-4 h-4 shrink-0"></i>
                        <span x-show="!collapsed">Users &amp; 10-Role RBAC</span>
                    </a>
                    <a href="{{ route('admin.audit-logs.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/10 text-white/80">
                        <i data-lucide="scroll-text" aria-hidden="true" class="w-4 h-4 shrink-0"></i>
                        <span x-show="!collapsed">Immutable Audit Logs</span>
                    </a>
                </div>
            </template>
        </nav>
    </aside>

    <!-- Main Workspace -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Navigation Bar -->
        <header class="h-16 bg-white border-b border-[#E6E9E5] px-4 sm:px-8 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <button type="button" @click="mobileDrawer = true" aria-label="Open navigation" class="lg:hidden p-2 rounded-xl border border-[#E6E9E5] text-[#182B28]">
                    <i data-lucide="menu" aria-hidden="true" class="w-5 h-5"></i>
                </button>
                <x-ui.breadcrumb :items="[['label' => 'Operations', 'url' => route('design-preview.admin')], ['label' => 'Dashboard Overview']]" />
            </div>

            <div class="flex items-center gap-3">
                <x-ui.badge variant="ivory" class="hidden sm:inline-flex">
                    <span class="w-2 h-2 rounded-full bg-[#063833]"></span> Rawalpindi HQ
                </x-ui.badge>

                <x-ui.dropdown>
                    <x-slot:trigger>
                        <button type="button" class="flex items-center gap-2.5 px-3 py-1.5 rounded-xl border border-[#E6E9E5] hover:bg-[#F7F5F0] transition">
                            <span class="w-7 h-7 rounded-full bg-[#063833] text-white text-xs font-bold flex items-center justify-center">MA</span>
                            <span class="text-xs font-semibold text-[#182B28] hidden sm:inline" x-text="activeRole"></span>
                            <i data-lucide="chevron-down" aria-hidden="true" class="w-3.5 h-3.5 text-[#53615D]"></i>
                        </button>
                    </x-slot:trigger>
                    <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 hover:bg-[#F7F5F0]">Open Live Admin Desk</a>
                    <a href="{{ route('design-preview.homepage') }}" class="block px-4 py-2 hover:bg-[#F7F5F0]">View Public Mockup</a>
                </x-ui.dropdown>
            </div>
        </header>

        <!-- Main Content -->
        <main class="p-4 sm:p-8 space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-[#182B28]">Clinical Operations Overview</h1>
                    <p class="text-xs sm:text-sm text-[#53615D]">Live metrics connected to Maxcare Clinics MariaDB database.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button :href="route('scanner.index')" variant="secondary" size="sm" icon="qr-code">QR Check-In</x-ui.button>
                    <x-ui.button :href="route('admin.appointments.index')" variant="primary" size="sm" icon="plus">Walk-In Booking</x-ui.button>
                </div>
            </div>

            <!-- KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                @foreach([
                    ['Total Appointments', $kpis['appointments'], 'calendar', 'teal'],
                    ['Canonical Patients', $kpis['patients'], 'users', 'gold'],
                    ['Open CRM Enquiries', $kpis['enquiries'], 'inbox', 'red'],
                    ['International Cases', $kpis['international'], 'globe', 'teal'],
                    ['Active Medical Camps', $kpis['camps'], 'tent', 'success'],
                ] as [$label, $val, $icon, $tone])
                <x-ui.card padding="p-5">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#53615D]">{{ $label }}</p>
                            <p class="mc-heading text-3xl font-extrabold text-[#182B28] mt-1.5">{{ $val }}</p>
                        </div>
                        <div class="w-9 h-9 rounded-xl bg-[#F7F5F0] border border-[#E6E9E5] text-[#063833] flex items-center justify-center">
                            <i data-lucide="{{ $icon }}" aria-hidden="true" class="w-4 h-4"></i>
                        </div>
                    </div>
                </x-ui.card>
                @endforeach
            </div>

            <!-- Charts Row (Real DB Data) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <x-ui.card class="lg:col-span-7">
                    <x-slot:header>
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-bold text-[#182B28]">Appointments Distribution by Status</h2>
                            <x-ui.badge variant="ivory">Live DB</x-ui.badge>
                        </div>
                    </x-slot:header>
                    <div class="h-56">
                        <canvas id="statusChart"></canvas>
                    </div>
                </x-ui.card>

                <x-ui.card class="lg:col-span-5">
                    <x-slot:header>
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-bold text-[#182B28]">Treatments by Department</h2>
                            <x-ui.badge variant="gold">Catalog</x-ui.badge>
                        </div>
                    </x-slot:header>
                    <div class="h-56">
                        <canvas id="deptChart"></canvas>
                    </div>
                </x-ui.card>
            </div>

            <!-- Searchable & Filterable Data Table -->
            <div class="space-y-4">
                <x-ui.search-box
                    action="{{ route('design-preview.admin') }}"
                    label="Filter Live Appointments"
                    name="q"
                    :value="request('q', '')"
                    placeholder="Search reference no, patient name, or phone..."
                    :resetUrl="route('design-preview.admin')"
                >
                    <x-slot:filters>
                        <div class="sm:w-44 space-y-1.5">
                            <label for="adm-st" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">Status</label>
                            <select id="adm-st" name="status" class="mc-control">
                                <option value="">All Statuses</option>
                                @foreach(['pending', 'confirmed', 'checked_in', 'completed', 'cancelled'] as $st)
                                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </x-slot:filters>
                </x-ui.search-box>

                <x-ui.table :headers="['Ref / MRN', 'Patient', 'Treatment', 'Specialist', 'Schedule', 'Status', 'Actions']">
                    @forelse($appointments as $apt)
                    <tr class="hover:bg-[#F7F5F0]/60 transition">
                        <td class="py-3.5 px-5 font-mono text-xs">
                            <strong class="text-[#063833]">{{ $apt->reference_no }}</strong>
                            <div class="text-[#53615D]">{{ $apt->patient?->mrn }}</div>
                        </td>
                        <td class="py-3.5 px-5">
                            <div class="font-semibold text-[#182B28]">{{ $apt->displayPatientName() }}</div>
                            <div class="text-xs text-[#53615D]">{{ $apt->displayPatientPhone() }}</div>
                        </td>
                        <td class="py-3.5 px-5 text-xs font-medium text-[#182B28]">{{ $apt->service?->title ?? 'N/A' }}</td>
                        <td class="py-3.5 px-5 text-xs">{{ $apt->specialist?->name ?? 'Next Available' }}</td>
                        <td class="py-3.5 px-5 text-xs font-semibold text-[#182B28]">{{ $apt->appointment_date }} &bull; {{ $apt->appointment_time_slot }}</td>
                        <td class="py-3.5 px-5">
                            @php
                                $bTone = match($apt->status) {
                                    'confirmed', 'completed', 'checked_in' => 'success',
                                    'pending' => 'gold',
                                    'cancelled', 'no_show' => 'red',
                                    default => 'ivory',
                                };
                            @endphp
                            <x-ui.badge :variant="$bTone">{{ strtoupper(str_replace('_', ' ', $apt->status)) }}</x-ui.badge>
                        </td>
                        <td class="py-3.5 px-5">
                            <x-ui.button :href="route('admin.appointments.index')" variant="secondary" size="sm">Manage</x-ui.button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="p-6">
                            <x-ui.empty-state title="No Matching Appointments" description="Try clearing the search filter to view all live clinic bookings." />
                        </td>
                    </tr>
                    @endforelse
                </x-ui.table>
            </div>
        </main>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (!window.Chart) return;
        const statusData = @js($statusBreakdown);
        const deptData = @js($categoryBreakdown);

        new Chart(document.getElementById('statusChart'), {
            type: 'bar',
            data: {
                labels: Object.keys(statusData).length ? Object.keys(statusData).map(s => s.toUpperCase()) : ['CONFIRMED', 'PENDING'],
                datasets: [{
                    label: 'Appointments',
                    data: Object.keys(statusData).length ? Object.values(statusData) : [1, 1],
                    backgroundColor: '#063833',
                    borderRadius: 8,
                    maxBarThickness: 42
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });

        new Chart(document.getElementById('deptChart'), {
            type: 'doughnut',
            data: {
                labels: Object.keys(deptData),
                datasets: [{
                    data: Object.values(deptData),
                    backgroundColor: ['#063833', '#C6A66B', '#A70000', '#53615D'],
                    borderWidth: 0
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    });
</script>
@endpush
@endsection
