# 04 — Route Architecture: Maxcare Clinics Platform

All routes enforce `SecurityHeadersMiddleware`, CSRF protection (web routes), strict `FormRequest` validation, and explicit least-privilege middleware. Routes are organized cleanly into separate files loaded from `bootstrap/app.php`:
- `routes/web.php` (Public Website, International, Camps, Legal, SEO/AI endpoints)
- `routes/portal.php` (Patient Portal & Tokenized Quotation Viewer)
- `routes/admin.php` (Role-Scoped Staff, Clinical, CRM, Camp, Marketing, Reporting Desk)
- `routes/scanner.php` (QR Check-In Scanner Workspace)
- `routes/api.php` (Versioned REST API `/api/v1/*` & External Webhooks)

---

## 1. Public Website, MAXCARE INTERNATIONAL, Camps & SEO Routes (`routes/web.php`)

| Method | URI | Route Name | Middleware | Controller / Purpose |
|---|---|---|---|---|
| `GET` | `/` | `home` | `web` | Homepage (verified stats, active categories, featured treatments, doctors, testimonials, consent-gated gallery) |
| `GET` | `/about` | `pages.about` | `web` | Clinic story, sterilization protocols, leadership |
| `GET` | `/services` | `services.index` | `web` | Searchable/filterable specialty & treatment directory |
| `GET` | `/services/{category:slug}` | `services.category` | `web` | Specialty category landing page |
| `GET` | `/services/{category:slug}/{service:slug}` | `services.show` | `web` | Detailed treatment page (pricing mode, FAQs, care notes, assigned doctors) |
| `GET` | `/doctors` | `doctors.index` | `web` | Verified clinical team directory |
| `GET` | `/doctors/{specialist:slug}` | `doctors.show` | `web` | Doctor detail profile (PMDC, qualifications, procedures, direct booking) |
| `GET` | `/transformations` | `transformations.index` | `web` | Filterable Before & After clinical gallery (consent-verified only) |
| `GET` | `/booking` | `booking.index` | `web` | Interactive local appointment booking wizard |
| `GET` | `/booking/manage/{token}` | `booking.manage` | `web`, `signed` | Guest appointment view, `.ics` download, self-reschedule/cancel |
| `GET` | `/contact` | `contact.index` | `web` | Contact details, verified map, live `clinic_hours`, inquiry form |
| `POST` | `/contact/enquiry` | `contact.enquiry` | `web`, `throttle:6,1`, `turnstile` | Public enquiry submission → Patient CRM |
| `GET` | `/international` | `international.index` | `web` | **MAXCARE INTERNATIONAL** medical tourism hub |
| `GET` | `/international/packages` | `international.packages` | `web` | Multi-currency international treatment packages |
| `GET` | `/international/enquire` | `international.enquire` | `web` | Guided international intake + private X-ray/photo upload |
| `POST` | `/international/enquire` | `international.enquire.store` | `web`, `throttle:5,1`, `turnstile` | Creates `international_case` + private encrypted documents |
| `GET` | `/international/quote/{token}` | `international.quote.show` | `web`, `throttle:30,1` | Secure tokenized patient Quotation Viewer |
| `GET` | `/international/quote/{token}/pdf` | `international.quote.pdf` | `web`, `throttle:20,1` | Branded Quotation PDF download |
| `POST` | `/international/quote/{token}/respond` | `international.quote.respond` | `web`, `throttle:10,1` | Patient accepts or requests quotation revision |
| `GET` | `/camps` | `camps.index` | `web` | Upcoming & past public medical/dental camps |
| `GET` | `/camps/{camp:slug}` | `camps.show` | `web` | Camp detail & pre-registration page |
| `GET` | `/camps/{camp:slug}/register` | `camps.register` | `web` | Fast mobile QR-landing self-registration form |
| `POST` | `/camps/{camp:slug}/register` | `camps.register.store` | `web`, `throttle:10,1`, `turnstile` | Registers visitor, issues signed Personal Pass QR code |
| `GET` | `/camps/pass/{token}` | `camps.pass` | `web`, `signed` | Displays visitor's personal QR check-in pass |
| `GET` | `/privacy-policy` | `legal.privacy` | `web` | CMS-managed Privacy Policy (versioned) |
| `GET` | `/terms-of-service` | `legal.terms` | `web` | CMS-managed Terms of Service |
| `GET` | `/medical-disclaimer` | `legal.disclaimer` | `web` | CMS-managed Clinical & Photography Disclaimer |
| `GET` | `/sitemap.xml` | `seo.sitemap` | `web` | Auto-generated XML sitemap |
| `GET` | `/llms.txt` | `ai.llms` | `web` | Machine-readable AI-agent verified clinic summary |
| `GET` | `/llms-full.txt` | `ai.llms-full` | `web` | Detailed AI-agent catalog (treatments, doctors, hours, international) |

