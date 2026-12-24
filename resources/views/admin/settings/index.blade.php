@extends('layouts.admin')

@section('title', 'Clinic Settings, Operating Hours & Exchange Rates')

@section('content')
<div class="max-w-5xl space-y-6">

    <!-- Single-Source Clinic Operating Hours Manager -->
    <x-ui.card padding="p-6 sm:p-8" class="space-y-5">
        <div class="border-b border-[#E6E9E5] pb-4">
            <h1 class="text-lg font-bold text-[#182B28]">Verified Clinic Operating Hours (Single Source of Truth)</h1>
            <p class="text-xs text-[#53615D] mt-1">Updates here immediately synchronize live online booking slots, homepage/footer displays, Google JSON-LD structured data, and AI-agent endpoints (`/llms.txt`).</p>
        </div>

        <form action="{{ route('admin.settings.hours') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-1 gap-2">
                @foreach($hours as $h)
                <div class="grid grid-cols-12 items-center gap-3 bg-[#F7F5F0] p-3 rounded-xl border border-[#E6E9E5]">
                    <div class="col-span-3 font-bold text-[#182B28]">{{ $h->dayName() }}</div>
                    <div class="col-span-3">
                        <input type="time" name="hours[{{ $h->day_of_week }}][open_time]" value="{{ substr((string) $h->open_time, 0, 5) }}" class="mc-control py-1.5 text-xs">
                    </div>
                    <div class="col-span-3">
                        <input type="time" name="hours[{{ $h->day_of_week }}][close_time]" value="{{ substr((string) $h->close_time, 0, 5) }}" class="mc-control py-1.5 text-xs">
                    </div>
                    <div class="col-span-3 flex justify-end">
                        <label class="flex items-center gap-2 font-bold text-[#A70000] cursor-pointer">
                            <input type="checkbox" name="hours[{{ $h->day_of_week }}][is_closed]" value="1" {{ $h->is_closed ? 'checked' : '' }} class="rounded text-[#A70000]">
                            <span>Closed</span>
                        </label>
                    </div>
                </div>
                @endforeach
            </div>
            <div class="flex justify-end pt-2">
                <x-ui.button type="submit" variant="primary" size="md" icon="clock">Sync Operating Hours</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <!-- Brand Identity, Contact & International Rates -->
    <x-ui.card padding="p-6 sm:p-8" class="space-y-6">
        <div class="border-b border-[#E6E9E5] pb-4">
            <h2 class="text-lg font-bold text-[#182B28]">Brand Identity, Verified Contacts &amp; International FX Rates</h2>
            <p class="text-xs text-[#53615D] mt-1">Only raster JPEG/PNG/WEBP logos are permitted (SVG disabled for XSS protection). WhatsApp numbers are automatically normalized to E.164.</p>
        </div>

        <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6 text-xs">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-[#182B28]">Upload Logo (PNG/JPG/WEBP only)</label>
                    <input type="file" name="site_logo_file" accept=".jpg,.jpeg,.png,.webp" class="mc-control text-xs">
                </div>
                <x-ui.input name="site_tagline" label="Clinic Tagline" :value="$settings['site_tagline'] ?? 'Care Comes First, Confidence Follows.'" required />
                <x-ui.input name="phone_mobile" label="Mobile Phone" :value="$settings['phone_mobile'] ?? '+92 300 0559132'" required />
                <x-ui.input name="phone_whatsapp" label="WhatsApp Number" :value="$settings['phone_whatsapp'] ?? '923000559132'" required />
                <x-ui.input name="phone_landline" label="Landline" :value="$settings['phone_landline'] ?? '+92 51 6153187'" />
                <x-ui.input type="email" name="clinic_email" label="Official Email" :value="$settings['clinic_email'] ?? $settings['email_primary'] ?? 'info@maxcareclinics.pk'" required />
                <div class="md:col-span-2">
                    <x-ui.textarea name="address_street" label="Physical Street Address" :rows="2" required>{{ $settings['address_street'] ?? '' }}</x-ui.textarea>
                </div>
                <div class="md:col-span-2">
                    <x-ui.input type="url" name="google_maps_embed" label="Google Maps Embed URL" :value="$settings['google_maps_embed'] ?? 'https://maps.google.com/maps?q=33.6331,73.0664&z=16&output=embed'" required />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-[#E6E9E5]">
                <x-ui.input type="number" step="0.01" name="usd_to_pkr_rate" label="USD → PKR Rate" :value="$settings['usd_to_pkr_rate'] ?? '278.00'" />
                <x-ui.input type="number" step="0.01" name="gbp_to_pkr_rate" label="GBP → PKR Rate" :value="$settings['gbp_to_pkr_rate'] ?? '352.00'" />
                <x-ui.input type="number" step="0.01" name="aed_to_pkr_rate" label="AED → PKR Rate" :value="$settings['aed_to_pkr_rate'] ?? '75.70'" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-[#E6E9E5]">
                <x-ui.input name="ga4_measurement_id" label="Google Analytics 4 Measurement ID (Privacy-Safe, Zero PII)" placeholder="G-XXXXXXXXXX" :value="$settings['ga4_measurement_id'] ?? ''" />
                <x-ui.input type="url" name="cdn_asset_base_url" label="Optional HTTPS CDN Asset Base URL" placeholder="https://cdn.maxcareclinics.pk" :value="$settings['cdn_asset_base_url'] ?? ''" />
            </div>

            <div class="pt-4 border-t border-[#E6E9E5] space-y-4">
                <div>
                    <x-ui.textarea name="verified_same_as_urls" label="Verified External Profile URLs (Schema.org sameAs — one HTTPS URL per line)" :rows="4" placeholder="https://www.instagram.com/your-verified-handle&#10;https://www.facebook.com/your-verified-page&#10;https://www.linkedin.com/company/your-verified-company" class="font-mono text-xs">{{ $settings['verified_same_as_urls'] ?? '' }}</x-ui.textarea>
                    <p class="text-[11px] text-[#53615D] mt-1">Only enter officially verified MAXCARE Clinics external profiles (Google Business Profile, Instagram, Facebook, LinkedIn, YouTube). Never enter unverified or placeholder URLs.</p>
                </div>
                <x-ui.textarea name="robots_txt" label="Editable Robots.txt Policy (Synced with /robots.txt)" :rows="5" class="font-mono text-xs">{{ $settings['robots_txt'] ?? "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /scanner\nDisallow: /login\nDisallow: /design-preview\n\nSitemap: " . route('seo.sitemap') }}</x-ui.textarea>
            </div>

            <div class="flex justify-end">
                <x-ui.button type="submit" variant="primary" size="lg" icon="save">Save Clinic Configuration</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
