# 02 — Normalized Entity Relationship Diagram (ERD)

**Design Principle — Canonical Patient Identity Without Duplication:**  
Every person interacting with Maxcare Clinics—whether via a local appointment, a website/WhatsApp enquiry, a MAXCARE INTERNATIONAL case, or a medical/dental camp QR registration—resolves to a **single canonical record in `patients`** (matched via normalized E.164 `phone_e164` and/or `email`, assigned a unique Medical Record Number `mrn`). Downstream operational tables (`appointments`, `enquiries`, `international_cases`, `camp_registrations`, `patient_consents`, `patient_documents`) store **only `patient_id` FK**—eliminating repeated personal information across tables while preserving a unified longitudinal patient record.

---

## 1. Master Domain Overview Diagram

```mermaid
erDiagram
    users ||--o| patients : "optional portal login"
    users ||--o| specialists : "optional clinician login"
    branches ||--o{ clinic_hours : "branch_id"
    branches ||--o{ appointments : "branch_id"
    branches ||--o{ specialist_schedules : "branch_id"

    patients ||--o{ enquiries : "patient_id"
    patients ||--o{ appointments : "patient_id"
    patients ||--o{ international_cases : "patient_id"
    patients ||--o{ camp_registrations : "patient_id"
    patients ||--o{ patient_consents : "patient_id"
    patients ||--o{ patient_documents : "patient_id"
    patients ||--o{ testimonials : "patient_id"

    service_categories ||--o{ services : "category_id"
    services }o--o{ specialists : "specialist_service"
    services ||--o{ appointments : "service_id"
    services ||--o{ enquiries : "service_id"
    services ||--o{ before_after_cases : "service_id"
    services ||--o{ faqs : "service_id"

    specialists ||--o{ specialist_schedules : "specialist_id"
    specialists ||--o{ blocked_slots : "specialist_id"
    specialists ||--o{ appointments : "specialist_id"
    specialists ||--o{ international_cases : "assigned_specialist_id"
    specialists ||--o{ before_after_cases : "specialist_id"

    enquiries ||--o{ enquiry_followups : "enquiry_id"
    enquiries ||--o| appointments : "converted_appointment_id"
    enquiries ||--o| international_cases : "source_enquiry_id"

    international_cases ||--o{ quotations : "international_case_id"
    quotations ||--o{ quotation_items : "quotation_id"
    international_cases ||--o{ appointments : "international_case_id"

    camps ||--o{ camp_staff_assignments : "camp_id"
    camps ||--o{ camp_registrations : "camp_id"
    camp_registrations ||--o| camp_screenings : "camp_registration_id"
    camp_registrations ||--o| qr_tokens : "subject"
    appointments ||--o| qr_tokens : "subject"
    qr_tokens ||--o{ qr_checkins : "qr_token_id"

    patient_consents ||--o| before_after_cases : "consent_id"
    notification_templates ||--o{ notification_logs : "template_id"
    users ||--o{ audit_logs : "actor_id"
```

---

## 2. Sub-Diagram A: Core Identity, Clinical Catalog & CMS

