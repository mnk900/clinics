@extends('layouts.app')

@section('title', $specialist->meta_title ?: ($specialist->name . ' — ' . $specialist->title . ' | Maxcare Clinics'))
@section('meta_description', $specialist->meta_description ?: ($specialist->bio ? \Illuminate\Support\Str::limit($specialist->bio, 155) : ($specialist->name . ' — ' . $specialist->title . ' at Maxcare Clinics Rawalpindi.')))
@section('canonical_url', $specialist->canonical_url ?: route('doctors.show', $specialist->slug))
@section('og_title', $specialist->og_title ?: ($specialist->meta_title ?: ($specialist->name . ' | Maxcare Clinics')))
@section('og_description', $specialist->og_description ?: ($specialist->meta_description ?: ($specialist->title ?: $specialist->name)))
@section('og_image', asset($specialist->avatar_path ?? 'images/doctors/dr-farhan.svg'))

@push('structured_data')
@php
    $docSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Physician',
        'name' => $specialist->name,
        'jobTitle' => $specialist->title,
        'description' => $specialist->bio,
        'image' => asset($specialist->avatar_path ?? 'images/doctors/dr-farhan.svg'),
        'url' => $specialist->canonical_url ?: url()->current(),
        'worksFor' => ['@type' => 'MedicalClinic', 'name' => 'Maxcare Clinics', 'url' => url('/')],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($docSchema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
@php
    $areasOfPractice = is_array($specialist->areas_of_practice_json) ? array_filter($specialist->areas_of_practice_json) : [];
    $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
@endphp

<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <x-ui.breadcrumb :items="[
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Our Specialists', 'url' => route('doctors.index')],
            ['label' => $specialist->name],
        ]" />
        <div class="flex flex-col sm:flex-row items-center sm:items-start gap-7">
            <img src="{{ asset($specialist->avatar_path ?? 'images/doctors/dr-farhan.svg') }}" alt="{{ $specialist->avatarAlt() }}" class="w-32 h-32 rounded-3xl object-cover object-top border-2 border-[#C6A66B]/60 bg-white shadow-sm shrink-0">
            <div class="space-y-2.5 text-center sm:text-left">
                <div class="flex flex-wrap justify-center sm:justify-start gap-2">
                    <x-ui.badge variant="gold">{{ $specialist->qualification_summary }}</x-ui.badge>
                    @if($specialist->specialization)
                        <x-ui.badge variant="ivory">{{ $specialist->specialization }}</x-ui.badge>
                    @endif
                    @if($specialist->accepts_international)
                        <x-ui.badge variant="teal">International Consultations</x-ui.badge>
                    @endif
                </div>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">{{ $specialist->name }}</h1>
                <p class="text-base font-semibold text-[#063833]">{{ $specialist->title }}</p>
                <div class="flex flex-wrap justify-center sm:justify-start gap-4 text-xs text-[#53615D]">
                    @if($specialist->pmdc_number)
                        <span class="font-mono">PMDC Reg: {{ $specialist->pmdc_number }}</span>
                    @endif
                    @if($specialist->years_experience)
                        <span>{{ $specialist->years_experience }}+ years verified clinical experience</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-16 bg-white">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8">
        <div class="lg:col-span-8 space-y-6">
            @if($specialist->bio)
            <x-ui.card padding="p-7" class="space-y-3">
                <h2 class="text-xl font-bold text-[#182B28]">Clinical Biography</h2>
                <p class="text-[#53615D] leading-relaxed text-sm">{{ $specialist->bio }}</p>
            </x-ui.card>
            @endif

            @if($specialist->verified_credentials)
            <x-ui.card :ivory="true" padding="p-7" class="space-y-3">
                <h2 class="text-xl font-bold text-[#182B28]">Verified Professional Credentials</h2>
                <p class="text-[#53615D] leading-relaxed text-sm whitespace-pre-line">{{ $specialist->verified_credentials }}</p>
            </x-ui.card>
            @endif

            @if(!empty($areasOfPractice))
            <x-ui.card padding="p-7" class="space-y-4">
                <h2 class="text-xl font-bold text-[#182B28]">Areas of Clinical Practice</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach($areasOfPractice as $area)
                        <x-ui.badge variant="ivory">{{ $area }}</x-ui.badge>
                    @endforeach
                </div>
            </x-ui.card>
            @endif

            @if($specialist->services->isNotEmpty())
            <x-ui.card padding="p-7" class="space-y-4">
                <h2 class="text-xl font-bold text-[#182B28]">Procedures Performed</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($specialist->services as $srv)
                    <a href="{{ route('services.show', [$srv->category->slug, $srv->slug]) }}" class="p-4 rounded-xl bg-[#F7F5F0] border border-[#E6E9E5] hover:border-[#063833] transition">
                        <div class="font-bold text-[#182B28] text-sm">{{ $srv->title }}</div>
                        <div class="text-xs text-[#063833] font-semibold mt-1">{{ $srv->formattedPrice() }} &bull; {{ $srv->duration_minutes }}m</div>
                    </a>
                    @endforeach
                </div>
            </x-ui.card>
            @endif
        </div>

        <aside class="lg:col-span-4 space-y-6">
            <x-ui.card :ivory="true" padding="p-7" class="space-y-5 sticky top-28">
                <h2 class="text-lg font-bold text-[#182B28]">Consult {{ $specialist->name }}</h2>

                @if($specialist->consultation_fee && (float) $specialist->consultation_fee > 0)
                    <p class="text-sm text-[#53615D]">Consultation Fee: <strong class="text-[#063833]">PKR {{ number_format($specialist->consultation_fee) }}</strong></p>
                @endif

                @if($specialist->availability_summary)
                    <div class="text-xs bg-white p-3.5 rounded-xl border border-[#E6E9E5] space-y-1">
                        <strong class="block text-[#8B6E36] uppercase">Availability</strong>
                        <span class="text-[#182B28] font-medium">{{ $specialist->availability_summary }}</span>
                    </div>
                @elseif($specialist->schedules->isNotEmpty())
                    <div class="text-xs bg-white p-3.5 rounded-xl border border-[#E6E9E5] space-y-1.5">
                        <strong class="block text-[#8B6E36] uppercase">Scheduled Hours</strong>
                        @foreach($specialist->schedules as $sch)
                            <div class="flex justify-between text-[#182B28]">
                                <span>{{ $dayNames[$sch->day_of_week] ?? 'Day' }}</span>
                                <span class="font-semibold">{{ date('g:i A', strtotime($sch->start_time)) }} – {{ date('g:i A', strtotime($sch->end_time)) }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="space-y-2.5">
                    <x-ui.button :href="$specialist->bookingLink()" variant="primary" size="lg" class="w-full" icon="calendar">
                        Book Appointment
                    </x-ui.button>
                    @if($specialist->accepts_international)
                    <x-ui.button :href="route('international.enquire')" variant="secondary" size="md" class="w-full" icon="globe">
                        International Assessment
                    </x-ui.button>
                    @endif
                </div>
            </x-ui.card>
        </aside>
    </div>
</section>
@endsection
