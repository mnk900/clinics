# 01 — Current System Audit: Maxcare Clinics Web Platform

**Audit Date:** December 24, 2026  
**Live Production URL:** https://maxcareclinics.pk/  
**Repository Path:** `c:\xampp\htdocs\maxcare_clinic`  
**Audit Scope:** Full-stack discovery, live-vs-repository functional audit, infrastructure, dependencies, SEO, performance, and technical debt (Read-Only Assessment — No Production Code Modified).

---

## 1. Executive Summary

The existing **Maxcare Clinics** platform is a custom **Laravel 12.69.2** monolithic web application hosted on **Hostinger (hPanel / hCDN, PHP 8.3.38)** with a **MySQL/MariaDB** database. It provides a public marketing portal, a 4-step appointment request wizard, and an internal staff administration dashboard.

While the underlying **Laravel 12** foundation is modern and viable to retain, the current implementation exhibits **critical security exposures, broken clinical scheduling logic, severe content/data contradictions on the live website, zero RBAC enforcement, missing patient portal/EHR capabilities, and significant UI/UX and SEO gaps**.

### Key Headline Findings
| Severity | Category | Finding |
|---|---|---|
| **CRITICAL** | Security | Live production `/login` publicly prints default admin credentials (`admin@maxcareclinics.pk` / `password`). |
| **CRITICAL** | Security | `spatie/laravel-permission` is installed and seeded with 4 roles, but **zero authorization checks** exist—any authenticated user has full Super Admin access. |
| **CRITICAL** | Functional | **4 conflicting operating-hour schedules** exist across live DB settings (`Sat–Thu 10 AM – 10 PM, Fri Closed`), hardcoded views (`Mon–Sat 10 AM – 8 PM`), JSON-LD, and `AppointmentBookingService` (which allows Friday bookings and blocks Sundays & 8–10 PM). |
| **CRITICAL** | Functional | `AppointmentBookingService::createAppointment()` performs **zero conflict, capacity, duration, or lockout verification**—allowing double-booking and arbitrary slot submission. |
| **HIGH** | Content / Trust | All 4 live treatments display **`PKR 0`**, two published specialty categories have **0 services**, `Before & After` renders empty, specialist bios contain typos (`Dr. Laviz Noor` vs `Dr. Laviza Noor`), and unverified absolute claims (`3,500+ FUE Transplants`, `100% Natural Smile Designs`) appear despite 0 listed hair/dermatology specialists. |
| **HIGH** | Security | Unrestricted `.svg` uploads moved directly to `public/uploads/` enable **Stored XSS**; CSV export is vulnerable to **Formula Injection**; `POST /login` has **no rate limiting**. |
| **HIGH** | Compliance | `Privacy Policy`, `Terms of Service`, and `Medical Disclaimer` links all point to `#` despite collecting patient PII & medical history notes in plaintext. |
| **MEDIUM** | Performance / DevOps | Production relies on **runtime Tailwind Play CDN (`cdn.tailwindcss.com`)** instead of compiled assets; `public/uploads/` contains **12 orphaned files (~9.7 MB)** tracked directly in Git; `sitemap.xml` returns HTTP 404. |

---

## 2. Technology Stack & Environment Discovery

### 2.1 Backend & Runtime
| Layer | Repository / Local XAMPP | Live Production (`maxcareclinics.pk`) |
|---|---|---|
| **Language** | PHP `^8.2` (Local XAMPP: **PHP 8.6.1 ZTS**) | **PHP 8.3.38** (exposed via `X-Powered-By`) |
| **Framework** | **Laravel Framework `v12.69.2`** | Laravel 12.x |
| **Authorization Package** | `spatie/laravel-permission v6.25.0` | Installed, unenforced |
| **Database Engine** | MariaDB `10.11.20` (InnoDB, `utf8mb4_unicode_ci`) | MySQL / MariaDB (Hostinger) |
| **Session / Cache / Queue** | `database` driver for all three (`sessions`, `cache`, `jobs`) | `database` session driver (`maxcare-clinics-session`) |
| **Web Server / Hosting** | Apache `2.4.72` (XAMPP) | **Hostinger (`hpanel` / `hcdn`, HTTP/3 `h3=":443"`)** |
| **Mail Driver** | `log` (no SMTP/transactional mail configured) | No transactional email code exists |

