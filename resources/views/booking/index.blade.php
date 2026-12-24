@extends('layouts.app')

@section('title', 'Book Priority Consultation | Maxcare Clinics Rawalpindi')

@section('content')
@php
    $openSummary = $clinicHoursSummary['open_summary'] ?? 'Saturday – Thursday: 10:00 AM – 10:00 PM';
    $closedSummary = $clinicHoursSummary['closed_summary'] ?? 'Friday: Closed';
    $allSpecialistsJs = $specialists->map(fn ($d) => [
        'id' => $d->id,
        'name' => $d->name,
        'title' => $d->title,
        'avatar' => asset($d->avatar_path ?? 'images/doctors/dr-farhan.svg'),
        'service_ids' => $d->services->pluck('id')->values()->all(),
    ])->values()->all();
@endphp

<section class="py-12 lg:py-16 bg-[#F7F5F0] min-h-[85vh]" x-data="bookingEngine()">
    <div class="max-w-4xl w-full mx-auto px-4 sm:px-6 space-y-8">

        <div class="text-center space-y-3">
            <x-ui.badge variant="gold">Priority Appointment Engine</x-ui.badge>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">Schedule Your Private Consultation</h1>
            <p class="text-[#53615D] text-sm max-w-lg mx-auto">
                Rawalpindi Branch: <strong class="text-[#182B28]">{{ $openSummary }}</strong> &bull; <span class="text-[#A70000] font-semibold">{{ $closedSummary }}</span>
            </p>
        </div>

        <!-- Step Indicator Bar -->
        <div class="bg-white rounded-2xl p-4 border border-[#E6E9E5] flex justify-between items-center text-xs font-semibold text-[#53615D]">
            @foreach([1 => 'Procedure', 2 => 'Specialist', 3 => 'Date & Slot', 4 => 'Patient Info'] as $num => $label)
                <div class="flex items-center gap-2" :class="step >= {{ $num }} ? 'text-[#063833] font-bold' : ''">
                    <span class="w-7 h-7 rounded-full flex items-center justify-center text-xs transition"
                          :class="step >= {{ $num }} ? 'bg-[#063833] text-white font-bold' : 'bg-[#F7F5F0] text-[#53615D] border border-[#E6E9E5]'">{{ $num }}</span>
                    <span class="hidden sm:inline">{{ $label }}</span>
                </div>
                @if($num < 4)
                    <div class="flex-1 mx-2 sm:mx-4 h-px bg-[#E6E9E5]"></div>
                @endif
            @endforeach
        </div>

        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-[#E6E9E5] shadow-[0_8px_24px_rgba(6,56,51,0.06)]">

            <div x-show="errorMessage" x-cloak role="alert" class="mb-6 p-4 rounded-xl bg-[#FDF2F2] border border-[#A70000]/25 text-[#860000] text-sm font-medium flex items-center gap-3">
                <i data-lucide="alert-circle" aria-hidden="true" class="w-5 h-5 text-[#A70000] shrink-0"></i>
                <span x-text="errorMessage"></span>
            </div>

            <!-- STEP 1: Procedure -->
            <div x-show="step === 1" class="space-y-6">
                <div>
                    <h2 class="text-xl font-bold text-[#182B28]">Step 1: Choose Medical Procedure</h2>
                    <p class="text-xs text-[#53615D] mt-1">Select a clinical treatment so we can reserve the exact procedure duration.</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($categories as $cat)
                        @foreach($cat->services as $srv)
                        <button type="button"
                             @click="selectService({{ $srv->id }}, @js($srv->title), @js($cat->title), {{ $srv->duration_minutes }})"
                             class="text-left p-5 rounded-2xl border transition cursor-pointer flex flex-col justify-between"
                             :class="selectedService === {{ $srv->id }} ? 'bg-[#EBF2F1] border-[#063833] ring-2 ring-[#063833]/25' : 'bg-white border-[#E6E9E5] hover:border-[#063833]/50 hover:bg-[#F7F5F0]/50'">
                            <div>
                                <span class="inline-block text-[10px] uppercase tracking-wider font-semibold px-2.5 py-0.5 rounded-full bg-[#F7F5F0] text-[#8B6E36] border border-[#E6E9E5]">{{ $cat->title }}</span>
                                <h3 class="text-base font-bold text-[#182B28] mt-2">{{ $srv->title }}</h3>
                                <p class="text-xs text-[#53615D] mt-1 line-clamp-2">{{ $srv->short_description }}</p>
                            </div>
                            <div class="mt-4 pt-3 border-t border-[#E6E9E5] flex justify-between items-center text-xs font-semibold">
                                <span class="text-[#53615D]">Duration: {{ $srv->duration_minutes }}m</span>
                                <span class="text-[#063833] font-bold">{{ $srv->formattedPrice() }}</span>
                            </div>
                        </button>
                        @endforeach
                    @endforeach
                </div>
                <div class="pt-4 flex justify-end">
                    <x-ui.button type="button" @click="if(selectedService) { errorMessage = ''; step = 2; } else { errorMessage = 'Please select a procedure to continue.'; }" variant="primary" size="lg" icon="arrow-right">
                        Continue to Specialist
                    </x-ui.button>
                </div>
            </div>

            <!-- STEP 2: Specialist (Filtered by Procedure) -->
            <div x-show="step === 2" x-cloak class="space-y-6">
                <div>
                    <h2 class="text-xl font-bold text-[#182B28]">Step 2: Choose Specialist</h2>
                    <p class="text-xs text-[#53615D] mt-1">Showing clinicians qualified for <strong class="text-[#182B28]" x-text="selectedServiceName"></strong>.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <button type="button" @click="selectedSpecialist = null; selectedSpecialistName = 'Next Available Specialist'; errorMessage = ''"
                         class="p-6 rounded-2xl border transition cursor-pointer text-center flex flex-col items-center justify-center space-y-3"
                         :class="selectedSpecialist === null ? 'bg-[#EBF2F1] border-[#063833] ring-2 ring-[#063833]/25' : 'bg-white border-[#E6E9E5] hover:border-[#063833]/50'">
                        <div class="w-16 h-16 rounded-full bg-[#F7F5F0] border border-[#E6E9E5] text-[#063833] flex items-center justify-center">
                            <i data-lucide="sparkles" aria-hidden="true" class="w-7 h-7"></i>
                        </div>
                        <span class="font-bold text-[#182B28] text-sm">Next Available Specialist</span>
                        <span class="text-xs text-[#53615D]">First available accredited clinician</span>
                    </button>

                    <template x-for="doc in filteredSpecialists()" :key="doc.id">
                        <button type="button" @click="selectedSpecialist = doc.id; selectedSpecialistName = doc.name; errorMessage = ''"
                             class="p-6 rounded-2xl border transition cursor-pointer text-center space-y-3"
                             :class="selectedSpecialist === doc.id ? 'bg-[#EBF2F1] border-[#063833] ring-2 ring-[#063833]/25' : 'bg-white border-[#E6E9E5] hover:border-[#063833]/50'">
                            <img :src="doc.avatar" :alt="doc.name" class="w-16 h-16 mx-auto rounded-full object-cover object-top border-2 border-[#C6A66B]/50 bg-[#F7F5F0]">
                            <span class="block font-bold text-[#182B28] text-sm" x-text="doc.name"></span>
                            <span class="block text-xs text-[#063833] font-medium" x-text="doc.title"></span>
                        </button>
                    </template>
                </div>

                <div class="pt-4 flex justify-between">
                    <x-ui.button type="button" @click="step = 1" variant="secondary">Back</x-ui.button>
                    <x-ui.button type="button" @click="step = 3; fetchSlots()" variant="primary" size="lg" icon="arrow-right">
                        Select Date &amp; Time
                    </x-ui.button>
                </div>
            </div>

            <!-- STEP 3: Date & Duration-Safe Slot Selector -->
            <div x-show="step === 3" x-cloak class="space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E6E9E5] pb-4">
                    <h2 class="text-xl font-bold text-[#182B28]">Step 3: Select Date &amp; Available Slot</h2>
                    <span class="text-xs font-semibold text-[#063833] bg-[#EBF2F1] px-3 py-1 rounded-full" x-text="selectedServiceName + ' (' + selectedDuration + ' mins)'"></span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
                    <div class="md:col-span-5 space-y-2">
                        <label for="booking-date" class="block text-xs font-semibold text-[#182B28]">Appointment Date</label>
                        <input id="booking-date" type="date" min="{{ date('Y-m-d') }}" x-model="appointmentDate" @change="selectedSlot = ''; fetchSlots()" class="mc-control">
                        <p class="text-xs text-[#53615D]">{{ $openSummary }} &bull; {{ $closedSummary }}</p>
                    </div>

                    <div class="md:col-span-7 space-y-2">
                        <span class="block text-xs font-semibold text-[#182B28]">Live Available Time Slots</span>

                        <div x-show="loadingSlots" class="p-8 text-center text-[#53615D] text-sm flex items-center justify-center gap-2">
                            <x-ui.spinner label="Checking live clinic schedule..." />
                        </div>

                        <div x-show="!loadingSlots && slotReason" class="p-4 rounded-xl bg-[#FFFBEB] border border-[#C6A66B]/50 text-[#92400E] text-xs leading-relaxed" x-text="slotReason"></div>

                        <div x-show="!loadingSlots && availableSlots.length > 0" class="grid grid-cols-3 gap-2 max-h-64 overflow-y-auto pr-1">
                            <template x-for="slot in availableSlots" :key="slot.value">
                                <button type="button"
                                        @click="if(slot.is_available) { selectedSlot = slot.value; errorMessage = ''; }"
                                        :disabled="!slot.is_available"
                                        :class="selectedSlot === slot.value ? 'bg-[#063833] text-white font-bold border-[#063833]' : (slot.is_available ? 'bg-white text-[#182B28] border-[#E6E9E5] hover:border-[#063833]' : 'bg-[#F7F5F0] text-[#9aa7a3] border-[#E6E9E5] cursor-not-allowed line-through')"
                                        class="py-2.5 px-3 rounded-xl border text-xs font-semibold transition text-center"
                                        x-text="slot.label">
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="pt-4 flex justify-between">
                    <x-ui.button type="button" @click="step = 2" variant="secondary">Back</x-ui.button>
                    <x-ui.button type="button" @click="if(selectedSlot) { errorMessage = ''; step = 4; } else { errorMessage = 'Please select an available time slot.'; }" variant="primary" size="lg" icon="arrow-right">
                        Patient Details
                    </x-ui.button>
                </div>
            </div>

            <!-- STEP 4: Patient Details & Consent -->
            <div x-show="step === 4" x-cloak class="space-y-6">
                <div class="bg-[#F7F5F0] border border-[#E6E9E5] rounded-2xl p-4 text-xs text-[#53615D] flex flex-wrap gap-4 justify-between">
                    <span><strong class="text-[#182B28]">Procedure:</strong> <span x-text="selectedServiceName"></span></span>
                    <span><strong class="text-[#182B28]">Specialist:</strong> <span x-text="selectedSpecialistName"></span></span>
                    <span><strong class="text-[#182B28]">When:</strong> <span x-text="appointmentDate + ' at ' + selectedSlot"></span></span>
                </div>

                <h2 class="text-xl font-bold text-[#182B28]">Step 4: Patient Contact &amp; Consent</h2>

                <!-- Honeypot -->
                <input type="text" x-model="websiteHp" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="patient-name" class="block text-xs font-semibold text-[#182B28] mb-1.5">Full Name <span class="text-[#A70000]">*</span></label>
                        <input id="patient-name" type="text" x-model="patientName" placeholder="e.g. Muhammad Ali" required class="mc-control">
                    </div>

                    <div>
                        <label for="patient-phone" class="block text-xs font-semibold text-[#182B28] mb-1.5">Mobile / WhatsApp <span class="text-[#A70000]">*</span></label>
                        <input id="patient-phone" type="tel" x-model="patientPhone" placeholder="e.g. +92 300 1234567" required class="mc-control">
                    </div>

                    <div class="md:col-span-2">
                        <label for="patient-email" class="block text-xs font-semibold text-[#182B28] mb-1.5">Email Address <span class="text-[#A70000]">*</span></label>
                        <input id="patient-email" type="email" x-model="patientEmail" placeholder="e.g. patient@example.com" required class="mc-control">
                    </div>

                    <div class="md:col-span-2">
                        <label for="patient-notes" class="block text-xs font-semibold text-[#182B28] mb-1.5">Clinical Notes / Concerns (Encrypted at Rest, Optional)</label>
                        <textarea id="patient-notes" x-model="patientNotes" rows="3" placeholder="Mention symptoms, allergies, or preferred consultation goals..." class="mc-control"></textarea>
                    </div>

                    <div class="md:col-span-2 bg-[#F7F5F0] p-4 rounded-xl border border-[#E6E9E5]">
                        <label for="consent-check" class="flex items-start gap-3 text-xs text-[#53615D] cursor-pointer">
                            <input id="consent-check" type="checkbox" x-model="consentAccepted" class="mt-0.5 rounded border-[#CDD4CE] text-[#063833] focus:ring-[#063833]">
                            <span>
                                I consent to Maxcare Clinics securely recording my contact and clinical notes for appointment coordination under the
                                <a href="{{ route('legal.privacy') }}" target="_blank" class="text-[#063833] font-semibold underline">Privacy Policy</a> and
                                <a href="{{ route('legal.terms') }}" target="_blank" class="text-[#063833] font-semibold underline">Terms of Service</a>.
                            </span>
                        </label>
                    </div>
                </div>

                <div class="pt-4 flex justify-between">
                    <x-ui.button type="button" @click="step = 3" variant="secondary">Back</x-ui.button>
                    <button type="button" @click="submitBooking()" :disabled="submitting"
                            class="inline-flex items-center justify-center gap-2 bg-[#063833] hover:bg-[#042925] disabled:opacity-50 text-white font-semibold text-sm px-7 py-3.5 rounded-xl transition">
                        <span x-text="submitting ? 'Confirming...' : 'Confirm Priority Booking'"></span>
                        <i data-lucide="check-circle" aria-hidden="true" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <!-- STEP 5: Confirmation + ICS + WhatsApp -->
            <div x-show="step === 5" x-cloak class="text-center py-6 space-y-6">
                <div class="w-16 h-16 bg-[#ECFDF5] text-[#166534] rounded-full flex items-center justify-center mx-auto border border-[#166534]/20">
                    <i data-lucide="check-check" aria-hidden="true" class="w-8 h-8"></i>
                </div>

                <div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#182B28]">Priority Booking Recorded</h2>
                    <p class="text-xs text-[#53615D] mt-1">Keep your reference token ready for rapid QR check-in at Rawalpindi HQ.</p>
                </div>

                <div class="bg-[#F7F5F0] p-6 rounded-2xl border border-[#E6E9E5] max-w-md mx-auto space-y-3 text-left text-sm">
                    <div class="flex justify-between border-b border-[#E6E9E5] pb-2">
                        <span class="text-xs text-[#53615D]">Reference Token</span>
                        <span class="font-mono font-bold text-[#063833]" x-text="confirmationData.reference_no"></span>
                    </div>
                    <div class="flex justify-between border-b border-[#E6E9E5] pb-2" x-show="confirmationData.mrn">
                        <span class="text-xs text-[#53615D]">Patient MRN</span>
                        <span class="font-mono text-xs font-semibold text-[#182B28]" x-text="confirmationData.mrn"></span>
                    </div>
                    <div class="flex justify-between border-b border-[#E6E9E5] pb-2">
                        <span class="text-xs text-[#53615D]">Patient</span>
                        <span class="font-semibold text-[#182B28]" x-text="confirmationData.patient_name"></span>
                    </div>
                    <div class="flex justify-between border-b border-[#E6E9E5] pb-2">
                        <span class="text-xs text-[#53615D]">Procedure</span>
                        <span class="font-semibold text-[#063833]" x-text="confirmationData.service_name || selectedServiceName"></span>
                    </div>
                    <div class="flex justify-between border-b border-[#E6E9E5] pb-2">
                        <span class="text-xs text-[#53615D]">Specialist</span>
                        <span class="font-semibold text-[#182B28]" x-text="confirmationData.specialist_name || selectedSpecialistName"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-xs text-[#53615D]">Date &amp; Slot</span>
                        <span class="font-bold text-[#182B28]" x-text="confirmationData.date + ' at ' + confirmationData.time"></span>
                    </div>
                </div>

                <div class="pt-2 flex flex-wrap gap-3 justify-center">
                    <a :href="whatsappUrl" target="_blank" rel="noopener noreferrer" class="bg-[#128C7E] hover:bg-[#0E7065] text-white font-semibold px-6 py-3 rounded-xl transition inline-flex items-center gap-2 text-sm">
                        <i data-lucide="message-circle" aria-hidden="true" class="w-4 h-4"></i>
                        <span>Confirm via WhatsApp</span>
                    </a>
                    <a :href="icsUrl" class="bg-[#063833] hover:bg-[#042925] text-white font-semibold px-6 py-3 rounded-xl transition inline-flex items-center gap-2 text-sm">
                        <i data-lucide="calendar-plus" aria-hidden="true" class="w-4 h-4"></i>
                        <span>Add to Calendar (.ics)</span>
                    </a>
                    <x-ui.button :href="route('home')" variant="secondary" size="md">Return Home</x-ui.button>
                </div>
            </div>

        </div>
    </div>
</section>

<script>
    function bookingEngine() {
        const allSpecialists = @js($allSpecialistsJs);

        return {
            step: {{ $preselectedService && $preselectedSpecialist ? 3 : ($preselectedService ? 2 : 1) }},
            allSpecialists,
            selectedService: @js($preselectedService?->id),
            selectedServiceName: @js($preselectedService?->title ?? ''),
            selectedCategoryName: @js($preselectedService?->category?->title ?? ''),
            selectedDuration: @js($preselectedService?->duration_minutes ?? 30),
            selectedSpecialist: @js($preselectedSpecialist?->id),
            selectedSpecialistName: @js($preselectedSpecialist?->name ?? 'Next Available Specialist'),
            appointmentDate: @js($preselectedDate),
            selectedSlot: '',
            patientName: '',
            patientPhone: '',
            patientEmail: '',
            patientNotes: '',
            consentAccepted: false,
            websiteHp: '',
            availableSlots: [],
            slotReason: null,
            loadingSlots: false,
            submitting: false,
            errorMessage: '',
            confirmationData: {},
            whatsappUrl: '#',
            icsUrl: '#',

            init() {
                if (this.step === 3) {
                    this.fetchSlots();
                }
            },

            selectService(id, title, catTitle, duration) {
                this.selectedService = id;
                this.selectedServiceName = title;
                this.selectedCategoryName = catTitle;
                this.selectedDuration = duration;
                this.errorMessage = '';
            },

            filteredSpecialists() {
                if (!this.selectedService) return this.allSpecialists;
                const matched = this.allSpecialists.filter(d => !d.service_ids.length || d.service_ids.includes(this.selectedService));
                return matched.length ? matched : this.allSpecialists;
            },

            fetchSlots() {
                if (!this.appointmentDate) return;
                this.loadingSlots = true;
                this.errorMessage = '';
                this.availableSlots = [];
                this.slotReason = null;

                let url = `{{ route('booking.slots') }}?date=${encodeURIComponent(this.appointmentDate)}`;
                if (this.selectedService) url += `&service_id=${encodeURIComponent(this.selectedService)}`;
                if (this.selectedSpecialist) url += `&specialist_id=${encodeURIComponent(this.selectedSpecialist)}`;

                fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(res => res.json())
                    .then(data => {
                        this.loadingSlots = false;
                        if (data.available) {
                            this.availableSlots = data.slots;
                        } else {
                            this.slotReason = data.reason;
                        }
                    })
                    .catch(() => {
                        this.loadingSlots = false;
                        this.slotReason = 'Failed to fetch live slots. Please try another date.';
                    });
            },

            submitBooking() {
                if (!this.patientName || !this.patientPhone || !this.patientEmail) {
                    this.errorMessage = 'Please complete all required patient contact details.';
                    return;
                }
                if (!this.consentAccepted) {
                    this.errorMessage = 'Please accept the Privacy Policy and Terms of Service to confirm your booking.';
                    return;
                }
                this.submitting = true;
                this.errorMessage = '';

                fetch('{{ route('booking.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        service_id: this.selectedService,
                        specialist_id: this.selectedSpecialist,
                        appointment_date: this.appointmentDate,
                        appointment_time_slot: this.selectedSlot,
                        patient_name: this.patientName,
                        patient_phone: this.patientPhone,
                        patient_email: this.patientEmail,
                        patient_notes: this.patientNotes,
                        consent_accepted: this.consentAccepted ? 1 : 0,
                        website_hp: this.websiteHp
                    })
                })
                .then(async res => {
                    const data = await res.json();
                    this.submitting = false;
                    if (res.ok && data.success) {
                        this.confirmationData = data.appointment;
                        if (window.maxcareTrack) {
                            window.maxcareTrack('appointment_request', { visit_type: this.visitType || 'in_clinic' });
                        }
                        this.whatsappUrl = data.whatsapp_url;
                        this.icsUrl = data.ics_url;
                        this.step = 5;
                    } else if (res.status === 409) {
                        this.errorMessage = data.message || 'That slot was just booked. Refreshing available times...';
                        this.step = 3;
                        this.selectedSlot = '';
                        this.fetchSlots();
                    } else {
                        const firstErr = data.errors ? Object.values(data.errors)[0][0] : null;
                        this.errorMessage = firstErr || data.message || 'Unable to process request.';
                    }
                })
                .catch(() => {
                    this.submitting = false;
                    this.errorMessage = 'Network error submitting appointment. Please check your connection.';
                });
            }
        }
    }
</script>
@endsection
