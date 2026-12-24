@props([
    'variant' => 'teal', // teal, gold, red, ivory, success, neutral
])

@php
    $styles = [
        'teal' => 'bg-[#EBF2F1] text-[#063833] border-[#CBE0DD]',
        'gold' => 'bg-[#F9F4EA] text-[#7A5E29] border-[#E8D9B8]',
        'red' => 'bg-[#FDF2F2] text-[#A70000] border-[#F5CACA]',
        'ivory' => 'bg-[#F7F5F0] text-[#182B28] border-[#E6E9E5]',
        'success' => 'bg-[#ECFDF5] text-[#166534] border-[#BBF7D0]',
        'neutral' => 'bg-white text-[#53615D] border-[#E6E9E5]',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1 rounded-full border ' . ($styles[$variant] ?? $styles['teal'])]) }}>
    {{ $slot }}
</span>
