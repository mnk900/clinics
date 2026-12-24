<?php

namespace App\Services;

use App\Models\BeforeAfterCase;
use App\Models\Branch;
use App\Models\Camp;
use App\Models\ClinicHour;
use App\Models\ClinicSetting;
use App\Models\CmsPage;
use App\Models\Faq;
use App\Models\InternationalTravelResource;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Models\Testimonial;

class PublicMarkdownService
{
    /**
     * Render a clean, zero-PHI public Markdown representation for a given relative URL path.
     * Returns null when the path is not a supported public resource (or is unpublished/private).
     */
    public static function renderForPath(string $rawPath): ?string
    {
        $path = trim($rawPath, '/');
        if ($path === 'index' || $path === 'home') {
            $path = '';
        }

        // Strict blocklist — never render Markdown for private, staff, tokenized, or API paths
        foreach (['admin', 'scanner', 'login', 'logout', 'api', 'design-preview', '.well-known'] as $blocked) {
            if ($path === $blocked || str_starts_with($path, $blocked . '/')) {
                return null;
            }
        }

        $branch = Branch::defaultBranch();
        $hours = ClinicHour::summary($branch?->id);
        $phone = ClinicSetting::getValue('phone_mobile', '+92 300 0559132');
        $email = ClinicSetting::getValue('clinic_email', ClinicSetting::getValue('email_primary', 'info@maxcareclinics.pk'));
        $address = $branch?->address ?? ClinicSetting::getValue('address_street', 'Plot #153B, 4th Road, Satellite Town, Chandni Chowk, Rawalpindi, Punjab 46000, PK');
        $tagline = ClinicSetting::getValue('site_tagline', 'Care Comes First, Confidence Follows.');

        if ($path === '') {
            return self::renderHomepage($tagline, $address, $phone, $email, $hours);
        }

        if ($path === 'about') {
            return self::renderAbout($tagline, $address, $phone, $email, $hours);
        }

        if (in_array($path, ['specialties', 'services'], true)) {
            return self::renderSpecialtiesIndex();
        }

        if (in_array($path, ['dental-care', 'aesthetics-dermatology', 'hair-restoration'], true)) {
            return self::renderCategory($path);
        }

        if (preg_match('#^services/([^/]+)$#', $path, $m)) {
            return self::renderCategory($m[1]);
        }

        if (preg_match('#^services/([^/]+)/([^/]+)$#', $path, $m)) {
            return self::renderTreatment($m[1], $m[2]);
        }

        if (in_array($path, ['doctors', 'specialists'], true)) {
            return self::renderDoctorsIndex();
        }

        if (preg_match('#^doctors/([^/]+)$#', $path, $m)) {
            return self::renderDoctor($m[1]);
        }

        if ($path === 'transformations') {
            return self::renderTransformations();
        }

        if ($path === 'testimonials') {
            return self::renderTestimonials();
        }

        if ($path === 'camps') {
            return self::renderCampsIndex();
        }

        if (preg_match('#^camps/([^/]+)$#', $path, $m) && $m[1] !== 'pass') {
            return self::renderCamp($m[1]);
        }

        if ($path === 'international') {
            return self::renderInternationalHome($phone, $email);
        }

        if ($path === 'international/treatments') {
            return self::renderInternationalTreatments();
        }

        if ($path === 'international/how-it-works') {
            return self::renderInternationalHowItWorks();
        }

        if ($path === 'international/travel-accommodation') {
            return self::renderInternationalTravel();
        }

        if ($path === 'international/faqs') {
            return self::renderInternationalFaqs();
        }

        if ($path === 'international/contact') {
            return self::renderContact($address, $phone, $email, $hours, true);
        }

        if ($path === 'contact') {
            return self::renderContact($address, $phone, $email, $hours, false);
        }

        if ($path === 'booking') {
            return self::renderBooking($address, $phone, $hours);
        }

        if (in_array($path, ['privacy-policy', 'terms-of-service', 'terms-and-conditions', 'medical-disclaimer'], true)) {
            $slug = $path === 'terms-and-conditions' ? 'terms-of-service' : $path;

            return self::renderLegalPage($slug, url('/' . $path));
        }

        return null;
    }

