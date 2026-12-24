@extends('layouts.app')

@section('title', 'Patient Testimonials | Maxcare Clinics Rawalpindi')
@section('meta_description', 'Read verified patient experiences from local and international visits at Maxcare Clinics Rawalpindi.')

@section('content')
<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14 lg:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
        <x-ui.breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Patient Testimonials']]" />
        <x-ui.badge variant="gold">Verified Patient Voices</x-ui.badge>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">Patient Testimonials</h1>
        <p class="text-sm sm:text-base text-[#53615D] max-w-2xl leading-relaxed">
            Every testimonial published on this page has been reviewed by MAXCARE administration before publication.
        </p>

        <!-- Clean Filter Bar -->
        <form action="{{ route('testimonials.index') }}" method="GET" class="bg-white border border-[#E6E9E5] rounded-2xl p-4 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <x-ui.select name="source" label="Source" placeholder="All Verified Sources" :selected="$selectedSource" :options="[
                'verified_visit' => 'Verified Clinic Visit',
                'international' => 'MAXCARE INTERNATIONAL',
                'google' => 'Verified Google Review',
            ]" />
            <x-ui.select name="service_id" label="Treatment" placeholder="All Treatments" :selected="$selectedService">
                @foreach($services as $srv)
                    <option value="{{ $srv->id }}" {{ (string) $selectedService === (string) $srv->id ? 'selected' : '' }}>{{ $srv->title }}</option>
                @endforeach
            </x-ui.select>
            <div class="flex gap-2">
                <x-ui.button type="submit" variant="primary" size="md" class="w-full" icon="filter">Filter</x-ui.button>
                <x-ui.button :href="route('testimonials.index')" variant="secondary" size="md">Reset</x-ui.button>
            </div>
        </form>
    </div>
</section>

<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        @if($testimonials->isEmpty())
            <x-ui.empty-state
                icon="message-square-quote"
                title="No Published Testimonials Match Your Filter"
                description="Verified patient reviews are added continuously once approved by our clinical administration team."
            >
                <x-slot:action>
                    <x-ui.button :href="route('booking.index')" variant="primary" icon="calendar">Book a Consultation</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($testimonials as $t)
                <x-ui.card :ivory="true" padding="p-6" class="flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[#C6A66B] text-sm tracking-widest" aria-label="{{ $t->rating }} out of 5 stars">{{ str_repeat('★', $t->rating) }}</span>
                            <x-ui.badge variant="teal">{{ strtoupper(str_replace('_', ' ', $t->source ?? 'verified')) }}</x-ui.badge>
                        </div>
                        <p class="text-sm text-[#182B28] leading-relaxed">"{{ $t->content }}"</p>
                    </div>
                    <div class="pt-3 border-t border-[#E6E9E5] flex items-center justify-between text-xs">
                        <div>
                            <strong class="text-[#182B28] block">{{ $t->display_name }}</strong>
                            @if($t->service)
                                <span class="text-[#063833] font-medium">{{ $t->service->title }}</span>
                            @endif
                        </div>
                        <span class="text-[#53615D]">{{ $t->patient_country }}</span>
                    </div>
                </x-ui.card>
                @endforeach
            </div>
            <x-ui.pagination :paginator="$testimonials" />
        @endif
    </div>
</section>
@endsection
