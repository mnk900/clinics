@extends('layouts.app')

@section('title', $page?->meta_title ?: 'About MAXCARE Clinics | Rawalpindi Healthcare')
@section('meta_description', $page?->meta_description ?: 'Learn about MAXCARE Clinics in Satellite Town, Rawalpindi — our specialties, clinical governance standards, and patient-first care.')
@section('canonical_url', $page?->canonical_url ?: route('about.index'))
@section('og_title', $page?->og_title ?: ($page?->meta_title ?: 'About MAXCARE Clinics'))
@section('og_description', $page?->og_description ?: ($page?->meta_description ?: 'Patient-first clinical care in Rawalpindi.'))
@if($page?->og_image_path)
    @section('og_image', asset($page->og_image_path))
@endif

@section('content')
@php
    $openSummary = $clinicHoursSummary['open_summary'] ?? 'Saturday – Thursday: 10:00 AM – 10:00 PM';
    $closedSummary = $clinicHoursSummary['closed_summary'] ?? 'Friday: Closed';
    $clinicAddress = $clinicSettings['address_street'] ?? 'Plot #153B, 4th Road, Satellite Town, Chandni Chowk, Rawalpindi';
@endphp

<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14 lg:py-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
        <x-ui.breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'About MAXCARE']]" />
        <x-ui.badge variant="gold">Clinical Governance &amp; Patient Trust</x-ui.badge>
        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#182B28] max-w-3xl">
            {{ $page?->title ?: 'About MAXCARE Clinics' }}
        </h1>
        <p class="text-sm sm:text-base text-[#53615D] max-w-2xl leading-relaxed">
            {{ \App\Models\ClinicSetting::getValue('site_tagline', 'Care Comes First, Confidence Follows.') }} Dedicated clinical healthcare in Satellite Town, Rawalpindi.
        </p>
    </div>
</section>

<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <div class="lg:col-span-8 space-y-8">
            <x-ui.card padding="p-6 sm:p-9">
                @if($page?->body_html)
                    <article class="space-y-4 text-sm sm:text-base text-[#53615D] leading-relaxed [&_h2]:text-2xl [&_h2]:font-bold [&_h2]:text-[#182B28] [&_h2]:mt-6 [&_h2]:mb-2 [&_ul]:list-disc [&_ul]:pl-6 [&_ul]:space-y-1.5">
                        {!! $page->body_html !!}
                    </article>
                @else
                    <div class="space-y-4 text-sm sm:text-base text-[#53615D] leading-relaxed">
                        <h2 class="text-2xl font-bold text-[#182B28]">Care Comes First, Confidence Follows</h2>
                        <p>MAXCARE Clinics provides structured clinical consultations and procedures across Dental Care, Aesthetics &amp; Dermatology, and Hair Restoration in Rawalpindi.</p>
                    </div>
                @endif
            </x-ui.card>

            <!-- Clinical Governance Commitments -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach([
                    ['shield-check', 'Verified Clinical Information', 'All treatment details, specialist credentials, and clinical photography are published only after internal clinical review.'],
                    ['lock', 'Patient Privacy & Consent', 'Medical histories are encrypted at rest and patient photography requires explicit written consent that can be withdrawn at any time.'],
                    ['file-check', 'Transparent Fee Policies', 'Treatments display verified fees, starting estimates, or consultation-based pricing—never misleading zero-fee placeholders.'],
                    ['calendar-check', 'Accurate Schedule Availability', 'Online bookings reflect our verified clinic operating hours and specialist schedules in real time.'],
                ] as [$icon, $title, $desc])
                <x-ui.card :ivory="true" padding="p-5" class="space-y-2">
                    <div class="w-9 h-9 rounded-xl bg-[#063833] text-[#C6A66B] flex items-center justify-center">
                        <i data-lucide="{{ $icon }}" aria-hidden="true" class="w-4 h-4"></i>
                    </div>
                    <h3 class="text-sm font-bold text-[#182B28]">{{ $title }}</h3>
                    <p class="text-xs text-[#53615D] leading-relaxed">{{ $desc }}</p>
                </x-ui.card>
                @endforeach
            </div>
        </div>

        <aside class="lg:col-span-4 space-y-6">
            <x-ui.card :ivory="true" padding="p-6" class="space-y-4">
                <h2 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-3">Our Core Specialties</h2>
                <ul class="space-y-2.5 text-sm">
                    @foreach($categories as $cat)
                    <li>
                        <a href="{{ route('services.category', $cat->slug) }}" class="flex items-center justify-between text-[#182B28] hover:text-[#063833] font-semibold">
                            <span>{{ $cat->title }}</span>
                            <i data-lucide="arrow-right" aria-hidden="true" class="w-4 h-4 text-[#063833]"></i>
                        </a>
                    </li>
                    @endforeach
                </ul>
            </x-ui.card>

            <div class="bg-[#063833] text-white rounded-2xl p-6 space-y-4">
                <x-ui.badge variant="gold">Visit Rawalpindi HQ</x-ui.badge>
                <p class="text-xs text-white/85 leading-relaxed">{{ $clinicAddress }}</p>
                <div class="text-xs space-y-1 pt-2 border-t border-white/15">
                    <div class="font-semibold text-white">{{ $openSummary }}</div>
                    <div class="text-[#C6A66B] font-semibold">{{ $closedSummary }}</div>
                </div>
                <div class="pt-1 flex flex-col gap-2">
                    <a href="{{ route('booking.index') }}" class="text-center bg-[#C6A66B] hover:bg-[#b59457] text-[#182B28] font-bold text-xs py-3 rounded-xl transition">Book Appointment</a>
                    <a href="{{ route('contact.index') }}" class="text-center bg-white/10 hover:bg-white/15 border border-white/20 text-white font-semibold text-xs py-2.5 rounded-xl transition">Contact Clinic Desk</a>
                </div>
            </div>
        </aside>
    </div>
</section>
@endsection
