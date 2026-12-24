@props([
    'align' => 'right',
])

<div class="relative inline-block text-left" x-data="{ open: false }" @keydown.escape.window="open = false">
    <div @click="open = !open" :aria-expanded="open">
        {{ $trigger }}
    </div>

    <div
        x-show="open"
        @click.away="open = false"
        x-transition.opacity.duration.150ms
        x-cloak
        role="menu"
        class="absolute {{ $align === 'left' ? 'left-0' : 'right-0' }} mt-2 w-56 rounded-xl bg-white border border-[#E6E9E5] shadow-lg py-1.5 z-40 text-sm text-[#182B28]"
    >
        {{ $slot }}
    </div>
</div>
