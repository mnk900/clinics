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
    $procSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'MedicalProcedure',
        'name' => $service->title,
        'description' => $service->short_description,
        'url' => $service->canonical_url ?: url()->current(),
        'provider' => ['@type' => 'MedicalClinic', 'name' => 'Maxcare Clinics', 'url' => url('/')],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($procSchema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
    <x-treatment-template
        :service="$service"
        :category="$category"
        :specialists="$specialists"
        :relatedServices="$relatedServices"
        :clinicHoursSummary="$clinicHoursSummary ?? []"
    />
@endsection