> **PHP 8.6 Compatibility Note:** Laravel `12.69.2` (locked in September 2026) precedes PHP `8.6.1`. Running on local XAMPP PHP 8.6 requires patching `SessionHandlerInterface` (`create_sid()`, `validateId()`) and `spl_object_hash()` in `vendor/` until `laravel/framework` is updated via Composer to an official PHP 8.6-compatible release.

### 2.2 Frontend & Asset Pipeline
| Component | Actual Runtime Usage | Status |
|---|---|---|
| **Tailwind CSS** | Loaded at runtime via `<script src="https://cdn.tailwindcss.com"></script>` (v3.4 Play CDN) | **Anti-pattern in production** (JIT compilation on every page load, render-blocking, requires relaxed CSP). |
| **Alpine.js** | `https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js` (unpinned `3.x.x` floating version, no SRI hash) | Functional, but unpinned CDN supply-chain risk. |
| **Lucide Icons** | `https://unpkg.com/lucide@latest` (unpinned `@latest`, no SRI hash) | Supply-chain & breaking-change risk. |
| **Google Fonts** | `Inter` and `Outfit` via `fonts.googleapis.com` | Standard external font loading. |
| **Vite + Tailwind v4 (`package.json`)** | `vite ^7.0.7`, `@tailwindcss/vite ^4.0.0`, `axios ^1.11.0`, `resources/css/app.css`, `resources/js/app.js` | **Completely unused**—no active Blade view calls `@vite()`. Only the unused Laravel default `welcome.blade.php` references `@vite`. |

---

## 3. Current Application Architecture

The application follows a **classic Laravel MVC architecture** with one thin service class (`AppointmentBookingService`), Blade server-rendered templates, and two JSON endpoints under `routes/web.php` (no separate `routes/api.php`, no FormRequest classes, no Policies, no Events/Listeners, no Notifications/Mailables, no Repositories, and no scheduled jobs).

```mermaid
flowchart TB
    Browser["Patient / Staff Browser"]
    CDN["Hostinger hCDN / Apache Front Controller (public/index.php)"]
    WebRoutes["routes/web.php (38 routes)"]
    PubCtrl["Public Controllers (Home, Service, Booking, Inquiry, Auth)"]
    AdminCtrl["Admin Controllers (Dashboard, Appointment, BlockedSlot, Setting, Service, Doctor, Gallery)"]
    BookingSvc["AppointmentBookingService (Slot Calc + WhatsApp URL Builder)"]
    Models["Eloquent Models (10 Models, all $guarded = [])"]
    DB[("MySQL / MariaDB (maxcare_clinic - 23 tables)")]
    Disk["public/uploads/* (Raw Direct File Moves)"]
    ExtCDN["External CDNs (Tailwind Play, Alpine, Lucide, Google Fonts, Google Maps)"]
    WA["WhatsApp Click-to-Chat (wa.me deep link)"]

    Browser --> CDN --> WebRoutes
    Browser -.-> ExtCDN
    Browser -.-> WA
    WebRoutes --> PubCtrl
    WebRoutes -->|"middleware: auth ONLY (no RBAC)"| AdminCtrl
    PubCtrl --> BookingSvc
    PubCtrl --> Models
    AdminCtrl --> Models
    BookingSvc --> Models
    Models --> DB
    AdminCtrl --> Disk
```

