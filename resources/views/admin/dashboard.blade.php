@extends('layouts.admin')

@section('title', 'Operations & Clinical Command Center')

@push('head')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@endpush

@section('content')
<div class="space-y-8">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-[#182B28]">Operations &amp; Clinical Command Center</h1>
            <p class="text-xs sm:text-sm text-[#53615D]">Live metrics scoped to your assigned clinical &amp; operational permissions.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('qr.scan')
                <x-ui.button :href="route('scanner.index')" variant="secondary" size="sm" icon="qr-code">QR Check-In Scanner</x-ui.button>
            @endcan
            @can('appointments.view')
                <x-ui.button :href="route('admin.appointments.index')" variant="primary" size="sm" icon="calendar">All Appointments</x-ui.button>
            @endcan
        </div>
    </div>

    <!-- Role-Scoped KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        @if($canViewAppointments)
        <x-ui.card padding="p-5">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#53615D]">Today's Queue</p>
                    <p class="mc-heading text-3xl font-extrabold text-[#182B28] mt-1.5">{{ $stats['today_queue'] }}</p>
                    <span class="text-xs text-[#A70000] font-semibold">{{ $stats['pending_count'] }} pending</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-[#F7F5F0] border border-[#E6E9E5] text-[#063833] flex items-center justify-center">
                    <i data-lucide="calendar" aria-hidden="true" class="w-4 h-4"></i>
                </div>
            </div>
        </x-ui.card>
        @endif

        @if($canViewCrm)
        <x-ui.card padding="p-5">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#53615D]">Open CRM Enquiries</p>
                    <p class="mc-heading text-3xl font-extrabold text-[#182B28] mt-1.5">{{ $stats['open_enquiries'] }}</p>
                    <a href="{{ route('admin.enquiries.index') }}" class="text-xs text-[#063833] font-semibold hover:underline">Open Inbox &rarr;</a>
                </div>
                <div class="w-9 h-9 rounded-xl bg-[#F7F5F0] border border-[#E6E9E5] text-[#8B6E36] flex items-center justify-center">
                    <i data-lucide="inbox" aria-hidden="true" class="w-4 h-4"></i>
                </div>
            </div>
        </x-ui.card>
        @endif

        @if($canViewIntl)
        <x-ui.card padding="p-5">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#53615D]">International Cases</p>
                    <p class="mc-heading text-3xl font-extrabold text-[#182B28] mt-1.5">{{ $stats['international_cases'] }}</p>
                    <span class="text-xs text-[#53615D] font-medium">{{ $stats['pending_quotations'] }} pending quotes</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-[#F7F5F0] border border-[#E6E9E5] text-[#063833] flex items-center justify-center">
                    <i data-lucide="globe" aria-hidden="true" class="w-4 h-4"></i>
                </div>
            </div>
        </x-ui.card>
        @endif

        @if($canViewCamps)
        <x-ui.card padding="p-5">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#53615D]">Active Medical Camps</p>
                    <p class="mc-heading text-3xl font-extrabold text-[#182B28] mt-1.5">{{ $stats['active_camps'] }}</p>
                    <span class="text-xs text-[#166534] font-semibold">{{ $stats['camp_registrations'] }} visitors</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-[#F7F5F0] border border-[#E6E9E5] text-[#063833] flex items-center justify-center">
                    <i data-lucide="tent" aria-hidden="true" class="w-4 h-4"></i>
                </div>
            </div>
        </x-ui.card>
        @endif

        <x-ui.card padding="p-5">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#53615D]">Published Catalog</p>
                    <p class="mc-heading text-3xl font-extrabold text-[#182B28] mt-1.5">{{ $stats['total_services'] }}</p>
                    <span class="text-xs text-[#53615D] font-medium">{{ $stats['total_specialists'] }} active specialists</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-[#F7F5F0] border border-[#E6E9E5] text-[#063833] flex items-center justify-center">
                    <i data-lucide="activity" aria-hidden="true" class="w-4 h-4"></i>
                </div>
            </div>
        </x-ui.card>
    </div>

    <!-- Real-DB Visual Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        @if($canViewAppointments)
        <x-ui.card class="lg:col-span-7">
            <x-slot:header>
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-[#182B28]">Appointments Distribution by Status</h2>
                    <x-ui.badge variant="ivory">Live Schedule</x-ui.badge>
                </div>
            </x-slot:header>
            <div class="h-56">
                <canvas id="adminStatusChart"></canvas>
            </div>
        </x-ui.card>
        @endif

        <x-ui.card class="{{ $canViewAppointments ? 'lg:col-span-5' : 'lg:col-span-12' }}">
            <x-slot:header>
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-[#182B28]">Treatments by Department</h2>
                    <x-ui.badge variant="gold">Published Catalog</x-ui.badge>
                </div>
            </x-slot:header>
            <div class="h-56">
                <canvas id="adminDeptChart"></canvas>
            </div>
        </x-ui.card>
    </div>

    <!-- Today's Operational Queue -->
    @if($canViewAppointments)
    <x-ui.card padding="p-6" class="space-y-5">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b border-[#E6E9E5] pb-4 gap-3">
            <div>
                <h2 class="text-lg font-bold text-[#182B28]">Today's Operational Queue</h2>
                <p class="text-xs text-[#53615D]">Live schedule for {{ now()->format('l, M d, Y') }}</p>
            </div>
            <x-ui.button :href="route('admin.appointments.index')" variant="secondary" size="sm">Manage Schedule</x-ui.button>
        </div>

        @if($todayAppointments->isNotEmpty())
        <x-ui.table :headers="['Time', 'Ref / MRN', 'Patient', 'Procedure', 'Specialist', 'Status']">
            @foreach($todayAppointments as $apt)
            @php
                $bTone = match($apt->status) {
                    'confirmed', 'completed', 'checked_in' => 'success',
                    'pending' => 'gold',
                    'cancelled', 'no_show' => 'red',
                    default => 'ivory',
                };
            @endphp
            <tr class="hover:bg-[#F7F5F0]/60 transition">
                <td class="py-3.5 px-4 font-bold text-[#182B28]">{{ date('g:i A', strtotime($apt->appointment_time_slot)) }}</td>
                <td class="py-3.5 px-4 font-mono text-xs">
                    <strong class="text-[#063833]">{{ $apt->reference_no }}</strong>
                    <div class="text-[#53615D]">{{ $apt->patient?->mrn }}</div>
                </td>
                <td class="py-3.5 px-4">
                    <div class="font-semibold text-[#182B28]">{{ $apt->displayPatientName() }}</div>
                    <div class="text-xs text-[#53615D]">{{ $apt->displayPatientPhone() }}</div>
                </td>
                <td class="py-3.5 px-4 text-xs font-medium text-[#182B28]">{{ $apt->service?->title ?? 'N/A' }}</td>
                <td class="py-3.5 px-4 text-xs">{{ $apt->specialist?->name ?? 'Next Available' }}</td>
                <td class="py-3.5 px-4"><x-ui.badge :variant="$bTone">{{ strtoupper(str_replace('_', ' ', $apt->status)) }}</x-ui.badge></td>
            </tr>
            @endforeach
        </x-ui.table>
        @else
            <x-ui.empty-state icon="calendar-check" title="No Appointments Scheduled Today" description="New online bookings and walk-ins for today will appear here automatically." />
        @endif
    </x-ui.card>
    @endif

    <!-- Recent Enquiries -->
    @if($canViewCrm && $recentInquiries->isNotEmpty())
    <x-ui.card padding="p-6" class="space-y-4">
        <div class="flex justify-between items-center border-b border-[#E6E9E5] pb-3">
            <h2 class="text-lg font-bold text-[#182B28]">Recent Patient Enquiries</h2>
            <a href="{{ route('admin.enquiries.index') }}" class="text-xs font-bold text-[#063833] hover:underline">Manage CRM &rarr;</a>
        </div>
        <div class="divide-y divide-[#E6E9E5] text-sm">
            @foreach($recentInquiries as $inq)
            <div class="py-3 flex flex-wrap justify-between items-center gap-2">
                <div>
                    <span class="font-mono text-xs font-bold text-[#063833]">{{ $inq->reference_no }}</span>
                    <strong class="ml-2 text-[#182B28]">{{ $inq->patient?->full_name ?? $inq->patient_name }}</strong>
                    <span class="text-xs text-[#53615D] ml-2">({{ strtoupper($inq->source_channel ?? 'website') }})</span>
                </div>
                <x-ui.badge variant="gold">{{ strtoupper($inq->status) }}</x-ui.badge>
            </div>
            @endforeach
        </div>
    </x-ui.card>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (!window.Chart) return;
        const statusEl = document.getElementById('adminStatusChart');
        if (statusEl) {
            const statusData = @js($statusBreakdown ?? []);
            const labels = Object.keys(statusData);
            new Chart(statusEl, {
                type: 'bar',
                data: {
                    labels: labels.length ? labels.map(s => s.replace('_', ' ').toUpperCase()) : ['NO DATA'],
                    datasets: [{
                        label: 'Appointments',
                        data: labels.length ? Object.values(statusData) : [0],
                        backgroundColor: '#063833',
                        borderRadius: 8,
                        maxBarThickness: 42
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
            });
        }

        const deptEl = document.getElementById('adminDeptChart');
        if (deptEl) {
            const deptData = @js($categoryBreakdown ?? []);
            new Chart(deptEl, {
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
        }
    });
</script>
@endpush
