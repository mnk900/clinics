@extends('layouts.app')

@section('title', $service->title . ' | Maxcare Clinics')

@section('content')
<div class="bg-slate-950 text-white py-16 border-b border-slate-900">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        <div class="flex items-center gap-2 text-xs text-rose-400 font-semibold">
            <a href="{{ route('services.index') }}" class="hover:underline">Specializations</a>
            <span>&rarr;</span>
            <a href="{{ route('services.category', $category->slug) }}" class="hover:underline">{{ $category->title }}</a>
        </div>
        <h1 class="text-4xl sm:text-5xl font-extrabold font-heading text-white">{{ $service->title }}</h1>
        <p class="text-slate-300 text-lg max-w-3xl leading-relaxed">{{ $service->short_description }}</p>
    </div>
</div>

<div class="py-20 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">
            
            <div class="lg:col-span-8 space-y-8">
                <div class="bg-white rounded-3xl overflow-hidden border border-slate-100 shadow-sm">
                    @if($service->image_path)
                    <div class="h-64 sm:h-80 w-full bg-slate-900 overflow-hidden relative">
                        <img src="{{ asset($service->image_path) }}" alt="{{ $service->title }}" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/60 to-transparent"></div>
                    </div>
                    @endif

                    <div class="p-8 space-y-6">
                        <h2 class="text-2xl font-bold font-heading text-slate-900">Clinical Overview & Procedure Details</h2>
                        <div class="prose prose-slate text-slate-700 leading-relaxed text-base space-y-4">
                            <p>{{ $service->full_details }}</p>
                        </div>

                        @if($service->benefits_json)
                        <div class="pt-6 border-t border-slate-100 space-y-4">
                            <h3 class="text-lg font-bold font-heading text-slate-900">Key Clinical Benefits</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                @foreach($service->benefits_json as $benefit)
                                <div class="flex items-center gap-3 bg-rose-50/60 p-3 rounded-xl border border-rose-100 text-slate-800 text-sm font-semibold">
                                    <span class="w-6 h-6 rounded-full bg-red-700 text-white flex items-center justify-center text-xs">✓</span>
                                    <span>{{ $benefit }}</span>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Related Services -->
                @if($relatedServices->count() > 0)
                <div class="space-y-4">
                    <h3 class="text-2xl font-bold font-heading text-slate-900">Related {{ $category->title }} Procedures</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        @foreach($relatedServices as $rel)
                        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
                            <h4 class="font-bold text-slate-900 text-base mb-1">
                                <a href="{{ route('services.show', [$category->slug, $rel->slug]) }}" class="hover:text-red-700">{{ $rel->title }}</a>
                            </h4>
                            <p class="text-xs text-slate-500 line-clamp-2">{{ $rel->short_description }}</p>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            <!-- Sidebar booking card -->
            <div class="lg:col-span-4">
                <div class="bg-white rounded-3xl p-8 border border-slate-200 shadow-xl space-y-6 sticky top-28">
                    <div class="border-b border-slate-100 pb-4">
                        <span class="text-xs text-slate-400 uppercase font-semibold">Starting Consultation Fee</span>
                        <div class="text-3xl font-extrabold font-heading text-slate-900 mt-1">PKR {{ number_format($service->starting_price ?? 0) }}</div>
                        <span class="text-xs text-red-700 font-semibold flex items-center gap-1 mt-1">
                            <i data-lucide="clock" class="w-3.5 h-3.5"></i> Estimated duration: {{ $service->duration_minutes }} minutes
                        </span>
                    </div>

                    <a href="{{ route('booking.index') }}?service_id={{ $service->id }}" class="w-full bg-gradient-to-r from-red-700 to-rose-700 hover:from-red-800 hover:to-rose-800 text-white font-bold py-4 rounded-xl shadow-lg transition text-center block">
                        Book Priority Appointment
                    </a>

                    <div class="text-xs text-slate-500 space-y-2 pt-2 border-t border-slate-100">
                        <div class="flex items-center gap-2">
                            <i data-lucide="check" class="w-4 h-4 text-red-600"></i>
                            <span>No waiting queue at Rawalpindi branch</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i data-lucide="check" class="w-4 h-4 text-red-600"></i>
                            <span>Mon – Sat: 10:00 AM – 8:00 PM</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i data-lucide="check" class="w-4 h-4 text-red-600"></i>
                            <span>Direct WhatsApp instant confirmation</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
