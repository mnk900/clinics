@extends('layouts.admin')

@section('title', 'Camp Operations & QR Kit: ' . $camp->code)

@section('content')
@php
    $regUrl = $camp->publicRegistrationUrl();
@endphp
<div class="space-y-6">
    <!-- Top Camp Summary + Module B QR Generation Kit -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <x-ui.card class="lg:col-span-8 space-y-5" padding="p-6">
            <div class="flex flex-wrap justify-between items-start gap-4 border-b border-[#E6E9E5] pb-4">
                <div>
                    <div class="flex items-center gap-2">
                        <x-ui.badge variant="teal">{{ $camp->code }}</x-ui.badge>
                        <x-ui.badge variant="gold">{{ $camp->statusLabel() }}</x-ui.badge>
                    </div>
                    <h1 class="text-xl font-extrabold text-[#182B28] mt-1.5">{{ $camp->title }}</h1>
                    <p class="text-xs text-[#53615D]">{{ $camp->venue_name }}, {{ $camp->venue_address }}, {{ $camp->city }}</p>
                </div>

                @can('camps.manage')
                <form action="{{ route('admin.camps.status', $camp) }}" method="POST" class="flex gap-2 items-center text-xs">
                    @csrf
                    <select name="status" class="mc-control py-1.5 text-xs">
                        @foreach(\App\Models\Camp::STATUSES as $sk => $sl)
                            <option value="{{ $sk }}" {{ $camp->status === $sk ? 'selected' : '' }}>{{ $sl }}</option>
                        @endforeach
                    </select>
                    <x-ui.button type="submit" variant="secondary" size="sm">Update Status</x-ui.button>
                </form>
                @endcan
            </div>

            <!-- Staff Assignment -->
            @can('camps.manage')
            <div class="space-y-2.5 text-xs">
                <strong class="text-[#182B28] uppercase tracking-wider">Assigned Camp Staff ({{ $camp->staffAssignments->count() }})</strong>
                <form action="{{ route('admin.camps.staff', $camp) }}" method="POST" class="flex flex-wrap gap-2 items-center">
                    @csrf
                    <select name="user_id" required class="mc-control text-xs py-2 sm:w-52">
                        <option value="">Assign Staff to Camp...</option>
                        @foreach($staffUsers as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                    <select name="assignment_role" class="mc-control text-xs py-2 sm:w-44">
                        <option value="registration_staff">Registration Staff</option>
                        <option value="clinician">Clinician</option>
                        <option value="triage">Triage</option>
                        <option value="manager">Manager</option>
                    </select>
                    <x-ui.button type="submit" variant="primary" size="sm">Assign Staff</x-ui.button>
                </form>
            </div>
            @endcan
        </x-ui.card>

        <!-- Module B: Digital QR Image, PNG Download, Printable Poster PDF, Campaign URL -->
        <x-ui.card class="lg:col-span-4 space-y-4 text-center" padding="p-6">
            <div class="space-y-1">
                <x-ui.badge variant="teal">Module B: Camp QR Kit</x-ui.badge>
                <p class="text-[11px] text-[#53615D]">Zero internal DB IDs or PII exposed.</p>
            </div>
            <div class="bg-[#F7F5F0] p-4 rounded-2xl border border-[#E6E9E5] inline-flex flex-col items-center">
                <div id="camp-qr-box" class="bg-white p-2 rounded-xl border border-[#E6E9E5]"></div>
            </div>
            <div class="text-[11px] font-mono break-all bg-[#F7F5F0] p-2.5 rounded-xl border border-[#E6E9E5] text-[#063833]">
                {{ $regUrl }}
            </div>
            <div class="flex gap-2">
                <x-ui.button type="button" onclick="downloadCampQrPng()" variant="secondary" size="sm" class="w-1/2" icon="download">Download PNG</x-ui.button>
                <x-ui.button :href="route('admin.camps.poster', $camp)" variant="primary" size="sm" class="w-1/2" icon="file-text">Poster PDF</x-ui.button>
            </div>
        </x-ui.card>
    </div>

    <!-- Camp Visitors & Module G Consultation Outcomes -->
    <x-ui.table :headers="['Reg No / Queue / Source', 'Visitor (MRN)', 'Attendance', 'Consultation Outcome & Clinic Referral']">
        @forelse($camp->registrations as $reg)
        <tr class="hover:bg-[#F7F5F0]/60 transition">
            <td class="py-3.5 px-4 text-xs">
                <div class="font-mono font-bold text-[#063833]">
                    {{ $reg->registration_no }}
                    @if($reg->queue_number) <span class="text-[#182B28]">#{{ $reg->queue_number }}</span> @endif
                </div>
                <x-ui.badge variant="ivory" class="mt-1">{{ strtoupper(str_replace('_', ' ', $reg->registration_source)) }}</x-ui.badge>
            </td>
            <td class="py-3.5 px-4 text-xs">
                <strong class="text-[#182B28]">{{ $reg->patient?->full_name }}</strong>
                <div class="text-[#53615D]">{{ $reg->patient?->mrn }} &bull; {{ $reg->patient?->phone_e164 }}</div>
                @if($reg->is_minor)
                    <div class="text-[11px] text-[#8B6E36] font-semibold">Minor — Guardian: {{ $reg->guardian_name }} ({{ $reg->guardian_phone }})</div>
                @endif
            </td>
            <td class="py-3.5 px-4 text-xs space-y-1">
                <x-ui.badge :variant="$reg->status === 'cancelled' ? 'red' : ($reg->checked_in_at ? 'success' : 'gold')">
                    {{ strtoupper(str_replace('_', ' ', $reg->status)) }}
                </x-ui.badge>
                @if($reg->checked_in_at)
                    <div class="text-[11px] text-[#166534] font-semibold">{{ $reg->checked_in_at->format('M d, g:i A') }}</div>
                    <div class="text-[10px] text-[#53615D]">By: {{ $reg->checkedInByUser?->name ?? 'Staff' }}</div>
                @endif
                @can('camps.manage')
                    @if($reg->status !== 'cancelled')
                    <form action="{{ route('admin.camps.registrations.cancel', $reg) }}" method="POST" class="pt-1">@csrf
                        <button type="submit" onclick="return confirm('Cancel this registration and revoke its QR pass?')" class="text-[11px] text-[#A70000] font-semibold hover:underline">Cancel Reg</button>
                    </form>
                    @endif
                @endcan
            </td>
            <td class="py-3.5 px-4 space-y-2 text-xs">
                @can('camps.screenings.manage')
                <form action="{{ route('admin.camps.screening', $reg) }}" method="POST" class="flex flex-wrap gap-1.5">
                    @csrf
                    <input type="text" name="screening_notes" value="{{ $reg->screening?->screening_notes_enc }}" required placeholder="Encrypted clinical outcome notes..." class="mc-control py-1.5 px-2.5 text-xs w-44">
                    <select name="specialist_id" class="mc-control py-1.5 px-2 text-xs w-36">
                        <option value="">Doctor...</option>
                        @foreach($doctors as $d)
                            <option value="{{ $d->id }}" {{ $reg->screening?->specialist_id == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                        @endforeach
                    </select>
                    <select name="outcome_status" class="mc-control py-1.5 px-2 text-xs w-44">
                        @foreach(\App\Models\CampRegistration::FOLLOW_UP_OUTCOMES as $ok => $ol)
                            @if($ok !== 'none')
                            <option value="{{ $ok }}" {{ ($reg->follow_up_status ?: 'consultation_completed') === $ok ? 'selected' : '' }}>{{ $ol }}</option>
                            @endif
                        @endforeach
                    </select>
                    <select name="urgency_level" class="mc-control py-1.5 px-2 text-xs w-24">
                        <option value="routine">Routine</option>
                        <option value="priority">Priority</option>
                        <option value="urgent">Urgent</option>
                    </select>
                    <x-ui.button type="submit" variant="secondary" size="sm">Save Outcome</x-ui.button>
                </form>
                @endcan
                @can('camps.refer_to_clinic')
                    @if(! $reg->referral_enquiry_id)
                    <form action="{{ route('admin.camps.refer', $reg) }}" method="POST" class="inline">@csrf
                        <x-ui.button type="submit" variant="primary" size="sm">Refer to Clinic CRM</x-ui.button>
                    </form>
                    @else
                    <x-ui.badge variant="success">Referred ({{ $reg->referralEnquiry?->reference_no }})</x-ui.badge>
                    @endif
                @endcan
            </td>
        </tr>
        @empty
        <tr><td colspan="4" class="p-6"><x-ui.empty-state icon="users" title="No Camp Registrations Yet" description="Share the QR poster above or register walk-in visitors on the Scanner Desk." /></td></tr>
        @endforelse
    </x-ui.table>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
    if (window.QRCode) {
        new QRCode(document.getElementById('camp-qr-box'), {
            text: @js($regUrl),
            width: 170,
            height: 170,
            correctLevel: QRCode.CorrectLevel.M
        });
    }
    function downloadCampQrPng() {
        const canvas = document.querySelector('#camp-qr-box canvas');
        if (!canvas) return;
        const a = document.createElement('a');
        a.href = canvas.toDataURL('image/png');
        a.download = '{{ $camp->code }}-registration-qr.png';
        a.click();
    }
</script>
@endpush
