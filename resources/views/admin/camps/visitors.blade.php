@extends('layouts.admin')

@section('title', 'Camp Visitor Management (Module F)')

@section('content')
<div class="space-y-6">
    <x-ui.card padding="p-6" class="space-y-4">
        <div class="flex flex-wrap justify-between items-center gap-3 border-b border-[#E6E9E5] pb-3">
            <div>
                <h1 class="text-lg font-extrabold text-[#182B28]">Consolidated Camp Visitor Directory</h1>
                <p class="text-xs text-[#53615D]">Filter across camp, city, registration date, specialty, doctor, attendance, source, and follow-up status.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button :href="route('admin.camps.export', array_merge(request()->query(), ['format' => 'csv']))" variant="secondary" size="sm" icon="download">Export CSV</x-ui.button>
                <x-ui.button :href="route('admin.camps.export', array_merge(request()->query(), ['format' => 'excel']))" variant="primary" size="sm" icon="file-spreadsheet">Export Excel (.xls)</x-ui.button>
            </div>
        </div>

        <form action="{{ route('admin.camps.visitors') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search Reg No, Name, Mobile, MRN..." class="mc-control text-xs">
            <select name="camp_id" class="mc-control text-xs">
                <option value="">All Camps</option>
                @foreach($camps as $c)
                    <option value="{{ $c->id }}" {{ request('camp_id') == $c->id ? 'selected' : '' }}>{{ $c->code }} — {{ $c->title }}</option>
                @endforeach
            </select>
            <select name="city" class="mc-control text-xs">
                <option value="">All Cities</option>
                @foreach($cities as $ct)
                    <option value="{{ $ct }}" {{ request('city') === $ct ? 'selected' : '' }}>{{ $ct }}</option>
                @endforeach
            </select>
            <input type="date" name="date" value="{{ request('date') }}" class="mc-control text-xs">
            <select name="service_category_id" class="mc-control text-xs">
                <option value="">All Specialties</option>
                @foreach($specialties as $sp)
                    <option value="{{ $sp->id }}" {{ request('service_category_id') == $sp->id ? 'selected' : '' }}>{{ $sp->title }}</option>
                @endforeach
            </select>
            <select name="specialist_id" class="mc-control text-xs">
                <option value="">All Doctors</option>
                @foreach($doctors as $d)
                    <option value="{{ $d->id }}" {{ request('specialist_id') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                @endforeach
            </select>
            <select name="status" class="mc-control text-xs">
                <option value="">All Attendance</option>
                @foreach(['registered', 'checked_in', 'screened', 'referred', 'cancelled'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ strtoupper(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
            <select name="registration_source" class="mc-control text-xs">
                <option value="">All Sources</option>
                <option value="qr_self" {{ request('registration_source') === 'qr_self' ? 'selected' : '' }}>QR Registration</option>
                <option value="web_pre_reg" {{ request('registration_source') === 'web_pre_reg' ? 'selected' : '' }}>Web Pre-Reg</option>
                <option value="walk_in_staff" {{ request('registration_source') === 'walk_in_staff' ? 'selected' : '' }}>Walk-In Visitor</option>
            </select>
            <select name="follow_up_status" class="mc-control text-xs">
                <option value="">All Follow-Up Outcomes</option>
                @foreach(\App\Models\CampRegistration::FOLLOW_UP_OUTCOMES as $fk => $fl)
                    <option value="{{ $fk }}" {{ request('follow_up_status') === $fk ? 'selected' : '' }}>{{ $fl }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <x-ui.button type="submit" variant="primary" size="sm" class="w-full" icon="filter">Apply</x-ui.button>
                <x-ui.button :href="route('admin.camps.visitors')" variant="secondary" size="sm">Reset</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <div class="space-y-4">
        <x-ui.table :headers="['Reg No', 'Visitor', 'Camp / City', 'Specialty / Source', 'Attendance', 'Follow-Up Outcome', 'Action']">
            @forelse($registrations as $r)
            <tr class="hover:bg-[#F7F5F0]/60 transition text-xs">
                <td class="py-3.5 px-4 font-mono font-bold text-[#063833]">{{ $r->registration_no }}</td>
                <td class="py-3.5 px-4">
                    <strong class="text-[#182B28]">{{ $r->patient?->full_name }}</strong>
                    <div class="text-[#53615D]">{{ $r->patient?->phone_e164 }} &bull; {{ $r->patient?->mrn }}</div>
                </td>
                <td class="py-3.5 px-4">
                    <strong class="text-[#182B28]">{{ $r->camp?->title }}</strong>
                    <div class="text-[#53615D]">{{ $r->camp?->city }}</div>
                </td>
                <td class="py-3.5 px-4">
                    <div>{{ $r->serviceCategory?->title ?? 'General' }}</div>
                    <x-ui.badge variant="ivory">{{ strtoupper(str_replace('_', ' ', $r->registration_source)) }}</x-ui.badge>
                </td>
                <td class="py-3.5 px-4">
                    <x-ui.badge :variant="$r->checked_in_at ? 'success' : 'gold'">{{ strtoupper(str_replace('_', ' ', $r->status)) }}</x-ui.badge>
                </td>
                <td class="py-3.5 px-4">
                    <x-ui.badge variant="teal">{{ \App\Models\CampRegistration::FOLLOW_UP_OUTCOMES[$r->follow_up_status] ?? 'None' }}</x-ui.badge>
                </td>
                <td class="py-3.5 px-4">
                    <x-ui.button :href="route('admin.camps.show', $r->camp_id)" variant="secondary" size="sm">Open Camp</x-ui.button>
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="p-6"><x-ui.empty-state icon="users" title="No Matching Camp Visitors" description="Try clearing one or more visitor filters." /></td></tr>
            @endforelse
        </x-ui.table>
        <x-ui.pagination :paginator="$registrations" />
    </div>
</div>
@endsection
