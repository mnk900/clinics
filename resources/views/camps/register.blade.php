@extends('layouts.app')

@section('title', 'Register: ' . $camp->title . ' | Maxcare Clinics')

@section('content')
<section class="py-14 bg-[#F7F5F0] min-h-[80vh]">
    <div class="max-w-lg mx-auto px-4">
        <x-ui.card padding="p-6 sm:p-8" class="space-y-6">
            <div class="space-y-2 text-center">
                <x-ui.badge variant="teal">Instant QR Registration</x-ui.badge>
                <h1 class="text-2xl font-extrabold text-[#182B28]">{{ $camp->title }}</h1>
                <p class="text-xs text-[#53615D]">{{ $camp->start_date->format('M d, Y') }} &bull; {{ $camp->venue_name }}</p>
            </div>

            @if($errors->any())
                <x-ui.alert variant="danger">{{ $errors->first() }}</x-ui.alert>
            @endif

            <form action="{{ route('camps.register.store', $camp->slug) }}" method="POST" class="space-y-4">
                @csrf
                <input type="text" name="website_hp" class="hidden" tabindex="-1" autocomplete="off">
                <input type="hidden" name="via_qr" value="{{ request()->boolean('qr') ? 1 : 0 }}">

                <x-ui.input id="camp-name" name="full_name" label="Full Name" :value="old('full_name')" required />
                <x-ui.input id="camp-phone" name="phone" type="tel" label="Mobile / WhatsApp Number" :value="old('phone')" required placeholder="+92 300 1234567" />
                <x-ui.input id="camp-email" name="email" type="email" label="Email (Optional — for pass copy)" :value="old('email')" />

                <div class="grid grid-cols-2 gap-3">
                    <x-ui.select id="camp-gender" name="gender" label="Gender" placeholder="Select" :options="['male' => 'Male', 'female' => 'Female', 'other' => 'Other']" />
                    <x-ui.input id="camp-city" name="city" label="City" :value="old('city', $camp->city)" />
                </div>

                <label class="flex items-start gap-2.5 text-xs text-[#53615D] cursor-pointer pt-1">
                    <input type="checkbox" name="consent_accepted" value="1" required class="mt-0.5 rounded border-[#CDD4CE] text-[#063833]">
                    <span>I consent to camp screening registration under Maxcare Clinics' <a href="{{ route('legal.privacy') }}" class="text-[#063833] font-semibold underline">Privacy Policy</a>.</span>
                </label>

                <x-ui.button type="submit" variant="primary" size="lg" class="w-full" icon="qr-code">Generate My QR Check-In Pass</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</section>
@endsection
