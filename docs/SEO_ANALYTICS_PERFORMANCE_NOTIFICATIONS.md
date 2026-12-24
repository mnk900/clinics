# MAXCARE CLINICS — SEO, Analytics, Performance & Notification Architecture

## 1. Technical & Local SEO
- **Dynamic Metadata & Canonicalization:** Per-page dynamic `<title>`, `<meta name="description">`, `<link rel="canonical">`, Open Graph (`og:*`), and Twitter Cards across all CMS pages, specialties, individual treatments, specialists, camps, and legal pages.
- **Local SEO (Rawalpindi):** Verified clinic address (Satellite Town, Chandni Chowk, Rawalpindi), verified operating hours, and clean Local SEO defaults targeting **Dentist in Rawalpindi**, **Dental Clinic Rawalpindi**, **Dental Implants Rawalpindi**, **Dermatology Rawalpindi**, **Hair Transplant Rawalpindi**, and **Aesthetic Clinic Rawalpindi**—with internal cross-linking across departments and zero misleading geographic or medical claims.
- **Structured Data & Discovery:** Dynamic `@id`-linked JSON-LD graph (`Organization`, `MedicalClinic`/`LocalBusiness`, `WebSite`, `WebPage`, `BreadcrumbList`, `Physician`, `Service`, `MedicalProcedure`, `FAQPage`), auto-generated `/sitemap.xml` (cached `max-age=300`), editable `/robots.txt`, and semantic breadcrumbs.
- **Redirect Management (`seo_redirects`):** Admin-managed `301`/`302` URL redirect rules (`Admin → Website Management`), cached via `SeoRedirect::activeMap()`, hit-tracked, and protected against open redirects and redirect loops (`SeoRedirectMiddleware`).

## 2. Privacy-Safe Google Analytics 4 (GA4)
- Configured in **Admin → System Settings** (`ga4_measurement_id`). Initializes GA4 with `anonymize_ip: true`, `allow_google_signals: false`, and `allow_ad_personalization_signals: false`.
- `public/js/maxcare-analytics.js` (minified to `.min.js`) tracks all 7 required non-PII events:
  1. `phone_click`
  2. `whatsapp_click`
  3. `appointment_request`
  4. `enquiry_submitted`
  5. `international_quote_request`
  6. `treatment_page_engagement`
  7. `camp_registration`
- **Strict Zero-PII/PHI Scrubber:** `sanitizePayload()` strips any field matching sensitive keys (`name`, `phone`, `email`, `mrn`, `medical`, `diagnosis`, `notes`, etc.) or email/phone regex patterns prior to dispatching `gtag('event', ...)`.

## 3. Performance & Core Web Vitals
- **Image Compression & Modern Formats:** `MediaUploadService::storePublicImage()` compresses uploaded images, strips EXIF metadata, and automatically generates `.webp` and `.avif` siblings (where PHP GD supports them). `<x-ui.image>` serves `<picture>` with `<source type="image/avif">`, `<source type="image/webp">`, explicit `width`/`height` (zero CLS), `fetchpriority="high"` for LCP hero/banner images, and `loading="lazy"` + `decoding="async"` for below-the-fold imagery.
- **Asset Minification & CDN Support:** `php artisan maxcare:minify-assets` generates `.min.css` and `.min.js` bundles (>36% smaller), served automatically with `?v=filemtime` cache-busting and optional HTTPS CDN base URL (`cdn_asset_base_url` in System Settings).
- **Caching & Queries:** Cached `ClinicSetting`, `ClinicHour`, and `SeoRedirect` maps, eager-loaded relationships across public/admin controllers, pagination on all listings, and `Cache-Control: public, max-age=300` on `/sitemap.xml`, `/robots.txt`, `/llms.txt`, and `/.well-known/mcp/server-card.json`.

## 4. Reusable Multi-Channel Notification Service
- **Channels (`NotificationDispatchService`):** Configurable **Email** (SMTP/Mail), **WhatsApp** (Meta WhatsApp Cloud API via `config('services.whatsapp')`), and **SMS** (HTTP SMS Gateway via `config('services.sms')`), individually toggleable in **Admin → Notifications**.
- **All 9 Templates Seeded & Editable:**
  1. `appointment_received` — Appointment request
  2. `appointment_confirmed` — Appointment confirmation
  3. `appointment_rescheduled` — Appointment rescheduling
  4. `international_enquiry_ack` — International enquiry (with non-binding disclaimer)
  5. `international_quotation_sent` — Quotation availability (secure portal link)
  6. `camp_registration_pass` — Camp registration acknowledgement & QR pass
  7. `camp_reminder` — 24h camp reminder (`maxcare:send-reminders`)
  8. `camp_checkin_ack` — Camp check-in acknowledgement
  9. `followup_reminder` — Patient follow-up reminder (`maxcare:send-reminders`)
- **Delivery Telemetry & PHI Hygiene:** Every dispatch is logged in `notification_logs` (`queued`, `sent`, `skipped_disabled`, `failed`, `provider_message_id`, masked recipient). Sensitive medical keys and clinical phrases (`diagnosis`, `medical history`, `allergies`, `clinical notes`, `lab results`) are automatically redacted so ordinary email/WhatsApp/SMS messages never leak PHI.
