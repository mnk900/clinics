@props([
    'logo' => null,
    'tagline' => 'Care Comes First, Confidence Follows.',
    'phone' => '+92 300 0559132',
    'hours' => 'Saturday – Thursday: 10:00 AM – 10:00 PM (Friday: Closed)',
    'address' => 'Chandni Chowk, Satellite Town, Rawalpindi',
])

@php
    $logoUrl = asset($logo ?: \App\Models\ClinicSetting::getValue('site_logo', 'images/logo.png'));
@endphp

<!-- Top Clinical Info Strip -->
<div class="bg-[#063833] text-white/90 text-xs border-b border-white/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-wrap justify-between items-center gap-2">
        <div class="flex items-center gap-5 min-w-0">
            <span class="inline-flex items-center gap-1.5 min-w-0">
                <i data-lucide="map-pin" aria-hidden="true" class="w-3.5 h-3.5 text-[#C6A66B] shrink-0"></i>
                <span class="truncate max-w-[220px] sm:max-w-xs">{{ $address }}</span>
            </span>
            <span class="hidden lg:inline-flex items-center gap-1.5 shrink-0">
                <i data-lucide="clock" aria-hidden="true" class="w-3.5 h-3.5 text-[#C6A66B] shrink-0"></i>
                <span>{{ $hours }}</span>
            </span>
        </div>
        <div class="flex items-center gap-4 font-medium shrink-0">
            <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="hover:text-[#C6A66B] transition inline-flex items-center gap-1.5">
                <i data-lucide="phone" aria-hidden="true" class="w-3.5 h-3.5 text-[#C6A66B]"></i> {{ $phone }}
            </a>
            <span class="text-white/25 hidden sm:inline" aria-hidden="true">|</span>
            <a href="{{ route('international.index') }}" class="hidden sm:inline-flex hover:text-[#C6A66B] transition items-center gap-1">
                <i data-lucide="globe" aria-hidden="true" class="w-3.5 h-3.5 text-[#C6A66B]"></i> International
            </a>
            <span class="text-white/25" aria-hidden="true">|</span>
            <a href="{{ route('login') }}" class="hover:text-[#C6A66B] transition inline-flex items-center gap-1.5">
                <i data-lucide="shield-check" aria-hidden="true" class="w-3.5 h-3.5 text-[#C6A66B]"></i> Staff
            </a>
        </div>
    </div>
</div>

