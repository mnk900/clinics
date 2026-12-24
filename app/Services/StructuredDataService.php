<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\ClinicHour;
use App\Models\ClinicSetting;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use Illuminate\Support\Str;

class StructuredDataService
{
    public static function origin(): string
    {
        return rtrim(url('/'), '/');
    }

    public static function orgId(): string
    {
        return self::origin() . '/#organization';
    }

    public static function clinicId(): string
    {
        return self::origin() . '/#clinic';
    }

    public static function websiteId(): string
    {
        return self::origin() . '/#website';
    }

    /**
     * Build the base JSON-LD @graph for every public page with consistent @id references.
     *
     * @param  array<int, array{label: string, url?: string|null}>  $breadcrumbs
     * @param  array<int, array<string, mixed>>  $extraNodes
     * @return array<string, mixed>
     */
    public static function buildGraph(
        string $pageTitle,
        string $pageDescription,
        string $canonicalUrl,
        array $breadcrumbs = [],
        array $extraNodes = []
    ): array {
        $origin = self::origin();
        $branch = Branch::defaultBranch();
        $hoursSummary = ClinicHour::summary($branch?->id);

        $siteLogo = asset(ClinicSetting::getValue('site_logo', 'images/logo.png'));
        $siteTagline = ClinicSetting::getValue('site_tagline', 'Care Comes First, Confidence Follows.');
        $clinicEmail = ClinicSetting::getValue('clinic_email', ClinicSetting::getValue('email_primary', 'info@maxcareclinics.pk'));
        $clinicPhone = ClinicSetting::getValue('phone_mobile', '+92 300 0559132');
        $clinicLandline = ClinicSetting::getValue('phone_landline');
        $clinicAddress = $branch?->address ?? ClinicSetting::getValue('address_street', 'Plot #153B, 4th Road, Satellite Town, Chandni Chowk, Rawalpindi, Punjab 46000, PK');
        $lat = (float) ($branch?->latitude ?: 33.6331);
        $lng = (float) ($branch?->longitude ?: 73.0664);

        $verifiedSameAs = ClinicSetting::verifiedSameAsUrls();

        $openRows = ($hoursSummary['rows'] ?? collect())->where('is_closed', false);
        $openingSpecs = [];
        foreach ($openRows->groupBy(fn ($r) => substr((string) $r->open_time, 0, 5) . '-' . substr((string) $r->close_time, 0, 5)) as $group) {
            $first = $group->first();
            $openingSpecs[] = [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => $group->map(fn ($r) => $r->dayName())->values()->all(),
                'opens' => substr((string) $first->open_time, 0, 5),
                'closes' => substr((string) $first->close_time, 0, 5),
            ];
        }
        if (empty($openingSpecs)) {
            $openingSpecs[] = [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday'],
                'opens' => '10:00',
                'closes' => '22:00',
            ];
        }

        $contactPoints = [
            [
                '@type' => 'ContactPoint',
                'telephone' => $clinicPhone,
                'email' => $clinicEmail,
                'contactType' => 'appointments and patient support',
                'areaServed' => ['PK', 'GB', 'AE', 'US', 'CA', 'SA'],
                'availableLanguage' => ['English', 'Urdu'],
            ],
        ];
        if (! empty($clinicLandline)) {
            $contactPoints[] = [
                '@type' => 'ContactPoint',
                'telephone' => $clinicLandline,
                'contactType' => 'reception desk',
                'areaServed' => 'PK',
                'availableLanguage' => ['English', 'Urdu'],
            ];
        }

        $organization = [
            '@type' => 'Organization',
            '@id' => self::orgId(),
            'name' => 'Maxcare Clinics',
            'url' => $origin . '/',
            'slogan' => $siteTagline,
            'email' => $clinicEmail,
            'telephone' => $clinicPhone,
            'logo' => [
                '@type' => 'ImageObject',
                '@id' => $origin . '/#logo',
                'url' => $siteLogo,
                'contentUrl' => $siteLogo,
                'caption' => 'Maxcare Clinics Logo',
            ],
            'contactPoint' => $contactPoints,
        ];
        if (! empty($verifiedSameAs)) {
            $organization['sameAs'] = $verifiedSameAs;
        }

        $clinic = [
            '@type' => ['MedicalClinic', 'LocalBusiness'],
            '@id' => self::clinicId(),
            'name' => 'Maxcare Clinics',
            'url' => $origin . '/',
            'image' => $siteLogo,
            'logo' => ['@id' => $origin . '/#logo'],
            'parentOrganization' => ['@id' => self::orgId()],
            'slogan' => $siteTagline,
            'description' => 'Dental care, oral & maxillofacial surgery, aesthetic dermatology, and hair restoration clinic in Satellite Town, Rawalpindi serving local and MAXCARE INTERNATIONAL patients.',
            'telephone' => $clinicPhone,
            'email' => $clinicEmail,
            'medicalSpecialty' => [
                'Dentistry',
                'Dermatology',
                'PlasticSurgery',
            ],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $clinicAddress,
                'addressLocality' => $branch?->city ?? 'Rawalpindi',
                'addressRegion' => 'Punjab',
                'postalCode' => '46000',
                'addressCountry' => $branch?->country_code ?? 'PK',
            ],
            'geo' => [
                '@type' => 'GeoCoordinates',
                'latitude' => $lat,
                'longitude' => $lng,
            ],
            'hasMap' => sprintf('https://www.google.com/maps?q=%s,%s', $lat, $lng),
            'openingHoursSpecification' => $openingSpecs,
            'isAcceptingNewPatients' => true,
        ];
        if (! empty($verifiedSameAs)) {
            $clinic['sameAs'] = $verifiedSameAs;
        }