```mermaid
erDiagram
    branches {
        bigint id PK
        string code UK
        string name
        string address
        string city
        string country_code
        decimal latitude
        decimal longitude
        string google_maps_embed_url
        string primary_phone_e164
        string whatsapp_phone_e164
        string landline
        string email
        string timezone
        boolean is_default
        boolean is_active
        timestamp deleted_at
    }

    patients {
        bigint id PK
        bigint user_id FK "NULLABLE UK"
        string mrn UK
        string full_name
        string phone_e164 UK "NULLABLE"
        string whatsapp_e164
        string email
        date date_of_birth
        string gender
        string country_code
        string city
        string preferred_language
        text medical_history_enc "AES-256"
        text allergies_enc "AES-256"
        string patient_type "local|international|camp"
        bigint created_by FK
        timestamp anonymized_at
        timestamp deleted_at
    }

    service_categories {
        bigint id PK
        string title
        string slug UK
        text description
        string icon
        int display_order
        string meta_title
        string meta_description
        boolean is_active
        bigint updated_by FK
        timestamp deleted_at
    }

    services {
        bigint id PK
        bigint category_id FK "RESTRICT"
        string title
        string slug UK
        text short_description
        longtext full_details
        json benefits_json
        text preparation_notes
        text aftercare_notes
        string recovery_timeline
        string image_path
        int duration_minutes
        int buffer_minutes
        string price_type "fixed|starting_from|range|consultation_required"
        decimal starting_price
        decimal max_price
        decimal intl_starting_usd
        boolean is_international_eligible
        boolean is_featured
        string publish_status "draft|pending_review|published|archived"
        bigint verified_by FK
        timestamp verified_at
        int display_order
        string meta_title
        string meta_description
        timestamp deleted_at
    }

    specialists {
        bigint id PK
        bigint user_id FK "NULLABLE UK"
        bigint primary_branch_id FK
        string name
        string slug UK
        string title
        string pmdc_number UK
        string qualification_summary
        int years_experience
        json languages_json
        text bio
        string avatar_path
        decimal consultation_fee
        boolean accepts_international
        boolean is_active
        bigint verified_by FK
        timestamp verified_at
        timestamp deleted_at
    }

    specialist_service {
        bigint specialist_id PK,FK
        bigint service_id PK,FK
        int custom_duration_minutes
    }

    before_after_cases {
        bigint id PK
        bigint service_id FK "RESTRICT"
        bigint specialist_id FK "SET NULL"
        bigint patient_consent_id FK "RESTRICT"
        string title
        string before_image_path
        string after_image_path
        text case_summary
        string treatment_timeline
        string publish_status "draft|pending_review|published|archived"
        bigint verified_by FK
        timestamp verified_at
        int display_order
        timestamp deleted_at
    }

    testimonials {
        bigint id PK
        bigint patient_id FK "SET NULL"
        bigint service_id FK "SET NULL"
        bigint specialist_id FK "SET NULL"
        string display_name
        string patient_country
        tinyint rating
        text content
        string source "verified_visit|google|international"
        string publish_status "pending|verified|published|rejected"
        bigint verified_by FK
        timestamp deleted_at
    }

    cms_pages {
        bigint id PK
        string slug UK
        string page_type "legal|landing|info"
        string title
        longtext body_html
        string version
        string publish_status "draft|pending_review|published|archived"
        bigint verified_by FK
        timestamp verified_at
        string meta_title
        string meta_description
        timestamp deleted_at
    }

    faqs {
        bigint id PK
        bigint service_id FK "NULLABLE"
        string scope "general|service|international|camp"
        string question
        text answer
        int display_order
        boolean is_published
    }

    branches ||--o{ specialists : "primary_branch_id"
    service_categories ||--o{ services : "category_id"
    services ||--o{ specialist_service : "service_id"
    specialists ||--o{ specialist_service : "specialist_id"
    services ||--o{ before_after_cases : "service_id"
    specialists ||--o{ before_after_cases : "specialist_id"
    patients ||--o{ testimonials : "patient_id"
    services ||--o{ testimonials : "service_id"
    services ||--o{ faqs : "service_id"
```

---

## 3. Sub-Diagram B: Scheduling, CRM & MAXCARE INTERNATIONAL Quotations

