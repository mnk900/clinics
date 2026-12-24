@extends('layouts.admin')

@section('title', 'Camp Operations: ' . $camp->code)

@section('content')
<div class="space-y-6">
    <x-ui.card padding="p-6" class="flex flex-wrap justify-between items-center gap-4">
        <div>
            <x-ui.badge variant="teal">{{ $camp->code }}</x-ui.badge>
            <h1 class="text-xl font-extrabold text-[#182B28] mt-1">{{ $camp->title }}</h1>
            <p class="text-xs text-[#53615D]">Public QR Registration URL: <a href="{{ route('camps.register', $camp->slug) }}" target="_blank" class="text-[#063833] font-semibold underline">{{ route('camps.register', $camp->slug) }}</a></p>
        </div>
        @can('camps.manage')
        <form action="{{ route('admin.camps.staff', $camp) }}" method="POST" class="flex flex-wrap gap-2 items-center text-xs">
            @csrf
            <select name="user_id" required class="mc-control text-xs py-2 sm:w-48">
                <option value="">Assign Staff to Camp...</option>
                @foreach($staffUsers as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
            <select name="assignment_role" class="mc-control text-xs py-2 sm:w-40">
                <option value="registration_staff">Registration Staff</option>
                <option value="clinician">Clinician</option>
                <option value="manager">Manager</option>
            </select>
            <x-ui.button type="submit" variant="primary" size="sm">Assign</x-ui.button>
        </form>
        @endcan
    </x-ui.card>

    <x-ui.table :headers="['Reg No / Queue', 'Visitor (Canonical MRN)', 'Status / Check-In', 'Clinical Screening & Referral']">
        @forelse($camp->registrations as $reg)
        <tr class="hover:bg-[#F7F5F0]/60 transition">
            <td class="py-3.5 px-4 font-mono text-xs font-bold text-[#063833]">
                {{ $reg->registration_no }}
                @if($reg->queue_number) <span class="text-[#182B28]">#{{ $reg->queue_number }}</span> @endif
            </td>
            <td class="py-3.5 px-4 text-xs">
                <strong class="text-[#182B28]">{{ $reg->patient?->full_name }}</strong>
                <div class="text-[#53615D]">{{ $reg->patient?->mrn }} &bull; {{ $reg->patient?->phone_e164 }}</div>
            </td>
            <td class="py-3.5 px-4 text-xs">
                <x-ui.badge variant="ivory">{{ strtoupper(str_replace('_', ' ', $reg->status)) }}</x-ui.badge>
                @if($reg->checked_in_at)<div class="text-[#166534] font-semibold mt-1">In: {{ $reg->checked_in_at->format('g:i A') }}</div>@endif
            </td>
            <td class="py-3.5 px-4 space-y-2 text-xs">
                @can('camps.screenings.manage')
                <form action="{{ route('admin.camps.screening', $reg) }}" method="POST" class="flex flex-wrap gap-1.5">
                    @csrf
                    <input type="text" name="screening_notes" value="{{ $reg->screening?->screening_notes_enc }}" required placeholder="Encrypted screening notes..." class="mc-control py-1.5 px-2.5 text-xs w-48">
                    <select name="urgency_level" class="mc-control py-1.5 px-2 text-xs w-28">
                        <option value="routine">Routine</option>
                        <option value="priority">Priority</option>
                        <option value="urgent">Urgent</option>
                    </select>
                    <x-ui.button type="submit" variant="secondary" size="sm">Save Screening</x-ui.button>
                </form>
                @endcan
                @can('camps.refer_to_clinic')
                    @if(! $reg->referral_enquiry_id)
                    <form action="{{ route('admin.camps.refer', $reg) }}" method="POST" class="inline">@csrf
                        <x-ui.button type="submit" variant="primary" size="sm">1-Click Clinic Referral</x-ui.button>
                    </form>
                    @else
                    <x-ui.badge variant="success">Referred ({{ $reg->referralEnquiry?->reference_no }})</x-ui.badge>
                    @endif
                @endcan
            </td>
        </tr>
        @empty
        <tr><td colspan="4" class="p-6"><x-ui.empty-state icon="users" title="No Camp Registrations Yet" description="Visitors who register online or via QR check-in will appear here." /></td></tr>
        @endforelse
    </x-ui.table>
</div>
@endsection