    public static function supportsPath(string $rawPath): bool
    {
        $path = trim($rawPath, '/');
        if ($path === '' || in_array($path, [
            'about', 'specialties', 'services', 'dental-care', 'aesthetics-dermatology', 'hair-restoration',
            'doctors', 'specialists', 'transformations', 'testimonials', 'camps', 'contact', 'booking',
            'privacy-policy', 'terms-of-service', 'terms-and-conditions', 'medical-disclaimer',
            'international', 'international/treatments', 'international/how-it-works',
            'international/travel-accommodation', 'international/faqs', 'international/contact',
        ], true)) {
            return true;
        }

        return (bool) (
            preg_match('#^services/[^/]+(/[^/]+)?$#', $path)
            || preg_match('#^doctors/[^/]+$#', $path)
            || (preg_match('#^camps/[^/]+$#', $path) && ! str_starts_with($path, 'camps/pass'))
        );
    }

    private static function header(string $title, string $canonicalUrl): array
    {
        return [
            "# {$title}",
            '',
            "- Canonical URL: {$canonicalUrl}",
            '- Provider: Maxcare Clinics (Rawalpindi, Pakistan)',
            '- Machine-Readable Summary: ' . route('ai.llms'),
            '- Public REST API: ' . url('/api/v1/public/clinic-profile'),
            '- Public MCP Endpoint: ' . url('/api/mcp'),
            '',
        ];
    }

    private static function renderHomepage(string $tagline, string $address, string $phone, string $email, array $hours): string
    {
        $lines = self::header('Maxcare Clinics — Rawalpindi, Pakistan', route('home'));
        $lines[] = "> {$tagline}";
        $lines[] = '';
        $lines[] = '## Verified Clinic Information';
        $lines[] = "- **Address:** {$address}";
        $lines[] = "- **Operating Hours:** {$hours['open_summary']} ({$hours['closed_summary']})";
        $lines[] = "- **Mobile / WhatsApp:** {$phone}";
        $lines[] = "- **Email:** {$email}";
        $lines[] = '';
        $lines[] = '## Clinical Specialties';
        foreach (ServiceCategory::where('is_active', true)->orderBy('display_order')->get() as $cat) {
            $lines[] = "- **{$cat->title}** — " . ($cat->description ?: 'Clinical specialty department') . ' | ' . route('services.category', $cat->slug);
        }

        $lines[] = '';
        $lines[] = '## Published Clinical Specialists';
        foreach (Specialist::publicVisible()->orderBy('display_order')->take(10)->get() as $doc) {
            $lines[] = "- **{$doc->name}** ({$doc->title}, {$doc->qualification_summary}) — " . route('doctors.show', $doc->slug);
        }

        $faqs = Faq::published()->where('scope', 'general')->orderBy('display_order')->take(8)->get();
        if ($faqs->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '## Frequently Asked Questions';
            foreach ($faqs as $faq) {
                $lines[] = "### {$faq->question}";
                $lines[] = $faq->answer;
                $lines[] = '';
            }
        }

        $lines[] = '## Trust, Contact & Legal Pages';
        $lines[] = '- [About MAXCARE](' . route('about.index') . ')';
        $lines[] = '- [Contact Us](' . route('contact.index') . ')';
        $lines[] = '- [Book Appointment](' . route('booking.index') . ')';
        $lines[] = '- [MAXCARE INTERNATIONAL](' . route('international.index') . ')';
        $lines[] = '- [Medical & Dental Camps](' . route('camps.index') . ')';
        $lines[] = '- [Privacy Policy](' . route('legal.privacy') . ')';
        $lines[] = '- [Terms & Conditions](' . route('legal.terms-conditions') . ')';
        $lines[] = '- [Medical Disclaimer](' . route('legal.disclaimer') . ')';

        return implode("\n", $lines) . "\n";
    }

