@extends('layouts.admin')

@section('title', 'International Workbench: ' . $internationalCase->case_no)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

    <!-- Left Column: Patient Profile, Assignment, 10-Status Transition, Encrypted Documents -->
    <div class="lg:col-span-5 space-y-6">
        <x-ui.card padding="p-6" class="space-y-4 text-xs">
            <div class="flex items-center justify-between border-b border-[#E6E9E5] pb-3">
                <h1 class="text-base font-bold text-[#182B28]">{{ $internationalCase->case_no }}</h1>
                <x-ui.badge variant="gold">{{ $internationalCase->statusLabel() }}</x-ui.badge>
            </div>
            <div class="space-y-1.5 text-[#53615D]">
                <div><strong class="text-[#182B28]">Patient:</strong> {{ $internationalCase->patient?->full_name }} ({{ $internationalCase->patient?->mrn }})</div>
                <div><strong class="text-[#182B28]">Age / DOB:</strong> {{ $internationalCase->patient_age ? $internationalCase->patient_age . ' yrs' : '-' }} / {{ $internationalCase->patient_dob?->format('Y-m-d') ?? '-' }}</div>
                <div><strong class="text-[#182B28]">Country / TZ:</strong> {{ $internationalCase->origin_country_code }} ({{ $internationalCase->visitor_timezone }})</div>
                <div><strong class="text-[#182B28]">Currency / Pref:</strong> {{ $internationalCase->preferred_currency }} &bull; {{ $consultationTypes[$internationalCase->consultation_preference] ?? 'Enquiry' }}</div>
                <div><strong class="text-[#182B28]">Expected Travel:</strong> {{ $internationalCase->preferred_arrival_date?->format('M d, Y') ?? 'Not set' }} {{ $internationalCase->flexible_travel_dates ? '(Flexible)' : '' }}</div>
                <div><strong class="text-[#182B28]">Marketing Consent:</strong> {{ $internationalCase->marketing_consent ? 'Opted In' : 'Not Opted In' }}</div>
            </div>
            <div class="bg-[#F7F5F0] p-3.5 rounded-xl border border-[#E6E9E5] space-y-2">
                <div>
                    <strong class="block text-[#182B28] mb-0.5">Encrypted Description of Concern:</strong>
                    <p class="text-[#53615D] leading-relaxed">{{ $internationalCase->clinical_summary_enc }}</p>
                </div>
                @if($internationalCase->additional_info_enc)
                <div class="pt-2 border-t border-[#E6E9E5]">
                    <strong class="block text-[#182B28] mb-0.5">Additional Information:</strong>
                    <p class="text-[#53615D]">{{ $internationalCase->additional_info_enc }}</p>
                </div>
                @endif
            </div>

            <!-- Assignment & 10-Status Transition -->
            <form action="{{ route('admin.international.update', $internationalCase) }}" method="POST" class="space-y-3 pt-3 border-t border-[#E6E9E5]">
                @csrf @method('PATCH')
                <select name="coordinator_id" class="mc-control text-xs">
                    <option value="">Assign Coordinator...</option>
                    @foreach($coordinators as $co)
                        <option value="{{ $co->id }}" {{ $internationalCase->coordinator_id == $co->id ? 'selected' : '' }}>{{ $co->name }}</option>
                    @endforeach
                </select>
                <select name="assigned_specialist_id" class="mc-control text-xs">
                    <option value="">Assign Reviewing Clinician...</option>
                    @foreach($specialists as $sp)
                        <option value="{{ $sp->id }}" {{ $internationalCase->assigned_specialist_id == $sp->id ? 'selected' : '' }}>{{ $sp->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="mc-control text-xs">
                    @foreach($statuses as $key => $label)
                        <option value="{{ $key }}" {{ $internationalCase->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <input type="text" name="status_note" placeholder="Status history note (optional)..." class="mc-control text-xs">
                <x-ui.button type="submit" variant="primary" size="sm" class="w-full">Save Assignment &amp; Status</x-ui.button>
            </form>
        </x-ui.card>

        <!-- Encrypted Private Vault Documents -->
        <x-ui.card padding="p-6" class="space-y-3 text-xs">
            <h2 class="font-bold text-[#182B28] border-b border-[#E6E9E5] pb-2">Encrypted Medical Records (Private Vault)</h2>
            @forelse($internationalCase->documents as $doc)
            <div class="bg-[#F7F5F0] border border-[#E6E9E5] p-3 rounded-xl space-y-1.5">
                <div class="flex justify-between items-center gap-2">
                    <strong class="text-[#182B28]">{{ strtoupper($doc->category) }}</strong>
                    <x-ui.badge variant="teal">{{ $doc->is_encrypted ? 'AES-256' : 'Private' }} &bull; {{ $doc->malware_scan_status }}</x-ui.badge>
                </div>
                <div class="text-[11px] text-[#53615D]">
                    Size: {{ round($doc->size_bytes / 1024) }} KB &bull; Retention until: {{ $doc->retention_until?->format('Y-m-d') ?? 'Policy default' }}
                </div>
                <div class="flex justify-between items-center pt-1">
                    <a href="{{ route('admin.documents.download', $doc) }}" class="text-[#063833] font-bold hover:underline">Audited Download</a>
                    <form action="{{ route('admin.international.documents.purge', $doc) }}" method="POST" class="inline">
                        @csrf @method('DELETE')
                        <button type="submit" onclick="return confirm('Permanently purge this medical document under retention policy?')" class="text-[#A70000] font-semibold hover:underline">Purge</button>
                    </form>
                </div>
            </div>
            @empty
            <p class="text-[#53615D]">No medical records uploaded yet.</p>
            @endforelse
        </x-ui.card>

        <!-- Immutable Status History -->
        <x-ui.card padding="p-6" class="space-y-3 text-xs">
            <h2 class="font-bold text-[#182B28] border-b border-[#E6E9E5] pb-2">Status History Timeline</h2>
            <div class="space-y-2.5">
                @forelse($internationalCase->statusHistories as $h)
                <div class="border-l-2 border-[#063833] pl-3 space-y-0.5">
                    <div class="font-bold text-[#182B28]">{{ $statuses[$h->to_status] ?? $h->to_status }}</div>
                    <div class="text-[11px] text-[#53615D]">{{ $h->note }}</div>
                    <div class="text-[10px] text-[#667571]">{{ $h->created_at?->format('M d, Y g:i A') }} &bull; {{ $h->actor?->name ?? 'Patient / System' }}</div>
                </div>
                @empty
                <p class="text-[#53615D]">No transitions logged yet.</p>
                @endforelse
            </div>
        </x-ui.card>
    </div>

    <!-- Right Column: Clinician Review, Appointments, Quotations + PDF, Internal Notes -->
    <div class="lg:col-span-7 space-y-6">
        <!-- Authorized Clinician Review Panel -->
        <x-ui.card padding="p-6" class="space-y-4 text-xs">
            <div class="flex justify-between items-center border-b border-[#E6E9E5] pb-3">
                <h2 class="text-base font-bold text-[#182B28]">Authorized Clinician Review</h2>
                @if($internationalCase->clinician_reviewed_at)
                    <x-ui.badge variant="success">Reviewed by {{ $internationalCase->clinicianReviewer?->name }}</x-ui.badge>
                @else
                    <x-ui.badge variant="gold">Pending Clinician Review</x-ui.badge>
                @endif
            </div>
            @if($internationalCase->clinician_review_notes_enc)
                <div class="bg-[#F7F5F0] p-3.5 rounded-xl border border-[#E6E9E5] text-[#182B28]">{{ $internationalCase->clinician_review_notes_enc }}</div>
            @endif
            <form action="{{ route('admin.international.clinician-review', $internationalCase) }}" method="POST" class="space-y-3">
                @csrf
                <textarea name="clinician_review_notes" rows="3" required placeholder="Document clinical suitability assessment, imaging findings, and recommended stages..." class="mc-control text-xs"></textarea>
                <div class="flex flex-wrap gap-2 items-center justify-between">
                    <select name="next_status" class="mc-control text-xs sm:w-56">
                        <option value="">Keep Current Status</option>
                        <option value="awaiting_information">Set: Awaiting Information</option>
                        <option value="clinical_review_pending">Set: Clinical Review Pending</option>
                        <option value="consultation_requested">Set: Consultation Requested</option>
                        <option value="proposal_sent">Set: Proposal Sent</option>
                    </select>
                    <x-ui.button type="submit" variant="primary" size="sm" icon="stethoscope">Record Clinician Review</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <!-- International Appointments (All 6 Types) -->
        <x-ui.card padding="p-6" class="space-y-4 text-xs">
            <h2 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-3">International Consultations &amp; Appointments ({{ $internationalCase->appointments->count() }})</h2>
            @foreach($internationalCase->appointments as $apt)
            <div class="p-3 bg-[#F7F5F0] rounded-xl border border-[#E6E9E5] flex flex-wrap justify-between items-center gap-2">
                <div>
                    <strong class="font-mono text-[#063833]">{{ $apt->reference_no }}</strong> &bull;
                    <strong>{{ $consultationTypes[$apt->appointment_type] ?? $apt->appointment_type }}</strong>
                    <div class="text-[#53615D]">{{ $apt->appointment_date }} at {{ $apt->appointment_time_slot }} PKT ({{ $apt->duration_minutes }} mins) &bull; {{ $apt->specialist?->name ?? 'TBD' }}</div>
                </div>
                <x-ui.badge variant="teal">{{ strtoupper($apt->status) }}</x-ui.badge>
            </div>
            @endforeach

            <form action="{{ route('admin.international.appointments.store', $internationalCase) }}" method="POST" class="pt-3 border-t border-[#E6E9E5] grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                @csrf
                <select name="appointment_type" required class="mc-control text-xs">
                    @foreach($consultationTypes as $tk => $tl)
                        <option value="{{ $tk }}">{{ $tl }}</option>
                    @endforeach
                </select>
                <select name="specialist_id" class="mc-control text-xs">
                    <option value="">Select Clinician</option>
                    @foreach($specialists as $sp)
                        <option value="{{ $sp->id }}" {{ $internationalCase->assigned_specialist_id == $sp->id ? 'selected' : '' }}>{{ $sp->name }}</option>
                    @endforeach
                </select>
                <select name="duration_minutes" required class="mc-control text-xs">
                    @foreach([15, 30, 45, 60, 90, 120] as $d)
                        <option value="{{ $d }}" {{ $d === 30 ? 'selected' : '' }}>{{ $d }} Minutes</option>
                    @endforeach
                </select>
                <input type="date" name="appointment_date" min="{{ date('Y-m-d') }}" required class="mc-control text-xs">
                <input type="time" name="appointment_time_slot" value="14:00" required class="mc-control text-xs">
                <input type="url" name="meeting_link" placeholder="Video Meeting URL (Optional)" class="mc-control text-xs">
                <div class="sm:col-span-3 flex justify-end">
                    <x-ui.button type="submit" variant="secondary" size="sm" icon="calendar-plus">Confirm International Appointment</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <!-- Preliminary Quotations + Real PDF Download -->
        @can('quotations.draft_send')
        <x-ui.card padding="p-6" class="space-y-4">
            <h2 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-3">Prepare Preliminary Quotation (Requires Clinical Approval)</h2>
            <form action="{{ route('admin.quotations.store', $internationalCase) }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <x-ui.select name="currency_code" label="Currency">
                        @foreach(['USD', 'GBP', 'AED', 'SAR', 'EUR', 'PKR'] as $c)
                            <option value="{{ $c }}" {{ $internationalCase->preferred_currency === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.input type="date" name="valid_until" label="Valid Until" :value="now()->addDays(30)->toDateString()" required />
                    <x-ui.input type="number" step="0.01" name="discount_amount" label="Discount" value="0" />
                </div>
                <div class="grid grid-cols-12 gap-2">
                    <input type="text" name="items[0][description]" required placeholder="Procedure / Package Description" class="col-span-6 mc-control text-xs">
                    <input type="number" name="items[0][quantity]" value="1" min="1" required class="col-span-2 mc-control text-xs">
                    <input type="number" step="0.01" name="items[0][unit_price]" required placeholder="Unit Price" class="col-span-4 mc-control text-xs">
                </div>
                <textarea name="clinical_assumptions" rows="2" placeholder="Clinical assumptions & inclusions/exclusions..." class="mc-control text-xs"></textarea>
                <x-ui.button type="submit" variant="primary" size="sm" icon="file-plus">Create Quotation Draft</x-ui.button>
            </form>
        </x-ui.card>
        @endcan

        <x-ui.card padding="p-6" class="space-y-4">
            <h2 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-3">Quotation Versions, Approval &amp; PDF Generation</h2>
            @forelse($internationalCase->quotations as $q)
            <div class="p-4 rounded-2xl bg-[#F7F5F0] border border-[#E6E9E5] space-y-3 text-xs">
                <div class="flex justify-between items-center">
                    <strong class="font-mono text-[#063833]">{{ $q->quote_no }}</strong>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.quotations.pdf', $q) }}" class="text-[#063833] font-bold hover:underline">Download PDF</a>
                        <x-ui.badge variant="teal">{{ strtoupper(str_replace('_', ' ', $q->status)) }}</x-ui.badge>
                    </div>
                </div>
                <div class="font-extrabold text-base text-[#182B28]">{{ $q->currency_code }} {{ number_format((float) $q->total_amount, 2) }} <span class="text-xs font-normal text-[#53615D]">(Valid until {{ $q->valid_until?->format('M d, Y') }})</span></div>
                <div class="flex flex-wrap gap-2">
                    @can('quotations.verify_clinical')
                        @if(in_array($q->status, ['draft', 'pending_clinical_review'], true))
                        <form action="{{ route('admin.quotations.verify', $q) }}" method="POST">@csrf
                            <x-ui.button type="submit" variant="secondary" size="sm" icon="stethoscope">1. Clinically Verify</x-ui.button>
                        </form>
                        @endif
                    @endcan
                    @can('quotations.approve_commercial')
                        @if($q->clinically_verified_at && in_array($q->status, ['pending_approval', 'approved'], true))
                        <form action="{{ route('admin.quotations.approve', $q) }}" method="POST">@csrf
                            <x-ui.button type="submit" variant="primary" size="sm" icon="check-circle">2. Approve &amp; Issue Link</x-ui.button>
                        </form>
                        @endif
                    @endcan
                </div>
            </div>
            @empty
            <p class="text-xs text-[#53615D]">No quotations drafted yet.</p>
            @endforelse
        </x-ui.card>

        <!-- Internal Encrypted Notes -->
        <x-ui.card padding="p-6" class="space-y-4 text-xs">
            <h2 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-3">Internal Staff Notes (Encrypted)</h2>
            <form action="{{ route('admin.international.notes.store', $internationalCase) }}" method="POST" class="flex gap-2">
                @csrf
                <input type="text" name="body" required placeholder="Add internal coordination note..." class="mc-control text-xs flex-1">
                <x-ui.button type="submit" variant="secondary" size="sm">Add Note</x-ui.button>
            </form>
            <div class="space-y-2">
                @forelse($internationalCase->notes as $n)
                <div class="p-3 rounded-xl bg-[#F7F5F0] border border-[#E6E9E5]">
                    <div class="flex justify-between text-[11px] text-[#53615D] mb-1">
                        <strong class="text-[#182B28]">{{ $n->author?->name ?? 'Staff' }} ({{ strtoupper($n->note_type) }})</strong>
                        <span>{{ $n->created_at?->diffForHumans() }}</span>
                    </div>
                    <p class="text-[#182B28]">{{ $n->body_enc }}</p>
                </div>
                @empty
                <p class="text-[#53615D]">No internal notes yet.</p>
                @endforelse
            </div>
        </x-ui.card>
    </div>
</div>
@endsection
