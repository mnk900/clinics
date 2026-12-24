@extends('layouts.app')

@section('title', 'Enquiry Reference ' . $case->case_no . ' | MAXCARE INTERNATIONAL')

@section('content')
<x-international.subnav />

<section class="py-14 bg-[#F7F5F0] min-h-[75vh]">
    <div class="max-w-3xl mx-auto px-4 space-y-6">
        <x-ui.card padding="p-6 sm:p-10" class="space-y-6">
            <div class="text-center space-y-3">
                <div class="w-14 h-14 rounded-full bg-[#ECFDF5] text-[#166534] border border-[#166534]/20 mx-auto flex items-center justify-center">
                    <i data-lucide="check-circle-2" aria-hidden="true" class="w-7 h-7"></i>
                </div>
                <x-ui.badge variant="teal">Unique Enquiry Reference: {{ $case->case_no }}</x-ui.badge>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#182B28]">International Enquiry Confirmed</h1>
            </div>

            <!-- Mandatory Clinical Disclaimer Verbatim -->
            <x-ui.alert variant="warning" title="Important Clinical Notice">
                {{ __('international.confirmation_disclaimer') }}
            </x-ui.alert>

            <div class="bg-[#F7F5F0] rounded-2xl p-5 border border-[#E6E9E5] grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div><span class="text-[#53615D] block">Reference Number</span><strong class="font-mono text-sm text-[#063833]">{{ $case->case_no }}</strong></div>
                <div><span class="text-[#53615D] block">Current Status</span><strong class="text-[#182B28]">{{ $case->statusLabel() }}</strong></div>
                <div><span class="text-[#53615D] block">Patient</span><strong class="text-[#182B28]">{{ $case->patient?->full_name }} ({{ $case->patient?->mrn }})</strong></div>
                <div><span class="text-[#53615D] block">Uploaded Records in Private Vault</span><strong class="text-[#182B28]">{{ $case->documents->count() }} file(s)</strong></div>
            </div>

            <div class="flex flex-wrap gap-3">
                <x-ui.button :href="route('international.consultation', ['case_no' => $case->case_no])" variant="primary" size="md" icon="video">Book International Consultation</x-ui.button>
                @if($case->whatsapp_ack_opt_in)
                    <x-ui.button :href="$waAckUrl" target="_blank" rel="noopener noreferrer" variant="whatsapp" size="md" icon="message-circle">Confirm Reference on WhatsApp</x-ui.button>
                @endif
            </div>
        </x-ui.card>

        <!-- Step 3: Securely Upload Additional Medical Records -->
        <x-ui.card padding="p-6 sm:p-8" class="space-y-4">
            <div class="border-b border-[#E6E9E5] pb-3">
                <h2 class="text-lg font-bold text-[#182B28]">Step 3: Upload Additional Medical Records (Encrypted Private Vault)</h2>
                <p class="text-xs text-[#53615D]">Upload X-rays, CBCT scans, clinical photographs, or medical reports directly to case <strong class="font-mono text-[#063833]">{{ $case->case_no }}</strong>.</p>
            </div>

            <form action="{{ $uploadAction }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.select name="document_category" label="Document Category" required :options="[
                        'opg_xray' => 'X-Rays (OPG / Dental / Medical)',
                        'cbct' => 'CBCT Scan / Imaging',
                        'clinical_photo' => 'Clinical Photographs',
                        'medical_report' => 'Medical Reports / Lab Results',
                        'other_approved' => 'Other Approved Documents',
                    ]" />
                    <div class="space-y-1.5">
                        <label for="more-files" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">Files (JPG, PNG, WEBP, PDF — Max 10 MB)</label>
                        <input id="more-files" type="file" name="attachments[]" multiple required accept=".jpg,.jpeg,.png,.webp,.pdf" class="mc-control text-xs">
                    </div>
                </div>
                <x-ui.button type="submit" variant="secondary" size="md" icon="lock">Upload Encrypted Records</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</section>
@endsection
