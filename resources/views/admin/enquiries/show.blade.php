@extends('layouts.admin')

@section('title', 'Enquiry ' . ($inquiry->reference_no ?? 'ENQ-'.$inquiry->id))

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 flex-wrap">
            <x-ui.button :href="route('admin.enquiries.index')" variant="secondary" size="sm">&larr; Back to CRM Queue</x-ui.button>
            <span class="font-mono text-sm font-bold text-[#063833]">{{ $inquiry->reference_no ?? 'ENQ-'.$inquiry->id }}</span>
            <x-ui.badge variant="ivory">{{ strtoupper(str_replace('_', ' ', $inquiry->source_channel)) }}</x-ui.badge>
            <x-ui.badge :variant="$inquiry->priority === 'urgent' ? 'red' : ($inquiry->priority === 'high' ? 'gold' : 'teal')">{{ strtoupper($inquiry->priority) }}</x-ui.badge>
            <x-ui.badge :variant="$inquiry->status === 'converted' ? 'success' : 'gold'">{{ strtoupper(str_replace('_', ' ', $inquiry->status)) }}</x-ui.badge>
        </div>
        @if($inquiry->patient && auth()->user()->can('patients.identity.view'))
            <x-ui.button :href="route('admin.patients.show', $inquiry->patient)" variant="secondary" size="sm">Open Patient Chart ({{ $inquiry->patient->mrn }})</x-ui.button>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column: Patient & Enquiry Details + Communication History + Status Audit History --}}
        <div class="lg:col-span-2 space-y-6">
            <x-ui.card padding="p-6" class="space-y-4">
                <div class="flex flex-wrap justify-between gap-4 border-b border-[#E6E9E5] pb-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#53615D]">Patient / Enquirer</p>
                        <h2 class="text-xl font-bold text-[#182B28] font-heading mt-0.5">{{ $inquiry->patient?->full_name ?? $inquiry->patient_name }}</h2>
                        <p class="text-xs text-[#53615D] mt-1">
                            Phone: <strong class="text-[#182B28]">{{ $inquiry->patient?->phone_e164 ?? $inquiry->patient_phone }}</strong>
                            @if($inquiry->patient?->email ?? $inquiry->email) &bull; Email: <strong class="text-[#182B28]">{{ $inquiry->patient?->email ?? $inquiry->email }}</strong> @endif
                        </p>
                    </div>
                    <div class="text-xs text-[#53615D] sm:text-right space-y-1">
                        <div>Created: <strong class="text-[#182B28]">{{ $inquiry->created_at->format('M d, Y g:i A') }}</strong></div>
                        <div>Enquiry Type: <strong class="text-[#182B28]">{{ strtoupper($inquiry->enquiry_type) }}</strong></div>
                        @if($inquiry->service)
                            <div>Treatment Interest: <strong class="text-[#063833]">{{ $inquiry->service->title }}</strong></div>
                        @endif
                        @if($inquiry->first_responded_at)
                            <div>First Responded: <strong class="text-[#063833]">{{ $inquiry->first_responded_at->format('M d, g:i A') }}</strong></div>
                        @endif
                    </div>
                </div>

                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#53615D] mb-2">Initial Enquiry Message (Encrypted)</p>
                    <div class="text-sm text-[#182B28] bg-[#F7F5F0] border border-[#E6E9E5] rounded-xl p-4 leading-relaxed">
                        {{ $inquiry->displayMessage() ?: 'No message text provided.' }}
                    </div>
                </div>
            </x-ui.card>

            {{-- Record Communication History / Add Internal Note / Schedule Follow-Up --}}
            <x-ui.card padding="p-6" class="space-y-4">
                <div>
                    <h3 class="font-bold text-[#182B28] text-sm font-heading">Log Communication, Internal Note &amp; Follow-Up</h3>
                    <p class="text-xs text-[#53615D]">Record phone calls, WhatsApp messages, emails, in-person discussions, or private internal staff notes.</p>
                </div>
                <form action="{{ route('admin.enquiries.followups', $inquiry) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <x-ui.select name="channel" label="Communication Channel" required>
                            <option value="phone">Phone Call</option>
                            <option value="whatsapp">WhatsApp</option>
                            <option value="email">Email</option>
                            <option value="in_person">In-Person</option>
                            <option value="internal_note">Internal Staff Note</option>
                        </x-ui.select>
                        <x-ui.select name="status" label="Update Status (Optional)">
                            @foreach($statuses as $stKey => $stLabel)
                                <option value="{{ $stKey }}" {{ $inquiry->status === $stKey ? 'selected' : '' }}>{{ $stLabel }}</option>
                            @endforeach
                        </x-ui.select>
                        <div>
                            <label for="next_action_at" class="mc-label">Schedule Follow-Up</label>
                            <input id="next_action_at" type="datetime-local" name="next_action_at" value="{{ $inquiry->next_followup_at?->format('Y-m-d\TH:i') }}" class="mc-control">
                        </div>
                    </div>
                    <div>
                        <label for="followup_summary" class="mc-label">Summary / Internal Note <span class="text-[#A70000]">*</span></label>
                        <textarea id="followup_summary" name="summary" rows="3" required placeholder="Document conversation outcome, patient questions, clinical guidance, or internal coordination note..." class="mc-control"></textarea>
                    </div>
                    <div class="flex justify-end">
                        <x-ui.button type="submit" variant="primary" size="md">Save Log Entry</x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            {{-- Communication & Internal Notes History --}}
            <x-ui.card padding="p-6" class="space-y-4">
                <h3 class="font-bold text-[#182B28] text-sm font-heading">Communication &amp; Internal Notes History ({{ $inquiry->followups->count() }})</h3>
                <div class="space-y-3">
                    @forelse($inquiry->followups as $entry)
                    <div class="p-4 rounded-xl border {{ $entry->channel === 'internal_note' ? 'bg-[#FDFBF7] border-[#E7DAC0]' : 'bg-white border-[#E6E9E5]' }}">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <div class="flex items-center gap-2">
                                <x-ui.badge :variant="$entry->channel === 'internal_note' ? 'gold' : 'teal'">{{ strtoupper(str_replace('_', ' ', $entry->channel)) }}</x-ui.badge>
                                <span class="text-xs font-semibold text-[#182B28]">{{ $entry->actor?->name ?? 'System' }}</span>
                            </div>
                            <span class="text-[11px] text-[#53615D]">{{ $entry->created_at->format('M d, Y g:i A') }}</span>
                        </div>
                        <p class="text-xs text-[#182B28] leading-relaxed">{{ $entry->summary_enc }}</p>
                        @if($entry->next_action_at)
                            <p class="text-[11px] font-semibold text-[#063833] mt-2">Scheduled Follow-Up: {{ $entry->next_action_at->format('M d, Y g:i A') }}</p>
                        @endif
                    </div>
                    @empty
                    <p class="text-xs text-[#53615D]">No communication or internal notes recorded yet.</p>
                    @endforelse
                </div>
            </x-ui.card>
        </div>

        {{-- Right Column: Assignments, Status Transition & Immutable Status History --}}
        <div class="space-y-6">
            {{-- Assign Coordinator & Clinician --}}
            <x-ui.card padding="p-6" class="space-y-4">
                <h3 class="font-bold text-[#182B28] text-sm font-heading">Coordinator &amp; Clinician Assignment</h3>
                <div class="text-xs text-[#53615D] space-y-1 bg-[#F7F5F0] p-3 rounded-xl border border-[#E6E9E5]">
                    <div>Current Coordinator: <strong class="text-[#182B28]">{{ $inquiry->assignee?->name ?? 'Unassigned' }}</strong></div>
                    <div>Current Clinician: <strong class="text-[#063833]">{{ $inquiry->assignedClinician?->name ?? 'Unassigned' }}</strong></div>
                </div>
                @can('crm.enquiries.assign')
                <form action="{{ route('admin.enquiries.assign', $inquiry) }}" method="POST" class="space-y-3">
                    @csrf
                    <x-ui.select name="assigned_to" label="Assign Coordinator" placeholder="Unassigned">
                        @foreach($staffUsers as $su)
                            <option value="{{ $su->id }}" {{ $inquiry->assigned_to == $su->id ? 'selected' : '' }}>{{ $su->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select name="assigned_clinician_id" label="Assign Clinician" placeholder="Unassigned">
                        @foreach($specialists as $sp)
                            <option value="{{ $sp->id }}" {{ $inquiry->assigned_clinician_id == $sp->id ? 'selected' : '' }}>{{ $sp->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select name="priority" label="Priority">
                        @foreach(['low', 'normal', 'high', 'urgent'] as $pr)
                            <option value="{{ $pr }}" {{ $inquiry->priority === $pr ? 'selected' : '' }}>{{ strtoupper($pr) }}</option>
                        @endforeach
                    </x-ui.select>
                    <div>
                        <label for="assign_note" class="mc-label">Handover Note (Optional)</label>
                        <input id="assign_note" type="text" name="note" placeholder="Reason for assignment..." class="mc-control">
                    </div>
                    <x-ui.button type="submit" variant="primary" size="md" class="w-full">Save Assignment</x-ui.button>
                </form>
                @else
                <p class="text-xs text-[#53615D]">Your role has view/follow-up access without reassignment privileges.</p>
                @endcan
            </x-ui.card>

            {{-- Update Status & Follow-Up Date --}}
            <x-ui.card padding="p-6" class="space-y-4">
                <h3 class="font-bold text-[#182B28] text-sm font-heading">Update Status &amp; Schedule</h3>
                <form action="{{ route('admin.enquiries.status', $inquiry) }}" method="POST" class="space-y-3">
                    @csrf
                    <x-ui.select name="status" label="Enquiry Status" required>
                        @foreach($statuses as $stKey => $stLabel)
                            <option value="{{ $stKey }}" {{ $inquiry->status === $stKey ? 'selected' : '' }}>{{ $stLabel }}</option>
                        @endforeach
                    </x-ui.select>
                    <div>
                        <label for="status_followup_at" class="mc-label">Next Follow-Up Date</label>
                        <input id="status_followup_at" type="datetime-local" name="next_followup_at" value="{{ $inquiry->next_followup_at?->format('Y-m-d\TH:i') }}" class="mc-control">
                    </div>
                    <div>
                        <label for="status_note" class="mc-label">Status Change Note</label>
                        <input id="status_note" type="text" name="note" placeholder="Context for status change..." class="mc-control">
                    </div>
                    <x-ui.button type="submit" variant="secondary" size="md" class="w-full">Update Status</x-ui.button>
                </form>
            </x-ui.card>

            {{-- Immutable Status & Assignment History --}}
            <x-ui.card padding="p-6" class="space-y-4">
                <h3 class="font-bold text-[#182B28] text-sm font-heading">Enquiry Status History</h3>
                <div class="space-y-3">
                    @forelse($inquiry->statusHistories as $hist)
                    <div class="border-l-2 border-[#063833] pl-3 py-0.5 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-[#182B28]">
                                @if($hist->from_status && $hist->from_status !== $hist->to_status)
                                    {{ strtoupper(str_replace('_', ' ', $hist->from_status)) }} &rarr; {{ strtoupper(str_replace('_', ' ', $hist->to_status)) }}
                                @else
                                    {{ strtoupper(str_replace('_', ' ', $hist->to_status)) }}
                                @endif
                            </span>
                            <span class="text-[10px] text-[#53615D]">{{ $hist->created_at?->format('M d, g:i A') }}</span>
                        </div>
                        @if($hist->note)
                            <p class="text-[#53615D] mt-0.5">{{ $hist->note }}</p>
                        @endif
                        <p class="text-[10px] text-[#53615D] mt-0.5">By {{ $hist->actor?->name ?? 'System' }}</p>
                    </div>
                    @empty
                    <p class="text-xs text-[#53615D]">No status transitions logged yet.</p>
                    @endforelse
                </div>
            </x-ui.card>
        </div>
    </div>
</div>
@endsection
