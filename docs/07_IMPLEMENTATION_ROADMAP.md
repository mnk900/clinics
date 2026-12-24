# 07 — Implementation Roadmap & QA Strategy: Maxcare Clinics

**Total Estimated Timeline:** 10–12 Weeks (5 Structured Phases)  
**Delivery Principle:** Eliminate live security & scheduling risks immediately (Phase 0), modernize the core architecture and booking engine (Phase 1–2), then launch patient engagement, portal, and growth capabilities (Phase 3–4)—with automated QA gates at every phase.

---

## Roadmap Overview

```mermaid
flowchart LR
    P0["Phase 0: Emergency Security & Live Data Fix (Week 1)"]
    P1["Phase 1: Core Architecture, RBAC & Booking Engine (Weeks 2-4)"]
    P2["Phase 2: Premium UI/UX, Design System, CMS & SEO (Weeks 5-7)"]
    P3["Phase 3: Patient Portal, Records & Notifications (Weeks 8-10)"]
    P4["Phase 4: Telehealth, Payments, Analytics & Scale (Weeks 11-12)"]

    P0 --> P1 --> P2 --> P3 --> P4
```

---

## Phase 0 — Emergency Security & Live Credibility Stabilization (Week 1 | ~3–4 Days)
*Goal: Immediately close critical production vulnerabilities and stop patient-facing misinformation on `https://maxcareclinics.pk/`.*

### Scope & Deliverables
1. **Emergency Security Hotfixes:**
   - Remove default credential hints from `resources/views/auth/login.blade.php` and rotate all production staff passwords.
   - Add `throttle:5,1` brute-force protection on `POST /login`.
   - Enforce Spatie role middleware (`role:Super Admin|Clinic Staff / Receptionist|Doctor`) on `/admin/*` immediately.
   - Disable `.svg` upload allowance across all 4 upload controllers.
   - Sanitize CSV export cells against Excel Formula Injection (`=`, `+`, `-`, `@`).
   - Add `SecurityHeadersMiddleware` (`HSTS`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, remove `X-Powered-By`).
2. **Immediate Live Data & Content Fixes:**
   - Wire `AppointmentBookingService` to read `clinic_hours` table and sync live production `clinic_hours` to **Saturday–Thursday 10:00 AM – 10:00 PM, Friday Closed** (eliminating Friday bookings and mismatched copy).
   - Replace `PKR 0` rendering with *"Consultation Required"* whenever `starting_price` is null/0.
   - Fix live WhatsApp formatting (`++92` bug), hide empty `#gallery` & empty specialty categories when count = 0, fix `Dr. Laviz Noor` / `Prostodontic` typos, replace unverified `100%` / `3,500+` claims with verified clinic copy, and update the Google Maps embed to Maxcare's verified location.
   - Publish initial **Privacy Policy**, **Terms of Service**, and **Medical Disclaimer** pages replacing dead `#` links.

### Exit Criteria
- Zero default credentials exposed; unauthorized roles receive `403 Forbidden` on `/admin/*`; Friday bookings blocked & Sunday/8–10 PM slots open on live site; zero `PKR 0` cards; all legal footer links resolve HTTP 200.

---

## Phase 1 — Core Platform Refactor, Scheduling Engine & Security Hardening (Weeks 2–4)
*Goal: Establish a rock-solid healthcare backend, database integrity, RBAC policies, and concurrency-safe appointment booking.*

### Scope & Deliverables
1. **Database & Domain Normalization (Additive Migrations):**
   - Replace `ON DELETE CASCADE` on `appointments.service_id` with `RESTRICT` + add `softDeletes()` across clinical models.
   - Create `patients` table (backfilling existing appointments into normalized patient records with unique MRN) + `patient_consents` + `audit_logs`.
   - Add `user_id` to `specialists`, create `specialist_service` pivot and `specialist_schedules` table.
   - Upgrade `appointments` with `start_time`, `end_time`, `duration_minutes`, encrypted `patient_notes`, and composite indexes.
   - Replace `$guarded = []` with explicit `$fillable` across all models.
