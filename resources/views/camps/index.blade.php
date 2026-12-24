@extends('layouts.app')

@section('title', 'Medical & Dental Camps | Maxcare Clinics Outreach')

@section('content')
<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14 lg:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        <x-ui.breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Medical & Dental Camps']]" />
        <x-ui.badge variant="teal">Community Health &amp; Corporate Outreach</x-ui.badge>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">Medical &amp; Dental Screening Camps</h1>
        <p class="text-sm sm:text-base text-[#53615D] max-w-2xl leading-relaxed">Pre-register online or scan the event QR code to receive your instant personal QR check-in pass.</p>
    </div>
</section>

<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($camps as $camp)
        <x-ui.card :hover="true" padding="p-6" class="flex flex-col justify-between">
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <x-ui.badge variant="teal">{{ strtoupper($camp->camp_type) }} CAMP</x-ui.badge>
                    <x-ui.badge variant="ivory">{{ str_replace('_', ' ', $camp->status) }}</x-ui.badge>
                </div>
                <h2 class="text-xl font-bold text-[#182B28]">{{ $camp->title }}</h2>
                @if($camp->partner_organization)
                    <p class="text-xs font-semibold text-[#8B6E36]">Partner: {{ $camp->partner_organization }}</p>
                @endif
                <p class="text-xs text-[#53615D] leading-relaxed">{{ $camp->description }}</p>
                <div class="text-xs text-[#53615D] space-y-1.5 pt-3 border-t border-[#E6E9E5]">
                    <div><strong class="text-[#182B28]">Dates:</strong> {{ $camp->start_date->format('M d, Y') }} – {{ $camp->end_date->format('M d, Y') }}</div>
                    <div><strong class="text-[#182B28]">Venue:</strong> {{ $camp->venue_name }}, {{ $camp->city }}</div>
                    <div><strong class="text-[#182B28]">Registered:</strong> {{ $camp->registrations_count }}{{ $camp->max_capacity ? ' / ' . $camp->max_capacity : '' }}</div>
                </div>
            </div>
            <x-slot:footer>
                <div class="flex gap-2">
                    <x-ui.button :href="route('camps.show', $camp->slug)" variant="secondary" size="sm" class="w-1/2">Details</x-ui.button>
                    <x-ui.button :href="route('camps.register', $camp->slug)" variant="primary" size="sm" class="w-1/2" icon="qr-code">QR Pass</x-ui.button>
                </div>
            </x-slot:footer>
        </x-ui.card>
        @empty
        <div class="col-span-full">
            <x-ui.empty-state icon="tent" title="No Active Public Camps" description="No public medical or dental screening camps are scheduled right now. Contact us to organize a corporate or community camp." />
        </div>
        @endforelse
    </div>
</section>
@endsection
