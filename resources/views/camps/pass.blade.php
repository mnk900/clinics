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
                <x-ui.badge variant="teal">Maxcare Camp Check-In Pass</x-ui.badge>
                <h1 class="text-xl font-extrabold text-[#182B28] pt-1">{{ $registration->camp->title }}</h1>
                <p class="text-xs text-[#53615D]">{{ $registration->camp->start_date->format('M d, Y') }} &bull; {{ $registration->camp->venue_name }}</p>
            </div>

            <!-- Signed Opaque QR Code (Zero PII Inside QR Payload!) -->
            <div class="bg-[#F7F5F0] p-5 rounded-2xl border border-[#E6E9E5] flex flex-col items-center justify-center space-y-3">
                <div id="qr-container" class="p-3 bg-white rounded-xl border border-[#E6E9E5]"></div>
                <code class="text-[10px] font-mono text-[#53615D] break-all">{{ $qrPayload }}</code>
            </div>

            <div class="text-left text-xs bg-[#F7F5F0] p-4 rounded-2xl border border-[#E6E9E5] space-y-2">
                <div class="flex justify-between"><span class="text-[#53615D]">Registration No</span><strong class="font-mono text-[#063833]">{{ $registration->registration_no }}</strong></div>
                <div class="flex justify-between"><span class="text-[#53615D]">Visitor</span><strong class="text-[#182B28]">{{ $registration->patient?->full_name }}</strong></div>
                <div class="flex justify-between"><span class="text-[#53615D]">MRN</span><strong class="font-mono text-[#182B28]">{{ $registration->patient?->mrn }}</strong></div>
                <div class="flex justify-between"><span class="text-[#53615D]">Status</span><strong class="uppercase text-[#063833]">{{ str_replace('_', ' ', $registration->status) }}</strong></div>
            </div>

            <x-ui.button type="button" onclick="window.print()" variant="primary" size="md" class="w-full print:hidden" icon="printer">
                Save / Print QR Pass
            </x-ui.button>
        </x-ui.card>
    </div>
</section>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
    if (window.QRCode) {
        new QRCode(document.getElementById('qr-container'), {
            text: @js($qrPayload),
            width: 200,
            height: 200,
            correctLevel: QRCode.CorrectLevel.M
        });
    }
</script>
@endpush
@endsection
