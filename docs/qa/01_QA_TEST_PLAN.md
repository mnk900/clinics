# 01 — MAXCARE CLINICS Master QA Test Plan

**Audit Date:** December 24, 2026  
**System Under Test:** MAXCARE CLINICS Digital Healthcare Platform (`c:\xampp\htdocs\maxcare_clinic`, Target Production: `https://maxcareclinics.pk/`)  
**Test Environment:** Windows XAMPP (PHP 8.6.1, MariaDB 10.11.20, Apache 2.4.72), Laravel 12.x, PHPUnit 11 (SQLite in-memory + Live MariaDB Verification)  
**QA Role:** Independent Senior QA Engineer & Application Security Tester

---

## 1. Test Objectives & Scope
Validate functional correctness, healthcare clinical governance, OWASP Top-10 security resilience, zero-PHI isolation, AI-agent readiness, accessibility, performance, and regression integrity across all nine test domains:

| Suite | Domain | Verification Method |
|---|---|---|
| **TEST 1** | Public Website (17+ pages, navigation, forms, images, links, SEO, a11y) | Automated PHPUnit feature tests + full 28-route / 46-link live crawler |
| **TEST 2** | Local Appointment Engine (specialty, treatment, doctor, slots, confirm/reschedule/cancel, duplicate prevention, timezone) | Automated E2E API + Admin controller tests |
| **TEST 3** | MAXCARE INTERNATIONAL (8 pages, 12-field enquiry, vault upload, consent, 10 statuses, clinician review, PDF quotes, CSV export) | Automated E2E feature tests + PDF/Vault binary verification |
| **TEST 4** | Medical & Dental Camps (creation, publication, QR poster PDF, registration, minor consent, capacity lock, scanner, walk-in, offline sync, reports, follow-up) | Automated feature tests + concurrency/idempotency checks |
| **TEST 5** | Administration & Enquiry CRM (20 modules, 10-role RBAC, real-DB KPIs, filters, search, pagination, user/role management, audit logs, exports) | Automated role-matrix & dashboard verification tests |
| **TEST 6** | Application Security & Privacy (OWASP Top-10, SQLi, XSS, CSRF, IDOR, privilege escalation, file upload attacks, lockout, 2FA, session expiry, immutable audit, encrypted backup/restore) | Adversarial automated security test suite + live CLI backup/restore test |
| **TEST 7** | AI-Agent Readiness (JSON-LD `@graph`, `sameAs` governance, Markdown negotiation, RFC 8288 `Link` headers, `/llms.txt`, WebMCP, MCP Streamable HTTP + Server Card) | Automated JSON-LD schema parser, MCP JSON-RPC 2.0 tests + live Apache HTTP verification |
| **TEST 8** | Performance & Cross-Browser Readiness (SQL query profiling, N+1 detection, asset minification, Core Web Vitals markup, responsive viewports) | Real MariaDB SQL profiler + asset bundle verification + cross-browser UAT boundary tracking |
| **TEST 9** | Platform Regression | Full 44-test (`813` assertions) automated regression suite |

---

## 2. Entry & Exit Criteria
- **Entry Criteria:** All modules implemented, migrations executed on live MariaDB, seeders applied, compiled views and route/config caches refreshed.
- **Exit Criteria (Release Gate):**
  - 100% pass rate across all automated PHPUnit feature and unit suites (`0` failed, `0` risky).
  - Zero unresolved **Critical** or **High** severity functional, security, or performance defects (every discovered Critical/High issue must be fixed, documented, and re-tested).
  - Zero broken public routes, zero broken internal links, zero missing `alt` attributes, and zero `PKR 0` pricing leaks.
  - All production host prerequisites and environmental testing boundaries transparently documented in `07_KNOWN_ISSUES.md`.

---

## 3. Automated Test Suite Inventory (`tests/Feature/`)
1. `PublicRedesignAndGovernanceTest.php` — 4 tests (Public 17 pages, 4 pricing modes, clinical approval gate, transformation private originals & consent withdrawal)
2. `MaxcareInternationalModuleTest.php` — 4 tests (8 pages, encrypted vault, malware block, 10 statuses, PDF quotation, CSV export, travel governance)
3. `MedicalCampManagementTest.php` — 3 tests (QR generation, poster PDF, duplicate/minor/capacity limits, scanner edge cases, walk-in, offline idempotent sync)
4. `AdminDashboardAndCrmTest.php` — 5 tests (All 20 admin modules, real-DB KPIs & filters, Doctor/Camp/Marketing least-privilege dashboards, Unified CRM workbench, Roles & Permissions matrix)
5. `AiAgentReadinessTest.php` — 6 tests (JSON-LD `@graph` & `@id`, `sameAs` governance, trust links, Markdown negotiation & `.md` routes, RFC 8288 `Link`, WebMCP, MCP Server Card & Streamable HTTP JSON-RPC 2.0)
6. `SecurityAndPrivacyHardeningTest.php` — 5 tests (7-tier classification & `noai` headers, 5-attempt lockout/reset/TOTP 2FA, signed document URLs & IDOR & privacy export/erasure/retention, immutable hash-chained audit logs, encrypted backup & restore verification)
7. `SeoAnalyticsPerformanceNotificationsTest.php` — 4 tests (`301`/`302` redirects & loop protection, Rawalpindi Local SEO, privacy-safe GA4 & minification, 9 multi-channel notification templates & PHI scrubbing)
8. `PlatformSecurityAndWorkflowsTest.php` — 8 tests (Core security headers, RBAC PHI isolation, CSV formula injection sanitizer, booking overlap, quotation dual control, camp referral, public APIs)
9. `QaComprehensiveAuditTest.php` — 3 tests (Full appointment lifecycle confirm/reschedule/cancel/duplicate/Friday-closed, adversarial SQLi/XSS/privilege-escalation/IDOR/upload/session-timeout, accessibility landmarks & all admin exports)
10. `ExampleTest.php` (Feature & Unit) — 2 baseline tests

**Total Automated Verification:** **44 tests, 813 assertions — 100% PASS (22.35s)**.
