# 02 — Existing Database Analysis: Maxcare Clinics

**Database Engine:** MariaDB `10.11.20` (Local XAMPP) / MySQL-compatible InnoDB (Hostinger Production)  
**Character Set / Collation:** `utf8mb4` / `utf8mb4_unicode_ci`  
**Total Tables:** 23 (10 Laravel/Spatie infrastructure tables + 9 custom clinic domain tables + 4 Spatie RBAC tables)  
**Migrations Applied:** 14 (`Batch 1`)

---

## 1. Entity Relationship Diagram (Current State)

```mermaid
erDiagram
    service_categories ||--o{ services : "category_id (CASCADE)"
    services ||--o{ appointments : "service_id (CASCADE)"
    services ||--o{ before_after_cases : "service_id (CASCADE)"
    services ||--o{ inquiries : "service_id (SET NULL)"
    specialists ||--o{ appointments : "specialist_id (SET NULL)"
    specialists ||--o{ blocked_slots : "specialist_id (CASCADE)"

    users ||--o{ model_has_roles : "polymorphic model_id"
    roles ||--o{ model_has_roles : "role_id (CASCADE)"
    users ||--o{ model_has_permissions : "polymorphic model_id"
    permissions ||--o{ model_has_permissions : "permission_id (CASCADE)"
    roles ||--o{ role_has_permissions : "role_id (CASCADE)"
    permissions ||--o{ role_has_permissions : "permission_id (CASCADE)"

    service_categories {
        bigint id PK
        string title
        string slug UK
        text description
        string icon
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    services {
        bigint id PK
        bigint category_id FK
        string title
        string slug UK
        text short_description
        longtext full_details
        string image_path
        json benefits_json
        int duration_minutes
        decimal starting_price
        boolean is_featured
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    specialists {
        bigint id PK
        string name
        string slug UK
        string title
        string qualification_summary
        text bio
        string avatar_path
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    appointments {
        bigint id PK
        string reference_no UK
        bigint specialist_id FK
        bigint service_id FK
        string patient_name
        string patient_phone
        string patient_email
        date appointment_date
        string appointment_time_slot
        text patient_notes
        enum status
        timestamp created_at
        timestamp updated_at
    }

    blocked_slots {
        bigint id PK
        bigint specialist_id FK
        date date
        time start_time
        time end_time
        string reason
        timestamp created_at
        timestamp updated_at
    }

    before_after_cases {
        bigint id PK
        bigint service_id FK
        string title
        string before_image_path
        string after_image_path
        text case_summary
        boolean is_published
        timestamp created_at
        timestamp updated_at
    }

    inquiries {
        bigint id PK
        string patient_name
        string patient_phone
        string email
        bigint service_id FK
        text message
        enum status
        timestamp created_at
        timestamp updated_at
    }

    clinic_hours {
        bigint id PK
        int day_of_week
        time open_time
        time close_time
        boolean is_closed
        timestamp created_at
        timestamp updated_at
    }

    clinic_settings {
        bigint id PK
        string key UK
        string label
        text value
        string group
        string type
        timestamp created_at
        timestamp updated_at
    }
```

> **Note:** `clinic_hours`, `clinic_settings`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, and `password_reset_tokens` have **no foreign keys** to domain entities. Notice also that **`users` has no link to `specialists` or `appointments`**, and **`specialists` has no link to `services` or `service_categories`**.

---

## 2. Table-by-Table Schema & Data Audit

### 2.1 Custom Domain Tables (9 Tables)

