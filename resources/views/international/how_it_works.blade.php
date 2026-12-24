@extends('layouts.app')

@section('title', 'How MAXCARE INTERNATIONAL Works | 10-Step Patient Journey')
@section('meta_description', 'Understand every step of the MAXCARE INTERNATIONAL clinical journey — from encrypted enquiry and records review to travel planning, in-person assessment, and follow-up.')

@section('content')
<x-international.subnav />

<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        <x-ui.breadcrumb :items="[
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'MAXCARE INTERNATIONAL', 'url' => route('international.index')],
            ['label' => 'How It Works'],
        ]" />
        <x-ui.badge variant="teal">Clinical &amp; Travel Governance</x-ui.badge>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">How MAXCARE INTERNATIONAL Works</h1>
        <p class="text-sm sm:text-base text-[#53615D] max-w-2xl leading-relaxed">
            A clear, 10-step clinical pathway ensuring every overseas patient receives authorized specialist review, encrypted medical record handling, and transparent planning before flying to Pakistan.
        </p>
    </div>
</section>

<section class="py-16 bg-white">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        <ol class="space-y-4">
            @foreach($steps as $num => $step)
            <li class="bg-[#F7F5F0] border border-[#E6E9E5] rounded-2xl p-6 flex items-start gap-5">
                <div class="w-10 h-10 rounded-full bg-[#063833] text-[#C6A66B] font-extrabold text-sm flex items-center justify-center shrink-0">
                    {{ $num }}
                </div>
                <div class="space-y-1">
                    <h2 class="text-base sm:text-lg font-bold text-[#182B28]">Step {{ $num }}: {{ $step['title'] }}</h2>
                    <p class="text-xs sm:text-sm text-[#53615D] leading-relaxed">{{ $step['desc'] }}</p>
                </div>
            </li>
            @endforeach
        </ol>

        <x-ui.alert variant="info" title="Important Clinical Governance Notice">
            Preliminary estimates and remote consultations are prepared to assist with planning only. Final diagnosis, clinical suitability, and confirmed treatment plans are determined strictly following an in-person assessment at MAXCARE Clinics Rawalpindi.
        </x-ui.alert>

        <div class="flex flex-wrap gap-3">
            <x-ui.button :href="route('international.enquire')" variant="primary" size="lg" icon="file-text">Step 1: Submit International Enquiry</x-ui.button>
            <x-ui.button :href="route('international.consultation')" variant="secondary" size="lg" icon="video">Book Remote Consultation</x-ui.button>
        </div>
    </div>
</section>
@endsection