---

## 2. Authentication & Patient Portal Routes (`routes/portal.php`)

| Method | URI | Route Name | Middleware | Purpose |
|---|---|---|---|---|
| `GET/POST` | `/login`, `/logout` | `login`, `logout` | `web`, `throttle:5,1` (POST) | Unified auth with role-based redirect (`/admin` vs `/portal` vs `/scanner`) |
| `GET/POST` | `/forgot-password`, `/reset-password/{token}` | `password.*` | `web`, `guest`, `throttle:5,1` | Secure password reset flow |
| `GET/POST` | `/two-factor-challenge` | `two-factor.*` | `web`, `throttle:5,1` | Mandatory TOTP 2FA verification for clinical/admin roles |
| `GET` | `/portal` | `portal.dashboard` | `auth`, `role:Patient` | Patient Portal home (upcoming visits, MRN, intake status) |
| `GET` | `/portal/appointments` | `portal.appointments.index` | `auth`, `role:Patient` | View, reschedule, cancel own appointments, download `.ics` |
| `GET` | `/portal/documents` | `portal.documents.index` | `auth`, `role:Patient` | Private vault list (prescriptions, plans, X-rays, quotations) |
| `GET` | `/portal/documents/{document}/download` | `portal.documents.download` | `auth`, `role:Patient`, `can:view,document` | Authorized streaming from private disk (zero direct URLs) |
| `GET/POST` | `/portal/profile` | `portal.profile` | `auth`, `role:Patient` | Manage contact details, allergies, consent preferences |

---

## 3. QR Check-In Scanner Routes (`routes/scanner.php`)

| Method | URI | Route Name | Middleware | Purpose |
|---|---|---|---|---|
| `GET` | `/scanner` | `scanner.index` | `auth`, `permission:qr.scan` | Mobile-optimized camera QR check-in interface |
| `POST` | `/scanner/verify` | `scanner.verify` | `auth`, `permission:qr.scan`, `throttle:120,1` | Validates HMAC-signed QR token, checks camp assignment, logs check-in |
| `POST` | `/scanner/walk-in` | `scanner.walkin` | `auth`, `permission:camps.register_walkin` | Rapid walk-in visitor registration + immediate check-in |

---

## 4. Role-Scoped Administrative & Clinical Routes (`routes/admin.php`)

*Prefix:* `/admin` | *Base Middleware:* `['auth', 'verified_active_staff', '2fa.enforced']`

