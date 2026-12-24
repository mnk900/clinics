@props([
    'title' => 'Unable to Load Clinical Data',
    'description' => 'A temporary connection issue occurred. Please retry or contact Rawalpindi reception.',
    'retryUrl' => null,
])

<div role="alert" {{ $attributes->merge(['class' => 'bg-[#FDF2F2] border border-[#F5CACA] rounded-2xl p-8 text-center space-y-3']) }}>
    <div class="w-12 h-12 rounded-2xl bg-white border border-[#F5CACA] text-[#A70000] mx-auto flex items-center justify-center">
        <i data-lucide="alert-octagon" aria-hidden="true" class="w-5 h-5"></i>
    </div>
    <h3 class="mc-heading text-base font-bold text-[#182B28]">{{ $title }}</h3>
    <p class="text-xs sm:text-sm text-[#53615D] max-w-md mx-auto">{{ $description }}</p>
    <div class="pt-2 flex justify-center gap-2">
        @if($retryUrl)
            <x-ui.button :href="$retryUrl" variant="danger" size="sm" icon="refresh-cw">Try Again</x-ui.button>
        @endif
        {{ $slot }}
    </div>
</div>
