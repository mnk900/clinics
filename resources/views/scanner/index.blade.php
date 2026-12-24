@extends('layouts.admin')

@section('title', 'QR Visitor Check-In Scanner')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6" x-data="qrScannerApp()">
    <x-ui.card class="lg:col-span-7 space-y-5" padding="p-6">
        <div class="border-b border-[#E6E9E5] pb-4 flex items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-[#182B28]">Scan Visitor or Appointment QR Pass</h1>
                <p class="text-xs text-[#53615D]">Verify tamper-proof HMAC tokens with instant duplicate check-in protection.</p>
            </div>
            <x-ui.button type="button" @click="toggleCamera()" variant="primary" size="sm" icon="camera">
                <span x-text="cameraOn ? 'Stop Camera' : 'Start Camera'"></span>
            </x-ui.button>
        </div>

        <div id="qr-reader" class="w-full rounded-2xl overflow-hidden bg-[#182B28] min-h-[240px] flex items-center justify-center text-xs text-white/70 border border-[#E6E9E5]">
            <span x-show="!cameraOn">Click "Start Camera" or enter a signed QR pass token below.</span>
        </div>

        <form @submit.prevent="verifyPayload(manualPayload)" class="flex flex-col sm:flex-row gap-2">
            <label for="manual-qr" class="sr-only">Manual QR token</label>
            <input id="manual-qr" type="text" x-model="manualPayload" placeholder="v1.<uuid>.<hmac>" class="mc-control font-mono text-xs flex-1">
            <x-ui.button type="submit" x-bind:disabled="verifying" variant="primary" size="md" icon="shield-check">Verify &amp; Check In</x-ui.button>
        </form>

        <div x-show="result" x-cloak class="p-5 rounded-2xl border text-sm space-y-2"
             :class="result?.scan_result === 'success' ? 'bg-[#ECFDF5] border-[#166534]/30 text-[#166534]' : (result?.scan_result === 'duplicate' ? 'bg-[#FFFBEB] border-[#C6A66B] text-[#92400E]' : 'bg-[#FDF2F2] border-[#A70000]/30 text-[#860000]')">
            <div class="font-extrabold uppercase text-xs tracking-wider" x-text="result?.scan_result"></div>
            <div class="font-bold" x-text="result?.message"></div>
            <template x-if="result?.data">
                <div class="text-xs pt-2 border-t border-black/10 space-y-1">
                    <div><strong>Visitor:</strong> <span x-text="result.data.visitor_name"></span> (<span class="font-mono" x-text="result.data.mrn"></span>)</div>
                    <div x-show="result.data.queue_number"><strong>Queue #:</strong> <span class="font-bold text-base" x-text="result.data.queue_number"></span></div>
                    <div x-show="result.data.reference_no"><strong>Appointment Ref:</strong> <span x-text="result.data.reference_no"></span></div>
                </div>
            </template>
        </div>
    </x-ui.card>

    @can('camps.register_walkin')
    <x-ui.card class="lg:col-span-5 space-y-4" padding="p-6">
        <div class="border-b border-[#E6E9E5] pb-3">
            <h2 class="text-lg font-bold text-[#182B28]">On-Site Walk-In Camp Registration</h2>
            <p class="text-xs text-[#53615D]">Instantly register and check in walk-in visitors to your assigned camp.</p>
        </div>
        <form action="{{ route('scanner.walkin') }}" method="POST" class="space-y-4">
            @csrf
            <x-ui.select name="camp_id" label="Active Assigned Camp" required>
                @forelse($camps as $camp)
                    <option value="{{ $camp->id }}">{{ $camp->title }} ({{ $camp->code }})</option>
                @empty
                    <option value="">No active assigned camps</option>
                @endforelse
            </x-ui.select>
            <x-ui.input name="full_name" label="Visitor Full Name" required />
            <x-ui.input name="phone" type="tel" label="Phone Number" required placeholder="+92 300 1234567" />
            <x-ui.button type="submit" variant="primary" size="lg" class="w-full" icon="user-plus">Register &amp; Check In Immediately</x-ui.button>
        </form>
    </x-ui.card>
    @endcan
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    function qrScannerApp() {
        let html5Qr = null;
        return {
            cameraOn: false,
            manualPayload: '',
            verifying: false,
            result: null,

            toggleCamera() {
                if (this.cameraOn && html5Qr) {
                    html5Qr.stop().then(() => { this.cameraOn = false; });
                    return;
                }
                if (!window.Html5Qrcode) return;
                html5Qr = new Html5Qrcode('qr-reader');
                html5Qr.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, (decoded) => {
                    this.manualPayload = decoded;
                    this.verifyPayload(decoded);
                }).then(() => { this.cameraOn = true; }).catch(() => { this.cameraOn = false; });
            },

            verifyPayload(payload) {
                if (!payload) return;
                this.verifying = true;
                fetch('{{ route('scanner.verify') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({ qr_payload: payload })
                })
                .then(res => res.json())
                .then(data => { this.verifying = false; this.result = data; })
                .catch(() => { this.verifying = false; this.result = { scan_result: 'error', message: 'Verification request failed.' }; });
            }
        }
    }
</script>
@endpush
