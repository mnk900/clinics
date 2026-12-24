# 03 — Existing Module Inventory: Maxcare Clinics

This document catalogs every controller, model, service, view, middleware, configuration, and asset module currently present in the Maxcare Clinics codebase, detailing its responsibilities, dependencies, and known defects.

---

## 1. Public-Facing Modules

### 1.1 Homepage & Brand Portal (`HomeController`)
- **Files:** [HomeController.php](file:///c:/xampp/htdocs/maxcare_clinic/app/Http/Controllers/HomeController.php), [home.blade.php](file:///c:/xampp/htdocs/maxcare_clinic/resources/views/home.blade.php), [layouts/app.blade.php](file:///c:/xampp/htdocs/maxcare_clinic/resources/views/layouts/app.blade.php)
- **Functionality:**
  - Displays hero banner with value metrics, quick-booking widget, 3 core specialization cards, up to 6 featured treatments, interactive Before/After comparison slider, doctor profile cards, and Rawalpindi location/contact/map section.
  - Persistent floating WhatsApp button and top announcement bar.
- **Defects Identified:**
  - Quick-booking form sends `?category=...` (ignored on `/booking`) and omits `name` on `<input type="date">` (date is never submitted).
  - Hardcodes `Mon – Sat 10:00 AM – 8:00 PM` (contradicting live DB `Sat–Thu 10 AM – 10 PM, Friday Closed`).
  - Hardcodes unverified statistics (`3,500+ Successful FUE Transplants`, `100% Natural Smile Designs`, `12+ Yrs`).
  - Renders empty `#gallery` section when 0 cases are published (live site).
  - Prepends `+` to `phone_whatsapp`, resulting in `++92 300 0559132` and broken `wa.me` links on live site.
  - Footer hardcodes 6 specific treatment names that do not exist in live DB and has dead `#` links for Privacy Policy, Terms of Service, and Medical Disclaimer.

### 1.2 Specializations & Treatment Catalog (`ServiceController`)
- **Files:** [ServiceController.php](file:///c:/xampp/htdocs/maxcare_clinic/app/Http/Controllers/ServiceController.php), [services/index.blade.php](file:///c:/xampp/htdocs/maxcare_clinic/resources/views/services/index.blade.php), [services/category.blade.php](file:///c:/xampp/htdocs/maxcare_clinic/resources/views/services/category.blade.php), [services/show.blade.php](file:///c:/xampp/htdocs/maxcare_clinic/resources/views/services/show.blade.php)
- **Functionality:**
  - `/services`: Lists all active categories and their active services.
  - `/services/{category:slug}`: Category landing page listing active treatments.
  - `/services/{category:slug}/{service:slug}`: Treatment detail page with image, clinical overview, `benefits_json` list, fee/duration sidebar, CTA to booking, and up to 3 related services.
- **Defects Identified:**
  - Null/unset `starting_price` renders as **`PKR 0`** across all templates.
  - `services/category.blade.php` does not display service banner images (unlike `services/index.blade.php` and `home.blade.php`).
  - `services/show.blade.php` fetches `$specialists = Specialist::where('is_active', true)->get()` (line 30) and passes it to the view, **but the view never renders `$specialists`** (wasted query + missing doctor attribution).
  - Hardcoded sidebar text (`Mon – Sat: 10:00 AM – 8:00 PM`, `No waiting queue`).
  - No search, category filtering, FAQ accordion, preparation/recovery guidelines, or treatment-specific JSON-LD schema.

### 1.3 Priority Appointment Booking Engine (`BookingController` + `AppointmentBookingService`)
- **Files:** [BookingController.php](file:///c:/xampp/htdocs/maxcare_clinic/app/Http/Controllers/BookingController.php), [AppointmentBookingService.php](file:///c:/xampp/htdocs/maxcare_clinic/app/Services/AppointmentBookingService.php), [booking/index.blade.php](file:///c:/xampp/htdocs/maxcare_clinic/resources/views/booking/index.blade.php)
- **Functionality:**
  - 4-step Alpine.js wizard: (1) Select Procedure → (2) Select Specialist (or "Next Available") → (3) Pick Date & 30-min Slot via `GET /api/booking/available-slots` → (4) Enter Patient Details & submit via `POST /api/booking/store` → (5) Confirmation screen with reference token (`MCC-YYYYMMDD-XXXX`) and pre-filled WhatsApp link.
- **Defects Identified:**
  - **Ignores `clinic_hours` & `clinic_settings`:** Hardcodes Sunday closed and 10:00–20:00 slots (allows Friday bookings on live site when clinic is closed!).
  - **No server-side availability/conflict check on `store()`:** Double-bookings, blocked slots, invalid time strings (`"99:99"`), and past slots on today's date are all accepted.
  - **Ignores service `duration_minutes`:** A 60-minute procedure only blocks one 30-minute slot.
  - **No specialist-to-service filtering:** Any specialist can be selected for any procedure.
  - **Pre-selected URL params broken:** `?service_id=X` / `?specialist_id=Y` select the IDs in Alpine.js but leave `selectedServiceName` blank and `selectedSpecialistName` as `"Next Available Specialist"` on the confirmation screen.
  - **No SMS/Email confirmation or calendar invite (`.ics`):** Relies solely on user clicking a manual WhatsApp redirect.
  - **No booking lookup, reschedule, or self-service cancellation** for patients.
  - Invalid HTML markup on line 60 (`space-y-6">` outside `class=""`).

### 1.4 Patient Inquiry Endpoint (`InquiryController`)
- **Files:** [InquiryController.php](file:///c:/xampp/htdocs/maxcare_clinic/app/Http/Controllers/InquiryController.php), [Inquiry.php](file:///c:/xampp/htdocs/maxcare_clinic/app/Models/Inquiry.php)
- **Functionality:** Accepts `POST /inquiry/store` (throttled `6,1`) and inserts into `inquiries`.
- **Defects Identified:** **Orphaned module**—no public form submits to this route, no email/WhatsApp alert is sent on submission, and no Admin UI exists to view or respond to inquiries.

---

## 2. Authentication & Staff Administration Modules

### 2.1 Staff Authentication (`AuthController`)
- **Files:** [AuthController.php](file:///c:/xampp/htdocs/maxcare_clinic/app/Http/Controllers/AuthController.php), [auth/login.blade.php](file:///c:/xampp/htdocs/maxcare_clinic/resources/views/auth/login.blade.php)
- **Functionality:** Email/password session login (`Auth::attempt`), remember-me checkbox, session regeneration, logout with CSRF token invalidation.
- **Defects Identified:**
  - **CRITICAL:** `auth/login.blade.php:65-69` publicly displays `admin@maxcareclinics.pk / password` and `reception@maxcareclinics.pk / password` on live production.
  - **No rate limiting / brute-force lockout** on `POST /login`.
  - **No password reset / forgot password flow** (despite `password_reset_tokens` table).
  - **No MFA / 2FA** for healthcare staff accounts.
  - **No role-based redirect or role guard** (a `Patient` user could log in and land on `/admin`).

### 2.2 Reception Dashboard (`Admin\DashboardController`)
- **Files:** [DashboardController.php](file:///c:/xampp/htdocs/maxcare_clinic/app/Http/Controllers/Admin/DashboardController.php), [admin/dashboard.blade.php](file:///c:/xampp/htdocs/maxcare_clinic/resources/views/admin/dashboard.blade.php), [layouts/admin.blade.php](file:///c:/xampp/htdocs/maxcare_clinic/resources/views/layouts/admin.blade.php)
- **Functionality:** Displays 4 KPI cards (`Today's Queue`, `Pending`, `Confirmed`, `Completed`) and Today's Operational Queue table with inline status dropdown.
- **Defects Identified:**
  - Queries `$stats['total_inquiries']`, `$stats['total_services']`, `$stats['total_specialists']`, `$stats['total_appointments']`, and `$recentInquiries`—**none of these are displayed** in `dashboard.blade.php`.
  - Sidebar layout is fixed `w-64` with **no mobile/tablet responsive drawer toggle** (unusable on mobile screens).
  - No quick-create walk-in appointment button, no revenue/utilization charts, no calendar view.

### 2.3 Appointment Queue & CSV Export (`Admin\AppointmentAdminController`)
- **Files:** [AppointmentAdminController.php](file:///c:/xampp/htdocs/maxcare_clinic/app/Http/Controllers/Admin/AppointmentAdminController.php), [admin/appointments/index.blade.php](file:///c:/xampp/htdocs/maxcare_clinic/resources/views/admin/appointments/index.blade.php)
- **Functionality:** Paginated appointment directory with filtering by date, status, search (name/phone/ref), inline status update (`pending`, `confirmed`, `completed`, `cancelled`, `no_show`), and CSV export.
- **Defects Identified:**
  - Controller supports `specialist_id` filtering (`$specialists` is passed to the view), **but the filter form omits the specialist dropdown**.
  - **CSV Formula Injection:** Unsanitized patient input written directly to CSV cells.
  - No staff-created (walk-in/phone) appointment form, no rescheduling capability, no internal staff notes vs patient notes separation, no automated notification when status changes to `confirmed`/`cancelled`.
  - Pagination uses unstyled default Tailwind views while CDN Tailwind does not scan `vendor/laravel/framework/src/Illuminate/Pagination/`.

### 2.4 Schedule Lockouts (`Admin\BlockedSlotAdminController`)
- **Files:** [BlockedSlotAdminController.php](file:///c:/xampp/htdocs/maxcare_clinic/app/Http/Controllers/Admin/BlockedSlotAdminController.php), [admin/blocked_slots/index.blade.php](file:///c:/xampp/htdocs/maxcare_clinic/resources/views/admin/blocked_slots/index.blade.php)
- **Functionality:** Create and delete date + time-window lockouts for a specific specialist or the entire clinic.
- **Defects Identified:**
  - No validation that `end_time > start_time` or valid `H:i` format (`'required|string'`).
  - No check for **existing confirmed appointments** that conflict with a newly created lockout (patients are never warned or rescheduled).
  - No recurring weekly schedule management or holiday calendar UI (the `clinic_hours` table has no admin interface).

### 2.5 Brand Identity & Clinic Settings (`Admin\ClinicSettingAdminController`)
- **Files:** [ClinicSettingAdminController.php](file:///c:/xampp/htdocs/maxcare_clinic/app/Http/Controllers/Admin/ClinicSettingAdminController.php), [admin/settings/index.blade.php](file:///c:/xampp/htdocs/maxcare_clinic/resources/views/admin/settings/index.blade.php)
- **Functionality:** Upload site logo and update tagline, phone numbers, email, street address, Google Maps embed URL, and display hours text.
- **Defects Identified:**
  - **Zero input validation** on text/URL/email/phone fields—accepts arbitrary POST keys and inserts them directly into `clinic_settings`.
  - Allows raw `.svg` logo uploads into `public/uploads/settings/` (Stored XSS vector) and never deletes replaced logo files.
  - Operating hours text inputs are purely cosmetic—they do **not** update booking availability (`clinic_hours` / `AppointmentBookingService`).
  - Key mismatch (`email_primary` vs `clinic_email`).

### 2.6 Treatments & Services CMS (`Admin\ServiceAdminController`)
- **Files:** [ServiceAdminController.php](file:///c:/xampp/htdocs/maxcare_clinic/app/Http/Controllers/Admin/ServiceAdminController.php), [admin/services/index.blade.php](file:///c:/xampp/htdocs/maxcare_clinic/resources/views/admin/services/index.blade.php)
- **Functionality:** Paginated CRUD + active toggle + banner image upload for treatments.
- **Defects Identified:**
  - **Cannot edit `full_details` or `benefits_json`** in either the Add or Edit modal (fields exist in DB and public views, but are missing from Admin forms!).
  - **No Category CRUD module**—admins cannot create, rename, reorder, or hide `service_categories`.
  - Appends random 4-char suffix to slugs (`Str::random(4)`).
  - Deleting a service **cascades and destroys historical appointments**.
  - Allows unsanitized `.svg` uploads and never deletes old uploaded images.
  - Edit modal Alpine `editData = {{ json_encode($srv) }}` inside HTML double-quoted attribute breaks if descriptions contain quotes/newlines or special characters.

### 2.7 Doctors & Specialists CMS (`Admin\DoctorAdminController`)
- **Files:** [DoctorAdminController.php](file:///c:/xampp/htdocs/maxcare_clinic/app/Http/Controllers/Admin/DoctorAdminController.php), [admin/doctors/index.blade.php](file:///c:/xampp/htdocs/maxcare_clinic/resources/views/admin/doctors/index.blade.php)
- **Functionality:** CRUD + active toggle + avatar upload for clinic specialists.
- **Defects Identified:**
  - No assignment to services/categories, no individual schedule/working hours, no PMDC number/experience/languages fields, no link to `users` account.
  - Allows unsanitized `.svg` uploads and leaks old files on replace/delete.
  - Same unsafe inline `json_encode($doc)` in Alpine `@click` attribute.

### 2.8 Before & After Gallery CMS (`Admin\GalleryAdminController`)
- **Files:** [GalleryAdminController.php](file:///c:/xampp/htdocs/maxcare_clinic/app/Http/Controllers/Admin/GalleryAdminController.php), [admin/gallery/index.blade.php](file:///c:/xampp/htdocs/maxcare_clinic/resources/views/admin/gallery/index.blade.php)
- **Functionality:** CRUD + publish toggle + before/after image upload.
- **Defects Identified:**
  - **No patient consent tracking/verification** before publishing clinical photos.
  - Allows unsanitized `.svg` uploads and leaks old files on replace/delete.
  - No image resizing/watermarking/EXIF metadata stripping (clinical photos uploaded from phones may leak GPS/device EXIF metadata!).

---

## 3. Infrastructure, Providers & Cross-Cutting Modules

| Component | File | Current Behavior & Issues |
|---|---|---|
| **Application Bootstrap** | [bootstrap/app.php](file:///c:/xampp/htdocs/maxcare_clinic/bootstrap/app.php) | Default Laravel 12 setup. No custom security headers middleware, no trusted proxy configuration, no Spatie role/permission middleware aliases registered (`role`, `permission`, `role_or_permission`). |
| **App Service Provider** | [AppServiceProvider.php](file:///c:/xampp/htdocs/maxcare_clinic/app/Providers/AppServiceProvider.php) | Shares `$clinicSettings` globally via uncached DB query on every request. |
| **Models (10)** | `app/Models/*.php` | All 9 custom models use `protected $guarded = []` (no mass-assignment allow-lists). No SoftDeletes, no Encrypted casts, no Scopes, no Factories (except `UserFactory`). |
| **Seeder** | [DatabaseSeeder.php](file:///c:/xampp/htdocs/maxcare_clinic/database/seeders/DatabaseSeeder.php) | Seeds demo accounts with `'password'`, demo doctors/services, and clinic settings. |
| **Missing Core Modules** | *(Not Built)* | **User & Role Management UI**, **Patient Portal / Patient Records**, **Clinic Hours & Doctor Roster UI**, **Inquiry Inbox**, **Legal/CMS Pages**, **Testimonials & FAQs**, **Notification Engine (Email/SMS/WhatsApp API)**, **Audit Logs**, **Media Library**. |
