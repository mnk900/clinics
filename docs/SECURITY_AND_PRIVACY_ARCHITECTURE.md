# MAXCARE CLINICS — Security & Privacy Architecture and Risk Assessment

## 1. 7-Tier Patient Data Classification (`DataClassification.php`)

| Tier | Classification | Examples | Storage & Protection Controls | AI Training / Portfolio |
|---|---|---|---|---|
| **1** | Public Information | Published treatments, verified specialists, clinic hours, published camps, FAQs, legal pages | Public web & AI-discovery endpoints (`publicVisible()` gate only) | Discoverable; zero PHI |
| **2** | Personal Identification Information (PII) | MRN, full name, DOB, age, gender, minor guardian identity | Role-scoped RBAC, Policy IDOR checks, erasure/anonymization workflow | Strictly prohibited |
| **3** | Contact Information | E.164 phone, WhatsApp, email, city/country | Marketing requires separate optional opt-in consent (`patient_consents`) | Strictly prohibited |
| **4** | Medical Information (PHI) | `medical_history_enc`, `allergies_enc`, clinical notes, camp screenings, clinician reviews | AES-256 Laravel `encrypted` casts; denied to Marketing, Website Admin, Reporting, Camp Reg Staff | Strictly prohibited |
| **5** | Medical Documents | X-rays, CBCT, clinical photos, lab reports, signed consents, raw transformation originals | Private non-web storage (`storage/app/private/vault/` & `transformations/`), AES-256 encrypted at rest, MIME + magic-byte + ClamAV/heuristic malware scan, SHA-256 integrity check, 10-minute signed download URLs | Strictly prohibited (`X-Robots-Tag: noai, noimageai`) |
| **6** | Administrative Records | Appointments, enquiries, quotations, staff assignments, audit logs, settings | Least-privilege 10-role RBAC; immutable hash-chained audit logs | Strictly prohibited |
| **7** | Authentication Information | Bcrypt/Argon2 password hashes, encrypted TOTP 2FA secrets, hashed recovery codes, SHA-256 reset tokens, encrypted sessions | Never mass-assignable (`$hidden`), never logged (`AuditLogger::REDACT_KEYS`), 30-min reset expiry, 60-min idle timeout | Strictly prohibited |

---

## 2. Implemented Security Controls

### 2.1 Defense-in-Depth Access Control (Route + Policy + Service Layer)
- **Route Middleware:** Spatie RBAC `permission:*` and `role:*` gates + `EnsureActiveStaff` active/lockout/idle-session enforcement across all `/admin/*` and `/scanner/*` routes.
- **Model Policies:** `PatientPolicy`, `PatientDocumentPolicy`, and `AppointmentPolicy` enforce doctor-to-patient assignment scoping and block IDOR across clinics, doctors, and coordinators.
- **Backend Service Guard:** `App\Domain\Governance\AccessControlGuard` enforces RBAC & IDOR checks inside `PrivateVaultService` and `PatientPrivacyService`, independent of frontend menus or HTTP routes.

### 2.2 Document Security & Private Clinical Vault
- Stored strictly outside `public/` in `storage/app/private/vault/patients/{id}/*.enc` (`Storage::disk('local')`).
- Enforces MIME allowlist (`image/jpeg`, `image/png`, `image/webp`, `application/pdf`, `application/dicom`), 10 MB size cap, binary magic-byte inspection, PHP/HTML/PE payload detection, and ClamAV (`clamscan`) when installed on host.
- Encrypted at rest (`Crypt::encrypt`), verified against `sha256_checksum` prior to download, delivered via **10-minute expiring signed URLs** (`/admin/documents/{document}/signed-download`) with `Content-Disposition: attachment`, `Cache-Control: no-store, private`, `X-Robots-Tag: noindex, nofollow, noarchive, noai, noimageai`, and mandatory `document_downloaded` audit logging.

