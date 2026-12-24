<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Maxcare Clinics — Standardized Responsive Image Presets
    |--------------------------------------------------------------------------
    | Guarantees consistent image proportions, zero Cumulative Layout Shift (CLS),
    | and optimized delivery across all public and clinical templates.
    */
    'presets' => [
        'hero' => [
            'width' => 1600,
            'height' => 900,
            'aspect' => 'aspect-[16/10] lg:aspect-[16/9]',
            'sizes' => '(max-width: 1024px) 100vw, 50vw',
            'eager' => true,
        ],
        'doctor' => [
            'width' => 600,
            'height' => 750,
            'aspect' => 'aspect-[4/5]',
            'sizes' => '(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 25vw',
            'eager' => false,
        ],
        'service_card' => [
            'width' => 800,
            'height' => 500,
            'aspect' => 'aspect-[16/10]',
            'sizes' => '(max-width: 768px) 100vw, 33vw',
            'eager' => false,
        ],
        'treatment_banner' => [
            'width' => 1400,
            'height' => 600,
            'aspect' => 'aspect-[21/9]',
            'sizes' => '(max-width: 1024px) 100vw, 66vw',
            'eager' => true,
        ],
        'transformation' => [
            'width' => 800,
            'height' => 600,
            'aspect' => 'aspect-[4/3]',
            'sizes' => '(max-width: 768px) 100vw, 33vw',
            'eager' => false,
        ],
        'camp_gallery' => [
            'width' => 900,
            'height' => 600,
            'aspect' => 'aspect-[3/2]',
            'sizes' => '(max-width: 768px) 100vw, 33vw',
            'eager' => false,
        ],
    ],
];
