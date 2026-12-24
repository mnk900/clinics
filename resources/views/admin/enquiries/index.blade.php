@extends('layouts.admin')

@section('title', 'Patient Enquiry CRM')

@section('content')
<div class="space-y-6">
    <x-ui.card padding="p-5">
        <form action="{{ route('admin.enquiries.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <x-ui.select name="status" label="Status" placeholder="All Statuses">
                @foreach(['new', 'assigned', 'in_progress', 'awaiting_patient', 'converted', 'closed_lost'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ strtoupper(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select name="source_channel" label="Source Channel" placeholder="All Channels">
                @foreach(['website', 'whatsapp', 'phone', 'international', 'camp_referral', 'walk_in'] as $ch)
                    <option value="{{ $ch }}" {{ request('source_channel') === $ch ? 'selected' : '' }}>{{ strtoupper(str_replace('_', ' ', $ch)) }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select name="enquiry_type" label="Enquiry Type" placeholder="All Types">
                @foreach(['general', 'clinical', 'pricing', 'international', 'camp'] as $tp)
                    <option value="{{ $tp }}" {{ request('enquiry_type') === $tp ? 'selected' : '' }}>{{ strtoupper($tp) }}</option>
                @endforeach
            </x-ui.select>
            <div class="flex gap-2">
                <x-ui.button type="submit" variant="primary" size="md" class="w-full" icon="filter">Filter CRM</x-ui.button>
                <x-ui.button :href="route('admin.enquiries.index')" variant="secondary" size="md">Reset</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <div class="space-y-4">
        @forelse($enquiries as $inq)
        <x-ui.card padding="p-6" class="space-y-4">
            <div class="flex flex-wrap justify-between items-start gap-4 border-b border-[#E6E9E5] pb-3">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-mono text-xs font-bold text-[#063833]">{{ $inq->reference_no ?? 'ENQ-'.$inq->id }}</span>
                        <x-ui.badge variant="ivory">{{ strtoupper($inq->source_channel) }}</x-ui.badge>
                        <x-ui.badge :variant="$inq->priority === 'urgent' ? 'red' : 'teal'">{{ strtoupper($inq->priority) }}</x-ui.badge>
                        <x-ui.badge variant="gold">{{ strtoupper(str_replace('_', ' ', $inq->status)) }}</x-ui.badge>
                    </div>
                    <h2 class="font-bold text-[#182B28] mt-1.5">{{ $inq->patient?->full_name ?? $inq->patient_name }} <span class="text-xs font-normal text-[#53615D]">({{ $inq->patient?->mrn }})</span></h2>
                    <p class="text-xs text-[#53615D]">{{ $inq->patient?->phone_e164 ?? $inq->patient_phone }} &bull; {{ $inq->patient?->email ?? $inq->email }}</p>
                </div>
                <div class="text-right text-xs text-[#53615D]">
                    <div>Assigned: <strong class="text-[#182B28]">{{ $inq->assignee?->name ?? 'Unassigned' }}</strong></div>
                    @if($inq->sla_due_at)<div>SLA Due: {{ $inq->sla_due_at->format('M d, g:i A') }}</div>@endif
                </div>
            </div>

            @if($inq->displayMessage())
                <p class="text-xs text-[#182B28] bg-[#F7F5F0] p-3.5 rounded-xl border border-[#E6E9E5] leading-relaxed">{{ $inq->displayMessage() }}</p>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-1">
                @can('crm.enquiries.assign')
                <form action="{{ route('admin.enquiries.assign', $inq) }}" method="POST" class="flex gap-2 items-center">
                    @csrf
                    <select name="assigned_to" required class="mc-control text-xs py-2">
                        <option value="">Assign Coordinator / Clinician...</option>
                        @foreach($staffUsers as $su)
                            <option value="{{ $su->id }}" {{ $inq->assigned_to == $su->id ? 'selected' : '' }}>{{ $su->name }}</option>
                        @endforeach
                    </select>
                    <x-ui.button type="submit" variant="secondary" size="sm" class="shrink-0">Assign</x-ui.button>
                </form>
                @endcan

                <form action="{{ route('admin.enquiries.followups', $inq) }}" method="POST" class="flex flex-wrap sm:flex-nowrap gap-2">
                    @csrf
                    <select name="channel" class="mc-control text-xs py-2 sm:w-28">
                        <option value="phone">Phone</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="email">Email</option>
                        <option value="internal_note">Note</option>
                    </select>
                    <select name="status" class="mc-control text-xs py-2 sm:w-36">
                        <option value="in_progress">In Progress</option>
                        <option value="awaiting_patient">Awaiting Patient</option>
                        <option value="converted">Converted</option>
                        <option value="closed_lost">Closed Lost</option>
                    </select>
                    <input type="text" name="summary" required placeholder="Log follow-up note..." class="mc-control text-xs py-2 flex-1">
                    <x-ui.button type="submit" variant="primary" size="sm" class="shrink-0">Log</x-ui.button>
                </form>
            </div>
        </x-ui.card>
        @empty
        <x-ui.empty-state icon="inbox" title="No Patient Enquiries Found" description="Incoming website, WhatsApp, international, and camp enquiries will appear in this CRM queue." />
        @endforelse
        <x-ui.pagination :paginator="$enquiries" />
    </div>
</div>
@endsection
