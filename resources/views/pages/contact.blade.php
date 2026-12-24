@extends('layouts.app')

@section('title', 'Contact & Patient Enquiry | Maxcare Clinics Rawalpindi')

@section('content')
@php
    $waDigits = \App\Models\ClinicSetting::whatsappDigits();
    $openSummary = $clinicHoursSummary['open_summary'] ?? 'Saturday – Thursday: 10:00 AM – 10:00 PM';
    $closedSummary = $clinicHoursSummary['closed_summary'] ?? 'Friday: Closed';
@endphp

<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14 lg:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        <x-ui.breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Contact & Enquiry']]" />
        <x-ui.badge variant="teal">Patient Support &amp; Callback Desk</x-ui.badge>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">Contact Maxcare Clinics</h1>
        <p class="text-sm text-[#53615D]">{{ $openSummary }} &bull; <span class="text-[#A70000] font-semibold">{{ $closedSummary }}</span></p>
    </div>
</section>

<section class="py-16 bg-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10">
        <div class="lg:col-span-7">
            <x-ui.card padding="p-6 sm:p-8" class="space-y-6">
                <div>
                    <h2 class="text-2xl font-bold text-[#182B28]">Request a Clinical Callback / Enquiry</h2>
                    <p class="text-xs text-[#53615D] mt-1">All patient enquiries are logged privately in our encrypted CRM and assigned to our reception desk.</p>
                </div>

                @if($errors->any())
                    <x-ui.alert variant="danger" title="Please check the form">
                        @foreach($errors->all() as $e) <div>&bull; {{ $e }}</div> @endforeach
                    </x-ui.alert>
                @endif

                <form action="{{ route('inquiry.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="text" name="website_hp" class="hidden" tabindex="-1" autocomplete="off">
                    <input type="hidden" name="utm_source" value="{{ request('utm_source') }}">
                    <input type="hidden" name="utm_campaign" value="{{ request('utm_campaign') }}">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.input id="inq-name" name="patient_name" label="Full Name" :value="old('patient_name')" required placeholder="e.g. Ayesha Khan" />
                        <x-ui.input id="inq-phone" name="patient_phone" type="tel" label="Phone / WhatsApp" :value="old('patient_phone')" required placeholder="+92 300 1234567" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.input id="inq-email" name="email" type="email" label="Email Address" :value="old('email')" placeholder="name@example.com" />
                        <x-ui.select id="inq-type" name="enquiry_type" label="Enquiry Type" :options="[
                            'general' => 'General Consultation',
                            'clinical' => 'Clinical Question',
                            'pricing' => 'Fee & Treatment Estimate',
                            'international' => 'International Patient Inquiry',
                            'camp' => 'Corporate / Community Camp',
                        ]" />
                    </div>

                    <x-ui.select id="inq-service" name="service_id" label="Treatment of Interest" placeholder="General / Not Sure Yet">
                        @foreach($services as $srv)
                            <option value="{{ $srv->id }}">{{ $srv->title }}</option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.textarea id="inq-msg" name="message" label="Your Message (Encrypted)" :rows="4" placeholder="How can our clinical desk help you?">{{ old('message') }}</x-ui.textarea>

                    <label class="flex items-start gap-2.5 text-xs text-[#53615D] cursor-pointer">
                        <input type="checkbox" name="consent_accepted" value="1" required class="mt-0.5 rounded border-[#CDD4CE] text-[#063833] focus:ring-[#063833]">
                        <span>I consent to Maxcare Clinics contacting me regarding this enquiry under the <a href="{{ route('legal.privacy') }}" class="text-[#063833] font-semibold underline">Privacy Policy</a>.</span>
                    </label>

                    <x-ui.button type="submit" variant="primary" size="lg" class="w-full" icon="send">Submit Enquiry</x-ui.button>
                </form>
            </x-ui.card>
        </div>

        <div class="lg:col-span-5 space-y-6">
            <div class="bg-[#063833] text-white rounded-2xl p-7 space-y-4">
                <x-ui.badge variant="gold">Rawalpindi Main Branch</x-ui.badge>
                <h3 class="mc-heading text-xl font-bold text-white">Clinic Reception &amp; Hours</h3>
                <p class="text-sm text-white/80 leading-relaxed">{{ $clinicSettings['address_street'] ?? 'Plot #153B, 4th Road, Satellite Town, Chandni Chowk, Rawalpindi' }}</p>
                <div class="text-xs space-y-1.5 pt-3 border-t border-white/15">
                    <div><strong class="text-white">Hours:</strong> {{ $openSummary }}</div>
                    <div class="text-[#C6A66B] font-semibold">{{ $closedSummary }}</div>
                    <div class="pt-2"><strong class="text-white">Mobile:</strong> {{ $clinicSettings['phone_mobile'] ?? '+92 300 0559132' }}</div>
                    <div><strong class="text-white">Email:</strong> {{ $clinicSettings['clinic_email'] ?? $clinicSettings['email_primary'] ?? 'info@maxcareclinics.pk' }}</div>
                </div>
                <div class="pt-2">
                    <x-ui.button href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener noreferrer" variant="whatsapp" size="sm" class="w-full" icon="message-circle">Chat on WhatsApp</x-ui.button>
                </div>
            </div>
            <div class="rounded-2xl overflow-hidden border border-[#E6E9E5] h-72 bg-[#F7F5F0]">
                <iframe title="Maxcare Clinics Location" src="{{ $clinicSettings['google_maps_embed'] ?? 'https://maps.google.com/maps?q=33.6331,73.0664&z=16&output=embed' }}" width="100%" height="100%" style="border:0;" loading="lazy"></iframe>
            </div>
        </div>
    </div>
</section>
@endsection
