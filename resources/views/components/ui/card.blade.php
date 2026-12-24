@props([
    'hover' => false,
    'ivory' => false,
    'padding' => 'p-6',
])

<div {{ $attributes->merge([
    'class' => implode(' ', array_filter([
        'rounded-2xl border border-[#E6E9E5] transition-all duration-150',
        $ivory ? 'bg-[#F7F5F0]' : 'bg-white',
        $hover ? 'mc-card-hover' : 'shadow-[0_1px_2px_rgba(6,56,51,0.04)]',
    ]))
]) }}>
    @if(isset($media))
        <div class="overflow-hidden rounded-t-2xl">
            {{ $media }}
        </div>
    @endif

    @if(isset($header))
        <div class="px-6 py-4 border-b border-[#E6E9E5]">
            {{ $header }}
        </div>
    @endif

    <div class="{{ $padding }}">
        {{ $slot }}
    </div>

    @if(isset($footer))
        <div class="px-6 py-4 border-t border-[#E6E9E5] bg-[#F7F5F0]/50 rounded-b-2xl">
            {{ $footer }}
        </div>
    @endif
</div>
