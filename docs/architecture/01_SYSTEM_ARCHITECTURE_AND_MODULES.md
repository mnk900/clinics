# 01 — System Architecture, Module Dependencies & 15-Module Design Specification

**Platform:** MAXCARE CLINICS Digital Healthcare Platform & MAXCARE INTERNATIONAL  
**Architectural Pattern:** Domain-Structured Modular Monolith (**Laravel 12.x**, PHP 8.3/8.4 LTS) + Compiled Frontend (**Vite + Tailwind CSS v4 + Alpine.js / Livewire**) + REST API Layer (**Laravel Sanctum**)  
**Status:** Proposed Target Architecture — Pending Stakeholder Approval (No Code Implemented)

---

## 1. High-Level System Architecture Diagram

```mermaid
flowchart TB
    subgraph Channels["Client & Edge Channels"]
        PubWeb["Public Website & MAXCARE INTERNATIONAL (Blade SSR + Compiled Vite)"]
        CampQR["Camp Registration & Mobile QR Check-in PWA/Web Scanner"]
        PatientPort["Patient & International Quotation Portal"]
        StaffDesk["Role-Scoped Admin, Clinical, CRM & Camp Workspaces"]
        AIAgents["Search Crawlers & AI Agents (JSON-LD, sitemap.xml, llms.txt, Catalog API)"]
    end

    subgraph Perimeter["Edge, TLS & Security Layer"]
        EdgeCDN["CDN / Reverse Proxy (TLS 1.3, WAF, Static Asset Cache, DDoS Mitigation)"]
        SecPipeline["Laravel Security Pipeline (SecurityHeaders, Nonce CSP, Throttle, Auth/2FA, Spatie RBAC, Policies)"]
    end

    subgraph Core["Laravel 12 Modular Monolith (app/Domain/*)"]
        direction TB
        subgraph PublicCMS["Experience & Discovery Bounded Context"]
            M01["01. Public Website & CMS"]
            M02["02. Treatment & Specialty Mgmt"]
            M03["03. Doctor & Specialist Mgmt"]
            M04["04. Transformations & Testimonials"]
            M13["13. SEO & AI-Agent Readiness"]
        end

        subgraph ClinicalOps["Core Clinical & Patient Operations"]
            M05["05. Local Appointment Mgmt"]
            M10["10. Patient Enquiry CRM"]
            M06["06. MAXCARE INTERNATIONAL"]
            M07["07. Intl Enquiry & Quotation Mgmt"]
        end

        subgraph FieldOps["Outreach & Camp Operations"]
            M08["08. Medical & Dental Camp Mgmt"]
            M09["09. QR Visitor Reg & Check-in"]
        end

        subgraph PlatformOps["Platform Services & Governance"]
            M11["11. Notification Management"]
            M12["12. Administrative Dashboard"]
            M14["14. Reporting & Analytics"]
            M15["15. Security, Audit & System Config"]
        end
    end

    subgraph SharedKernel["Shared Identity & Infrastructure"]
        PatientCore["Canonical Patient Identity Service (MRN, E.164 Dedup, Consent Ledger)"]
        EventBus["Laravel Domain Events & Queued Jobs"]
    end

    subgraph DataLayer["Data, Storage & External Providers"]
        PrimaryDB[("MariaDB / MySQL 8+ (Normalized InnoDB, Encrypted PHI, Soft Deletes)")]
        CacheStore[("Redis / Database Cache (Settings, Catalog, Rate Limits, Locks)")]
        PubMedia["Public Media Storage (WebP, EXIF-Stripped, Non-SVG)"]
        PrivVault["Private Encrypted Document Vault (X-Rays, Clinical Photos, Quotations, Consents)"]
        CommsExt["External Gateways (SMTP/Resend, Meta WhatsApp Cloud API, PK SMS Gateway)"]
        GeoExt["Maps & Anti-Abuse (Verified Google Maps, Cloudflare Turnstile)"]
    end

    Channels --> EdgeCDN --> SecPipeline
    SecPipeline --> PublicCMS
    SecPipeline --> ClinicalOps
    SecPipeline --> FieldOps
    SecPipeline --> PlatformOps

    ClinicalOps --> PatientCore
    FieldOps --> PatientCore
    PublicCMS --> M13
    ClinicalOps --> EventBus
    FieldOps --> EventBus
    EventBus --> M11

    Core --> PrimaryDB
    Core --> CacheStore
    PublicCMS --> PubMedia
    ClinicalOps --> PrivVault
    M11 --> CommsExt
    PublicCMS --> GeoExt
```

---

