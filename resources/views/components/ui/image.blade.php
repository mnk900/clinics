@props([
    'src' => null,
    'alt' => 'Maxcare Clinics Clinical Media',
    'preset' => 'service_card', // hero, doctor, service_card, treatment_banner, transformation, camp_gallery
    'rounded' => 'rounded-xl',
    'objectPosition' => 'object-center',
])

@php
    $cfg = config('media.presets.' . $preset, config('media.presets.service_card'));
    $isEager = ! empty($cfg['eager']);
    $loading = $isEager ? 'eager' : 'lazy';
    $cdnBase = rtrim((string) \App\Models\ClinicSetting::getValue('cdn_asset_base_url', ''), '/');
    $useCdn = $cdnBase !== '' && str_starts_with(strtolower($cdnBase), 'https://');

    $resolvePublic = fn (string $rel) => $useCdn ? ($cdnBase . '/' . ltrim($rel, '/')) : asset($rel);
    $resolvedUrl = $src ? (str_starts_with($src, 'http') ? $src : $resolvePublic($src)) : null;

    // Auto-detect AVIF and WebP modern format siblings when stored locally in public/
    $avifUrl = null;
    $webpUrl = null;
    if ($src && ! str_starts_with($src, 'http')) {
        $avifPath = preg_replace('/\.(png|jpe?g|webp)$/i', '.avif', $src);
        if ($avifPath && $avifPath !== $src && is_file(public_path($avifPath))) {
            $avifUrl = $resolvePublic($avifPath);
        }
        $webpPath = preg_replace('/\.(png|jpe?g)$/i', '.webp', $src);
        if ($webpPath && $webpPath !== $src && is_file(public_path($webpPath))) {
            $webpUrl = $resolvePublic($webpPath);
        }
    }
@endphp

<div {{ $attributes->merge(['class' => 'relative overflow-hidden bg-[#F7F5F0] ' . $cfg['aspect'] . ' ' . $rounded]) }}>
    @if($resolvedUrl)
        <picture>
            @if($avifUrl)
                <source srcset="{{ $avifUrl }}" type="image/avif" sizes="{{ $cfg['sizes'] }}">
            @endif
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
                @if($isEager) fetchpriority="high" @endif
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
