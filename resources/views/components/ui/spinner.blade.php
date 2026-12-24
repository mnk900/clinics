@props([
    'label' => 'Loading clinical schedule...',
    'skeleton' => false,
])

@if($skeleton)
    <div role="status" aria-label="{{ $label }}" class="animate-pulse space-y-3 bg-white border border-[#E6E9E5] rounded-2xl p-6">
        <div class="h-4 bg-[#E6E9E5] rounded w-1/3"></div>
        <div class="h-3 bg-[#F7F5F0] rounded w-full"></div>
        <div class="h-3 bg-[#F7F5F0] rounded w-5/6"></div>
        <span class="sr-only">{{ $label }}</span>
    </div>
@else
    <div role="status" class="inline-flex items-center gap-2.5 text-sm font-medium text-[#53615D]">
        <span class="w-4 h-4 rounded-full border-2 border-[#E6E9E5] border-t-[#063833] animate-spin"></span>
        <span>{{ $label }}</span>
    </div>
@endif
