@extends('layouts.app')

@section('title', $page->meta_title ?: ($page->title . ' | Maxcare Clinics'))
@section('meta_description', $page->meta_description ?: ($page->title . ' — Maxcare Clinics Rawalpindi'))
@section('canonical_url', $page->canonical_url ?: url()->current())
@section('og_title', $page->og_title ?: ($page->meta_title ?: $page->title))
@section('og_description', $page->og_description ?: ($page->meta_description ?: ($page->title . ' — Maxcare Clinics Rawalpindi')))
@if($page->og_image_path)
    @section('og_image', asset($page->og_image_path))
@endif

@section('content')
<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-3">
        <x-ui.breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => $page->title]]" />
        <x-ui.badge variant="gold">Policy Version {{ $page->version }}</x-ui.badge>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">{{ $page->title }}</h1>
        <p class="text-xs text-[#53615D]">Last updated: {{ $page->updated_at?->format('F d, Y') }}</p>
    </div>
</section>

<section class="py-16 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <article class="bg-white rounded-2xl p-6 sm:p-10 border border-[#E6E9E5] space-y-4 text-[#53615D] text-sm leading-relaxed [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-[#182B28] [&_h2]:mt-6 [&_h2]:mb-2 [&_ul]:list-disc [&_ul]:pl-6 [&_ul]:space-y-1.5 [&_a]:text-[#063833] [&_a]:font-semibold [&_a]:underline">
            {!! $page->body_html !!}
        </article>

        @if($page->slug === 'privacy-policy')
        <div class="mt-8 bg-[#F7F5F0] border border-[#E6E9E5] rounded-2xl p-6 sm:p-8 space-y-3 text-xs text-[#53615D] leading-relaxed">
            <h2 class="text-base font-bold text-[#182B28]">AI Restriction &amp; Clinical Image Protection Commitment</h2>
            <p>MAXCARE CLINICS strictly prohibits using patient personal information, clinical notes, or uploaded medical documents and images (including X-rays, CBCT scans, and clinical photographs) for artificial intelligence (AI) model training, advertising, or portfolio demonstrations. Any before-and-after clinical photograph published in our public gallery requires separate, explicit written patient consent, which may be withdrawn at any time.</p>
            <p>Patients may request access to their record, an authorized data export, marketing consent withdrawal, or privacy erasure/anonymization subject to applicable medical record retention laws by contacting our clinic data protection desk.</p>
        </div>
        @endif
    </div>
</section>
@endsection
