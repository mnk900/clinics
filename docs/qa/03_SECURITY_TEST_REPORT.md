# 03 — MAXCARE CLINICS Application Security Test Report

**Audit Date:** December 24, 2026  
**Tester:** Independent Application Security Tester  
**Overall Security Posture:** **PASS (All Discovered Critical/High Findings Remediated & Re-Tested)**

---

## 1. Executive Summary
Adversarial security testing was executed across authentication, authorization, OWASP Top-10 attack classes, clinical document vault isolation, privacy workflows, AI-agent surfaces, and audit/backup integrity. **Two High-Severity defects** discovered during QA were immediately remediated and verified via regression re-testing.

---

## 2. Security Defects Discovered, Remediated & Re-Tested

| Defect ID | Severity | Finding | Root Cause | Remediation | Re-Test Status |
|---|---|---|---|---|---|
| **SEC-QA-01** | **HIGH** | Local `.env` and `.env.example` overrode `SESSION_ENCRYPT=false` and `SESSION_LIFETIME=120` despite hardened defaults in `config/session.php`. | Pre-existing `.env` keys took precedence over `config/session.php` fallbacks. | Updated `.env` and `.env.example` to `SESSION_ENCRYPT=true` and `SESSION_LIFETIME=60`; cleared config cache. | **CLOSED — VERIFIED PASS** (`QaComprehensiveAuditTest`) |
| **SEC-QA-02** | **HIGH** | `Camp Registration Staff` role previously held `patients.identity.view`, permitting access to the full clinic `/admin/patients` directory beyond assigned camp operations. | Over-broad permission assignment in `RolesAndPermissionsSeeder`. | Removed `patients.identity.view` from `Camp Registration Staff` and re-seeded MariaDB RBAC; verified HTTP `403` on `/admin/patients`. | **CLOSED — VERIFIED PASS** (`AdminDashboardAndCrmTest`) |
| **SEC-QA-03** | **MEDIUM** | Shared unnamed rate-limiter buckets on `/login` and `/forgot-password` caused 5 failed login attempts to trigger `429` on `/forgot-password`. | Anonymous `throttle:N,M` middleware shared `sha1(ip)` key across routes. | Assigned distinct named prefixes (`auth_login`, `auth_2fa`, `pwd_forgot`, `pwd_reset`) in `routes/web.php`. | **CLOSED — VERIFIED PASS** (`SecurityAndPrivacyHardeningTest`) |

---

## 3. OWASP & Clinical Privacy Test Results

| Category | Attack Vector / Probe Executed | Observed Result | Verdict |
|---|---|---|---|
| **Broken Access Control** | Marketing Manager & Website Admin requesting `/admin/patients`, `/admin/appointments`, `/admin/enquiries`, `/admin/international`, `/admin/audit-logs`; Camp Staff requesting `/admin/patients`, `/admin/international`, `/admin/users` | Strict HTTP `403 Forbidden`; zero PHI leaked on Marketing dashboard | **PASS** |
| **Privilege Escalation** | Receptionist posting to `/admin/users/{id}/role`, `/admin/roles/{id}/permissions`, `/admin/settings`, `/admin/patients/{id}/anonymize` | Strict HTTP `403 Forbidden` at route & service guard layers | **PASS** |
| **IDOR & Record Isolation** | Doctor B requesting Doctor A's patient chart, patient JSON export, signed document URL, enquiry detail, and appointment status update | Strict HTTP `403 Forbidden` via `PatientPolicy`, `PatientDocumentPolicy`, `AppointmentPolicy`, `AccessControlGuard` | **PASS** |
| **SQL Injection (SQLi)** | `' OR '1'='1'; DROP TABLE users; --` injected into `/services?q=`, `/admin/patients?search=`, `/admin/enquiries?search=`, and `POST /api/mcp` | Parameterized Eloquent queries safely escaped input; zero SQL error; `users` table untouched | **PASS** |
| **XSS (Reflected & Stored)** | `<script>alert("xss")</script>` submitted via search query, contact enquiry name/message | Auto-escaped by Blade; raw `<script>` absent from rendered HTML; CSP header active | **PASS** |
| **CSRF Protection** | Laravel `VerifyCsrfToken` enforced on all state-changing `web` routes; `SameSite=Lax` + `HttpOnly` cookies | Verified active across all forms; API endpoints stateless/rate-limited | **PASS** |
| **Malicious File Uploads** | SVG with `<script>` uploaded to public media; Windows PE `MZ` binary and PHP payload disguised as `.pdf`/`.jpg` uploaded to private vault | Blocked (`InvalidArgumentException`) by MIME allowlist + magic-byte + script/PE signature inspection | **PASS** |
| **Document Security** | Direct public path check, disk plaintext inspection, tampered signed URL, expired signed URL | Stored outside `public/`, AES-256 encrypted at rest, SHA-256 integrity verified, tampered/expired URLs return `403`, `X-Robots-Tag: noai, noimageai` enforced | **PASS** |
| **Authentication & Sessions** | 5 wrong passwords → account lockout; correct password blocked while locked; weak reset password rejected; TOTP 2FA & single-use recovery code; 2-hour idle session check | Account locked 15m; weak password rejected; 2FA gate enforced; idle session invalidated & redirected to `/login` | **PASS** |
| **Audit Log Immutability** | `AuditLog::update()`, `AuditLog::delete()`, direct SQL `UPDATE` tamper simulation | Model throws `LogicException`; `AuditLogger::verifyChain()` detects SQL tampering immediately | **PASS** |
| **AI & Messaging Zero-PHI** | Patient PHI + draft doctors/treatments seeded; queried Markdown, `/llms.txt`, `/llms-full.txt`, `/api/v1/public/*`, `POST /api/mcp`, GA4 analytics, and Email/WhatsApp/SMS notifications | Zero PHI or unpublished drafts exposed across all public/AI surfaces; clinical fields redacted in ordinary notifications | **PASS** |
| **Encrypted Backups** | `maxcare:backup --retention=30` + `maxcare:backup-verify` executed live | AES-256 encrypted bundle stored outside `public/`; restoration integrity check PASSED across all 47 tables | **PASS** |

---

## 4. Residual Production Hardening Checklist
See `07_KNOWN_ISSUES.md` for production-environment operational items (HTTPS `SESSION_SECURE_COOKIE=true`, `APP_DEBUG=false`, server cron setup, off-site S3/R2 backup replication, ClamAV daemon on VPS, and DB-level `REVOKE UPDATE, DELETE ON audit_logs`).
