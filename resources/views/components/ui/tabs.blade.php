@props([
    'tabs' => [], // ['key' => 'Label']
    'default' => null,
])

@php
    $initial = $default ?: array_key_first($tabs);
@endphp

<div x-data="{ activeTab: '{{ $initial }}' }" {{ $attributes->merge(['class' => 'space-y-4']) }}>
    <div role="tablist" class="flex flex-wrap gap-1 border-b border-[#E6E9E5]">
        @foreach($tabs as $key => $label)
            <button
                type="button"
                role="tab"
                @click="activeTab = '{{ $key }}'"
                :aria-selected="activeTab === '{{ $key }}'"
                :class="activeTab === '{{ $key }}' ? 'border-[#063833] text-[#063833] font-bold' : 'border-transparent text-[#53615D] hover:text-[#182B28]'"
                class="px-4 py-2.5 text-sm border-b-2 -mb-px transition-colors"
            >
                {{ $label }}
            </button>
        @endforeach
    </div>
    <div>
        {{ $slot }}
    </div>
</div>
