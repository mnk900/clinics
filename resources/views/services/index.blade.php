@extends('layouts.app')

@section('title', 'Treatments & Clinical Specializations | Maxcare Clinics')

@section('content')
<section class="bg-[#F7F5F0] border-b border-[#E6E9E5] py-14 lg:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <x-ui.breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Treatments & Specialties']]" />
        <div class="max-w-3xl space-y-3">
            <x-ui.badge variant="teal">Verified Clinical Directory</x-ui.badge>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-[#182B28]">Treatments &amp; Medical Specializations</h1>
            <p class="text-sm sm:text-base text-[#53615D] leading-relaxed">Browse accredited dental, oral surgery, and aesthetic treatments with transparent clinical fee estimates and procedure durations.</p>
        </div>

        <x-ui.search-box
            :action="route('services.index')"
            name="q"
            :value="$search ?? ''"
            label="Search Clinical Procedures"
            placeholder="Search procedures (e.g. Implants, Veneers, HydraFacial, Orthodontics)..."
            buttonText="Search Treatments"
        />
    </div>
</section>

<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
        @forelse($categories as $category)
        <div class="bg-[#F7F5F0]/60 rounded-3xl p-6 sm:p-8 border border-[#E6E9E5] space-y-6">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center border-b border-[#E6E9E5] pb-5 gap-4">
                <div class="space-y-1">
                    <x-ui.badge variant="gold">Department</x-ui.badge>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#182B28]">{{ $category->title }}</h2>
                    <p class="text-sm text-[#53615D]">{{ $category->description }}</p>
                </div>
                <x-ui.button :href="route('services.category', $category->slug)" variant="secondary" size="sm" icon="arrow-right">
                    View Department
                </x-ui.button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($category->services as $srv)
                <x-ui.card :hover="true" padding="p-5" class="flex flex-col justify-between">
                    @if($srv->image_path)
                    <x-slot:media>
                        <x-ui.image :src="$srv->image_path" :alt="$srv->title" preset="service_card" rounded="rounded-none" />
                    </x-slot:media>
                    @endif
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between text-xs text-[#53615D]">
                            <x-ui.badge variant="ivory">{{ $srv->duration_minutes }} mins</x-ui.badge>
                            @if($srv->is_international_eligible)
                                <x-ui.badge variant="teal">International</x-ui.badge>
                            @endif
                        </div>
                        <h3 class="text-lg font-bold text-[#182B28]">
                            <a href="{{ route('services.show', [$category->slug, $srv->slug]) }}" class="hover:text-[#063833] transition">{{ $srv->title }}</a>
                        </h3>
                        <p class="text-xs text-[#53615D] leading-relaxed line-clamp-2">{{ $srv->short_description }}</p>
                    </div>
                    <x-slot:footer>
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="block text-[11px] text-[#53615D]">Estimated Fee</span>
                                <span class="text-sm font-bold text-[#063833]">{{ $srv->formattedPrice() }}</span>
                            </div>
                            <x-ui.button :href="route('services.show', [$category->slug, $srv->slug])" variant="ghost" size="sm">Details &rarr;</x-ui.button>
                        </div>
                    </x-slot:footer>
                </x-ui.card>
                @endforeach
            </div>
        </div>
        @empty
        <x-ui.empty-state
            icon="search-x"
            title="No Matching Treatments Found"
            description="Try clearing your search keyword or contact our Rawalpindi reception desk for personalized clinical guidance."
        >
            <x-slot:action>
                <div class="flex justify-center gap-3">
                    <x-ui.button :href="route('services.index')" variant="secondary" size="sm">Reset Search</x-ui.button>
                    <x-ui.button :href="route('contact.index')" variant="primary" size="sm">Contact Clinic Desk</x-ui.button>
                </div>
            </x-slot:action>
        </x-ui.empty-state>
        @endforelse
    </div>
</section>
@endsection