    private static function renderAbout(string $tagline, string $address, string $phone, string $email, array $hours): string
    {
        $page = CmsPage::published()->where('slug', 'about-maxcare')->first();
        $lines = self::header($page?->title ?: 'About Maxcare Clinics', route('about.index'));
        $lines[] = "> {$tagline}";
        $lines[] = '';
        if ($page?->body_html) {
            $lines[] = trim(strip_tags($page->body_html));
            $lines[] = '';
        }
        $lines[] = '## Location & Hours';
        $lines[] = "- Address: {$address}";
        $lines[] = "- Operating Hours: {$hours['open_summary']} ({$hours['closed_summary']})";
        $lines[] = "- Phone: {$phone} | Email: {$email}";

        return implode("\n", $lines) . "\n";
    }

    private static function renderSpecialtiesIndex(): string
    {
        $lines = self::header('Our Specialties & Treatments — Maxcare Clinics', route('specialties.index'));
        $categories = ServiceCategory::where('is_active', true)
            ->with(['services' => fn ($q) => $q->publicVisible()->orderBy('display_order')])
            ->orderBy('display_order')
            ->get();

        foreach ($categories as $cat) {
            $lines[] = "## {$cat->title}";
            if ($cat->description) {
                $lines[] = $cat->description;
            }
            $lines[] = '- Department URL: ' . route('services.category', $cat->slug);
            foreach ($cat->services as $srv) {
                $lines[] = "  - **{$srv->title}** — {$srv->formattedPrice()} ({$srv->duration_minutes} mins) | " . route('services.show', [$cat->slug, $srv->slug]);
            }
            $lines[] = '';
        }

        return implode("\n", $lines) . "\n";
    }

    private static function renderCategory(string $slug): ?string
    {
        $cat = ServiceCategory::where('slug', $slug)
            ->where('is_active', true)
            ->with(['services' => fn ($q) => $q->publicVisible()->orderBy('display_order')])
            ->first();

        if (! $cat) {
            return null;
        }

        $lines = self::header($cat->title . ' — Maxcare Clinics', route('services.category', $cat->slug));
        if ($cat->description) {
            $lines[] = $cat->description;
            $lines[] = '';
        }
        $lines[] = '## Published Treatments';
        foreach ($cat->services as $srv) {
            $lines[] = "- **{$srv->title}** — {$srv->formattedPrice()} ({$srv->duration_minutes} mins)";
            if ($srv->short_description) {
                $lines[] = "  {$srv->short_description}";
            }
            $lines[] = '  URL: ' . route('services.show', [$cat->slug, $srv->slug]);
        }

        return implode("\n", $lines) . "\n";
    }

    private static function renderTreatment(string $catSlug, string $serviceSlug): ?string
    {
        $cat = ServiceCategory::where('slug', $catSlug)->where('is_active', true)->first();
        if (! $cat) {
            return null;
        }
        $srv = Service::where('category_id', $cat->id)
            ->where('slug', $serviceSlug)
            ->publicVisible()
            ->with(['faqs' => fn ($q) => $q->where('is_active', true), 'specialists' => fn ($q) => $q->publicVisible()])
            ->first();

        if (! $srv) {
            return null;
        }

        $url = route('services.show', [$cat->slug, $srv->slug]);
        $lines = self::header("{$srv->title} ({$cat->title})", $url);
        $lines[] = "- **Specialty:** {$cat->title}";
        $lines[] = "- **Pricing Policy:** {$srv->formattedPrice()}";
        $lines[] = "- **Consultation / Procedure Duration:** {$srv->duration_minutes} minutes";
        $lines[] = '- **International Eligibility:** ' . ($srv->is_international_eligible ? 'Available for MAXCARE INTERNATIONAL patients' : 'Local clinical consultation');
        $lines[] = '';
        if ($srv->short_description) {
            $lines[] = '## Overview';
            $lines[] = $srv->short_description;
            $lines[] = '';
        }
        if ($srv->full_details) {
            $lines[] = trim(strip_tags($srv->full_details));
            $lines[] = '';
        }
        if ($srv->patient_suitability) {
            $lines[] = '## Patient Suitability';
            $lines[] = $srv->patient_suitability;
            $lines[] = '';
        }
        if ($srv->risks_and_limitations) {
            $lines[] = '## Risks & Clinical Limitations';
            $lines[] = $srv->risks_and_limitations;
            $lines[] = '';
        }
        if ($srv->aftercare_notes) {
            $lines[] = '## Recovery & Aftercare';
            $lines[] = $srv->aftercare_notes;
            $lines[] = '';
        }
        if ($srv->specialists->isNotEmpty()) {
            $lines[] = '## Treating Specialists';
            foreach ($srv->specialists as $doc) {
                $lines[] = "- **{$doc->name}** ({$doc->title}) — " . route('doctors.show', $doc->slug);
            }
            $lines[] = '';
        }
        if ($srv->faqs->isNotEmpty()) {
            $lines[] = '## Treatment FAQs';
            foreach ($srv->faqs as $faq) {
                $lines[] = "### {$faq->question}";
                $lines[] = $faq->answer;
                $lines[] = '';
            }
        }

        return implode("\n", $lines) . "\n";
    }

