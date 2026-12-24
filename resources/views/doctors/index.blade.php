@extends('layouts.app')

@section('title', 'Our Specialists & Doctors | Maxcare Clinics')
@section('meta_description', 'Meet our verified clinical specialists across Dental Care, Aesthetics & Dermatology, and Hair Restoration at Maxcare Clinics Rawalpindi.')

@section('content')
<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14 lg:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        <x-ui.breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Our Specialists']]" />
        <x-ui.badge variant="teal">Verified Clinical Team</x-ui.badge>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">Our Specialists &amp; Consultants</h1>
        <p class="text-sm sm:text-base text-[#53615D] max-w-2xl leading-relaxed">Published clinician profiles undergo internal verification of credentials, qualifications, and scope of practice.</p>
    </div>
</section>

<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if($specialists->isEmpty())
            <x-ui.empty-state icon="user-check" title="Specialist Profiles Under Verification" description="Published specialist profiles will appear here once credential verification is completed." />
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($specialists as $doc)
                <x-ui.card :hover="true" padding="p-6" class="flex flex-col justify-between">
                    <x-slot:media>
                        <x-ui.image :src="$doc->avatar_path" :alt="$doc->avatarAlt()" preset="doctor" rounded="rounded-none" objectPosition="object-top" />
                    </x-slot:media>
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge variant="gold">{{ $doc->qualification_summary }}</x-ui.badge>
                            @if($doc->specialization)
                                <x-ui.badge variant="ivory">{{ $doc->specialization }}</x-ui.badge>
                            @endif
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-[#182B28]">
                                <a href="{{ route('doctors.show', $doc->slug) }}" class="hover:text-[#063833] transition">{{ $doc->name }}</a>
                            </h2>
                            <p class="text-sm font-semibold text-[#063833]">{{ $doc->title }}</p>
                            @if($doc->pmdc_number)
                                <p class="text-[11px] font-mono text-[#667571] mt-0.5">PMDC Reg: {{ $doc->pmdc_number }}</p>
                            @endif
                            @if($doc->years_experience)
                                <p class="text-[11px] font-medium text-[#53615D]">{{ $doc->years_experience }}+ years verified clinical experience</p>
                            @endif
                        </div>
                        @if($doc->bio)
                            <p class="text-xs text-[#53615D] leading-relaxed line-clamp-3">{{ $doc->bio }}</p>
                        @endif
                    </div>
                    <x-slot:footer>
                        <div class="flex gap-2">
                            <x-ui.button :href="route('doctors.show', $doc->slug)" variant="secondary" size="sm" class="w-1/2">Full Profile</x-ui.button>
                            <x-ui.button :href="$doc->bookingLink()" variant="primary" size="sm" class="w-1/2">Book Consult</x-ui.button>
                        </div>
                    </x-slot:footer>
                </x-ui.card>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
