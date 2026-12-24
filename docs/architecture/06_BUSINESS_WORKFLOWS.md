# 06 — End-to-End Business Workflows (A through H)

Each workflow below defines actors, preconditions, system state transitions, SLA rules, failure handling, and audit triggers across the 15 platform modules.

---

## Workflow A — Local Patient Journey

```mermaid
flowchart LR
    A1["1. Discovery (SEO / Google Maps / AI Agent / Social)"]
    A2["2. Browse Verified Treatments & Doctors (No PKR 0, Accurate Hours)"]
    A3["3. Book Appointment OR Submit Callback Enquiry"]
    A4["4. Canonical Patient Identity Resolved (MRN + E.164 Dedup + Consent)"]
    A5["5. Automated Confirmation + .ics + QR Pass (Email / WhatsApp / SMS)"]
    A6["6. Automated 24h & 2h Reminders"]
    A7["7. Clinic Arrival -> Reception QR Scan -> Checked-In"]
    A8["8. Doctor Consultation -> Care Plan Uploaded to Private Vault"]
    A9["9. Post-Visit Portal Access + Verified Review Request"]

    A1 --> A2 --> A3 --> A4 --> A5 --> A6 --> A7 --> A8 --> A9
```

- **Key Guarantees:** Single patient record (`mrn`) reused across visits; zero re-entry of personal info; explicit consent captured before PHI collection; seamless transition from public browsing to portal follow-up.

---

## Workflow B — International Patient Journey (MAXCARE INTERNATIONAL)

```mermaid
sequenceDiagram
    actor Patient as International Patient (UK/US/Gulf)
    participant Web as MAXCARE INTERNATIONAL Portal
    participant Vault as Private Encrypted Vault
    participant IC as International Coordinator
    participant DR as Assigned Specialist
    participant Comms as Notification Hub

    Patient->>Web: Browse /international & multi-currency packages (USD/GBP/AED)
    Patient->>Web: Submit Case Intake + Upload OPG X-Ray / Clinical Photos + Consent
    Web->>Vault: Store encrypted files on private disk (EXIF stripped, no public URL)
    Web->>IC: Create Patient (MRN) + InternationalCase (intake) + SLA Alert (4h)
    IC->>DR: Assign specialist & request remote clinical evaluation
    DR->>Vault: View intake files via time-limited signed URL (Audit logged)
    DR-->>IC: Submit Clinical Assessment (procedures, graft/implant count, stay days)
    IC->>IC: Build itemized multi-currency Quotation (procedures + optional hotel/transfer)
    Note over IC,DR: Enters Workflow G (Quotation Clinical Verify & Approval Gate)
    Comms-->>Patient: Send tokenized Quotation Link + PDF (Email + WhatsApp)
    Patient->>Web: Review & Accept Quotation online
    IC->>Web: Schedule arrival appointments (linked to international_case_id) & Airport Pickup
    Comms-->>Patient: Send Travel Itinerary + Appointment QR Passes + Visa Support Letter
    Note over Patient,DR: Patient arrives in Rawalpindi -> In-Clinic Treatment -> Remote Post-Op Follow-Up
```

- **SLAs:** First coordinator response ≤ 4 business hours; clinical review ≤ 24 hours; quotation issuance ≤ 48 hours.

---

## Workflow C — Local Appointment Request and Confirmation