2. **Concurrency-Safe Scheduling Engine (`SchedulingService`):**
   - Transaction + pessimistic locking (`lockForUpdate()`) to guarantee zero double-bookings.
   - Multi-slot interval overlap checking respecting service `duration_minutes`.
   - Same-day past-slot cutoff (with configurable lead-time buffer, e.g., 60 min).
   - Server-side validation against `clinic_hours`, `specialist_schedules`, and `blocked_slots` on both slot fetch and booking creation.
   - Conflict warning in Admin when creating a blocked slot overlapping confirmed appointments.
3. **Granular RBAC, 2FA & Audit Trail:**
   - Seed granular permissions per role (`Super Admin`, `Clinic Manager`, `Receptionist`, `Doctor`, `Patient`) + Model Policies (Doctors scoped to their own schedule/patients).
   - Staff User Management CRUD + Forgot/Reset Password flow + TOTP 2FA for clinical staff.
   - Immutable audit logging for logins, PHI views, appointment updates, CSV exports, and settings changes.
4. **Media & File Hygiene:**
   - Migrate uploads to Laravel `Storage` (`public` disk for marketing media with WebP conversion & EXIF stripping; `private` disk for clinical files), auto-delete orphaned files on update/delete, remove `public/uploads/*` from Git tracking.

### Exit Criteria
- Concurrency booking stress tests pass with 0 double-bookings; 100% of admin routes covered by Policy & RBAC feature tests; all PHI fields encrypted at rest; zero orphaned upload leaks.

---

## Phase 2 — Premium Healthcare UI/UX, Compiled Design System, CMS & SEO (Weeks 5–7)
*Goal: Elevate Maxcare's public brand to a luxury clinical standard, unify the Admin workspace, and maximize organic Rawalpindi/Islamabad search visibility.*

### Scope & Deliverables
1. **Compiled Frontend Asset Pipeline (Vite + Tailwind CSS):**
   - Eliminate `cdn.tailwindcss.com`, unpinned Alpine.js CDN, and Lucide `@latest`; bundle locally with Vite + enforce strict nonce-based CSP.
   - Unified Maxcare Design System (Crimson/Burgundy + Clinical Ivory/Slate) across **both** public site and admin panel (eliminating leftover teal styles).
   - Full **WCAG 2.1 AA** compliance (keyboard-navigable cards/modals, `for`/`id` labels, contrast ≥ 4.5:1, skip links, ARIA attributes, `alt` text).
2. **Public Website & Conversion Upgrade:**
   - Fix Homepage Quick-Booking Bar (passes category, specialist, and date cleanly into the booking wizard).
   - Upgraded interactive Booking Wizard with visual month calendar (disabled closed days), specialist-by-service filtering, sticky summary card, explicit Privacy/Consent checkbox, Turnstile/honeypot spam protection, inline validation errors, and `.ics` calendar download.
   - Dedicated **Doctor Profile Pages** (`/doctors/{slug}`), **Treatment Pages** with FAQs, pre/post-care instructions, structured pricing modes, and assigned specialists.
   - Public **Contact & Callback Inquiry Form** wired to `InquiryController` + **Verified Patient Reviews / Testimonials** section + **Consent-Gated Before & After Gallery**.
3. **Complete Admin CMS & Operations Workspace:**
   - Responsive mobile-friendly Admin layout with drawer navigation.
   - Complete CRUD for: **Service Categories**, **Services** (including `full_details`, `benefits_json`, pricing modes, FAQs, clean SEO slugs without random suffixes), **Doctors** (with service assignments & weekly shifts), **Clinic Operating Hours**, **Inquiry Inbox**, **Testimonials**, **Legal/CMS Pages**, and **Reception Day/Week Calendar View** with walk-in appointment creation & rescheduling.
4. **Technical SEO & Core Web Vitals:**
   - Automated `/sitemap.xml` generation, OpenGraph & Twitter cards, accurate dynamic JSON-LD (`MedicalClinic`, `Physician`, `MedicalProcedure`, `FAQPage`, `BreadcrumbList`), lazy-loaded WebP images, cached `ClinicSetting` repository.

### Exit Criteria
- Lighthouse scores ≥ 90 (Performance, Accessibility, Best Practices, SEO); zero broken links; zero console/CSP errors; full mobile usability across Public & Admin portals.

---

## Phase 3 — Patient Engagement Platform, Portal & Omnichannel Notifications (Weeks 8–10)
*Goal: Transform the website from a brochure/booking form into an integrated digital healthcare engagement platform.*