| Table | Engine | Local Rows | Primary/Unique Keys | Foreign Keys & Delete Rules | Key Schema & Data Issues |
|---|---|---|---|---|---|
| `service_categories` | InnoDB | 3 | `id` PK, `slug` UK | None | No `display_order` column; no SEO fields (`meta_title`, `meta_description`). |
| `services` | InnoDB | 9 (Live: 4) | `id` PK, `slug` UK | `category_id -> service_categories.id` (`ON DELETE CASCADE`) | **Dangerous `CASCADE`:** Deleting a category cascades to services → **permanently destroys historical `appointments`!** `starting_price` nullable (renders as `PKR 0` on live site); no `max_price`, `price_display_mode`, `display_order`, or `deleted_at` (soft deletes). Local DB contains test record `id=9` (`title='test'`). |
| `specialists` | InnoDB | 4 (Live: 4) | `id` PK, `slug` UK | None | **No link to `users` table** (Doctor login `doctor@maxcareclinics.pk` cannot view "my appointments"). **No pivot to `services`/`service_categories`**. No `pmdc_number`, `years_experience`, `consultation_fee`, `working_hours`, `languages`, or `deleted_at`. Local DB has test record `id=4` with copied qualifications. |
| `appointments` | InnoDB | 2 | `id` PK, `reference_no` UK | `specialist_id -> specialists.id` (`SET NULL`), `service_id -> services.id` (`CASCADE`) | **CRITICAL:** No `patient_id` (patients are denormalized strings on every row—zero longitudinal medical history). **No composite unique index** on `(specialist_id, appointment_date, appointment_time_slot)` to prevent double-booking. **No indexes** on `appointment_date`, `status`, or `patient_phone`. `appointment_time_slot` stored as `VARCHAR(255)` instead of `TIME` + `end_time`. `service_id` uses `ON DELETE CASCADE`—deleting a treatment wipes patient appointment history! `patient_notes` stores medical history in plaintext. |
| `blocked_slots` | InnoDB | 0 | `id` PK | `specialist_id -> specialists.id` (`CASCADE`) | No index on `date` or `(specialist_id, date)`; no `created_by` audit column; no validation ensuring `end_time > start_time`. |
| `clinic_hours` | InnoDB | 7 | `id` PK | None | **Completely orphaned / dead table:** Never queried anywhere in code! Missing `UNIQUE` constraint on `day_of_week`. Local DB has Sunday closed (`day_of_week=0, is_closed=1`, `10:00–20:00`), contradicting live site's `Sat–Thu 10 AM – 10 PM, Friday Closed`. |
| `before_after_cases` | InnoDB | 4 (Live: 0) | `id` PK | `service_id -> services.id` (`CASCADE`) | No `specialist_id` attribution; no `patient_consent_id` / consent proof column (critical for healthcare privacy compliance!); no `treatment_timeline` or `display_order`. Local DB has `id=4` (`hair`) attached to `Clear Invisible Aligners`. |
| `inquiries` | InnoDB | 0 | `id` PK | `service_id -> services.id` (`SET NULL`) | No public form writes to it; no admin UI reads/manages it; no `assigned_to`, `responded_at`, or `source` column. |
| `clinic_settings` | InnoDB | 10 | `id` PK, `key` UK | None | **Key mismatch bug:** Seeder inserts `email_primary`, while Blade views read `clinic_email` (so saving settings creates a duplicate row `clinic_email` alongside `email_primary`). Unvalidated free-form key creation in controller. |

### 2.2 Authentication, RBAC & Infrastructure Tables (14 Tables)
| Table | Local Rows | Observations |
|---|---|---|
| `users` | 3 | Seeded with `admin@maxcareclinics.pk`, `reception@maxcareclinics.pk`, `doctor@maxcareclinics.pk`—all using weak demo password `password`. Missing `phone`, `is_active`, `last_login_at`, `two_factor_secret`. |
| `roles` | 4 | `Super Admin`, `Clinic Staff / Receptionist`, `Doctor`, `Patient`. |
| `permissions` | **0** | **Completely empty.** No granular permissions defined. |
| `model_has_roles` | 3 | Maps the 3 staff users to roles, but **no middleware or policy checks them**. |
| `model_has_permissions` / `role_has_permissions` | 0 / 0 | Unused. |
| `sessions` | 22 | Active DB-backed sessions (no automated pruning monitoring). |
| `cache` / `cache_locks` | 2 / 0 | Stores `clinic_setting_*` cache keys, while `AppServiceProvider` bypasses cache and hits DB directly every request. |
| `jobs` / `job_batches` / `failed_jobs` | 0 / 0 / 0 | Queue tables exist, but **no jobs or queue workers** are implemented. |
| `password_reset_tokens` | 0 | Table exists, but **no forgot-password/reset routes or views** exist. |
| `migrations` | 14 | All 14 migrations recorded in Batch 1. |

