# 05 — Role-Based Access Control (RBAC) & Role-Permission Matrix

**Enforcement Strategy:** Defense-in-depth combining **Spatie Laravel Permission** (route & action permission gates) + **Laravel Model Policies** (object/row-level ownership & scope enforcement) + **Encrypted PHI Redaction** (DTO/Resource projection stripping clinical fields for non-clinical roles).

**Core Least-Privilege Invariants:**
1. **Strict Clinical & PHI Isolation:** `Marketing Manager`, `Website Administrator`, and `Camp Registration Staff` **NEVER** have access to clinical notes (`medical_history_enc`, `allergies_enc`, `patient_notes_enc`, `screening_notes_enc`), clinical documents (X-rays, prescriptions, CBCTs), or full patient PII exports.
2. **Row-Level Scoping:**
   - `Doctor / Clinician` accesses **only** patients, appointments, international cases, and camp screenings **assigned to their `specialist_id` / `user_id`** (unless explicitly granted cross-coverage).
   - `Camp Registration Staff` accesses **only** the specific camp(s) assigned in `camp_staff_assignments` during the active camp window (`start_date - 1d` to `end_date + 1d`).
   - `Patient` (Portal role, outside staff matrix) accesses **only** records where `patient_id === auth()->user()->patient->id`.
3. **Separation of Duties (Dual Control):**
   - Clinical content & Before/After cases drafted by `Website Administrator` or `Marketing Manager` **cannot be published** until clinically verified by a `Doctor / Clinician` or `Super Administrator`.
   - International Quotations drafted by `International Patient Coordinator` require **clinical verification** (`Doctor / Clinician`) and **commercial approval** before transmission to the patient.

---

## 1. The 10 Staff Roles & Operational Mandate

| Code | Role Name | 2FA Mandatory | Primary Scope | Explicit Denials |
|---|---|---|---|---|
| **SA** | **Super Administrator** | Yes | Full platform governance, users/roles, security config, audit logs, emergency overrides | Cannot delete immutable `audit_logs` |
| **WA** | **Website Administrator** | Yes | CMS pages, categories/services drafts, doctor bio drafts, SEO/sitemap, banners, clinic branding | **NO access to clinical notes, patient records, appointments, international cases, or PHI exports** |
| **RC** | **Receptionist** | Yes | Front-desk check-in, QR appointment scan, today's queue, walk-in booking, basic contact lookup | No clinical history editing, no CMS/settings, no bulk PHI export, no user management |
| **AC** | **Appointment Coordinator** | Yes | Full local appointment scheduling, confirmations, rescheduling, blocked slots, clinic hours, local CRM follow-up | No international quotations, no CMS/settings, no clinical notes authoring, no user management |
| **IC** | **International Patient Coordinator** | Yes | MAXCARE INTERNATIONAL cases, travel logistics, quotation drafting/sending, international CRM follow-up | No local CMS/settings, cannot self-approve clinical verification of quotes, no camp management |
| **DR** | **Doctor / Clinician** | Yes | Assigned appointments, assigned patient clinical notes & documents, camp screening notes, clinical review of international quotes & CMS medical content | Scoped to **assigned patients only**; no bulk exports, no user/role config, no marketing/settings |
| **CM** | **Camp Manager** | Yes | Camp creation/lifecycle, assigning camp staff, monitoring live attendance, reviewing anonymized camp stats, approving camp-to-clinic referrals | No main-clinic PHI outside camp referrals, no international cases, no system settings |
| **CS** | **Camp Registration Staff** | Recommended/Yes | Assigned active camp ONLY: QR scanner check-in, walk-in visitor registration (basic identity + consent) | **Zero access to clinical screening notes, main clinic patients, appointments, or unassigned camps** |
| **MM** | **Marketing Manager** | Yes | Campaigns, UTM analytics, aggregated non-PHI funnels, SEO metadata, testimonials/gallery drafts (consent-checked), camp promotional drafts | **STRICTLY DENIED all clinical records, patient notes, private documents, individual patient lists, and PII exports** |
| **RO** | **Reporting Officer** | Yes | Read-only operational, CRM, camp, international, and marketing dashboards & **anonymized/aggregated** report exports | **Zero write/delete permissions anywhere**; no raw clinical notes or patient documents |

