# 07 — Security Architecture: Maxcare Clinics Digital Healthcare Platform

**Target Baseline:** OWASP ASVS v4.0 Level 2 + Healthcare PHI Confidentiality, Integrity, and Availability (CIA) Safeguards.

---

## 1. Defense-in-Depth Security Architecture Diagram

```mermaid
flowchart TB
    subgraph L1["Layer 1: Edge & Transport Security"]
        TLS["TLS 1.3 + HSTS (max-age=31536000; includeSubDomains)"]
        WAF["CDN WAF + IP Rate Limiting + Cloudflare Turnstile (Anti-Bot)"]
    end

    subgraph L2["Layer 2: HTTP & Browser Protections"]
        Headers["SecurityHeadersMiddleware (Nonce CSP, X-Frame-Options: SAMEORIGIN, nosniff, Referrer-Policy, Permissions-Policy, Strip X-Powered-By)"]
        CSRF["SameSite=Lax, Secure, HttpOnly Session Cookies + Strict CSRF Verification"]
    end

    subgraph L3["Layer 3: Identity, Access & Authorization"]
        Auth["Bcrypt/Argon2id + Dual-Key Login Throttle (5/min) + Mandatory TOTP 2FA for Staff"]
        RBAC["10-Role Spatie RBAC + Laravel Model Policies + Row-Level Scoping (Doctor/Camp/Patient)"]
        QRAuth["HMAC-SHA256 Signed Opaque QR Tokens (Zero Raw PII in QR Payload)"]
    end

    subgraph L4["Layer 4: Application & Input Hardening"]
        Valid["Strict FormRequest Allow-Lists + Explicit $fillable (Zero $guarded=[])"]
        Sanitize["JSON-LD JSON_HEX_TAG Encoding + CSV Formula Escaping + Blade Auto-Escaping"]
        Media["Non-SVG Raster Re-Encoding (WebP) + EXIF/GPS Stripping + UUID Filenames"]
    end

    subgraph L5["Layer 5: Data Protection & Governance"]
        PHI["Application-Level AES-256 Encryption for PHI Columns (*_enc)"]
        Vault["Private Non-Public Document Vault (storage/app/private or S3) + Time-Limited Signed Downloads"]
        Audit["Append-Only Immutable audit_logs + Consent Ledger + Encrypted Daily Backups"]
    end

    L1 --> L2 --> L3 --> L4 --> L5
```

---

## 2. Authentication, Session & Credential Security

