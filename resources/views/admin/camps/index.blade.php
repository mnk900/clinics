@extends('layouts.admin')

@section('title', 'Medical & Dental Camp Management')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    @can('camps.manage')
    <x-ui.card class="lg:col-span-4 space-y-4" padding="p-6">
        <h1 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-3">Create Medical / Dental Camp</h1>
        <form action="{{ route('admin.camps.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <input type="text" name="title" required placeholder="Camp Title *" class="mc-control text-xs">
            <div class="grid grid-cols-2 gap-2">
                <select name="camp_type" class="mc-control text-xs">
                    <option value="dental">Dental Camp</option>
                    <option value="medical">Medical Camp</option>
                    <option value="aesthetic">Aesthetic</option>
                    <option value="combined">Combined</option>
                </select>
                <select name="status" class="mc-control text-xs">
                    <option value="registration_open">Registration Open</option>
                    <option value="active">Active Now</option>
                    <option value="draft">Draft</option>
                </select>
            </div>
            <input type="text" name="partner_organization" placeholder="Partner Organization (Optional)" class="mc-control text-xs">
            <input type="text" name="venue_name" required placeholder="Venue Name *" class="mc-control text-xs">
            <input type="text" name="venue_address" required placeholder="Venue Address *" class="mc-control text-xs">
            <input type="text" name="city" value="Rawalpindi" required class="mc-control text-xs">
            <div class="grid grid-cols-2 gap-2">
                <input type="date" name="start_date" required class="mc-control text-xs">
                <input type="date" name="end_date" required class="mc-control text-xs">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <input type="time" name="start_time" value="10:00" required class="mc-control text-xs">
                <input type="time" name="end_time" value="16:00" required class="mc-control text-xs">
            </div>
            <input type="number" name="max_capacity" placeholder="Max Capacity (e.g. 200)" class="mc-control text-xs">
            <textarea name="description" rows="2" placeholder="Camp description..." class="mc-control text-xs"></textarea>
            <x-ui.button type="submit" variant="primary" size="md" class="w-full" icon="plus">Launch Camp</x-ui.button>
        </form>
    </x-ui.card>
    @endcan

    <div class="lg:col-span-8 space-y-4">
        @forelse($camps as $camp)
        <x-ui.card padding="p-6" class="flex flex-col sm:flex-row justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2">
                    <span class="font-mono text-xs font-bold text-[#063833]">{{ $camp->code }}</span>
                    <x-ui.badge variant="gold">{{ strtoupper(str_replace('_', ' ', $camp->status)) }}</x-ui.badge>
                </div>
                <h2 class="font-bold text-[#182B28]">{{ $camp->title }}</h2>
                <p class="text-xs text-[#53615D]">{{ $camp->start_date->format('M d, Y') }} &bull; {{ $camp->venue_name }} ({{ $camp->city }})</p>
                <div class="text-xs font-semibold text-[#182B28] pt-1">
                    Registered: {{ $camp->registrations_count }} &bull; Checked In: {{ $camp->checked_in_count }} &bull; Clinic Referrals: {{ $camp->referred_count }}
                </div>
            </div>
            <div class="flex sm:flex-col justify-end gap-2 shrink-0">
                <x-ui.button :href="route('admin.camps.show', $camp)" variant="primary" size="sm">Manage Camp</x-ui.button>
                <x-ui.button :href="route('camps.register', $camp->slug)" target="_blank" variant="secondary" size="sm" icon="qr-code">Public QR Link</x-ui.button>
            </div>
        </x-ui.card>
        @empty
        <x-ui.empty-state icon="tent" title="No Medical Camps Configured" description="Create a dental or medical outreach camp to generate instant QR registration passes." />
        @endforelse
    </div>
</div>
@endsection