        $website = [
            '@type' => 'WebSite',
            '@id' => self::websiteId(),
            'url' => $origin . '/',
            'name' => 'Maxcare Clinics',
            'description' => $siteTagline,
            'inLanguage' => 'en',
            'publisher' => ['@id' => self::orgId()],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => route('services.index') . '?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];

        $breadcrumbItems = self::normalizeBreadcrumbs($breadcrumbs, $canonicalUrl, $pageTitle);
        $breadcrumbId = $canonicalUrl . '#breadcrumb';
        $webpageId = $canonicalUrl . '#webpage';

        $breadcrumbList = [
            '@type' => 'BreadcrumbList',
            '@id' => $breadcrumbId,
            'itemListElement' => $breadcrumbItems,
        ];

        $webpage = [
            '@type' => 'WebPage',
            '@id' => $webpageId,
            'url' => $canonicalUrl,
            'name' => $pageTitle,
            'description' => $pageDescription,
            'inLanguage' => 'en',
            'isPartOf' => ['@id' => self::websiteId()],
            'about' => ['@id' => self::clinicId()],
            'breadcrumb' => ['@id' => $breadcrumbId],
        ];

        $graph = [$organization, $clinic, $website, $webpage, $breadcrumbList];
        foreach ($extraNodes as $node) {
            if (! empty($node) && is_array($node)) {
                $graph[] = $node;
            }
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }

    /**
     * @param  array<int, array{label: string, url?: string|null}>  $breadcrumbs
     * @return array<int, array<string, mixed>>
     */
    private static function normalizeBreadcrumbs(array $breadcrumbs, string $canonicalUrl, string $pageTitle): array
    {
        if (empty($breadcrumbs)) {
            $origin = self::origin() . '/';
            $breadcrumbs = [['label' => 'Home', 'url' => $origin]];

            $path = trim((string) parse_url($canonicalUrl, PHP_URL_PATH), '/');
            if ($path !== '') {
                $segments = explode('/', $path);
                $accum = self::origin();
                $count = count($segments);
                foreach ($segments as $idx => $segment) {
                    $accum .= '/' . $segment;
                    $isLast = ($idx === $count - 1);
                    $breadcrumbs[] = [
                        'label' => $isLast
                            ? trim(explode('|', $pageTitle)[0])
                            : Str::title(str_replace('-', ' ', $segment)),
                        'url' => $isLast ? $canonicalUrl : $accum,
                    ];
                }
            }
        }

        $items = [];
        foreach (array_values($breadcrumbs) as $index => $crumb) {
            $entry = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => (string) ($crumb['label'] ?? 'Page'),
            ];
            if (! empty($crumb['url'])) {
                $entry['item'] = (string) $crumb['url'];
            }
            $items[] = $entry;
        }

        return $items;
    }

    public static function physicianNode(Specialist $specialist): array
    {
        $url = $specialist->canonical_url ?: route('doctors.show', $specialist->slug);
        $node = [
            '@type' => 'Physician',
            '@id' => $url . '#physician',
            'name' => $specialist->name,
            'jobTitle' => $specialist->title,
            'url' => $url,
            'image' => asset($specialist->avatar_path ?? 'images/doctors/dr-farhan.svg'),
            'worksFor' => ['@id' => self::clinicId()],
        ];

        if ($specialist->bio) {
            $node['description'] = $specialist->bio;
        }
        if ($specialist->specialization) {
            $node['medicalSpecialty'] = $specialist->specialization;
        }
        if ($specialist->qualification_summary) {
            $node['honorificSuffix'] = $specialist->qualification_summary;
        }
        if ($specialist->pmdc_number) {
            $node['identifier'] = [
                '@type' => 'PropertyValue',
                'propertyID' => 'PMDC Registration',
                'value' => $specialist->pmdc_number,
            ];
        }
        if ($specialist->relationLoaded('services') && $specialist->services->isNotEmpty()) {
            $node['availableService'] = $specialist->services->map(fn (Service $srv) => [
                '@type' => 'MedicalProcedure',
                'name' => $srv->title,
                'url' => $srv->category ? route('services.show', [$srv->category->slug, $srv->slug]) : route('services.index'),
            ])->values()->all();
        }

        return $node;
    }