| Route Group | Permission Gate | Endpoints |
|---|---|---|
| **Dashboard** | `dashboard.view` | `GET /admin` (role-tailored widgets) |
| **Local Appointments** | `appointments.view` / `manage` / `export` | `GET /admin/appointments`, `GET /admin/appointments/calendar`, `POST /admin/appointments` (walk-in), `PATCH /admin/appointments/{id}/status`, `POST /admin/appointments/{id}/reschedule`, `GET /admin/appointments/export` |
| **Schedule Lockouts & Hours** | `schedules.manage` | `CRUD /admin/clinic-hours`, `CRUD /admin/blocked-slots`, `CRUD /admin/doctor-schedules` |
| **Patient Directory (PHI)** | `patients.view` / `patients.edit` / `patients.merge` | `GET /admin/patients`, `GET /admin/patients/{patient}` (timeline + encrypted notes + private docs), `POST /admin/patients/{patient}/documents`, `POST /admin/patients/merge` *(Explicitly denied to Marketing & Website Admin)* |
| **Patient Enquiry CRM** | `crm.view` / `crm.assign` / `crm.manage` | `GET /admin/enquiries`, `GET /admin/enquiries/{enquiry}`, `POST /admin/enquiries/{enquiry}/assign`, `POST /admin/enquiries/{enquiry}/followups`, `POST /admin/enquiries/{enquiry}/convert` |
| **MAXCARE INTERNATIONAL** | `international.view` / `international.manage` | `GET /admin/international/cases`, `GET /admin/international/cases/{case}`, `PATCH /admin/international/cases/{case}`, `POST /admin/international/cases/{case}/clinical-review` |
| **Quotations** | `quotations.draft` / `quotations.verify_clinical` / `quotations.approve` | `CRUD /admin/quotations`, `POST /admin/quotations/{q}/verify-clinical`, `POST /admin/quotations/{q}/approve`, `POST /admin/quotations/{q}/send` |
| **Medical & Dental Camps** | `camps.view` / `camps.manage` / `camps.screen` | `CRUD /admin/camps`, `POST /admin/camps/{camp}/staff`, `GET /admin/camps/{camp}/registrations`, `POST /admin/camps/registrations/{reg}/screening`, `POST /admin/camps/registrations/{reg}/refer` |
| **Catalog & Doctors CMS** | `catalog.manage` / `doctors.manage` / `content.verify_clinical` | `CRUD /admin/categories`, `CRUD /admin/services`, `CRUD /admin/doctors`, `POST /admin/content/{type}/{id}/verify` |
| **Transformations & CMS** | `cms.manage` / `gallery.manage` / `testimonials.manage` | `CRUD /admin/pages`, `CRUD /admin/faqs`, `CRUD /admin/gallery`, `CRUD /admin/testimonials` |
| **Notifications** | `notifications.manage` | `CRUD /admin/notifications/templates`, `GET /admin/notifications/logs`, `POST /admin/notifications/{log}/retry` |
| **Reporting & Analytics** | `reports.view_operational` / `reports.view_marketing` / `reports.export` | `GET /admin/reports`, `GET /admin/reports/{type}`, `GET /admin/reports/{type}/export` |
| **Security, Users & Config** | `users.manage` / `audit.view` / `settings.manage` | `CRUD /admin/users`, `GET /admin/roles`, `GET /admin/audit-logs`, `GET/POST /admin/settings`, `GET/POST /admin/branches` |

---

## 5. Versioned API & Webhook Routes (`routes/api.php`)

- **Public Read & Booking API (`/api/v1/public/*`):** Clinic profile, services, doctors, availability slots, booking creation, enquiry creation, camp pre-registration (stateless/CSRF-protected, strict rate limits, zero PHI leakage).
- **Authenticated Internal / Mobile API (`/api/v1/*` via Sanctum):** Scanner verification, Patient Portal endpoints, Clinician daily schedule.
- **Provider Webhooks (`/api/webhooks/*`):**
  - `GET/POST /api/webhooks/whatsapp` (Meta WhatsApp Cloud API delivery/read receipts — verified via `X-Hub-Signature-256` HMAC).
  - `POST /api/webhooks/sms` (SMS delivery status callbacks — verified via provider signature/IP allow-list).
  - `POST /api/webhooks/payments/{gateway}` (Phase 4 deposit webhooks — verified via gateway HMAC + idempotency key).
