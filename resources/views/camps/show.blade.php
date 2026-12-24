@extends('layouts.app')

@section('title', $camp->title . ' | Maxcare Medical Camps')

@section('content')
<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14">
    <div class="max-w-4xl mx-auto px-4 space-y-4">
        <x-ui.breadcrumb :items="[
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Medical Camps', 'url' => route('camps.index')],
            ['label' => $camp->title],
        ]" />
        <x-ui.badge variant="teal">{{ $camp->code }} &bull; {{ strtoupper($camp->camp_type) }} CAMP</x-ui.badge>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">{{ $camp->title }}</h1>
        <p class="text-sm text-[#53615D]">{{ $camp->venue_name }} — {{ $camp->venue_address }}</p>
    </div>
</section>

<section class="py-14 bg-white">
    <div class="max-w-4xl mx-auto px-4">
        <x-ui.card padding="p-6 sm:p-8" class="space-y-6">
            <p class="text-[#53615D] text-sm sm:text-base leading-relaxed">{{ $camp->description }}</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-[#F7F5F0] p-5 rounded-2xl border border-[#E6E9E5] text-xs">
                <div><strong class="block text-[#8B6E36] uppercase mb-1">Dates</strong><span class="font-bold text-[#182B28]">{{ $camp->start_date->format('M d, Y') }} – {{ $camp->end_date->format('M d, Y') }}</span></div>
                <div><strong class="block text-[#8B6E36] uppercase mb-1">Timing</strong><span class="font-bold text-[#182B28]">{{ date('g:i A', strtotime($camp->start_time)) }} – {{ date('g:i A', strtotime($camp->end_time)) }}</span></div>
                <div><strong class="block text-[#8B6E36] uppercase mb-1">Registrations</strong><span class="font-bold text-[#182B28]">{{ $camp->registrations_count }}{{ $camp->max_capacity ? ' / ' . $camp->max_capacity : '' }}</span></div>
            </div>
            <x-ui.button :href="route('camps.register', $camp->slug)" variant="primary" size="lg" icon="qr-code">
                Register Now &amp; Get Personal QR Pass
            </x-ui.button>
        </x-ui.card>
    </div>
</section>
@endsection