    private static function renderDoctorsIndex(): string
    {
        $lines = self::header('Our Specialists — Maxcare Clinics', route('doctors.index'));
        foreach (Specialist::publicVisible()->with('services:id,title,slug')->orderBy('display_order')->get() as $doc) {
            $lines[] = "## {$doc->name}";
            $lines[] = "- **Title:** {$doc->title}";
            $lines[] = "- **Qualifications:** {$doc->qualification_summary}";
            if ($doc->pmdc_number) {
                $lines[] = "- **PMDC Reg:** {$doc->pmdc_number}";
            }
            if ($doc->specialization) {
                $lines[] = "- **Specialization:** {$doc->specialization}";
            }
            $lines[] = '- **Profile URL:** ' . route('doctors.show', $doc->slug);
            $lines[] = '';
        }

        return implode("\n", $lines) . "\n";
    }

    private static function renderDoctor(string $slug): ?string
    {
        $doc = Specialist::where('slug', $slug)
            ->publicVisible()
            ->with(['services' => fn ($q) => $q->publicVisible()->with('category')])
            ->first();

        if (! $doc) {
            return null;
        }

        $lines = self::header("{$doc->name} — {$doc->title}", route('doctors.show', $doc->slug));
        $lines[] = "- **Qualifications:** {$doc->qualification_summary}";
        if ($doc->pmdc_number) {
            $lines[] = "- **PMDC Registration:** {$doc->pmdc_number}";
        }
        if ($doc->specialization) {
            $lines[] = "- **Specialization:** {$doc->specialization}";
        }
        if ($doc->availability_summary) {
            $lines[] = "- **Availability:** {$doc->availability_summary}";
        }
        $lines[] = '';
        if ($doc->bio) {
            $lines[] = '## Clinical Biography';
            $lines[] = $doc->bio;
            $lines[] = '';
        }
        if ($doc->services->isNotEmpty()) {
            $lines[] = '## Procedures Performed';
            foreach ($doc->services as $srv) {
                $url = $srv->category ? route('services.show', [$srv->category->slug, $srv->slug]) : route('services.index');
                $lines[] = "- **{$srv->title}** ({$srv->formattedPrice()}) — {$url}";
            }
        }

        return implode("\n", $lines) . "\n";
    }

    private static function renderTransformations(): string
    {
        $lines = self::header('Patient Transformations — Maxcare Clinics', route('transformations.index'));
        $lines[] = '> All published clinical transformations have documented written patient consent and clinical verification. Individual outcomes vary.';
        $lines[] = '';
        $cases = BeforeAfterCase::publicVisible()->with('category')->orderBy('display_order')->get();
        foreach ($cases as $case) {
            $lines[] = "- **{$case->title}**" . ($case->category ? " [{$case->category->title}]" : '') . ($case->summary ? " — {$case->summary}" : '');
        }

        return implode("\n", $lines) . "\n";
    }

