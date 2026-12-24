@extends('layouts.app')

@section('title', $service->meta_title ?: ($service->title . ' | ' . $category->title . ' | Maxcare Clinics'))
@section('meta_description', $service->meta_description ?: ($service->short_description ?: ($service->title . ' at Maxcare Clinics Rawalpindi.')))
@section('canonical_url', $service->canonical_url ?: route('services.show', [$category->slug, $service->slug]))
@section('og_title', $service->og_title ?: ($service->meta_title ?: ($service->title . ' | Maxcare Clinics')))
@section('og_description', $service->og_description ?: ($service->meta_description ?: ($service->short_description ?: ($service->title . ' at Maxcare Clinics Rawalpindi.'))))
@if($service->og_image_path || $service->image_path)
    @section('og_image', asset($service->og_image_path ?: $service->image_path))
@endif

@push('structured_data')
@php
    $treatmentGraph = \App\Services\StructuredDataService::treatmentNodes($service, $category);
    if ($service->relationLoaded('faqs') && $service->faqs->isNotEmpty()) {
        $faqNode = \App\Services\StructuredDataService::faqPageNode($service->faqs, $service->canonical_url ?: route('services.show', [$category->slug, $service->slug]));
        if ($faqNode) {
            $treatmentGraph[] = $faqNode;
        }
    }
@endphp
<script type="application/ld+json">{!! \App\Services\StructuredDataService::encodeGraph($treatmentGraph) !!}</script>
@endpush

@section('content')
    <div data-mc-treatment-slug="{{ $service->slug }}" data-mc-specialty-slug="{{ $category->slug }}">
        <x-treatment-template
            :service="$service"
            :category="$category"
            :specialists="$specialists"
            :relatedServices="$relatedServices"
            :clinicHoursSummary="$clinicHoursSummary ?? []"
        />
    </div>
@endsection
