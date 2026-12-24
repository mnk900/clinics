@extends('design_preview.layout')

@section('title', 'Design System & Reusable Components | Maxcare Clinics')

@section('content')
<div class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        <x-ui.breadcrumb :items="[['label' => 'Design Preview', 'url' => route('design-preview.homepage')], ['label' => 'Design System & Components']]" />
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div class="space-y-2">
                <x-ui.badge variant="gold">MAXCARE DESIGN SYSTEM v1.0</x-ui.badge>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">Centralized Healthcare UI Foundation</h1>
                <p class="text-sm text-[#53615D] max-w-2xl">Refined dark teal (#063833), warm ivory (#F7F5F0), champagne gold (#C6A66B), and selective clinical red (#A70000) built with Plus Jakarta Sans &amp; Inter across 18 accessible Blade components.</p>
            </div>
            <div class="flex gap-2">
                <x-ui.button :href="route('design-preview.homepage')" variant="primary" icon="layout">Preview Homepage</x-ui.button>
                <x-ui.button :href="route('design-preview.admin')" variant="secondary" icon="shield">Preview Admin Portal</x-ui.button>
            </div>
        </div>
    </div>
</div>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-16">

    <!-- 1. Brand Color Palette & Typography -->
    <section class="space-y-6">
        <h2 class="text-2xl font-bold text-[#182B28]">1. Brand Identity Tokens &amp; Typography</h2>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-4">
            @foreach([
                ['Primary Teal', '#063833', 'text-white'],
                ['Secondary Red', '#A70000', 'text-white'],
                ['Warm Ivory', '#F7F5F0', 'text-[#182B28]'],
                ['Champagne Gold', '#C6A66B', 'text-[#182B28]'],
                ['Pure White', '#FFFFFF', 'text-[#182B28]'],
                ['Dark Text', '#182B28', 'text-white'],
                ['Body Text', '#53615D', 'text-white'],
                ['Border Hairline', '#E6E9E5', 'text-[#182B28]'],
            ] as [$name, $hex, $txt])
            <div class="rounded-2xl border border-[#E6E9E5] overflow-hidden bg-white">
                <div class="h-20 flex items-end p-2.5 text-[11px] font-mono font-bold {{ $txt }}" style="background-color: {{ $hex }}">{{ $hex }}</div>
                <div class="p-2.5 text-xs font-semibold text-[#182B28]">{{ $name }}</div>
            </div>
            @endforeach
        </div>

        <x-ui.card>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="space-y-2">
                    <x-ui.badge variant="ivory">Headings — Plus Jakarta Sans</x-ui.badge>
                    <p class="mc-heading text-4xl font-extrabold text-[#182B28]">Care Comes First.</p>
                    <p class="mc-heading text-2xl font-bold text-[#182B28]">Precision Clinical Dentistry &amp; Aesthetics</p>
                    <p class="mc-heading text-lg font-semibold text-[#063833]">Trusted by Local &amp; International Patients</p>
                </div>
                <div class="space-y-2">
                    <x-ui.badge variant="ivory">Body — Inter</x-ui.badge>
                    <p class="text-base text-[#182B28] leading-relaxed">Primary readable clinical body copy (16px, #182B28) crafted for high legibility on mobile and desktop screens.</p>
                    <p class="text-sm text-[#53615D] leading-relaxed">Secondary explanatory clinical text (14px, #53615D) maintaining 6.4:1 contrast on white surfaces (exceeding WCAG AA).</p>
                </div>
            </div>
        </x-ui.card>
    </section>

    <!-- 2. Buttons & Badges -->
    <section class="space-y-6">
        <h2 class="text-2xl font-bold text-[#182B28]">2. Buttons &amp; Badges</h2>
        <x-ui.card>
            <div class="space-y-6">
                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.button variant="primary" icon="calendar">Primary Action (Dark Teal)</x-ui.button>
                    <x-ui.button variant="secondary" icon="arrow-right">Secondary Action</x-ui.button>
                    <x-ui.button variant="danger" icon="alert-triangle">Important / Destructive (Red)</x-ui.button>
                    <x-ui.button variant="whatsapp" icon="message-circle">WhatsApp Consultation</x-ui.button>
                    <x-ui.button variant="ghost">Ghost Action</x-ui.button>
                    <x-ui.button variant="primary" :disabled="true">Disabled State</x-ui.button>
                </div>
                <div class="flex flex-wrap items-center gap-2 pt-4 border-t border-[#E6E9E5]">
                    <x-ui.badge variant="teal">Primary Teal Badge</x-ui.badge>
                    <x-ui.badge variant="gold">Champagne Gold Accent</x-ui.badge>
                    <x-ui.badge variant="red">Urgent / Alert</x-ui.badge>
                    <x-ui.badge variant="success">Verified / Confirmed</x-ui.badge>
                    <x-ui.badge variant="ivory">Warm Ivory Tag</x-ui.badge>
                    <x-ui.badge variant="neutral">Neutral Meta</x-ui.badge>
                </div>
            </div>
        </x-ui.card>
    </section>

    <!-- 3. Search Box & Form Controls -->
    <section class="space-y-6">
        <h2 class="text-2xl font-bold text-[#182B28]">3. Search Interfaces &amp; Form Controls</h2>
        <x-ui.search-box action="{{ route('services.index') }}" label="Search Clinical Treatments & Specialists" placeholder="Try 'Dental Implants', 'Veneers', or 'Dr. Murtaza'..." resetUrl="{{ route('design-preview.system') }}">
            <x-slot:filters>
                <div class="sm:w-44 space-y-1.5">
                    <label for="demo-dept" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">Department</label>
                    <select id="demo-dept" name="category" class="mc-control">
                        <option value="">All Departments</option>
                        <option value="dental-care">Dental Care</option>
                        <option value="aesthetics-dermatology">Aesthetics</option>
                        <option value="hair-restoration">Hair Restoration</option>
                    </select>
                </div>
            </x-slot:filters>
        </x-ui.search-box>

        <x-ui.card>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <x-ui.input name="demo_name" label="Patient Full Name" placeholder="e.g. Ayesha Rehman" :required="true" hint="Matches canonical MRN identity." />
                <x-ui.input name="demo_phone" label="Validation Error Example" value="123" error="Please enter a valid mobile number with country code." />
                <x-ui.select name="demo_currency" label="Quotation Currency" :disabled="true">
                    <option>Disabled Select Control</option>
                </x-ui.select>
            </div>
        </x-ui.card>
    </section>

    <!-- 4. Interactive Modal, Dropdown, Tabs & Toast Notifications -->
    <section class="space-y-6">
        <h2 class="text-2xl font-bold text-[#182B28]">4. Interactive Overlays, Tabs &amp; Notifications</h2>
        <x-ui.card>
            <div class="flex flex-wrap items-center gap-3 pb-6 border-b border-[#E6E9E5]">
                <x-ui.button variant="primary" icon="maximize-2" x-data @click="$dispatch('open-modal', 'demo-modal')">Open Accessible Modal</x-ui.button>
                <x-ui.button variant="secondary" icon="bell" x-data @click="$dispatch('toast', { type: 'success', title: 'Appointment Confirmed', message: 'Patient MRN-2026-A81K notified via WhatsApp & Email.' })">Trigger Success Toast</x-ui.button>
                <x-ui.button variant="danger" icon="alert-circle" x-data @click="$dispatch('toast', { type: 'error', title: 'Slot Conflict', message: 'Selected time was reserved moments ago.' })">Trigger Error Toast</x-ui.button>

                <x-ui.dropdown align="left">
                    <x-slot:trigger>
                        <x-ui.button variant="secondary" icon="chevron-down">Actions Dropdown</x-ui.button>
                    </x-slot:trigger>
                    <a href="{{ route('booking.index') }}" class="block px-4 py-2 hover:bg-[#F7F5F0]">New Priority Booking</a>
                    <a href="{{ route('international.enquire') }}" class="block px-4 py-2 hover:bg-[#F7F5F0]">International Quotation</a>
                    <a href="{{ route('camps.index') }}" class="block px-4 py-2 hover:bg-[#F7F5F0]">Camp Registration</a>
                </x-ui.dropdown>
            </div>

            <div class="pt-6">
                <x-ui.tabs :tabs="['overview' => 'Clinical Overview', 'prep' => 'Preparation', 'aftercare' => 'Post-Op Care']" default="overview">
                    <div x-show="activeTab === 'overview'" class="text-sm text-[#53615D]">Calm, clean tabbed navigation keeps individual treatment pages uncluttered while organizing deep clinical education cleanly.</div>
                    <div x-show="activeTab === 'prep'" x-cloak class="text-sm text-[#53615D]">Patients review pre-procedure fasting, imaging (OPG/CBCT), and medication guidance before arrival.</div>
                    <div x-show="activeTab === 'aftercare'" x-cloak class="text-sm text-[#53615D]">Structured post-procedure recovery timeline and direct WhatsApp clinician support.</div>
                </x-ui.tabs>
            </div>
        </x-ui.card>

        <x-ui.modal name="demo-modal" title="Confirm Clinical Action">
            <p>This modal supports Escape-key dismissal, backdrop click-away, ARIA <code>role="dialog"</code>, and crisp hairline borders without distracting animations.</p>
            <x-slot:footer>
                <x-ui.button variant="secondary" size="sm" x-data @click="$dispatch('close-modal', 'demo-modal')">Cancel</x-ui.button>
                <x-ui.button variant="primary" size="sm" x-data @click="$dispatch('close-modal', 'demo-modal'); $dispatch('toast', { title: 'Saved', message: 'Modal confirmation recorded.' })">Confirm</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </section>

    <!-- 5. Table, Pagination, Alerts, Loading, Empty & Error States -->
    <section class="space-y-6">
        <h2 class="text-2xl font-bold text-[#182B28]">5. Data Tables, Alerts &amp; System States</h2>

        <x-ui.table :headers="['Treatment', 'Department', 'Duration', 'Estimate', 'Status']">
            @foreach($sampleServices as $srv)
            <tr class="hover:bg-[#F7F5F0]/60 transition">
                <td class="py-3.5 px-5 font-semibold text-[#182B28]">{{ $srv->title }}</td>
                <td class="py-3.5 px-5">{{ $srv->category?->title }}</td>
                <td class="py-3.5 px-5">{{ $srv->duration_minutes }} mins</td>
                <td class="py-3.5 px-5 font-semibold text-[#063833]">{{ $srv->formattedPrice() }}</td>
                <td class="py-3.5 px-5"><x-ui.badge variant="success">Verified</x-ui.badge></td>
            </tr>
            @endforeach
            <x-slot:footer>
                <x-ui.pagination :current="1" :last="3" :total="24" />
            </x-slot:footer>
        </x-ui.table>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <x-ui.alert variant="info" title="Clinic Hours Synchronized" :dismissible="true">Saturday – Thursday: 10:00 AM – 10:00 PM (Friday Closed).</x-ui.alert>
            <x-ui.alert variant="success" title="Booking Confirmed">Reference MCC-20261224-A7K2 confirmed with calendar invite.</x-ui.alert>
            <x-ui.alert variant="warning" title="Verification Required">Before &amp; After cases require patient consent before publishing.</x-ui.alert>
            <x-ui.alert variant="error" title="Double-Booking Prevented">Selected 11:00 AM slot overlaps an existing 60-minute procedure.</x-ui.alert>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="space-y-4">
                <x-ui.spinner label="Fetching live doctor slots..." />
                <x-ui.spinner :skeleton="true" />
            </div>
            <x-ui.empty-state title="No Blocked Slots Scheduled" description="All clinic chairs are currently open according to standard operating hours.">
                <x-ui.button variant="secondary" size="sm" icon="plus">Add Leave Lockout</x-ui.button>
            </x-ui.empty-state>
            <x-ui.error-state title="Schedule Sync Interrupted" description="Could not reach slot availability service. Please try again." retryUrl="{{ route('design-preview.system') }}" />
        </div>
    </section>

    <!-- 6. Standardized Image Proportions -->
    <section class="space-y-6">
        <h2 class="text-2xl font-bold text-[#182B28]">6. Standardized Responsive Image Presets (Zero CLS)</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <x-ui.card padding="p-4">
                <x-ui.image :src="$sampleServices->first()?->image_path" alt="Service Card 16:10 Preset" preset="service_card" />
                <p class="text-xs font-semibold text-[#182B28] mt-3">Service Card (`16:10` — 800×500, lazy)</p>
            </x-ui.card>
            <x-ui.card padding="p-4">
                <x-ui.image :src="$sampleSpecialists->first()?->avatar_path" alt="Doctor Portrait 4:5 Preset" preset="doctor" objectPosition="object-top" />
                <p class="text-xs font-semibold text-[#182B28] mt-3">Doctor Profile (`4:5` — 600×750, lazy)</p>
            </x-ui.card>
            <x-ui.card padding="p-4">
                <x-ui.image src="images/cases/smile-after.svg" alt="Transformation 4:3 Preset" preset="transformation" />
                <p class="text-xs font-semibold text-[#182B28] mt-3">Transformation (`4:3` — 800×600, lazy)</p>
            </x-ui.card>
        </div>
    </section>

</main>
@endsection