    /**
     * Returns both MedicalProcedure and Service JSON-LD nodes for a published treatment.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function treatmentNodes(Service $service, ServiceCategory $category): array
    {
        $url = $service->canonical_url ?: route('services.show', [$category->slug, $service->slug]);
        $image = $service->image_path ? asset($service->image_path) : asset(ClinicSetting::getValue('site_logo', 'images/logo.png'));

        $procedure = [
            '@type' => 'MedicalProcedure',
            '@id' => $url . '#procedure',
            'name' => $service->title,
            'description' => $service->short_description ?: ($service->title . ' at Maxcare Clinics Rawalpindi.'),
            'url' => $url,
            'image' => $image,
            'provider' => ['@id' => self::clinicId()],
            'relevantSpecialty' => [
                '@type' => 'MedicalSpecialty',
                'name' => $category->title,
            ],
        ];
        if ($service->preparation_notes) {
            $procedure['preparation'] = $service->preparation_notes;
        }
        if ($service->aftercare_notes) {
            $procedure['followup'] = $service->aftercare_notes;
        }
        if ($service->expected_visits) {
            $procedure['howPerformed'] = $service->expected_visits;
        }

        $serviceNode = [
            '@type' => 'Service',
            '@id' => $url . '#service',
            'name' => $service->title,
            'serviceType' => $category->title,
            'description' => $service->short_description ?: ($service->title . ' at Maxcare Clinics Rawalpindi.'),
            'url' => $url,
            'provider' => ['@id' => self::clinicId()],
            'areaServed' => [
                '@type' => 'City',
                'name' => 'Rawalpindi',
            ],
        ];

        // Strictly never emit PKR 0 prices in Schema.org Offer
        if (in_array($service->price_type, ['fixed', 'starting_from'], true) && (float) $service->starting_price > 0) {
            $serviceNode['offers'] = [
                '@type' => 'Offer',
                'price' => number_format((float) $service->starting_price, 2, '.', ''),
                'priceCurrency' => 'PKR',
                'url' => $url,
                'availability' => 'https://schema.org/InStock',
            ];
        }

        return [$procedure, $serviceNode];
    }

    public static function categoryServiceNode(ServiceCategory $category): array
    {
        $url = $category->canonical_url ?: route('services.category', $category->slug);
        $node = [
            '@type' => 'Service',
            '@id' => $url . '#service',
            'name' => $category->title,
            'serviceType' => $category->title,
            'description' => $category->description ?: ($category->title . ' at Maxcare Clinics Rawalpindi.'),
            'url' => $url,
            'provider' => ['@id' => self::clinicId()],
        ];

        if ($category->relationLoaded('services') && $category->services->isNotEmpty()) {
            $node['hasOfferCatalog'] = [
                '@type' => 'OfferCatalog',
                'name' => $category->title . ' Treatments',
                'itemListElement' => $category->services->map(fn (Service $srv) => [
                    '@type' => 'Offer',
                    'itemOffered' => [
                        '@type' => 'MedicalProcedure',
                        'name' => $srv->title,
                        'url' => route('services.show', [$category->slug, $srv->slug]),
                    ],
                ])->values()->all(),
            ];
        }

        return $node;
    }

    /**
     * Build FAQPage JSON-LD node strictly when at least one published Q&A pair exists.
     *
     * @param  iterable<int, mixed>  $faqs
     * @return array<string, mixed>|null
     */
    public static function faqPageNode(iterable $faqs, string $canonicalUrl): ?array
    {
        $entities = [];
        foreach ($faqs as $faq) {
            $question = is_array($faq) ? ($faq['question'] ?? null) : ($faq->question ?? null);
            $answer = is_array($faq) ? ($faq['answer'] ?? null) : ($faq->answer ?? null);
            if (! empty($question) && ! empty($answer)) {
                $entities[] = [
                    '@type' => 'Question',
                    'name' => trim((string) $question),
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => trim((string) $answer),
                    ],
                ];
            }
        }

        if (empty($entities)) {
            return null;
        }

        return [
            '@type' => 'FAQPage',
            '@id' => $canonicalUrl . '#faq',
            'mainEntity' => $entities,
        ];
    }

    public static function encode(array $payload): string
    {
        return (string) json_encode(
            $payload,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
    }

    /**
     * Encode a list of Schema.org nodes into a complete @context + @graph JSON-LD string.
     * Keeps '@context' out of Blade templates so Laravel 12's @context Blade directive never triggers.
     *
     * @param  array<int, array<string, mixed>|null>  $nodes
     */
    public static function encodeGraph(array $nodes): string
    {
        return self::encode([
            '@context' => 'https://schema.org',
            '@graph' => array_values(array_filter($nodes)),
        ]);
    }
}