```mermaid
sequenceDiagram
    actor Patient
    participant UI as Booking Wizard
    participant Svc as SchedulingService
    participant DB as MariaDB (Transaction + Row Lock)
    participant Coord as Appointment Coordinator
    participant Comms as Notification Hub

    Patient->>UI: Select Service -> Qualified Specialist -> Date (closed days disabled)
    UI->>Svc: GET /api/v1/public/slots
    Svc->>DB: Read clinic_hours + specialist_schedules + blocked_slots + active appointments
    Svc-->>UI: Return valid duration-safe future slots
    Patient->>UI: Enter contact details + accept Privacy Consent -> Submit
    UI->>Svc: POST /api/v1/public/bookings (CSRF + Turnstile + Throttle)
    Svc->>DB: BEGIN TX + SELECT ... FOR UPDATE
    Svc->>Svc: Re-verify hours, lockouts, full [start, end) duration overlap
    alt Conflict / Slot Taken
        Svc->>DB: ROLLBACK
        Svc-->>UI: 409 Conflict + refreshed available slots
    else Available
        Svc->>DB: Resolve Patient (MRN) + Insert Appointment (pending) + Consent + QR Token + AuditLog
        Svc->>DB: COMMIT
        Svc->>Comms: Queue Booking Received (Email + WhatsApp + .ics)
        Svc-->>UI: 201 Created (Ref No + Summary + Manage Link)
    end
    Coord->>DB: Review & Confirm Appointment (status: confirmed)
    DB->>Comms: Queue Confirmation + QR Check-in Pass + Schedule 24h & 2h Reminders
```

- **State Machine:** `pending` → `confirmed` → `checked_in` → `in_progress` → `completed` (branches: `cancelled`, `no_show`, `rescheduled`).

---

## Workflow D — Medical & Dental Camp Registration and Attendance

```mermaid
flowchart TD
    D1["Camp Manager creates Camp (draft -> published -> registration_open)"]
    D2["System generates unique Camp Public QR Poster & /camps/slug/register URL"]
    D3["Camp Manager assigns Doctors & Camp Registration Staff (camp_staff_assignments)"]
    D4{"Visitor Registration Channel"}
    D5["Self-Registration via Mobile QR / Web Form"]
    D6["On-Site Walk-In by Camp Registration Staff"]
    D7["Resolve Canonical Patient (MRN) + CampRegistration (UNIQUE camp_id, patient_id) + Consent"]
    D8["Issue Signed Personal Pass QR Token (expires camp.end_date + 24h)"]
    D9["On-Site Check-In via Workflow E (status: checked_in)"]
    D10["Clinician Performs Screening (camp_screenings: encrypted notes, urgency, recommended service)"]
    D11{"Clinic Follow-Up Needed?"}
    D12["1-Click Clinic Referral -> Creates CRM Enquiry (source: camp_referral) linked to same patient_id"]
    D13["Camp Complete -> Attendance & Referral Conversion Analytics"]

    D1 --> D2 --> D3 --> D4
    D4 -->|Pre-Reg / Kiosk| D5 --> D7
    D4 -->|Walk-In| D6 --> D7
    D7 --> D8 --> D9 --> D10 --> D11
    D11 -->|Yes| D12 --> D13
    D11 -->|Routine / None| D13
```

---

## Workflow E — QR-Code Scanning and Visitor Check-In

```mermaid
sequenceDiagram
    actor Visitor
    actor Staff as Camp Reg Staff / Receptionist
    participant Scanner as Mobile Web QR Scanner (/scanner)
    participant Auth as QR Verification Service
    participant DB as MariaDB (qr_tokens & qr_checkins)

    Visitor->>Staff: Present Personal Pass QR (Phone or Printed)
    Staff->>Scanner: Scan QR Payload (compact token_id + HMAC signature, zero raw PII)
    Scanner->>Auth: POST /scanner/verify (token, device_fingerprint)
    Auth->>Auth: Verify HMAC-SHA256 signature & lookup SHA-256(token) in qr_tokens
    Auth->>Auth: Verify Staff Permission & Camp/Branch Scope
    alt Invalid / Forged / Wrong Camp
        Auth->>DB: Log qr_checkins (unauthorized_camp / revoked)
        Auth-->>Scanner: RED Alert (Access Denied / Invalid Pass)
    else Expired Token
        Auth->>DB: Log qr_checkins (expired)
        Auth-->>Scanner: AMBER Alert (Pass Expired — Register Walk-in?)
    else Already Scanned
        Auth->>DB: Log qr_checkins (duplicate)
        Auth-->>Scanner: AMBER Alert (Already Checked In at HH:MM — Show Visitor Name/Queue #)
    else Valid Active Token
        Auth->>DB: Atomic Update: status=checked_in, checked_in_at=NOW(), scan_count++, Insert qr_checkins(success) + AuditLog
        Auth-->>Scanner: GREEN Confirmation (Visitor Name, MRN, Service/Camp, Queue Position)
    end
```

