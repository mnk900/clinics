@extends('layouts.app')

@section('title', 'Patient Transformations | Maxcare Clinics Rawalpindi')
@section('meta_description', 'Consent-verified before-and-after patient transformations across Dental Care, Aesthetics & Dermatology, and Hair Restoration at Maxcare Clinics.')

@section('content')
<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14 lg:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
        <x-ui.breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Patient Transformations']]" />
        <x-ui.badge variant="teal">Written-Consent &amp; Clinician Verified</x-ui.badge>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">Patient Transformations</h1>
        <p class="text-sm sm:text-base text-[#53615D] max-w-2xl leading-relaxed">
            All clinical before-and-after cases displayed here are published strictly with documented written patient consent and clinical approval. Individual outcomes vary.
        </p>

        <!-- Treatment Category Filter -->
        @if(isset($categories) && $categories->isNotEmpty())
        <div class="flex flex-wrap gap-2 pt-1">
            <a href="{{ route('transformations.index') }}"
               class="px-4 py-2 rounded-xl text-xs font-semibold border transition {{ empty($selectedCategory) ? 'bg-[#063833] text-white border-[#063833]' : 'bg-white text-[#182B28] border-[#E6E9E5] hover:border-[#063833]' }}">
                All Specialties
            </a>
            @foreach($categories as $cat)
                <a href="{{ route('transformations.index', ['category' => $cat->slug]) }}"
                   class="px-4 py-2 rounded-xl text-xs font-semibold border transition {{ ($selectedCategory ?? '') === $cat->slug ? 'bg-[#063833] text-white border-[#063833]' : 'bg-white text-[#182B28] border-[#E6E9E5] hover:border-[#063833]' }}">
                    {{ $cat->title }}
                </a>
            @endforeach
        </div>
        @endif
    </div>
</section>

<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        @if($cases->isEmpty())
            <x-ui.empty-state
                icon="images"
                title="Cases Under Clinical &amp; Consent Review"
                description="Consent-verified patient transformations for this category are currently under clinical review."
            >
                <x-slot:action>
                    <x-ui.button :href="route('booking.index')" variant="primary" icon="calendar">Schedule a Private Consultation</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($cases as $case)
                <x-ui.card padding="p-5" class="space-y-4">
                    <div class="relative rounded-xl overflow-hidden aspect-[4/3] bg-[#F7F5F0] border border-[#E6E9E5]" x-data="{ sliderPos: 50 }">
                        <img src="{{ asset($case->before_image_path) }}" alt="{{ $case->before_alt_text ?: ($case->title . ' — Before Treatment') }}" loading="lazy" class="absolute inset-0 w-full h-full object-cover">
                        <div class="absolute inset-0 overflow-hidden" :style="'width: ' + sliderPos + '%'">
                            <img src="{{ asset($case->after_image_path) }}" alt="{{ $case->after_alt_text ?: ($case->title . ' — After Treatment') }}" loading="lazy" class="absolute inset-0 w-full h-full object-cover max-w-none" style="width: 100%;">
                        </div>
                        <div class="absolute top-0 bottom-0 w-0.5 bg-white z-10" :style="'left: ' + sliderPos + '%'">
                            <div class="absolute top-1/2 -translate-y-1/2 -translate-x-1/2 w-8 h-8 rounded-full bg-[#063833] text-white flex items-center justify-center border-2 border-white text-xs shadow">↔</div>
                        </div>
                        <input type="range" min="0" max="100" x-model="sliderPos" aria-label="Compare before and after for {{ $case->title }}" class="absolute inset-0 w-full h-full opacity-0 cursor-ew-resize z-20">
                    </div>
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold text-[#8B6E36] uppercase tracking-wider">{{ $case->category?->title ?? $case->service?->category?->title ?? $case->service?->title ?? 'Clinical Case' }}</span>
                            <x-ui.badge variant="teal">Consent Verified</x-ui.badge>
                        </div>
                        <h2 class="text-base font-bold text-[#182B28]">{{ $case->title }}</h2>
                        <p class="text-xs text-[#53615D] leading-relaxed">{{ $case->case_summary }}</p>
                        @if($case->treatment_timeline)
                            <p class="text-[11px] text-[#063833] font-medium">Timeline: {{ $case->treatment_timeline }}</p>
                        @endif
                    </div>
                </x-ui.card>
                @endforeach
            </div>
        @endif

        <x-ui.alert variant="info" title="Clinical Photography Governance">
            Patient results depend on individual clinical suitability and adherence to aftercare. Patients may withdraw publication consent at any time by contacting our Rawalpindi desk.
        </x-ui.alert>
    </div>
</section>
@endsection
