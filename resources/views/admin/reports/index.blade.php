@extends('layouts.admin')

@section('title', 'Reporting & Privacy-Safe Analytics')

@push('head')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@endpush

@section('content')
<div class="space-y-6">
    <x-ui.card padding="p-6" class="flex flex-wrap justify-between items-center gap-4">
        <div>
            <h1 class="text-xl font-extrabold text-[#182B28]">Executive, Camp, International &amp; Marketing Analytics</h1>
            <p class="text-xs text-[#53615D]">All charts &amp; exports below are strictly aggregated and anonymized (zero patient PHI exposed).</p>
        </div>
        @can('reports.export_anonymized')
            <x-ui.button :href="route('admin.reports.export')" variant="primary" size="sm" icon="download">Export Anonymized CSV</x-ui.button>
        @endcan
    </x-ui.card>

    <!-- Visual Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-ui.card>
            <x-slot:header>
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-[#182B28]">Appointments by Status</h2>
                    <x-ui.badge variant="ivory">Aggregated</x-ui.badge>
                </div>
            </x-slot:header>
            <div class="h-56"><canvas id="repStatusChart"></canvas></div>
        </x-ui.card>
        <x-ui.card>
            <x-slot:header>
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-[#182B28]">Enquiries by Acquisition Channel</h2>
                    <x-ui.badge variant="gold">Non-PHI Funnel</x-ui.badge>
                </div>
            </x-slot:header>
            <div class="h-56"><canvas id="repChannelChart"></canvas></div>
        </x-ui.card>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-xs">
        <x-ui.card padding="p-6" class="space-y-3">
            <h3 class="font-bold text-[#182B28] text-sm border-b border-[#E6E9E5] pb-2">Appointments Breakdown</h3>
            @forelse($appointmentsByStatus as $st => $cnt)
                <div class="flex justify-between py-1.5 border-b border-[#E6E9E5]/70"><span class="uppercase font-semibold">{{ str_replace('_', ' ', $st) }}</span><strong class="text-[#182B28]">{{ $cnt }}</strong></div>
            @empty
                <p class="text-[#53615D]">No appointment data yet.</p>
            @endforelse
        </x-ui.card>

        <x-ui.card padding="p-6" class="space-y-3">
            <h3 class="font-bold text-[#182B28] text-sm border-b border-[#E6E9E5] pb-2">Enquiries by Channel</h3>
            @forelse($enquiriesByChannel as $ch => $cnt)
                <div class="flex justify-between py-1.5 border-b border-[#E6E9E5]/70"><span class="uppercase font-semibold">{{ str_replace('_', ' ', $ch) }}</span><strong class="text-[#182B28]">{{ $cnt }}</strong></div>
            @empty
                <p class="text-[#53615D]">No enquiry channel data yet.</p>
            @endforelse
        </x-ui.card>

        <x-ui.card padding="p-6" class="space-y-3">
            <h3 class="font-bold text-[#182B28] text-sm border-b border-[#E6E9E5] pb-2">MAXCARE INTERNATIONAL Pipeline</h3>
            <div class="flex justify-between py-1.5 border-b border-[#E6E9E5]/70"><span>Quotations Issued</span><strong class="text-[#182B28]">{{ $quotationMetrics['total_issued'] }}</strong></div>
            <div class="flex justify-between py-1.5 border-b border-[#E6E9E5]/70"><span>Quotations Accepted</span><strong class="text-[#166534]">{{ $quotationMetrics['accepted'] }}</strong></div>
            <div class="flex justify-between py-1.5 border-b border-[#E6E9E5]/70"><span>Active USD Pipeline</span><strong class="text-[#063833]">USD {{ number_format($quotationMetrics['pipeline_value_usd'], 2) }}</strong></div>
        </x-ui.card>
    </div>

    <x-ui.card padding="p-6" class="space-y-4">
        <h2 class="font-bold text-[#182B28] text-sm border-b border-[#E6E9E5] pb-2">Medical &amp; Dental Camp Attendance &amp; Referral Conversion</h2>
        <x-ui.table :headers="['Camp', 'Registered', 'QR Checked In', 'Clinic Referrals']">
            @forelse($campMetrics as $cm)
            <tr class="hover:bg-[#F7F5F0]/60 transition">
                <td class="py-3 px-4 font-semibold text-[#182B28]">{{ $cm->title }}</td>
                <td class="py-3 px-4">{{ $cm->registrations_count }}</td>
                <td class="py-3 px-4 text-[#166534] font-bold">{{ $cm->checked_in_count }}</td>
                <td class="py-3 px-4 text-[#063833] font-bold">{{ $cm->referred_count }}</td>
            </tr>
            @empty
            <tr><td colspan="4" class="p-6"><x-ui.empty-state icon="bar-chart-3" title="No Camp Metrics Yet" description="Camp registration and check-in metrics will appear automatically." /></td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (!window.Chart) return;
        const stData = @js($appointmentsByStatus ?? []);
        new Chart(document.getElementById('repStatusChart'), {
            type: 'bar',
            data: {
                labels: Object.keys(stData).length ? Object.keys(stData).map(s => s.replace('_', ' ').toUpperCase()) : ['NO DATA'],
                datasets: [{ label: 'Appointments', data: Object.keys(stData).length ? Object.values(stData) : [0], backgroundColor: '#063833', borderRadius: 8, maxBarThickness: 40 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });

        const chData = @js($enquiriesByChannel ?? []);
        new Chart(document.getElementById('repChannelChart'), {
            type: 'doughnut',
            data: {
                labels: Object.keys(chData).length ? Object.keys(chData).map(s => s.replace('_', ' ').toUpperCase()) : ['NO DATA'],
                datasets: [{ data: Object.keys(chData).length ? Object.values(chData) : [1], backgroundColor: ['#063833', '#C6A66B', '#A70000', '#53615D', '#128C7E'], borderWidth: 0 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    });
</script>
@endpush
