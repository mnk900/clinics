@extends('layouts.app')

@section('title', 'Specializations & Medical Procedures | Maxcare Clinics')

@section('content')
<div class="bg-slate-950 text-white py-16 border-b border-slate-900">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-4">
        <span class="text-xs font-bold text-rose-400 bg-rose-950 px-4 py-1.5 rounded-full border border-rose-900">
            Comprehensive Clinical Directory
        </span>
        <h1 class="text-4xl font-extrabold font-heading text-white">Our Medical & Aesthetic Specializations</h1>
        <p class="text-slate-400 text-base max-w-2xl mx-auto">
            Discover our tailored procedures across 3D Dentistry, Medical Dermatology, and Sapphire FUE Hair Restoration.
        </p>
    </div>
</div>

<div class="py-20 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-16">
        @foreach($categories as $category)
        <div class="bg-white rounded-3xl p-8 sm:p-12 border border-slate-100 shadow-sm space-y-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center border-b border-slate-100 pb-6 gap-4">
                <div>
                    <span class="text-xs font-bold text-red-700 uppercase tracking-widest">Category</span>
                    <h2 class="text-3xl font-bold font-heading text-slate-900">{{ $category->title }}</h2>
                    <p class="text-slate-600 text-sm mt-1">{{ $category->description }}</p>
                </div>
                <a href="{{ route('services.category', $category->slug) }}" class="bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs py-3 px-6 rounded-xl transition">
                    View Full Category
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($category->services as $srv)
                <div class="bg-slate-50 rounded-2xl overflow-hidden border border-slate-200/80 flex flex-col justify-between hover:border-red-600 transition group shadow-sm">
                    <div>
                        @if($srv->image_path)
                        <div class="h-36 w-full bg-slate-200 overflow-hidden relative">
                            <img src="{{ asset($srv->image_path) }}" alt="{{ $srv->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        </div>
                        @endif

                        <div class="p-5">
                            <h3 class="text-lg font-bold font-heading text-slate-900 mb-2">
                                <a href="{{ route('services.show', [$category->slug, $srv->slug]) }}" class="hover:text-red-700">
                                    {{ $srv->title }}
                                </a>
                            </h3>
                            <p class="text-slate-600 text-xs leading-relaxed mb-4">
                                {{ $srv->short_description }}
                            </p>
                        </div>
                    </div>

                    <div class="p-5 pt-0">
                        <div class="pt-4 border-t border-slate-200 flex items-center justify-between">
                            <span class="text-xs font-bold text-red-700">PKR {{ number_format($srv->starting_price ?? 0) }}</span>
                            <a href="{{ route('services.show', [$category->slug, $srv->slug]) }}" class="text-xs font-bold text-red-700 hover:text-red-800">
                                Details &rarr;
                            </a>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endforeach
    </div>
</div>
@endsection