### 2.3 Leftover SQLite Artifact
- `database/database.sqlite` exists in the repository directory (`0 bytes`, last modified `2026-09-15`). It is unused in runtime (only `:memory:` SQLite is used during PHPUnit tests).

---

## 3. Critical Database Integrity, Indexing & Compliance Deficiencies

### 3.1 Missing Patient Entity (Zero Healthcare CRM / EHR Foundation)
- Currently, **no `patients` table exists**. Every appointment repeats `patient_name`, `patient_phone`, `patient_email`, and `patient_notes`.
- Consequences:
  - Reception cannot look up a returning patient's visit history, allergies, consent forms, or past treatments.
  - A patient booking twice with slightly different phone formatting (`03001234567` vs `+92 300 1234567`) creates fragmented, unlinked records.
  - Patient Portal features (view/reschedule appointments, view prescriptions/care plans, upload documents, manage consent) are **impossible** without a normalized `patients` entity linked optionally to `users`.

### 3.2 Destructive Foreign Key Cascades on Clinical Records
- `appointments.service_id` → `ON DELETE CASCADE`
- `services.category_id` → `ON DELETE CASCADE`
- **Impact:** Deleting a single service category or retiring an old treatment **silently deletes every historical patient appointment record** associated with it. Clinical records must **never** cascade-delete; they require `RESTRICT` / `SET NULL` + **Soft Deletes (`deleted_at`)** on `services`, `service_categories`, `specialists`, `patients`, and `appointments`.

### 3.3 Missing Critical Indexes
Current queries perform full table scans on growing tables due to missing indexes:
- `appointments`: Missing composite index `(appointment_date, status)`, `(specialist_id, appointment_date, appointment_time_slot)`, `patient_phone`, `patient_email`.
- `blocked_slots`: Missing composite index `(date, specialist_id)`.
- `services`: Missing `(category_id, is_active, is_featured)`.
- `inquiries`: Missing `(status, created_at)`.
- `clinic_hours`: Missing `UNIQUE (day_of_week)`.

### 3.4 Missing Audit Logging & Healthcare Compliance Tables
For a healthcare platform handling PII/PHI, the schema currently lacks:
- **`audit_logs` / `activity_log`:** Who viewed, modified, exported, or deleted patient appointments or settings (and when / from which IP).
- **`consents` / `patient_consents`:** Versioned legal consent acceptance (Privacy Policy, Treatment Consent, Before/After Photo Publication Consent).
- **`notification_logs`:** Delivery status tracking for Email, WhatsApp Cloud API, and SMS reminders.
- **`specialist_service` (pivot) & `specialist_schedules`:** Mapping which doctors perform which procedures and each doctor's individual weekly shifts/chair capacity.
- **`faqs`, `testimonials` / `reviews`, `legal_pages` / `cms_pages`, `branches`:** Required to eliminate hardcoded copy and support multi-branch growth.

---

## 4. Recommended Schema Evolution Summary (Non-Destructive)

All proposed schema upgrades can be applied via **additive Laravel migrations** with zero loss of existing live data:
1. Convert `ON DELETE CASCADE` on `appointments.service_id` to `RESTRICT` and add `softDeletes()` across core clinical tables.
2. Normalize `patients` table (backfilling unique patients from existing `appointments` by normalized phone/email) and add nullable `patient_id` FK on `appointments` and `inquiries`.
3. Add `user_id` FK on `specialists`, create `specialist_service` pivot and `specialist_schedules` table, and wire `clinic_hours` into the booking engine with a `UNIQUE(day_of_week)` index.
4. Upgrade `appointments` with `start_time` (`TIME`), `end_time` (`TIME`), `duration_minutes`, `cancellation_reason`, `rescheduled_from_id`, `consent_accepted_at`, encrypted `patient_notes`, and slot-conflict protection.
5. Add `price_type` (`fixed`, `starting_from`, `range`, `consultation_required`) and `max_price` to `services` to permanently eliminate `PKR 0` displays.
6. Add `audit_logs`, `patient_consents`, `notification_logs`, `cms_pages`, `faqs`, and `patient_documents` (stored on private non-public disk).
