# 07 — MAXCARE CLINICS Known Issues, Resolved Defects & Production Prerequisites

**Audit Date:** December 24, 2026  
**Open Critical Issues:** **0**  
**Open High Issues:** **0**  
**Open Medium / Operational / Governance Items:** **7 (Pre-Go-Live Ops & UAT Checklist)**

---

## 1. Critical & High Defects Resolved During QA (Closed & Re-Tested)

| ID | Severity | Description | Resolution & Retest Evidence |
|---|---|---|---|
| **QA-DEF-01** | **HIGH (Security)** | `.env` and `.env.example` had `SESSION_ENCRYPT=false` and `SESSION_LIFETIME=120`, overriding `config/session.php`. | Updated both files to `SESSION_ENCRYPT=true` and `SESSION_LIFETIME=60`. Verified PASS in `QaComprehensiveAuditTest`. |
| **QA-DEF-02** | **HIGH (Security)** | `Camp Registration Staff` had `patients.identity.view`, allowing access to `/admin/patients` outside camp scope. | Removed permission in `RolesAndPermissionsSeeder` and re-seeded MariaDB. Verified HTTP `403` in `AdminDashboardAndCrmTest`. |
| **QA-DEF-03** | **HIGH (Performance)** | Homepage `/` ran 79 SQL queries (36x N+1 `service_categories` + 27x `cache` table reads). | Added `services.category` eager loading and static in-request memoization in `ClinicSetting` & `SeoRedirect`. Reduced to **24 queries (-70%)**; `/privacy-policy` reduced **20 → 5 queries (-75%)**. |
| **QA-DEF-04** | **HIGH (SEO/AI)** | Laravel 12's `@context` Blade directive collided with `'@context'` inside Blade JSON-LD blocks, corrupting secondary JSON-LD nodes. | Encapsulated `@context`/`@graph` encoding in PHP (`StructuredDataService::encodeGraph()`). Verified strict `JSON_THROW_ON_ERROR` parsing across all pages in `AiAgentReadinessTest`. |
| **QA-DEF-05** | **MEDIUM (SEO)** | `SeoRedirectMiddleware` registered on `web` group did not intercept retired 404 URLs before routing. | Moved to global prepended middleware in `bootstrap/app.php`. Verified `301` redirect + hit count in `SeoAnalyticsPerformanceNotificationsTest`. |
| **QA-DEF-06** | **MEDIUM (Auth)** | Unnamed `throttle` middleware caused failed `/login` attempts to rate-limit `/forgot-password`. | Isolated named throttle buckets (`auth_login`, `auth_2fa`, `pwd_forgot`, `pwd_reset`). Verified PASS in `SecurityAndPrivacyHardeningTest`. |

---

## 2. Open Low/Medium Operational & Governance Items (Pre-Production Go-Live)

| ID | Priority | Item | Required Owner & Action Before Production Cutover |
|---|---|---|---|
| **OPS-01** | **Medium (Governance)** | `sameAs` external profile URLs are intentionally unpopulated (zero invented social links). | **MAXCARE Management:** Enter officially verified HTTPS URLs (Google Business Profile, Instagram, Facebook, LinkedIn, YouTube) in **Admin → System Settings → Verified External Profile URLs**. |
| **OPS-02** | **Medium (UAT)** | Automated headless browser spawning was blocked by local Windows host policy, and Safari/Firefox are not installed on this Windows machine. | **QA / Product Owner:** Perform manual visual & camera QR scanner UAT on staging HTTPS URL across iOS Safari, Android Chrome, Desktop Chrome, Firefox, and Edge. |
| **OPS-03** | **Medium (Security Ops)** | Production `.env` hardening and SMTP/WhatsApp/SMS credentials must be configured on Hostinger/production server. | **DevOps:** Set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `APP_URL=https://maxcareclinics.pk`, live SMTP credentials, GA4 Measurement ID, and optional WhatsApp Cloud API / SMS gateway keys. |
| **OPS-04** | **Medium (Ops)** | Scheduled Artisan jobs (`maxcare:enforce-retention`, `maxcare:backup`, `maxcare:backup-verify`, `maxcare:send-reminders`) require server cron execution. | **DevOps:** Configure `* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1` on the production server and replicate `storage/app/private/backups/` nightly to off-site encrypted S3/R2 storage. |
| **OPS-05** | **Medium (Security Ops)** | Shared hosting / Windows XAMPP lacks ClamAV (`clamscan`); vault currently uses magic-byte + embedded script/PE heuristics (`passed_heuristic`). | **Infrastructure:** Install ClamAV CLI/daemon when deploying on VPS/dedicated infrastructure, and revoke `UPDATE`/`DELETE` privileges on `audit_logs` for the production DB user. |
| **OPS-06** | **Low (Performance/CSP)** | Tailwind CSS and Alpine.js currently load via CDN without a Node/Vite build step, requiring `'unsafe-inline'`/`'unsafe-eval'` in CSP `script-src`. | **Engineering (Phase 2):** Introduce a CI/CD Node/Vite build pipeline to compile Tailwind locally and tighten CSP to strict script nonces. |
| **OPS-07** | **Low (Deployment Hygiene)** | Never upload or create a root `.htaccess` referencing `/maxcare_clinic/public/` on `https://maxcareclinics.pk/` (Hostinger evaluates root `.htaccess`). | **DevOps:** Deploy with `public/` as document root (or Hostinger-safe root rewrite without `/maxcare_clinic/`), and configure any CDN (e.g., Cloudflare) to honor `Vary: Accept` for Markdown content negotiation. |
