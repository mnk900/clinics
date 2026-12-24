@extends('layouts.admin')

@section('title', match($roleMode) {
    'doctor' => 'Clinician Clinical Workspace',
    'camp_operator' => 'Camp Registration Operator Desk',
    'marketing' => 'Marketing & Campaign Analytics (Non-PHI)',
    default => 'Unified Operations & Clinical Command Center',
})

@push('head')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@endpush

@section('content')
<div class="space-y-6">

    <!-- Header & Real Backend Filter Bar -->
    <x-ui.card padding="p-5" class="space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <x-ui.badge variant="gold">{{ Auth::user()->getRoleNames()->first() ?? 'Staff' }}</x-ui.badge>
                    <x-ui.badge variant="ivory">Real-Time DB Metrics</x-ui.badge>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#182B28] mt-1">
                    @if($roleMode === 'doctor')
                        Assigned Clinical Workspace
                    @elseif($roleMode === 'camp_operator')
                        Camp Check-In &amp; Registration Operations
                    @elseif($roleMode === 'marketing')
                        Campaign &amp; Content Performance (Non-Clinical)
                    @else
                        MAXCARE Unified Operations Dashboard
                    @endif
                </h1>
            </div>

            <!-- Real Backend Filters -->
            <form action="{{ route('admin.dashboard') }}" method="GET" class="flex flex-wrap items-center gap-2 text-xs">
                <select name="range" onchange="this.form.submit()" aria-label="Date Range" class="mc-control py-2 text-xs w-36">
                    <option value="all" {{ $range === 'all' ? 'selected' : '' }}>All Time</option>
                    <option value="7d" {{ $range === '7d' ? 'selected' : '' }}>Last 7 Days</option>
                    <option value="30d" {{ $range === '30d' ? 'selected' : '' }}>Last 30 Days</option>
                    <option value="90d" {{ $range === '90d' ? 'selected' : '' }}>Last 90 Days</option>
                </select>
                @if($filterCamps->isNotEmpty())
                <select name="camp_id" onchange="this.form.submit()" aria-label="Filter by Camp" class="mc-control py-2 text-xs w-44">
                    <option value="">All Camps</option>
                    @foreach($filterCamps as $fc)
                        <option value="{{ $fc->id }}" {{ (string) $campFilter === (string) $fc->id ? 'selected' : '' }}>{{ $fc->code }} — {{ $fc->title }}</option>
                    @endforeach
                </select>
                @endif
                @if($filterSpecialists->isNotEmpty())
                <select name="specialist_id" onchange="this.form.submit()" aria-label="Filter by Specialist" class="mc-control py-2 text-xs w-44">
                    <option value="">All Clinicians</option>
                    @foreach($filterSpecialists as $fs)
                        <option value="{{ $fs->id }}" {{ (string) $specialistFilter === (string) $fs->id ? 'selected' : '' }}>{{ $fs->name }}</option>
                    @endforeach
                </select>
                @endif
                @if($range !== 'all' || $campFilter || $specialistFilter)
                    <x-ui.button :href="route('admin.dashboard')" variant="secondary" size="sm">Reset</x-ui.button>
                @endif
            </form>
        </div>
    </x-ui.card>

    <!-- ROLE-SPECIFIC KPI GRID (100% Real DB Queries) -->
    @if($roleMode === 'marketing')
        <!-- Marketing Manager: Strictly Non-Clinical Campaign KPIs (Zero PHI) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            @foreach([
                ['Total Enquiries', $stats['total_enquiries'], 'inbox'],
                ['New Enquiries', $stats['new_enquiries'], 'sparkles'],
                ['Camp Registrations', $stats['camp_registrations'], 'tent'],
                ['Camp Attendance', $stats['camp_attendance'] . ' (' . $stats['camp_attendance_rate'] . '%)', 'check-circle'],
                ['Published Treatments', $stats['published_services'], 'activity'],
                ['Published Reviews', $stats['published_testimonials'], 'message-square-quote'],
            ] as [$lbl, $val, $ic])
            <x-ui.card padding="p-4">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[11px] font-semibold uppercase text-[#53615D]">{{ $lbl }}</p>
                        <p class="mc-heading text-2xl font-extrabold text-[#182B28] mt-1">{{ $val }}</p>
                    </div>
                    <i data-lucide="{{ $ic }}" aria-hidden="true" class="w-4 h-4 text-[#063833]"></i>
                </div>
            </x-ui.card>
            @endforeach
        </div>

    @elseif($roleMode === 'camp_operator')
        <!-- Camp Registration Operator: Strictly Assigned Camp Operations -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            @foreach([
                ['Assigned Active Camps', $stats['active_camps'], 'tent'],
                ['Camp Registrations', $stats['camp_registrations'], 'users'],
                ['Camp Attendance', $stats['camp_attendance'], 'check-circle'],
                ['Attendance Rate', $stats['camp_attendance_rate'] . '%', 'percent'],
            ] as [$lbl, $val, $ic])
            <x-ui.card padding="p-5">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[11px] font-semibold uppercase text-[#53615D]">{{ $lbl }}</p>
                        <p class="mc-heading text-3xl font-extrabold text-[#063833] mt-1">{{ $val }}</p>
                    </div>
                    <i data-lucide="{{ $ic }}" aria-hidden="true" class="w-5 h-5 text-[#C6A66B]"></i>
                </div>
            </x-ui.card>
            @endforeach
        </div>
        <div class="flex flex-wrap gap-3">
            <x-ui.button :href="route('scanner.index')" variant="primary" size="lg" icon="qr-code">Launch QR Check-In &amp; Walk-In Desk</x-ui.button>
            <x-ui.button :href="route('admin.camps.visitors')" variant="secondary" size="lg" icon="clipboard-list">View Camp Registrations</x-ui.button>
        </div>

    @elseif($roleMode === 'doctor')
        <!-- Doctor / Clinician: Strictly Assigned Clinical Work -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            @foreach([
                ["Today's Appointments", $stats['today_appointments'], 'calendar'],
                ['Confirmed Apts', $stats['confirmed_appointments'], 'calendar-check'],
                ['Assigned Intl Cases', $stats['international_enquiries'], 'globe'],
                ['Quotes To Verify', $stats['pending_quotations'], 'file-check'],
                ['Clinical Enquiries', $stats['pending_enquiries'], 'inbox'],
                ['Follow-Ups Due', $stats['followups_due'], 'clock'],
            ] as [$lbl, $val, $ic])
            <x-ui.card padding="p-4">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[11px] font-semibold uppercase text-[#53615D]">{{ $lbl }}</p>
                        <p class="mc-heading text-2xl font-extrabold text-[#063833] mt-1">{{ $val }}</p>
                    </div>
                    <i data-lucide="{{ $ic }}" aria-hidden="true" class="w-4 h-4 text-[#C6A66B]"></i>
                </div>
            </x-ui.card>
            @endforeach
        </div>

    @else
        <!-- Main Unified Dashboard: All 10 Numeric Metrics + Recent Activities below -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
            @if($canViewCrm)
            <x-ui.card padding="p-4"><p class="text-[11px] font-semibold uppercase text-[#53615D]">Total Patient Enquiries</p><p class="mc-heading text-2xl font-extrabold text-[#182B28] mt-1">{{ $stats['total_enquiries'] }}</p></x-ui.card>
            <x-ui.card padding="p-4"><p class="text-[11px] font-semibold uppercase text-[#53615D]">New Enquiries</p><p class="mc-heading text-2xl font-extrabold text-[#A70000] mt-1">{{ $stats['new_enquiries'] }}</p></x-ui.card>
            <x-ui.card padding="p-4"><p class="text-[11px] font-semibold uppercase text-[#53615D]">Pending Enquiries</p><p class="mc-heading text-2xl font-extrabold text-[#8B6E36] mt-1">{{ $stats['pending_enquiries'] }}</p></x-ui.card>
            @endif

            @if($canViewAppointments)
            <x-ui.card padding="p-4"><p class="text-[11px] font-semibold uppercase text-[#53615D]">Appointments Requested</p><p class="mc-heading text-2xl font-extrabold text-[#8B6E36] mt-1">{{ $stats['appointments_requested'] }}</p></x-ui.card>
            <x-ui.card padding="p-4"><p class="text-[11px] font-semibold uppercase text-[#53615D]">Confirmed Appointments</p><p class="mc-heading text-2xl font-extrabold text-[#166534] mt-1">{{ $stats['confirmed_appointments'] }}</p></x-ui.card>
            <x-ui.card padding="p-4"><p class="text-[11px] font-semibold uppercase text-[#53615D]">Today's Appointments</p><p class="mc-heading text-2xl font-extrabold text-[#063833] mt-1">{{ $stats['today_appointments'] }}</p></x-ui.card>
            @endif

            @if($canViewIntl)
            <x-ui.card padding="p-4"><p class="text-[11px] font-semibold uppercase text-[#53615D]">International Enquiries</p><p class="mc-heading text-2xl font-extrabold text-[#063833] mt-1">{{ $stats['international_enquiries'] }}</p></x-ui.card>
            @endif

            @if($canViewCamps)
            <x-ui.card padding="p-4"><p class="text-[11px] font-semibold uppercase text-[#53615D]">Medical Camp Registrations</p><p class="mc-heading text-2xl font-extrabold text-[#182B28] mt-1">{{ $stats['camp_registrations'] }}</p></x-ui.card>
            <x-ui.card padding="p-4"><p class="text-[11px] font-semibold uppercase text-[#53615D]">Camp Attendance</p><p class="mc-heading text-2xl font-extrabold text-[#166534] mt-1">{{ $stats['camp_attendance'] }} <span class="text-xs font-semibold text-[#53615D]">({{ $stats['camp_attendance_rate'] }}%)</span></p></x-ui.card>
            @endif

            <x-ui.card padding="p-4"><p class="text-[11px] font-semibold uppercase text-[#53615D]">Follow-Ups Due</p><p class="mc-heading text-2xl font-extrabold text-[#A70000] mt-1">{{ $stats['followups_due'] }}</p></x-ui.card>
        </div>
    @endif

    <!-- Real DB Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        @if($canViewAppointments)
        <x-ui.card class="lg:col-span-6">
            <x-slot:header>
                <div class="flex justify-between items-center"><h2 class="text-sm font-bold text-[#182B28]">Appointments by Status</h2><x-ui.badge variant="ivory">Live DB</x-ui.badge></div>
            </x-slot:header>
            <div class="h-56"><canvas id="dashAptChart"></canvas></div>
        </x-ui.card>
        @endif

        @if($canViewCrm || $roleMode === 'marketing')
        <x-ui.card class="{{ $canViewAppointments ? 'lg:col-span-6' : 'lg:col-span-6' }}">
            <x-slot:header>
                <div class="flex justify-between items-center"><h2 class="text-sm font-bold text-[#182B28]">Enquiries by Channel</h2><x-ui.badge variant="gold">Non-PHI Funnel</x-ui.badge></div>
            </x-slot:header>
            <div class="h-56"><canvas id="dashEnqChart"></canvas></div>
        </x-ui.card>
        @endif

        @if($roleMode === 'marketing' || $roleMode === 'camp_operator')
        <x-ui.card class="lg:col-span-6">
            <x-slot:header>
                <div class="flex justify-between items-center"><h2 class="text-sm font-bold text-[#182B28]">Camp Registrations by City</h2><x-ui.badge variant="teal">Outreach</x-ui.badge></div>
            </x-slot:header>
            <div class="h-56"><canvas id="dashCityChart"></canvas></div>
        </x-ui.card>
        @endif
    </div>

    <!-- Role-Scoped Operational Queues -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        @if($canViewAppointments)
        <x-ui.card class="lg:col-span-7 space-y-4" padding="p-6">
            <div class="flex justify-between items-center border-b border-[#E6E9E5] pb-3">
                <h2 class="text-base font-bold text-[#182B28]">Today's Appointments ({{ $todayAppointments->count() }})</h2>
                <x-ui.button :href="route('admin.appointments.index')" variant="secondary" size="sm">View All</x-ui.button>
            </div>
            @if($todayAppointments->isNotEmpty())
            <x-ui.table :headers="['Time', 'Ref', 'Patient', 'Treatment', 'Status']">
                @foreach($todayAppointments as $apt)
                <tr class="text-xs hover:bg-[#F7F5F0]/60">
                    <td class="py-3 px-3 font-bold">{{ date('g:i A', strtotime($apt->appointment_time_slot)) }}</td>
                    <td class="py-3 px-3 font-mono text-[#063833] font-bold">{{ $apt->reference_no }}</td>
                    <td class="py-3 px-3 font-semibold text-[#182B28]">{{ $apt->displayPatientName() }}</td>
                    <td class="py-3 px-3">{{ $apt->service?->title ?? 'N/A' }}</td>
                    <td class="py-3 px-3"><x-ui.badge variant="ivory">{{ strtoupper($apt->status) }}</x-ui.badge></td>
                </tr>
                @endforeach
            </x-ui.table>
            @else
                <x-ui.empty-state icon="calendar-check" title="No Appointments Scheduled Today" description="Confirmed and pending bookings for today appear here automatically." />
            @endif
        </x-ui.card>
        @endif

        @if($canViewCamps && $assignedCamps->isNotEmpty())
        <x-ui.card class="{{ $canViewAppointments ? 'lg:col-span-5' : 'lg:col-span-7' }} space-y-4" padding="p-6">
            <div class="flex justify-between items-center border-b border-[#E6E9E5] pb-3">
                <h2 class="text-base font-bold text-[#182B28]">Active Medical &amp; Dental Camps</h2>
                <x-ui.button :href="route('admin.camps.visitors')" variant="secondary" size="sm">Visitors</x-ui.button>
            </div>
            <div class="space-y-2.5 text-xs">
                @foreach($assignedCamps as $ac)
                <div class="p-3.5 rounded-xl bg-[#F7F5F0] border border-[#E6E9E5] flex justify-between items-center gap-3">
                    <div>
                        <strong class="text-[#182B28] block">{{ $ac->title }}</strong>
                        <span class="text-[#53615D]">{{ $ac->city }} &bull; Regs: {{ $ac->registrations_count }} &bull; Checked In: {{ $ac->checked_in_count }}</span>
                    </div>
                    <x-ui.badge variant="teal">{{ $ac->statusLabel() }}</x-ui.badge>
                </div>
                @endforeach
            </div>
        </x-ui.card>
        @endif

        @if($canViewCrm && $recentInquiries->isNotEmpty())
        <x-ui.card class="lg:col-span-6 space-y-4" padding="p-6">
            <div class="flex justify-between items-center border-b border-[#E6E9E5] pb-3">
                <h2 class="text-base font-bold text-[#182B28]">Recent Patient Enquiries</h2>
                <a href="{{ route('admin.enquiries.index') }}" class="text-xs font-bold text-[#063833] hover:underline">Open Enquiry CRM &rarr;</a>
            </div>
            <div class="divide-y divide-[#E6E9E5] text-xs">
                @foreach($recentInquiries as $inq)
                <div class="py-3 flex justify-between items-center gap-2">
                    <div>
                        <a href="{{ route('admin.enquiries.show', $inq) }}" class="font-mono font-bold text-[#063833] hover:underline">{{ $inq->reference_no ?? 'ENQ-'.$inq->id }}</a>
                        <strong class="ml-1.5 text-[#182B28]">{{ $inq->patient?->full_name ?? $inq->patient_name }}</strong>
                        <div class="text-[#53615D]">{{ strtoupper($inq->source_channel ?? 'website') }} &bull; Coord: {{ $inq->assignee?->name ?? 'Unassigned' }}</div>
                    </div>
                    <x-ui.badge variant="gold">{{ strtoupper(str_replace('_', ' ', $inq->status)) }}</x-ui.badge>
                </div>
                @endforeach
            </div>
        </x-ui.card>
        @endif

        @if($canViewIntl && $assignedInternationalCases->isNotEmpty())
        <x-ui.card class="lg:col-span-6 space-y-4" padding="p-6">
            <div class="flex justify-between items-center border-b border-[#E6E9E5] pb-3">
                <h2 class="text-base font-bold text-[#182B28]">Active International Cases</h2>
                <a href="{{ route('admin.international.index') }}" class="text-xs font-bold text-[#063833] hover:underline">All Cases &rarr;</a>
            </div>
            <div class="divide-y divide-[#E6E9E5] text-xs">
                @foreach($assignedInternationalCases as $ic)
                <div class="py-3 flex justify-between items-center gap-2">
                    <div>
                        <a href="{{ route('admin.international.show', $ic) }}" class="font-mono font-bold text-[#063833] hover:underline">{{ $ic->case_no }}</a>
                        <strong class="ml-1.5 text-[#182B28]">{{ $ic->patient?->full_name }}</strong>
                        <span class="text-[#53615D] ml-1">({{ $ic->origin_country_code }})</span>
                    </div>
                    <x-ui.badge variant="teal">{{ $ic->statusLabel() }}</x-ui.badge>
                </div>
                @endforeach
            </div>
        </x-ui.card>
        @endif
    </div>

    <!-- 11. Recent Activities Feed (Role-Filtered Audit Trail) -->
    <x-ui.card padding="p-6" class="space-y-4">
        <div class="flex justify-between items-center border-b border-[#E6E9E5] pb-3">
            <h2 class="text-base font-bold text-[#182B28]">Recent Platform Activities</h2>
            @can('audit_logs.view')
                <a href="{{ route('admin.audit-logs.index') }}" class="text-xs font-bold text-[#063833] hover:underline">Full Audit Trail &rarr;</a>
            @endcan
        </div>
        <div class="divide-y divide-[#E6E9E5] text-xs">
            @forelse($recentActivities as $act)
            <div class="py-2.5 flex flex-wrap justify-between items-center gap-2">
                <div class="flex items-center gap-2">
                    <x-ui.badge variant="ivory">{{ $act->action }}</x-ui.badge>
                    <span class="font-semibold text-[#182B28]">{{ $act->actor?->name ?? 'System / Public Portal' }}</span>
                    @if($act->subject_type)
                        <span class="font-mono text-[#53615D]">{{ class_basename($act->subject_type) }}#{{ $act->subject_id }}</span>
                    @endif
                </div>
                <span class="text-[#53615D]">{{ $act->created_at?->diffForHumans() }}</span>
            </div>
            @empty
            <p class="py-4 text-[#53615D]">No recent activities recorded in this timeframe.</p>
            @endforelse
        </div>
    </x-ui.card>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (!window.Chart) return;
        const makeBar = (elId, obj, label) => {
            const el = document.getElementById(elId);
            if (!el) return;
            const keys = Object.keys(obj);
            new Chart(el, {
                type: 'bar',
                data: {
                    labels: keys.length ? keys.map(k => k.replace(/_/g, ' ').toUpperCase()) : ['NO DATA'],
                    datasets: [{ label, data: keys.length ? Object.values(obj) : [0], backgroundColor: '#063833', borderRadius: 8, maxBarThickness: 40 }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
            });
        };

        makeBar('dashAptChart', @js($statusBreakdown), 'Appointments');
        makeBar('dashCityChart', @js($campCityStats), 'Camp Registrations');

        const enqEl = document.getElementById('dashEnqChart');
        if (enqEl) {
            const enqObj = @js($enquiryChannels);
            const keys = Object.keys(enqObj);
            new Chart(enqEl, {
                type: 'doughnut',
                data: {
                    labels: keys.length ? keys.map(k => k.replace(/_/g, ' ').toUpperCase()) : ['NO DATA'],
                    datasets: [{ data: keys.length ? Object.values(enqObj) : [1], backgroundColor: ['#063833', '#C6A66B', '#A70000', '#128C7E', '#53615D'], borderWidth: 0 }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
            });
        }
    });
</script>
@endpush
