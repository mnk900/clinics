@extends('layouts.app')

@section('title', 'Request International Quotation | MAXCARE INTERNATIONAL')

@section('content')
<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14">
    <div class="max-w-4xl mx-auto px-4 space-y-4">
        <x-ui.breadcrumb :items="[
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'MAXCARE INTERNATIONAL', 'url' => route('international.index')],
            ['label' => 'Request Quotation'],
        ]" />
        <x-ui.badge variant="gold">Encrypted Clinical Intake</x-ui.badge>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">MAXCARE INTERNATIONAL Case &amp; Quotation Request</h1>
        <p class="text-sm text-[#53615D] leading-relaxed">Upload optional X-rays or clinical photos securely into our private vault for remote specialist review and an itemized multi-currency quotation.</p>
    </div>
</section>

<section class="py-14 bg-white">
    <div class="max-w-4xl mx-auto px-4">
        <x-ui.card padding="p-6 sm:p-8" class="space-y-6">
            @if($errors->any())
                <x-ui.alert variant="danger" title="Please resolve the following">
                    @foreach($errors->all() as $e) <div>&bull; {{ $e }}</div> @endforeach
                </x-ui.alert>
            @endif

            <form action="{{ route('international.enquire.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                <input type="text" name="website_hp" class="hidden" tabindex="-1" autocomplete="off">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-ui.input id="intl-name" name="full_name" label="Full Name" :value="old('full_name')" required />
                    <x-ui.input id="intl-email" name="email" type="email" label="Email Address" :value="old('email')" required />
                    <x-ui.input id="intl-phone" name="phone" type="tel" label="WhatsApp / Phone (with Country Code)" :value="old('phone')" required placeholder="+44 7700 900123" />
                    <x-ui.select id="intl-country" name="origin_country_code" label="Country of Residence" required :options="[
                        'GB' => 'United Kingdom (GB)',
                        'US' => 'United States (US)',
                        'AE' => 'United Arab Emirates (AE)',
                        'SA' => 'Saudi Arabia (SA)',
                        'CA' => 'Canada (CA)',
                        'AU' => 'Australia (AU)',
                        'DE' => 'Germany (DE)',
                        'PK' => 'Overseas / Visiting Pakistan (PK)',
                    ]" />
                    <x-ui.select id="intl-currency" name="preferred_currency" label="Preferred Quotation Currency" required :options="[
                        'USD' => 'USD ($)',
                        'GBP' => 'GBP (£)',
                        'AED' => 'AED',
                        'SAR' => 'SAR',
                        'EUR' => 'EUR (€)',
                        'PKR' => 'PKR',
                    ]" />
                    <x-ui.select id="intl-service" name="primary_service_id" label="Primary Treatment" placeholder="Multiple / Specialist Recommendation">
                        @foreach($services as $srv)
                            <option value="{{ $srv->id }}" {{ request('service_id') == $srv->id ? 'selected' : '' }}>{{ $srv->title }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.input id="intl-arrival" name="preferred_arrival_date" type="date" label="Preferred Arrival Date" min="{{ date('Y-m-d') }}" />
                    <x-ui.input id="intl-stay" name="estimated_stay_days" type="number" label="Estimated Stay (Days)" min="1" max="90" placeholder="e.g. 7" />
                </div>

                <div class="flex flex-wrap gap-6 bg-[#F7F5F0] p-4 rounded-xl border border-[#E6E9E5] text-xs font-semibold text-[#182B28]">
                    <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="needs_airport_pickup" value="1" class="rounded border-[#CDD4CE] text-[#063833]"> Islamabad Airport Pickup</label>
                    <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="needs_hotel_assistance" value="1" class="rounded border-[#CDD4CE] text-[#063833]"> Hotel Partner Assistance</label>
                    <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="needs_visa_letter" value="1" class="rounded border-[#CDD4CE] text-[#063833]"> Medical Visa Support Letter</label>
                </div>

                <x-ui.textarea id="intl-summary" name="clinical_summary" label="Clinical Summary & Treatment Goals" :rows="4" required placeholder="Describe your dental/medical concerns, previous procedures, and travel window...">{{ old('clinical_summary') }}</x-ui.textarea>

                <div class="space-y-1.5">
                    <label for="intl-files" class="block text-xs font-semibold text-[#182B28]">Upload OPG X-Rays / Reports / Clinical Photos (Encrypted Private Vault — JPG, PNG, WEBP, PDF)</label>
                    <input id="intl-files" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" class="mc-control text-xs">
                </div>

                <label class="flex items-start gap-2.5 text-xs text-[#53615D] cursor-pointer">
                    <input type="checkbox" name="consent_accepted" value="1" required class="mt-0.5 rounded border-[#CDD4CE] text-[#063833]">
                    <span>I consent to encrypted clinical review and international patient coordination under the <a href="{{ route('legal.privacy') }}" class="text-[#063833] font-semibold underline">Privacy Policy</a> and <a href="{{ route('legal.disclaimer') }}" class="text-[#063833] font-semibold underline">Medical Disclaimer</a>.</span>
                </label>

                <x-ui.button type="submit" variant="primary" size="lg" class="w-full" icon="shield-check">Submit Secure International Case</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</section>
@endsection