## 2. Module Dependency Diagram

Dependencies flow strictly downward toward **Core Identity (`PatientCore`)**, **Clinical Catalog (`M02`/`M03`)**, and **Platform Governance (`M15`)**—preventing circular dependencies and enforcing strict PHI isolation between Marketing/CMS modules and Clinical/CRM modules.

```mermaid
flowchart TD
    M12["12. Admin Dashboard"] --> M05["05. Local Appointments"]
    M12 --> M07["07. Intl Quotations"]
    M12 --> M08["08. Camp Mgmt"]
    M12 --> M10["10. Patient Enquiry CRM"]
    M12 --> M14["14. Reporting & Analytics"]

    M01["01. Public Website & CMS"] --> M02["02. Treatments & Specialties"]
    M01 --> M03["03. Doctors & Specialists"]
    M01 --> M04["04. Transformations & Testimonials"]
    M01 --> M13["13. SEO & AI-Agent Readiness"]

    M06["06. MAXCARE INTERNATIONAL"] --> M01
    M06 --> M02
    M06 --> M03
    M06 --> M07

    M05 --> M02
    M05 --> M03
    M05 --> PID["Canonical Patient Identity (patients)"]
    M05 --> M11["11. Notification Mgmt"]

    M07 --> M02
    M07 --> M03
    M07 --> M10
    M07 --> PID
    M07 --> M11

    M09["09. QR Visitor Reg & Check-in"] --> M08
    M09 --> PID
    M09 --> M11

    M08 --> M03
    M08 --> M10

    M10 --> M02
    M10 --> M03
    M10 --> PID
    M10 --> M11

    M04 --> M02
    M04 --> M03
    M04 --> M15["15. Security, Audit & System Config"]

    M14 -.->|"Aggregated / Scoped Read Models"| M05
    M14 -.-> M07
    M14 -.-> M08
    M14 -.-> M10
    M14 -.-> M11

    M13 --> M02
    M13 --> M03
    M13 --> M01

    PID --> M15
    M11 --> M15
    M02 --> M15
    M03 --> M15
```

---

## 3. Target Codebase Modular Structure (`app/Domain/*`)

```text
app/
├── Domain/
│   ├── Identity/            # Canonical Patient entity, MRN generator, E.164 dedup, Consent ledger
│   ├── CMS/                 # Pages, Legal policies, Banners, Clinical Verification Workflow, Settings
│   ├── Catalog/             # Specialties/Categories, Treatments, Pricing Modes, FAQs, Care Guides
│   ├── Clinicians/          # Specialists, Credentials/PMDC, Service Assignments, Doctor Schedules
│   ├── Transformations/     # Before/After Cases (Consent-Gated), Verified Patient Testimonials
│   ├── Scheduling/          # ClinicHours, BlockedSlots, Duration-Aware Slot Engine, Local Appointments
│   ├── International/       # MAXCARE INTERNATIONAL Packages, Cases, Travel Logistics, Quotations & PDFs
│   ├── Camps/               # Medical/Dental Camps, Camp Staff Assignments, Registration, Screening, Referrals
│   ├── CheckIn/             # Signed QR Token Issuance, Scanner Verification, Visitor Check-in Logs
│   ├── CRM/                 # Unified Patient Enquiry Inbox, SLA Routing, Follow-ups, Conversions
│   ├── Notifications/       # Multi-channel Templates, Queued Dispatch (Email/WhatsApp/SMS), Delivery Logs
│   ├── Analytics/           # Read-only Reporting Services, KPI Aggregates, Sanitized CSV/PDF Exporters
│   └── Governance/          # RBAC Policies, AuditLogger, SecurityHeaders, Media Pipeline, Retention Jobs
├── Http/
│   ├── Controllers/         # Thin Web, Portal, Admin, Scanner, and API v1 Controllers
│   ├── Requests/            # Strict FormRequest classes (zero unvalidated controller input)
│   └── Middleware/          # SecurityHeaders, Role/Permission checks, AuditContext, QR Scanner Auth
└── Policies/                # Fine-grained Model Policies with row-level scoping
```

---

## 4. Detailed Architecture of All 15 Modules

### Module 1: Public Website and CMS
- **Purpose:** Luxury, high-trust patient-facing web portal for Rawalpindi headquarters (and future branches) backed by a clinical-verification CMS.
- **Capabilities:**
  - Dynamic homepage sections driven exclusively by verified database records (automatically hides empty categories/galleries).
  - CMS-managed pages (`/about`, `/privacy-policy`, `/terms-of-service`, `/medical-disclaimer`, `/patient-rights`, `/international`, `/camps`) with draft → clinical review → publish workflow and version history.
  - Single-source-of-truth clinic hours, verified location coordinates/map, and normalized contact/WhatsApp widgets.
  - Compiled **Vite + Tailwind CSS v4 + Alpine.js** assets (zero runtime CDNs), WCAG 2.1 AA compliant.
