@props([
    'src' => null,
    'alt' => 'Maxcare Clinics Clinical Media',
    'preset' => 'service_card', // hero, doctor, service_card, treatment_banner, transformation, camp_gallery
    'rounded' => 'rounded-xl',
    'objectPosition' => 'object-center',
])

@php
    $cfg = config('media.presets.' . $preset, config('media.presets.service_card'));
    $loading = ! empty($cfg['eager']) ? 'eager' : 'lazy';
    $resolvedUrl = $src ? (str_starts_with($src, 'http') ? $src : asset($src)) : null;

    // Auto-detect WebP sibling when stored locally in public/
    $webpUrl = null;
    if ($src && ! str_starts_with($src, 'http')) {
        $webpPath = preg_replace('/\.(png|jpe?g)$/i', '.webp', $src);
        if ($webpPath && $webpPath !== $src && is_file(public_path($webpPath))) {
            $webpUrl = asset($webpPath);
        }
    }
@endphp

<div {{ $attributes->merge(['class' => 'relative overflow-hidden bg-[#F7F5F0] ' . $cfg['aspect'] . ' ' . $rounded]) }}>
    @if($resolvedUrl)
        <picture>
            @if($webpUrl)
                <source srcset="{{ $webpUrl }}" type="image/webp" sizes="{{ $cfg['sizes'] }}">
            @endif
            <img
                src="{{ $resolvedUrl }}"
                alt="{{ $alt }}"
                width="{{ $cfg['width'] }}"
                height="{{ $cfg['height'] }}"
                loading="{{ $loading }}"
                decoding="async"
                class="w-full h-full object-cover {{ $objectPosition }}"
            >
        </picture>
    @else
        <div class="w-full h-full flex flex-col items-center justify-center text-[#53615D] p-6 text-center">
            <i data-lucide="image" aria-hidden="true" class="w-7 h-7 text-[#C6A66B] mb-2"></i>
            <span class="text-xs font-medium">{{ $alt }}</span>
        </div>
    @endif
</div>
