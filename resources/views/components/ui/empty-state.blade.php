@props([
    'icon' => 'calendar-x',
    'title' => 'No Records Found',
    'description' => 'There are currently no items matching your criteria.',
])

<div {{ $attributes->merge(['class' => 'bg-[#F7F5F0]/60 border border-dashed border-[#CDD4CE] rounded-2xl p-10 text-center space-y-3']) }}>
    <div class="w-12 h-12 rounded-2xl bg-white border border-[#E6E9E5] text-[#063833] mx-auto flex items-center justify-center">
        <i data-lucide="{{ $icon }}" aria-hidden="true" class="w-5 h-5"></i>
    </div>
    <h3 class="mc-heading text-base font-bold text-[#182B28]">{{ $title }}</h3>
    <p class="text-xs sm:text-sm text-[#53615D] max-w-md mx-auto">{{ $description }}</p>
    @if(trim($slot) !== '')
        <div class="pt-2">{{ $slot }}</div>
    @endif
</div>
