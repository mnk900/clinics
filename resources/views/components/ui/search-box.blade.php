@props([
    'action' => '',
    'label' => 'Search Records',
    'name' => 'q',
    'value' => '',
    'placeholder' => 'Search treatments, doctors, or keywords...',
    'resetUrl' => null,
    'buttonText' => 'Search',
])

@php
    $searchId = 'search-' . uniqid();
@endphp

<form action="{{ $action }}" method="GET" role="search" {{ $attributes->merge(['class' => 'bg-white border border-[#E6E9E5] rounded-2xl p-4 sm:p-5 space-y-3']) }}>
    <div class="flex flex-col lg:flex-row lg:items-end gap-3">
        <div class="flex-1 space-y-1.5">
            <label for="{{ $searchId }}" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">{{ $label }}</label>
            <div class="relative">
                <i data-lucide="search" aria-hidden="true" class="w-4 h-4 text-[#53615D] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    id="{{ $searchId }}"
                    type="search"
                    name="{{ $name }}"
                    value="{{ $value }}"
                    placeholder="{{ $placeholder }}"
                    class="mc-control pl-10"
                >
            </div>
        </div>

        @if(isset($filters))
            <div class="flex flex-col sm:flex-row gap-3">
                {{ $filters }}
            </div>
        @endif

        <div class="flex items-center gap-2 shrink-0">
            <x-ui.button type="submit" variant="primary" size="md" icon="search">{{ $buttonText }}</x-ui.button>
            @if($resetUrl)
                <x-ui.button :href="$resetUrl" variant="secondary" size="md">Reset</x-ui.button>
            @endif
        </div>
    </div>
</form>
