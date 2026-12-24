@php
    $waDigits = \App\Models\ClinicSetting::whatsappDigits();
    $siteLogo = \App\Models\ClinicSetting::getValue('site_logo', 'images/logo.png');
    $siteTagline = \App\Models\ClinicSetting::getValue('site_tagline', 'Care Comes First, Confidence Follows.');
    $clinicEmail = $clinicSettings['clinic_email'] ?? $clinicSettings['email_primary'] ?? 'info@maxcareclinics.pk';
    $clinicPhone = $clinicSettings['phone_mobile'] ?? '+92 300 0559132';
    $clinicAddress = $clinicSettings['address_street'] ?? 'Plot #153B, 4th Road, Satellite Town, Chandni Chowk, Rawalpindi, Punjab 46000, PK';
    $openSummary = $clinicHoursSummary['open_summary'] ?? 'Saturday – Thursday: 10:00 AM – 10:00 PM';
    $closedSummary = $clinicHoursSummary['closed_summary'] ?? 'Friday: Closed';

    $resolvedTitle = trim($__env->yieldContent('title', 'Maxcare Clinics | Dental, Aesthetics & Hair Restoration Rawalpindi'));
    $resolvedDesc = trim($__env->yieldContent('meta_description', 'Maxcare Clinics Rawalpindi — Care Comes First, Confidence Follows. Dental Care, Aesthetics & Dermatology, Hair Restoration, Medical Camps, and MAXCARE INTERNATIONAL.'));
    $resolvedCanonical = trim($__env->yieldContent('canonical_url', url()->current()));

    $baseSchemaGraph = \App\Services\StructuredDataService::buildGraph(
        $resolvedTitle,
        $resolvedDesc,
        $resolvedCanonical
    );

    $currentPathTrimmed = trim(request()->path(), '/');
    $markdownAlternateUrl = $currentPathTrimmed === ''
        ? url('/index.md')
        : url('/' . $currentPathTrimmed . '.md');

    $cdnBase = rtrim((string) \App\Models\ClinicSetting::getValue('cdn_asset_base_url', ''), '/');
    $assetUrl = function (string $relPath) use ($cdnBase): string {
        $ver = is_file(public_path($relPath)) ? ('?v=' . filemtime(public_path($relPath))) : '';
        if ($cdnBase !== '' && str_starts_with(strtolower($cdnBase), 'https://')) {
            return $cdnBase . '/' . ltrim($relPath, '/') . $ver;
        }
        return asset($relPath) . $ver;
    };
    $cssFile = is_file(public_path('css/maxcare-design-system.min.css')) ? 'css/maxcare-design-system.min.css' : 'css/maxcare-design-system.css';
    $webMcpFile = is_file(public_path('js/maxcare-webmcp.min.js')) ? 'js/maxcare-webmcp.min.js' : 'js/maxcare-webmcp.js';
    $analyticsFile = is_file(public_path('js/maxcare-analytics.min.js')) ? 'js/maxcare-analytics.min.js' : 'js/maxcare-analytics.js';
    $ga4Id = trim((string) \App\Models\ClinicSetting::getValue('ga4_measurement_id', ''));
    $flashAnalytics = session('mc_analytics_event');
@endphp
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Maxcare Clinics | Dental, Aesthetics & Hair Restoration Rawalpindi')</title>
    <meta name="description" content="@yield('meta_description', 'Maxcare Clinics Rawalpindi — Care Comes First, Confidence Follows. Dental Care, Aesthetics & Dermatology, Hair Restoration, Medical Camps, and MAXCARE INTERNATIONAL.')">
    <link rel="canonical" href="@yield('canonical_url', url()->current())">
    <link rel="alternate" type="text/markdown" href="{{ $markdownAlternateUrl }}" title="Markdown representation">
    <link rel="describedby" type="text/plain" href="{{ route('ai.llms') }}" title="LLMs.txt Clinic Summary">
    <link rel="icon" type="image/png" href="{{ asset($siteLogo) }}">

    <!-- OpenGraph & Twitter Cards -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Maxcare Clinics">
    <meta property="og:title" content="@yield('og_title', trim($__env->yieldContent('title', 'Maxcare Clinics Rawalpindi')))">
    <meta property="og:description" content="@yield('og_description', trim($__env->yieldContent('meta_description', 'Care Comes First, Confidence Follows. Accredited clinical care in Rawalpindi.')))">
    <meta property="og:url" content="@yield('canonical_url', url()->current())">
    <meta property="og:image" content="@yield('og_image', asset($siteLogo))">
    <meta name="twitter:card" content="summary_large_image">

    <!-- Google Fonts: Plus Jakarta Sans (Headings) & Inter (Body) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS + Centralized Design System -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        mc: {
                            teal: '#063833',
                            red: '#A70000',
                            ivory: '#F7F5F0',
                            gold: '#C6A66B',
                            ink: '#182B28',
                            body: '#53615D',
                            border: '#E6E9E5',
                            whatsapp: '#128C7E',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        heading: ['Plus Jakarta Sans', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="{{ $assetUrl($cssFile) }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@0.475.0/dist/umd/lucide.min.js"></script>

    @if($ga4Id !== '' && preg_match('/^G-[A-Z0-9]{4,20}$/i', $ga4Id))
    <!-- Privacy-Safe Google Analytics 4 (Zero PII/PHI, IP Anonymization, Ad Personalization Disabled) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Id }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @js($ga4Id), {
            anonymize_ip: true,
            allow_google_signals: false,
            allow_ad_personalization_signals: false,
            send_page_view: true
        });
    </script>
    @endif

    <!-- Unified Schema.org JSON-LD Graph (Organization, MedicalClinic/LocalBusiness, WebSite, WebPage, BreadcrumbList) -->
    <script type="application/ld+json">{!! \App\Services\StructuredDataService::encode($baseSchemaGraph) !!}</script>
    @stack('structured_data')
