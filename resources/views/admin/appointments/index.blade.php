@extends('layouts.admin')

@section('title', 'Appointment Matrix & Desk Walk-In Booking')

@section('content')
<div class="space-y-6" x-data="{ walkInOpen: false }">

    <x-ui.card padding="p-6" class="space-y-5">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b border-[#E6E9E5] pb-4 gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#182B28]">Appointments Directory</h1>
                <p class="text-xs text-[#53615D]">Filter by date, specialist, status, or patient MRN. CSV exports are formula-injection sanitized &amp; audit logged.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('appointments.create')
                    <x-ui.button type="button" @click="walkInOpen = !walkInOpen" variant="primary" size="sm" icon="plus">Walk-In / Phone Booking</x-ui.button>
                @endcan
                @can('appointments.export_pii')
                    <x-ui.button :href="route('admin.appointments.export', request()->query())" variant="secondary" size="sm" icon="download">Export Sanitized CSV</x-ui.button>
                @endcan
            </div>
        </div>

        <!-- Walk-In Creation Drawer -->
        @can('appointments.create')
        <form x-show="walkInOpen" x-cloak action="{{ route('admin.appointments.walkin') }}" method="POST" class="bg-[#F7F5F0] border border-[#E6E9E5] rounded-2xl p-5 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            @csrf
            <input type="text" name="patient_name" required placeholder="Patient Full Name *" class="mc-control">
            <input type="tel" name="patient_phone" required placeholder="Mobile (+92...) *" class="mc-control">
            <input type="email" name="patient_email" placeholder="Email (Optional)" class="mc-control">
            <select name="service_id" required class="mc-control">
                <option value="">Select Procedure *</option>
                @foreach($services as $srv) <option value="{{ $srv->id }}">{{ $srv->title }}</option> @endforeach
            </select>
            <select name="specialist_id" class="mc-control">
                <option value="">Next Available Specialist</option>
                @foreach($specialists as $sp) <option value="{{ $sp->id }}">{{ $sp->name }}</option> @endforeach
            </select>
            <div class="grid grid-cols-2 gap-2">
                <input type="date" name="appointment_date" value="{{ date('Y-m-d') }}" required class="mc-control">
                <input type="time" name="appointment_time_slot" value="11:00" required class="mc-control">
            </div>
            <div class="sm:col-span-3 flex justify-end gap-2">
                <x-ui.button type="button" @click="walkInOpen = false" variant="ghost" size="sm">Cancel</x-ui.button>
                <x-ui.button type="submit" variant="primary" size="sm" icon="check">Book &amp; Confirm Desk Slot</x-ui.button>
            </div>
        </form>
        @endcan

        <x-ui.search-box
            :action="route('admin.appointments.index')"
            name="search"
            :value="request('search', '')"
            label="Search Appointments"
            placeholder="Name, Phone, MRN, Reference No..."
            :resetUrl="route('admin.appointments.index')"
        >
            <x-slot:filters>
                <div class="sm:w-40 space-y-1.5">
                    <label for="f-date" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">Date</label>
                    <input id="f-date" type="date" name="date" value="{{ request('date') }}" class="mc-control">
                </div>
                <div class="sm:w-44 space-y-1.5">
                    <label for="f-spec" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">Specialist</label>
                    <select id="f-spec" name="specialist_id" class="mc-control">
                        <option value="">All Specialists</option>
                        @foreach($specialists as $sp)
                            <option value="{{ $sp->id }}" {{ request('specialist_id') == $sp->id ? 'selected' : '' }}>{{ $sp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:w-40 space-y-1.5">
                    <label for="f-status" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">Status</label>
                    <select id="f-status" name="status" class="mc-control">
                        <option value="">All Statuses</option>
                        @foreach(['pending', 'confirmed', 'checked_in', 'in_progress', 'completed', 'cancelled', 'no_show'] as $st)
                            <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ strtoupper(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                </div>
            </x-slot:filters>
        </x-ui.search-box>
    </x-ui.card>

    <div class="space-y-4">
        <x-ui.table :headers="['Ref / MRN', 'Patient', 'Procedure', 'Specialist', 'Date & Time', 'Status', 'Update']">
            @forelse($appointments as $apt)
            @php
                $bTone = match($apt->status) {
                    'confirmed', 'completed', 'checked_in' => 'success',
                    'pending', 'in_progress' => 'gold',
                    'cancelled', 'no_show' => 'red',
                    default => 'ivory',
                };
            @endphp
            <tr class="hover:bg-[#F7F5F0]/60 transition">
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
                <td class="py-3.5 px-4 text-xs font-semibold text-[#182B28]">{{ date('M d, Y', strtotime($apt->appointment_date)) }} &bull; {{ date('g:i A', strtotime($apt->appointment_time_slot)) }}</td>
                <td class="py-3.5 px-4"><x-ui.badge :variant="$bTone">{{ strtoupper(str_replace('_', ' ', $apt->status)) }}</x-ui.badge></td>
                <td class="py-3.5 px-4">
                    @can('appointments.update_status')
                    <form action="{{ route('admin.appointments.status', $apt->id) }}" method="POST" class="inline-flex">
                        @csrf
                        <select name="status" onchange="this.form.submit()" aria-label="Update status for {{ $apt->reference_no }}" class="mc-control py-1.5 px-2.5 text-xs font-semibold">
                            @foreach(['pending', 'confirmed', 'checked_in', 'in_progress', 'completed', 'cancelled', 'no_show'] as $st)
                                <option value="{{ $st }}" {{ $apt->status === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                            @endforeach
                        </select>
                    </form>
                    @endcan
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="p-6"><x-ui.empty-state title="No Appointment Records Found" description="Adjust your filters or record a desk walk-in booking." /></td></tr>
            @endforelse
        </x-ui.table>
        <x-ui.pagination :paginator="$appointments" />
    </div>
</div>
@endsection
