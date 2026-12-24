@extends('layouts.app')

@section('title', 'Travel & Accommodation Guidance | MAXCARE INTERNATIONAL')
@section('meta_description', 'Airport transfer access from Islamabad International Airport (ISB), hotel areas near Rawalpindi Satellite Town, and travel planning guidance for overseas MAXCARE patients.')

@section('content')
<x-international.subnav />

<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        <x-ui.breadcrumb :items="[
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'MAXCARE INTERNATIONAL', 'url' => route('international.index')],
            ['label' => 'Travel & Accommodation'],
        ]" />
        <x-ui.badge variant="gold">Visit &amp; Stay Planning</x-ui.badge>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">Travel &amp; Accommodation</h1>
        <p class="text-sm sm:text-base text-[#53615D] max-w-2xl leading-relaxed">
            Practical travel, airport transfer, and nearby accommodation information for patients visiting MAXCARE Clinics in Satellite Town, Rawalpindi.
        </p>
    </div>
</section>

<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">

        <x-ui.alert variant="info" title="Transparency Notice">
            Organizations listed below for patient convenience are shown as independent travel guidance unless explicitly marked as a formally verified MAXCARE partner.
        </x-ui.alert>

        <!-- Transport & Airport Access -->
        <div class="space-y-5">
            <h2 class="text-2xl font-extrabold text-[#182B28]">Airport Access &amp; Local Transport</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @forelse($transports as $item)
                <x-ui.card :ivory="true" padding="p-6" class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <x-ui.badge variant="teal">{{ $item->category_label ?: 'Transport Guidance' }}</x-ui.badge>
                        @if($item->isOfficialPartner())
                            <x-ui.badge variant="gold">Verified MAXCARE Partner</x-ui.badge>
                        @else
                            <x-ui.badge variant="ivory">Independent Guidance</x-ui.badge>
                        @endif
                    </div>
                    <h3 class="text-lg font-bold text-[#182B28]">{{ $item->name }}</h3>
                    @if($item->distance_from_clinic)
                        <p class="text-xs font-semibold text-[#063833]">{{ $item->distance_from_clinic }}</p>
                    @endif
                    <p class="text-xs sm:text-sm text-[#53615D] leading-relaxed">{{ $item->description }}</p>
                    @if($item->contact_info)
                        <p class="text-xs text-[#182B28]"><strong>Contact:</strong> {{ $item->contact_info }}</p>
                    @endif
                </x-ui.card>
                @empty
                <div class="col-span-full"><x-ui.empty-state icon="plane" title="Transport Information Updating" description="Contact our international desk for personalized Islamabad Airport arrival guidance." /></div>
                @endforelse
            </div>
        </div>

        <!-- Accommodation Guidance -->
        <div class="space-y-5">
            <h2 class="text-2xl font-extrabold text-[#182B28]">Nearby Accommodation Options</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @forelse($hotels as $item)
                <x-ui.card padding="p-6" class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <x-ui.badge variant="ivory">{{ $item->category_label ?: 'Accommodation' }}</x-ui.badge>
                        @if($item->isOfficialPartner())
                            <x-ui.badge variant="gold">Verified MAXCARE Partner</x-ui.badge>
                        @else
                            <x-ui.badge variant="ivory">Independent Guidance</x-ui.badge>
                        @endif
                    </div>
                    <h3 class="text-lg font-bold text-[#182B28]">{{ $item->name }}</h3>
                    @if($item->distance_from_clinic)
                        <p class="text-xs font-semibold text-[#063833]">{{ $item->distance_from_clinic }}</p>
                    @endif
                    <p class="text-xs sm:text-sm text-[#53615D] leading-relaxed">{{ $item->description }}</p>
                    @if($item->website_url)
                        <a href="{{ $item->website_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs font-bold text-[#063833] hover:underline">Visit Website &rarr;</a>
                    @endif
                </x-ui.card>
                @empty
                <div class="col-span-full"><x-ui.empty-state icon="building" title="Accommodation Information Updating" description="Our coordinator can share nearby hotel recommendations once your clinical schedule is drafted." /></div>
                @endforelse
            </div>
        </div>

        @if($visaNotes->isNotEmpty())
        <div class="space-y-5">
            <h2 class="text-2xl font-extrabold text-[#182B28]">Travel &amp; Visit Documentation</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach($visaNotes as $item)
                <x-ui.card :ivory="true" padding="p-6" class="space-y-2">
                    <h3 class="text-base font-bold text-[#182B28]">{{ $item->name }}</h3>
                    <p class="text-xs sm:text-sm text-[#53615D] leading-relaxed">{{ $item->description }}</p>
                </x-ui.card>
                @endforeach
            </div>
        </div>
        @endif

        <div class="flex flex-wrap gap-3 pt-2">
            <x-ui.button :href="route('international.enquire')" variant="primary" size="lg" icon="file-text">Request Preliminary Quotation</x-ui.button>
            <x-ui.button :href="route('international.contact')" variant="secondary" size="lg" icon="mail">Speak With International Coordinator</x-ui.button>
        </div>
    </div>
</section>
@endsection