---

## 2. Granular Role-Permission Matrix

**Legend:** `F` = Full CRUD/Manage | `S` = Scoped (Assigned Only) | `D` = Draft Only (Needs Verification/Approval) | `V` = Verify / Approve | `R` = Read-Only | `A` = Aggregated / Anonymized Only | `—` = **Explicitly Denied (403)**

| Module & Permission Capability | SA | WA | RC | AC | IC | DR | CM | CS | MM | RO |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **01. Public Website & CMS** | | | | | | | | | | |
| `cms.pages.draft` (Pages, Banners, FAQs) | F | F | — | — | — | — | — | — | D | — |
| `cms.pages.publish` (Publish verified pages) | F | F* | — | — | — | — | — | — | — | — |
| `cms.legal.manage` (Privacy, Terms, Disclaimers) | F | D | — | — | — | — | — | — | — | — |
| `content.verify_clinical` (Clinical sign-off gate) | V | — | — | — | — | V | — | — | — | — |
| **02. Treatments & Specialties** | | | | | | | | | | |
| `catalog.categories.manage` | F | F | — | — | — | — | — | — | R | R |
| `catalog.services.draft` (Titles, copy, pricing) | F | F | — | — | R | — | — | — | D | R |
| `catalog.services.publish` (Requires clinical verify) | F | F* | — | — | — | — | — | — | — | — |
| **03. Doctors & Specialists** | | | | | | | | | | |
| `doctors.profiles.manage` | F | F | R | R | R | S(R) | R | — | R | R |
| `doctors.schedules.manage` | F | — | R | F | R | S(F) | — | — | — | R |
| **04. Transformations & Testimonials** | | | | | | | | | | |
| `gallery.draft` (Upload Before/After + link consent) | F | D | — | — | — | D | — | — | D | — |
| `gallery.publish` (Requires consent + clinical sign-off) | F | F* | — | — | — | V | — | — | — | — |
| `testimonials.moderate` (Verify & publish reviews) | F | F | — | — | — | — | — | — | F | R |
| **05. Local Appointments** | | | | | | | | | | |
| `appointments.view` | F | — | F | F | S | S | — | — | — | A |
| `appointments.create` (Walk-in / Phone) | F | — | F | F | S | — | — | — | — | — |
| `appointments.update_status` / `reschedule` | F | — | F | F | S | S | — | — | — | — |
| `appointments.blocked_slots.manage` | F | — | — | F | — | S | — | — | — | — |
| `appointments.export_pii` (Audited CSV) | F | — | — | F | — | — | — | — | — | — |
| **06 & 07. MAXCARE INTERNATIONAL & Quotations** | | | | | | | | | | |
| `international.packages.manage` | F | F | — | — | D | — | — | — | D | R |
| `international.cases.view_manage` | F | — | — | — | F | S | — | — | — | A |
| `quotations.draft_send` | F | — | — | — | F | — | — | — | — | — |
| `quotations.verify_clinical` | V | — | — | — | — | V(S) | — | — | — | — |
| `quotations.approve_commercial` | V | — | — | — | V** | — | — | — | — | — |
| **08 & 09. Medical Camps & QR Check-In** | | | | | | | | | | |
| `camps.manage` (Create, publish, assign staff) | F | D | — | — | — | — | F | — | D | R |
| `camps.registrations.view` (Identity + check-in) | F | — | — | — | — | S | F | S | — | A |
| `camps.register_walkin` & `qr.scan` | F | — | F† | F† | — | — | F | S | — | — |
| `camps.screenings.manage` (Clinical triage notes) | F | — | — | — | — | S | — | — | — | — |
| `camps.refer_to_clinic` | F | — | — | — | — | S | F | — | — | — |
| **10. Patient Records & Enquiry CRM** | | | | | | | | | | |
| `patients.identity.view` (MRN, Name, Phone) | F | — | F | F | S | S | S | S | — | — |
| `patients.clinical_phi.view_edit` (History, Allergies, Docs) | F‡ | — | — | — | S‡ | S | — | — | **—** | **—** |
| `patients.merge_duplicates` | F | — | — | F | — | — | — | — | — | — |
| `crm.enquiries.view_followup` | F | — | F | F | S(Intl) | S | S(Camp) | — | — | A |
| `crm.enquiries.assign` | F | — | — | F | F(Intl) | — | F(Camp) | — | — | — |
| **11. Notification Management** | | | | | | | | | | |
| `notifications.templates.manage` | F | F | — | — | — | — | — | — | D | R |
| `notifications.logs.view` (Masked recipients) | F | — | R | R | S | — | S | — | — | A |
| **12, 13 & 14. Dashboard, SEO & Analytics** | | | | | | | | | | |
| `seo.manage` (Meta, Sitemap, `llms.txt`, Schema) | F | F | — | — | — | — | — | — | F | R |
| `reports.operational_aggregated` | F | — | R(Day) | R | R(Intl) | S | R(Camp) | — | — | R |
| `reports.marketing_utm_funnels` (Zero PHI) | F | R | — | — | — | — | R(Camp) | — | R | R |
| `reports.export_anonymized` | F | — | — | R | R(Intl) | — | R(Camp) | — | R(Mkt) | R |
| **15. Security, Audit & System Configuration** | | | | | | | | | | |
| `users.roles.manage` | F | — | — | — | — | — | — | — | — | — |
| `settings.system.manage` | F | — | — | — | — | — | — | — | — | — |
| `settings.branding_hours.manage` | F | F(Brand) | — | F(Hours) | — | — | — | — | — | — |
| `audit_logs.view` (Read-only immutable) | R | — | — | — | — | — | — | — | — | R(Agg) |

