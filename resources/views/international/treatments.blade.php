@extends('layouts.app')

@section('title', 'International Treatment Directory | MAXCARE INTERNATIONAL')
@section('meta_description', 'Browse clinically verified Dental Care, Aesthetics & Dermatology, and Hair Restoration treatments for overseas patients at Maxcare Clinics Rawalpindi.')

@section('content')
<x-international.subnav />

<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14" x-data="{ currency: 'USD', rates: @js($rates) }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <x-ui.breadcrumb :items="[
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'MAXCARE INTERNATIONAL', 'url' => route('international.index')],
            ['label' => 'Treatment Directory'],
        ]" />
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
            <div class="space-y-2 max-w-2xl">
                <x-ui.badge variant="gold">Clinically Verified Catalog</x-ui.badge>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">International Treatment Directory</h1>
                <p class="text-sm text-[#53615D]">All indicative figures are preliminary guides only; formal quotations require authorized clinical review of your records and in-person assessment.</p>
            </div>
            <div class="flex items-center gap-1 bg-white p-1.5 rounded-xl border border-[#E6E9E5] text-xs font-semibold">
                <span class="px-2 text-[#53615D]">Display:</span>
                @foreach(['USD', 'GBP', 'AED', 'EUR', 'SAR', 'PKR'] as $cur)
                    <button type="button" @click="currency = '{{ $cur }}'"
                            :class="currency === '{{ $cur }}' ? 'bg-[#063833] text-white' : 'text-[#53615D] hover:bg-[#F7F5F0]'"
                            class="px-2.5 py-1 rounded-lg transition">{{ $cur }}</button>
                @endforeach
            </div>
        </div>

        <x-ui.search-box
            :action="route('international.treatments')"
            name="q"
            :value="$search"
            label="Search International Treatments"
            placeholder="Search implants, veneers, dermatology, hair restoration..."
            :resetUrl="route('international.treatments')"
        >
            <x-slot:filters>
                <div class="sm:w-52 space-y-1.5">
                    <label for="intl-cat" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">Specialty</label>
                    <select id="intl-cat" name="category" class="mc-control">
                        <option value="">All Specialties</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->slug }}" {{ $selectedCategory === $cat->slug ? 'selected' : '' }}>{{ $cat->title }}</option>
                        @endforeach
                    </select>
                </div>
            </x-slot:filters>
        </x-ui.search-box>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 pt-4">
            @forelse($services as $srv)
            <x-ui.card :hover="true" padding="p-6" class="flex flex-col justify-between">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <x-ui.badge variant="ivory">{{ $srv->category?->title }}</x-ui.badge>
                        <span class="text-[#53615D]">{{ $srv->duration_minutes }} mins</span>
                    </div>
                    <h2 class="text-lg font-bold text-[#182B28]">
                        <a href="{{ route('services.show', [$srv->category->slug, $srv->slug]) }}" class="hover:text-[#063833]">{{ $srv->title }}</a>
                    </h2>
                    <p class="text-xs text-[#53615D] leading-relaxed">{{ $srv->short_description }}</p>
                    @if($srv->expected_visits)
                        <p class="text-[11px] font-semibold text-[#8B6E36]">Expected visits: {{ $srv->expected_visits }}</p>
                    @endif
                </div>
                <x-slot:footer>
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <span class="block text-[11px] text-[#53615D]">Preliminary Estimate</span>
                            @if(!in_array($srv->price_type, ['consultation_required', 'not_disclosed'], true) && $srv->starting_price && (float) $srv->starting_price > 0)
                                <span class="text-sm font-extrabold text-[#063833]"
                                      x-text="currency === 'PKR' ? 'PKR {{ number_format($srv->starting_price) }}' : 'Est. ' + currency + ' ' + Math.round({{ (float) $srv->starting_price }} / (rates[currency] || 278)).toLocaleString()"></span>
                            @else
                                <span class="text-xs font-bold text-[#063833]">{{ $srv->formattedPrice() }}</span>
                            @endif
                        </div>
                        <div class="flex gap-1.5">
                            <x-ui.button :href="route('services.show', [$srv->category->slug, $srv->slug])" variant="ghost" size="sm">Details</x-ui.button>
                            <x-ui.button :href="route('international.enquire', ['service_id' => $srv->id])" variant="primary" size="sm">Quote</x-ui.button>
                        </div>
                    </div>
                </x-slot:footer>
            </x-ui.card>
            @empty
            <div class="col-span-full">
                <x-ui.empty-state icon="search-x" title="No Matching Treatments Found" description="Try clearing your filter or request a custom clinician assessment." />
            </div>
            @endforelse
        </div>
    </div>
</section>
@endsection
