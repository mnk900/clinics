@extends('layouts.app')

@section('title', 'International Patient FAQs | MAXCARE INTERNATIONAL')
@section('meta_description', 'Answers to common questions about remote consultations, medical record security, multi-currency preliminary quotations, and visiting Rawalpindi.')

@push('structured_data')
@if($faqs->isNotEmpty())
@php
    $intlFaqNode = \App\Services\StructuredDataService::faqPageNode($faqs, route('international.faqs'));
@endphp
@if($intlFaqNode)
<script type="application/ld+json">{!! \App\Services\StructuredDataService::encodeGraph([$intlFaqNode]) !!}</script>
@endif
@endif
@endpush

@section('content')
<x-international.subnav />

<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        <x-ui.breadcrumb :items="[
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'MAXCARE INTERNATIONAL', 'url' => route('international.index')],
            ['label' => 'International FAQs'],
        ]" />
        <x-ui.badge variant="gold">Overseas Patient Guidance</x-ui.badge>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">International Patient FAQs</h1>
        <p class="text-sm text-[#53615D]">Verified clinical and logistical answers for patients traveling to MAXCARE Clinics from abroad.</p>
    </div>
</section>

<section class="py-16 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8" x-data="{ openIdx: 0 }">
        @if($faqs->isEmpty())
            <x-ui.empty-state icon="help-circle" title="FAQs Being Updated" description="Please contact our international patient coordinator directly with any clinical or travel questions." />
        @else
            <div class="divide-y divide-[#E6E9E5] border border-[#E6E9E5] rounded-2xl bg-white overflow-hidden">
                @foreach($faqs as $idx => $faq)
                <div>
                    <button type="button" @click="openIdx = openIdx === {{ $idx }} ? null : {{ $idx }}" :aria-expanded="openIdx === {{ $idx }}" class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 hover:bg-[#F7F5F0]/60 transition">
                        <span class="font-bold text-sm text-[#182B28]">{{ $faq->question }}</span>
                        <i data-lucide="chevron-down" aria-hidden="true" class="w-4 h-4 text-[#063833] shrink-0 transition-transform" :class="openIdx === {{ $idx }} ? 'rotate-180' : ''"></i>
                    </button>
                    <div x-show="openIdx === {{ $idx }}" x-cloak class="px-6 pb-5 text-sm text-[#53615D] leading-relaxed">
                        {{ $faq->answer }}
                    </div>
                </div>
                @endforeach
            </div>
        @endif

        <div class="flex flex-wrap gap-3">
            <x-ui.button :href="route('international.enquire')" variant="primary" icon="file-text">Submit an International Enquiry</x-ui.button>
            <x-ui.button :href="route('international.contact')" variant="secondary" icon="mail">Contact International Desk</x-ui.button>
        </div>
    </div>
</section>
@endsection
