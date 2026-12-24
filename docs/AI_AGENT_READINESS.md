# MAXCARE CLINICS — AI-Agent Readiness Architecture & Validation Report

## 1. Executive Summary
This document records the complete AI-Agent Readiness implementation for **MAXCARE CLINICS** (`https://maxcareclinics.pk/`), directly resolving all 9 findings in `max_care_issues.docx` while upholding strict healthcare privacy (zero PHI exposure) and clinical governance (no fabricated claims, profiles, or prices).

---

## 2. Issue-by-Issue Resolution (`max_care_issues.docx`)

| # | Goal / Requirement | Implementation | Key Files |
|---|---|---|---|
| **1–2, 4** | Valid JSON-LD structured data (`Organization`, `MedicalClinic`/`LocalBusiness`, `WebSite`, `WebPage`, `BreadcrumbList`, `Physician`, `Service`, `MedicalProcedure`, `FAQPage`) with consistent `@id`s | Unified dynamic JSON-LD `@graph` generated from published database content and verified clinic operating hours. Consistent `@id` links (`/#organization`, `/#clinic`, `/#website`, `#webpage`, `#breadcrumb`, `#physician`, `#procedure`, `#service`, `#faq`). Zero `PKR 0` offers emitted. | `app/Services/StructuredDataService.php`, `resources/views/layouts/app.blade.php`, `resources/views/home.blade.php`, `resources/views/services/show.blade.php`, `resources/views/services/category.blade.php`, `resources/views/doctors/show.blade.php`, `resources/views/international/faqs.blade.php` |
| **3** | Entity linked to external profiles via `sameAs` (without inventing profiles) | Added admin-governed `verified_same_as_urls` setting in `ClinicSetting` with strict HTTPS validation. When populated by an authorized administrator, verified URLs are emitted on both `Organization.sameAs` and `MedicalClinic.sameAs`. No fake or unverified social links are hardcoded. | `app/Models/ClinicSetting.php`, `app/Http/Controllers/Admin/ClinicSettingAdminController.php`, `resources/views/admin/settings/index.blade.php` |
| **5** | Trust pages linked from homepage & footer | Verified public links to About (`/about`), Contact (`/contact`), Privacy Policy (`/privacy-policy`), Terms & Conditions (`/terms-and-conditions`), and Medical Disclaimer (`/medical-disclaimer`) across homepage, header navigation, and global footer. | `resources/views/layouts/app.blade.php`, `resources/views/components/ui/navbar.blade.php`, `resources/views/home.blade.php` |
| **6** | Markdown content negotiation (`Accept: text/markdown`) + `/llms.txt`, `/llms-full.txt`, and public `.md` URLs | Implemented `AiAgentReadinessMiddleware` (proper `Accept` q-value parsing returning `text/markdown; charset=utf-8` + `Vary: Accept` for agents while preserving normal `text/html` for browsers), `PublicMarkdownService` covering all key public pages, explicit `/{path}.md` routes, and updated `/llms.txt` & `/llms-full.txt`. | `app/Http/Middleware/AiAgentReadinessMiddleware.php`, `app/Services/PublicMarkdownService.php`, `app/Http/Controllers/SeoAndAiController.php`, `routes/web.php`, `bootstrap/app.php` |
| **7** | RFC 8288 `Link` headers advertising machine-readable resources | All public HTML/Markdown responses emit RFC 8288 `Link` headers advertising `rel="alternate"; type="text/markdown"`, `rel="describedby"; type="text/plain"` (`/llms.txt`, `/llms-full.txt`), `rel="service-desc"; type="application/json"` (`/.well-known/mcp/server-card.json`), and `rel="sitemap"; type="application/xml"`. Private/staff routes are strictly excluded. | `app/Http/Middleware/AiAgentReadinessMiddleware.php`, `resources/views/layouts/app.blade.php` |
| **8** | WebMCP (`navigator.modelContext`) progressive enhancement | Added `public/js/maxcare-webmcp.js` feature-detecting both `navigator.modelContext` and the W3C WebML CG draft `document.modelContext`. Registers 5 read-only, JSON-Schema-validated public tools (`get_clinic_profile`, `list_treatments`, `list_specialists`, `check_appointment_slots`, `list_medical_camps`) backed by `/api/v1/public/*`, plus declarative `toolname`/`tooldescription` on the homepage slot lookup form with full HTML fallback. | `public/js/maxcare-webmcp.js`, `resources/views/layouts/app.blade.php`, `resources/views/home.blade.php` |
| **9** | MCP Server Card (`/.well-known/mcp/server-card.json`) backed by a real compatible MCP endpoint | Implemented a genuine, rate-limited, read-only JSON-RPC 2.0 **MCP Streamable HTTP** server at `POST /api/mcp` (`initialize`, `notifications/initialized`, `ping`, `tools/list`, `tools/call`, `resources/list`, `resources/read`) and published `GET /.well-known/mcp/server-card.json` aligned with both **SEP-2127 (`ext-server-card`)** and **SEP-1649** fields. | `app/Http/Controllers/Api/PublicMcpController.php`, `app/Http/Controllers/SeoAndAiController.php`, `routes/api.php`, `routes/web.php` |

