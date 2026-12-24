<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <title>@yield('title', 'Maxcare Clinics | Advanced Dental, Aesthetic & Hair Restoration Rawalpindi')</title>
    <meta name="description" content="@yield('meta_description', 'Maxcare Clinics Rawalpindi - Care Comes First, Confidence Follows. Premier aesthetic dermatology, FUE hair transplant, and 3D digital dentistry clinic at Chandni Chowk, Rawalpindi.')">
    <link rel="canonical" href="https://maxcareclinics.pk{{ request()->getPathInfo() }}">
    <link rel="icon" type="image/png" href="{{ asset(\App\Models\ClinicSetting::getValue('site_logo', 'images/logo.png')) }}">

    <!-- Google Fonts: Outfit & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS 3.4 CDN & Alpine.js CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        red: {
                            50: '#FEF2F2',
                            100: '#FEE2E2',
                            600: '#DC2626',
                            700: '#B91C1C',
                            800: '#991B1B',
                            900: '#7F1D1D',
                            950: '#450A0A',
                        },
                        rose: {
                            50: '#FFF1F2',
                            100: '#FFE4E6',
                            500: '#F43F5E',
                            600: '#E11D48',
                            700: '#BE123C',
                            800: '#9F1239',
                            900: '#881337',
                        },
                        slate: {
                            900: '#0F172A',
                            950: '#020617',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        heading: ['Outfit', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- MedicalClinic & LocalBusiness JSON-LD Schema -->
    <script type="application/ld+json">
    {
      "@@context": "https://schema.org",
      "@@type": "MedicalClinic",
      "name": "Maxcare Clinics",
      "url": "https://maxcareclinics.pk/",
      "logo": "https://maxcareclinics.pk/{{ \App\Models\ClinicSetting::getValue('site_logo', 'images/logo.png') }}",
      "telephone": "{{ $clinicSettings['phone_mobile'] ?? '+92-300-0000000' }}",
      "priceRange": "$$",
      "image": "https://maxcareclinics.pk/{{ \App\Models\ClinicSetting::getValue('site_logo', 'images/logo.png') }}",
      "slogan": "{{ \App\Models\ClinicSetting::getValue('site_tagline', 'Care Comes First, Confidence Follows.') }}",
      "description": "Modern healthcare and aesthetic clinic dedicated to advanced dental, aesthetic dermatology, and hair restoration solutions in Rawalpindi.",
      "address": {
        "@@type": "PostalAddress",
        "streetAddress": "{{ $clinicSettings['address_street'] ?? 'Plot #153B, 4th Road, Satellite Town, Chandni Chowk' }}",
        "addressLocality": "Rawalpindi",
        "addressRegion": "Punjab",
        "postalCode": "46000",
        "addressCountry": "PK"
      },
      "geo": {
        "@@type": "GeoCoordinates",
        "latitude": 33.6331,
        "longitude": 73.0664
      },
      "openingHoursSpecification": {
        "@@type": "OpeningHoursSpecification",
        "dayOfWeek": [
          "Monday",
          "Tuesday",
          "Wednesday",
          "Thursday",
          "Friday",
          "Saturday"
        ],
        "opens": "10:00",
        "closes": "20:00"
      },
      "medicalSpecialty": [
        "Dermatology",
        "PlasticSurgery",
        "Dentistry"
      ]
    }
    </script>

    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased flex flex-col min-h-screen">

    <!-- Top Announcement Bar -->
    <div class="bg-slate-950 text-slate-300 text-xs py-2 px-4 border-b border-slate-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap justify-between items-center gap-2">
            <div class="flex items-center gap-4">
                <span class="inline-flex items-center gap-1.5 text-rose-400 font-medium truncate max-w-xs sm:max-w-md">
                    <i data-lucide="map-pin" class="w-3.5 h-3.5 flex-shrink-0"></i> 
                    <span class="truncate">{{ $clinicSettings['address_street'] ?? 'Chandni Chowk, Rawalpindi' }}</span>
                </span>
                <span class="hidden md:inline-flex items-center gap-1.5">
                    <i data-lucide="clock" class="w-3.5 h-3.5 text-rose-400"></i> {{ $clinicSettings['operating_hours_weekdays'] ?? 'Mon – Sat: 10:00 AM – 8:00 PM (Closed Sundays)' }}
                </span>
            </div>
            <div class="flex items-center gap-4 font-medium">
                <a href="tel:{{ $clinicSettings['phone_mobile'] ?? '+923000000000' }}" class="hover:text-rose-400 transition flex items-center gap-1">
                    <i data-lucide="phone" class="w-3.5 h-3.5"></i> {{ $clinicSettings['phone_mobile'] ?? '+92 300 0000000' }}
                </a>
                <span class="text-slate-700">|</span>
                <a href="{{ route('login') }}" class="hover:text-rose-400 transition flex items-center gap-1 text-slate-400">
                    <i data-lucide="user-check" class="w-3.5 h-3.5"></i> Staff Portal
                </a>
            </div>
        </div>
    </div>

    <!-- Main Navigation Bar -->
    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md shadow-sm border-b border-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                
                <!-- Dynamic Logo & Tagline -->
                <a href="{{ route('home') }}" class="flex items-center gap-3.5 group">
                    <div class="h-12 w-12 bg-white rounded-xl p-1 border border-rose-100 shadow-sm flex items-center justify-center overflow-hidden">
                        <img src="{{ asset(\App\Models\ClinicSetting::getValue('site_logo', 'images/logo.png')) }}" alt="Maxcare Clinics Rawalpindi" class="h-full w-full object-contain transition transform group-hover:scale-105">
                    </div>
                    <div>
                        <span class="font-extrabold font-heading text-xl text-slate-900 tracking-tight block leading-tight">
                            MAXCARE <span class="text-red-700">CLINICS</span>
                        </span>
                        <span class="text-[11px] font-semibold text-rose-700 block tracking-wide">
                            {{ \App\Models\ClinicSetting::getValue('site_tagline', 'Care Comes First, Confidence Follows.') }}
                        </span>
                    </div>
                </a>

                <!-- Desktop Nav -->
                <nav class="hidden md:flex items-center gap-8 font-medium text-slate-700">
                    <a href="{{ route('home') }}" class="hover:text-red-700 transition {{ request()->routeIs('home') ? 'text-red-700 font-semibold' : '' }}">Home</a>
                    <a href="{{ route('services.index') }}" class="hover:text-red-700 transition {{ request()->routeIs('services.*') ? 'text-red-700 font-semibold' : '' }}">Specializations</a>
                    <a href="{{ route('home') }}#gallery" class="hover:text-red-700 transition">Transformations</a>
                    <a href="{{ route('home') }}#doctors" class="hover:text-red-700 transition">Specialists</a>
                    <a href="{{ route('home') }}#location" class="hover:text-red-700 transition">Location & Hours</a>
                </nav>

                <!-- Priority CTA Button -->
                <div class="hidden sm:flex items-center gap-3">
                    <a href="{{ route('booking.index') }}" class="inline-flex items-center gap-2 bg-gradient-to-r from-red-700 to-rose-700 hover:from-red-800 hover:to-rose-800 text-white font-semibold px-5 py-2.5 rounded-full shadow-md shadow-red-700/20 transition transform hover:-translate-y-0.5">
                        <i data-lucide="calendar" class="w-4 h-4"></i>
                        <span>Book Priority Appointment</span>
                    </a>
                </div>

                <!-- Mobile Menu Button -->
                <div class="md:hidden" x-data="{ open: false }">
                    <button @click="open = !open" class="p-2 text-slate-600 hover:text-slate-900 focus:outline-none">
                        <i data-lucide="menu" class="w-6 h-6"></i>
                    </button>

                    <!-- Mobile dropdown -->
                    <div x-show="open" @click.away="open = false" x-cloak class="absolute top-20 left-0 right-0 bg-white border-b border-slate-200 p-6 shadow-xl space-y-4 flex flex-col">
                        <a href="{{ route('home') }}" class="font-medium text-slate-800">Home</a>
                        <a href="{{ route('services.index') }}" class="font-medium text-slate-800">Specializations</a>
                        <a href="{{ route('home') }}#gallery" class="font-medium text-slate-800">Transformations</a>
                        <a href="{{ route('home') }}#doctors" class="font-medium text-slate-800">Specialists</a>
                        <a href="{{ route('home') }}#location" class="font-medium text-slate-800">Location</a>
                        <a href="{{ route('booking.index') }}" class="w-full text-center bg-red-700 text-white font-semibold py-3 rounded-xl">Book Priority Appointment</a>
                    </div>
                </div>

            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow">
        @yield('content')
    </main>

    <!-- Floating WhatsApp Widget -->
    <a href="https://wa.me/{{ $clinicSettings['phone_whatsapp'] ?? '923000000000' }}?text=Hello%20Maxcare%20Clinics!%20I%20would%20like%20to%20inquire%20about%20a%20consultation." target="_blank" class="fixed bottom-6 right-6 z-50 bg-emerald-600 hover:bg-emerald-700 text-white p-4 rounded-full shadow-2xl shadow-emerald-600/40 transition transform hover:scale-110 flex items-center justify-center group" title="Chat on WhatsApp">
        <i data-lucide="message-circle" class="w-7 h-7"></i>
        <span class="absolute right-16 bg-slate-900 text-white text-xs font-semibold py-1.5 px-3 rounded-lg shadow-lg whitespace-nowrap opacity-0 group-hover:opacity-100 transition pointer-events-none">Chat with Rawalpindi Desk</span>
    </a>

    <!-- Footer -->
    <footer class="bg-slate-950 text-slate-400 pt-16 pb-12 border-t border-slate-900 mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-12 pb-12 border-b border-slate-900">
                
                <!-- Brand Info -->
                <div class="space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 bg-white rounded-xl p-1 border border-slate-700 flex items-center justify-center overflow-hidden">
                            <img src="{{ asset(\App\Models\ClinicSetting::getValue('site_logo', 'images/logo.png')) }}" alt="Maxcare Clinics Logo" class="h-full w-full object-contain">
                        </div>
                        <div>
                            <span class="font-extrabold font-heading text-lg text-white tracking-tight block leading-tight">
                                MAXCARE <span class="text-rose-500">CLINICS</span>
                            </span>
                            <span class="text-xs text-slate-400 block font-medium">Rawalpindi Headquarters</span>
                        </div>
                    </div>

                    <p class="text-sm text-slate-400 leading-relaxed">
                        At Maxcare Clinics, {{ strtolower(\App\Models\ClinicSetting::getValue('site_tagline', 'care comes first, confidence follows.')) }} Providing world-class aesthetic dentistry, medical dermatology, and sapphire FUE hair transplants in Rawalpindi.
                    </p>
                    <div class="flex items-center gap-2 text-rose-400 text-xs font-semibold tracking-widest uppercase">
                        <span>{{ \App\Models\ClinicSetting::getValue('site_tagline', 'Care Comes First, Confidence Follows.') }}</span>
                    </div>
                </div>

                <!-- Specializations -->
                <div>
                    <h4 class="text-white font-heading font-semibold text-lg mb-4">Core Specializations</h4>
                    <ul class="space-y-2.5 text-sm">
                        <li><a href="{{ route('services.category', 'dental-care') }}" class="hover:text-rose-400 transition">Hollywood Smile Design</a></li>
                        <li><a href="{{ route('services.category', 'dental-care') }}" class="hover:text-rose-400 transition">3D Titanium Implants</a></li>
                        <li><a href="{{ route('services.category', 'aesthetics-dermatology') }}" class="hover:text-rose-400 transition">Medical HydraFacial MD</a></li>
                        <li><a href="{{ route('services.category', 'aesthetics-dermatology') }}" class="hover:text-rose-400 transition">Botox & Dermal Fillers</a></li>
                        <li><a href="{{ route('services.category', 'hair-restoration') }}" class="hover:text-rose-400 transition">FUE Sapphire Hair Transplant</a></li>
                        <li><a href="{{ route('services.category', 'hair-restoration') }}" class="hover:text-rose-400 transition">PRP Hair Regrowth Therapy</a></li>
                    </ul>
                </div>

                <!-- Dynamic Operating Hours -->
                <div>
                    <h4 class="text-white font-heading font-semibold text-lg mb-4">Clinical Hours</h4>
                    <ul class="space-y-2 text-sm">
                        <li class="flex justify-between py-1 border-b border-slate-900">
                            <span>Weekdays:</span>
                            <span class="text-white font-medium">{{ $clinicSettings['operating_hours_weekdays'] ?? 'Mon – Sat: 10:00 AM – 8:00 PM' }}</span>
                        </li>
                        <li class="flex justify-between py-1 border-b border-slate-900">
                            <span>Sundays:</span>
                            <span class="text-rose-400 font-semibold">{{ $clinicSettings['operating_hours_sunday'] ?? 'Closed' }}</span>
                        </li>
                    </ul>
                    <p class="text-xs text-slate-500 mt-4 leading-relaxed">
                        *Consultations are scheduled strictly by priority appointment to ensure complete patient privacy and individual attention.
                    </p>
                </div>

                <!-- Dynamic Location & Contact -->
                <div>
                    <h4 class="text-white font-heading font-semibold text-lg mb-4">Rawalpindi Head Office</h4>
                    <p class="text-sm leading-relaxed mb-3">
                        {{ $clinicSettings['address_street'] ?? 'Plot #153B, 4th Road, Satellite Town, Chandni Chowk, Rawalpindi, Punjab 46000, PK' }}
                    </p>
                    <p class="text-sm mb-1"><strong class="text-white">Mobile:</strong> {{ $clinicSettings['phone_mobile'] ?? '+92 300 0000000' }}</p>
                    @if(!empty($clinicSettings['phone_landline']))
                        <p class="text-sm mb-1"><strong class="text-white">Landline:</strong> {{ $clinicSettings['phone_landline'] }}</p>
                    @endif
                    <p class="text-sm mb-4"><strong class="text-white">Email:</strong> {{ $clinicSettings['clinic_email'] ?? $clinicSettings['email_primary'] ?? 'info@maxcareclinics.pk' }}</p>
                    <a href="{{ route('booking.index') }}" class="inline-block bg-red-700 hover:bg-red-800 text-white font-semibold text-xs py-2.5 px-4 rounded-lg transition">Book Consultation</a>
                </div>

            </div>

            <!-- Bottom Copyright -->
            <div class="pt-8 flex flex-col sm:flex-row justify-between items-center text-xs text-slate-500 gap-4">
                <p>&copy; {{ date('Y') }} Maxcare Clinics. All rights reserved.</p>
                <div class="flex gap-6">
                    <a href="#" class="hover:text-slate-400 transition">Privacy Policy</a>
                    <a href="#" class="hover:text-slate-400 transition">Terms of Service</a>
                    <a href="#" class="hover:text-slate-400 transition">Medical Disclaimer</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