### Architectural Observations
- **Global View Composer Overhead:** `AppServiceProvider::boot()` executes `Schema::hasTable('clinic_settings')` followed by `ClinicSetting::all()->pluck('value', 'key')` on **every single HTTP request and Artisan command**, bypassing the cache layer that `ClinicSetting::getValue()` already implements.
- **No Separation of Concerns:** Validation, file uploads, business logic, and persistence live directly inside controllers. Zero `FormRequest`, `Policy`, `Resource`, `Action`, `Event`, or `Notification` classes exist.
- **No Automated Verification Suite:** Only Laravel's default `tests/Unit/ExampleTest.php` and `tests/Feature/ExampleTest.php` exist (2 trivial assertions, 0% business logic coverage).

---

## 4. Complete Route Inventory (38 Registered Routes)

### 4.1 Public Routes (12 Application Routes)
| Method | URI | Name | Controller@Action | Middleware |
|---|---|---|---|---|
| `GET` | `/` | `home` | `HomeController@index` | `web` |
| `GET` | `/services` | `services.index` | `ServiceController@index` | `web` |
| `GET` | `/services/{category:slug}` | `services.category` | `ServiceController@category` | `web` |
| `GET` | `/services/{category:slug}/{service:slug}` | `services.show` | `ServiceController@show` | `web` |
| `GET` | `/booking` | `booking.index` | `BookingController@index` | `web` |
| `GET` | `/api/booking/available-slots` | `booking.slots` | `BookingController@availableSlots` | `web` |
| `POST` | `/api/booking/store` | `booking.store` | `BookingController@store` | `web`, `throttle:6,1` |
| `POST` | `/inquiry/store` | `inquiry.store` | `InquiryController@store` | `web`, `throttle:6,1` *(No UI form exists)* |
| `GET` | `/login` | `login` | `AuthController@showLoginForm` | `web` |
| `POST` | `/login` | *(unnamed)* | `AuthController@login` | `web` *(No throttle!)* |
| `POST` | `/logout` | `logout` | `AuthController@logout` | `web` |
| `GET` | `/up` | *(health)* | Laravel Health Check | `web` |

### 4.2 Protected Admin Routes (24 Routes — Protected ONLY by `auth`)
| Method | URI | Name | Controller@Action |
|---|---|---|---|
| `GET` | `/admin` | `admin.dashboard` | `Admin\DashboardController@index` |
| `GET` | `/admin/appointments` | `admin.appointments.index` | `Admin\AppointmentAdminController@index` |
| `POST` | `/admin/appointments/{appointment}/status` | `admin.appointments.status` | `Admin\AppointmentAdminController@updateStatus` |
| `GET` | `/admin/appointments/export` | `admin.appointments.export` | `Admin\AppointmentAdminController@exportCsv` |
| `GET` | `/admin/blocked-slots` | `admin.blocked-slots.index` | `Admin\BlockedSlotAdminController@index` |
| `POST` | `/admin/blocked-slots` | `admin.blocked-slots.store` | `Admin\BlockedSlotAdminController@store` |
| `DELETE` | `/admin/blocked-slots/{blockedSlot}` | `admin.blocked-slots.destroy` | `Admin\BlockedSlotAdminController@destroy` |
| `GET` | `/admin/settings` | `admin.settings.index` | `Admin\ClinicSettingAdminController@index` |
| `POST` | `/admin/settings` | `admin.settings.update` | `Admin\ClinicSettingAdminController@update` |
| `GET` | `/admin/services` | `admin.services.index` | `Admin\ServiceAdminController@index` |
| `POST` | `/admin/services` | `admin.services.store` | `Admin\ServiceAdminController@store` |
| `PUT` | `/admin/services/{service}` | `admin.services.update` | `Admin\ServiceAdminController@update` |
| `POST` | `/admin/services/{service}/toggle-status` | `admin.services.toggle-status` | `Admin\ServiceAdminController@toggleStatus` |
| `DELETE` | `/admin/services/{service}` | `admin.services.destroy` | `Admin\ServiceAdminController@destroy` |
| `GET` | `/admin/doctors` | `admin.doctors.index` | `Admin\DoctorAdminController@index` |
| `POST` | `/admin/doctors` | `admin.doctors.store` | `Admin\DoctorAdminController@store` |
| `PUT` | `/admin/doctors/{specialist}` | `admin.doctors.update` | `Admin\DoctorAdminController@update` |
| `POST` | `/admin/doctors/{specialist}/toggle-status` | `admin.doctors.toggle-status` | `Admin\DoctorAdminController@toggleStatus` |
| `DELETE` | `/admin/doctors/{specialist}` | `admin.doctors.destroy` | `Admin\DoctorAdminController@destroy` |
| `GET` | `/admin/gallery` | `admin.gallery.index` | `Admin\GalleryAdminController@index` |
| `POST` | `/admin/gallery` | `admin.gallery.store` | `Admin\GalleryAdminController@store` |
| `PUT` | `/admin/gallery/{beforeAfterCase}` | `admin.gallery.update` | `Admin\GalleryAdminController@update` |
| `POST` | `/admin/gallery/{beforeAfterCase}/toggle-status` | `admin.gallery.toggle-status` | `Admin\GalleryAdminController@toggleStatus` |
| `DELETE` | `/admin/gallery/{beforeAfterCase}` | `admin.gallery.destroy` | `Admin\GalleryAdminController@destroy` |

