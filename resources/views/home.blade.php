@extends('layouts.app')

@section('title', 'Maxcare Clinics | Care Comes First, Confidence Follows')

@section('content')
<!-- Hero Section -->
<section class="relative bg-gradient-to-b from-slate-950 via-slate-900 to-slate-950 text-white overflow-hidden pt-12 pb-24 lg:pt-20 lg:pb-32 border-b border-slate-800">
    <!-- Decorative background elements -->
    <div class="absolute top-0 right-0 -mr-20 -mt-20 w-96 h-96 bg-red-700/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute bottom-0 left-0 -ml-20 -mb-20 w-96 h-96 bg-rose-600/15 rounded-full blur-3xl pointer-events-none"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            
            <!-- Hero Left Text -->
            <div class="lg:col-span-7 space-y-8 text-center lg:text-left">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-red-950/60 border border-red-800/60 text-rose-300 text-xs font-semibold tracking-wide uppercase">
                    <span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span> Premier Rawalpindi Aesthetic & Medical Centre
                </div>

                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold font-heading tracking-tight leading-tight">
                    Care Comes First,<br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-red-400 via-rose-400 to-rose-200">
                        Confidence Follows.
                    </span>
                </h1>

                <p class="text-slate-300 text-lg sm:text-xl max-w-2xl leading-relaxed font-light">
                    Welcome to <strong class="text-white font-semibold">Maxcare Clinics</strong>. We deliver advanced 3D digital dentistry, medical-grade aesthetic dermatology, and natural FUE hair restoration with uncompromised clinical precision in Rawalpindi.
                </p>

                <!-- Value Highlights Grid -->
                <div class="grid grid-cols-3 gap-4 pt-2 border-t border-slate-800 text-left">
                    <div>
                        <div class="text-2xl lg:text-3xl font-bold font-heading text-red-400">3,500+</div>
                        <div class="text-xs text-slate-400 font-medium">Successful FUE Transplants</div>
                    </div>
                    <div>
                        <div class="text-2xl lg:text-3xl font-bold font-heading text-rose-400">100%</div>
                        <div class="text-xs text-slate-400 font-medium">Natural Smile Designs</div>
                    </div>
                    <div>
                        <div class="text-2xl lg:text-3xl font-bold font-heading text-red-300">12+ Yrs</div>
                        <div class="text-xs text-slate-400 font-medium">Clinical Excellence</div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
                    <a href="{{ route('booking.index') }}" class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-red-700 to-rose-700 hover:from-red-800 hover:to-rose-800 text-white font-bold text-base px-8 py-4 rounded-xl shadow-lg shadow-red-700/25 transition transform hover:-translate-y-0.5">
                        <i data-lucide="calendar-check" class="w-5 h-5"></i>
                        <span>Book Priority Consultation</span>
                    </a>
                    <a href="#specializations" class="inline-flex items-center justify-center gap-2 bg-slate-800/80 hover:bg-slate-800 text-slate-200 font-semibold text-base px-8 py-4 rounded-xl border border-slate-700 transition">
                        <span>Explore Treatments</span>
                        <i data-lucide="arrow-down" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>

            <!-- Hero Right Interactive Quick Appointment Box -->
            <div class="lg:col-span-5">
                <div class="bg-white/95 backdrop-blur-xl p-8 rounded-3xl shadow-2xl border border-white/20 text-slate-800 space-y-6">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <div>
                            <h3 class="text-xl font-bold font-heading text-slate-900">Priority Booking Bar</h3>
                            <p class="text-xs text-slate-500">Check instant doctor availability</p>
                        </div>
                        <span class="p-2 bg-rose-50 text-red-700 rounded-xl">
                            <i data-lucide="clock" class="w-6 h-6"></i>
                        </span>
                    </div>

                    <form action="{{ route('booking.index') }}" method="GET" class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Select Treatment Specialty</label>
                            <select name="category" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm text-slate-800 font-medium focus:ring-2 focus:ring-red-600 focus:border-red-600 outline-none transition">
                                <option value="">All Core Specializations</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->slug }}">{{ $cat->title }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Preferred Specialist</label>
                            <select name="specialist_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm text-slate-800 font-medium focus:ring-2 focus:ring-red-600 focus:border-red-600 outline-none transition">
                                <option value="">Next Available Specialist</option>
                                @foreach($specialists as $spec)
                                    <option value="{{ $spec->id }}">{{ $spec->name }} ({{ $spec->title }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Desired Appointment Date</label>
                            <input type="date" min="{{ date('Y-m-d') }}" value="{{ date('Y-m-d', strtotime('+1 day')) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm text-slate-800 font-medium focus:ring-2 focus:ring-red-600 focus:border-red-600 outline-none transition">
                        </div>

                        <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-4 rounded-xl shadow-md transition flex items-center justify-center gap-2">
                            <i data-lucide="search" class="w-4 h-4 text-rose-400"></i>
                            <span>Check Time Slot Availability</span>
                        </button>

                        <p class="text-center text-xs text-slate-400">
                            Strict Mon – Sat 10:00 AM – 8:00 PM schedule. No waiting queue.
                        </p>
                    </form>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Specialization Hub -->
<section id="specializations" class="py-20 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="text-center max-w-3xl mx-auto mb-16 space-y-4">
            <span class="text-red-700 font-bold text-xs uppercase tracking-widest bg-rose-50 px-3 py-1 rounded-full border border-rose-100">Medical Excellence</span>
            <h2 class="text-3xl sm:text-4xl font-extrabold font-heading text-slate-900">
                Core Clinical Specializations
            </h2>
            <p class="text-slate-600 leading-relaxed">
                Maxcare Clinics combines advanced technology with meticulous medical protocols to enhance your health, smile, and natural self-confidence.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @foreach($categories as $category)
            <div class="bg-white rounded-3xl p-8 shadow-sm hover:shadow-xl transition-all duration-300 border border-slate-100 flex flex-col justify-between group">
                <div>
                    <div class="w-14 h-14 rounded-2xl bg-rose-50 border border-rose-100 text-red-700 flex items-center justify-center mb-6 group-hover:bg-red-700 group-hover:text-white transition-colors duration-300 shadow-sm">
                        @if($category->icon == 'smile')
                            <i data-lucide="smile" class="w-8 h-8"></i>
                        @elseif($category->icon == 'sparkles')
                            <i data-lucide="sparkles" class="w-8 h-8"></i>
                        @else
                            <i data-lucide="scissors" class="w-8 h-8"></i>
                        @endif
                    </div>

                    <h3 class="text-2xl font-bold font-heading text-slate-900 mb-3 group-hover:text-red-700 transition">
                        {{ $category->title }}
                    </h3>

                    <p class="text-slate-600 text-sm leading-relaxed mb-6">
                        {{ $category->description }}
                    </p>

                    <div class="border-t border-slate-100 pt-4 mb-6">
                        <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Popular Treatments</h4>
                        <ul class="space-y-2">
                            @foreach($category->services->take(4) as $service)
                            <li class="flex items-center justify-between text-sm text-slate-700 font-medium">
                                <a href="{{ route('services.show', [$category->slug, $service->slug]) }}" class="hover:text-red-700 flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-600"></span>
                                    <span>{{ $service->title }}</span>
                                </a>
                                @if($service->starting_price)
                                    <span class="text-xs font-semibold text-slate-500">From PKR {{ number_format($service->starting_price) }}</span>
                                @endif
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <a href="{{ route('services.category', $category->slug) }}" class="inline-flex items-center gap-2 text-sm font-bold text-red-700 hover:text-red-800 group-hover:translate-x-1 transition-transform">
                    <span>View All Category Treatments</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
            </div>
            @endforeach
        </div>

    </div>
</section>

<!-- Featured Treatments Section -->
<section class="py-20 bg-white border-y border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-12 gap-4">
            <div>
                <span class="text-red-700 font-bold text-xs uppercase tracking-widest">High Conversion Solutions</span>
                <h2 class="text-3xl font-extrabold font-heading text-slate-900 mt-1">Featured Medical Treatments</h2>
            </div>
            <a href="{{ route('services.index') }}" class="inline-flex items-center gap-2 font-bold text-red-700 hover:text-red-800">
                <span>View Full Procedure Directory</span>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @foreach($featuredServices as $service)
            <div class="bg-slate-50 rounded-2xl overflow-hidden border border-slate-200/80 hover:border-red-600 transition shadow-sm hover:shadow-md flex flex-col justify-between group">
                <div>
                    @if($service->image_path)
                    <div class="h-44 w-full bg-slate-200 overflow-hidden relative">
                        <img src="{{ asset($service->image_path) }}" alt="{{ $service->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    </div>
                    @endif

                    <div class="p-6">
                        <div class="flex justify-between items-start mb-4">
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-md bg-rose-100 text-rose-900 font-bold">
                                {{ $service->category->title }}
                            </span>
                            <span class="text-xs font-medium text-slate-500 flex items-center gap-1">
                                <i data-lucide="clock" class="w-3.5 h-3.5"></i> {{ $service->duration_minutes }} mins
                            </span>
                        </div>

                        <h3 class="text-xl font-bold font-heading text-slate-900 mb-2">
                            <a href="{{ route('services.show', [$service->category->slug, $service->slug]) }}" class="hover:text-red-700">
                                {{ $service->title }}
                            </a>
                        </h3>

                        <p class="text-slate-600 text-sm leading-relaxed mb-6">
                            {{ $service->short_description }}
                        </p>

                        @if($service->benefits_json)
                        <div class="flex flex-wrap gap-1.5 mb-6">
                            @foreach($service->benefits_json as $benefit)
                                <span class="text-xs bg-white text-slate-700 px-2.5 py-1 rounded-full border border-slate-200">
                                    ✓ {{ $benefit }}
                                </span>
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>

                <div class="p-6 pt-0">
                    <div class="pt-4 border-t border-slate-200 flex items-center justify-between">
                        <div>
                            <span class="text-xs text-slate-400 block">Starting Fee</span>
                            <span class="text-lg font-bold text-slate-900">PKR {{ number_format($service->starting_price ?? 0) }}</span>
                        </div>
                        <a href="{{ route('booking.index') }}?service_id={{ $service->id }}" class="bg-red-700 hover:bg-red-800 text-white font-semibold text-xs py-2.5 px-4 rounded-xl transition shadow-sm">
                            Book Procedure
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

    </div>
</section>

<!-- Interactive Before & After Transformation Gallery -->
<section id="gallery" class="py-20 bg-slate-950 text-white border-t border-slate-900">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="text-center max-w-3xl mx-auto mb-16 space-y-4">
            <span class="text-rose-400 font-bold text-xs uppercase tracking-widest bg-rose-950 px-3 py-1 rounded-full border border-rose-900">Verified Clinical Outcomes</span>
            <h2 class="text-3xl sm:text-4xl font-extrabold font-heading text-white">
                Before & After Transformations
            </h2>
            <p class="text-slate-400 leading-relaxed">
                Real patient results achieved at Maxcare Clinics Rawalpindi. Move the slider or toggle tabs to inspect authentic treatment outcomes.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @foreach($cases as $case)
            <div class="bg-slate-900 rounded-3xl p-6 border border-slate-800 space-y-4 shadow-xl">
                <!-- Comparison Canvas container -->
                <div class="relative rounded-2xl overflow-hidden aspect-[4/3] bg-slate-950 border border-slate-800" x-data="{ sliderPos: 50 }">
                    <!-- Before Image (Base) -->
                    <img src="{{ asset($case->before_image_path) }}" alt="{{ $case->title }} Before" class="absolute inset-0 w-full h-full object-cover">
                    
                    <!-- After Image (Clipped Overlay) -->
                    <div class="absolute inset-0 overflow-hidden" :style="'width: ' + sliderPos + '%'">
                        <img src="{{ asset($case->after_image_path) }}" alt="{{ $case->title }} After" class="absolute inset-0 w-full h-full object-cover max-w-none" style="width: 100%;">
                    </div>

                    <!-- Divider handle line -->
                    <div class="absolute top-0 bottom-0 w-1 bg-white shadow-2xl z-10" :style="'left: ' + sliderPos + '%'">
                        <div class="absolute top-1/2 -translate-y-1/2 -translate-x-1/2 w-8 h-8 rounded-full bg-red-700 text-white flex items-center justify-center shadow-lg border-2 border-white text-xs">
                            ↔
                        </div>
                    </div>

                    <!-- Range input control -->
                    <input type="range" min="0" max="100" x-model="sliderPos" class="absolute inset-0 w-full h-full opacity-0 cursor-ew-resize z-20">
                </div>

                <div class="space-y-2">
                    <span class="text-xs font-semibold text-rose-400 uppercase tracking-wider">{{ $case->service ? $case->service->title : 'Clinical Case' }}</span>
                    <h3 class="text-lg font-bold text-white leading-snug">{{ $case->title }}</h3>
                    <p class="text-slate-400 text-xs leading-relaxed">
                        {{ $case->case_summary }}
                    </p>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Medical Disclaimer -->
        <div class="mt-12 bg-slate-900/60 p-4 rounded-xl border border-slate-800 text-center text-xs text-slate-500 max-w-3xl mx-auto">
            <strong class="text-slate-400">Medical Disclaimer:</strong> Individual results may vary based on physiological factors, age, and adherence to post-procedure clinical guidelines. All photos are published with patient consent.
        </div>

    </div>
</section>

<!-- Doctors / Specialists Section -->
<section id="doctors" class="py-20 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="text-center max-w-3xl mx-auto mb-16 space-y-4">
            <span class="text-red-700 font-bold text-xs uppercase tracking-widest bg-rose-50 px-3 py-1 rounded-full border border-rose-100">Senior Medical Staff</span>
            <h2 class="text-3xl sm:text-4xl font-extrabold font-heading text-slate-900">
                Meet Our Clinical Specialists
            </h2>
            <p class="text-slate-600 leading-relaxed">
                Our board-certified physicians, surgeons, and aesthetic specialists bring decades of international expertise to Rawalpindi.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @foreach($specialists as $doctor)
            <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm hover:shadow-xl transition-all duration-300 text-center space-y-4 flex flex-col justify-between">
                <div>
                    <div class="w-32 h-32 mx-auto rounded-full overflow-hidden border-4 border-rose-100 shadow-md mb-6">
                        <img src="{{ asset($doctor->avatar_path ?? 'images/doctors/dr-farhan.svg') }}" alt="{{ $doctor->name }}" class="w-full h-full object-cover">
                    </div>

                    <span class="inline-block text-xs font-bold text-red-700 bg-rose-50 px-3 py-1 rounded-full border border-rose-100 mb-2">
                        {{ $doctor->qualification_summary }}
                    </span>

                    <h3 class="text-2xl font-bold font-heading text-slate-900">{{ $doctor->name }}</h3>
                    <p class="text-sm font-semibold text-rose-700 mb-3">{{ $doctor->title }}</p>

                    <p class="text-slate-600 text-xs leading-relaxed">
                        {{ $doctor->bio }}
                    </p>
                </div>

                <a href="{{ route('booking.index') }}?specialist_id={{ $doctor->id }}" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm py-3 rounded-xl transition inline-block">
                    Book Priority Consultation
                </a>
            </div>
            @endforeach
        </div>

    </div>
</section>

<!-- Location & Contact Section -->
<section id="location" class="py-20 bg-white border-t border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            
            <!-- Contact details & Rawalpindi address -->
            <div class="lg:col-span-5 space-y-6">
                <span class="text-red-700 font-bold text-xs uppercase tracking-widest bg-rose-50 px-3 py-1 rounded-full">Rawalpindi Headquarters</span>
                
                <h2 class="text-3xl font-extrabold font-heading text-slate-900">
                    Visit Maxcare Clinics
                </h2>

                <p class="text-slate-600 leading-relaxed">
                    Conveniently located at Chandni Chowk, Satellite Town, Rawalpindi. Dedicated patient parking and valet assistance available.
                </p>

                <div class="space-y-4">
                    <div class="flex items-start gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <div class="p-3 bg-red-700 text-white rounded-xl">
                            <i data-lucide="map-pin" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900">Physical Address</h4>
                            <p class="text-slate-600 text-sm">{{ $clinicSettings['address_street'] ?? 'Plot #153B, 4th Road, Satellite Town, Chandni Chowk, Rawalpindi, Punjab 46000, PK' }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <div class="p-3 bg-rose-700 text-white rounded-xl">
                            <i data-lucide="clock" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900">Clinical Operational Hours</h4>
                            <p class="text-slate-600 text-sm">{{ $clinicSettings['operating_hours_weekdays'] ?? 'Monday – Saturday: 10:00 AM – 8:00 PM' }}</p>
                            <p class="text-rose-600 text-xs font-semibold">{{ $clinicSettings['operating_hours_sunday'] ?? 'Sundays: Strictly Closed' }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <div class="p-3 bg-slate-900 text-white rounded-xl">
                            <i data-lucide="phone-call" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900">Direct Contact Numbers</h4>
                            <p class="text-slate-700 text-sm">
                                <strong>Mobile:</strong> <a href="tel:{{ $clinicSettings['phone_mobile'] ?? '+923000000000' }}" class="hover:text-red-700 font-semibold">{{ $clinicSettings['phone_mobile'] ?? '+92 300 0000000' }}</a>
                            </p>
                            @if(!empty($clinicSettings['phone_landline']))
                            <p class="text-slate-700 text-sm">
                                <strong>Landline:</strong> <span class="font-semibold">{{ $clinicSettings['phone_landline'] }}</span>
                            </p>
                            @endif
                            <p class="text-slate-700 text-sm">
                                <strong>WhatsApp:</strong> <a href="https://wa.me/{{ $clinicSettings['phone_whatsapp'] ?? '923000000000' }}" target="_blank" class="text-emerald-600 font-semibold hover:underline">+{{ $clinicSettings['phone_whatsapp'] ?? '923000000000' }}</a>
                            </p>
                            <p class="text-xs text-slate-500 mt-1">{{ $clinicSettings['clinic_email'] ?? $clinicSettings['email_primary'] ?? 'info@maxcareclinics.pk' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Embedded Google Map -->
            <div class="lg:col-span-7 rounded-3xl overflow-hidden shadow-xl border border-slate-200 h-96 lg:h-[450px]">
                <iframe src="{{ $clinicSettings['google_maps_embed'] ?? 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3321.439055420239!2d73.0642!3d33.6331!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x38df949c8f000000%3A0x0!2zMzPCsDM3JzffTiA3M8KwMDMnNTEuOCJF!5e0!3m2!1sen!2spk!4v1680000000000!5m2!1sen!2spk' }}" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>

        </div>

    </div>
</section>
@endsection
