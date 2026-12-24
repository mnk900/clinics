@props([
    'service',
    'category',
    'specialists',
    'relatedServices',
    'clinicHoursSummary' => [],
])

@php
    $openSummary = $clinicHoursSummary['open_summary'] ?? 'Saturday – Thursday: 10:00 AM – 10:00 PM';
    $closedSummary = $clinicHoursSummary['closed_summary'] ?? 'Friday: Closed';
    $conditions = is_array($service->conditions_addressed_json) ? array_filter($service->conditions_addressed_json) : [];
    $stages = is_array($service->procedure_stages_json) ? array_filter($service->procedure_stages_json) : [];
    $benefits = is_array($service->benefits_json) ? array_filter($service->benefits_json) : [];
    $faqs = $service->faqs ?? collect();
@endphp

<!-- Reusable Treatment Page Header -->
<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14 lg:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        <x-ui.breadcrumb :items="[
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Our Specialties', 'url' => route('specialties.index')],
            ['label' => $category->title, 'url' => route('services.category', $category->slug)],
            ['label' => $service->title],
        ]" />
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.badge variant="teal">{{ $category->title }}</x-ui.badge>
            <x-ui.badge variant="ivory">{{ $service->duration_minutes }} mins consultation / session</x-ui.badge>
            @if($service->expected_visits)
                <x-ui.badge variant="gold">{{ $service->expected_visits }}</x-ui.badge>
            @endif
            @if($service->is_international_eligible)
                <x-ui.badge variant="gold">MAXCARE INTERNATIONAL Eligible</x-ui.badge>
            @endif
        </div>
        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#182B28]">{{ $service->title }}</h1>
        <p class="text-base text-[#53615D] max-w-3xl leading-relaxed">{{ $service->short_description }}</p>
    </div>
</section>

