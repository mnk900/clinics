@extends('layouts.app')

@section('title', $category->title . ' | Maxcare Clinics')

@section('content')
<div class="bg-slate-950 text-white py-16 border-b border-slate-900">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-4">
        <span class="text-xs font-bold text-rose-400 bg-rose-950 px-4 py-1.5 rounded-full border border-rose-900">
            Specialty Category
        </span>
        <h1 class="text-4xl font-extrabold font-heading text-white">{{ $category->title }}</h1>
        <p class="text-slate-400 text-base max-w-2xl mx-auto">{{ $category->description }}</p>
    </div>
</div>

<div class="py-20 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @foreach($category->services as $service)
            <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm flex flex-col justify-between hover:shadow-xl transition">
                <div>
                    <h3 class="text-xl font-bold font-heading text-slate-900 mb-2">
                        <a href="{{ route('services.show', [$category->slug, $service->slug]) }}" class="hover:text-red-700">
                            {{ $service->title }}
                        </a>
                    </h3>
                    <p class="text-slate-600 text-sm leading-relaxed mb-6">
                        {{ $service->short_description }}
                    </p>

                    @if($service->benefits_json)
                    <div class="space-y-2 mb-6">
                        @foreach($service->benefits_json as $benefit)
                            <div class="flex items-center gap-2 text-xs text-slate-700 font-medium">
                                <span class="text-red-600 font-bold">✓</span>
                                <span>{{ $benefit }}</span>
                            </div>
                        @endforeach
                    </div>
                    @endif
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                    <div>
                        <span class="text-xs text-slate-400 block">Starting Fee</span>
                        <span class="text-lg font-bold text-slate-900">PKR {{ number_format($service->starting_price ?? 0) }}</span>
                    </div>
                    <a href="{{ route('booking.index') }}?service_id={{ $service->id }}" class="bg-red-700 hover:bg-red-800 text-white font-semibold text-xs py-2.5 px-4 rounded-xl transition">
                        Book Appointment
                    </a>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
