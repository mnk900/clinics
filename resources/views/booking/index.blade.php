@extends('layouts.app')

@section('title', 'Book Priority Consultation | Maxcare Clinics Rawalpindi')

@section('content')
<div class="py-16 bg-slate-950 text-white min-h-[85vh] flex items-center justify-center relative overflow-hidden border-b border-slate-900" 
     x-data="bookingEngine()">
    
    <!-- Background accents -->
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-red-700/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-rose-600/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="max-w-4xl w-full mx-auto px-4 relative z-10">
        
        <!-- Header badge -->
        <div class="text-center mb-10 space-y-3">
            <span class="inline-block text-xs font-bold text-rose-400 bg-rose-950 border border-rose-900 px-4 py-1.5 rounded-full uppercase tracking-widest">
                Priority Appointment Engine
            </span>
            <h1 class="text-3xl sm:text-4xl font-extrabold font-heading text-white">
                Schedule Your Private Consultation
            </h1>
            <p class="text-slate-400 text-sm max-w-lg mx-auto">
                Rawalpindi Branch: Mon – Sat 10:00 AM – 8:00 PM. No long waits.
            </p>
        </div>

        <!-- Step Indicator Bar -->
        <div class="bg-slate-900/90 backdrop-blur-md rounded-2xl p-4 mb-8 border border-slate-800 flex justify-between items-center text-xs font-semibold text-slate-400">
            <div class="flex items-center gap-2" :class="step >= 1 ? 'text-rose-400 font-bold' : ''">
                <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs" :class="step >= 1 ? 'bg-red-700 text-white font-bold' : 'bg-slate-800'">1</span>
                <span class="hidden sm:inline">Procedure</span>
            </div>
            <div class="w-8 h-0.5 bg-slate-800"></div>
            <div class="flex items-center gap-2" :class="step >= 2 ? 'text-rose-400 font-bold' : ''">
                <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs" :class="step >= 2 ? 'bg-red-700 text-white font-bold' : 'bg-slate-800'">2</span>
                <span class="hidden sm:inline">Doctor</span>
            </div>
            <div class="w-8 h-0.5 bg-slate-800"></div>
            <div class="flex items-center gap-2" :class="step >= 3 ? 'text-rose-400 font-bold' : ''">
                <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs" :class="step >= 3 ? 'bg-red-700 text-white font-bold' : 'bg-slate-800'">3</span>
                <span class="hidden sm:inline">Date & Slot</span>
            </div>
            <div class="w-8 h-0.5 bg-slate-800"></div>
            <div class="flex items-center gap-2" :class="step >= 4 ? 'text-rose-400 font-bold' : ''">
                <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs" :class="step >= 4 ? 'bg-red-700 text-white font-bold' : 'bg-slate-800'">4</span>
                <span class="hidden sm:inline">Patient Info</span>
            </div>
        </div>

        <!-- Main Form Card -->
        <div class="bg-slate-900/95 backdrop-blur-xl rounded-3xl p-8 border border-slate-800 shadow-2xl">
            
            <!-- Error Banner -->
            <div x-show="errorMessage" x-cloak class="mb-6 p-4 rounded-xl bg-rose-950/80 border border-rose-800 text-rose-200 text-sm font-medium flex items-center gap-3">
                <i data-lucide="alert-circle" class="w-5 h-5 text-rose-400 flex-shrink-0"></i>
                <span x-text="errorMessage"></span>
            </div>

            <!-- STEP 1: Select Procedure / Service -->
            <div x-show="step === 1" space-y-6">
                <h3 class="text-xl font-bold font-heading text-white mb-4">Step 1: Choose Medical Service</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($categories as $cat)
                        @foreach($cat->services as $srv)
                        <div @click="selectedService = {{ $srv->id }}; selectedServiceName = '{{ $srv->title }}'; selectedCategoryName = '{{ $cat->title }}'"
                             class="p-5 rounded-2xl border transition cursor-pointer flex flex-col justify-between"
                             :class="selectedService === {{ $srv->id }} ? 'bg-red-950/80 border-red-600 ring-2 ring-red-600' : 'bg-slate-950 border-slate-800 hover:border-slate-700'">
                            <div>
                                <span class="text-[10px] uppercase tracking-wider font-semibold px-2 py-0.5 rounded bg-slate-800 text-rose-400">
                                    {{ $cat->title }}
                                </span>
                                <h4 class="text-base font-bold text-white mt-2">{{ $srv->title }}</h4>
                                <p class="text-xs text-slate-400 mt-1 line-clamp-2">{{ $srv->short_description }}</p>
                            </div>
                            <div class="mt-4 pt-3 border-t border-slate-800/80 flex justify-between items-center text-xs font-semibold">
                                <span class="text-slate-400">Duration: {{ $srv->duration_minutes }}m</span>
                                <span class="text-rose-400 font-bold">PKR {{ number_format($srv->starting_price ?? 0) }}</span>
                            </div>
                        </div>
                        @endforeach
                    @endforeach
                </div>
                <div class="mt-8 flex justify-end">
                    <button @click="if(selectedService) step = 2; else errorMessage = 'Please select a procedure to continue.'" 
                            class="bg-red-700 hover:bg-red-800 text-white font-bold px-8 py-3 rounded-xl transition flex items-center gap-2">
                        <span>Continue to Specialist</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <!-- STEP 2: Select Specialist -->
            <div x-show="step === 2" x-cloak class="space-y-6">
                <h3 class="text-xl font-bold font-heading text-white mb-4">Step 2: Choose Doctor / Specialist</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Option: Next Available Specialist -->
                    <div @click="selectedSpecialist = null; selectedSpecialistName = 'Next Available Specialist'"
                         class="p-6 rounded-2xl border transition cursor-pointer text-center flex flex-col items-center justify-center space-y-3"
                         :class="selectedSpecialist === null ? 'bg-red-950/80 border-red-600 ring-2 ring-red-600' : 'bg-slate-950 border-slate-800 hover:border-slate-700'">
                        <div class="w-16 h-16 rounded-full bg-slate-800 text-rose-400 flex items-center justify-center">
                            <i data-lucide="sparkles" class="w-8 h-8"></i>
                        </div>
                        <h4 class="font-bold text-white text-base">Next Available Specialist</h4>
                        <p class="text-xs text-slate-400">First available doctor for your chosen time slot</p>
                    </div>

                    @foreach($specialists as $doc)
                    <div @click="selectedSpecialist = {{ $doc->id }}; selectedSpecialistName = '{{ $doc->name }}'"
                         class="p-6 rounded-2xl border transition cursor-pointer text-center space-y-3"
                         :class="selectedSpecialist === {{ $doc->id }} ? 'bg-red-950/80 border-red-600 ring-2 ring-red-600' : 'bg-slate-950 border-slate-800 hover:border-slate-700'">
                        <img src="{{ asset($doc->avatar_path ?? 'images/doctors/dr-farhan.svg') }}" class="w-16 h-16 mx-auto rounded-full object-cover border-2 border-slate-700">
                        <h4 class="font-bold text-white text-base">{{ $doc->name }}</h4>
                        <p class="text-xs text-rose-400 font-medium">{{ $doc->title }}</p>
                    </div>
                    @endforeach
                </div>

                <div class="mt-8 flex justify-between">
                    <button @click="step = 1" class="bg-slate-800 hover:bg-slate-700 text-white font-medium px-6 py-3 rounded-xl transition">Back</button>
                    <button @click="step = 3; fetchSlots()" class="bg-red-700 hover:bg-red-800 text-white font-bold px-8 py-3 rounded-xl transition flex items-center gap-2">
                        <span>Select Date & Time</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <!-- STEP 3: Date & Slot Selector -->
            <div x-show="step === 3" x-cloak class="space-y-6">
                <h3 class="text-xl font-bold font-heading text-white mb-4">Step 3: Select Date & 30-Min Time Slot</h3>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
                    <div class="md:col-span-5 space-y-2">
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Date</label>
                        <input type="date" min="{{ date('Y-m-d') }}" x-model="appointmentDate" @change="fetchSlots()" 
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-white text-sm focus:ring-2 focus:ring-red-600 outline-none">
                        <p class="text-xs text-slate-400">Strictly Mon – Sat (10 AM – 8 PM). Sundays Closed.</p>
                    </div>

                    <div class="md:col-span-7 space-y-2">
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Available Time Slots</label>

                        <div x-show="loadingSlots" class="p-8 text-center text-slate-400 text-sm">
                            <span class="inline-block animate-spin mr-2">⏳</span> Checking live schedule...
                        </div>

                        <div x-show="!loadingSlots && slotReason" class="p-4 rounded-xl bg-amber-950/80 border border-amber-800 text-amber-200 text-xs leading-relaxed" x-text="slotReason"></div>

                        <div x-show="!loadingSlots && availableSlots.length > 0" class="grid grid-cols-3 gap-2 max-h-56 overflow-y-auto pr-1">
                            <template x-for="slot in availableSlots" :key="slot.value">
                                <button type="button" 
                                        @click="if(slot.is_available) selectedSlot = slot.value"
                                        :disabled="!slot.is_available"
                                        :class="selectedSlot === slot.value ? 'bg-red-700 text-white font-bold border-red-500 shadow' : (slot.is_available ? 'bg-slate-950 text-slate-200 border-slate-800 hover:border-red-600' : 'bg-slate-950 text-slate-600 border-slate-900 cursor-not-allowed line-through')"
                                        class="py-2.5 px-3 rounded-xl border text-xs font-semibold transition text-center"
                                        x-text="slot.label">
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="mt-8 flex justify-between">
                    <button @click="step = 2" class="bg-slate-800 hover:bg-slate-700 text-white font-medium px-6 py-3 rounded-xl transition">Back</button>
                    <button @click="if(selectedSlot) step = 4; else errorMessage = 'Please select an available time slot.'" 
                            class="bg-red-700 hover:bg-red-800 text-white font-bold px-8 py-3 rounded-xl transition flex items-center gap-2">
                        <span>Patient Details</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <!-- STEP 4: Patient Details -->
            <div x-show="step === 4" x-cloak class="space-y-6">
                <h3 class="text-xl font-bold font-heading text-white mb-4">Step 4: Patient Contact Details</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Full Name *</label>
                        <input type="text" x-model="patientName" placeholder="e.g. Muhammad Ali" 
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-white text-sm focus:ring-2 focus:ring-red-600 outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Phone / WhatsApp Number *</label>
                        <input type="text" x-model="patientPhone" placeholder="e.g. +92 300 1234567" 
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-white text-sm focus:ring-2 focus:ring-red-600 outline-none">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Email Address *</label>
                        <input type="email" x-model="patientEmail" placeholder="e.g. patient@example.com" 
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-white text-sm focus:ring-2 focus:ring-red-600 outline-none">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Medical History / Clinical Notes (Optional)</label>
                        <textarea x-model="patientNotes" rows="3" placeholder="Mention any specific cosmetic goals, allergies, or previous treatments..." 
                                  class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-white text-sm focus:ring-2 focus:ring-red-600 outline-none"></textarea>
                    </div>
                </div>

                <div class="mt-8 flex justify-between">
                    <button @click="step = 3" class="bg-slate-800 hover:bg-slate-700 text-white font-medium px-6 py-3 rounded-xl transition">Back</button>
                    <button @click="submitBooking()" :disabled="submitting" 
                            class="bg-gradient-to-r from-red-700 to-rose-700 hover:from-red-800 hover:to-rose-800 text-white font-bold px-8 py-3 rounded-xl transition shadow-lg flex items-center gap-2">
                        <span x-text="submitting ? 'Confirming...' : 'Confirm Priority Booking'"></span>
                        <i data-lucide="check-circle" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            <!-- STEP 5: Booking Confirmation Modal -->
            <div x-show="step === 5" x-cloak class="text-center py-6 space-y-6">
                <div class="w-20 h-20 bg-red-950/80 text-rose-400 rounded-full flex items-center justify-center mx-auto border-2 border-red-600 animate-bounce">
                    <i data-lucide="check-check" class="w-10 h-10"></i>
                </div>

                <h3 class="text-3xl font-extrabold font-heading text-white">Priority Booking Recorded!</h3>
                
                <div class="bg-slate-950 p-6 rounded-2xl border border-slate-800 max-w-md mx-auto space-y-3 text-left">
                    <div class="flex justify-between border-b border-slate-800 pb-2">
                        <span class="text-xs text-slate-400">Reference Token</span>
                        <span class="text-sm font-mono font-bold text-rose-400" x-text="confirmationData.reference_no"></span>
                    </div>
                    <div class="flex justify-between border-b border-slate-800 pb-2">
                        <span class="text-xs text-slate-400">Patient</span>
                        <span class="text-sm font-semibold text-white" x-text="confirmationData.patient_name"></span>
                    </div>
                    <div class="flex justify-between border-b border-slate-800 pb-2">
                        <span class="text-xs text-slate-400">Procedure</span>
                        <span class="text-sm font-semibold text-rose-300" x-text="selectedServiceName"></span>
                    </div>
                    <div class="flex justify-between border-b border-slate-800 pb-2">
                        <span class="text-xs text-slate-400">Doctor</span>
                        <span class="text-sm font-semibold text-white" x-text="selectedSpecialistName"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-xs text-slate-400">Date & Slot</span>
                        <span class="text-sm font-bold text-rose-300" x-text="confirmationData.date + ' at ' + confirmationData.time"></span>
                    </div>
                </div>

                <div class="pt-4 flex flex-col sm:flex-row gap-4 justify-center">
                    <a :href="whatsappUrl" target="_blank" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-8 py-4 rounded-xl transition shadow-xl flex items-center justify-center gap-3">
                        <i data-lucide="message-square" class="w-5 h-5"></i>
                        <span>Confirm Instant via WhatsApp</span>
                    </a>
                    <a href="{{ route('home') }}" class="bg-slate-800 hover:bg-slate-700 text-white font-medium px-6 py-4 rounded-xl transition">
                        Return to Homepage
                    </a>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    function bookingEngine() {
        return {
            step: 1,
            selectedService: {{ request('service_id') ?? 'null' }},
            selectedServiceName: '',
            selectedCategoryName: '',
            selectedSpecialist: {{ request('specialist_id') ?? 'null' }},
            selectedSpecialistName: 'Next Available Specialist',
            appointmentDate: '{{ date("Y-m-d", strtotime("+1 day")) }}',
            selectedSlot: '',
            patientName: '',
            patientPhone: '',
            patientEmail: '',
            patientNotes: '',
            availableSlots: [],
            slotReason: null,
            loadingSlots: false,
            submitting: false,
            errorMessage: '',
            confirmationData: {},
            whatsappUrl: '#',

            fetchSlots() {
                if(!this.appointmentDate) return;
                this.loadingSlots = true;
                this.errorMessage = '';
                this.availableSlots = [];
                this.slotReason = null;
                
                let url = `{{ route('booking.slots') }}?date=${encodeURIComponent(this.appointmentDate)}`;
                if(this.selectedSpecialist) {
                    url += `&specialist_id=${encodeURIComponent(this.selectedSpecialist)}`;
                }

                fetch(url, {
                    headers: {
                        'Accept': 'application/json'
                    }
                })
                    .then(res => res.json())
                    .then(data => {
                        this.loadingSlots = false;
                        if(data.available) {
                            this.availableSlots = data.slots;
                        } else {
                            this.slotReason = data.reason;
                        }
                    })
                    .catch(err => {
                        this.loadingSlots = false;
                        this.slotReason = 'Failed to fetch slots. Please try another date.';
                    });
            },

            submitBooking() {
                if(!this.patientName || !this.patientPhone || !this.patientEmail) {
                    this.errorMessage = 'Please complete all required contact details.';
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
                        patient_notes: this.patientNotes
                    })
                })
                .then(res => res.json())
                .then(data => {
                    this.submitting = false;
                    if(data.success) {
                        this.confirmationData = data.appointment;
                        this.whatsappUrl = data.whatsapp_url;
                        this.step = 5;
                    } else {
                        this.errorMessage = data.message || 'Error processing request.';
                    }
                })
                .catch(err => {
                    this.submitting = false;
                    this.errorMessage = 'Failed to submit appointment. Please check connection.';
                });
            }
        }
    }
</script>
@endsection
