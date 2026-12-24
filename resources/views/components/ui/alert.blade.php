@props([
    'variant' => 'info', // info, success, warning, error
    'title' => null,
    'dismissible' => false,
])

@php
    $map = [
        'info' => ['bg' => 'bg-[#EBF2F1] border-[#CBE0DD] text-[#063833]', 'icon' => 'info'],
        'success' => ['bg' => 'bg-[#ECFDF5] border-[#BBF7D0] text-[#166534]', 'icon' => 'check-circle-2'],
        'warning' => ['bg' => 'bg-[#FFFBEB] border-[#FDE68A] text-[#92400E]', 'icon' => 'alert-triangle'],
        'error' => ['bg' => 'bg-[#FEF2F2] border-[#FECACA] text-[#A70000]', 'icon' => 'alert-circle'],
    ];
    $cfg = $map[$variant] ?? $map['info'];
@endphp

<div x-data="{ show: true }" x-show="show" role="alert" {{ $attributes->merge(['class' => 'rounded-xl border px-4 py-3.5 text-sm flex items-start gap-3 ' . $cfg['bg']]) }}>
    <i data-lucide="{{ $cfg['icon'] }}" aria-hidden="true" class="w-5 h-5 shrink-0 mt-0.5"></i>
    <div class="flex-1 space-y-0.5">
        @if($title)<p class="font-bold">{{ $title }}</p>@endif
        <div class="text-xs sm:text-sm leading-relaxed">{{ $slot }}</div>
    </div>
    @if($dismissible)
        <button type="button" @click="show = false" aria-label="Dismiss alert" class="opacity-70 hover:opacity-100 p-1">
            <i data-lucide="x" aria-hidden="true" class="w-4 h-4"></i>
        </button>
    @endif
</div>