<!-- Main Sticky Header -->
<header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-[#E6E9E5]" x-data="{ mobileOpen: false, specOpen: false }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-20 gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3 group shrink-0">
                <div class="h-11 w-11 rounded-xl bg-[#F7F5F0] border border-[#E6E9E5] p-1.5 flex items-center justify-center shrink-0">
                    <img src="{{ $logoUrl }}" alt="Maxcare Clinics Logo" class="h-full w-full object-contain">
                </div>
                <div>
                    <span class="mc-heading block text-lg font-extrabold text-[#182B28] leading-tight tracking-tight">
                        MAXCARE <span class="text-[#063833]">CLINICS</span>
                    </span>
                    <span class="hidden sm:block text-[11px] font-medium text-[#53615D]">{{ $tagline }}</span>
                </div>
            </a>

            <nav aria-label="Main Navigation" class="hidden xl:flex items-center gap-6 text-sm font-medium text-[#182B28]">
                <a href="{{ route('home') }}" class="hover:text-[#063833] transition {{ request()->routeIs('home') ? 'text-[#063833] font-bold' : '' }}">Home</a>
                <a href="{{ route('about.index') }}" class="hover:text-[#063833] transition {{ request()->routeIs('about.*') ? 'text-[#063833] font-bold' : '' }}">About</a>

                <!-- Specialties Dropdown -->
                <div class="relative" @mouseenter="specOpen = true" @mouseleave="specOpen = false">
                    <button type="button" @click="specOpen = !specOpen" :aria-expanded="specOpen" class="inline-flex items-center gap-1 hover:text-[#063833] transition {{ request()->routeIs('services.*', 'specialties.*') ? 'text-[#063833] font-bold' : '' }}">
                        <span>Specialties</span>
                        <i data-lucide="chevron-down" aria-hidden="true" class="w-3.5 h-3.5"></i>
                    </button>
                    <div x-show="specOpen" x-cloak class="absolute left-0 top-full pt-2 w-60 z-50">
                        <div class="bg-white rounded-2xl border border-[#E6E9E5] shadow-lg py-2 text-xs font-medium">
                            <a href="{{ route('specialties.index') }}" class="block px-4 py-2.5 text-[#182B28] hover:bg-[#F7F5F0] font-semibold">All Specialties &amp; Treatments</a>
                            <div class="border-t border-[#E6E9E5] my-1"></div>
                            <a href="{{ route('specialties.dental') }}" class="block px-4 py-2 text-[#53615D] hover:bg-[#F7F5F0] hover:text-[#063833]">Dental Care</a>
                            <a href="{{ route('specialties.aesthetics') }}" class="block px-4 py-2 text-[#53615D] hover:bg-[#F7F5F0] hover:text-[#063833]">Aesthetics &amp; Dermatology</a>
                            <a href="{{ route('specialties.hair') }}" class="block px-4 py-2 text-[#53615D] hover:bg-[#F7F5F0] hover:text-[#063833]">Hair Restoration</a>
                        </div>
                    </div>
                </div>

                <a href="{{ route('doctors.index') }}" class="hover:text-[#063833] transition {{ request()->routeIs('doctors.*', 'specialists.*') ? 'text-[#063833] font-bold' : '' }}">Specialists</a>
                <a href="{{ route('transformations.index') }}" class="hover:text-[#063833] transition {{ request()->routeIs('transformations.*') ? 'text-[#063833] font-bold' : '' }}">Transformations</a>
                <a href="{{ route('testimonials.index') }}" class="hover:text-[#063833] transition {{ request()->routeIs('testimonials.*') ? 'text-[#063833] font-bold' : '' }}">Testimonials</a>
                <a href="{{ route('camps.index') }}" class="hover:text-[#063833] transition {{ request()->routeIs('camps.*') ? 'text-[#063833] font-bold' : '' }}">Camps</a>
                <a href="{{ route('contact.index') }}" class="hover:text-[#063833] transition {{ request()->routeIs('contact.*') ? 'text-[#063833] font-bold' : '' }}">Contact</a>
            </nav>

            <div class="hidden sm:flex items-center gap-3 shrink-0">
                <x-ui.button :href="route('booking.index')" variant="primary" size="md" icon="calendar">Book Appointment</x-ui.button>
            </div>

            <button type="button" @click="mobileOpen = !mobileOpen" :aria-expanded="mobileOpen" aria-label="Toggle Menu" class="xl:hidden p-2 rounded-xl border border-[#E6E9E5] text-[#182B28]">
                <i data-lucide="menu" aria-hidden="true" class="w-5 h-5"></i>
            </button>
        </div>
    </div>

    <!-- Mobile & Tablet Responsive Drawer -->
    <div x-show="mobileOpen" @click.away="mobileOpen = false" x-cloak class="xl:hidden bg-white border-b border-[#E6E9E5] px-6 py-5 space-y-2 text-sm font-medium text-[#182B28] max-h-[80vh] overflow-y-auto">
        <a href="{{ route('home') }}" class="block py-1.5 hover:text-[#063833]">Home</a>
        <a href="{{ route('about.index') }}" class="block py-1.5 hover:text-[#063833]">About MAXCARE</a>
        <div class="pl-3 border-l-2 border-[#E6E9E5] space-y-1.5 py-1 text-xs">
            <a href="{{ route('specialties.index') }}" class="block py-1 font-semibold text-[#063833]">Our Specialties (All)</a>
            <a href="{{ route('specialties.dental') }}" class="block py-1 text-[#53615D]">Dental Care</a>
            <a href="{{ route('specialties.aesthetics') }}" class="block py-1 text-[#53615D]">Aesthetics &amp; Dermatology</a>
            <a href="{{ route('specialties.hair') }}" class="block py-1 text-[#53615D]">Hair Restoration</a>
        </div>
        <a href="{{ route('doctors.index') }}" class="block py-1.5 hover:text-[#063833]">Our Specialists</a>
        <a href="{{ route('transformations.index') }}" class="block py-1.5 hover:text-[#063833]">Patient Transformations</a>
        <a href="{{ route('testimonials.index') }}" class="block py-1.5 hover:text-[#063833]">Patient Testimonials</a>
        <a href="{{ route('camps.index') }}" class="block py-1.5 hover:text-[#063833]">Medical &amp; Dental Camps</a>
        <a href="{{ route('international.index') }}" class="block py-1.5 text-[#063833] font-semibold">MAXCARE INTERNATIONAL</a>
        <a href="{{ route('contact.index') }}" class="block py-1.5 hover:text-[#063833]">Contact Us</a>
        <div class="pt-3">
            <x-ui.button :href="route('booking.index')" variant="primary" size="lg" class="w-full" icon="calendar">Book Appointment</x-ui.button>
        </div>
    </div>
</header>
