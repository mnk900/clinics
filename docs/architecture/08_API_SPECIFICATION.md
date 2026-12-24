# 08 — API Specification (`/api/v1/*` & Webhooks)

**Protocol:** HTTPS only (TLS 1.3), JSON (`Content-Type: application/json`, `Accept: application/json`)  
**Versioning:** URI-prefixed `/api/v1/...`  
**Authentication:**
- **Public Discovery & Intake Endpoints:** Unauthenticated (CSRF-protected for same-origin web forms + Cloudflare Turnstile + IP rate limiting).
- **Staff / Scanner / Patient Portal API:** **Laravel Sanctum** (stateful session cookies for first-party web SPA/scanner, or scoped Bearer tokens for mobile apps).
- **Webhooks:** Provider HMAC-SHA256 signature verification.

---

## 1. Standard Response & Error Envelope

### Success Response
```json
{
  "success": true,
  "data": { },
  "meta": {
    "timestamp": "2026-12-24T11:30:00+05:00",
    "version": "1.0"
  }
}
```

### Standard Error Response (`400`, `401`, `403`, `404`, `409`, `422`, `429`)
```json
{
  "success": false,
  "error": {
    "code": "SLOT_CONFLICT",
    "message": "The selected time slot is no longer available. Please choose another slot.",
    "details": {
      "appointment_date": ["2026-12-26"],
      "start_time": ["11:00"]
    }
  }
}
```

---

## 2. Public Discovery & AI-Agent Ready Endpoints (Zero PHI, Cacheable)

| Method & Endpoint | Rate Limit | Cache TTL | Purpose |
|---|---|---|---|
| `GET /api/v1/public/clinic-profile` | `120/min` | 10 min | Verified clinic name, Rawalpindi branch address, verified coordinates, normalized E.164 phones, live `clinic_hours` array (Mon–Sun), legal policy URLs. |
| `GET /api/v1/public/services` | `120/min` | 10 min | Active published categories & services with `price_type`, `starting_price`, `max_price`, `intl_starting_usd`, `duration_minutes`, clean slugs, FAQs. Supports `?category=`, `?featured=1`, `?international=1`, `?q=`. |
| `GET /api/v1/public/services/{slug}` | `120/min` | 10 min | Full service details, benefits, care guides, FAQs, and assigned verified specialists. |
| `GET /api/v1/public/doctors` | `120/min` | 10 min | Active verified specialists (`name`, `title`, `pmdc_number`, `qualification_summary`, `years_experience`, `services[]`, `accepts_international`). |
| `GET /api/v1/public/camps` | `60/min` | 5 min | Upcoming published public medical & dental camps with dates, venues, remaining capacity. |

---

## 3. Local Appointment Availability & Booking Endpoints

### 3.1 `GET /api/v1/public/slots`
- **Rate Limit:** `60/min`
- **Query Params:** `date` (required, `Y-m-d`, `>= today`), `service_id` (required, exists active), `specialist_id` (optional, exists active & linked to service), `branch_id` (optional, defaults to HQ).
- **200 OK Response:**
```json
{
  "success": true,
  "data": {
    "date": "2026-12-26",
    "branch_code": "RWP-HQ",
    "available": true,
    "closed_reason": null,
    "clinic_hours": { "open": "10:00", "close": "22:00" },
    "duration_minutes": 45,
    "slots": [
      { "start_time": "10:00", "end_time": "10:45", "label": "10:00 AM", "is_available": true },
      { "start_time": "10:30", "end_time": "11:15", "label": "10:30 AM", "is_available": false }
    ]
  }
}
```
- **Closed Day Example (Friday):** `available: false`, `closed_reason: "Clinic is closed on Fridays. Hours: Saturday – Thursday, 10:00 AM – 10:00 PM."`, `slots: []`.

### 3.2 `POST /api/v1/public/bookings`
- **Rate Limit:** `6/min` | **Headers:** `Idempotency-Key` (optional UUID), `X-CSRF-TOKEN`
- **Request Body:**
```json
{
  "service_id": 1,
  "specialist_id": 2,
  "appointment_date": "2026-12-26",
  "start_time": "10:00",
  "visit_type": "in_clinic",
  "patient_name": "Usman Tariq",
  "patient_phone": "+923001234567",
  "patient_email": "usman@example.com",
  "patient_notes": "Lower molar sensitivity for 2 weeks.",
  "consent_accepted": true,
  "policy_version": "2026.1",
  "turnstile_token": "..."
}
```
- **Responses:**
  - `201 Created`: Returns `reference_no`, `mrn`, `status`, formatted `date`/`start_time`/`end_time`, `ics_download_url`, `manage_url`, and fallback `whatsapp_url`.
  - `409 Conflict` (`SLOT_CONFLICT`): Concurrent booking/lockout detected—includes refreshed `slots[]`.
  - `422 Unprocessable Entity`: Field-level validation errors.

---

## 4. Patient Enquiry CRM & MAXCARE INTERNATIONAL Endpoints

