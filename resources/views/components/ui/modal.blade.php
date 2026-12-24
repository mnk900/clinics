@props([
    'name' => 'modal',
    'title' => 'Dialog',
    'maxWidth' => 'max-w-lg',
])

<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-modal.window="if ($event.detail === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-title-{{ $name }}"
    class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-[#182B28]/50 backdrop-blur-[2px]"
>
    <div @click.away="open = false" class="bg-white border border-[#E6E9E5] rounded-2xl shadow-xl w-full {{ $maxWidth }} overflow-hidden">
        <div class="px-6 py-4 border-b border-[#E6E9E5] flex items-center justify-between">
            <h3 id="modal-title-{{ $name }}" class="mc-heading text-base font-bold text-[#182B28]">{{ $title }}</h3>
            <button type="button" @click="open = false" aria-label="Close dialog" class="p-1.5 rounded-lg text-[#53615D] hover:bg-[#F7F5F0] hover:text-[#182B28]">
                <i data-lucide="x" aria-hidden="true" class="w-4 h-4"></i>
            </button>
        </div>
        <div class="p-6 text-sm text-[#53615D]">
            {{ $slot }}
        </div>
        @if(isset($footer))
            <div class="px-6 py-4 bg-[#F7F5F0] border-t border-[#E6E9E5] flex items-center justify-end gap-2">
                {{ $footer }}
            </div>
        @endif
    </div>
</div>
