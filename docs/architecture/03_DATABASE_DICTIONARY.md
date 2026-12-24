# 03 — Complete Database Dictionary & Data Retention Policy

**Engine:** InnoDB (`utf8mb4` / `utf8mb4_unicode_ci`)  
**Encryption Standard:** Sensitive PHI columns (`*_enc`) encrypted at application layer via Laravel `encrypted` cast (`AES-256-CBC` with key-rotation support via `APP_PREVIOUS_KEYS`).  
**Standard Audit Columns:** All core domain tables include `created_at`, `updated_at`, and `created_by` / `updated_by` (`FK -> users.id ON DELETE SET NULL`) where staff-authored.

---

## 1. Core Identity & Organization Tables

### 1.1 `users` (Staff, Clinicians & Optional Patient Portal Accounts)
| Column | Type / Constraints | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED PK AUTO_INCREMENT` | Primary key |
| `name` | `VARCHAR(150) NOT NULL` | Full display name |
| `email` | `VARCHAR(191) NOT NULL UNIQUE` | Login identifier |
| `phone_e164` | `VARCHAR(20) NULL INDEX` | Normalized mobile for 2FA/alerts |
| `password` | `VARCHAR(255) NOT NULL` | Bcrypt (rounds ≥ 12) / Argon2id |
| `two_factor_secret` | `TEXT NULL` | Encrypted TOTP secret (mandatory for clinical/admin roles) |
| `two_factor_recovery_codes` | `TEXT NULL` | Encrypted recovery codes |
| `two_factor_confirmed_at` | `TIMESTAMP NULL` | 2FA activation timestamp |
| `is_active` | `BOOLEAN DEFAULT 1 INDEX` | Account suspension switch |
| `password_changed_at` | `TIMESTAMP NULL` | Enforces initial rotation |
| `last_login_at` | `TIMESTAMP NULL` | Security monitoring |
| `remember_token` | `VARCHAR(100) NULL` | Session token |
| `created_at`, `updated_at`, `deleted_at` | `TIMESTAMP NULL` | **Soft delete required** (preserves audit FK integrity) |

### 1.2 `branches`
| Column | Type / Constraints | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED PK` | Primary key |
| `code` | `VARCHAR(30) UNIQUE` | e.g., `RWP-HQ` |
| `name` | `VARCHAR(150) NOT NULL` | e.g., `Maxcare Clinics — Chandni Chowk, Rawalpindi` |
| `address`, `city`, `country_code` | `TEXT`, `VARCHAR(80)`, `CHAR(2)` | Verified physical address |
| `latitude`, `longitude` | `DECIMAL(10,7)` | Verified coordinates (single source for Map + JSON-LD) |
| `google_maps_embed_url` | `VARCHAR(500)` | Validated `https://www.google.com/maps/embed*` |
| `primary_phone_e164`, `whatsapp_phone_e164`, `landline`, `email` | `VARCHAR` | Normalized E.164 contact numbers |
| `timezone` | `VARCHAR(64) DEFAULT 'Asia/Karachi'` | Per-branch timezone |
| `is_default`, `is_active` | `BOOLEAN` | Default branch flag |
| `created_at`, `updated_at`, `deleted_at` | `TIMESTAMP NULL` | **Soft delete required** |

