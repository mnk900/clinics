@extends('layouts.admin')

@section('title', 'Patient Enquiry CRM')

@section('content')
<div class="space-y-6">
    {{-- Real DB CRM Pipeline KPIs --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
        <x-ui.card padding="p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#53615D]">Total Enquiries</p>
            <p class="text-2xl font-extrabold text-[#182B28] mt-1 font-heading">{{ number_format($summary['total']) }}</p>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#53615D]">New Intake</p>
            <p class="text-2xl font-extrabold text-[#063833] mt-1 font-heading">{{ number_format($summary['new']) }}</p>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#53615D]">Pending Active</p>
            <p class="text-2xl font-extrabold text-[#A07D3F] mt-1 font-heading">{{ number_format($summary['pending']) }}</p>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#53615D]">Follow-Ups Due</p>
            <p class="text-2xl font-extrabold text-[#A70000] mt-1 font-heading">{{ number_format($summary['due_followups']) }}</p>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#53615D]">Converted</p>
            <p class="text-2xl font-extrabold text-[#063833] mt-1 font-heading">{{ number_format($summary['converted']) }}</p>
        </x-ui.card>
    </div>

    {{-- Unified Search & Multi-Filter Bar --}}
    <x-ui.card padding="p-5">
        <form action="{{ route('admin.enquiries.index') }}" method="GET" class="space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <div class="md:col-span-2">
                    <label for="crm_search" class="mc-label">Search Enquiries</label>
                    <div class="relative">
                        <i data-lucide="search" aria-hidden="true" class="w-4 h-4 text-[#53615D] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input id="crm_search" type="text" name="search" value="{{ request('search') }}" placeholder="Reference #, patient name, MRN, phone, or email..." class="mc-control pl-10">
                    </div>
                </div>
                <x-ui.select name="status" label="Status" placeholder="All Statuses">
                    @foreach($statuses as $key => $label)
                        <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="priority" label="Priority" placeholder="All Priorities">
                    @foreach(['low', 'normal', 'high', 'urgent'] as $pr)
                        <option value="{{ $pr }}" {{ request('priority') === $pr ? 'selected' : '' }}>{{ strtoupper($pr) }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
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
                <x-ui.select name="assigned_to" label="Coordinator" placeholder="All Coordinators">
                    <option value="unassigned" {{ request('assigned_to') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                    @foreach($staffUsers as $su)
                        <option value="{{ $su->id }}" {{ (string) request('assigned_to') === (string) $su->id ? 'selected' : '' }}>{{ $su->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="assigned_clinician_id" label="Clinician" placeholder="All Clinicians">
                    <option value="unassigned" {{ request('assigned_clinician_id') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                    @foreach($specialists as $sp)
                        <option value="{{ $sp->id }}" {{ (string) request('assigned_clinician_id') === (string) $sp->id ? 'selected' : '' }}>{{ $sp->name }}</option>
                    @endforeach
                </x-ui.select>
                <label class="flex items-center gap-2 text-xs font-semibold text-[#182B28] bg-[#F7F5F0] border border-[#E6E9E5] rounded-xl px-3 py-2.5 cursor-pointer">
                    <input type="checkbox" name="due" value="1" {{ request()->boolean('due') ? 'checked' : '' }} class="rounded text-[#063833]">
                    <span>Follow-Ups Due</span>
                </label>
                <div class="flex gap-2">
                    <x-ui.button type="submit" variant="primary" size="md" class="w-full" icon="filter">Apply</x-ui.button>
                    <x-ui.button :href="route('admin.enquiries.index')" variant="secondary" size="md">Reset</x-ui.button>
                </div>
            </div>
        </form>
    </x-ui.card>

    {{-- Enquiry Queue --}}
    <div class="space-y-4">
        @forelse($enquiries as $inq)
        <x-ui.card padding="p-6" class="space-y-4">
            <div class="flex flex-wrap justify-between items-start gap-4 border-b border-[#E6E9E5] pb-3.5">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <a href="{{ route('admin.enquiries.show', $inq) }}" class="font-mono text-xs font-bold text-[#063833] hover:underline">{{ $inq->reference_no ?? 'ENQ-'.$inq->id }}</a>
                        <x-ui.badge variant="ivory">{{ strtoupper(str_replace('_', ' ', $inq->source_channel)) }}</x-ui.badge>
                        <x-ui.badge variant="neutral">{{ strtoupper($inq->enquiry_type) }}</x-ui.badge>
                        <x-ui.badge :variant="$inq->priority === 'urgent' ? 'red' : ($inq->priority === 'high' ? 'gold' : 'teal')">{{ strtoupper($inq->priority) }}</x-ui.badge>
                        <x-ui.badge :variant="$inq->status === 'converted' ? 'success' : ($inq->status === 'new' ? 'teal' : 'gold')">{{ strtoupper(str_replace('_', ' ', $inq->status)) }}</x-ui.badge>
                    </div>
                    <h2 class="font-bold text-[#182B28] mt-1.5">
                        <a href="{{ route('admin.enquiries.show', $inq) }}" class="hover:text-[#063833]">{{ $inq->patient?->full_name ?? $inq->patient_name }}</a>
                        @if($inq->patient?->mrn)<span class="text-xs font-normal text-[#53615D]">({{ $inq->patient->mrn }})</span>@endif
                    </h2>
                    <p class="text-xs text-[#53615D]">
                        {{ $inq->patient?->phone_e164 ?? $inq->patient_phone }}
                        @if($inq->patient?->email ?? $inq->email) &bull; {{ $inq->patient?->email ?? $inq->email }} @endif
                        @if($inq->service) &bull; <span class="font-medium text-[#063833]">{{ $inq->service->title }}</span> @endif
                    </p>
                </div>
                <div class="flex flex-col sm:items-end gap-1 text-xs text-[#53615D]">
                    <div>Coordinator: <strong class="text-[#182B28]">{{ $inq->assignee?->name ?? 'Unassigned' }}</strong></div>
                    <div>Clinician: <strong class="text-[#063833]">{{ $inq->assignedClinician?->name ?? 'Unassigned' }}</strong></div>
                    @if($inq->next_followup_at)
                        <div class="{{ $inq->next_followup_at->isPast() && !in_array($inq->status, ['converted', 'closed_lost']) ? 'text-[#A70000] font-semibold' : '' }}">
                            Next Follow-up: {{ $inq->next_followup_at->format('M d, g:i A') }}
                        </div>
                    @endif
                    <div class="pt-1">
                        <x-ui.button :href="route('admin.enquiries.show', $inq)" variant="secondary" size="sm">Open Full CRM History ({{ $inq->followups->count() }}) &rarr;</x-ui.button>
                    </div>
                </div>
            </div>

            @if($inq->displayMessage())
                <p class="text-xs text-[#182B28] bg-[#F7F5F0] p-3.5 rounded-xl border border-[#E6E9E5] leading-relaxed">{{ \Illuminate\Support\Str::limit($inq->displayMessage(), 280) }}</p>
            @endif

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 pt-1">
                @can('crm.enquiries.assign')
                <form action="{{ route('admin.enquiries.assign', $inq) }}" method="POST" class="flex flex-wrap sm:flex-nowrap gap-2 items-center">
                    @csrf
                    <select name="assigned_to" class="mc-control text-xs py-2 flex-1">
                        <option value="">Coordinator...</option>
                        @foreach($staffUsers as $su)
                            <option value="{{ $su->id }}" {{ $inq->assigned_to == $su->id ? 'selected' : '' }}>{{ $su->name }}</option>
                        @endforeach
                    </select>
                    <select name="assigned_clinician_id" class="mc-control text-xs py-2 flex-1">
                        <option value="">Clinician...</option>
                        @foreach($specialists as $sp)
                            <option value="{{ $sp->id }}" {{ $inq->assigned_clinician_id == $sp->id ? 'selected' : '' }}>{{ $sp->name }}</option>
                        @endforeach
                    </select>
                    <x-ui.button type="submit" variant="secondary" size="sm" class="shrink-0">Assign</x-ui.button>
                </form>
                @endcan

                <form action="{{ route('admin.enquiries.followups', $inq) }}" method="POST" class="flex flex-wrap sm:flex-nowrap gap-2">
                    @csrf
                    <select name="channel" class="mc-control text-xs py-2 sm:w-32">
                        <option value="phone">Phone Call</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="email">Email</option>
                        <option value="in_person">In-Person</option>
                        <option value="internal_note">Internal Note</option>
                    </select>
                    <select name="status" class="mc-control text-xs py-2 sm:w-36">
                        @foreach($statuses as $stKey => $stLabel)
                            <option value="{{ $stKey }}" {{ $inq->status === $stKey ? 'selected' : '' }}>{{ $stLabel }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="summary" required placeholder="Quick communication / note..." class="mc-control text-xs py-2 flex-1">
                    <x-ui.button type="submit" variant="primary" size="sm" class="shrink-0">Log</x-ui.button>
                </form>
            </div>
        </x-ui.card>
        @empty
        <x-ui.empty-state icon="inbox" title="No Patient Enquiries Found" description="Adjust your search or filters, or wait for incoming website, WhatsApp, international, and camp enquiries." />
        @endforelse
        <x-ui.pagination :paginator="$enquiries" />
    </div>
</div>
@endsection
