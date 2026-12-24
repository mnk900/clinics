@extends('layouts.app')

@section('title', 'MAXCARE INTERNATIONAL | Integrated Overseas Patient Care Rawalpindi')
@section('meta_description', 'MAXCARE INTERNATIONAL enables overseas patients to explore clinically verified treatments, securely upload medical records, request preliminary quotations, and book consultations.')

@section('content')
<x-international.subnav />

<section class="bg-[#063833] text-white py-16 lg:py-20 border-b border-white/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
        <div class="lg:col-span-7 space-y-6">
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-widest border border-[#C6A66B]/40 text-[#C6A66B] px-4 py-1.5 rounded-full">
                <i data-lucide="globe" aria-hidden="true" class="w-4 h-4"></i> {{ __('international.brand') }}
            </span>
            <h1 class="mc-heading text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white leading-tight">
                Structured Dental, Aesthetic &amp; Hair Restoration Care for Overseas Patients
            </h1>
            <p class="text-white/80 text-base sm:text-lg leading-relaxed max-w-2xl">
                Integrated within MAXCARE Clinics Rawalpindi. Submit an enquiry, securely upload diagnostic records for authorized clinical review, request a preliminary multi-currency estimate, and schedule consultations in both PKT and your local time.
            </p>
            <div class="flex flex-wrap gap-3 pt-2">
                <a href="{{ route('international.enquire') }}" class="inline-flex items-center gap-2 bg-[#C6A66B] hover:bg-[#b59457] text-[#182B28] font-bold text-sm px-6 py-3.5 rounded-xl transition">Request a Treatment Quotation</a>
                <a href="{{ route('international.consultation') }}" class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/15 border border-white/20 text-white font-semibold text-sm px-6 py-3.5 rounded-xl transition">Book International Consultation</a>
            </div>
        </div>
        <div class="lg:col-span-5 bg-white/5 border border-white/15 rounded-3xl p-7 space-y-4">
            <h2 class="mc-heading text-lg font-bold text-white">Key International Modules</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                @foreach([
                    ['international.treatments', 'stethoscope', 'Treatment Directory', 'Verified procedures & currency estimates'],
                    ['international.how-it-works', 'list-checks', '10-Step Journey', 'From enquiry to post-visit follow-up'],
                    ['international.consultation', 'video', 'Consultations', 'Video, phone, or records review'],
                    ['international.travel', 'plane', 'Travel & Stay', 'Airport access & stay guidance'],
                ] as [$r, $ic, $t, $d])
                <a href="{{ route($r) }}" class="p-4 rounded-2xl bg-white/5 hover:bg-white/10 border border-white/10 space-y-1 transition">
                    <i data-lucide="{{ $ic }}" aria-hidden="true" class="w-4 h-4 text-[#C6A66B]"></i>
                    <div class="font-bold text-white pt-1">{{ $t }}</div>
                    <p class="text-white/70 leading-relaxed">{{ $d }}</p>
                </a>
                @endforeach
            </div>
        </div>
    </div>
</section>

<!-- Featured Treatments Preview -->
<section class="py-16 bg-[#F7F5F0]" x-data="{ currency: 'USD', rates: @js($rates) }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
            <div class="space-y-2">
                <x-ui.badge variant="gold">Clinically Approved Directory</x-ui.badge>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-[#182B28]">International Treatment Programs</h2>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-1 bg-white p-1.5 rounded-xl border border-[#E6E9E5] text-xs font-semibold">
                    @foreach(['USD', 'GBP', 'AED', 'PKR'] as $cur)
                        <button type="button" @click="currency = '{{ $cur }}'"
                                :class="currency === '{{ $cur }}' ? 'bg-[#063833] text-white' : 'text-[#53615D] hover:bg-[#F7F5F0]'"
                                class="px-2.5 py-1 rounded-lg transition">{{ $cur }}</button>
                    @endforeach
                </div>
                <x-ui.button :href="route('international.treatments')" variant="secondary" size="sm">Full Directory</x-ui.button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($services as $srv)
            <x-ui.card :hover="true" padding="p-6" class="flex flex-col justify-between">
                <div class="space-y-2.5">
                    <x-ui.badge variant="ivory">{{ $srv->category?->title }}</x-ui.badge>
                    <h3 class="text-lg font-bold text-[#182B28]">
                        <a href="{{ route('services.show', [$srv->category->slug, $srv->slug]) }}" class="hover:text-[#063833]">{{ $srv->title }}</a>
                    </h3>
                    <p class="text-xs text-[#53615D] leading-relaxed">{{ $srv->short_description }}</p>
                </div>
                <x-slot:footer>
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <span class="text-[11px] text-[#53615D] block">Preliminary Guide</span>
                            @if(!in_array($srv->price_type, ['consultation_required', 'not_disclosed'], true) && $srv->starting_price && (float) $srv->starting_price > 0)
                                <span class="text-sm font-extrabold text-[#063833]"
                                      x-text="currency === 'PKR' ? 'PKR {{ number_format($srv->starting_price) }}' : 'Est. ' + currency + ' ' + Math.round({{ (float) $srv->starting_price }} / (rates[currency] || 278)).toLocaleString()"></span>
                            @else
                                <span class="text-xs font-bold text-[#063833]">{{ $srv->formattedPrice() }}</span>
                            @endif
                        </div>
                        <x-ui.button :href="route('international.enquire', ['service_id' => $srv->id])" variant="primary" size="sm">Request Quote</x-ui.button>
                    </div>
                </x-slot:footer>
            </x-ui.card>
            @endforeach
        </div>
    </div>
</section>

<!-- 10-Step Patient Journey Preview -->
<section class="py-16 bg-white border-t border-[#E6E9E5]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
            <div class="space-y-2">
                <x-ui.badge variant="teal">Transparent Pathway</x-ui.badge>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-[#182B28]">10-Step International Patient Journey</h2>
            </div>
            <x-ui.button :href="route('international.how-it-works')" variant="secondary" size="sm">Read Full Pathway</x-ui.button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            @foreach(__('international.journey_steps') as $num => $step)
            <x-ui.card :ivory="true" padding="p-5" class="space-y-2">
                <span class="w-7 h-7 rounded-full bg-[#063833] text-white text-xs font-bold inline-flex items-center justify-center">{{ $num }}</span>
                <h3 class="text-sm font-bold text-[#182B28]">{{ $step['title'] }}</h3>
                <p class="text-xs text-[#53615D] leading-relaxed">{{ $step['desc'] }}</p>
            </x-ui.card>
            @endforeach
        </div>
    </div>
</section>
@endsection
