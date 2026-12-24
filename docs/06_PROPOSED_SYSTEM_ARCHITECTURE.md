# 06 — Proposed System Architecture: Maxcare Clinics Digital Healthcare Platform

**Architectural Strategy:** Retain & Upgrade **Laravel 12** into a **Clean Modular Monolith** with a **Compiled Vite Frontend** and **API-Ready Service Layer** (evolving cleanly into a Hybrid Web + Mobile/Telehealth platform in later phases).

---

## 1. Strategic Architecture Decision: Retain & Modernize vs. Rewrite

### Recommendation: **Retain Laravel 12 + Modularize + Introduce Compiled Frontend (Vite + Tailwind CSS + Livewire/Alpine) + Sanctum API Readiness**

| Dimension | Retain & Upgrade Laravel 12 (Recommended) | Full Greenfield Rewrite (e.g. Next.js + NestJS) |
|---|---|---|
| **Technical Fit** | Laravel 12 is current LTS-generation PHP, natively excels at SEO-first server-rendered healthcare pages, RBAC (`spatie/laravel-permission`), queues, encrypted Eloquent casts, scheduled reminders, and rapid Admin/Patient Portal delivery. | Over-engineered for a single/multi-branch clinic; doubles deployment surface area, duplicates validation/types across two repos, and complicates hosting. |
| **Infrastructure & Hosting Cost** | Runs seamlessly on existing **Hostinger Business/Cloud/VPS** (PHP 8.3/8.4 + MySQL/MariaDB + Cron/Supervisor) for **~\$10–\$35/month**. | Requires separate Node SSR hosting + API server + managed DB (**~\$60–\$150+/month**) plus CI/CD orchestration overhead. |
| **Engineering Cost & Timeline** | **40–60% lower cost & faster delivery** (8–12 weeks for full platform upgrade vs. 20–26 weeks for full rewrite). Preserves live database continuity with zero-downtime additive migrations. | High rewrite risk, data migration risk, and delayed ROI while critical live security/booking bugs persist. |
| **Future Scalability (Mobile App / Telehealth)** | Adding **Laravel Sanctum** REST endpoints over the same Domain Services/Actions allows seamless Phase 4 mobile apps, WhatsApp bots, or partner integrations with zero backend rewrite. | Equivalent API capability, but paid upfront before business scale warrants it. |

---

## 2. Target High-Level System Architecture

```mermaid
flowchart TB
    subgraph Clients["Client Channels"]
        PublicWeb["Public Website (SEO SSR Blade + Vite Tailwind + Alpine)"]
        PatientPortal["Patient Portal (Auth + Livewire / Blade)"]
        AdminPortal["Staff & Doctor Desk (RBAC-Enforced Admin / Filament or Livewire)"]
        MobileAPI["Future Mobile App / WhatsApp Bot (Sanctum REST API)"]
    end

    subgraph Edge["Edge & Security Layer"]
        CDN["Hostinger hCDN / Cloudflare (TLS 1.3, WAF, Rate Limiting, Static Asset Cache)"]
        SecMW["Security Middleware (Strict CSP, HSTS, X-Frame-Options, Throttle, RBAC, Audit)"]
    end

    subgraph AppCore["Laravel 12 Modular Monolith (Domain-Driven Modules)"]
        M_Catalog["Clinical Catalog Module (Categories, Services, Pricing Modes, FAQs, Specialists)"]
        M_Booking["Scheduling & Booking Engine (ClinicHours, DoctorRoster, Duration-Aware Locking, Reschedule)"]
        M_Patient["Patient Engagement & Records (Patients, Encrypted PHI Notes, Private Documents, Consents)"]
        M_CMS["CMS & Trust Module (Before/After w/ Consent, Reviews, Legal Pages, Dynamic Settings, Sitemap)"]
        M_Comms["Communications Hub (Queued Email, WhatsApp Cloud API, SMS Gateway, .ics Invites)"]
        M_Admin["Governance & Ops (Spatie RBAC, Policies, 2FA, Immutable Audit Log, Safe CSV/PDF Exports)"]
    end

    subgraph Infra["Data & Async Infrastructure"]
        DB[("MariaDB / MySQL 8+ (Normalized Schema, SoftDeletes, Encrypted PHI, Composite Indexes)")]
        Cache[("Redis / Database Cache (Settings, Catalog, Rate Limits, Sessions)")]
        Queue["Laravel Queue Workers + Scheduler (Reminders 24h/2h, Cleanup, Backups)"]
        PrivDisk["Private Storage (storage/app/private or S3 — Patient Docs, Signed URLs)"]
        PubDisk["Public Media Disk (WebP Optimized, EXIF-Stripped, Non-SVG)"]
    end

    Clients --> CDN --> SecMW
    SecMW --> M_Catalog
    SecMW --> M_Booking
    SecMW --> M_Patient
    SecMW --> M_CMS
    SecMW --> M_Admin
    M_Booking --> M_Comms
    M_Patient --> M_Comms

    M_Catalog --> DB
    M_Booking --> DB
    M_Patient --> DB
    M_CMS --> DB
    M_Admin --> DB
    M_Comms --> Queue
    M_Patient --> PrivDisk
    M_CMS --> PubDisk
    AppCore --> Cache
```

