@extends('layouts.app')

@section('title', 'International Contact Desk | MAXCARE INTERNATIONAL')
@section('meta_description', 'Reach the MAXCARE INTERNATIONAL Patient Coordination Desk in Rawalpindi via WhatsApp, email, or structured online enquiry.')

@section('content')
@php
    $waDigits = \App\Models\ClinicSetting::whatsappDigits();
    $clinicPhone = $clinicSettings['phone_mobile'] ?? '+92 300 0559132';
    $clinicEmail = $clinicSettings['clinic_email'] ?? 'info@maxcareclinics.pk';
    $clinicAddress = $clinicSettings['address_street'] ?? 'Plot #153B, 4th Road, Satellite Town, Chandni Chowk, Rawalpindi';
    $openSummary = $clinicHoursSummary['open_summary'] ?? 'Saturday – Thursday: 10:00 AM – 10:00 PM';
    $closedSummary = $clinicHoursSummary['closed_summary'] ?? 'Friday: Closed';
@endphp

<x-international.subnav />

<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        <x-ui.breadcrumb :items="[
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'MAXCARE INTERNATIONAL', 'url' => route('international.index')],
            ['label' => 'International Contact'],
        ]" />
        <x-ui.badge variant="teal">International Coordination Desk</x-ui.badge>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">International Contact</h1>
        <p class="text-sm text-[#53615D]">Connect with our overseas patient coordinators for enquiries, record submission assistance, and consultation scheduling.</p>
    </div>
</section>

<section class="py-16 bg-white" x-data="{ tz: Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC', pkt: '', local: '' }" x-init="const u=()=>{const n=new Date(); pkt=new Intl.DateTimeFormat('en-GB',{timeZone:'Asia/Karachi',dateStyle:'medium',timeStyle:'short'}).format(n); local=new Intl.DateTimeFormat('en-GB',{timeZone:tz,dateStyle:'medium',timeStyle:'short'}).format(n);}; u(); setInterval(u,30000);">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-2 gap-8">
        <x-ui.card :ivory="true" padding="p-7" class="space-y-5">
            <h2 class="text-xl font-bold text-[#182B28]">Direct International Channels</h2>
            <div class="space-y-3 text-xs sm:text-sm text-[#53615D]">
                <div><strong class="text-[#182B28] block">Clinic Address</strong>{{ $clinicAddress }}</div>
                <div><strong class="text-[#182B28] block">International Phone / WhatsApp</strong><a href="tel:{{ preg_replace('/\s+/', '', $clinicPhone) }}" class="text-[#063833] font-semibold">{{ $clinicPhone }}</a></div>
                <div><strong class="text-[#182B28] block">Email Desk</strong><a href="mailto:{{ $clinicEmail }}" class="text-[#063833] font-semibold">{{ $clinicEmail }}</a></div>
                <div><strong class="text-[#182B28] block">Clinic Operating Hours (PKT, UTC+5)</strong>{{ $openSummary }} &bull; <span class="text-[#A70000] font-semibold">{{ $closedSummary }}</span></div>
            </div>
            <div class="flex flex-wrap gap-2.5 pt-2">
                <x-ui.button href="https://wa.me/{{ $waDigits }}?text={{ rawurlencode('Hello MAXCARE INTERNATIONAL! I am inquiring from overseas.') }}" target="_blank" rel="noopener noreferrer" variant="whatsapp" icon="message-circle">WhatsApp International Desk</x-ui.button>
                <x-ui.button :href="route('international.enquire')" variant="primary" icon="file-text">Submit Formal Enquiry</x-ui.button>
            </div>
        </x-ui.card>

        <div class="bg-[#063833] text-white rounded-2xl p-7 space-y-5 flex flex-col justify-between">
            <div class="space-y-4">
                <x-ui.badge variant="gold">Live Timezone Reference</x-ui.badge>
                <h2 class="mc-heading text-xl font-bold text-white">Clinic Time vs. Your Local Time</h2>
                <div class="space-y-3 text-xs bg-white/5 border border-white/15 rounded-xl p-4">
                    <div>
                        <span class="text-white/65 block">Rawalpindi Clinic (Pakistan Standard Time, UTC+5)</span>
                        <strong class="text-base text-white" x-text="pkt"></strong>
                    </div>
                    <div class="border-t border-white/10 pt-3">
                        <span class="text-white/65 block">Your Detected Timezone (<span x-text="tz"></span>)</span>
                        <strong class="text-base text-[#C6A66B]" x-text="local"></strong>
                    </div>
                </div>
            </div>
            <div class="space-y-2.5 pt-3 border-t border-white/15 text-xs text-white/80">
                <p>For clinical privacy, please do not send sensitive X-rays or medical reports over unencrypted chat. Use our encrypted intake form instead.</p>
                <a href="{{ route('international.consultation') }}" class="inline-flex items-center gap-2 bg-[#C6A66B] hover:bg-[#b59457] text-[#182B28] font-bold px-5 py-3 rounded-xl transition">Book a Video / Phone Consultation</a>
            </div>
        </div>
    </div>
</section>
@endsection
