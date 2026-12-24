@extends('design_preview.layout')

@section('title', 'Homepage Redesign Mockup | Maxcare Clinics')

@section('content')
@php
    $waDigits = \App\Models\ClinicSetting::whatsappDigits();
    $openSummary = $clinicHoursSummary['open_summary'] ?? 'Saturday – Thursday: 10:00 AM – 10:00 PM';
    $closedSummary = $clinicHoursSummary['closed_summary'] ?? 'Friday: Closed';
    $phoneMobile = $clinicSettings['phone_mobile'] ?? '+92 300 0559132';
    $clinicEmail = $clinicSettings['clinic_email'] ?? $clinicSettings['email_primary'] ?? 'info@maxcareclinics.pk';
    $clinicAddress = $clinicSettings['address_street'] ?? 'Plot #153B, 4th Road, Satellite Town, Chandni Chowk, Rawalpindi, Punjab 46000';
    $heroImage = $featuredServices->first()?->image_path ?? 'images/cases/smile-after.svg';
@endphp

<!-- 1. NAVIGATION -->
<x-ui.navbar
    :phone="$phoneMobile"
    :hours="$openSummary . ' (' . $closedSummary . ')'"
    :address="$clinicAddress"
/>

<main class="flex-1">

    <!-- 2. HERO SECTION (Warm Ivory #F7F5F0 + Deep Clinical Teal #063833 — Calm, Zero Gaudy Gradients) -->
    <section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-16 lg:py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            <div class="lg:col-span-7 space-y-7">
                <x-ui.badge variant="gold">
                    <i data-lucide="shield-check" aria-hidden="true" class="w-3.5 h-3.5"></i>
                    Rawalpindi Clinical Headquarters &amp; MAXCARE INTERNATIONAL
                </x-ui.badge>

                <h1 class="text-4xl sm:text-5xl lg:text-[3.35rem] font-extrabold text-[#182B28] leading-[1.12]">
                    Care Comes First,<br>
                    <span class="text-[#063833]">Confidence Follows.</span>
                </h1>

                <p class="text-base sm:text-lg text-[#53615D] max-w-xl leading-relaxed">
                    Evidence-based dental surgery, aesthetic dermatology, and restorative care led by PMDC-accredited specialists in Satellite Town, Rawalpindi—trusted by local families and international patients worldwide.
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <x-ui.button :href="route('booking.index')" variant="primary" size="lg" icon="calendar">Book Priority Appointment</x-ui.button>
                    <x-ui.button :href="route('international.index')" variant="secondary" size="lg" icon="globe">MAXCARE INTERNATIONAL</x-ui.button>
                    <x-ui.button href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener noreferrer" variant="whatsapp" size="lg" icon="message-circle">WhatsApp</x-ui.button>
                </div>

                <!-- Live Quick Search / Booking Strip -->
                <form action="{{ route('booking.index') }}" method="GET" class="bg-white border border-[#E6E9E5] rounded-2xl p-4 shadow-[0_4px_20px_rgba(6,56,51,0.05)] grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                    <div>
                        <label for="mh-cat" class="block text-[11px] font-semibold uppercase tracking-wider text-[#53615D] mb-1">Specialty</label>
                        <select id="mh-cat" name="category" class="mc-control text-xs py-2.5">
                            <option value="">All Departments</option>
                            @foreach($categories as $cat) <option value="{{ $cat->slug }}">{{ $cat->title }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="mh-doc" class="block text-[11px] font-semibold uppercase tracking-wider text-[#53615D] mb-1">Specialist</label>
                        <select id="mh-doc" name="specialist_id" class="mc-control text-xs py-2.5">
                            <option value="">Next Available</option>
                            @foreach($specialists as $sp) <option value="{{ $sp->id }}">{{ $sp->name }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="mh-date" class="block text-[11px] font-semibold uppercase tracking-wider text-[#53615D] mb-1">Preferred Date</label>
                        <input id="mh-date" name="date" type="date" min="{{ date('Y-m-d') }}" value="{{ date('Y-m-d', strtotime('+1 day')) }}" class="mc-control text-xs py-2.5">
                    </div>
                    <x-ui.button type="submit" variant="primary" size="md" class="w-full" icon="search">Check Slots</x-ui.button>
                </form>
            </div>

            <div class="lg:col-span-5 space-y-4">
                <div class="bg-white p-3 rounded-3xl border border-[#E6E9E5] shadow-[0_12px_32px_rgba(6,56,51,0.08)]">
                    <x-ui.image :src="$heroImage" alt="Maxcare Clinics Rawalpindi Clinical Care" preset="hero" rounded="rounded-2xl" />
                    <div class="p-4 flex items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-[#8B6E36]">Verified Clinical Hours</p>
                            <p class="text-sm font-bold text-[#182B28] mt-0.5">{{ $openSummary }}</p>
                        </div>
                        <x-ui.badge variant="red">{{ $closedSummary }}</x-ui.badge>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. TRUST INDICATORS -->
    <section class="bg-white border-b border-[#E6E9E5] py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach([
                ['award', 'PMDC-Licensed Consultants', 'Board-qualified specialists with transparent credentials'],
                ['shield-check', 'Hospital-Grade Sterilization', 'Strict cross-infection & autoclave clinical protocols'],
                ['lock', 'Encrypted Patient Records', 'Canonical MRN & private diagnostic document vault'],
                ['globe', 'International Concierge', 'Multi-currency quotations & Islamabad airport pickup'],
            ] as [$icon, $title, $desc])
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-[#F7F5F0] border border-[#E6E9E5] text-[#063833] flex items-center justify-center shrink-0">
                    <i data-lucide="{{ $icon }}" aria-hidden="true" class="w-5 h-5"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-[#182B28]">{{ $title }}</h2>
                    <p class="text-xs text-[#53615D] mt-0.5 leading-relaxed">{{ $desc }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </section>

    <!-- 4. THREE SPECIALTIES -->
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            <div class="max-w-2xl space-y-3">
                <x-ui.badge variant="teal">Clinical Departments</x-ui.badge>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">Three Dedicated Centers of Excellence</h2>
                <p class="text-sm sm:text-base text-[#53615D]">Structured clinical pathways combining digital diagnostics, minimally invasive procedures, and specialist oversight.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($categories->take(3) as $cat)
                <x-ui.card :hover="true" :ivory="true" class="flex flex-col justify-between">
                    <div class="space-y-4">
                        <div class="w-12 h-12 rounded-2xl bg-[#063833] text-[#C6A66B] flex items-center justify-center">
                            <i data-lucide="{{ $cat->icon ?: 'stethoscope' }}" aria-hidden="true" class="w-6 h-6"></i>
                        </div>
                        <h3 class="text-xl font-bold text-[#182B28]">{{ $cat->title }}</h3>
                        <p class="text-sm text-[#53615D] leading-relaxed">{{ $cat->description }}</p>
                        <ul class="space-y-2 pt-3 border-t border-[#E6E9E5] text-xs">
                            @foreach($cat->services->take(3) as $srv)
                            <li class="flex justify-between gap-2 text-[#182B28] font-medium">
                                <a href="{{ route('services.show', [$cat->slug, $srv->slug]) }}" class="hover:text-[#063833] truncate">{{ $srv->title }}</a>
                                <span class="text-[#53615D] shrink-0">{{ $srv->formattedPrice() }}</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    <x-slot:footer>
                        <a href="{{ route('services.category', $cat->slug) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#063833] hover:underline">
                            Explore {{ $cat->title }} <i data-lucide="arrow-right" aria-hidden="true" class="w-3.5 h-3.5"></i>
                        </a>
                    </x-slot:footer>
                </x-ui.card>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 5. FEATURED TREATMENTS -->
    <section class="py-20 bg-[#F7F5F0] border-y border-[#E6E9E5]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div class="space-y-2">
                    <x-ui.badge variant="gold">Transparent Care</x-ui.badge>
                    <h2 class="text-3xl font-extrabold text-[#182B28]">Featured Clinical Treatments</h2>
                </div>
                <x-ui.button :href="route('services.index')" variant="secondary" size="sm" icon="arrow-right">View All Treatments</x-ui.button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($featuredServices as $srv)
                <x-ui.card :hover="true" padding="p-6" class="flex flex-col justify-between">
                    <x-slot:media>
                        <x-ui.image :src="$srv->image_path" :alt="$srv->title" preset="service_card" rounded="rounded-none" />
                    </x-slot:media>
                    <div class="space-y-3">
                        <div class="flex items-center justify-between text-xs">
                            <x-ui.badge variant="ivory">{{ $srv->category?->title }}</x-ui.badge>
                            <span class="text-[#53615D] font-medium">{{ $srv->duration_minutes }} mins</span>
                        </div>
                        <h3 class="text-lg font-bold text-[#182B28]">
                            <a href="{{ route('services.show', [$srv->category->slug, $srv->slug]) }}" class="hover:text-[#063833]">{{ $srv->title }}</a>
                        </h3>
                        <p class="text-sm text-[#53615D] line-clamp-2 leading-relaxed">{{ $srv->short_description }}</p>
                    </div>
                    <x-slot:footer>
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="block text-[11px] text-[#53615D]">Estimated Fee</span>
                                <span class="text-sm font-bold text-[#063833]">{{ $srv->formattedPrice() }}</span>
                            </div>
                            <x-ui.button :href="route('booking.index', ['service_id' => $srv->id])" variant="primary" size="sm">Book</x-ui.button>
                        </div>
                    </x-slot:footer>
                </x-ui.card>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 6. SPECIALISTS -->
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div class="space-y-2 max-w-2xl">
                    <x-ui.badge variant="teal">Clinical Leadership</x-ui.badge>
                    <h2 class="text-3xl font-extrabold text-[#182B28]">Meet Our Accredited Specialists</h2>
                    <p class="text-sm text-[#53615D]">Experienced dental surgeons, orthodontists, dermatologists, and restorative specialists dedicated to measurable patient outcomes.</p>
                </div>
                <x-ui.button :href="route('doctors.index')" variant="secondary" size="sm">All Specialists</x-ui.button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($specialists->take(4) as $doc)
                <x-ui.card :hover="true" padding="p-5" class="flex flex-col justify-between">
                    <x-slot:media>
                        <x-ui.image :src="$doc->avatar_path" :alt="$doc->name" preset="doctor" rounded="rounded-none" objectPosition="object-top" />
                    </x-slot:media>
                    <div class="space-y-2">
                        <p class="text-[11px] font-semibold text-[#8B6E36] uppercase tracking-wide">{{ $doc->qualification_summary }}</p>
                        <h3 class="text-base font-bold text-[#182B28]"><a href="{{ route('doctors.show', $doc->slug) }}" class="hover:text-[#063833]">{{ $doc->name }}</a></h3>
                        <p class="text-xs text-[#53615D]">{{ $doc->title }}</p>
                    </div>
                    <x-slot:footer>
                        <div class="flex gap-2">
                            <x-ui.button :href="route('doctors.show', $doc->slug)" variant="ghost" size="sm" class="w-1/2">Profile</x-ui.button>
                            <x-ui.button :href="route('booking.index', ['specialist_id' => $doc->id])" variant="primary" size="sm" class="w-1/2">Consult</x-ui.button>
                        </div>
                    </x-slot:footer>
                </x-ui.card>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 7. WHY MAXCARE & 8. PATIENT JOURNEY -->
    <section class="py-20 bg-[#F7F5F0] border-y border-[#E6E9E5]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-16">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
                <div class="lg:col-span-5 space-y-4">
                    <x-ui.badge variant="gold">Why Maxcare Clinics</x-ui.badge>
                    <h2 class="text-3xl font-extrabold text-[#182B28]">Clinical Precision Without Compromise</h2>
                    <p class="text-sm text-[#53615D] leading-relaxed">We design every appointment around unhurried diagnostics, transparent treatment options, and long-term patient safety rather than high-volume turnover.</p>
                </div>
                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach([
                        ['01', 'Evidence-Based Protocols', 'Every treatment plan is clinically reviewed with digital diagnostics before intervention.'],
                        ['02', 'Transparent Pricing Policy', 'Clear estimates or consultation-based quotations—zero hidden clinical fees.'],
                        ['03', 'Privacy-First Medical Records', 'Encrypted clinical notes, documented consent ledger, and strict role-based data access.'],
                        ['04', 'Seamless Continuity of Care', 'One Medical Record Number linking local visits, international plans, and camp screenings.'],
                    ] as [$num, $t, $d])
                    <x-ui.card>
                        <span class="mc-heading text-xs font-extrabold text-[#C6A66B]">{{ $num }}</span>
                        <h3 class="text-base font-bold text-[#182B28] mt-1">{{ $t }}</h3>
                        <p class="text-xs text-[#53615D] mt-1.5 leading-relaxed">{{ $d }}</p>
                    </x-ui.card>
                    @endforeach
                </div>
            </div>

            <!-- 8. PATIENT JOURNEY -->
            <div class="bg-white rounded-3xl border border-[#E6E9E5] p-8 sm:p-10 space-y-8">
                <div class="text-center max-w-2xl mx-auto space-y-2">
                    <x-ui.badge variant="teal">Your Patient Journey</x-ui.badge>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#182B28]">Four Calm Steps From Enquiry to Recovery</h2>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach([
                        ['1', 'Select & Book Online', 'Pick your treatment, qualified clinician, and real-time slot synced with verified clinic hours.'],
                        ['2', 'Instant Confirmation', 'Receive your reference token, calendar invite (.ics), and QR check-in pass.'],
                        ['3', 'Specialist Evaluation', 'Arrive at Chandni Chowk HQ for fast QR check-in and unhurried clinical diagnosis.'],
                        ['4', 'Guided Aftercare', 'Follow structured post-op guidelines with direct specialist follow-up support.'],
                    ] as [$step, $title, $desc])
                    <div class="space-y-2.5">
                        <div class="w-9 h-9 rounded-full bg-[#063833] text-white text-xs font-bold flex items-center justify-center">{{ $step }}</div>
                        <h3 class="text-sm font-bold text-[#182B28]">{{ $title }}</h3>
                        <p class="text-xs text-[#53615D] leading-relaxed">{{ $desc }}</p>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <!-- 9. TRANSFORMATIONS (Consent-Verified) -->
    @if($cases->isNotEmpty())
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div class="space-y-2">
                    <x-ui.badge variant="teal">Consent-Verified Outcomes</x-ui.badge>
                    <h2 class="text-3xl font-extrabold text-[#182B28]">Patient Transformations</h2>
                </div>
                <x-ui.button :href="route('transformations.index')" variant="secondary" size="sm">View Full Gallery</x-ui.button>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($cases as $case)
                <x-ui.card padding="p-5" class="space-y-4">
                    <div class="relative rounded-xl overflow-hidden aspect-[4/3] bg-[#F7F5F0] border border-[#E6E9E5]" x-data="{ pos: 50 }">
                        <img src="{{ asset($case->before_image_path) }}" alt="{{ $case->title }} Before" loading="lazy" class="absolute inset-0 w-full h-full object-cover">
                        <div class="absolute inset-0 overflow-hidden" :style="'width: ' + pos + '%'">
                            <img src="{{ asset($case->after_image_path) }}" alt="{{ $case->title }} After" loading="lazy" class="absolute inset-0 w-full h-full object-cover max-w-none" style="width: 100%;">
                        </div>
                        <div class="absolute top-0 bottom-0 w-0.5 bg-white z-10" :style="'left: ' + pos + '%'">
                            <div class="absolute top-1/2 -translate-y-1/2 -translate-x-1/2 w-7 h-7 rounded-full bg-[#063833] text-white border-2 border-white flex items-center justify-center text-xs">↔</div>
                        </div>
                        <input type="range" min="0" max="100" x-model="pos" aria-label="Slide to compare before and after for {{ $case->title }}" class="absolute inset-0 w-full h-full opacity-0 cursor-ew-resize z-20">
                    </div>
                    <div class="space-y-1">
                        <p class="text-[11px] font-semibold uppercase text-[#8B6E36]">{{ $case->service?->title ?? 'Clinical Case' }}</p>
                        <h3 class="text-base font-bold text-[#182B28]">{{ $case->title }}</h3>
                        <p class="text-xs text-[#53615D] leading-relaxed">{{ $case->case_summary }}</p>
                    </div>
                </x-ui.card>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- 10. TESTIMONIALS & 11. MEDICAL CAMPS -->
    <section class="py-20 bg-[#F7F5F0] border-t border-[#E6E9E5]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-16">
            @if($testimonials->isNotEmpty())
            <div class="space-y-8">
                <div class="text-center max-w-xl mx-auto space-y-2">
                    <x-ui.badge variant="gold">Patient Stories</x-ui.badge>
                    <h2 class="text-3xl font-extrabold text-[#182B28]">Verified Patient Experiences</h2>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach($testimonials as $t)
                    <x-ui.card>
                        <div class="text-[#C6A66B] text-sm tracking-widest mb-3" aria-label="{{ $t->rating }} stars">{{ str_repeat('★', $t->rating) }}</div>
                        <p class="text-sm text-[#182B28] leading-relaxed">"{{ $t->content }}"</p>
                        <div class="mt-4 pt-3 border-t border-[#E6E9E5] flex justify-between text-xs">
                            <strong class="text-[#182B28]">{{ $t->display_name }}</strong>
                            <span class="text-[#53615D]">{{ $t->patient_country }}</span>
                        </div>
                    </x-ui.card>
                    @endforeach
                </div>
            </div>
            @endif

            @if($upcomingCamps->isNotEmpty())
            <div class="space-y-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                    <div class="space-y-2">
                        <x-ui.badge variant="teal">Community Outreach</x-ui.badge>
                        <h2 class="text-3xl font-extrabold text-[#182B28]">Medical &amp; Dental Screening Camps</h2>
                    </div>
                    <x-ui.button :href="route('camps.index')" variant="secondary" size="sm">All Camps</x-ui.button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach($upcomingCamps as $camp)
                    <x-ui.card :hover="true" class="flex flex-col justify-between">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <x-ui.badge variant="teal">{{ strtoupper($camp->camp_type) }} CAMP</x-ui.badge>
                                <span class="text-xs font-medium text-[#53615D]">{{ $camp->start_date->format('M d, Y') }}</span>
                            </div>
                            <h3 class="text-lg font-bold text-[#182B28]">{{ $camp->title }}</h3>
                            <p class="text-xs text-[#53615D]">{{ $camp->venue_name }} &bull; {{ $camp->city }}</p>
                        </div>
                        <x-slot:footer>
                            <x-ui.button :href="route('camps.register', $camp->slug)" variant="primary" size="sm" class="w-full" icon="qr-code">Register &amp; Get QR Pass</x-ui.button>
                        </x-slot:footer>
                    </x-ui.card>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </section>

    <!-- 12. INTERNATIONAL SERVICES (Refined Solid Dark Teal #063833 Band — No Noisy Gradients) -->
    <section class="py-20 bg-[#063833] text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-7 space-y-5">
                <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-[#C6A66B] border border-[#C6A66B]/40 px-3.5 py-1 rounded-full">
                    <i data-lucide="globe" aria-hidden="true" class="w-3.5 h-3.5"></i> MAXCARE INTERNATIONAL
                </span>
                <h2 class="mc-heading text-3xl sm:text-4xl font-extrabold text-white">Dedicated Care for Overseas Patients</h2>
                <p class="text-sm sm:text-base text-white/80 leading-relaxed max-w-2xl">
                    Submit X-rays or clinical photos into our encrypted private vault before flying to Islamabad. Receive a clinician-verified quotation in USD, GBP, or AED within 48 hours—with airport transfer and stay coordination.
                </p>
                <div class="flex flex-wrap gap-3 pt-2">
                    <a href="{{ route('international.enquire') }}" class="inline-flex items-center gap-2 bg-[#C6A66B] hover:bg-[#b59457] text-[#182B28] font-bold text-sm px-6 py-3.5 rounded-xl transition">Request International Quote</a>
                    <a href="{{ route('international.index') }}" class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/15 border border-white/20 text-white font-semibold text-sm px-6 py-3.5 rounded-xl transition">Explore Packages</a>
                </div>
            </div>
            <div class="lg:col-span-5 grid grid-cols-2 gap-4 text-xs">
                @foreach([
                    ['USD / GBP / AED', 'Locked multi-currency treatment quotations'],
                    ['48-Hour SLA', 'Remote specialist evaluation before travel'],
                    ['35 Min Transfer', 'Islamabad International Airport pickup desk'],
                    ['Private Vault', 'Encrypted OPG X-ray & care plan sharing'],
                ] as [$h, $sub])
                <div class="bg-white/5 border border-white/10 rounded-2xl p-5 space-y-1">
                    <div class="mc-heading font-bold text-[#C6A66B] text-base">{{ $h }}</div>
                    <p class="text-white/75 leading-relaxed">{{ $sub }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 13. FAQs (Clean Accordion) -->
    @if($faqs->isNotEmpty())
    <section class="py-20 bg-white">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8" x-data="{ openIdx: 0 }">
            <div class="text-center space-y-2">
                <x-ui.badge variant="ivory">Patient Guidance</x-ui.badge>
                <h2 class="text-3xl font-extrabold text-[#182B28]">Frequently Asked Questions</h2>
            </div>
            <div class="divide-y divide-[#E6E9E5] border border-[#E6E9E5] rounded-2xl bg-white overflow-hidden">
                @foreach($faqs as $idx => $faq)
                <div>
                    <button type="button" @click="openIdx = openIdx === {{ $idx }} ? null : {{ $idx }}" :aria-expanded="openIdx === {{ $idx }}" class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 hover:bg-[#F7F5F0]/60 transition">
                        <span class="font-bold text-sm text-[#182B28]">{{ $faq->question }}</span>
                        <i data-lucide="chevron-down" aria-hidden="true" class="w-4 h-4 text-[#063833] shrink-0 transition-transform" :class="openIdx === {{ $idx }} ? 'rotate-180' : ''"></i>
                    </button>
                    <div x-show="openIdx === {{ $idx }}" x-cloak class="px-6 pb-5 text-sm text-[#53615D] leading-relaxed">
                        {{ $faq->answer }}
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- 14. CONTACT SECTION -->
    <section class="py-20 bg-[#F7F5F0] border-t border-[#E6E9E5]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-5 space-y-6">
                <x-ui.badge variant="teal">Visit Rawalpindi HQ</x-ui.badge>
                <h2 class="text-3xl font-extrabold text-[#182B28]">Schedule a Visit or Speak With Reception</h2>
                <div class="space-y-3 text-sm">
                    <x-ui.card padding="p-4">
                        <p class="text-xs font-bold uppercase text-[#8B6E36]">Address</p>
                        <p class="text-[#182B28] font-medium mt-0.5">{{ $clinicAddress }}</p>
                    </x-ui.card>
                    <x-ui.card padding="p-4">
                        <p class="text-xs font-bold uppercase text-[#8B6E36]">Verified Clinical Hours</p>
                        <p class="text-[#182B28] font-semibold mt-0.5">{{ $openSummary }}</p>
                        <p class="text-xs font-semibold text-[#A70000]">{{ $closedSummary }}</p>
                    </x-ui.card>
                    <x-ui.card padding="p-4">
                        <p class="text-xs font-bold uppercase text-[#8B6E36]">Direct Desk</p>
                        <p class="text-[#182B28] font-semibold mt-0.5">{{ $phoneMobile }} &bull; {{ $clinicEmail }}</p>
                    </x-ui.card>
                </div>
                <div class="flex flex-wrap gap-3">
                    <x-ui.button :href="route('contact.index')" variant="primary" icon="mail">Send Patient Enquiry</x-ui.button>
                    <x-ui.button href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener noreferrer" variant="whatsapp" icon="message-circle">WhatsApp Desk</x-ui.button>
                </div>
            </div>
            <div class="lg:col-span-7 rounded-3xl overflow-hidden border border-[#E6E9E5] h-96 bg-white">
                <iframe title="Maxcare Clinics Rawalpindi Map" src="{{ $clinicSettings['google_maps_embed'] ?? 'https://maps.google.com/maps?q=33.6331,73.0664&z=16&output=embed' }}" width="100%" height="100%" style="border:0;" loading="lazy"></iframe>
            </div>
        </div>
    </section>

</main>

<!-- 15. FOOTER -->
<footer class="bg-[#063833] text-white/80 pt-16 pb-10 border-t border-white/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-10 pb-10 border-b border-white/10 text-sm">
            <div class="space-y-3">
                <span class="mc-heading text-lg font-extrabold text-white block">MAXCARE <span class="text-[#C6A66B]">CLINICS</span></span>
                <p class="text-xs text-white/70 leading-relaxed">Care Comes First, Confidence Follows. Accredited clinical &amp; dental healthcare in Rawalpindi and MAXCARE INTERNATIONAL.</p>
            </div>
            <div class="space-y-2 text-xs">
                <h4 class="text-white font-bold uppercase tracking-wider mb-3">Clinical Portal</h4>
                <a href="{{ route('services.index') }}" class="block hover:text-[#C6A66B]">Treatments</a>
                <a href="{{ route('doctors.index') }}" class="block hover:text-[#C6A66B]">Specialists</a>
                <a href="{{ route('international.index') }}" class="block hover:text-[#C6A66B]">MAXCARE INTERNATIONAL</a>
                <a href="{{ route('camps.index') }}" class="block hover:text-[#C6A66B]">Medical Camps</a>
            </div>
            <div class="space-y-2 text-xs">
                <h4 class="text-white font-bold uppercase tracking-wider mb-3">Hours</h4>
                <p class="text-white font-semibold">{{ $openSummary }}</p>
                <p class="text-[#C6A66B]">{{ $closedSummary }}</p>
            </div>
            <div class="space-y-2 text-xs">
                <h4 class="text-white font-bold uppercase tracking-wider mb-3">Governance</h4>
                <a href="{{ route('legal.privacy') }}" class="block hover:text-[#C6A66B]">Privacy Policy</a>
                <a href="{{ route('legal.terms') }}" class="block hover:text-[#C6A66B]">Terms of Service</a>
                <a href="{{ route('legal.disclaimer') }}" class="block hover:text-[#C6A66B]">Medical Disclaimer</a>
                <a href="{{ route('ai.llms') }}" class="block hover:text-[#C6A66B]">AI Clinic Profile (/llms.txt)</a>
            </div>
        </div>
        <div class="pt-6 flex flex-col sm:flex-row justify-between items-center text-xs text-white/60 gap-3">
            <span>&copy; {{ date('Y') }} Maxcare Clinics Rawalpindi. All rights reserved.</span>
            <span>Healthcare Design System Preview</span>
        </div>
    </div>
</footer>
@endsection