**Footnotes:**  
- `F*`: `Website Administrator` can flip status to `published` **only** after `verified_at` is populated by a `Doctor/Clinician` or `Super Administrator`.  
- `V**`: `International Patient Coordinator` can approve standard quotations up to a configurable monetary threshold; high-value or discounted quotations require `Super Administrator` approval.  
- `F†`: `Receptionist` & `Appointment Coordinator` may scan **Clinic Appointment QRs** only (not camp passes unless assigned).  
- `F‡` / `S‡`: Every read of `patients.clinical_phi` or `patient_documents` generates an immutable `audit_logs` entry (`action = 'phi_viewed'`). `IC` can only view intake uploads (X-rays/photos) for their assigned international cases to facilitate clinician review, not edit clinical diagnoses.

---

## 3. Laravel Policy & Row-Level Scoping Enforcement

Every Eloquent model containing PII/PHI enforces a dedicated Policy registered via `Gate::policy()`:
- **`PatientPolicy`**: Checks `patients.clinical_phi.view_edit` before decrypting `medical_history_enc` / `allergies_enc`; blocks `Marketing Manager`, `Website Administrator`, `Reporting Officer`, and `Camp Registration Staff` at both Policy and API Resource levels.
- **`AppointmentPolicy`**: For `Doctor / Clinician`, enforces `$appointment->specialist?->user_id === $user->id`.
- **`CampRegistrationPolicy` & `QrScannerPolicy`**: For `Camp Registration Staff`, enforces `CampStaffAssignment::where('camp_id', $campId)->where('user_id', $user->id)->exists()` AND `$camp->status === 'active'`.
- **`QuotationPolicy`**: Prevents `clinically_verified_by === prepared_by` when clinician review is required, and blocks sending if `status !== 'approved'`.