<!-- Reusable Treatment Details Body -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">

            <div class="lg:col-span-8 space-y-8">
                <!-- Overview & Featured Image -->
                <x-ui.card padding="p-6 sm:p-8" class="space-y-6">
                    @if($service->image_path)
                    <x-slot:media>
                        <x-ui.image :src="$service->image_path" :alt="$service->imageAlt()" preset="treatment_banner" rounded="rounded-none" />
                    </x-slot:media>
                    @endif

                    <div class="space-y-3">
                        <h2 class="text-2xl font-bold text-[#182B28]">Clinical Overview</h2>
                        <p class="text-sm sm:text-base text-[#53615D] leading-relaxed">{{ $service->full_details ?: $service->short_description }}</p>
                    </div>

                    @if(!empty($conditions))
                    <div class="pt-6 border-t border-[#E6E9E5] space-y-3">
                        <h3 class="text-lg font-bold text-[#182B28]">Conditions &amp; Concerns Addressed</h3>
                        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach($conditions as $cond)
                            <li class="flex items-start gap-2.5 bg-[#F7F5F0] p-3 rounded-xl border border-[#E6E9E5] text-xs sm:text-sm text-[#182B28] font-medium">
                                <i data-lucide="check-circle-2" aria-hidden="true" class="w-4 h-4 text-[#063833] shrink-0 mt-0.5"></i>
                                <span>{{ $cond }}</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    @if(!empty($benefits))
                    <div class="pt-6 border-t border-[#E6E9E5] space-y-3">
                        <h3 class="text-lg font-bold text-[#182B28]">Clinical Highlights</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach($benefits as $benefit)
                            <div class="flex items-center gap-2.5 bg-[#F7F5F0] p-3 rounded-xl border border-[#E6E9E5] text-[#182B28] text-xs sm:text-sm font-medium">
                                <span class="w-5 h-5 rounded-full bg-[#063833] text-white flex items-center justify-center text-[11px] shrink-0">✓</span>
                                <span>{{ $benefit }}</span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </x-ui.card>

                <!-- Suitability & Assessment Requirements -->
                @if($service->patient_suitability || $service->assessment_requirements)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @if($service->patient_suitability)
                    <x-ui.card :ivory="true" padding="p-6" class="space-y-2.5">
                        <h3 class="text-base font-bold text-[#182B28]">Patient Suitability</h3>
                        <p class="text-xs sm:text-sm text-[#53615D] leading-relaxed">{{ $service->patient_suitability }}</p>
                    </x-ui.card>
                    @endif
                    @if($service->assessment_requirements)
                    <x-ui.card :ivory="true" padding="p-6" class="space-y-2.5">
                        <h3 class="text-base font-bold text-[#182B28]">Assessment Requirements</h3>
                        <p class="text-xs sm:text-sm text-[#53615D] leading-relaxed">{{ $service->assessment_requirements }}</p>
                    </x-ui.card>
                    @endif
                </div>
                @endif

                <!-- Procedure Stages -->
                @if(!empty($stages))
                <x-ui.card padding="p-6 sm:p-8" class="space-y-5">
                    <h2 class="text-xl font-bold text-[#182B28]">Procedure Stages</h2>
                    <ol class="space-y-3">
                        @foreach($stages as $idx => $stage)
                        <li class="flex items-start gap-3.5 p-3.5 rounded-xl bg-[#F7F5F0] border border-[#E6E9E5]">
                            <span class="w-7 h-7 rounded-full bg-[#063833] text-white text-xs font-bold flex items-center justify-center shrink-0">{{ $idx + 1 }}</span>
                            <span class="text-xs sm:text-sm text-[#182B28] leading-relaxed pt-0.5">{{ $stage }}</span>
                        </li>
                        @endforeach
                    </ol>
                </x-ui.card>
                @endif

                <!-- Preparation, Recovery, Aftercare & Risks -->
                @if($service->preparation_notes || $service->recovery_timeline || $service->aftercare_notes || $service->risks_and_limitations)
                <x-ui.card padding="p-6 sm:p-8" class="space-y-5">
                    <h2 class="text-xl font-bold text-[#182B28]">Preparation, Recovery &amp; Clinical Considerations</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs sm:text-sm">
                        @if($service->preparation_notes)
                        <div class="bg-[#F7F5F0] p-4 rounded-xl border border-[#E6E9E5] space-y-1">
                            <h3 class="font-bold text-[#182B28]">Before Your Visit</h3>
                            <p class="text-[#53615D] leading-relaxed">{{ $service->preparation_notes }}</p>
                        </div>
                        @endif
                        @if($service->recovery_timeline)
                        <div class="bg-[#F7F5F0] p-4 rounded-xl border border-[#E6E9E5] space-y-1">
                            <h3 class="font-bold text-[#182B28]">Recovery Information</h3>
                            <p class="text-[#53615D] leading-relaxed">{{ $service->recovery_timeline }}</p>
                        </div>
                        @endif
                        @if($service->aftercare_notes)
                        <div class="bg-[#F7F5F0] p-4 rounded-xl border border-[#E6E9E5] space-y-1">
                            <h3 class="font-bold text-[#182B28]">Aftercare Guidance</h3>
                            <p class="text-[#53615D] leading-relaxed">{{ $service->aftercare_notes }}</p>
                        </div>
                        @endif
                        @if($service->risks_and_limitations)
                        <div class="bg-[#FDF2F2] p-4 rounded-xl border border-[#A70000]/20 space-y-1">
                            <h3 class="font-bold text-[#860000]">Risks &amp; Clinical Limitations</h3>
                            <p class="text-[#53615D] leading-relaxed">{{ $service->risks_and_limitations }}</p>
                        </div>
                        @endif
                    </div>
                </x-ui.card>
                @endif

                <!-- Treating Clinicians -->
                @if($specialists->isNotEmpty())
                <x-ui.card padding="p-6 sm:p-8" class="space-y-4">
                    <h2 class="text-xl font-bold text-[#182B28]">Treating Clinician{{ $specialists->count() > 1 ? 's' : '' }}</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($specialists as $doc)
                        <a href="{{ route('doctors.show', $doc->slug) }}" class="flex items-center gap-4 p-4 rounded-2xl bg-[#F7F5F0] border border-[#E6E9E5] hover:border-[#063833] transition">
                            <img src="{{ asset($doc->avatar_path ?? 'images/doctors/dr-farhan.svg') }}" alt="{{ $doc->avatarAlt() }}" class="w-14 h-14 rounded-full object-cover object-top border-2 border-[#C6A66B]/50 bg-white shrink-0">
                            <div class="min-w-0">
                                <div class="font-bold text-[#182B28] text-sm truncate">{{ $doc->name }}</div>
                                <div class="text-xs text-[#063833] font-medium truncate">{{ $doc->title }}</div>
                                <div class="text-[11px] text-[#53615D] truncate">{{ $doc->qualification_summary }}</div>
                            </div>
                        </a>
                        @endforeach
                    </div>
                </x-ui.card>
                @endif

                <!-- Treatment-Specific FAQs -->
                @if($faqs->isNotEmpty())
                <x-ui.card padding="p-6 sm:p-8" class="space-y-4" x-data="{ openFaq: 0 }">
                    <h2 class="text-xl font-bold text-[#182B28]">Treatment FAQs</h2>
                    <div class="divide-y divide-[#E6E9E5] border border-[#E6E9E5] rounded-2xl overflow-hidden">
                        @foreach($faqs as $idx => $faq)
                        <div>
                            <button type="button" @click="openFaq = openFaq === {{ $idx }} ? null : {{ $idx }}" :aria-expanded="openFaq === {{ $idx }}" class="w-full px-5 py-3.5 text-left flex items-center justify-between gap-4 hover:bg-[#F7F5F0]/60 transition">
                                <span class="font-bold text-sm text-[#182B28]">{{ $faq->question }}</span>
                                <i data-lucide="chevron-down" aria-hidden="true" class="w-4 h-4 text-[#063833] shrink-0 transition-transform" :class="openFaq === {{ $idx }} ? 'rotate-180' : ''"></i>
                            </button>
                            <div x-show="openFaq === {{ $idx }}" x-cloak class="px-5 pb-4 text-xs sm:text-sm text-[#53615D] leading-relaxed">
                                {{ $faq->answer }}
                            </div>
                        </div>
                        @endforeach
                    </div>
                </x-ui.card>
                @endif

                <!-- Related Treatments -->
                @if($relatedServices->isNotEmpty())
                <div class="space-y-4">
                    <h2 class="text-2xl font-bold text-[#182B28]">Related {{ $category->title }} Treatments</h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        @foreach($relatedServices as $rel)
                        <x-ui.card :hover="true" padding="p-5">
                            <h3 class="font-bold text-[#182B28] text-sm mb-1.5">
                                <a href="{{ route('services.show', [$category->slug, $rel->slug]) }}" class="hover:text-[#063833]">{{ $rel->title }}</a>
                            </h3>
                            <p class="text-xs text-[#53615D] line-clamp-2">{{ $rel->short_description }}</p>
                            <p class="text-xs font-bold text-[#063833] mt-3">{{ $rel->formattedPrice() }}</p>
                        </x-ui.card>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            <!-- Right Consultation & Pricing Summary Sidebar -->
            <aside class="lg:col-span-4">
                <x-ui.card :ivory="true" padding="p-7" class="space-y-6 sticky top-28">
                    <div class="border-b border-[#E6E9E5] pb-4 space-y-1.5">
                        <span class="text-xs text-[#53615D] uppercase font-semibold tracking-wider">Fee Policy</span>
                        <div class="mc-heading text-2xl font-extrabold text-[#063833]">{{ $service->formattedPrice() }}</div>
                        @if($service->is_international_eligible && $service->intl_starting_usd && (float) $service->intl_starting_usd > 0)
                            <span class="text-xs text-[#8B6E36] font-semibold block">International Estimate: From USD {{ number_format($service->intl_starting_usd) }}</span>
                        @endif
                        <div class="pt-2 space-y-1 text-xs text-[#53615D]">
                            <div class="flex items-center gap-1.5">
                                <i data-lucide="clock" aria-hidden="true" class="w-3.5 h-3.5 text-[#063833]"></i>
                                <span>Consultation / session: {{ $service->duration_minutes }} minutes</span>
                            </div>
                            @if($service->expected_visits)
                            <div class="flex items-center gap-1.5">
                                <i data-lucide="calendar-days" aria-hidden="true" class="w-3.5 h-3.5 text-[#063833]"></i>
                                <span>Expected visits: {{ $service->expected_visits }}</span>
                            </div>
                            @endif
                        </div>
                    </div>

                    <div class="space-y-3">
                        <x-ui.button :href="route('booking.index', ['service_id' => $service->id])" variant="primary" size="lg" class="w-full" icon="calendar">
                            Book Appointment
                        </x-ui.button>

                        @if($service->is_international_eligible)
                        <x-ui.button :href="route('international.enquire', ['service_id' => $service->id])" variant="secondary" size="md" class="w-full" icon="globe">
                            Request International Quote
                        </x-ui.button>
                        @endif
                    </div>

                    <div class="text-xs text-[#53615D] space-y-2.5 pt-3 border-t border-[#E6E9E5]">
                        <div class="flex items-center gap-2"><i data-lucide="check" aria-hidden="true" class="w-4 h-4 text-[#063833] shrink-0"></i><span>{{ $openSummary }}</span></div>
                        <div class="flex items-center gap-2"><i data-lucide="check" aria-hidden="true" class="w-4 h-4 text-[#063833] shrink-0"></i><span>{{ $closedSummary }}</span></div>
                        <p class="text-[11px] text-[#667571] pt-1 leading-relaxed">
                            Final suitability and treatment plans are confirmed following an in-person clinical evaluation.
                            <a href="{{ route('legal.disclaimer') }}" class="text-[#063833] underline">Medical Disclaimer</a>.
                        </p>
                    </div>
                </x-ui.card>
            </aside>

        </div>
    </div>
</section>
