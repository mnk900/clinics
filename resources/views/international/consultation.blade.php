@extends('layouts.app')

@section('title', 'Book an International Consultation | MAXCARE INTERNATIONAL')
@section('meta_description', 'Schedule an initial enquiry call, video consultation, phone consultation, records review, in-person consultation, or procedure appointment with MAXCARE INTERNATIONAL in PKT and your local time.')

@section('content')
<x-international.subnav />

<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14">
    <div class="max-w-4xl mx-auto px-4 space-y-4">
        <x-ui.breadcrumb :items="[
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'MAXCARE INTERNATIONAL', 'url' => route('international.index')],
            ['label' => 'Book an International Consultation'],
        ]" />
        <x-ui.badge variant="teal">Dual-Timezone Scheduling (PKT &amp; Local Time)</x-ui.badge>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">Book an International Consultation</h1>
        <p class="text-sm text-[#53615D] leading-relaxed">
            Choose your consultation format, specialist, preferred duration, and slot. Times are displayed in both <strong>Pakistan Standard Time (PKT, UTC+5)</strong> and your automatically detected local timezone.
        </p>
    </div>
</section>

<section class="py-14 bg-white" x-data="intlConsultScheduler()">
    <div class="max-w-4xl mx-auto px-4 space-y-6">

        <!-- Live Dual Timezone Bar -->
        <div class="bg-[#063833] text-white rounded-2xl p-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 text-xs">
            <div class="flex items-center gap-3">
                <i data-lucide="clock" aria-hidden="true" class="w-5 h-5 text-[#C6A66B] shrink-0"></i>
                <div>
                    <div class="text-white/70">Clinic Time — Pakistan Standard Time (PKT, UTC+5)</div>
                    <div class="font-bold text-sm text-white" x-text="pktNow"></div>
                </div>
            </div>
            <div class="sm:text-right">
                <div class="text-white/70">Your Local Time (<span x-text="visitorTz"></span>)</div>
                <div class="font-bold text-sm text-[#C6A66B]" x-text="localNow"></div>
            </div>
        </div>

        <x-ui.card padding="p-6 sm:p-8" class="space-y-6">
            @if($errors->any())
                <x-ui.alert variant="danger" title="Please resolve the following">
                    @foreach($errors->all() as $e) <div>&bull; {{ $e }}</div> @endforeach
                </x-ui.alert>
            @endif

            <form action="{{ route('international.consultation.store') }}" method="POST" class="space-y-5">
                @csrf
                <input type="text" name="website_hp" class="hidden" tabindex="-1" autocomplete="off">
                <input type="hidden" name="visitor_timezone" :value="visitorTz">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-ui.select name="appointment_type" label="Consultation / Appointment Type" required :options="$consultationTypes" />
                    <x-ui.select name="duration_minutes" label="Preferred Duration" :options="[
                        '15' => '15 Minutes (Brief Initial Call)',
                        '30' => '30 Minutes (Standard Consultation)',
                        '45' => '45 Minutes (Complex Case / Records Review)',
                        '60' => '60 Minutes (Comprehensive Multi-Disciplinary)',
                        '90' => '90 Minutes (Extended Procedure Planning)',
                    ]" selected="30" />

                    <x-ui.select name="specialist_id" label="Preferred Clinician" placeholder="Assign Best Matched Specialist">
                        @foreach($specialists as $sp)
                            <option value="{{ $sp->id }}">{{ $sp->name }} — {{ $sp->title }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select name="service_id" label="Treatment of Interest" placeholder="General / Multi-Procedure">
                        @foreach($services as $srv)
                            <option value="{{ $srv->id }}">{{ $srv->title }}</option>
                        @endforeach
                    </x-ui.select>

                    <div>
                        <label for="c-date" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28] mb-1.5">Preferred Date (PKT) <span class="text-[#A70000]">*</span></label>
                        <input id="c-date" type="date" name="appointment_date" x-model="dateVal" min="{{ date('Y-m-d') }}" required class="mc-control">
                    </div>
                    <div>
                        <label for="c-slot" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28] mb-1.5">Preferred Time Slot (PKT) <span class="text-[#A70000]">*</span></label>
                        <select id="c-slot" name="appointment_time_slot" x-model="slotVal" required class="mc-control">
                            @foreach(['10:00', '10:30', '11:00', '11:30', '12:00', '12:30', '14:00', '14:30', '15:00', '15:30', '16:00', '16:30', '17:00', '18:00', '19:00', '20:00', '21:00'] as $t)
                                <option value="{{ $t }}">{{ date('g:i A', strtotime($t)) }} PKT</option>
                            @endforeach
                        </select>
                        <p class="text-[11px] font-semibold text-[#063833] mt-1" x-text="'≈ ' + convertedLocalSlot() + ' (' + visitorTz + ')'"></p>
                    </div>
                </div>

                <div class="pt-3 border-t border-[#E6E9E5] grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-ui.input name="case_no" label="Existing Enquiry Reference (Optional)" :value="request('case_no', old('case_no'))" placeholder="e.g. INT-2026-XXXXXX" />
                    <x-ui.input name="full_name" label="Full Name" :value="old('full_name')" required />
                    <x-ui.input name="email" type="email" label="Email Address" :value="old('email')" required />
                    <x-ui.input name="phone" type="tel" label="WhatsApp / Phone (with Country Code)" :value="old('phone')" required placeholder="+44 7700 900123" />
                    <x-ui.select name="origin_country_code" label="Country of Residence" required :options="[
                        'GB' => 'United Kingdom (GB)',
                        'US' => 'United States (US)',
                        'AE' => 'United Arab Emirates (AE)',
                        'SA' => 'Saudi Arabia (SA)',
                        'CA' => 'Canada (CA)',
                        'AU' => 'Australia (AU)',
                        'DE' => 'Germany (DE)',
                        'PK' => 'Visiting Pakistan (PK)',
                    ]" />
                </div>

                <x-ui.textarea name="notes" label="Consultation Goals / Questions" :rows="3" placeholder="Mention your preferred video platform (WhatsApp Video / Zoom / Google Meet) or clinical questions...">{{ old('notes') }}</x-ui.textarea>

                <label class="flex items-start gap-2.5 text-xs text-[#53615D] cursor-pointer bg-[#F7F5F0] p-4 rounded-xl border border-[#E6E9E5]">
                    <input type="checkbox" name="consent_accepted" value="1" required class="mt-0.5 rounded border-[#CDD4CE] text-[#063833]">
                    <span>I acknowledge the <a href="{{ route('legal.privacy') }}" target="_blank" class="text-[#063833] font-semibold underline">Privacy Policy</a> and understand that submitting this consultation request is subject to clinician availability and coordinator confirmation.</span>
                </label>

                <x-ui.button type="submit" variant="primary" size="lg" class="w-full" icon="calendar">
                    Request International Consultation
                </x-ui.button>
            </form>
        </x-ui.card>
    </div>
</section>
@endsection

@push('scripts')
<script>
    function intlConsultScheduler() {
        return {
            visitorTz: Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC',
            dateVal: '{{ date('Y-m-d', strtotime('+2 days')) }}',
            slotVal: '14:00',
            pktNow: '',
            localNow: '',

            init() {
                this.tick();
                setInterval(() => this.tick(), 30000);
            },

            tick() {
                const now = new Date();
                this.pktNow = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Karachi', dateStyle: 'medium', timeStyle: 'short' }).format(now);
                this.localNow = new Intl.DateTimeFormat('en-GB', { timeZone: this.visitorTz, dateStyle: 'medium', timeStyle: 'short' }).format(now);
            },

            convertedLocalSlot() {
                if (!this.dateVal || !this.slotVal) return '';
                const dt = new Date(`${this.dateVal}T${this.slotVal}:00+05:00`);
                if (isNaN(dt.getTime())) return '';
                return new Intl.DateTimeFormat('en-GB', { timeZone: this.visitorTz, weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' }).format(dt);
            }
        }
    }
</script>
@endpush