*(Plus 2 framework-registered local filesystem routes: `GET|PUT /storage/{path}` from `FilesystemServiceProvider`.)*

---

## 5. Critical Functional & Content Discrepancies (Live Production Audit)

### 5.1 Conflicting Clinic Operating Hours (4 Contradictory Sources)
| Location | Displayed / Enforced Schedule | Conflict |
|---|---|---|
| **Live DB `clinic_settings`** (Header bar, Footer, Location card) | `Saturday–Thursday: 10:00 AM – 10:00 PM`, **`Friday: Closed`** | Actual intended clinic hours. |
| **Hardcoded Views** (`home.blade.php:87`, `booking/index.blade.php:25,135`, `services/show.blade.php:89`) | `Mon – Sat: 10:00 AM – 8:00 PM. Sundays Closed.` | Contradicts header/footer on the **same page**! |
| **JSON-LD Schema** (`layouts/app.blade.php:76-88`) | `Monday–Saturday, 10:00–20:00` | Sends wrong operating hours to Google Search. |
| **Booking Engine** (`AppointmentBookingService.php:23-35,111`) | Blocks **Sunday**, **allows Friday**, only serves `10:00–19:30`. Never reads `clinic_hours` table. | **Verified live on 2026-12-24:** `GET /api/booking/available-slots?date=2026-12-25` (Friday) returns `available: true`; `date=2026-12-27` (Sunday) returns `available: false`! |

### 5.2 Zero Treatment Prices (`PKR 0`) & Catalog Defects on Live Site
Live `https://maxcareclinics.pk/services` lists only 4 treatments—all under `Advanced Dental Care`—and **all 4 display `PKR 0`**:
1. `Surgical Procedure` — **`PKR 0`** (slug: `surgical-procedure-Oddo`)
2. `Operative & Endodontic Procedures` — **`PKR 0`** (slug: `operative-endodontic-procedures-7Ux8`)
3. `Paediatric Procedures` — **`PKR 0`** (slug: `paediatric-procedures-zqkO`)
4. `Prostodontic Procedures` — **`PKR 0`** *(spelling error: missing `h` in "Prosthodontic")* (slug: `prostodontic-procedures-jGGe`)

Meanwhile, `Aesthetics & Dermatology` and `Hair Restoration` categories are rendered publicly with **zero treatments** inside them, and `layouts/app.blade.php` footer hardcodes links to `Hollywood Smile Design`, `3D Titanium Implants`, `Medical HydraFacial MD`, `Botox & Dermal Fillers`, `FUE Sapphire Hair Transplant`, and `PRP Hair Regrowth Therapy`—none of which exist as live treatments.