### 1.3 `patients` (Canonical Patient Identity — Single Source of Personal Data)
| Column | Type / Constraints | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED PK` | Primary key |
| `user_id` | `BIGINT UNSIGNED NULL UNIQUE FK -> users.id (SET NULL)` | Populated only if patient activates Portal account |
| `mrn` | `VARCHAR(32) NOT NULL UNIQUE` | Medical Record Number (`MRN-2026-000001`) |
| `full_name` | `VARCHAR(150) NOT NULL` | Canonical patient full name |
| `phone_e164` | `VARCHAR(20) NULL UNIQUE` | Primary deduplication key (`+923001234567`) |
| `whatsapp_e164` | `VARCHAR(20) NULL` | Separate WhatsApp number if different |
| `email` | `VARCHAR(191) NULL INDEX` | Secondary lookup & email delivery |
| `date_of_birth` | `DATE NULL` | Clinical demographics |
| `gender` | `ENUM('male','female','other','prefer_not_to_say') NULL` | Demographics |
| `country_code` | `CHAR(2) DEFAULT 'PK' INDEX` | ISO-3166-1 alpha-2 (drives local vs international reporting) |
| `city` | `VARCHAR(100) NULL` | City of residence |
| `preferred_language` | `VARCHAR(10) DEFAULT 'en'` | `en` / `ur` / `ar` |
| `patient_type` | `ENUM('local','international','camp') DEFAULT 'local' INDEX` | Origin segment |
| `medical_history_enc` | `LONGTEXT NULL` | **AES-256 Encrypted PHI** |
| `allergies_enc` | `TEXT NULL` | **AES-256 Encrypted PHI** |
| `created_by`, `updated_by` | `BIGINT UNSIGNED NULL FK -> users.id (SET NULL)` | Audit attribution |
| `anonymized_at` | `TIMESTAMP NULL` | Set when data retention anonymization completes |
| `created_at`, `updated_at`, `deleted_at` | `TIMESTAMP NULL` | **Soft delete required** (never hard-delete active clinical history) |

**Indexes:** `UNIQUE(mrn)`, `UNIQUE(phone_e164)`, `INDEX(email)`, `INDEX(country_code, patient_type)`, `INDEX(deleted_at)`.

---

## 2. Clinical Catalog, Doctors & CMS Tables

### 2.1 `service_categories`
- **PK:** `id` | **UK:** `slug`
- **Columns:** `title`, `slug`, `description`, `icon`, `display_order (INT DEFAULT 0)`, `meta_title`, `meta_description`, `is_active (BOOL)`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_at`.
- **Indexes:** `INDEX(is_active, display_order)`.
- **Soft Delete:** Required (`services.category_id` uses `ON DELETE RESTRICT`).

### 2.2 `services`
- **PK:** `id` | **UK:** `slug` | **FK:** `category_id -> service_categories.id (RESTRICT)`, `verified_by -> users.id (SET NULL)`.
- **Columns:** `title`, `slug`, `short_description`, `full_details`, `benefits_json (JSON)`, `preparation_notes`, `aftercare_notes`, `recovery_timeline`, `image_path`, `duration_minutes (SMALLINT DEFAULT 30)`, `buffer_minutes (SMALLINT DEFAULT 0)`, `price_type ENUM('fixed','starting_from','range','consultation_required')`, `starting_price DECIMAL(12,2) NULL`, `max_price DECIMAL(12,2) NULL`, `intl_starting_usd DECIMAL(10,2) NULL`, `is_international_eligible (BOOL)`, `is_featured (BOOL)`, `publish_status ENUM('draft','pending_review','published','archived')`, `verified_at`, `display_order`, `meta_title`, `meta_description`, `created_by`, `updated_by`, `deleted_at`.
- **Indexes:** `INDEX(category_id, publish_status, display_order)`, `INDEX(is_featured, publish_status)`, `INDEX(is_international_eligible, publish_status)`.
- **Soft Delete:** Required (never cascade-delete historical appointments).

### 2.3 `specialists` & `specialist_service`
- **`specialists`:** `id PK`, `user_id NULL UNIQUE FK -> users.id (SET NULL)`, `primary_branch_id FK -> branches.id (RESTRICT)`, `name`, `slug UK`, `title`, `pmdc_number VARCHAR(50) NULL UNIQUE`, `qualification_summary`, `years_experience TINYINT UNSIGNED`, `languages_json JSON`, `bio`, `avatar_path`, `consultation_fee DECIMAL(10,2) NULL`, `accepts_international BOOL`, `is_active BOOL`, `verified_by FK`, `verified_at`, `display_order`, `deleted_at`.
- **`specialist_service` (Pivot):** Composite PK `(specialist_id, service_id)`, FKs with `CASCADE`, optional `custom_duration_minutes SMALLINT NULL`.

### 2.4 `before_after_cases`, `testimonials`, `cms_pages`, `cms_page_revisions`, `faqs`
- **`before_after_cases`:** `id PK`, `service_id FK (RESTRICT)`, `specialist_id FK (SET NULL)`, `patient_consent_id FK -> patient_consents.id (RESTRICT)`, `title`, `before_image_path`, `after_image_path`, `case_summary`, `treatment_timeline`, `publish_status ENUM('draft','pending_review','published','archived')`, `verified_by FK`, `verified_at`, `display_order`, `deleted_at`.
  - *Rule:* Database/Application check prevents `publish_status = 'published'` if `patient_consent_id IS NULL` or `verified_at IS NULL`.
