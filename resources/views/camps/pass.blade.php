@extends('layouts.app')

@section('title', 'Personal QR Pass ' . $registration->registration_no . ' | Maxcare Clinics')

@section('content')
<section class="py-14 bg-[#F7F5F0] min-h-[80vh] flex items-center justify-center">
    <div class="max-w-md w-full mx-auto px-4">
        <x-ui.card padding="p-8" class="space-y-6 text-center">
            @if(session('info'))
                <x-ui.alert variant="info">{{ session('info') }}</x-ui.alert>
            @endif

            <div class="space-y-1.5">
                <x-ui.badge variant="teal">Maxcare Camp Attendance Pass</x-ui.badge>
                <h1 class="text-xl font-extrabold text-[#182B28] pt-1">{{ $registration->camp->title }}</h1>
                <p class="text-xs text-[#53615D]">{{ $registration->camp->start_date->format('M d, Y') }} &bull; {{ $registration->camp->venue_name }}, {{ $registration->camp->city }}</p>
            </div>

            <!-- Signed Opaque QR Code (Zero Internal IDs or PII Inside QR Payload!) -->
            <div class="bg-[#F7F5F0] p-5 rounded-2xl border border-[#E6E9E5] flex flex-col items-center justify-center space-y-3">
                <div id="qr-container" class="p-3 bg-white rounded-xl border border-[#E6E9E5]"></div>
                <code class="text-[10px] font-mono text-[#53615D] break-all">{{ $qrPayload }}</code>
            </div>

            <div class="text-left text-xs bg-[#F7F5F0] p-4 rounded-2xl border border-[#E6E9E5] space-y-2">
                <div class="flex justify-between"><span class="text-[#53615D]">Registration No</span><strong class="font-mono text-[#063833]">{{ $registration->registration_no }}</strong></div>
                <div class="flex justify-between"><span class="text-[#53615D]">Visitor</span><strong class="text-[#182B28]">{{ $registration->patient?->full_name }}</strong></div>
                <div class="flex justify-between"><span class="text-[#53615D]">MRN</span><strong class="font-mono text-[#182B28]">{{ $registration->patient?->mrn }}</strong></div>
                @if($registration->serviceCategory)
                    <div class="flex justify-between"><span class="text-[#53615D]">Specialty</span><strong class="text-[#182B28]">{{ $registration->serviceCategory->title }}</strong></div>
                @endif
                @if($registration->preferred_time_slot)
                    <div class="flex justify-between"><span class="text-[#53615D]">Preferred Slot</span><strong class="text-[#182B28]">{{ $registration->preferred_time_slot }}</strong></div>
                @endif
                <div class="flex justify-between"><span class="text-[#53615D]">Attendance Status</span><strong class="uppercase text-[#063833]">{{ str_replace('_', ' ', $registration->status) }}</strong></div>
            </div>

            <p class="text-[11px] text-[#53615D] leading-relaxed">
                This QR pass confirms camp attendance registration only; it is not a confirmed clinic appointment.
            </p>

            <div class="flex gap-2 print:hidden">
                <x-ui.button type="button" onclick="downloadPassPng()" variant="secondary" size="md" class="w-1/2" icon="download">Save PNG</x-ui.button>
                <x-ui.button type="button" onclick="window.print()" variant="primary" size="md" class="w-1/2" icon="printer">Print Pass</x-ui.button>
            </div>
        </x-ui.card>
    </div>
</section>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
    if (window.QRCode) {
        new QRCode(document.getElementById('qr-container'), {
            text: @js($qrPayload),
            width: 210,
            height: 210,
            correctLevel: QRCode.CorrectLevel.M
        });
    }
    function downloadPassPng() {
        const canvas = document.querySelector('#qr-container canvas');
        if (!canvas) return;
        const a = document.createElement('a');
        a.href = canvas.toDataURL('image/png');
        a.download = '{{ $registration->registration_no }}-qr-pass.png';
        a.click();
    }
</script>
@endpush
@endsection