### 4.1 `POST /api/v1/public/enquiries`
- **Rate Limit:** `6/min` | **Body:** `patient_name`, `patient_phone`, `patient_email`, `service_id`, `enquiry_type`, `message`, `utm_source`, `utm_campaign`, `consent_accepted`, `turnstile_token`.
- **Response (`201 Created`):** `{ "reference_no": "ENQ-20261224-K9P2", "message": "..." }`.

### 4.2 `POST /api/v1/public/international/cases`
- **Rate Limit:** `5/min` | **Content-Type:** `multipart/form-data`
- **Fields:** Patient identity, `origin_country_code`, `preferred_currency`, `primary_service_id`, `preferred_arrival_date`, `estimated_stay_days`, `needs_airport_pickup`, `needs_hotel_assistance`, `needs_visa_letter`, `clinical_summary`, `consent_accepted`, `attachments[]` (max 5 files, `jpg,jpeg,png,pdf`, ≤ 10 MB each → stored on private disk).
- **Response (`201 Created`):** `{ "case_no": "INT-2026-0042", "sla_hours": 4 }`.

### 4.3 Tokenized Quotation Endpoints
- `GET /api/v1/public/quotations/{token}` (`30/min`): Returns non-expired quotation summary, currency, itemized breakdown, clinical assumptions, `valid_until`, and `pdf_url` (marks status `viewed` on first open).
- `POST /api/v1/public/quotations/{token}/respond` (`10/min`): `{ "decision": "accepted|revision_requested|rejected", "notes": "..." }` → updates quotation status, notifies International Coordinator, writes `audit_logs`.

---

## 5. Medical Camp Registration & QR Check-In Endpoints

### 5.1 `POST /api/v1/public/camps/{slug}/register`
- **Rate Limit:** `10/min`
- **Request Body:** `full_name`, `phone`, `email` (optional), `date_of_birth` (optional), `gender` (optional), `city`, `consent_accepted`, `turnstile_token`.
- **Response (`201 Created`):** Returns `registration_no`, `camp_title`, `pass_url`, and `qr_svg_data_uri` (signed opaque token, zero raw PII in QR). If already registered for the same camp (`UNIQUE(camp_id, patient_id)`), returns `200 OK` with existing pass details rather than creating a duplicate!

### 5.2 `POST /api/v1/scanner/verify` *(Authenticated: `permission:qr.scan`)*
- **Rate Limit:** `120/min`
- **Request Body:** `{ "qr_payload": "v1.<uuid>.<hmac>", "device_fingerprint": "desk-tablet-01" }`
- **Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "scan_result": "success",
    "subject_type": "camp_registration",
    "registration_no": "CR-202612-0042",
    "visitor_name": "Ayesha Khan",
    "mrn": "MRN-2026-000184",
    "camp_code": "CMP-2026-01",
    "checked_in_at": "2026-12-26T10:14:22+05:00",
    "queue_number": 14
  }
}
```
- **Duplicate / Error Responses:** `200 OK` with `scan_result: "duplicate"` (includes original `checked_in_at`), or `403` (`unauthorized_camp`), `410 Gone` (`expired` / `revoked`), `400` (`invalid_signature`).

---

## 6. Authenticated Patient Portal & Clinician Endpoints (`auth:sanctum`)

| Method & Endpoint | Role / Permission | Description |
|---|---|---|
| `GET /api/v1/portal/appointments` | `role:Patient` | List authenticated patient's upcoming & past appointments. |
| `POST /api/v1/portal/appointments/{id}/reschedule` | `role:Patient` + Policy | Self-reschedule subject to cancellation/reschedule window & slot locking. |
| `POST /api/v1/portal/appointments/{id}/cancel` | `role:Patient` + Policy | Cancel own appointment with reason. |
| `GET /api/v1/portal/documents` | `role:Patient` | List documents where `visible_to_patient = true`. |
| `GET /api/v1/portal/documents/{id}/download` | `role:Patient` + Policy | Authenticated private-vault file stream (audit logged). |
| `GET /api/v1/clinician/schedule` | `role:Doctor/Clinician` | Scoped daily schedule for authenticated specialist only. |
| `POST /api/v1/clinician/camps/registrations/{id}/screening` | `permission:camps.screenings.manage` + Policy | Record encrypted camp triage/screening notes & trigger optional clinic referral. |

---

## 7. External Provider Webhooks

| Endpoint | Verification | Purpose |
|---|---|---|
| `GET /api/webhooks/whatsapp` | `hub.verify_token` match | Meta WhatsApp Cloud API webhook verification handshake. |
| `POST /api/webhooks/whatsapp` | `X-Hub-Signature-256` HMAC | Updates `notification_logs` (`sent` → `delivered` → `read` / `failed`) idempotently by `provider_message_id`. |
| `POST /api/webhooks/sms` | Provider HMAC / IP allow-list | Updates SMS delivery status in `notification_logs`. |
| `POST /api/webhooks/payments/{gateway}` | Gateway HMAC + idempotency | (Phase 4) Confirms consultation deposit payment & updates appointment/quotation status. |
