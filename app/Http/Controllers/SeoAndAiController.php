<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Camp;
use App\Models\ClinicHour;
use App\Models\ClinicSetting;
use App\Models\CmsPage;
use App\Models\Faq;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;

class SeoAndAiController extends Controller
{
    public function sitemap()
    {
        $urls = [
            ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('about.index'), 'priority' => '0.9', 'changefreq' => 'monthly'],
            ['loc' => route('specialties.index'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => route('specialties.dental'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => route('specialties.aesthetics'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => route('specialties.hair'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => route('services.index'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => route('doctors.index'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => route('booking.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('international.index'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => route('international.treatments'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => route('international.how-it-works'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => route('international.enquire'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => route('international.consultation'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('international.travel'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => route('international.faqs'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => route('international.contact'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => route('camps.index'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('transformations.index'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('testimonials.index'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('contact.index'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => route('legal.privacy'), 'priority' => '0.5', 'changefreq' => 'yearly'],
            ['loc' => route('legal.terms-conditions'), 'priority' => '0.5', 'changefreq' => 'yearly'],
            ['loc' => route('legal.disclaimer'), 'priority' => '0.5', 'changefreq' => 'yearly'],
        ];

        foreach (ServiceCategory::where('is_active', true)->get() as $cat) {
            $urls[] = ['loc' => route('services.category', $cat->slug), 'priority' => '0.8', 'lastmod' => $cat->updated_at?->toAtomString()];
        }

        foreach (Service::with('category')->publicVisible()->get() as $srv) {
            if ($srv->category) {
                $urls[] = ['loc' => route('services.show', [$srv->category->slug, $srv->slug]), 'priority' => '0.8', 'lastmod' => $srv->updated_at?->toAtomString()];
            }
        }

        foreach (Specialist::publicVisible()->get() as $doc) {
            $urls[] = ['loc' => route('doctors.show', $doc->slug), 'priority' => '0.8', 'lastmod' => $doc->updated_at?->toAtomString()];
        }

        foreach (Camp::publicVisible()->get() as $camp) {
            $urls[] = ['loc' => route('camps.show', $camp->slug), 'priority' => '0.7', 'lastmod' => $camp->updated_at?->toAtomString()];
        }

        foreach (CmsPage::published()->whereNotIn('slug', ['about-maxcare', 'privacy-policy', 'terms-of-service', 'medical-disclaimer'])->get() as $page) {
            $urls[] = ['loc' => url('/' . $page->slug), 'priority' => '0.5', 'lastmod' => $page->updated_at?->toAtomString()];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . e($u['loc']) . "</loc>\n";
            if (! empty($u['lastmod'])) {
                $xml .= '    <lastmod>' . e($u['lastmod']) . "</lastmod>\n";
            }
            if (! empty($u['changefreq'])) {
                $xml .= '    <changefreq>' . e($u['changefreq']) . "</changefreq>\n";
            }
            $xml .= '    <priority>' . e($u['priority']) . "</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public function robots()
    {
        $default = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /admin/',
            'Disallow: /scanner',
            'Disallow: /login',
            'Disallow: /design-preview',
            '',
            'Sitemap: ' . route('seo.sitemap'),
        ]) . "\n";

        $content = ClinicSetting::getValue('robots_txt', $default) ?: $default;

        return response($content, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    /**
     * AI-Agent Readiness: /llms.txt (Verified structured summary for LLMs & search agents).
     */
    public function llmsTxt()
    {
        $hours = ClinicHour::summary();
        $branch = Branch::defaultBranch();
        $phone = ClinicSetting::getValue('phone_mobile', '+92 300 0559132');
        $email = ClinicSetting::getValue('clinic_email', 'info@maxcareclinics.pk');
        $address = $branch?->address ?? ClinicSetting::getValue('address_street', 'Plot #153B, 4th Road, Satellite Town, Chandni Chowk, Rawalpindi');

        $lines = [
            '# Maxcare Clinics — Rawalpindi, Pakistan',
            '',
            '> Care Comes First, Confidence Follows. Dental Care, Aesthetics & Dermatology, and Hair Restoration in Satellite Town, Rawalpindi — serving local and MAXCARE INTERNATIONAL patients.',
            '',
            '## Verified Clinic Profile',
            '- Website: ' . url('/'),
            '- Address: ' . $address,
            '- Operating Hours: ' . $hours['open_summary'] . ' (' . $hours['closed_summary'] . ')',
            '- Mobile / WhatsApp: ' . $phone,
            '- Email: ' . $email,
            '- Public Machine-Readable API: ' . url('/api/v1/public/clinic-profile'),
            '',
            '## Key Pages',
            '- [About MAXCARE](' . route('about.index') . ')',
            '- [Our Specialties](' . route('specialties.index') . ')',
            '- [Dental Care](' . route('specialties.dental') . ')',
            '- [Aesthetics & Dermatology](' . route('specialties.aesthetics') . ')',
            '- [Hair Restoration](' . route('specialties.hair') . ')',
            '- [Our Specialists](' . route('doctors.index') . ')',
            '- [Patient Transformations](' . route('transformations.index') . ')',
            '- [Patient Testimonials](' . route('testimonials.index') . ')',
            '- [Book Local Appointment](' . route('booking.index') . ')',
            '- [MAXCARE INTERNATIONAL](' . route('international.index') . ')',
            '- [Medical & Dental Camps](' . route('camps.index') . ')',
            '- [Full Clinical Catalog for AI Agents](' . route('ai.llms-full') . ')',
            '- [Privacy Policy](' . route('legal.privacy') . ')',
            '- [Terms and Conditions](' . route('legal.terms-conditions') . ')',
            '- [Medical Disclaimer](' . route('legal.disclaimer') . ')',
        ];

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function llmsFullTxt()
    {
        $base = $this->llmsTxt()->getContent();
        $lines = [trim($base), '', '## Published Clinical Specialists'];

        foreach (Specialist::publicVisible()->orderBy('display_order')->get() as $doc) {
            $lines[] = "- **{$doc->name}** ({$doc->title}) — {$doc->qualification_summary} | Profile: " . route('doctors.show', $doc->slug);
        }

        $lines[] = '';
        $lines[] = '## Published Treatments & Pricing Policy';
        foreach (Service::with('category')->publicVisible()->orderBy('display_order')->get() as $srv) {
            $catTitle = $srv->category?->title ?? 'General';
            $url = $srv->category ? route('services.show', [$srv->category->slug, $srv->slug]) : route('services.index');
            $lines[] = "- **{$srv->title}** [{$catTitle}] — {$srv->formattedPrice()} ({$srv->duration_minutes} mins) | {$url}";
        }

        $lines[] = '';
        $lines[] = '## Frequently Asked Questions';
        foreach (Faq::published()->get() as $faq) {
            $lines[] = "- Q: {$faq->question} A: {$faq->answer}";
        }

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