</head>
<body class="mc-theme bg-white text-[#53615D] font-sans antialiased flex flex-col min-h-screen">

    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[100] focus:bg-[#063833] focus:text-white focus:px-4 focus:py-2 focus:rounded-lg focus:text-xs focus:font-semibold">
        Skip to main content
    </a>

    <!-- Primary Public Header & Navigation -->
    <x-ui.navbar
        :phone="$clinicPhone"
        :hours="$openSummary . ' (' . $closedSummary . ')'"
        :address="$clinicAddress"
    />

    <!-- Global Toast Notification Host -->
    <x-ui.toast />

    <!-- Session Flash Alerts (when present on public pages) -->
    @if (session('success') || session('error'))
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 pt-6">
            @if (session('success'))
                <x-ui.alert variant="success" title="Confirmed" :dismissible="true">{{ session('success') }}</x-ui.alert>
            @endif
            @if (session('error'))
                <x-ui.alert variant="danger" title="Notice" :dismissible="true">{{ session('error') }}</x-ui.alert>
            @endif
        </div>
    @endif

    <main id="main-content" class="flex-grow">
        @yield('content')
    </main>

    <!-- Floating WhatsApp Concierge Button (Clean E.164 Digits) -->
    <a href="https://wa.me/{{ $waDigits }}?text={{ rawurlencode('Hello Maxcare Clinics! I would like to inquire about a consultation.') }}"
       target="_blank"
       rel="noopener noreferrer"
       aria-label="Chat with Maxcare Clinics on WhatsApp"
       class="fixed bottom-6 right-6 z-40 bg-[#128C7E] hover:bg-[#0E7065] text-white p-3.5 rounded-full shadow-lg transition transform hover:scale-105 flex items-center justify-center group"
       title="Chat with Rawalpindi Desk on WhatsApp">
        <i data-lucide="message-circle" aria-hidden="true" class="w-6 h-6"></i>
        <span class="absolute right-16 bg-[#182B28] text-white text-xs font-semibold py-1.5 px-3 rounded-lg shadow-md whitespace-nowrap opacity-0 group-hover:opacity-100 transition pointer-events-none">
            WhatsApp Reception Desk
        </span>
    </a>

    <!-- Primary Footer (#063833 Deep Clinical Teal + #C6A66B Champagne Gold Accents) -->
    <footer class="bg-[#063833] text-white/80 pt-16 pb-10 border-t border-white/10 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-10 pb-12 border-b border-white/10">

                <div class="space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 bg-white rounded-xl p-1.5 flex items-center justify-center overflow-hidden shrink-0">
                            <img src="{{ asset($siteLogo) }}" alt="Maxcare Clinics Logo" class="h-full w-full object-contain">
                        </div>
                        <div>
                            <span class="mc-heading font-extrabold text-base text-white tracking-tight block leading-tight">
                                MAXCARE <span class="text-[#C6A66B]">CLINICS</span>
                            </span>
                            <span class="text-[11px] text-white/70 block font-medium">Rawalpindi Headquarters</span>
                        </div>
                    </div>
                    <p class="text-xs text-white/75 leading-relaxed">
                        {{ $siteTagline }} Delivering evidence-based dental surgery, aesthetic dermatology, and international patient care in Rawalpindi.
                    </p>
                </div>

                <div>
                    <h4 class="mc-heading text-white font-bold text-xs uppercase tracking-wider mb-4">Clinical Portal</h4>
                    <ul class="space-y-2 text-xs text-white/75">
                        <li><a href="{{ route('about.index') }}" class="hover:text-[#C6A66B] transition">About MAXCARE</a></li>
                        <li><a href="{{ route('specialties.index') }}" class="hover:text-[#C6A66B] transition">Our Specialties</a></li>
                        <li><a href="{{ route('specialties.dental') }}" class="hover:text-[#C6A66B] transition">Dental Care</a></li>
                        <li><a href="{{ route('specialties.aesthetics') }}" class="hover:text-[#C6A66B] transition">Aesthetics &amp; Dermatology</a></li>
                        <li><a href="{{ route('specialties.hair') }}" class="hover:text-[#C6A66B] transition">Hair Restoration</a></li>
                        <li><a href="{{ route('doctors.index') }}" class="hover:text-[#C6A66B] transition">Our Specialists</a></li>
                        <li><a href="{{ route('transformations.index') }}" class="hover:text-[#C6A66B] transition">Patient Transformations</a></li>
                        <li><a href="{{ route('testimonials.index') }}" class="hover:text-[#C6A66B] transition">Patient Testimonials</a></li>
                        <li><a href="{{ route('camps.index') }}" class="hover:text-[#C6A66B] transition">Medical &amp; Dental Camps</a></li>
                        <li><a href="{{ route('international.index') }}" class="hover:text-[#C6A66B] transition">MAXCARE INTERNATIONAL</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="mc-heading text-white font-bold text-xs uppercase tracking-wider mb-4">Verified Clinical Hours</h4>
                    <ul class="space-y-3 text-xs">
                        <li class="pb-2.5 border-b border-white/10">
                            <span class="text-white/60 block mb-0.5">Open Schedule</span>
                            <span class="text-white font-semibold">{{ $openSummary }}</span>
                        </li>
                        <li class="pb-2.5 border-b border-white/10">
                            <span class="text-white/60 block mb-0.5">Weekly Off</span>
                            <span class="text-[#C6A66B] font-semibold">{{ $closedSummary }}</span>
                        </li>
                    </ul>
                    <p class="text-[11px] text-white/65 mt-3 leading-relaxed">
                        Live booking availability updates automatically from our verified clinic schedule.
                    </p>
                </div>

                <div class="space-y-2.5 text-xs">
                    <h4 class="mc-heading text-white font-bold text-xs uppercase tracking-wider mb-4">Rawalpindi Head Office</h4>
                    <p class="text-white/80 leading-relaxed">{{ $clinicAddress }}</p>
                    <p><strong class="text-white">Mobile:</strong> <a href="tel:{{ preg_replace('/\s+/', '', $clinicPhone) }}" class="hover:text-[#C6A66B]">{{ $clinicPhone }}</a></p>
                    @if(!empty($clinicSettings['phone_landline']))
                        <p><strong class="text-white">Landline:</strong> {{ $clinicSettings['phone_landline'] }}</p>
                    @endif
                    <p><strong class="text-white">Email:</strong> <a href="mailto:{{ $clinicEmail }}" class="hover:text-[#C6A66B]">{{ $clinicEmail }}</a></p>
                    <div class="pt-2">
                        <a href="{{ route('booking.index') }}" class="inline-flex items-center gap-2 bg-[#C6A66B] hover:bg-[#b59457] text-[#182B28] font-bold text-xs py-2.5 px-4 rounded-xl transition">
                            <i data-lucide="calendar" aria-hidden="true" class="w-3.5 h-3.5"></i> Book Consultation
                        </a>
                    </div>
                </div>

            </div>

            <div class="pt-6 flex flex-col sm:flex-row justify-between items-center text-xs text-white/60 gap-4">
                <p>&copy; {{ date('Y') }} Maxcare Clinics. All rights reserved.</p>
                <div class="flex flex-wrap gap-5">
                    <a href="{{ route('about.index') }}" class="hover:text-white transition">About Us</a>
                    <a href="{{ route('contact.index') }}" class="hover:text-white transition">Contact Us</a>
                    <a href="{{ route('legal.privacy') }}" class="hover:text-white transition">Privacy Policy</a>
                    <a href="{{ route('legal.terms-conditions') }}" class="hover:text-white transition">Terms &amp; Conditions</a>
                    <a href="{{ route('legal.disclaimer') }}" class="hover:text-white transition">Medical Disclaimer</a>
                    <a href="{{ route('seo.sitemap') }}" class="hover:text-white transition">Sitemap</a>
                    <a href="{{ route('seo.robots') }}" class="hover:text-white transition">Robots.txt</a>
                    <a href="{{ route('ai.llms') }}" class="hover:text-white transition">llms.txt</a>
                </div>
            </div>
        </div>
    </footer>

    @if(is_array($flashAnalytics) && ! empty($flashAnalytics['name']))
        <div hidden data-mc-analytics-event="{{ $flashAnalytics['name'] }}" data-mc-analytics-params='@json($flashAnalytics["params"] ?? [])'></div>
    @endif

    <script>
        if (window.lucide) { lucide.createIcons(); }
    </script>
    <script defer src="{{ $assetUrl($webMcpFile) }}"></script>
    <script defer src="{{ $assetUrl($analyticsFile) }}"></script>
    @stack('scripts')
</body>
</html>