### 5.3 Inconsistent Specialist Information & Specialty Mismatch
Live production lists 4 dental/maxillofacial specialists (`Dr. Murtaza Rahber`, `Dr. Syed Siraj Ahmad`, `Dr. Tanveer Ahmed`, `Dr. Laviza Noor`):
- **Name Typo:** Card heading reads `Dr. Laviza Noor`, while bio reads **`Dr. Laviz Noor`**.
- **Name Variance:** Card heading reads `Dr. Syed Siraj Ahmad`, while bio alternates between `Dr. Siraj Ahmad` and `Dr. Siraj`.
- **Capitalization Drift:** `De’Montmorency College of Dentistry` vs `de’Montmorency College of Dentistry`.
- **Credential Clarity:** `Dr. Murtaza Rahber` badge lists `Certified Laser Specialist`, which is not substantiated in his bio; FCPS "training" vs "qualified specialist" phrasing should be standardized with PMDC registration numbers.
- **Clinical Scope Mismatch:** All 4 live doctors are dental/OMFS clinicians, yet the site markets Dermatology, Plastic Surgery, and Hair Transplants with **zero listed dermatologists or hair surgeons**. Furthermore, `specialists` have **no database link to `service_categories` or `services`**, so any doctor can be booked for any procedure.

### 5.4 Broken Contact & WhatsApp Formatting on Live Site
- Live site displays **`WhatsApp: ++92 300 0559132`** (double `++` caused by `home.blade.php:406` hardcoding `+` before a DB value that already starts with `+92` and contains spaces, producing malformed `https://wa.me/+92 300 0559132` URLs).
- Google Maps embed URL in `clinic_settings` uses a placeholder hex CID (`0x38df949c8f000000:0x0`) and corrupted coordinates (`73.0642` in map vs `73.0664` in JSON-LD).

### 5.5 Unverified Public Claims & Missing Legal Pages
- Hardcoded hero stats (`home.blade.php:27-40`): `3,500+ Successful FUE Transplants`, `100% Natural Smile Designs` (absolute outcome guarantee—high clinical/regulatory liability), `12+ Yrs Clinical Excellence`, `No waiting queue`, and `Dedicated patient parking and valet assistance available`.
- `Privacy Policy`, `Terms of Service`, and `Medical Disclaimer` footer links all point to `#`.
- Live `#gallery` section renders dark container headers and disclaimer text with **0 transformation cases**.

---

## 6. Integrations, Hosting, SEO & Performance Audit

### 6.1 Integrations Status
| Integration | Current State | Gaps |
|---|---|---|
| **WhatsApp** | Client-side `https://wa.me/{number}?text=...` link only (`AppointmentBookingService::buildWhatsAppUrl`) | No WhatsApp Business Cloud API; no automated booking confirmation, reminder, or two-way sync; breaks when number has `+`/spaces. |
| **Email** | `MAIL_MAILER=log`; zero `Mailable` or `Notification` classes exist | Patients and staff receive **zero** email confirmations, reminders, or inquiry alerts. |
| **SMS** | None | No OTP verification, appointment reminders, or local Pakistan SMS gateway (e.g., Jazz/Telenor/Zong/Twilio). |
| **Payments** | None | No consultation fee / deposit checkout (JazzCash, EasyPaisa, PayFast, Stripe). |
| **Analytics / Tracking** | None | No GA4, GTM, Meta Pixel, or consent banner. |