---

## 3. Security & Zero-PHI Guarantees
- **No Private Patient Data (PHI):** None of the AI-agent surfaces (JSON-LD, Markdown, `/llms.txt`, `/llms-full.txt`, REST `/api/v1/public/*`, WebMCP, or `POST /api/mcp`) query or serialize `patients`, `appointments` PII, `inquiries`, `international_cases`, `patient_documents`, `camp_registrations` PII, or `audit_logs`.
- **Clinical Publication Gate:** Unpublished/draft treatments, unverified specialists, and unapproved/withdrawn patient transformations are strictly filtered out via `publicVisible()` / `published()` scopes.
- **Route Isolation:** `AiAgentReadinessMiddleware` explicitly excludes `/admin*`, `/scanner*`, `/login`, `/api/*`, tokenized international quotes (`/international/quote/*`), and signed passes (`/camps/pass/*`, `/booking/*/ics`).
- **Rate Limiting:** `POST /api/mcp` is throttled at `60` requests/minute (`throttle:60,1`), and `/api/v1/public/*` endpoints are throttled at `60–120` requests/minute.

---

## 4. Outstanding Governance & Compatibility Limitations

1. **Verified `sameAs` External Profiles (Action Required by MAXCARE Management):**
   - No official Instagram, Facebook, LinkedIn, YouTube, or Google Business Profile URLs were verified on the existing `maxcareclinics.pk` website. In accordance with clinical governance ("do not invent social profiles or directory listings"), `sameAs` is intentionally omitted until an authorized MAXCARE administrator enters officially verified HTTPS URLs in **Admin → System Settings → Verified External Profile URLs (`verified_same_as_urls`)**.
2. **WebMCP Browser API Evolution (`navigator.modelContext` vs. `document.modelContext`):**
   - WebMCP is currently an evolving W3C Web Machine Learning Community Group draft / Chromium Origin Trial. Early drafts used `navigator.modelContext`, while newer drafts moved to `document.modelContext`. `public/js/maxcare-webmcp.js` feature-detects both namespaces and safely no-ops in standard browsers while preserving full conventional HTML forms.
3. **MCP Server Card Standard Evolution (SEP-1649 → SEP-2127):**
   - The MCP Server Card path `/.well-known/mcp/server-card.json` originated in SEP-1649 and evolved into SEP-2127 (`ext-server-card`), which uses a `remotes` array and deliberately omits static tool lists so clients discover tools dynamically via `tools/list`. Our Server Card provides both the SEP-2127 `remotes` block and SEP-1649 `endpoint`/`capabilities` fields so both legacy and modern MCP registries/scanners validate cleanly.
4. **Stateless HTTP Transport Scope for `POST /api/mcp`:**
   - The public MCP endpoint runs on PHP/Apache shared hosting (XAMPP / Hostinger) as stateless Streamable HTTP JSON-RPC 2.0 (`POST /api/mcp`). Long-lived Server-Sent Events (SSE) push streams (`GET /api/mcp`) and session notifications are intentionally omitted for shared-hosting reliability (`listChanged: false`, `subscribe: false`).
5. **Reverse Proxy / CDN Cache Configuration:**
   - Responses emit `Vary: Accept` on negotiable public URLs. If Cloudflare or another CDN is placed in front of `maxcareclinics.pk`, ensure the CDN respects `Vary: Accept` (or bypasses HTML cache when `Accept` contains `text/markdown`) so cached HTML is never served to Markdown agents and vice versa.
