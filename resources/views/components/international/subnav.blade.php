<nav aria-label="MAXCARE INTERNATIONAL Navigation" class="bg-[#063833] border-b border-white/15">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center gap-1 overflow-x-auto py-2.5 text-xs font-semibold no-scrollbar">
            @foreach([
                ['international.index', __('international.nav.home')],
                ['international.treatments', __('international.nav.treatments')],
                ['international.how-it-works', __('international.nav.how_it_works')],
                ['international.enquire', __('international.nav.enquire')],
                ['international.consultation', __('international.nav.consultation')],
                ['international.travel', __('international.nav.travel')],
                ['international.faqs', __('international.nav.faqs')],
                ['international.contact', __('international.nav.contact')],
            ] as [$routeName, $label])
                <a href="{{ route($routeName) }}"
                   class="whitespace-nowrap px-3.5 py-2 rounded-xl transition {{ request()->routeIs($routeName) ? 'bg-[#C6A66B] text-[#182B28] font-bold' : 'text-white/85 hover:bg-white/10 hover:text-white' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>
</nav>