---

## Workflow F — Clinical Enquiry Assignment and Follow-Up (CRM)

```mermaid
flowchart LR
    F1["Enquiry Created (Website / WhatsApp / Phone / International / Camp Referral)"]
    F2["PatientIdentityService resolves canonical patient_id (zero PII duplication)"]
    F3["Auto-Triage by enquiry_type & Set SLA Timer (Local: 2h, Intl: 4h, Urgent: 30m)"]
    F4["Route to Coordinator / International Coordinator / Clinician"]
    F5["Staff Logs Follow-Up Activity (phone / WhatsApp / email / internal note)"]
    F6{"SLA Breached?"}
    F7["Auto-Escalate Notification to Manager / Super Admin"]
    F8{"Outcome"}
    F9["1-Click Convert -> Local Appointment OR International Case"]
    F10["Mark Closed Lost (with structured loss reason for analytics)"]

    F1 --> F2 --> F3 --> F4 --> F5
    F4 -.-> F6
    F6 -->|Yes| F7
    F5 --> F8
    F8 -->|Booked| F9
    F8 -->|Declined/No Response| F10
```

---

## Workflow G — Quotation Preparation and Approval

```mermaid
stateDiagram-v2
    [*] --> draft: Coordinator drafts itemized multi-currency quote
    draft --> pending_clinical_review: Submit for Doctor verification
    pending_clinical_review --> draft: Doctor requests clinical edits
    pending_clinical_review --> pending_approval: Doctor verifies clinical scope (clinically_verified_by)
    pending_approval --> draft: Approver rejects pricing/discount
    pending_approval --> approved: Commercial approval granted (approved_by)
    approved --> sent: Generate Branded PDF (private vault) + unique access token + send to patient
    sent --> viewed: Patient opens tokenized link
    viewed --> accepted: Patient digitally accepts (triggers travel/appointment scheduling)
    viewed --> revision_requested: Patient requests changes -> creates Version N+1 (draft)
    sent --> expired: valid_until date passed (scheduled job)
    viewed --> expired: valid_until date passed
    viewed --> rejected: Patient declines
```

- **Governance Rules:** Frozen `exchange_rate_to_pkr` recorded at approval; PDF stored in private vault; patient accesses via high-entropy hashed token with automatic expiry; revision creates immutable Version `N+1` preserving audit history.

---

## Workflow H — Content Publishing and Clinical Verification

```mermaid
flowchart TD
    H1["Website Admin or Marketing Manager creates/edits Draft (Service, Doctor Bio, Before/After, Legal Page)"]
    H2{"Automated Pre-Flight Checks"}
    H3["Block: Missing Patient Photo Consent (Before/After) OR Unset Price Mode OR Invalid Map/Phone"]
    H4["Status: pending_review -> Notify Assigned Doctor / Medical Director"]
    H5["Doctor / Super Admin Reviews Medical Accuracy, Credentials & Ethical Claims"]
    H6{"Clinically Approved?"}
    H7["Return to Draft with Revision Notes (Audit Logged)"]
    H8["Record verified_by + verified_at -> Website Admin / Super Admin Publishes"]
    H9["Auto-Refresh Cache, Regenerate sitemap.xml & llms.txt, Write Immutable Revision & Audit Log"]

    H1 --> H2
    H2 -->|Fails| H3 --> H1
    H2 -->|Passes| H4 --> H5 --> H6
    H6 -->|Changes Needed| H7 --> H1
    H6 -->|Verified| H8 --> H9
```

- **Result:** Structurally prevents `PKR 0` listings, unverified `100%` medical guarantees, doctor bio typos, mismatched clinic hours, and unconsented patient photos from ever reaching production again.