- **Key Entities:** `cms_pages`, `cms_page_revisions`, `branches`, `clinic_settings`.

### Module 2: Treatment and Specialty Management
- **Purpose:** Structured clinical catalog covering Dental Care, Oral & Maxillofacial Surgery, Aesthetics & Dermatology, Hair Restoration, and future departments.
- **Capabilities:**
  - Full CRUD for `service_categories` (display ordering, icons, SEO metadata, active status) and `services`.
  - Structured pricing modes (`fixed`, `starting_from`, `range`, `consultation_required`) eliminating `PKR 0` rendering forever.
  - Multi-currency reference pricing support (`PKR`, `USD`, `GBP`, `AED`) for international visitors.
  - Clinical detail fields: `short_description`, `full_details`, `benefits_json`, `preparation_notes`, `aftercare_notes`, `recovery_timeline`, `duration_minutes`, `buffer_minutes`, and linked `faqs`.
  - Clean immutable/redirected SEO slugs (no random 4-char suffixes) and `softDeletes()` with `RESTRICT` FK protection so clinical appointment history is never destroyed.

### Module 3: Doctor and Specialist Management
- **Purpose:** Authoritative clinical roster connecting doctors to user accounts, qualifications, specialties, treatments, and shift schedules.
- **Capabilities:**
  - Verified doctor profile fields: `pmdc_number`, `qualifications`, `credentials_verified_at`, `years_experience`, `languages_json`, `consultation_fee`, `bio`, `user_id` (optional portal login).
  - Many-to-many `specialist_service` mapping ensuring patients only book clinicians qualified for the selected treatment.
  - Per-doctor weekly shift schedules (`specialist_schedules`) and branch assignment.
  - Dedicated public profile pages (`/doctors/{slug}`) with direct doctor-scoped booking CTA.

### Module 4: Patient Transformations and Testimonials
- **Purpose:** Ethical, legally compliant clinical social proof.
- **Capabilities:**
  - **Consent-Gated Before & After Cases:** Publishing (`is_published = true`) is programmatically blocked unless a verified `patient_consent_id` (signed photo release) is attached and a clinician has signed off on clinical accuracy.
  - Automatic EXIF/GPS metadata stripping, WebP optimization, and optional clinic watermarking on upload.
  - **Verified Patient Testimonials:** Moderation workflow (`pending` → `verified` → `published`), optional link to treatment/doctor, Google Review import/sync support, zero fabricated guarantees.

### Module 5: Local Appointment Management
- **Purpose:** Concurrency-safe, duration-aware local clinic appointment engine and reception desk calendar.
- **Capabilities:**
  - Reads `clinic_hours` (single source of truth, e.g., Sat–Thu 10:00–22:00, Fri Closed), `specialist_schedules`, `blocked_slots`, and existing active appointments.
  - Calculates non-overlapping `[start_time, end_time)` intervals using service `duration_minutes + buffer_minutes`, filtering past same-day slots.
  - Uses DB transactions + pessimistic row locks (`SELECT ... FOR UPDATE`) to eliminate double-bookings.
  - Links every booking to canonical `patients` record (upsert by normalized E.164 phone / email) and persists explicit `patient_consents`.
  - Supports walk-in/phone desk bookings, rescheduling (linked via `rescheduled_from_id`), cancellation reasons, no-show tracking, `.ics` calendar invites, and conflict warnings when blocking staff time.

### Module 6: MAXCARE INTERNATIONAL
- **Purpose:** Dedicated medical & dental tourism portal serving overseas Pakistanis, Gulf, UK, US, and European patients seeking high-value care in Rawalpindi/Islamabad.
- **Capabilities:**
  - Dedicated `/international` landing experience: why Rawalpindi/Islamabad (proximity to Islamabad International Airport), clinical accreditation, end-to-end itinerary timeline (Remote Assessment → Quotation → Travel & Airport Pickup → Treatment → Post-Op Remote Follow-Up).
  - International Treatment Packages (`international_packages`) displaying indicative estimates in selectable currencies (`USD`, `GBP`, `EUR`, `AED`, `SAR`, `PKR`) with estimated stay duration (e.g., 5–7 days for implants/veneers/FUE).
  - Travel concierge guidance (hotel partners, airport transfer coordination, visa invitation letter request workflow).

