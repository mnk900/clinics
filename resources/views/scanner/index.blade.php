@extends('layouts.admin')

@section('title', 'QR Visitor Check-In Scanner & Walk-In Desk')

@section('content')
<div class="space-y-6" x-data="qrScannerApp()">

    <!-- Connectivity & Offline Sync Banner (Module I) -->
    <div x-show="!isOnline || offlineQueue.length > 0" x-cloak
         class="rounded-2xl p-4 border flex flex-wrap items-center justify-between gap-3 text-xs"
         :class="!isOnline ? 'bg-[#FFFBEB] border-[#C6A66B] text-[#92400E]' : 'bg-[#EBF2F1] border-[#063833]/25 text-[#063833]'">
        <div class="flex items-center gap-2.5 font-semibold">
            <i data-lucide="wifi-off" aria-hidden="true" class="w-4 h-4 shrink-0" x-show="!isOnline"></i>
            <i data-lucide="refresh-cw" aria-hidden="true" class="w-4 h-4 shrink-0" x-show="isOnline"></i>
            <span x-show="!isOnline">OFFLINE MODE — Pending check-ins are queued locally (unverified until server synchronization). Pending: <strong x-text="offlineQueue.length"></strong></span>
            <span x-show="isOnline && offlineQueue.length > 0">Connection restored! <strong x-text="offlineQueue.length"></strong> offline scan(s) ready to synchronize idempotently.</span>
        </div>
        <x-ui.button type="button" x-show="isOnline && offlineQueue.length > 0" @click="syncOfflineQueue()" x-bind:disabled="syncing" variant="primary" size="sm" icon="refresh-cw">
            <span x-text="syncing ? 'Synchronizing...' : 'Sync Queue Now'"></span>
        </x-ui.button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Camera Scanner + 2-Step Verify & Confirm + Manual Search Fallback -->
        <div class="lg:col-span-7 space-y-6">
            <x-ui.card padding="p-6" class="space-y-5">
                <div class="border-b border-[#E6E9E5] pb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="text-lg font-bold text-[#182B28]">Onsite QR Check-In Scanner</h1>
                        <p class="text-xs text-[#53615D]">Works on Android, iPhone, tablets, and webcams. Select active camp to prevent wrong-camp check-ins.</p>
                    </div>
                    <x-ui.button type="button" @click="toggleCamera()" variant="primary" size="sm" icon="camera">
                        <span x-text="cameraOn ? 'Stop Camera' : 'Start Camera'"></span>
                    </x-ui.button>
                </div>

                <!-- Active Camp Selector (Detects Wrong Camp Scans) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label for="active-camp" class="block font-semibold text-[#182B28] mb-1">Active Camp Context</label>
                        <select id="active-camp" x-model="activeCampId" class="mc-control text-xs">
                            <option value="">Any Assigned Camp</option>
                            @foreach($camps as $camp)
                                <option value="{{ $camp->id }}">{{ $camp->title }} ({{ $camp->city }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <span class="inline-flex items-center gap-2 text-xs font-semibold px-3 py-2.5 rounded-xl bg-[#F7F5F0] border border-[#E6E9E5] w-full">
                            <span class="w-2.5 h-2.5 rounded-full" :class="isOnline ? 'bg-[#166534]' : 'bg-[#A70000]'"></span>
                            <span x-text="isOnline ? 'Connected to Maxcare Server' : 'Offline — Local Queue Active'"></span>
                        </span>
                    </div>
                </div>

                <div id="qr-reader" class="w-full rounded-2xl overflow-hidden bg-[#182B28] min-h-[240px] flex items-center justify-center text-xs text-white/75 border border-[#E6E9E5]">
                    <span x-show="!cameraOn">Tap "Start Camera" to scan visitor QR pass or enter token below.</span>
                </div>

                <!-- Manual Token Paste -->
                <form @submit.prevent="inspectPayload(manualPayload)" class="flex flex-col sm:flex-row gap-2">
                    <label for="manual-qr" class="sr-only">QR Pass Token</label>
                    <input id="manual-qr" type="text" x-model="manualPayload" placeholder="v1.<uuid>.<hmac>" class="mc-control font-mono text-xs flex-1">
                    <x-ui.button type="submit" x-bind:disabled="verifying" variant="secondary" size="md" icon="search">Inspect Pass</x-ui.button>
                </form>

                <!-- Step 1 Preview Card + Step 2 Confirm Check-In Button -->
                <div x-show="result" x-cloak class="p-5 rounded-2xl border text-sm space-y-3"
                     :class="{
                        'bg-[#ECFDF5] border-[#166534]/30 text-[#166534]': ['success', 'already_synced'].includes(result?.scan_result),
                        'bg-[#EBF2F1] border-[#063833]/30 text-[#182B28]': result?.scan_result === 'ready',
                        'bg-[#FFFBEB] border-[#C6A66B] text-[#92400E]': ['duplicate', 'queued_offline'].includes(result?.scan_result),
                        'bg-[#FDF2F2] border-[#A70000]/30 text-[#860000]': !['success', 'already_synced', 'ready', 'duplicate', 'queued_offline'].includes(result?.scan_result)
                     }">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-extrabold uppercase text-xs tracking-wider" x-text="(result?.scan_result || '').replace('_', ' ')"></span>
                        <span class="font-mono text-xs" x-text="result?.data?.registration_no || result?.data?.reference_no || ''"></span>
                    </div>
                    <div class="font-bold" x-text="result?.message"></div>

                    <template x-if="result?.data">
                        <div class="text-xs pt-2 border-t border-black/10 grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                            <div><strong>Visitor:</strong> <span x-text="result.data.visitor_name"></span></div>
                            <div><strong>MRN:</strong> <span class="font-mono" x-text="result.data.mrn"></span></div>
                            <div x-show="result.data.camp_title"><strong>Camp:</strong> <span x-text="result.data.camp_title"></span></div>
                            <div x-show="result.data.status"><strong>Status:</strong> <span class="uppercase font-semibold" x-text="result.data.status"></span></div>
                            <div x-show="result.data.specialty"><strong>Specialty:</strong> <span x-text="result.data.specialty"></span></div>
                            <div x-show="result.data.queue_number"><strong>Queue #:</strong> <span class="font-extrabold text-base" x-text="'#' + result.data.queue_number"></span></div>
                        </div>
                    </template>

                    <div x-show="result?.scan_result === 'ready'" class="pt-2">
                        <x-ui.button type="button" @click="confirmCheckIn()" x-bind:disabled="verifying" variant="primary" size="md" class="w-full" icon="check-circle">
                            Confirm Visitor Check-In
                        </x-ui.button>
                    </div>
                </div>
            </x-ui.card>

            <!-- Manual Fallback Search (Registration No or Mobile Number) -->
            <x-ui.card padding="p-6" class="space-y-4">
                <div class="border-b border-[#E6E9E5] pb-3">
                    <h2 class="text-base font-bold text-[#182B28]">Manual Fallback Search (Registration No or Mobile)</h2>
                    <p class="text-xs text-[#53615D]">Use when a visitor forgot their QR pass or their phone screen cannot be scanned.</p>
                </div>
                <form @submit.prevent="searchManual()" class="flex gap-2">
                    <input type="search" x-model="searchQuery" placeholder="Enter CR-2026... or +92 300..." class="mc-control text-xs flex-1">
                    <x-ui.button type="submit" variant="secondary" size="sm" icon="search">Search</x-ui.button>
                </form>
                <div x-show="searchResults.length > 0" x-cloak class="divide-y divide-[#E6E9E5] border border-[#E6E9E5] rounded-xl text-xs">
                    <template x-for="r in searchResults" :key="r.registration_id">
                        <div class="p-3 flex flex-wrap justify-between items-center gap-2 bg-[#F7F5F0]/50">
                            <div>
                                <strong class="font-mono text-[#063833]" x-text="r.registration_no"></strong> &bull;
                                <strong class="text-[#182B28]" x-text="r.visitor_name"></strong>
                                <div class="text-[#53615D]" x-text="r.camp_title + ' • ' + (r.phone || '') + ' • ' + r.status.toUpperCase()"></div>
                            </div>
                            <button type="button" x-show="r.status === 'registered'" @click="confirmById(r.registration_id)" class="bg-[#063833] text-white font-bold px-3 py-1.5 rounded-lg">Confirm Check-In</button>
                            <span x-show="r.status !== 'registered'" class="font-bold text-[#166534]" x-text="r.queue_number ? 'Checked In #' + r.queue_number : r.status.toUpperCase()"></span>
                        </div>
                    </template>
                </div>
            </x-ui.card>
        </div>

        <!-- Right: Walk-In Registration (Module E) -->
        @can('camps.register_walkin')
        <div class="lg:col-span-5 space-y-6">
            <x-ui.card padding="p-6" class="space-y-4">
                <div class="border-b border-[#E6E9E5] pb-3">
                    <h2 class="text-lg font-bold text-[#182B28]">Walk-In Visitor Registration</h2>
                    <p class="text-xs text-[#53615D]">Issues the same registration reference &amp; QR pass, checks visitor in, and tags them as Walk-In in analytics.</p>
                </div>

                @if(session('walkin_pass_url'))
                    <x-ui.alert variant="success" title="Walk-In QR Pass Ready">
                        <a href="{{ session('walkin_pass_url') }}" target="_blank" class="underline font-bold">Open / Print Walk-In QR Pass &rarr;</a>
                    </x-ui.alert>
                @endif

                <form action="{{ route('scanner.walkin') }}" method="POST" class="space-y-3.5 text-xs" x-data="{ walkMinor: false }">
                    @csrf
                    <x-ui.select name="camp_id" label="Active Assigned Camp" required>
                        @forelse($camps as $camp)
                            <option value="{{ $camp->id }}">{{ $camp->title }} ({{ $camp->code }})</option>
                        @empty
                            <option value="">No active assigned camps</option>
                        @endforelse
                    </x-ui.select>
                    <x-ui.input name="full_name" label="Visitor Full Name" required />
                    <x-ui.input name="phone" type="tel" label="Mobile Number" required placeholder="+92 300 1234567" />
                    <div class="grid grid-cols-2 gap-2">
                        <x-ui.input type="number" name="visitor_age" label="Age" min="1" max="120" />
                        <x-ui.select name="service_category_id" label="Specialty" placeholder="General">
                            @foreach($specialties as $sp)
                                <option value="{{ $sp->id }}">{{ $sp->title }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <label class="flex items-center gap-2 font-semibold text-[#182B28]">
                        <input type="checkbox" name="is_minor" value="1" x-model="walkMinor" class="rounded text-[#063833]"> Minor (requires guardian details)
                    </label>
                    <div x-show="walkMinor" x-cloak class="grid grid-cols-2 gap-2 bg-[#F7F5F0] p-3 rounded-xl border border-[#E6E9E5]">
                        <input type="text" name="guardian_name" placeholder="Guardian Name" class="mc-control text-xs">
                        <input type="tel" name="guardian_phone" placeholder="Guardian Phone" class="mc-control text-xs">
                    </div>
                    <x-ui.button type="submit" variant="primary" size="lg" class="w-full" icon="user-plus">Register Walk-In &amp; Check In</x-ui.button>
                </form>
            </x-ui.card>
        </div>
        @endcan
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    function qrScannerApp() {
        let html5Qr = null;
        const QUEUE_KEY = 'mc_offline_checkin_queue';
        const csrf = () => document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        return {
            cameraOn: false,
            isOnline: navigator.onLine,
            activeCampId: '{{ $camps->first()?->id ?? '' }}',
            manualPayload: '',
            verifying: false,
            syncing: false,
            result: null,
            searchQuery: '',
            searchResults: [],
            offlineQueue: JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]'),

            init() {
                window.addEventListener('online', () => { this.isOnline = true; if (this.offlineQueue.length) this.syncOfflineQueue(); });
                window.addEventListener('offline', () => { this.isOnline = false; });
            },

            saveQueue() {
                // Store ONLY opaque token + idempotency key — zero clinical/PII data cached locally!
                localStorage.setItem(QUEUE_KEY, JSON.stringify(this.offlineQueue));
            },

            toggleCamera() {
                if (this.cameraOn && html5Qr) {
                    html5Qr.stop().then(() => { this.cameraOn = false; });
                    return;
                }
                if (!window.Html5Qrcode) return;
                html5Qr = new Html5Qrcode('qr-reader');
                html5Qr.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, (decoded) => {
                    if (this.verifying || this.manualPayload === decoded) return;
                    this.manualPayload = decoded;
                    this.inspectPayload(decoded);
                }).then(() => { this.cameraOn = true; }).catch(() => { this.cameraOn = false; });
            },

            inspectPayload(payload) {
                if (!payload) return;
                if (!this.isOnline) {
                    this.queueOffline(payload);
                    return;
                }
                this.verifying = true;
                fetch('{{ route('scanner.inspect') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify({ qr_payload: payload, expected_camp_id: this.activeCampId || null })
                })
                .then(res => res.json())
                .then(data => { this.verifying = false; this.result = data; })
                .catch(() => { this.verifying = false; this.isOnline = false; this.queueOffline(payload); });
            },

            confirmCheckIn() {
                const payload = this.result?.data?.qr_payload || this.manualPayload;
                if (!payload) return;
                const idemKey = 'chk-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);
                if (!this.isOnline) {
                    this.queueOffline(payload, idemKey);
                    return;
                }
                this.verifying = true;
                fetch('{{ route('scanner.verify') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify({ qr_payload: payload, expected_camp_id: this.activeCampId || null, idempotency_key: idemKey })
                })
                .then(res => res.json())
                .then(data => { this.verifying = false; this.result = data; })
                .catch(() => { this.verifying = false; this.isOnline = false; this.queueOffline(payload, idemKey); });
            },

            queueOffline(payload, idemKey = null) {
                const key = idemKey || ('off-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8));
                if (!this.offlineQueue.some(i => i.qr_payload === payload)) {
                    this.offlineQueue.push({
                        idempotency_key: key,
                        qr_payload: payload,
                        expected_camp_id: this.activeCampId ? Number(this.activeCampId) : null
                    });
                    this.saveQueue();
                }
                this.result = {
                    scan_result: 'queued_offline',
                    message: 'Offline mode: QR scan queued locally for idempotent server verification when connection returns. NOT yet server-confirmed.'
                };
            },

            syncOfflineQueue() {
                if (!this.offlineQueue.length || this.syncing) return;
                this.syncing = true;
                fetch('{{ route('scanner.sync-offline') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify({ items: this.offlineQueue })
                })
                .then(res => res.json())
                .then(data => {
                    this.syncing = false;
                    this.offlineQueue = [];
                    this.saveQueue();
                    this.result = { scan_result: 'success', message: `Synchronized ${data.synced_count} offline scan(s) with server.` };
                })
                .catch(() => { this.syncing = false; });
            },

            searchManual() {
                if (this.searchQuery.length < 3) return;
                fetch(`{{ route('scanner.search') }}?q=${encodeURIComponent(this.searchQuery)}&camp_id=${encodeURIComponent(this.activeCampId || '')}`, { headers: { 'Accept': 'application/json' } })
                    .then(res => res.json())
                    .then(data => { this.searchResults = data.results || []; });
            },

            confirmById(regId) {
                fetch(`{{ url('/scanner/confirm') }}/${regId}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify({ expected_camp_id: this.activeCampId || null })
                })
                .then(res => res.json())
                .then(data => { this.result = data; this.searchManual(); });
            }
        }
    }
</script>
@endpush