    private static function renderTestimonials(): string
    {
        $lines = self::header('Patient Testimonials — Maxcare Clinics', route('testimonials.index'));
        foreach (Testimonial::published()->latest()->take(25)->get() as $t) {
            $lines[] = "- \"{$t->quote}\" — **{$t->display_name}**" . ($t->treatment_label ? " ({$t->treatment_label})" : '');
        }

        return implode("\n", $lines) . "\n";
    }

    private static function renderCampsIndex(): string
    {
        $lines = self::header('Medical & Dental Camps — Maxcare Clinics', route('camps.index'));
        $camps = Camp::publicVisible()->orderBy('start_date')->get();
        if ($camps->isEmpty()) {
            $lines[] = 'No active public medical camps scheduled at this time. Check back for upcoming community outreach camps.';
        } else {
            foreach ($camps as $camp) {
                $lines[] = "## {$camp->title}";
                $lines[] = "- **City / Venue:** {$camp->venue_name}, {$camp->city}";
                $lines[] = '- **Dates:** ' . $camp->start_date?->format('Y-m-d') . ' to ' . $camp->end_date?->format('Y-m-d');
                $lines[] = '- **Registration URL:** ' . route('camps.register', $camp->slug);
                $lines[] = '';
            }
        }

        return implode("\n", $lines) . "\n";
    }

    private static function renderCamp(string $slug): ?string
    {
        $camp = Camp::where('slug', $slug)->publicVisible()->first();
        if (! $camp) {
            return null;
        }

        $lines = self::header($camp->title, route('camps.show', $camp->slug));
        $lines[] = "- **Camp Reference:** {$camp->code}";
        $lines[] = "- **City:** {$camp->city}";
        $lines[] = "- **Venue:** {$camp->venue_name} — {$camp->venue_address}";
        $lines[] = '- **Dates:** ' . $camp->start_date?->format('Y-m-d') . ' to ' . $camp->end_date?->format('Y-m-d');
        $lines[] = '- **Daily Hours:** ' . substr((string) $camp->start_time, 0, 5) . ' – ' . substr((string) $camp->end_time, 0, 5);
        $lines[] = '- **Public Registration:** ' . route('camps.register', $camp->slug);
        if ($camp->description) {
            $lines[] = '';
            $lines[] = $camp->description;
        }

        return implode("\n", $lines) . "\n";
    }

    private static function renderInternationalHome(string $phone, string $email): string
    {
        $lines = self::header('MAXCARE INTERNATIONAL — Overseas Patient Care', route('international.index'));
        $lines[] = 'Integrated overseas patient coordination for dental implants, veneers, aesthetic dermatology, and hair restoration in Rawalpindi, Pakistan (35 minutes from Islamabad International Airport).';
        $lines[] = '';
        $lines[] = '## International Patient Pages';
        $lines[] = '- [International Treatment Directory](' . route('international.treatments') . ')';
        $lines[] = '- [How It Works (10-Step Journey)](' . route('international.how-it-works') . ')';
        $lines[] = '- [Request a Preliminary Quotation](' . route('international.enquire') . ')';
        $lines[] = '- [Book an International Consultation](' . route('international.consultation') . ')';
        $lines[] = '- [Travel & Accommodation Guidance](' . route('international.travel') . ')';
        $lines[] = '- [International Patient FAQs](' . route('international.faqs') . ')';
        $lines[] = "- Direct Desk: {$phone} | {$email}";

        return implode("\n", $lines) . "\n";
    }

    private static function renderInternationalTreatments(): string
    {
        $lines = self::header('MAXCARE INTERNATIONAL — Treatment Directory', route('international.treatments'));
        foreach (Service::with('category')->publicVisible()->where('is_international_eligible', true)->orderBy('display_order')->get() as $srv) {
            $url = $srv->category ? route('services.show', [$srv->category->slug, $srv->slug]) : route('international.enquire');
            $lines[] = "- **{$srv->title}** [{$srv->category?->title}] — {$srv->formattedPrice()} | {$url}";
        }

        return implode("\n", $lines) . "\n";
    }