---

## 3. Concurrency-Safe Booking Flow (Target Sequence)

Eliminates double-booking, Friday/Sunday mismatches, duration overlaps, and silent confirmation failures:

```mermaid
sequenceDiagram
    actor Patient
    participant UI as Booking Wizard (Vite + Alpine/Livewire)
    participant API as BookingController + FormRequest
    participant Svc as SchedulingService
    participant DB as MariaDB (Row Lock + Transaction)
    participant Queue as Notification Queue (Email/WhatsApp/SMS)

    Patient->>UI: Select Procedure -> Filtered Specialists -> Date
    UI->>API: GET /api/v1/slots?service_id=X&specialist_id=Y&date=Z
    API->>Svc: computeAvailableSlots()
    Svc->>DB: Read clinic_hours (day_of_week), specialist_schedules, blocked_slots, active appointments (duration intervals)
    Svc-->>UI: Return valid non-overlapping future slots (or Closed reason)
    Patient->>UI: Enter details + accept Privacy/Consent -> Submit
    UI->>API: POST /api/v1/bookings (CSRF + Honeypot/Turnstile + RateLimit)
    API->>Svc: bookAppointment(BookingDTO)
    Svc->>DB: BEGIN TRANSACTION + SELECT ... FOR UPDATE (specialist/date)
    Svc->>Svc: Re-validate clinic_hours, blocked_slots, full duration [start, end), past time
    alt Slot Unavailable / Conflict
        Svc->>DB: ROLLBACK
        Svc-->>UI: 409 Conflict ("Slot was just booked. Please pick another time.")
    else Slot Available
        Svc->>DB: Upsert Patient + Insert Appointment + Insert PatientConsent + AuditLog
        Svc->>DB: COMMIT
        Svc->>Queue: Dispatch BookingConfirmationNotification (Email + WhatsApp API + .ics)
        Svc-->>UI: 201 Created (Ref Token, Summary, .ics download, WhatsApp fallback link)
    end
```

---

## 4. Target Normalized Database Architecture

```mermaid
erDiagram
    users ||--o| specialists : "user_id (optional)"
    users ||--o| patients : "user_id (optional)"
    service_categories ||--o{ services : "category_id (RESTRICT)"
    services }o--o{ specialists : "specialist_service pivot"
    specialists ||--o{ specialist_schedules : "specialist_id"
    specialists ||--o{ blocked_slots : "specialist_id"
    patients ||--o{ appointments : "patient_id"
    services ||--o{ appointments : "service_id (RESTRICT)"
    specialists ||--o{ appointments : "specialist_id (SET NULL)"
    patients ||--o{ patient_documents : "patient_id"
    patients ||--o{ patient_consents : "patient_id"
    appointments ||--o{ notification_logs : "appointment_id"
    services ||--o{ before_after_cases : "service_id"
    specialists ||--o{ before_after_cases : "specialist_id"
    patient_consents ||--o| before_after_cases : "consent_id"
    services ||--o{ faqs : "service_id"
    patients ||--o{ inquiries : "patient_id"
    users ||--o{ audit_logs : "actor_id"
```

