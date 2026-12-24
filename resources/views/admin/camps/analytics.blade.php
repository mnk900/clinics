@extends('layouts.admin')

@section('title', 'Medical & Dental Camp Analytics (Module H)')

@section('content')
<div class="space-y-6">
    <x-ui.card padding="p-6" class="flex flex-wrap justify-between items-center gap-4">
        <div>
            <h1 class="text-xl font-extrabold text-[#182B28]">Camp-Wise &amp; Consolidated Analytics</h1>
            <p class="text-xs text-[#53615D]">Live attendance rates, QR vs walk-in split, specialty, city, doctor, and follow-up distribution.</p>
        </div>
        <div class="flex flex-wrap gap-2 items-center">
            <form action="{{ route('admin.camps.analytics') }}" method="GET" class="flex gap-2">
                <select name="camp_id" onchange="this.form.submit()" class="mc-control py-1.5 text-xs">
                    <option value="">All Camps (Consolidated)</option>
                    @foreach($campBreakdown as $c)
                        <option value="{{ $c->id }}" {{ (string) $campId === (string) $c->id ? 'selected' : '' }}>{{ $c->code }} — {{ $c->title }}</option>
                    @endforeach
                </select>
            </form>
            <x-ui.button :href="route('admin.camps.export', ['camp_id' => $campId, 'format' => 'csv'])" variant="secondary" size="sm" icon="download">CSV</x-ui.button>
            <x-ui.button :href="route('admin.camps.export', ['camp_id' => $campId, 'format' => 'excel'])" variant="primary" size="sm" icon="file-spreadsheet">Excel (.xls)</x-ui.button>
        </div>
    </x-ui.card>

    <!-- 6 Consolidated KPIs -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        @foreach([
            ['Total Regs', $kpis['totalRegistrations']],
            ['QR Regs', $kpis['qrRegistrations']],
            ['Walk-In Regs', $kpis['walkInRegistrations']],
            ['Checked In', $kpis['totalCheckedIn']],
            ['Pending', $kpis['pendingVisitors']],
            ['Attendance %', $kpis['attendanceRate'] . '%'],
        ] as [$lbl, $val])
        <x-ui.card padding="p-4">
            <p class="text-[11px] font-semibold uppercase text-[#53615D]">{{ $lbl }}</p>
            <p class="mc-heading text-2xl font-extrabold text-[#063833] mt-1">{{ $val }}</p>
        </x-ui.card>
        @endforeach
    </div>

    <!-- 4 Distribution Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 text-xs">
        <x-ui.card padding="p-5" class="space-y-2.5">
            <h2 class="font-bold text-[#182B28] text-sm border-b border-[#E6E9E5] pb-2">Specialty-Wise</h2>
            @forelse($specialtyDistribution as $k => $v)
                <div class="flex justify-between py-1 border-b border-[#E6E9E5]/60"><span>{{ $k }}</span><strong class="text-[#182B28]">{{ $v }}</strong></div>
            @empty <p class="text-[#53615D]">No data yet.</p> @endforelse
        </x-ui.card>

        <x-ui.card padding="p-5" class="space-y-2.5">
            <h2 class="font-bold text-[#182B28] text-sm border-b border-[#E6E9E5] pb-2">City-Wise</h2>
            @forelse($cityDistribution as $k => $v)
                <div class="flex justify-between py-1 border-b border-[#E6E9E5]/60"><span>{{ $k }}</span><strong class="text-[#182B28]">{{ $v }}</strong></div>
            @empty <p class="text-[#53615D]">No data yet.</p> @endforelse
        </x-ui.card>

        <x-ui.card padding="p-5" class="space-y-2.5">
            <h2 class="font-bold text-[#182B28] text-sm border-b border-[#E6E9E5] pb-2">Doctor-Wise Consults</h2>
            @forelse($doctorConsultations as $k => $v)
                <div class="flex justify-between py-1 border-b border-[#E6E9E5]/60"><span>{{ $k }}</span><strong class="text-[#182B28]">{{ $v }}</strong></div>
            @empty <p class="text-[#53615D]">No consultations yet.</p> @endforelse
        </x-ui.card>

        <x-ui.card padding="p-5" class="space-y-2.5">
            <h2 class="font-bold text-[#182B28] text-sm border-b border-[#E6E9E5] pb-2">Follow-Up Statistics</h2>
            @forelse($followUpStats as $k => $v)
                <div class="flex justify-between py-1 border-b border-[#E6E9E5]/60"><span>{{ \App\Models\CampRegistration::FOLLOW_UP_OUTCOMES[$k] ?? $k }}</span><strong class="text-[#182B28]">{{ $v }}</strong></div>
            @empty <p class="text-[#53615D]">No outcomes yet.</p> @endforelse
        </x-ui.card>
    </div>

    <!-- Camp-by-Camp Breakdown Table -->
    <x-ui.table :headers="['Camp', 'City', 'Total Regs', 'QR', 'Walk-In', 'Checked In', 'Attendance Rate', 'Referrals']">
        @foreach($campBreakdown as $cb)
        @php $rate = $cb->registrations_count > 0 ? round(($cb->checked_in_count / $cb->registrations_count) * 100, 1) : 0; @endphp
        <tr class="hover:bg-[#F7F5F0]/60 transition text-xs">
            <td class="py-3.5 px-4 font-bold text-[#182B28]">{{ $cb->title }} <span class="font-mono text-[#063833]">({{ $cb->code }})</span></td>
            <td class="py-3.5 px-4">{{ $cb->city }}</td>
            <td class="py-3.5 px-4 font-bold">{{ $cb->registrations_count }}</td>
            <td class="py-3.5 px-4 text-[#063833] font-semibold">{{ $cb->qr_count }}</td>
            <td class="py-3.5 px-4 text-[#8B6E36] font-semibold">{{ $cb->walkin_count }}</td>
            <td class="py-3.5 px-4 text-[#166534] font-bold">{{ $cb->checked_in_count }}</td>
            <td class="py-3.5 px-4 font-bold">{{ $rate }}%</td>
            <td class="py-3.5 px-4 font-bold text-[#063833]">{{ $cb->referred_count }}</td>
        </tr>
        @endforeach
    </x-ui.table>
</div>
@endsection