### Module 7: International Enquiry and Quotation Management
- **Purpose:** Structured clinical intake, multi-currency treatment planning, approval governance, and patient quotation portal.
- **Capabilities:**
  - Guided International Case Intake (`/international/enquire`): captures patient identity (linked to canonical `patients`), country of residence, preferred travel dates, target treatment, and **private encrypted upload** of dental OPG X-rays, CBCT reports, or scalp/dental photos (stored in private non-public vault).
  - Case assignment to **International Patient Coordinator** + **Doctor/Clinician** for remote clinical review.
  - Itemized **Quotation Builder (`quotations` + `quotation_items`)**: procedures, graft/tooth/unit counts, clinical fees, optional hotel/airport transfer add-ons, multi-currency conversion snapshot (frozen exchange rate at issue), validity expiry date, and clinical assumptions/exclusions.
  - **Two-Stage Approval Gate:** Draft → Clinical Verification (Doctor) → Commercial Approval (Coordinator/Super Admin) → Issued.
  - Secure tokenized Quotation View & Branded PDF Download (`/international/quote/{token}`), digital patient acceptance/revision request, and automatic conversion into scheduled arrival appointments.

### Module 8: Medical and Dental Camp Management
- **Purpose:** End-to-end management of Maxcare's community, corporate, university, and outreach medical/dental screening camps.
- **Capabilities:**
  - Camp lifecycle (`draft` → `published` → `registration_open` → `active` → `completed` → `archived`).
  - Camp configuration: title, partner organization (school/corporate/community), location/GPS, dates, capacity limit, services offered, assigned Doctors and Camp Registration Staff (`camp_staff_assignments`), and public pre-registration landing page (`/camps/{slug}`).
  - Walk-in and pre-registered visitor tracking (`camp_registrations`), screening outcome capture (`camp_screenings`: vitals/dental check summary, urgency level, recommended follow-up treatment), and **1-click Clinic Referral** converting camp attendees into `enquiries` or priority `appointments` without re-entering personal data!

### Module 9: QR-Based Visitor Registration and Check-in
- **Purpose:** Rapid, paperless, tamper-proof QR registration and check-in for both **Medical/Dental Camps** and **Main Clinic Reception**.
- **Capabilities:**
  - **Camp Poster / Kiosk QR:** Public QR code per camp (`/camps/{slug}/register`) allowing visitors to self-register on mobile in <30 seconds and immediately receive a **Personal Pass QR Code** (on screen + WhatsApp/SMS/Email).
  - **Appointment & Pass QR Tokens:** Compact signed tokens (`qr_tokens`) using **HMAC-SHA256** (with server-side nonce + expiry + single/multi-scan state—zero raw PII embedded inside the QR payload!).
  - **Staff Mobile Web QR Scanner (`/scanner`):** Camera-based HTML5 QR scanner for Camp Registration Staff and Receptionists. Instant lookup, duplicate-scan prevention, walk-in fallback registration, real-time queue status transition (`registered` → `checked_in` → `triaged` → `seen`), and full scan audit trail (`qr_checkins`).

### Module 10: Patient Enquiry CRM
- **Purpose:** Unified omnichannel lead and clinical enquiry management preventing dropped inquiries across Web, WhatsApp, Phone, International, and Camp referrals.
- **Capabilities:**
  - Links every enquiry to canonical `patients` entity (zero duplicate personal details).
  - Captures `source_channel` (`website_form`, `whatsapp`, `phone`, `international`, `camp_referral`, `walk_in`), `enquiry_type` (`general`, `clinical`, `pricing`, `international`, `corporate_camp`), `priority`, and `sla_due_at`.
  - Auto-routing & manual assignment to Receptionist, Appointment Coordinator, International Coordinator, or Clinician.
  - Timestamped follow-up activity log (`enquiry_followups`), next follow-up reminders, status pipeline (`new` → `assigned` → `in_progress` → `awaiting_patient` → `converted` → `closed_lost`), and 1-click conversion into an Appointment or International Case.

### Module 11: Notification Management
- **Purpose:** Reliable, template-driven, auditable omnichannel messaging across Email, WhatsApp Business Cloud API, and SMS.
- **Capabilities:**
  - Database-managed notification templates (`notification_templates`) with variable interpolation and preview.
  - Asynchronous queued dispatch (`Laravel Queues`) with exponential backoff retries, fallback routing (e.g., WhatsApp API failure → SMS/Email fallback), and full delivery telemetry (`notification_logs`: `queued`, `sent`, `delivered`, `read`, `failed`).
  - Automated scheduler jobs: 24-hour & 2-hour appointment reminders, camp reminders, quotation expiry reminders, and enquiry SLA breach alerts for staff.
  - Strict PHI hygiene rule: **Never transmit clinical diagnoses or medical history notes inside SMS or unencrypted email bodies**—only appointment metadata and authenticated portal links.

