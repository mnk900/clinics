@extends('layouts.app')

@section('title', 'Request a Treatment Quotation | MAXCARE INTERNATIONAL')
@section('meta_description', 'Submit your MAXCARE INTERNATIONAL enquiry and securely upload X-rays, CBCT scans, clinical photographs, or medical reports into our encrypted private vault.')

@section('content')
<x-international.subnav />

<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14">
    <div class="max-w-4xl mx-auto px-4 space-y-4">
        <x-ui.breadcrumb :items="[
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'MAXCARE INTERNATIONAL', 'url' => route('international.index')],
            ['label' => 'Request a Treatment Quotation'],
        ]" />
        <x-ui.badge variant="gold">Encrypted Private Vault Intake</x-ui.badge>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">Request a Treatment Quotation</h1>
        <p class="text-sm text-[#53615D] leading-relaxed">
            Complete the clinical intake below. Uploaded X-rays, CBCT files, clinical photographs, and medical reports are encrypted at rest inside private non-public storage and reviewed solely by authorized MAXCARE clinicians.
        </p>
    </div>
</section>

<section class="py-14 bg-white" x-data="{ tz: Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC' }">
    <div class="max-w-4xl mx-auto px-4">
        <x-ui.card padding="p-6 sm:p-8" class="space-y-6">
            @if($errors->any())
                <x-ui.alert variant="danger" title="Please resolve the following">
                    @foreach($errors->all() as $e) <div>&bull; {{ $e }}</div> @endforeach
                </x-ui.alert>
            @endif

            <form action="{{ route('international.enquire.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                <input type="text" name="website_hp" class="hidden" tabindex="-1" autocomplete="off">
                <input type="hidden" name="visitor_timezone" :value="tz">

                <div class="space-y-4">
                    <h2 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-2">1. Patient Information</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <x-ui.input id="intl-name" name="full_name" label="Full Name" :value="old('full_name')" required />
                        <div class="grid grid-cols-2 gap-3">
                            <x-ui.input id="intl-age" name="patient_age" type="number" min="1" max="120" label="Age (Years)" :value="old('patient_age')" placeholder="e.g. 34" />
                            <x-ui.input id="intl-dob" name="patient_dob" type="date" label="Or Date of Birth" :value="old('patient_dob')" />
                        </div>
                        <x-ui.select id="intl-country" name="origin_country_code" label="Country of Residence" required :options="[
                            'GB' => 'United Kingdom (GB)',
                            'US' => 'United States (US)',
                            'AE' => 'United Arab Emirates (AE)',
                            'SA' => 'Saudi Arabia (SA)',
                            'CA' => 'Canada (CA)',
                            'AU' => 'Australia (AU)',
                            'DE' => 'Germany (DE)',
                            'FR' => 'France (FR)',
                            'QA' => 'Qatar (QA)',
                            'KW' => 'Kuwait (KW)',
                            'OM' => 'Oman (OM)',
                            'PK' => 'Overseas / Visiting Pakistan (PK)',
                        ]" />
                        <x-ui.input id="intl-email" name="email" type="email" label="Email Address" :value="old('email')" required />
                        <x-ui.input id="intl-phone" name="phone" type="tel" label="WhatsApp Number (with Country Code)" :value="old('phone')" required placeholder="+44 7700 900123" />
                        <x-ui.select id="intl-currency" name="preferred_currency" label="Preferred Quotation Currency" required :options="[
                            'USD' => 'USD ($)',
                            'GBP' => 'GBP (£)',
                            'AED' => 'AED',
                            'SAR' => 'SAR',
                            'EUR' => 'EUR (€)',
                            'PKR' => 'PKR',
                        ]" />
                    </div>
                </div>

                <div class="space-y-4">
                    <h2 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-2">2. Treatment &amp; Travel Preferences</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <x-ui.select id="intl-cat" name="service_category_id" label="Treatment Category" placeholder="Select Specialty">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('service_category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->title }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.select id="intl-service" name="primary_service_id" label="Specific Treatment" placeholder="Multiple / Specialist Recommendation">
                            @foreach($services as $srv)
                                <option value="{{ $srv->id }}" {{ (request('service_id') == $srv->id || old('primary_service_id') == $srv->id) ? 'selected' : '' }}>{{ $srv->title }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.input id="intl-arrival" name="preferred_arrival_date" type="date" label="Expected Travel Date" min="{{ date('Y-m-d') }}" :value="old('preferred_arrival_date')" />
                        <x-ui.select id="intl-pref" name="consultation_preference" label="Consultation Preference" required :options="\App\Models\InternationalCase::CONSULTATION_TYPES" />
                        <x-ui.input id="intl-stay" name="estimated_stay_days" type="number" label="Expected Stay Duration (Days)" min="1" max="90" placeholder="e.g. 7" :value="old('estimated_stay_days')" />
                        <div class="flex items-end pb-2">
                            <label class="flex items-center gap-2.5 text-xs font-semibold text-[#182B28] cursor-pointer">
                                <input type="checkbox" name="flexible_travel_dates" value="1" {{ old('flexible_travel_dates') ? 'checked' : '' }} class="rounded border-[#CDD4CE] text-[#063833]">
                                <span>My travel dates are flexible</span>
                            </label>
                        </div>
                    </div>

                    <x-ui.textarea id="intl-summary" name="clinical_summary" label="Description of Concern & Treatment Goals" :rows="4" required placeholder="Describe your dental, aesthetic, or hair restoration goals and any relevant history...">{{ old('clinical_summary') }}</x-ui.textarea>
                    <x-ui.textarea id="intl-add" name="additional_info" label="Additional Information (Optional)" :rows="2" placeholder="Preferred call hours, medications, companion travel details...">{{ old('additional_info') }}</x-ui.textarea>

                    <div class="flex flex-wrap gap-6 bg-[#F7F5F0] p-4 rounded-xl border border-[#E6E9E5] text-xs font-semibold text-[#182B28]">
                        <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="needs_airport_pickup" value="1" class="rounded border-[#CDD4CE] text-[#063833]"> Airport Transport Guidance</label>
                        <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="needs_hotel_assistance" value="1" class="rounded border-[#CDD4CE] text-[#063833]"> Accommodation Guidance</label>
                        <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="needs_visa_letter" value="1" class="rounded border-[#CDD4CE] text-[#063833]"> Medical Visit Documentation Guidance</label>
                    </div>
                </div>

                <div class="space-y-4">
                    <h2 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-2">3. Secure Medical Record Upload (Optional Now — Can Also Upload After Reference)</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <x-ui.select id="intl-doc-cat" name="document_category" label="Document Type" :options="[
                            'opg_xray' => 'X-Rays (OPG / Periapical)',
                            'cbct' => 'CBCT Scan / Imaging Report',
                            'clinical_photo' => 'Clinical Photographs',
                            'medical_report' => 'Medical Reports / Lab Results',
                            'other_approved' => 'Other Approved Clinical Documents',
                        ]" />
                        <div class="space-y-1.5">
                            <label for="intl-files" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">Select Files (JPG, PNG, WEBP, PDF — Max 10 MB each)</label>
                            <input id="intl-files" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" class="mc-control text-xs">
                        </div>
                    </div>
                    <p class="text-[11px] text-[#53615D]">All uploaded files are scanned, AES-256 encrypted, stored strictly outside public web directories, and access-logged under clinical retention policy.</p>
                </div>

                <!-- Separate Mandatory Privacy Consent & Optional Marketing Consent -->
                <div class="space-y-3 bg-[#F7F5F0] p-5 rounded-2xl border border-[#E6E9E5] text-xs text-[#53615D]">
                    <label class="flex items-start gap-2.5 cursor-pointer text-[#182B28] font-medium">
                        <input type="checkbox" name="consent_accepted" value="1" required class="mt-0.5 rounded border-[#CDD4CE] text-[#063833]">
                        <span>
                            <strong>Required:</strong> I acknowledge the <a href="{{ route('legal.privacy') }}" target="_blank" class="text-[#063833] font-bold underline">Privacy Policy</a> and <a href="{{ route('legal.disclaimer') }}" target="_blank" class="text-[#063833] font-bold underline">Medical Disclaimer</a>, and give permission for authorized MAXCARE staff and clinicians to review my enquiry and respond.
                        </span>
                    </label>
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="whatsapp_ack_opt_in" value="1" class="mt-0.5 rounded border-[#CDD4CE] text-[#063833]">
                        <span><strong>Optional:</strong> Also enable WhatsApp acknowledgement and coordination using my provided WhatsApp number.</span>
                    </label>
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="marketing_consent" value="1" class="mt-0.5 rounded border-[#CDD4CE] text-[#063833]">
                        <span><strong>Optional Marketing Consent:</strong> I would like to receive occasional MAXCARE health updates and seasonal camp notices (completely separate and optional).</span>
                    </label>
                </div>

                <x-ui.button type="submit" variant="primary" size="lg" class="w-full" icon="shield-check">
                    Submit International Enquiry &amp; Generate Reference
                </x-ui.button>
            </form>
        </x-ui.card>
    </div>
</section>
@endsection