```mermaid
erDiagram
    clinic_hours {
        bigint id PK
        bigint branch_id FK
        tinyint day_of_week "0=Sun..6=Sat"
        time open_time
        time close_time
        boolean is_closed
    }

    specialist_schedules {
        bigint id PK
        bigint specialist_id FK
        bigint branch_id FK
        tinyint day_of_week
        time start_time
        time end_time
        tinyint chair_capacity
        boolean is_active
    }

    blocked_slots {
        bigint id PK
        bigint branch_id FK
        bigint specialist_id FK "NULLABLE"
        date date
        time start_time
        time end_time
        string reason
        bigint created_by FK
        timestamp deleted_at
    }

    appointments {
        bigint id PK
        string reference_no UK
        bigint branch_id FK "RESTRICT"
        bigint patient_id FK "RESTRICT"
        bigint specialist_id FK "SET NULL"
        bigint service_id FK "RESTRICT"
        bigint international_case_id FK "NULLABLE"
        bigint rescheduled_from_id FK "NULLABLE"
        bigint patient_consent_id FK "NULLABLE"
        date appointment_date
        time start_time
        time end_time
        int duration_minutes
        string visit_type "in_clinic|video_consultation|follow_up"
        string booking_source "web|portal|reception|phone|whatsapp|camp_referral|international"
        text patient_notes_enc "AES-256"
        text internal_notes_enc "AES-256"
        string status "pending|confirmed|checked_in|in_progress|completed|cancelled|no_show|rescheduled"
        string cancellation_reason
        timestamp confirmed_at
        bigint confirmed_by FK
        bigint created_by FK
        timestamp deleted_at
    }

    enquiries {
        bigint id PK
        string reference_no UK
        bigint patient_id FK "RESTRICT"
        bigint service_id FK "SET NULL"
        bigint preferred_specialist_id FK "SET NULL"
        bigint assigned_to FK "NULLABLE users"
        bigint converted_appointment_id FK "NULLABLE"
        string source_channel "website|whatsapp|phone|international|camp_referral|walk_in"
        string enquiry_type "general|clinical|pricing|international|camp"
        string priority "low|normal|high|urgent"
        string utm_source
        string utm_campaign
        text message_enc "AES-256"
        string status "new|assigned|in_progress|awaiting_patient|converted|closed_lost"
        timestamp sla_due_at
        timestamp first_responded_at
        timestamp next_followup_at
        bigint created_by FK
        timestamp deleted_at
    }

    enquiry_followups {
        bigint id PK
        bigint enquiry_id FK
        bigint actor_id FK
        string channel "phone|whatsapp|email|in_person|internal_note"
        text summary_enc "AES-256"
        timestamp next_action_at
        timestamp created_at
    }

    international_cases {
        bigint id PK
        string case_no UK
        bigint patient_id FK "RESTRICT"
        bigint source_enquiry_id FK "NULLABLE"
        bigint coordinator_id FK "users"
        bigint assigned_specialist_id FK "NULLABLE"
        bigint primary_service_id FK "SET NULL"
        string origin_country_code
        string preferred_currency "USD|GBP|EUR|AED|SAR|PKR"
        date preferred_arrival_date
        int estimated_stay_days
        boolean needs_airport_pickup
        boolean needs_hotel_assistance
        boolean needs_visa_letter
        text clinical_summary_enc "AES-256"
        string status "intake|clinical_review|quotation_draft|quotation_sent|accepted|travel_scheduled|in_treatment|post_op_followup|closed"
        timestamp deleted_at
    }

    quotations {
        bigint id PK
        string quote_no UK
        bigint international_case_id FK "RESTRICT"
        int version_number
        string access_token_hash UK
        string currency_code
        decimal exchange_rate_to_pkr
        decimal subtotal
        decimal discount_amount
        decimal total_amount
        date valid_until
        text clinical_assumptions
        text inclusions_exclusions
        string pdf_path "private disk"
        string status "draft|pending_clinical_review|pending_approval|approved|sent|viewed|accepted|revision_requested|expired|rejected"
        bigint prepared_by FK
        bigint clinically_verified_by FK
        timestamp clinically_verified_at
        bigint approved_by FK
        timestamp approved_at
        timestamp patient_responded_at
        timestamp deleted_at
    }

    quotation_items {
        bigint id PK
        bigint quotation_id FK "CASCADE"
        bigint service_id FK "NULLABLE"
        string item_type "procedure|diagnostic|medication|hotel|transfer|other"
        string description
        int quantity
        decimal unit_price
        decimal line_total
        int display_order
    }

    enquiries ||--o{ enquiry_followups : "enquiry_id"
    enquiries ||--o| international_cases : "source_enquiry_id"
    international_cases ||--o{ quotations : "international_case_id"
    quotations ||--o{ quotation_items : "quotation_id"
    international_cases ||--o{ appointments : "international_case_id"
```

---

## 4. Sub-Diagram C: Medical Camps, QR Check-In, Documents, Notifications & Governance

