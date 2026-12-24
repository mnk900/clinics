@extends('layouts.admin')

@section('title', 'Brand Identity & Dynamic Settings')

@section('content')
<div class="max-w-4xl space-y-8">
    
    <div class="bg-white p-8 rounded-2xl border border-slate-200 shadow-sm space-y-6">
        <div class="border-b border-slate-100 pb-4">
            <h3 class="text-xl font-bold font-heading text-slate-900">Manage Clinic Brand & Contact Settings</h3>
            <p class="text-xs text-slate-500 mt-1">
                Updates made here automatically reflect across the live website top bar, header logo, taglines, footer, contact section, Google Maps embed, and WhatsApp widgets.
            </p>
        </div>

        <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <!-- Dynamic Brand Identity & Logo Group -->
            <div class="space-y-4">
                <h4 class="text-xs font-bold text-red-700 uppercase tracking-widest bg-red-50 px-3 py-1.5 rounded-lg border border-red-100 inline-block">
                    Brand Identity, Logo & Tagline
                </h4>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 bg-slate-50 p-5 rounded-2xl border border-slate-200">
                    <div class="md:col-span-4 flex flex-col items-center justify-center space-y-2 border-b md:border-b-0 md:border-r border-slate-200 pb-4 md:pb-0 md:pr-4">
                        <label class="block text-xs font-bold text-slate-600 uppercase">Current Logo</label>
                        <div class="w-28 h-28 bg-white rounded-2xl p-2 border border-slate-300 shadow-sm flex items-center justify-center overflow-hidden">
                            <img src="{{ asset($clinicSettings['site_logo'] ?? 'images/logo.png') }}" alt="Current Clinic Logo" class="max-w-full max-h-full object-contain">
                        </div>
                    </div>

                    <div class="md:col-span-8 space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase mb-1">Upload New Logo Image</label>
                            <input type="file" name="site_logo_file" accept="image/*" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-red-700 file:text-white hover:file:bg-red-800">
                            <span class="text-[11px] text-slate-400">Upload high-res transparent PNG, WEBP, or SVG logo. Leave blank to retain current logo.</span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase mb-1">Clinic Tagline / Slogan *</label>
                            <input type="text" name="site_tagline" value="{{ $clinicSettings['site_tagline'] ?? 'Care Comes First, Confidence Follows.' }}" required class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium">
                            <span class="text-[11px] text-slate-400">Displayed in headers, hero section, and footers across the site</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contact Numbers Group -->
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <h4 class="text-xs font-bold text-rose-700 uppercase tracking-widest bg-rose-50 px-3 py-1.5 rounded-lg border border-rose-100 inline-block">
                    Communication & Helplines
                </h4>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase mb-1">Mobile Phone Number *</label>
                        <input type="text" name="phone_mobile" value="{{ $clinicSettings['phone_mobile'] ?? '+92 300 0000000' }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase mb-1">WhatsApp Contact Number *</label>
                        <input type="text" name="phone_whatsapp" value="{{ $clinicSettings['phone_whatsapp'] ?? '923000000000' }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium">
                        <span class="text-[11px] text-slate-400">Include country code without + (e.g. 923000000000)</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase mb-1">Clinic Landline Phone Number</label>
                        <input type="text" name="phone_landline" value="{{ $clinicSettings['phone_landline'] ?? '+92 51 4900123' }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase mb-1">Official Email Address *</label>
                        <input type="email" name="clinic_email" value="{{ $clinicSettings['clinic_email'] ?? $clinicSettings['email_primary'] ?? 'info@maxcareclinics.pk' }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium">
                    </div>
                </div>
            </div>

            <!-- Location & Map Group -->
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <h4 class="text-xs font-bold text-slate-700 uppercase tracking-widest bg-slate-100 px-3 py-1.5 rounded-lg border border-slate-200 inline-block">
                    Physical Location & Map
                </h4>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase mb-1">Physical Street Address *</label>
                        <textarea name="address_street" rows="2" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium">{{ $clinicSettings['address_street'] ?? 'Plot #153B, 4th Road, Satellite Town, Chandni Chowk, Rawalpindi, Punjab 46000, PK' }}</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase mb-1">Google Maps Embed URL *</label>
                        <input type="url" name="google_maps_embed" value="{{ $clinicSettings['google_maps_embed'] ?? 'https://www.google.com/maps/embed?...' }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-mono text-xs">
                        <span class="text-[11px] text-slate-400">Paste the URL from Google Maps Embed `src` attribute</span>
                    </div>
                </div>
            </div>

            <!-- Operating Hours Group -->
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <h4 class="text-xs font-bold text-slate-700 uppercase tracking-widest bg-slate-100 px-3 py-1.5 rounded-lg border border-slate-200 inline-block">
                    Clinical Hours Display
                </h4>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase mb-1">Weekday Hours Text</label>
                        <input type="text" name="operating_hours_weekdays" value="{{ $clinicSettings['operating_hours_weekdays'] ?? 'Monday – Saturday: 10:00 AM – 8:00 PM' }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase mb-1">Sunday Hours Text</label>
                        <input type="text" name="operating_hours_sunday" value="{{ $clinicSettings['operating_hours_sunday'] ?? 'Sunday: Closed' }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium">
                    </div>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-100 flex justify-end">
                <button type="submit" class="bg-red-700 hover:bg-red-800 text-white font-bold py-3.5 px-8 rounded-xl transition shadow-lg flex items-center gap-2">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Save Brand Identity & Settings</span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