### Key Schema Upgrades
1. **Normalized `patients` Table:** `id`, `user_id` (nullable), `mrn` (Medical Record Number, e.g., `MRN-2026-0001`), `full_name`, `phone_e164` (indexed/normalized), `email`, `date_of_birth`, `gender`, `medical_history_encrypted` (AES-256), `allergies_encrypted`, `deleted_at`.
2. **Duration-Aware `appointments`:** Adds `patient_id`, `start_time` (`TIME`), `end_time` (`TIME`), `duration_minutes`, `booking_source` (`web`, `walk_in`, `phone`, `portal`), `cancellation_reason`, `rescheduled_from_id`, `patient_notes_encrypted`, `confirmed_at`, `deleted_at`; changes `service_id` FK from `CASCADE` to `RESTRICT`.
3. **Unified Scheduling Sources:**
   - `clinic_hours`: `UNIQUE(day_of_week)`, editable in Admin UI, single source of truth for **both** public display copy, JSON-LD `openingHoursSpecification`, and slot generation.
   - `specialist_schedules`: per-doctor days/shifts + `chair_capacity`.
   - `specialist_service`: pivot restricting booking choices to qualified doctors per treatment.
4. **Structured Pricing (`services`):** Adds `price_type` (`fixed`, `starting_from`, `range`, `consultation_required`), `max_price`, `display_order`, `meta_title`, `meta_description`, `deleted_at`.
5. **Compliance & Governance Tables:** `patient_consents`, `audit_logs`, `notification_logs`, `patient_documents` (private disk metadata), `cms_pages` (Privacy Policy, Terms, Medical Disclaimer, About), `faqs`, `testimonials`.

---

## 5. Technical Stack & Component Standards

| Layer | Target Specification |
|---|---|
| **Backend Runtime** | Laravel 12.x (latest patch), PHP 8.3/8.4 LTS on Hostinger (with Composer upgraded cleanly once PHP 8.6 support ships upstream). |
| **Code Organization** | Modular domain folders under `app/Domain/{Catalog,Scheduling,Patients,Communications,Compliance,CMS}` using `FormRequest` validation, `DTOs`, `Actions/Services`, `Policies`, `Events/Listeners`, and `API Resources`. |
| **Frontend Build** | **Vite 7 + Tailwind CSS v4 (compiled locally)** + bundled Alpine.js + SVG icon components (zero runtime CDNs, strict CSP compatibility). |
| **Admin Workspace** | Modernized responsive Blade/Livewire (or **Filament v3/v4** if rapid CRUD + calendar/charts/RBAC velocity is preferred—zero extra licensing cost, MIT). |
| **RBAC & Auth** | `spatie/laravel-permission` enforced via Route middleware + Model Policies (`Super Admin`, `Clinic Manager`, `Receptionist`, `Doctor`, `Patient`), Laravel Fortify/Breeze-style password reset + **TOTP 2FA** for staff. |
| **Media Pipeline** | `intervention/image` v3: auto-resize, convert to WebP, strip EXIF/GPS metadata, store via Laravel `Storage` with UUID filenames, auto-delete old files via Model Observers; **disallow raw `.svg` uploads**. |
| **Communications** | Laravel Notifications + Queued Jobs supporting: SMTP/Postmark/Resend (Email + `.ics`), Meta **WhatsApp Business Cloud API** (automated confirmation + 24h/2h reminders with click-to-chat fallback), and Pakistan SMS gateway (Twilio / Branded SMS Pakistan / Jazz). |
| **SEO & Analytics** | Auto-generated `/sitemap.xml` (`spatie/laravel-sitemap`), dynamic OpenGraph/Twitter meta tags, accurate JSON-LD (`MedicalClinic`, `Physician`, `MedicalProcedure`, `FAQPage`, `BreadcrumbList`), consent-gated GA4/GTM. |

---

## 6. Deployment, DevOps & Operational Resilience

- **Environment Parity:** Standardize local dev & Hostinger production on **PHP 8.3/8.4** (or Docker/Laragon/XAMPP matched version), remove `public/uploads/*` from Git (add to `.gitignore`), never commit root `.htaccess` with local subdirectory paths.
- **CI/CD Pipeline (GitHub Actions):**
  1. Lint & Static Analysis (`laravel/pint` + `larastan/phpstan`).
  2. Automated Feature/Unit/Security tests (`Pest` / `PHPUnit`).
  3. Frontend production build (`npm ci && npm run build`).
  4. Zero-downtime deployment to staging → production (`php artisan migrate --force`, `config:cache`, `route:cache`, `view:cache`, `queue:restart`).
- **Backups & Monitoring:** Daily encrypted MySQL + private document backups (`spatie/laravel-backup`) to off-site S3/Backblaze storage, error tracking (Sentry/Flare), and uptime monitoring on `/up`.
