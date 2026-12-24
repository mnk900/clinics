@extends('layouts.admin')

@section('title', 'Canonical Patient Directory')

@section('content')
<div class="space-y-6">
    <x-ui.search-box
        :action="route('admin.patients.index')"
        name="search"
        :value="request('search', '')"
        label="Search Canonical Patients"
        placeholder="Search MRN, Name, E.164 Phone, Email..."
        :resetUrl="route('admin.patients.index')"
        buttonText="Search Patients"
    >
        <x-slot:filters>
            <div class="sm:w-48 space-y-1.5">
                <label for="p-seg" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">Segment</label>
                <select id="p-seg" name="patient_type" class="mc-control">
                    <option value="">All Segments</option>
                    <option value="local" {{ request('patient_type') === 'local' ? 'selected' : '' }}>Local</option>
                    <option value="international" {{ request('patient_type') === 'international' ? 'selected' : '' }}>International</option>
                    <option value="camp" {{ request('patient_type') === 'camp' ? 'selected' : '' }}>Medical Camp</option>
                </select>
            </div>
        </x-slot:filters>
    </x-ui.search-box>

    <div class="space-y-4">
        <x-ui.table :headers="['MRN', 'Patient', 'Type / Country', 'Encounters', 'Action']">
            @forelse($patients as $p)
            <tr class="hover:bg-[#F7F5F0]/60 transition">
                <td class="py-3.5 px-4 font-mono text-xs font-bold text-[#063833]">{{ $p->mrn }}</td>
                <td class="py-3.5 px-4">
                    <div class="font-semibold text-[#182B28]">{{ $p->full_name }}</div>
                    <div class="text-xs text-[#53615D]">{{ $p->phone_e164 }} &bull; {{ $p->email }}</div>
                </td>
                <td class="py-3.5 px-4 text-xs">
                    <x-ui.badge :variant="$p->patient_type === 'international' ? 'gold' : 'teal'">
                        {{ strtoupper($p->patient_type) }} ({{ $p->country_code }})
                    </x-ui.badge>
                </td>
                <td class="py-3.5 px-4 text-xs text-[#53615D]">
                    {{ $p->appointments_count }} Apts &bull; {{ $p->inquiries_count }} Enq &bull; {{ $p->international_cases_count }} Intl &bull; {{ $p->camp_registrations_count }} Camps
                </td>
                <td class="py-3.5 px-4">
                    <x-ui.button :href="route('admin.patients.show', $p)" variant="secondary" size="sm">Open Record</x-ui.button>
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="p-6"><x-ui.empty-state icon="users" title="No Canonical Patient Records" description="Patient identities are created automatically across bookings, enquiries, international cases, and camps." /></td></tr>
            @endforelse
        </x-ui.table>
        <x-ui.pagination :paginator="$patients" />
    </div>
</div>
@endsection
