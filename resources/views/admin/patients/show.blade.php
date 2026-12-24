@extends('layouts.admin')

@section('title', 'Patient Record: ' . $patient->mrn)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-4 space-y-6">
        <x-ui.card padding="p-6" class="space-y-4">
            <div class="flex items-center justify-between">
                <x-ui.badge variant="teal">{{ $patient->mrn }}</x-ui.badge>
                <x-ui.badge variant="gold">{{ strtoupper($patient->patient_type) }}</x-ui.badge>
            </div>
            <h1 class="text-xl font-extrabold text-[#182B28]">{{ $patient->full_name }}</h1>
            <div class="text-xs text-[#53615D] space-y-1.5 pt-2 border-t border-[#E6E9E5]">
                <div><strong class="text-[#182B28]">Phone:</strong> {{ $patient->phone_e164 ?: 'N/A' }}</div>
                <div><strong class="text-[#182B28]">Email:</strong> {{ $patient->email ?: 'N/A' }}</div>
                <div><strong class="text-[#182B28]">Location:</strong> {{ $patient->city ?: '-' }}, {{ $patient->country_code }}</div>
                <div><strong class="text-[#182B28]">Consents Recorded:</strong> {{ $patient->consents->count() }}</div>
            </div>
        </x-ui.card>

        @if($canViewPhi)
        <x-ui.card padding="p-6" class="space-y-4">
            <h2 class="font-bold text-[#182B28] text-sm border-b border-[#E6E9E5] pb-2">Encrypted Clinical History (PHI)</h2>
            <form action="{{ route('admin.patients.clinical-notes', $patient) }}" method="POST" class="space-y-3">
                @csrf
                <x-ui.textarea name="medical_history" label="Medical History" :rows="3">{{ $patient->medical_history_enc }}</x-ui.textarea>
                <x-ui.textarea name="allergies" label="Allergies / Contraindications" :rows="2">{{ $patient->allergies_enc }}</x-ui.textarea>
                <x-ui.button type="submit" variant="primary" size="sm" class="w-full" icon="lock">Save Encrypted PHI</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card padding="p-6" class="space-y-4">
            <h2 class="font-bold text-[#182B28] text-sm border-b border-[#E6E9E5] pb-2">Private Clinical Vault</h2>
            <form action="{{ route('admin.patients.documents.upload', $patient) }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                @csrf
                <x-ui.select name="category" label="Document Type" :options="[
                    'opg_xray' => 'OPG X-Ray',
                    'cbct' => 'CBCT Scan',
                    'clinical_photo' => 'Clinical Photo',
                    'prescription' => 'Prescription',
                    'treatment_plan' => 'Treatment Plan',
                    'consent_form' => 'Signed Consent',
                ]" />
                <input type="file" name="document" required accept=".jpg,.jpeg,.png,.webp,.pdf" class="mc-control text-xs">
                <x-ui.button type="submit" variant="secondary" size="sm" class="w-full" icon="upload">Upload to Private Vault</x-ui.button>
            </form>
            <div class="space-y-2 pt-3 border-t border-[#E6E9E5] text-xs">
                @forelse($patient->documents as $doc)
                <div class="flex justify-between items-center bg-[#F7F5F0] p-2.5 rounded-xl border border-[#E6E9E5]">
                    <span class="font-semibold text-[#182B28]">{{ strtoupper($doc->category) }}</span>
                    <a href="{{ route('admin.documents.download', $doc) }}" class="text-[#063833] font-bold hover:underline">Download</a>
                </div>
                @empty
                <p class="text-[#53615D]">No private documents stored.</p>
                @endforelse
            </div>
        </x-ui.card>
        @endif
    </div>

    <div class="lg:col-span-8 space-y-6">
        <x-ui.card padding="p-6" class="space-y-4">
            <h2 class="font-bold text-[#182B28]">Appointments Timeline ({{ $patient->appointments->count() }})</h2>
            <div class="divide-y divide-[#E6E9E5] text-xs">
                @forelse($patient->appointments as $apt)
                <div class="py-3 flex justify-between items-center gap-3">
                    <div>
                        <strong class="font-mono text-[#063833]">{{ $apt->reference_no }}</strong> &bull;
                        <strong class="text-[#182B28]">{{ $apt->service?->title }}</strong>
                        <span class="text-[#53615D]">({{ $apt->appointment_date }} {{ $apt->appointment_time_slot }})</span>
                    </div>
                    <x-ui.badge variant="ivory">{{ strtoupper($apt->status) }}</x-ui.badge>
                </div>
                @empty
                <p class="text-[#53615D] py-4">No appointments recorded yet.</p>
                @endforelse
            </div>
        </x-ui.card>

        <x-ui.card padding="p-6" class="space-y-4">
            <h2 class="font-bold text-[#182B28]">International Cases ({{ $patient->internationalCases->count() }}) &amp; Camp Registrations ({{ $patient->campRegistrations->count() }})</h2>
            <div class="space-y-2.5 text-xs">
                @foreach($patient->internationalCases as $ic)
                <div class="p-3.5 bg-[#F7F5F0] border border-[#E6E9E5] rounded-xl flex justify-between items-center gap-3">
                    <span><strong class="font-mono text-[#063833]">{{ $ic->case_no }}</strong> ({{ $ic->origin_country_code }} / {{ $ic->preferred_currency }}) — <strong class="uppercase">{{ $ic->status }}</strong></span>
                    <x-ui.button :href="route('admin.international.show', $ic)" variant="secondary" size="sm">Manage</x-ui.button>
                </div>
                @endforeach
                @foreach($patient->campRegistrations as $cr)
                <div class="p-3.5 bg-[#F7F5F0] border border-[#E6E9E5] rounded-xl flex justify-between items-center gap-3">
                    <span><strong class="font-mono text-[#063833]">{{ $cr->registration_no }}</strong> — {{ $cr->camp?->title }}</span>
                    <x-ui.badge variant="teal">{{ strtoupper($cr->status) }}</x-ui.badge>
                </div>
                @endforeach
                @if($patient->internationalCases->isEmpty() && $patient->campRegistrations->isEmpty())
                    <p class="text-[#53615D]">No international cases or camp visits linked to this MRN.</p>
                @endif
            </div>
        </x-ui.card>
    </div>
</div>
@endsection
