@extends('layouts.app')

@section('title', 'Register: ' . $camp->title . ' | Maxcare Medical & Dental Camps')

@section('content')
<section class="py-12 bg-[#F7F5F0] min-h-[82vh]" x-data="{ isMinor: {{ old('is_minor') ? 'true' : 'false' }}, age: '{{ old('visitor_age') }}' }">
    <div class="max-w-2xl mx-auto px-4 space-y-6">

        <!-- Camp Header Card -->
        <x-ui.card padding="p-6" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <x-ui.badge variant="teal">{{ $camp->code }} &bull; {{ strtoupper($camp->camp_type) }} CAMP</x-ui.badge>
                <x-ui.badge :variant="$camp->isRegistrationOpen() ? 'success' : 'red'">{{ $camp->isRegistrationOpen() ? 'Registration Open' : 'Registration Closed' }}</x-ui.badge>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#182B28]">{{ $camp->title }}</h1>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs text-[#53615D] bg-[#F7F5F0] p-4 rounded-xl border border-[#E6E9E5]">
                <div><strong class="text-[#182B28]">City &amp; Venue:</strong> {{ $camp->venue_name }}, {{ $camp->city }}</div>
                <div><strong class="text-[#182B28]">Date:</strong> {{ $camp->start_date->format('M d, Y') }} – {{ $camp->end_date->format('M d, Y') }}</div>
                <div><strong class="text-[#182B28]">Operating Hours:</strong> {{ date('g:i A', strtotime($camp->start_time)) }} – {{ date('g:i A', strtotime($camp->end_time)) }}</div>
                @if($camp->contact_details)
                    <div><strong class="text-[#182B28]">Camp Contact:</strong> {{ $camp->contact_details }}</div>
                @endif
            </div>
            @if($camp->visitor_instructions)
                <p class="text-xs text-[#53615D] leading-relaxed"><strong class="text-[#182B28]">Instructions:</strong> {{ $camp->visitor_instructions }}</p>
            @endif
            @if($doctors->isNotEmpty())
                <div class="text-xs text-[#53615D]">
                    <strong class="text-[#182B28]">Participating Doctors:</strong>
                    {{ $doctors->pluck('name')->implode(', ') }}
                </div>
            @endif
        </x-ui.card>

        <x-ui.card padding="p-6 sm:p-8" class="space-y-6">
            @if($errors->any())
                <x-ui.alert variant="danger" title="Please resolve the following">
                    @foreach($errors->all() as $e) <div>&bull; {{ $e }}</div> @endforeach
                </x-ui.alert>
            @endif

            @if(! $camp->isRegistrationOpen())
                <x-ui.alert variant="warning" title="Registration Closed">
                    Advance registration for this camp is currently closed or has reached maximum capacity.
                </x-ui.alert>
            @else
                <form action="{{ route('camps.register.store', $camp->slug) }}" method="POST" class="space-y-5">
                    @csrf
                    <input type="text" name="website_hp" class="hidden" tabindex="-1" autocomplete="off">
                    <input type="hidden" name="via_qr" value="{{ request()->boolean('qr') ? 1 : 0 }}">
                    <input type="hidden" name="campaign_code" value="{{ request('campaign', $camp->campaign_tracking_code) }}">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.input id="camp-name" name="full_name" label="Visitor Full Name" :value="old('full_name')" required />
                        <x-ui.input id="camp-phone" name="phone" type="tel" label="Mobile / WhatsApp Number" :value="old('phone')" required placeholder="+92 300 1234567" />
                        <x-ui.input id="camp-age" name="visitor_age" type="number" min="1" max="120" label="Age (Years)" :value="old('visitor_age')" x-model="age" @input="if(age && Number(age) < 18) isMinor = true" placeholder="e.g. 28" />
                        <x-ui.input id="camp-dob" name="visitor_dob" type="date" label="Or Date of Birth" :value="old('visitor_dob')" />
                        <x-ui.select id="camp-gender" name="gender" label="Gender (Optional — Clinical Use)" placeholder="Prefer not to specify" :options="['male' => 'Male', 'female' => 'Female', 'other' => 'Other']" />
                        <x-ui.input id="camp-city" name="city" label="City" :value="old('city', $camp->city)" />
                        <x-ui.input id="camp-email" name="email" type="email" label="Email (Optional — for Pass Copy)" :value="old('email')" class="sm:col-span-2" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-[#E6E9E5]">
                        <x-ui.select id="camp-spec" name="service_category_id" label="Selected Specialty" placeholder="General Camp Screening">
                            @foreach($specialties as $sp)
                                <option value="{{ $sp->id }}" {{ old('service_category_id') == $sp->id ? 'selected' : '' }}>{{ $sp->title }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.select id="camp-srv" name="service_id" label="Selected Service (Optional)" placeholder="General Evaluation">
                            @foreach($services as $srv)
                                <option value="{{ $srv->id }}" {{ old('service_id') == $srv->id ? 'selected' : '' }}>{{ $srv->title }}</option>
                            @endforeach
                        </x-ui.select>

                        @if($camp->slots_enabled)
                        <x-ui.select id="camp-slot" name="preferred_time_slot" label="Preferred Camp Arrival Slot" placeholder="Any operating hour" :options="[
                            '10:00 - 11:30' => 'Morning (10:00 AM – 11:30 AM)',
                            '11:30 - 13:00' => 'Midday (11:30 AM – 1:00 PM)',
                            '14:00 - 16:00' => 'Afternoon (2:00 PM – 4:00 PM)',
                        ]" />
                        @endif
                    </div>

                    <!-- Guardian Consent Process for Minors (< 18) -->
                    <div class="bg-[#F7F5F0] p-4 rounded-2xl border border-[#E6E9E5] space-y-3 text-xs">
                        <label class="flex items-center gap-2.5 font-bold text-[#182B28] cursor-pointer">
                            <input type="checkbox" name="is_minor" value="1" x-model="isMinor" class="rounded border-[#CDD4CE] text-[#063833]">
                            <span>Visitor is a minor (under 18 years old) — Parent / Legal Guardian Consent Required</span>
                        </label>
                        <div x-show="isMinor" x-cloak class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-[#E6E9E5]">
                            <x-ui.input name="guardian_name" label="Guardian Full Name" :value="old('guardian_name')" />
                            <x-ui.input name="guardian_relation" label="Relationship" :value="old('guardian_relation', 'Parent')" placeholder="Father / Mother / Guardian" />
                            <x-ui.input name="guardian_phone" type="tel" label="Guardian Mobile" :value="old('guardian_phone')" placeholder="+92 300 ..." />
                            <label class="sm:col-span-3 flex items-start gap-2 font-medium text-[#182B28] cursor-pointer">
                                <input type="checkbox" name="guardian_consent_accepted" value="1" class="mt-0.5 rounded border-[#CDD4CE] text-[#063833]">
                                <span>I confirm I am the parent or legal guardian of this minor and authorize camp screening attendance under MAXCARE clinical supervision.</span>
                            </label>
                        </div>
                    </div>

                    <x-ui.textarea id="camp-notes" name="additional_info" label="Additional Information (Optional — Encrypted)" :rows="2" placeholder="Mention any dental/skin concerns or accessibility needs...">{{ old('additional_info') }}</x-ui.textarea>

                    <!-- Attendance Notice + Separate Privacy & Optional Marketing Consent -->
                    <x-ui.alert variant="info" title="Camp Attendance Notice">
                        This registration provides a camp check-in pass for screening attendance at the scheduled outreach camp. It does not guarantee a confirmed clinic procedure appointment.
                    </x-ui.alert>

                    <div class="space-y-2.5 text-xs text-[#53615D]">
                        <label class="flex items-start gap-2.5 text-[#182B28] font-medium cursor-pointer">
                            <input type="checkbox" name="consent_accepted" value="1" required class="mt-0.5 rounded border-[#CDD4CE] text-[#063833]">
                            <span><strong>Required:</strong> I acknowledge MAXCARE Clinics' <a href="{{ route('legal.privacy') }}" target="_blank" class="text-[#063833] font-bold underline">Privacy Policy</a> and consent to camp screening registration.</span>
                        </label>
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input type="checkbox" name="marketing_consent" value="1" class="mt-0.5 rounded border-[#CDD4CE] text-[#063833]">
                            <span><strong>Optional Marketing Consent:</strong> Notify me about future MAXCARE health camps and wellness initiatives.</span>
                        </label>
                    </div>

                    <x-ui.button type="submit" variant="primary" size="lg" class="w-full" icon="qr-code">Generate My Personal QR Check-In Pass</x-ui.button>
                </form>
            @endif
        </x-ui.card>
    </div>
</section>
@endsection