### 6.2 SEO Implementation Audit
- **Present:** Basic `<title>`, `<meta name="description">`, single `MedicalClinic` JSON-LD block in `layouts/app.blade.php`, canonical link, and open `robots.txt`.
- **Defects:**
  1. `/sitemap.xml` returns **HTTP 404** (no XML sitemap exists).
  2. **Zero OpenGraph (`og:*`) or Twitter Card meta tags**—social/WhatsApp link shares render without previews.
  3. **Hardcoded canonical domain** (`https://maxcareclinics.pk{{ request()->getPathInfo() }}`) ignores query/staging contexts.
  4. **Inaccurate JSON-LD:** Hardcodes `Monday–Saturday 10:00–20:00`, `PlasticSurgery`/`Dermatology`, and uses `site_logo` as `image` rather than clinic photography. Missing `Physician`, `MedicalProcedure`, `FAQPage`, and `BreadcrumbList` schemas.
  5. **Polluted URL slugs:** `ServiceAdminController::store()` appends random 4-character hashes (`-Oddo`, `-jGGe`) to every slug, hurting URL readability and SEO permanence.
  6. **Thin/missing content:** Service detail pages have no FAQs, preparation/aftercare guides, recovery timelines, or doctor attribution.

### 6.3 Performance Audit
- **Render-Blocking Runtime Tailwind Compiler:** `https://cdn.tailwindcss.com` downloads and parses the full Tailwind JIT engine in the browser on every load, causing FOUC/CLS and ~300 KB+ JS overhead.
- **Unoptimized Uploaded Assets:** `public/uploads/` holds **18 PNG screenshots totaling 14.88 MB** (individual files up to **1.85 MB**), served without WebP conversion, resizing, compression, or `loading="lazy"`.
- **Uncached Per-Request DB Queries:** `AppServiceProvider::boot()` runs `Schema::hasTable()` + `SELECT * FROM clinic_settings` on every request; `layouts/app.blade.php` additionally calls `ClinicSetting::getValue()` 6 times per render.
- **No Response / Fragment Caching or CDN Cache Headers:** Dynamic responses return `Cache-Control: no-cache, private` with `x-hcdn-cache-status: DYNAMIC`.

---

## 7. Unused, Duplicated, Obsolete & Problematic Code

| Item | Location | Issue |
|---|---|---|
| **Unused Vite/Tailwind v4 Stack** | `package.json`, `vite.config.js`, `resources/css/app.css`, `resources/js/app.js`, `resources/views/welcome.blade.php` | Entire frontend build pipeline is dead code while templates use Tailwind 3.4 CDN. |
| **Dead `ClinicHour` Model & Table** | `app/Models/ClinicHour.php`, `clinic_hours` table, unused import in `AppointmentBookingService.php:7` | Migrated and seeded, never queried or editable in Admin UI. |
| **Orphaned Inquiry Backend** | `InquiryController@store`, `POST /inquiry/store`, `DashboardController` `$recentInquiries` | No contact/inquiry form exists in any public view, and no inquiry inbox UI exists in Admin. |
| **Dead Upload Assets in Git** | `public/uploads/*` (12 of 18 files unreferenced in DB = ~9.7 MB) | Controllers never delete previous files on update/delete; uploads are committed into Git history. |
| **Unused Static Assets & Files** | `database/database.sqlite` (0 bytes), `public/images/logo.svg`, `public/images/logo-light.svg`, `.phpunit.result.cache` | Leftover boilerplate artifacts. |
| **Misleading Route-Model Binding** | `routes/web.php:22-23` vs `ServiceController.php:17,25` | Route declares `{category:slug}/{service:slug}` while controller accepts `string $categorySlug, string $serviceSlug` and re-queries manually. |
| **Invalid HTML Attribute** | `resources/views/booking/index.blade.php:60` | `<div x-show="step === 1" space-y-6">` — `space-y-6` is outside a `class` attribute. |
| **Broken Homepage Quick-Booking Form** | `resources/views/home.blade.php:58-89` | `category` param is ignored by `booking.index`; `<input type="date">` lacks a `name` attribute so the date is never submitted. |
| **Inconsistent Admin Brand Palette** | `admin/services`, `admin/doctors`, `admin/gallery`, `admin/appointments` | Mixes leftover **teal** buttons/badges with the **red/rose** Maxcare palette. |
| **Zero-Price Fallback** | `home.blade.php`, `services/*.blade.php`, `booking/index.blade.php` | `number_format($service->starting_price ?? 0)` displays `PKR 0` whenever price is null. |

