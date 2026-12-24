@extends('layouts.app')

@section('title', 'MAXCARE INTERNATIONAL | Medical & Dental Tourism Rawalpindi & Islamabad')

@section('content')
<section class="bg-[#063833] text-white py-16 lg:py-20 border-b border-white/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
        <div class="lg:col-span-7 space-y-6">
            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-widest border border-[#C6A66B]/40 text-[#C6A66B] px-4 py-1.5 rounded-full">
                <i data-lucide="globe" aria-hidden="true" class="w-4 h-4"></i> MAXCARE INTERNATIONAL
            </span>
            <h1 class="mc-heading text-4xl sm:text-5xl font-extrabold text-white leading-tight">
                World-Class Dental &amp; Clinical Care for International Patients
            </h1>
            <p class="text-white/80 text-base sm:text-lg leading-relaxed">
                Designed for overseas Pakistanis and international travelers from the UK, USA, Europe, UAE, and Saudi Arabia. Receive clinician-verified multi-currency treatment quotations before you fly—just 35 minutes from Islamabad International Airport.
            </p>
            <div class="flex flex-wrap gap-3 pt-2">
                <a href="{{ route('international.enquire') }}" class="inline-flex items-center gap-2 bg-[#C6A66B] hover:bg-[#b59457] text-[#182B28] font-bold text-sm px-6 py-3.5 rounded-xl transition">Submit Case &amp; Upload X-Rays</a>
                <a href="#intl-packages" class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/15 border border-white/20 text-white font-semibold text-sm px-6 py-3.5 rounded-xl transition">View Multi-Currency Estimates</a>
            </div>
        </div>
        <div class="lg:col-span-5 bg-white/5 border border-white/15 rounded-3xl p-7 space-y-5">
            <h2 class="mc-heading text-xl font-bold text-white">Your 5-Step International Journey</h2>
            <ol class="space-y-3.5 text-sm text-white/80">
                @foreach([
                    '1' => 'Securely upload dental OPG X-rays or photos into our encrypted private vault.',
                    '2' => 'Assigned specialist reviews your clinical case remotely within 24 hours.',
                    '3' => 'Receive an approved itemized quotation in USD, GBP, or AED with stay timeline.',
                    '4' => 'Confirm travel dates for priority chair booking, airport transfer & hotel guidance.',
                    '5' => 'Complete clinical care in Rawalpindi with remote post-op follow-up after returning home.',
                ] as $step => $desc)
                <li class="flex gap-3">
                    <span class="w-6 h-6 rounded-full bg-[#C6A66B] text-[#182B28] text-xs font-extrabold flex items-center justify-center shrink-0">{{ $step }}</span>
                    <span>{{ $desc }}</span>
                </li>
                @endforeach
            </ol>
        </div>
    </div>
</section>

<!-- Multi-Currency Indicative Treatments -->
<section id="intl-packages" class="py-20 bg-[#F7F5F0]" x-data="{ currency: 'USD', rates: @js($rates) }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
            <div class="space-y-2">
                <x-ui.badge variant="gold">Transparent Multi-Currency Estimates</x-ui.badge>
                <h2 class="text-3xl font-extrabold text-[#182B28]">International Treatment Programs</h2>
            </div>
            <div class="flex items-center gap-1.5 bg-white p-1.5 rounded-xl border border-[#E6E9E5] text-xs font-semibold">
                <span class="px-2 text-[#53615D]">Currency:</span>
                @foreach(['USD', 'GBP', 'AED', 'PKR'] as $cur)
                    <button type="button" @click="currency = '{{ $cur }}'"
                            :class="currency === '{{ $cur }}' ? 'bg-[#063833] text-white' : 'text-[#53615D] hover:bg-[#F7F5F0]'"
                            class="px-3 py-1.5 rounded-lg transition">{{ $cur }}</button>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($services as $srv)
            <x-ui.card :hover="true" padding="p-6" class="flex flex-col justify-between">
                <div class="space-y-2.5">
                    <x-ui.badge variant="ivory">{{ $srv->category?->title }}</x-ui.badge>
                    <h3 class="text-lg font-bold text-[#182B28]">{{ $srv->title }}</h3>
                    <p class="text-xs text-[#53615D] leading-relaxed">{{ $srv->short_description }}</p>
                </div>
                <x-slot:footer>
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-[11px] text-[#53615D] block">Indicative Estimate</span>
                            @if($srv->starting_price && $srv->starting_price > 0)
                                <span class="text-sm font-extrabold text-[#063833]"
                                      x-text="currency === 'PKR' ? 'PKR {{ number_format($srv->starting_price) }}' : currency + ' ' + Math.round({{ (float) $srv->starting_price }} / (rates[currency] || 278)).toLocaleString()"></span>
                            @else
                                <span class="text-sm font-bold text-[#063833]">Custom Quotation</span>
                            @endif
                        </div>
                        <x-ui.button :href="route('international.enquire', ['service_id' => $srv->id])" variant="primary" size="sm">Request Quote</x-ui.button>
                    </div>
                </x-slot:footer>
            </x-ui.card>
            @endforeach
        </div>

        @if($faqs->isNotEmpty())
        <x-ui.card padding="p-8" class="space-y-6">
            <h3 class="text-2xl font-bold text-[#182B28]">International Patient FAQs</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach($faqs as $faq)
                <div class="space-y-1.5">
                    <h4 class="font-bold text-[#182B28] text-sm">{{ $faq->question }}</h4>
                    <p class="text-xs text-[#53615D] leading-relaxed">{{ $faq->answer }}</p>
                </div>
                @endforeach
            </div>
        </x-ui.card>
        @endif
    </div>
</section>
@endsection