    private static function renderInternationalHowItWorks(): string
    {
        $lines = self::header('MAXCARE INTERNATIONAL — How It Works', route('international.how-it-works'));
        $steps = [
            '1. Submit online enquiry with clinical concerns and preferred travel window.',
            '2. Receive unique enquiry reference number (not a confirmed appointment or diagnosis).',
            '3. Upload X-rays, CBCT scans, or clinical photographs to the encrypted private vault.',
            '4. Authorized clinician reviews records.',
            '5. Arrange initial call or video/phone consultation (Pakistan Standard Time + visitor local time).',
            '6. Clinician-verified preliminary treatment estimate prepared.',
            '7. Coordinate travel, Islamabad airport arrival, and stay guidance.',
            '8. In-person clinical assessment at Maxcare Clinics Rawalpindi.',
            '9. Treatment delivered where clinically appropriate.',
            '10. Post-treatment remote and local follow-up.',
        ];
        foreach ($steps as $s) {
            $lines[] = $s;
        }

        return implode("\n", $lines) . "\n";
    }

    private static function renderInternationalTravel(): string
    {
        $lines = self::header('MAXCARE INTERNATIONAL — Travel & Accommodation', route('international.travel'));
        $resources = InternationalTravelResource::where('is_published', true)->orderBy('display_order')->get();
        foreach ($resources as $res) {
            $partner = $res->is_verified_partner ? ' [Verified Partner]' : ' [General Information — Not an Official Partner]';
            $lines[] = "- **{$res->name}** ({$res->resource_type}){$partner} — " . ($res->summary ?: $res->city);
        }

        return implode("\n", $lines) . "\n";
    }

    private static function renderInternationalFaqs(): string
    {
        $lines = self::header('MAXCARE INTERNATIONAL — Patient FAQs', route('international.faqs'));
        foreach (Faq::published()->where('scope', 'international')->orderBy('display_order')->get() as $faq) {
            $lines[] = "## {$faq->question}";
            $lines[] = $faq->answer;
            $lines[] = '';
        }

        return implode("\n", $lines) . "\n";
    }

    private static function renderContact(string $address, string $phone, string $email, array $hours, bool $intl): string
    {
        $title = $intl ? 'Contact MAXCARE INTERNATIONAL Desk' : 'Contact Maxcare Clinics Rawalpindi';
        $url = $intl ? route('international.contact') : route('contact.index');
        $lines = self::header($title, $url);
        $lines[] = "- **Address:** {$address}";
        $lines[] = "- **Mobile / WhatsApp:** {$phone}";
        $lines[] = "- **Email:** {$email}";
        $lines[] = "- **Verified Operating Hours:** {$hours['open_summary']} ({$hours['closed_summary']})";

        return implode("\n", $lines) . "\n";
    }

    private static function renderBooking(string $address, string $phone, array $hours): string
    {
        $lines = self::header('Book an Appointment — Maxcare Clinics', route('booking.index'));
        $lines[] = "- **Clinic Hours:** {$hours['open_summary']} ({$hours['closed_summary']})";
        $lines[] = "- **Address:** {$address}";
        $lines[] = "- **Direct Desk:** {$phone}";
        $lines[] = '- **Live Slot Availability API:** ' . url('/api/v1/public/slots?date=' . now()->addDay()->toDateString());
        $lines[] = '- **Online Booking Portal:** ' . route('booking.index');

        return implode("\n", $lines) . "\n";
    }

    private static function renderLegalPage(string $slug, string $canonicalUrl): string
    {
        $page = CmsPage::published()->where('slug', $slug)->first();
        $title = $page?->title ?: ucwords(str_replace('-', ' ', $slug));
        $lines = self::header($title, $canonicalUrl);
        if ($page?->body_html) {
            $lines[] = trim(strip_tags($page->body_html));
        } else {
            $lines[] = 'Published legal governance document for Maxcare Clinics Rawalpindi.';
        }

        return implode("\n", $lines) . "\n";
    }
}