---

## 8. Dependencies & Licensing Assessment

- **Production Composer Packages:** 72 packages total in `composer.lock`.
  - **MIT:** 62 packages (including `laravel/framework v12.69.2`, `spatie/laravel-permission v6.25.0`, `guzzlehttp/guzzle`, `monolog`, `nesbot/carbon`, `symfony/*`).
  - **BSD-3-Clause:** 7 packages (`league/commonmark`, `league/config`, `nikic/php-parser`, `tijsverkoyen/css-to-inline-styles`, `vlucas/phpdotenv`).
  - **Apache-2.0:** 1 package (`phpoption/phpoption`).
  - **Tri-licensed (BSD-3-Clause OR GPL-2.0 OR GPL-3.0):** 2 packages (`nette/schema`, `nette/utils` — safe under **BSD-3-Clause** election).
- **Dev Composer Packages:** 35 packages (9 MIT, 26 BSD-3-Clause) — all permissive.
- **NPM Packages:** 6 devDependencies (`vite`, `tailwindcss`, `@tailwindcss/vite`, `laravel-vite-plugin`, `axios`, `concurrently`) — all MIT.
- **Licensing Verdict:** **100% commercially permissive** (zero copyleft/AGPL lock-in when electing BSD-3-Clause for `nette/*`).

---

## 9. Framework Retention & Strategic Compatibility Recommendation

### Recommendation: **Retain & Upgrade Laravel 12 (Modular Monolith + Compiled Frontend)** — Do NOT Rewrite from Scratch

| Strategy | Technical Assessment | Financial / Timeline Impact | Verdict |
|---|---|---|---|
| **Option A: Retain & Modernize Laravel 12 (Recommended)** | Keep Laravel 12 (upgrade to latest 12.x / PHP 8.4+ compatible patch), activate the already-present **Vite + Tailwind CSS** pipeline, enforce **Spatie RBAC**, introduce **Service/Action layers + Livewire 3 (or Inertia/Vue) for interactive Booking & Patient Portal**, and add REST API endpoints if mobile apps are planned later. Fully compatible with Hostinger VPS/Cloud or standard PHP hosting. | **Lowest cost & fastest time-to-value (40–60% cheaper than rewrite).** Reuses existing DB, Laravel conventions, Spatie tables, and Blade templates while refactoring technical debt incrementally in phases. | **RECOMMENDED** |
| **Option B: Full Rewrite (e.g., Next.js + Separate Node/NestJS Backend)** | Requires building two separate deployments, rewriting auth/ORM/admin CRUD from scratch, higher DevOps complexity, and migrating off Hostinger PHP shared/cloud hosting. | **2.5x–3x development cost & timeline**, higher monthly infrastructure spend, zero clinical advantage at clinic scale. | Not recommended |
| **Option C: Hybrid Architecture (Laravel 12 Core + Headless API + SPA/Mobile)** | Laravel 12 serves SEO-critical public marketing pages via Blade/SSR + Admin Panel (Filament v3/v4 or modernized Blade/Livewire) + Sanctum REST API for Patient Portal & future mobile app. | **Moderate cost (+20–30% over Option A)**; ideal Phase 3–4 evolution once patient portal & tele-consultation scale. | **Recommended Evolution Path (Phase 3+)** |

### Summary Decision
**Retain Laravel 12** as a **Modular Monolith** with:
1. **Compiled Vite + Tailwind CSS + Alpine.js/Livewire** (eliminating CDN JIT overhead and enabling strict CSP).
2. **Upgraded Composer dependencies** targeting PHP 8.3/8.4 LTS (or PHP 8.6 once Laravel officially releases 8.6 support).
3. **Structured modular boundaries** (`ClinicalCatalog`, `Scheduling`, `PatientPortal`, `Communications`, `Compliance`, `AdminCMS`) with Sanctum API readiness for future mobile/telehealth expansion.
