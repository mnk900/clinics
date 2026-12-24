@props([
    'variant' => 'primary', // primary, secondary, danger, whatsapp, ghost
    'size' => 'md', // sm, md, lg
    'href' => null,
    'type' => 'button',
    'disabled' => false,
    'icon' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 font-semibold rounded-xl transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#063833] focus-visible:ring-offset-2 select-none';

    $sizes = [
        'sm' => 'text-xs px-3.5 py-2',
        'md' => 'text-sm px-5 py-2.5',
        'lg' => 'text-sm px-6 py-3.5',
    ];

    $variants = [
        'primary' => 'bg-[#063833] text-white border border-[#063833] hover:bg-[#042925]',
        'secondary' => 'bg-white text-[#063833] border border-[#063833] hover:bg-[#F7F5F0]',
        'danger' => 'bg-[#A70000] text-white border border-[#A70000] hover:bg-[#860000] focus-visible:ring-[#A70000]',
        'whatsapp' => 'bg-[#128C7E] text-white border border-[#128C7E] hover:bg-[#0E7065]',
        'ghost' => 'bg-transparent text-[#182B28] border border-transparent hover:bg-[#F7F5F0]',
    ];

    $disabledClasses = 'opacity-45 cursor-not-allowed pointer-events-none bg-[#E6E9E5] text-[#53615D] border-[#E6E9E5]';

    $classes = implode(' ', [
        $base,
        $sizes[$size] ?? $sizes['md'],
        $disabled ? $disabledClasses : ($variants[$variant] ?? $variants['primary']),
    ]);
@endphp

@if($href && ! $disabled)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if($icon)<i data-lucide="{{ $icon }}" aria-hidden="true" class="w-4 h-4 shrink-0"></i>@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->merge(['class' => $classes]) }}>
        @if($icon)<i data-lucide="{{ $icon }}" aria-hidden="true" class="w-4 h-4 shrink-0"></i>@endif
        {{ $slot }}
    </button>
@endif