### Module 12: Administrative Dashboard
- **Purpose:** Role-tailored operational command center (not a one-size-fits-all dump).
- **Capabilities:**
  - Dynamic widget composition strictly governed by the signed-in user's role:
    - **Super Admin:** System health, cross-module KPIs, pending approvals, security alerts.
    - **Receptionist / Appointment Coordinator:** Today's live queue, check-in status, pending confirmations, interactive Day/Week calendar.
    - **International Patient Coordinator:** Active international cases, pending quotations, upcoming arrivals.
    - **Doctor / Clinician:** Scoped "My Today's Patients", pending clinical reviews (quotations, content verification), patient intake notes.
    - **Camp Manager:** Active/upcoming camps, live check-in counter, screening throughput, clinic referrals.
    - **Marketing Manager:** Non-PHI traffic/conversion aggregates, CMS publishing queue, campaign UTM performance (zero clinical record visibility).
  - Fully responsive mobile-first drawer layout unified under the Maxcare Crimson/Slate design system.

### Module 13: SEO and AI-Agent Readiness
- **Purpose:** Maximize organic Google Search dominance (Rawalpindi/Islamabad + international dental/hair tourism) and ensure accurate citation by AI assistants (ChatGPT, Gemini, Perplexity, Claude).
- **Capabilities:**
  - **Technical SEO:** Dynamic `/sitemap.xml` (auto-updated on publish), clean `robots.txt`, dynamic canonical URLs, OpenGraph & Twitter Cards, WebP lazy-loaded imagery, Core Web Vitals ≥ 90.
  - **Rich Structured Data (JSON-LD):** Dynamically generated, validated schemas per page type—`MedicalClinic` (with live `clinic_hours`), `Physician` (with PMDC credentials), `MedicalProcedure`, `FAQPage`, `Event` (for public Medical Camps), `BreadcrumbList`, and `Review`/`AggregateRating`.
  - **AI-Agent Readiness:**
    - Serve a structured, auto-generated **`/llms.txt`** and **`/llms-full.txt`** summarizing verified clinic identity, location, operating hours, accredited specialists, treatments, international process, and canonical URLs (preventing AI hallucinations of wrong hours or prices!).
    - Clean semantic HTML5 landmarks (`<main>`, `<article>`, `<section>`, `<dl>`) and read-only public JSON discovery endpoints (`/api/v1/public/clinic-profile`, `/api/v1/public/services`, `/api/v1/public/doctors`) with clear caching headers and zero PHI exposure.

### Module 14: Reporting and Analytics
- **Purpose:** Decision-grade clinical, operational, camp, international, and marketing intelligence with strict privacy boundaries.
- **Capabilities:**
  - **Operational Reports:** Appointment volume by specialty/doctor/channel, confirmation & no-show rates, peak-hour chair utilization, booking lead time.
  - **CRM & Conversion Reports:** Enquiry-to-appointment conversion funnel, SLA response times, coordinator performance, channel attribution (`utm_source`/`utm_campaign`).
  - **International Reports:** Pipeline value by country & currency, quotation acceptance rate, average case value.
  - **Camp Reports:** Pre-registered vs. actual QR check-in attendance rate, screening volumes, camp-to-clinic referral conversion rate.
  - **Privacy-Aware Exports:** Reporting Officer receives **anonymized/aggregated** datasets by default; any PII-containing CSV/Excel/PDF export requires explicit permission, applies CSV Formula Injection neutralization, and writes an immutable `audit_logs` record.

### Module 15: Security, Audit Logs and System Configuration
- **Purpose:** Centralized clinical governance, compliance controls, and operational safety.
- **Capabilities:**
  - 10-role least-privilege RBAC (`spatie/laravel-permission` + Laravel Policies + row-level scoping).
  - Mandatory TOTP 2FA for clinical/admin roles, login rate-limiting, session device management, password rotation/reset.
  - Append-only `audit_logs` viewer (Super Admin & designated Auditor read-only) tracking auth events, PHI reads, mutations, exports, and permission changes.
  - Validated System Configuration UI (Clinic Profile, Operating Hours, Currency Rates, Notification Gateways, Retention Rules, Maintenance/Health status).
  - Scheduled automated data-retention & anonymization jobs + encrypted off-site backups.