1. **Zero Credential Exposure:** Remove demo credentials from `/login` permanently; seed production super-admin via secure one-time CLI onboarding command forcing immediate password change (`password_changed_at`).
2. **Password Policy:** Minimum 12 characters for staff (14 for Super Admin), mixed complexity, breach-checked (`Password::min(12)->mixedCase()->numbers()->symbols()->uncompromised()`), hashed with Bcrypt (cost ≥ 12) or Argon2id.
3. **Brute-Force & Account Lockout:** Dual-key `RateLimiter` (`email|ip`) allowing max 5 attempts/minute; temporary progressive lockout + security alert on repeated failures.
4. **Mandatory TOTP 2FA:** Required for `Super Admin`, `Website Admin`, `Receptionist`, `Appointment Coordinator`, `International Patient Coordinator`, `Doctor/Clinician`, `Camp Manager`, `Marketing Manager`, and `Reporting Officer`. Encrypted TOTP secrets + single-use recovery codes.
5. **Session Security:** Database/Redis sessions with `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, 30-minute idle timeout for clinical/admin desks (120 min for patient portal), session ID regeneration on login/privilege change, and immediate session revocation when `users.is_active = false`.

---

## 3. PHI Encryption & Private Clinical Document Vault

### 3.1 Field-Level Encryption at Rest
All clinical and sensitive free-text fields use Laravel's `encrypted` cast (`AES-256-CBC` with authenticated MAC):
- `patients.medical_history_enc`, `patients.allergies_enc`
- `appointments.patient_notes_enc`, `appointments.internal_notes_enc`
- `enquiries.message_enc`, `enquiry_followups.summary_enc`
- `international_cases.clinical_summary_enc`, `flight_details_enc`, `hotel_details_enc`
- `camp_screenings.screening_notes_enc`
- `patient_documents.original_filename_enc`

**Key Rotation:** Supported cleanly via Laravel's native `APP_PREVIOUS_KEYS` with a dedicated Artisan re-encryption command during scheduled annual key rotation.

### 3.2 Private Document Vault (`patient_documents`)
- **Zero Public Exposure:** Dental OPG X-rays, CBCT scans, clinical intake photos, prescriptions, signed consents, and quotation PDFs are **NEVER** placed in `public/` or `storage/app/public`.
- **Storage:** Written to `storage/app/private` (or encrypted private S3 bucket) under randomized paths (`patients/{patient_uuid}/{doc_uuid}.bin`), with `sha256_checksum` integrity verification.
- **Controlled Access:** Downloaded exclusively via authenticated Controller endpoints after passing `PatientDocumentPolicy::view()` (verifying role + row-level assignment), streamed with `Content-Disposition: attachment`, `X-Content-Type-Options: nosniff`, `Cache-Control: no-store`, and recorded in `audit_logs` (`phi_viewed`).

---

## 4. Tamper-Proof QR Token Architecture

QR codes used for Camp Passes and Clinic Appointments **never contain personal information** (no name, phone, email, or treatment inside the QR code).
- **Payload Format:** Compact URL/string containing `v1.{token_uuid}.{hmac_tag}` where `hmac_tag = hash_hmac('sha256', token_uuid . '|' . subject_type . '|' . subject_id . '|' . expires_at, config('app.qr_signing_key'))`.
- **Server-Side Storage:** Only `SHA-256(token)` is stored in `qr_tokens.token_hash`.
- **Verification Guarantees:**
  1. Constant-time signature verification (`hash_equals`).
  2. Expiry enforcement (`expires_at` = `camp.end_date + 24h` or `appointment_date + 24h`).
  3. Revocation support (`status = 'revoked'` when appointment/registration is cancelled).
  4. Duplicate-scan detection (`scan_count > 0` returns amber duplicate alert instead of silent double check-in).
  5. Role & Camp Scope verification (Camp Registration Staff can only verify tokens belonging to their assigned active camp).

---

## 5. Media Upload, XSS, Injection & Header Hardening

| Threat Vector | Architectural Control |
|---|---|
| **Stored XSS via SVG** | Public media pipeline accepts **only** raster `jpg,jpeg,png,webp` (validated via magic-byte MIME inspection, not extension), re-encodes to WebP via Intervention Image (destroying embedded scripts/polyglots & stripping all EXIF/GPS metadata), stores with UUID filenames, and auto-deletes replaced/deleted files. |
| **JSON-LD & Blade XSS** | All JSON-LD blocks generated via PHP arrays encoded with `json_encode($data, JSON_UNESCAPED_SLASHES \| JSON_HEX_TAG \| JSON_HEX_AMP \| JSON_HEX_APOS \| JSON_HEX_QUOT)`. Replace all raw `{{ json_encode(...) }}` inside HTML attributes with `@js(...)`. |
| **CSV Formula Injection** | Dedicated `CsvSanitizer` prefixes any cell starting with `=`, `+`, `-`, `@`, `\t`, `\r` with `'`. |
| **Mass Assignment** | Replace all `protected $guarded = []` with explicit `$fillable` arrays on every Eloquent model; enforce `Model::preventSilentlyDiscardingAttributes()` in non-production. |
| **SQL Injection** | 100% Eloquent / parameterized bindings; zero raw string interpolation; Larastan static analysis in CI. |
| **Clickjacking / Sniffing / Stack Leak** | `SecurityHeadersMiddleware` sets `Strict-Transport-Security`, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(self), microphone=(), geolocation=()`, nonce-based `Content-Security-Policy` (enabled by local Vite bundling), and strips `X-Powered-By`. |
| **Bot / Spam Flood** | Cloudflare Turnstile (or hCaptcha) + honeypot + per-IP rate limiting on `/api/v1/public/bookings`, `/contact/enquiry`, `/international/enquire`, and `/camps/{slug}/register`. |

---

## 6. Immutable Audit Logging & Compliance Controls

Every security-relevant and PHI-relevant event writes an append-only row to `audit_logs`:
- **Authentication:** `login_success`, `login_failed`, `2fa_failed`, `logout`, `password_reset`, `account_disabled`.
- **PHI & Clinical Access:** `phi_viewed`, `document_downloaded`, `patient_merged`, `screening_recorded`.
- **Workflow & Governance:** `appointment_created`, `appointment_status_changed`, `quotation_verified`, `quotation_approved`, `content_verified`, `content_published`, `qr_scanned`.
- **Exports & Privilege Changes:** `report_exported` (logs filters + row count), `role_assigned`, `settings_updated`.

**Privacy & Breach Readiness:**
- `audit_logs` redacts passwords, tokens, and raw encrypted ciphertexts (`old_values_redacted` / `new_values_redacted`).
- Automated encrypted daily DB & private vault backups (`spatie/laravel-backup`) stored off-site with quarterly restore tests.
- Automated scheduled data-retention jobs prune expired sessions/tokens and anonymize expired unconverted enquiries/camp records per the policy in Document 03.