```mermaid
erDiagram
    camps {
        bigint id PK
        string code UK
        string slug UK
        string title
        string camp_type "dental|medical|aesthetic|combined"
        string partner_organization
        string venue_name
        string venue_address
        string city
        date start_date
        date end_date
        time start_time
        time end_time
        int max_capacity
        string public_qr_token UK
        string status "draft|published|registration_open|active|completed|archived"
        bigint camp_manager_id FK "users"
        bigint created_by FK
        timestamp deleted_at
    }

    camp_staff_assignments {
        bigint id PK
        bigint camp_id FK
        bigint user_id FK
        string assignment_role "manager|registration_staff|clinician|triage"
        timestamp assigned_at
    }

    camp_registrations {
        bigint id PK
        string registration_no UK
        bigint camp_id FK "RESTRICT"
        bigint patient_id FK "RESTRICT"
        bigint patient_consent_id FK "NULLABLE"
        string registration_source "qr_self|web_pre_reg|walk_in_staff"
        string status "registered|checked_in|triaged|screened|referred|no_show|cancelled"
        timestamp checked_in_at
        bigint checked_in_by FK "NULLABLE users"
        bigint referral_enquiry_id FK "NULLABLE"
        timestamp deleted_at
    }

    camp_screenings {
        bigint id PK
        bigint camp_registration_id FK "UK"
        bigint clinician_id FK "users/specialists"
        text screening_notes_enc "AES-256"
        string urgency_level "routine|priority|urgent"
        bigint recommended_service_id FK "NULLABLE"
        boolean clinic_referral_recommended
        timestamp screened_at
    }

    qr_tokens {
        bigint id PK
        string token_id UK "UUID"
        string token_hash UK "SHA-256"
        string subject_type "camp_registration|appointment|camp_kiosk"
        bigint subject_id
        string status "active|used|revoked|expired"
        timestamp expires_at
        int scan_count
        timestamp last_scanned_at
    }

    qr_checkins {
        bigint id PK
        bigint qr_token_id FK
        bigint scanned_by FK "users"
        string scan_result "success|duplicate|expired|revoked|unauthorized_camp"
        string device_fingerprint
        string ip_address
        timestamp scanned_at
    }

    patient_consents {
        bigint id PK
        bigint patient_id FK "RESTRICT"
        string consent_type "privacy_policy|appointment_booking|photo_publication|camp_screening|international_data_transfer"
        string policy_version
        string context_type
        bigint context_id
        string ip_address
        string user_agent
        timestamp accepted_at
        timestamp revoked_at
    }

    patient_documents {
        bigint id PK
        bigint patient_id FK "RESTRICT"
        string attachable_type "appointment|international_case|camp_screening|patient"
        bigint attachable_id
        string category "opg_xray|cbct|clinical_photo|prescription|treatment_plan|quotation_pdf|consent_form|lab_report"
        string disk "private|s3_private"
        string storage_path
        string original_filename_enc "AES-256"
        string mime_type
        bigint size_bytes
        string sha256_checksum
        bigint uploaded_by FK "NULLABLE users"
        boolean visible_to_patient
        timestamp deleted_at
    }

    notification_templates {
        bigint id PK
        string code UK
        string channel "email|whatsapp|sms"
        string subject
        text body_template
        string external_template_name
        boolean is_active
    }

    notification_logs {
        bigint id PK
        bigint template_id FK "NULLABLE"
        bigint patient_id FK "NULLABLE"
        string notifiable_type
        bigint notifiable_id
        string channel "email|whatsapp|sms"
        string recipient_masked
        string status "queued|sent|delivered|read|failed"
        string provider_message_id
        text error_message
        timestamp sent_at
        timestamp delivered_at
    }

    audit_logs {
        bigint id PK
        bigint actor_id FK "NULLABLE users"
        string actor_role
        string action "login|login_failed|phi_viewed|created|updated|deleted|exported|verified|approved|qr_scanned"
        string subject_type
        bigint subject_id
        json old_values_redacted
        json new_values_redacted
        string ip_address
        string user_agent
        timestamp created_at
    }

    camps ||--o{ camp_staff_assignments : "camp_id"
    camps ||--o{ camp_registrations : "camp_id"
    camp_registrations ||--o| camp_screenings : "camp_registration_id"
    qr_tokens ||--o{ qr_checkins : "qr_token_id"
    notification_templates ||--o{ notification_logs : "template_id"
```

---

## 5. Canonical Patient Deduplication Strategy (Zero Personal Info Duplication)

When any inbound record arrives (Local Booking, Website Enquiry, International Intake, or Camp QR Registration):
1. Normalize phone to **E.164** (`+923001234567`) and lowercase/trim email.
2. Execute `PatientIdentityService::resolveOrCreate()`:
   - **Exact Match on `phone_e164`:** Reuse existing `patient_id` (update blank optional fields like `email` or `city` without overwriting verified clinical data).
   - **Match on `email` (when phone absent/changed, e.g., international patient):** Flag potential match for coordinator merge or reuse if verified via OTP.
   - **No Match:** Create canonical `patients` row with unique `mrn` (`MRN-YYYY-NNNNNN`).
3. Downstream `appointments`, `enquiries`, `international_cases`, and `camp_registrations` reference **`patient_id` only**—never copying name/phone/email/medical history into child tables.
4. **Duplicate Merge Tool (Super Admin / Coordinator):** Safe `mergePatients($sourceId, $targetId)` transaction that re-parents all FKs (`appointments`, `enquiries`, `international_cases`, `camp_registrations`, `patient_documents`, `patient_consents`), records an `audit_logs` entry, and soft-deletes the duplicate row.