### 2.3 Authentication, MFA & Session Security
- **Password Hashing & Policy:** Laravel `hashed` (Bcrypt/Argon2) + `Password::min(12)->mixedCase()->numbers()->symbols()` enforced on staff creation, password change, and password reset.
- **Rate Limiting & Account Lockout:** Route throttling (`throttle:10,1`), IP+email rate limiting, plus persistent account lockout (`5` failed attempts → `15`-minute lock in `users.locked_until`), unlockable by Super Administrator (`POST /admin/users/{user}/unlock`).
- **Secure Password Reset:** Non-enumerating `/forgot-password`, cryptographically random 64-char token stored as SHA-256 hash with `30`-minute expiry, rotates `remember_token`, and revokes existing database sessions.
- **Optional Multi-Factor Authentication (TOTP 2FA):** Pure-PHP RFC 6238 TOTP (`App\Domain\Security\TotpService`) with encrypted secret storage, 8 single-use hashed recovery codes, staff self-service enrollment (`/admin/account/security`), and login challenge (`/login/two-factor`).
- **Session & Cookie Hardening:** `SESSION_ENCRYPT=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, 60-minute clinical idle timeout enforced in `EnsureActiveStaff`, CSRF protection across all state-changing forms.

### 2.4 Application & HTTP Security Hardening
- **Headers (`SecurityHeadersMiddleware`):** `Content-Security-Policy`, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `X-Permitted-Cross-Domain-Policies: none`, `Cross-Origin-Opener-Policy: same-origin`, HSTS on HTTPS, and `X-Robots-Tag: noindex, nofollow, noarchive, noai, noimageai` + `Cache-Control: no-store` on all private/clinical/auth routes.
- **OWASP Protections:** Parameterized Eloquent queries (SQLi), Blade auto-escaping + SVG upload ban (XSS), CSRF tokens, Policy/Service IDOR checks, strict `$fillable` allowlists (mass assignment), CSV formula-injection neutralization (`CsvSanitizer`), and `$hidden`/redaction controls.

### 2.5 Privacy Governance & AI Restrictions
- Privacy notice + explicit **AI Restriction & Clinical Image Protection Commitment** published on `/privacy-policy`.
- Separate required clinical/privacy acknowledgement vs. optional marketing consent recorded in `patient_consents`.
- **Patient-Data Access History:** Immutable per-patient audit history displayed on `/admin/patients/{patient}`.
- **Authorized Export:** `GET /admin/patients/{patient}/export` (PHI-authorized & audited).
- **Privacy Erasure / Anonymization:** `POST /admin/patients/{patient}/anonymize` (Super Admin only; purges private documents, withdraws gallery consents, scrubs PII/PHI, preserves audit integrity).
- **Automated Retention:** `php artisan maxcare:enforce-retention` scheduled daily at `02:30`.

### 2.6 Immutable Tamper-Evident Audit Logs
- `App\Models\AuditLog` throws `LogicException` on any `update` or `delete` attempt.
- `App\Domain\Governance\AuditLogger` computes an HMAC-SHA256 hash chain (`previous_hash` → `record_hash`) verifiable via `AuditLogger::verifyChain()`.

### 2.7 Automated Encrypted Backups & Restoration Testing
- `php artisan maxcare:backup --retention=30` (scheduled daily `03:00`): captures database + private vault/transformation documents, compresses & encrypts with AES-256 inside `storage/app/private/backups/`, records SHA-256 manifest, and prunes expired archives.
- `php artisan maxcare:backup-verify` (scheduled weekly Sunday `03:45`): non-destructive restoration test verifying SHA-256 checksum, decryption, database table structure, and every private document entry, logged in `AuditLog`.

---

## 3. Unresolved Risks & Production Operational Requirements

1. **Host-Level Antivirus (`clamscan`):**
   - On Windows XAMPP or shared Linux hosting without ClamAV installed, `PrivateVaultService` falls back to magic-byte + embedded script/PE malware heuristics (`passed_heuristic`). **Action:** Install ClamAV daemon/CLI on the production VPS or route uploads through a managed malware-scanning object storage bucket when scaling beyond shared hosting.
2. **Off-Site Backup Replication & KMS Key Separation:**
   - Encrypted backups currently write to `storage/app/private/backups/` encrypted using `APP_KEY`. If the server disk is lost or `APP_KEY` is compromised alongside backups, recovery is impacted. **Action:** Replicate `storage/app/private/backups/` nightly to an off-site private S3/R2 bucket with Object Lock and store a separate offline copy of `APP_KEY` in an enterprise secrets vault.
3. **Production HTTPS, Cookie Secure Flag & Cron Scheduler:**
   - Ensure production `.env` sets `APP_DEBUG=false`, `APP_ENV=production`, `SESSION_SECURE_COOKIE=true`, valid SMTP credentials for password reset emails, and a server cron entry `* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1` so daily retention, backup, and weekly verification jobs execute automatically.
4. **Database-Layer Audit Log Immutability:**
   - Application-layer `AuditLog` immutability and hash-chain verification detect direct SQL tampering, but cannot stop a privileged DBA with direct MySQL credentials from modifying rows before verification runs. **Action:** Restrict the application MariaDB user from `UPDATE`/`DELETE` privileges on `audit_logs` in production and ship audit logs to external append-only SIEM storage.
5. **CSP `'unsafe-inline'` / CDN Script Allowance:**
   - Because the current UI loads Tailwind CDN and Alpine.js without a local Vite/Node build pipeline, `Content-Security-Policy` allows `'unsafe-inline'` / `'unsafe-eval'` for scripts. **Action:** When a Node/Vite build pipeline is introduced, compile CSS/JS locally and migrate to strict nonce-based CSP without `'unsafe-inline'` or `'unsafe-eval'`.
