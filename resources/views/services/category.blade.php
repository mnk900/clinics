@extends('layouts.app')

@section('title', $category->meta_title ?: ($category->title . ' | Maxcare Clinics'))
@section('meta_description', $category->meta_description ?: ($category->description ?: ($category->title . ' at Maxcare Clinics Rawalpindi.')))
@section('canonical_url', $category->canonical_url ?: route('services.category', $category->slug))
@section('og_title', $category->og_title ?: ($category->meta_title ?: ($category->title . ' | Maxcare Clinics')))
@section('og_description', $category->og_description ?: ($category->meta_description ?: ($category->description ?: ($category->title . ' at Maxcare Clinics Rawalpindi.'))))
@if($category->og_image_path)
    @section('og_image', asset($category->og_image_path))
@endif

@push('structured_data')
<script type="application/ld+json">{!! \App\Services\StructuredDataService::encodeGraph([\App\Services\StructuredDataService::categoryServiceNode($category)]) !!}</script>
@endpush

@section('content')
<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14 lg:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        <x-ui.breadcrumb :items="[
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Our Specialties', 'url' => route('specialties.index')],
            ['label' => $category->title],
        ]" />
        <x-ui.badge variant="teal">Clinical Department</x-ui.badge>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">{{ $category->title }}</h1>
        <p class="text-sm sm:text-base text-[#53615D] max-w-2xl leading-relaxed">{{ $category->description }}</p>
    </div>
</section>

<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if($category->services->isEmpty())
            <x-ui.empty-state
                icon="stethoscope"
                title="Treatments Pending Clinical Publication"
                description="Verified procedures for this specialty will appear here once clinically approved."
            >
                <x-slot:action>
                    <x-ui.button :href="route('contact.index')" variant="primary">Inquire With Our Clinical Desk</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($category->services as $service)
                <x-ui.card :hover="true" padding="p-6" class="flex flex-col justify-between">
                    @if($service->image_path)
                    <x-slot:media>
                        <x-ui.image :src="$service->image_path" :alt="$service->imageAlt()" preset="service_card" rounded="rounded-none" />
                    </x-slot:media>
                    @endif
                    <div class="space-y-4">
                        <div class="flex items-center justify-between text-xs">
                            <x-ui.badge variant="ivory">{{ $service->duration_minutes }} mins</x-ui.badge>
                            @if($service->is_international_eligible)
                                <x-ui.badge variant="gold">International Eligible</x-ui.badge>
                            @endif
                        </div>
                        <h2 class="text-xl font-bold text-[#182B28]">
                            <a href="{{ route('services.show', [$category->slug, $service->slug]) }}" class="hover:text-[#063833] transition">{{ $service->title }}</a>
                        </h2>
                        <p class="text-sm text-[#53615D] leading-relaxed">{{ $service->short_description }}</p>
                        @if($service->benefits_json)
                        <div class="space-y-1.5 pt-2 border-t border-[#E6E9E5]">
                            @foreach($service->benefits_json as $benefit)
                                <div class="flex items-center gap-2 text-xs text-[#182B28] font-medium">
                                    <i data-lucide="check" aria-hidden="true" class="w-3.5 h-3.5 text-[#063833] shrink-0"></i>
                                    <span>{{ $benefit }}</span>
                                </div>
                            @endforeach
                        </div>
                        @endif
                    </div>
                    <x-slot:footer>
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="text-[11px] text-[#53615D] block">Fee Policy</span>
                                <span class="text-sm font-bold text-[#063833]">{{ $service->formattedPrice() }}</span>
                            </div>
                            <div class="flex gap-2">
                                <x-ui.button :href="route('services.show', [$category->slug, $service->slug])" variant="ghost" size="sm">Details</x-ui.button>
                                <x-ui.button :href="route('booking.index', ['service_id' => $service->id])" variant="primary" size="sm">Book</x-ui.button>
                            </div>
                        </div>
                    </x-slot:footer>
                </x-ui.card>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