- **`testimonials`:** `id PK`, `patient_id FK (SET NULL)`, `service_id FK (SET NULL)`, `specialist_id FK (SET NULL)`, `display_name`, `patient_country`, `rating TINYINT (1-5)`, `content`, `source ENUM('verified_visit','google','international')`, `publish_status ENUM('pending','verified','published','rejected')`, `verified_by FK`, `verified_at`, `deleted_at`.
- **`cms_pages`:** `id PK`, `slug UK`, `page_type ENUM('legal','landing','info')`, `title`, `body_html LONGTEXT`, `version VARCHAR(20)`, `publish_status ENUM('draft','pending_review','published','archived')`, `verified_by FK`, `verified_at`, `meta_title`, `meta_description`, `deleted_at`.
- **`cms_page_revisions`:** `id PK`, `cms_page_id FK (CASCADE)`, `version`, `title`, `body_html`, `changed_by FK`, `change_notes`, `created_at` (immutable revision history).
- **`faqs`:** `id PK`, `service_id FK (SET NULL)`, `scope ENUM('general','service','international','camp')`, `question`, `answer`, `display_order`, `is_published`, `deleted_at`.

---

## 3. Scheduling, Local Appointments & CRM Tables

### 3.1 `clinic_hours`, `specialist_schedules`, `blocked_slots`
- **`clinic_hours`:** `id PK`, `branch_id FK (CASCADE)`, `day_of_week TINYINT (0..6)`, `open_time TIME`, `close_time TIME`, `is_closed BOOL`. **Unique Constraint:** `UNIQUE(branch_id, day_of_week)`.
- **`specialist_schedules`:** `id PK`, `specialist_id FK (CASCADE)`, `branch_id FK (CASCADE)`, `day_of_week TINYINT`, `start_time TIME`, `end_time TIME`, `chair_capacity TINYINT DEFAULT 1`, `is_active BOOL`. **Index:** `INDEX(specialist_id, branch_id, day_of_week)`.
- **`blocked_slots`:** `id PK`, `branch_id FK (CASCADE)`, `specialist_id NULL FK (CASCADE)`, `date DATE`, `start_time TIME`, `end_time TIME`, `reason`, `created_by FK`, `deleted_at`. **Index:** `INDEX(branch_id, date, specialist_id)`.

