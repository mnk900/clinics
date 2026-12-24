@extends('layouts.admin')

@section('title', 'Medical & Dental Camp Management')

@section('content')
<div class="space-y-6">
    <!-- Quick Module Links -->
    <div class="flex flex-wrap justify-between items-center gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-[#182B28]">Medical &amp; Dental Camps</h1>
            <p class="text-xs text-[#53615D]">Create city outreach camps, generate QR registration posters, manage visitors, and track camp analytics.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-ui.button :href="route('admin.camps.visitors')" variant="secondary" size="sm" icon="users">Camp Visitors</x-ui.button>
            <x-ui.button :href="route('admin.camps.analytics')" variant="secondary" size="sm" icon="bar-chart-3">Camp Analytics</x-ui.button>
            <x-ui.button :href="route('scanner.index')" variant="primary" size="sm" icon="qr-code">Open QR Scanner</x-ui.button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        @can('camps.manage')
        <x-ui.card class="lg:col-span-5 space-y-4" padding="p-6">
            <h2 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-3">Create Medical / Dental Camp (Module A)</h2>
            <form action="{{ route('admin.camps.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                @csrf
                <x-ui.input name="title" label="Camp Title" required placeholder="e.g. Rawalpindi Community Dental Camp" />
                <div class="grid grid-cols-2 gap-2">
                    <x-ui.select name="camp_type" label="Camp Category" required :options="[
                        'dental' => 'Dental Camp',
                        'medical' => 'Medical Camp',
                        'aesthetic' => 'Aesthetic Camp',
                        'combined' => 'Combined Medical & Dental',
                    ]" />
                    <x-ui.select name="status" label="Publication Status" required :options="\App\Models\Camp::STATUSES" selected="published" />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-ui.input name="city" label="City" value="Rawalpindi" required />
                    <x-ui.input name="venue_name" label="Venue" required placeholder="Venue Name" />
                </div>
                <x-ui.input name="venue_address" label="Full Address" required placeholder="Street, Sector, Landmark" />
                <x-ui.input type="url" name="google_maps_url" label="Google Maps Location URL" placeholder="https://maps.google.com/..." />
                <div class="grid grid-cols-2 gap-2">
                    <x-ui.input type="date" name="start_date" label="Start Date" required />
                    <x-ui.input type="date" name="end_date" label="End Date" required />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-ui.input type="time" name="start_time" label="Daily Open" value="10:00" required />
                    <x-ui.input type="time" name="end_time" label="Daily Close" value="16:00" required />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-ui.input type="datetime-local" name="registration_starts_at" label="Registration Opens (Optional)" />
                    <x-ui.input type="datetime-local" name="registration_ends_at" label="Registration Closes (Optional)" />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-ui.input type="number" name="max_capacity" label="Registration Capacity" placeholder="e.g. 200" />
                    <x-ui.input name="campaign_tracking_code" label="Campaign Tracking Code" placeholder="e.g. RWP-WINTER-26" />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-[#182B28] mb-1">Participating Specialties</label>
                        <select name="participating_specialty_ids[]" multiple size="3" class="mc-control text-xs">
                            @foreach($specialties as $sp) <option value="{{ $sp->id }}">{{ $sp->title }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-[#182B28] mb-1">Participating Doctors</label>
                        <select name="participating_doctor_ids[]" multiple size="3" class="mc-control text-xs">
                            @foreach($doctors as $doc) <option value="{{ $doc->id }}">{{ $doc->name }}</option> @endforeach
                        </select>
                    </div>
                </div>
                <x-ui.input name="contact_details" label="Camp Contact Details" placeholder="+92 300 0559132" />
                <x-ui.textarea name="description" label="Camp Description" :rows="2" />
                <x-ui.textarea name="visitor_instructions" label="Instructions for Visitors" :rows="2" placeholder="Bring CNIC / previous dental X-rays if available..." />
                <div class="grid grid-cols-2 gap-2 items-center">
                    <div>
                        <label class="block font-semibold text-[#182B28] mb-1">Camp Banner (JPG/PNG/WEBP)</label>
                        <input type="file" name="banner_image" accept=".jpg,.jpeg,.png,.webp" class="mc-control text-xs">
                    </div>
                    <x-ui.input type="number" name="retention_days" label="Data Retention (Days)" value="2555" />
                </div>
                <label class="flex items-center gap-2 font-semibold text-[#182B28]">
                    <input type="checkbox" name="slots_enabled" value="1" class="rounded text-[#063833]"> Enable preferred arrival time slots on public form
                </label>
                <x-ui.button type="submit" variant="primary" size="md" class="w-full" icon="plus">Launch Camp &amp; Generate QR</x-ui.button>
            </form>
        </x-ui.card>
        @endcan

        <div class="lg:col-span-7 space-y-4">
            @forelse($camps as $camp)
            <x-ui.card padding="p-6" class="space-y-4">
                <div class="flex flex-col sm:flex-row justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-bold text-[#063833]">{{ $camp->code }}</span>
                            <x-ui.badge variant="gold">{{ $camp->statusLabel() }}</x-ui.badge>
                            @if($camp->campaign_tracking_code)
                                <x-ui.badge variant="ivory">{{ $camp->campaign_tracking_code }}</x-ui.badge>
                            @endif
                        </div>
                        <h2 class="text-base font-bold text-[#182B28]">{{ $camp->title }}</h2>
                        <p class="text-xs text-[#53615D]">{{ $camp->start_date->format('M d, Y') }} – {{ $camp->end_date->format('M d, Y') }} &bull; {{ $camp->venue_name }} ({{ $camp->city }})</p>
                        <div class="text-xs font-semibold text-[#182B28] pt-1 flex flex-wrap gap-3">
                            <span>Total: {{ $camp->registrations_count }}{{ $camp->max_capacity ? '/' . $camp->max_capacity : '' }}</span>
                            <span class="text-[#063833]">QR: {{ $camp->qr_count }}</span>
                            <span class="text-[#8B6E36]">Walk-In: {{ $camp->walkin_count }}</span>
                            <span class="text-[#166534]">Checked In: {{ $camp->checked_in_count }}</span>
                        </div>
                    </div>
                    <div class="flex sm:flex-col justify-end gap-2 shrink-0">
                        <x-ui.button :href="route('admin.camps.show', $camp)" variant="primary" size="sm">Manage &amp; QR Poster</x-ui.button>
                        <x-ui.button :href="route('admin.camps.poster', $camp)" variant="secondary" size="sm" icon="file-text">Poster PDF</x-ui.button>
                    </div>
                </div>
            </x-ui.card>
            @empty
            <x-ui.empty-state icon="tent" title="No Medical Camps Configured" description="Create your first outreach camp on the left to automatically generate its QR code and printable poster." />
            @endforelse
        </div>
    </div>
</div>
@endsection