### Scope & Deliverables
1. **Omnichannel Automated Communications (Queued Jobs + `notification_logs`):**
   - Transactional Email confirmations, cancellations, reschedules, and `.ics` invites (SMTP / Resend / Postmark).
   - **WhatsApp Business Cloud API** integration for automated booking confirmation templates + **24-hour and 2-hour appointment reminders** (with interactive confirm/reschedule buttons and `wa.me` fallback).
   - Local Pakistan **SMS Gateway** integration for phone OTP verification and fallback appointment reminders.
2. **Patient Portal (`/portal`):**
   - Secure OTP/email-verified Patient Login & Registration (linked to `patients` MRN).
   - View upcoming & past appointments, self-service **Reschedule** and **Cancel** (subject to clinic cancellation window policy, e.g., ≥ 4 hours prior).
   - Secure **Patient Document Vault** (download treatment plans, post-op care guides, prescriptions, X-rays/receipts via time-limited signed URLs from private disk).
   - Digital pre-visit **Medical History & Consent Forms** (signed prior to clinic arrival to reduce lobby wait time).
   - Post-visit automated **Feedback & Review Request** workflow.
3. **Doctor Portal View:**
   - Scoped Doctor dashboard showing only their daily schedule, patient intake notes, and ability to mark consultations completed and attach post-visit care instructions.

### Exit Criteria
- End-to-end automated booking → confirmation → 24h reminder → patient self-reschedule → post-visit care plan download passes automated Feature & Browser tests; strict tenant/patient isolation verified (Patient A cannot access Patient B's records/documents).

---

## Phase 4 — Growth Integrations, Payments, Telehealth & Multi-Branch Readiness (Weeks 11–12)
*Goal: Enable revenue capture, remote consultations, executive analytics, and future branch expansion.*

### Scope & Deliverables
1. **Online Consultation Deposits / Payments (Optional Toggle per Service):**
   - Integrate Pakistan payment rails (**PayFast / JazzCash / EasyPaisa** + **Stripe** for overseas/aesthetic patients) with webhook signature verification, payment status tracking, and downloadable PDF invoices.
2. **Tele-Consultation Booking Support:**
   - Support `in_clinic` vs `video_consultation` appointment types with automated Google Meet / Zoom / Jitsi link generation for remote initial hair/smile assessments.
3. **Executive Analytics & Reporting:**
   - Reception & Management dashboard charts: booking volume by specialty/doctor, no-show rate, inquiry-to-booking conversion rate, peak hour utilization, and sanitized Excel/PDF exports.
4. **Multi-Branch & Bilingual Foundation:**
   - `branches` schema support (defaulting to Rawalpindi Chandni Chowk HQ) and English/Urdu (`en`/`ur`) localization scaffolding (`lang/`).
5. **CI/CD & Observability:**
   - GitHub Actions CI (`Pint`, `Larastan`, `Pest`, `npm run build`), automated encrypted daily DB backups, Sentry error tracking, and staging environment setup.

---

## QA Automation & Testing Strategy

| Testing Layer | Tooling | Coverage Targets |
|---|---|---|
| **Unit Tests** | PHPUnit / Pest | `SchedulingService` slot math, duration overlaps, clinic hours edge cases, E.164 phone normalization, CSV formula sanitizer, pricing formatters. |
| **Feature & Integration Tests** | Laravel HTTP Tests (`RefreshDatabase`) | All public routes, booking concurrency & validation, RBAC/Policy authorization matrix (all 5 roles × all admin/portal routes), file upload MIME/XSS rejection, consent persistence, webhook handling. |
| **Security & Static Analysis** | Larastan (PHPStan Level 6+), Laravel Pint, Composer Audit | Zero high/critical CVEs, strict type safety, mass-assignment checks, header assertions. |
| **E2E Browser Tests** | Playwright / Laravel Dusk | Full 4-step booking flow, mobile navigation, keyboard accessibility checks (`axe-core`), admin CRUD & status transitions, patient portal document download. |
| **Performance & SEO Checks** | Lighthouse CI | Performance ≥ 90, Accessibility ≥ 95, Best Practices ≥ 95, SEO ≥ 95, zero 404 assets. |