### 3.2 `appointments`
| Column | Type / Constraints | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED PK` | Primary key |
| `reference_no` | `VARCHAR(32) UNIQUE` | e.g., `MCC-20261224-A7K2` |
| `branch_id` | `BIGINT UNSIGNED FK -> branches.id (RESTRICT)` | Clinic branch |
| `patient_id` | `BIGINT UNSIGNED FK -> patients.id (RESTRICT)` | Canonical patient identity |
| `specialist_id` | `BIGINT UNSIGNED NULL FK -> specialists.id (SET NULL)` | Assigned clinician |
| `service_id` | `BIGINT UNSIGNED FK -> services.id (RESTRICT)` | **Changed from CASCADE to RESTRICT** |
| `international_case_id` | `BIGINT UNSIGNED NULL FK -> international_cases.id (SET NULL)` | Links international arrival visits |
| `rescheduled_from_id` | `BIGINT UNSIGNED NULL FK -> appointments.id (SET NULL)` | Full reschedule lineage |
| `patient_consent_id` | `BIGINT UNSIGNED NULL FK -> patient_consents.id (SET NULL)` | Proof of booking/privacy consent |
| `appointment_date` | `DATE NOT NULL` | Visit date |
| `start_time`, `end_time` | `TIME NOT NULL` | Exact interval for overlap checks |
| `duration_minutes` | `SMALLINT UNSIGNED NOT NULL` | Snapshot of service duration |
| `visit_type` | `ENUM('in_clinic','video_consultation','follow_up')` | Supports telehealth |
| `booking_source` | `ENUM('web','portal','reception','phone','whatsapp','camp_referral','international')` | Channel attribution |
| `patient_notes_enc` | `TEXT NULL` | **AES-256 Encrypted PHI** |
| `internal_notes_enc` | `TEXT NULL` | **AES-256 Encrypted staff-only notes** |
| `status` | `ENUM('pending','confirmed','checked_in','in_progress','completed','cancelled','no_show','rescheduled')` | Lifecycle state machine |
| `cancellation_reason` | `VARCHAR(255) NULL` | Audit reason |
| `confirmed_at`, `confirmed_by` | `TIMESTAMP NULL`, `FK -> users.id` | Confirmation audit |
| `created_by`, `updated_by` | `FK -> users.id (SET NULL)` | Audit attribution |
| `created_at`, `updated_at`, `deleted_at` | `TIMESTAMP NULL` | **Soft delete required** |

**Indexes:** `INDEX(branch_id, appointment_date, status)`, `INDEX(specialist_id, appointment_date, start_time, end_time)`, `INDEX(patient_id, appointment_date)`, `INDEX(status, appointment_date)`.

### 3.3 `enquiries` & `enquiry_followups`
- **`enquiries`:** `id PK`, `reference_no UK (ENQ-YYYYMMDD-XXXX)`, `patient_id FK (RESTRICT)`, `service_id FK (SET NULL)`, `preferred_specialist_id FK (SET NULL)`, `assigned_to FK -> users.id (SET NULL)`, `converted_appointment_id FK (SET NULL)`, `source_channel ENUM('website','whatsapp','phone','international','camp_referral','walk_in')`, `enquiry_type ENUM('general','clinical','pricing','international','camp')`, `priority ENUM('low','normal','high','urgent')`, `utm_source`, `utm_campaign`, `message_enc TEXT (AES-256)`, `status ENUM('new','assigned','in_progress','awaiting_patient','converted','closed_lost')`, `sla_due_at TIMESTAMP`, `first_responded_at TIMESTAMP`, `next_followup_at TIMESTAMP`, `created_by`, `updated_by`, `deleted_at`.
  - **Indexes:** `INDEX(status, assigned_to, sla_due_at)`, `INDEX(patient_id, created_at)`, `INDEX(source_channel, created_at)`.
- **`enquiry_followups`:** `id PK`, `enquiry_id FK (CASCADE)`, `actor_id FK -> users.id (RESTRICT)`, `channel ENUM('phone','whatsapp','email','in_person','internal_note')`, `summary_enc TEXT (AES-256)`, `next_action_at TIMESTAMP NULL`, `created_at`.

---

## 4. MAXCARE INTERNATIONAL & Quotation Tables

### 4.1 `international_cases`
- **PK:** `id` | **UK:** `case_no` (`INT-2026-0001`)
- **FKs:** `patient_id -> patients.id (RESTRICT)`, `source_enquiry_id -> enquiries.id (SET NULL)`, `coordinator_id -> users.id (SET NULL)`, `assigned_specialist_id -> specialists.id (SET NULL)`, `primary_service_id -> services.id (SET NULL)`.
- **Columns:** `origin_country_code CHAR(2)`, `preferred_currency CHAR(3) DEFAULT 'USD'`, `preferred_arrival_date DATE NULL`, `estimated_stay_days SMALLINT NULL`, `needs_airport_pickup BOOL`, `needs_hotel_assistance BOOL`, `needs_visa_letter BOOL`, `flight_details_enc TEXT NULL`, `hotel_details_enc TEXT NULL`, `clinical_summary_enc LONGTEXT NULL`, `status ENUM('intake','clinical_review','quotation_draft','quotation_sent','accepted','travel_scheduled','in_treatment','post_op_followup','closed')`, `created_by`, `updated_by`, `deleted_at`.
- **Indexes:** `INDEX(status, coordinator_id)`, `INDEX(patient_id)`, `INDEX(origin_country_code, created_at)`.

### 4.2 `quotations` & `quotation_items`
- **`quotations`:** `id PK`, `quote_no UK (QT-2026-0001-V1)`, `international_case_id FK (RESTRICT)`, `version_number TINYINT DEFAULT 1`, `access_token_hash CHAR(64) UNIQUE`, `currency_code CHAR(3)`, `exchange_rate_to_pkr DECIMAL(12,4)`, `subtotal DECIMAL(12,2)`, `discount_amount DECIMAL(12,2) DEFAULT 0`, `total_amount DECIMAL(12,2)`, `valid_until DATE`, `clinical_assumptions TEXT`, `inclusions_exclusions TEXT`, `pdf_path VARCHAR(255)` *(private disk)*, `status ENUM('draft','pending_clinical_review','pending_approval','approved','sent','viewed','accepted','revision_requested','expired','rejected')`, `prepared_by FK`, `clinically_verified_by FK`, `clinically_verified_at`, `approved_by FK`, `approved_at`, `patient_responded_at`, `patient_response_notes`, `deleted_at`.
  - **Unique Constraint:** `UNIQUE(international_case_id, version_number)`.
- **`quotation_items`:** `id PK`, `quotation_id FK (CASCADE)`, `service_id FK (SET NULL)`, `item_type ENUM('procedure','diagnostic','medication','hotel','transfer','other')`, `description VARCHAR(255)`, `quantity SMALLINT UNSIGNED`, `unit_price DECIMAL(12,2)`, `line_total DECIMAL(12,2)`, `display_order SMALLINT`.

---

## 5. Medical Camps & QR Check-In Tables

### 5.1 `camps` & `camp_staff_assignments`
- **`camps`:** `id PK`, `code UK (CMP-2026-01)`, `slug UK`, `title`, `camp_type ENUM('dental','medical','aesthetic','combined')`, `partner_organization`, `venue_name`, `venue_address`, `city`, `latitude`, `longitude`, `start_date DATE`, `end_date DATE`, `start_time TIME`, `end_time TIME`, `max_capacity INT UNSIGNED NULL`, `public_qr_token CHAR(36) UK`, `status ENUM('draft','published','registration_open','active','completed','archived')`, `camp_manager_id FK -> users.id (SET NULL)`, `created_by`, `updated_by`, `deleted_at`.
  - **Indexes:** `INDEX(status, start_date)`.
- **`camp_staff_assignments`:** `id PK`, `camp_id FK (CASCADE)`, `user_id FK (CASCADE)`, `assignment_role ENUM('manager','registration_staff','clinician','triage')`, `assigned_by FK`, `assigned_at`. **Unique Constraint:** `UNIQUE(camp_id, user_id)`.

### 5.2 `camp_registrations` & `camp_screenings`
- **`camp_registrations`:** `id PK`, `registration_no UK (CR-202601-0042)`, `camp_id FK (RESTRICT)`, `patient_id FK (RESTRICT)`, `patient_consent_id FK (SET NULL)`, `registration_source ENUM('qr_self','web_pre_reg','walk_in_staff')`, `status ENUM('registered','checked_in','triaged','screened','referred','no_show','cancelled')`, `checked_in_at TIMESTAMP NULL`, `checked_in_by FK -> users.id (SET NULL)`, `referral_enquiry_id FK -> enquiries.id (SET NULL)`, `created_by`, `deleted_at`.
  - **Unique Constraint:** `UNIQUE(camp_id, patient_id)` *(prevents duplicate registrations by the same visitor for the same camp!)*.
  - **Indexes:** `INDEX(camp_id, status)`, `INDEX(patient_id)`.
- **`camp_screenings`:** `id PK`, `camp_registration_id FK UNIQUE (CASCADE)`, `clinician_id FK -> users.id (RESTRICT)`, `screening_notes_enc TEXT (AES-256)`, `urgency_level ENUM('routine','priority','urgent')`, `recommended_service_id FK (SET NULL)`, `clinic_referral_recommended BOOL DEFAULT 0`, `screened_at TIMESTAMP`.

### 5.3 `qr_tokens` & `qr_checkins`
- **`qr_tokens`:** `id PK`, `token_id CHAR(36) UK (UUID)`, `token_hash CHAR(64) UK (SHA-256)`, `subject_type ENUM('camp_registration','appointment','camp_kiosk')`, `subject_id BIGINT UNSIGNED`, `status ENUM('active','used','revoked','expired')`, `expires_at TIMESTAMP`, `scan_count INT UNSIGNED DEFAULT 0`, `last_scanned_at TIMESTAMP NULL`, `created_at`.
  - **Indexes:** `INDEX(subject_type, subject_id)`, `INDEX(status, expires_at)`.
- **`qr_checkins`:** `id PK`, `qr_token_id FK (RESTRICT)`, `scanned_by FK -> users.id (RESTRICT)`, `scan_result ENUM('success','duplicate','expired','revoked','unauthorized_camp')`, `device_fingerprint VARCHAR(128)`, `ip_address VARCHAR(45)`, `scanned_at TIMESTAMP` *(append-only log, no soft delete)*.

---

## 6. Compliance, Documents, Notifications & Governance Tables

| Table | Key Columns & Indexes | Immutability / Soft Delete |
|---|---|---|
| **`patient_consents`** | `id PK`, `patient_id FK (RESTRICT)`, `consent_type ENUM`, `policy_version`, `context_type`, `context_id`, `ip_address`, `user_agent`, `accepted_at`, `revoked_at`. `INDEX(patient_id, consent_type)`. | **Append-only** (revocation sets `revoked_at`, never deleted). |
| **`patient_documents`** | `id PK`, `patient_id FK (RESTRICT)`, `attachable_type`, `attachable_id`, `category ENUM`, `disk`, `storage_path`, `original_filename_enc`, `mime_type`, `size_bytes`, `sha256_checksum`, `uploaded_by FK`, `visible_to_patient BOOL`, `deleted_at`. `INDEX(patient_id, category)`. | **Soft delete** + physical purge only on retention expiry. |
| **`notification_templates`** | `id PK`, `code UK`, `channel ENUM('email','whatsapp','sms')`, `subject`, `body_template`, `external_template_name`, `is_active`, `updated_by`. | Standard CRUD + audit log. |
| **`notification_logs`** | `id PK`, `template_id FK (SET NULL)`, `patient_id FK (SET NULL)`, `notifiable_type`, `notifiable_id`, `channel`, `recipient_masked`, `status ENUM`, `provider_message_id`, `error_message`, `sent_at`, `delivered_at`. `INDEX(status, created_at)`, `INDEX(notifiable_type, notifiable_id)`. | Append-only log. |
| **`audit_logs`** | `id PK`, `actor_id FK (SET NULL)`, `actor_role`, `action`, `subject_type`, `subject_id`, `old_values_redacted JSON`, `new_values_redacted JSON`, `ip_address`, `user_agent`, `created_at`. `INDEX(actor_id, created_at)`, `INDEX(subject_type, subject_id)`, `INDEX(action, created_at)`. | **Strictly Append-Only** (DB user has no UPDATE/DELETE UI). |
| **`clinic_settings`** | `id PK`, `key UK`, `label`, `value`, `group`, `type`, `is_public BOOL`, `updated_by FK`. | Whitelisted keys only; cached with observer invalidation. |

---

## 7. Data Retention & Anonymization Policy

| Data Class | Tables | Active Retention | Archival / Anonymization Action | Legal / Clinical Rationale |
|---|---|---|---|---|
| **Clinical & Appointment Records** | `patients`, `appointments`, `international_cases`, `quotations`, `camp_screenings`, `patient_documents` | **7 years** from last clinical encounter (or age 21 for pediatric patients) | Archive to encrypted cold storage; upon verified erasure request (where legally permissible), anonymize PII (`full_name='Anonymized'`, nullify phone/email/notes, set `anonymized_at`) while retaining non-identifying aggregate counts. | Medical record retention & medico-legal protection. |
| **Consent Records** | `patient_consents` | **7 years** after consent revocation or publication takedown | Retain immutable proof of historical consent. | Proves lawful processing & clinical photo authorization. |
| **Unconverted Marketing/General Enquiries** | `enquiries`, `enquiry_followups` (status `closed_lost`) | **2 years** from closure | Automated scheduled job redacts `message_enc` & `summary_enc`; removes unlinked non-patient contact details. | Data minimization principle. |
| **Camp Visitor Registrations (Non-Referred)** | `camp_registrations`, `qr_tokens`, `qr_checkins` | **2 years** post-camp completion | Expire/revoke `qr_tokens` immediately at `camp.end_date + 24h`; anonymize non-referred visitor logs after 2 years. | Minimizes outreach PII footprint. |
| **Security & PHI Audit Logs** | `audit_logs` | **3 years** hot DB + **4 years** encrypted cold archive (7 yrs total) | Append-only; monthly signed archive export before pruning hot table. | Forensics & regulatory auditability. |
| **Notification Telemetry & Sessions** | `notification_logs`, `sessions`, `password_reset_tokens` | `sessions`: 2h idle; `tokens`: 60m; `notification_logs`: **1 year** | Automated daily Laravel scheduled pruning (`model:prune`). | Performance & hygiene. |
