@extends('layouts.app')

@section('title', $camp->title . ' | Maxcare Medical & Dental Camps')
@section('meta_description', $camp->description ?: ('Pre-register for ' . $camp->title . ' in ' . $camp->city . ' organized by Maxcare Clinics.'))

@section('content')
<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14">
    <div class="max-w-5xl mx-auto px-4 space-y-4">
        <x-ui.breadcrumb :items="[
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Medical & Dental Camps', 'url' => route('camps.index')],
            ['label' => $camp->title],
        ]" />
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.badge variant="teal">{{ $camp->code }} &bull; {{ strtoupper($camp->camp_type) }} CAMP</x-ui.badge>
            <x-ui.badge variant="gold">{{ $camp->statusLabel() }}</x-ui.badge>
        </div>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">{{ $camp->title }}</h1>
        <p class="text-sm text-[#53615D]">{{ $camp->venue_name }} — {{ $camp->venue_address }}, {{ $camp->city }}</p>
    </div>
</section>

<section class="py-14 bg-white">
    <div class="max-w-5xl mx-auto px-4 space-y-8">
        <x-ui.card padding="p-6 sm:p-8" class="space-y-6">
            @if($camp->banner_image_path)
            <x-slot:media>
                <x-ui.image :src="$camp->banner_image_path" :alt="$camp->title" preset="camp_gallery" rounded="rounded-none" />
            </x-slot:media>
            @endif

            @if($camp->description)
                <p class="text-[#53615D] text-sm sm:text-base leading-relaxed">{{ $camp->description }}</p>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-[#F7F5F0] p-5 rounded-2xl border border-[#E6E9E5] text-xs">
                <div>
                    <strong class="block text-[#8B6E36] uppercase mb-1">Camp Dates</strong>
                    <span class="font-bold text-[#182B28]">{{ $camp->start_date->format('M d, Y') }} – {{ $camp->end_date->format('M d, Y') }}</span>
                </div>
                <div>
                    <strong class="block text-[#8B6E36] uppercase mb-1">Daily Operating Hours</strong>
                    <span class="font-bold text-[#182B28]">{{ date('g:i A', strtotime($camp->start_time)) }} – {{ date('g:i A', strtotime($camp->end_time)) }}</span>
                </div>
                <div>
                    <strong class="block text-[#8B6E36] uppercase mb-1">Capacity / Registrations</strong>
                    <span class="font-bold text-[#182B28]">{{ $camp->registrations_count }}{{ $camp->max_capacity ? ' / ' . $camp->max_capacity : '' }}</span>
                </div>
            </div>

            @if($camp->visitor_instructions)
            <div class="bg-[#F7F5F0] p-5 rounded-2xl border border-[#E6E9E5] space-y-1.5 text-xs">
                <strong class="text-[#182B28] uppercase tracking-wider block">Instructions for Visitors</strong>
                <p class="text-[#53615D] leading-relaxed whitespace-pre-line">{{ $camp->visitor_instructions }}</p>
            </div>
            @endif

            @if($specialties->isNotEmpty())
            <div class="space-y-2.5">
                <h2 class="text-base font-bold text-[#182B28]">Available Camp Specialties</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach($specialties as $sp)
                        <x-ui.badge variant="ivory">{{ $sp->title }}</x-ui.badge>
                    @endforeach
                </div>
            </div>
            @endif

            @if($doctors->isNotEmpty())
            <div class="space-y-3">
                <h2 class="text-base font-bold text-[#182B28]">Participating Approved Clinicians</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($doctors as $doc)
                    <div class="flex items-center gap-3 p-3.5 rounded-xl bg-[#F7F5F0] border border-[#E6E9E5]">
                        <img src="{{ asset($doc->avatar_path ?? 'images/doctors/dr-farhan.svg') }}" alt="{{ $doc->avatarAlt() }}" class="w-12 h-12 rounded-full object-cover object-top bg-white border border-[#C6A66B]/50">
                        <div class="text-xs">
                            <div class="font-bold text-[#182B28]">{{ $doc->name }}</div>
                            <div class="text-[#063833] font-medium">{{ $doc->title }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="flex flex-wrap items-center gap-3 pt-2">
                @if($camp->isRegistrationOpen())
                    <x-ui.button :href="route('camps.register', $camp->slug)" variant="primary" size="lg" icon="qr-code">Register Now &amp; Get QR Pass</x-ui.button>
                @else
                    <x-ui.badge variant="red">Registration Closed or At Capacity</x-ui.badge>
                @endif
                @if($camp->google_maps_url)
                    <x-ui.button :href="$camp->google_maps_url" target="_blank" rel="noopener noreferrer" variant="secondary" size="md" icon="map-pin">Open Venue in Google Maps</x-ui.button>
                @endif
            </div>
        </x-ui.card>
    </div>
</section>
@endsection
