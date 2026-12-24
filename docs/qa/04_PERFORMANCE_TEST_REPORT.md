# 04 — MAXCARE CLINICS Performance & Core Web Vitals Report

**Audit Date:** December 24, 2026  
**Profiling Environment:** Windows XAMPP (PHP 8.6.1, MariaDB 10.11.20, Apache 2.4.72)

---

## 1. Performance Defect Discovered, Fixed & Re-Verified

| Defect ID | Severity | Finding | Remediation | Before → After |
|---|---|---|---|---|
| **PERF-QA-01** | **HIGH** | Homepage `/` executed **79 SQL queries** (36x N+1 queries on `service_categories` inside `StructuredDataService::physicianNode`, plus 27x redundant MariaDB `cache` reads from repeated `ClinicSetting::allCached()` calls). Every secondary page ran 20+ queries. | Eager-loaded `Specialist::with('services.category')` in `HomeController`; added in-request static memoization to `ClinicSetting::allCached()` and `SeoRedirect::activeMap()`, and removed redundant `information_schema` checks in `SeoRedirectMiddleware`. | Homepage `/`: **79 → 24 queries (-70%)**, `180.8ms → 140.8ms`<br>`/privacy-policy`: **20 → 5 queries (-75%)**, `16.5ms → 13.2ms`<br>`/camps/.../register`: **27 → 12 queries (-56%)**, `35.3ms → 29.6ms` |

---

## 2. Server-Side Route Latency & Query Benchmarks (28 Public Routes)
All 28 audited public routes returned HTTP `200` on MariaDB/XAMPP:
- **Fast static/legal/content pages (`/privacy-policy`, `/terms-and-conditions`, `/medical-disclaimer`, `/contact`, `/international/how-it-works`, `/international/faqs`):** `13ms – 22ms` server render time, `5 – 10` queries after memoization.
- **Catalog & specialty pages (`/about`, `/dental-care`, `/aesthetics-dermatology`, `/hair-restoration`, `/doctors`, `/services/...`, `/doctors/...`):** `20ms – 42ms` server render time, `26KB – 56KB` HTML payload.
- **Homepage (`/`):** `140.8ms` warm render time (`24` queries, `104.4KB` uncompressed HTML — ~18KB gzipped).
- **Camp Registration (`/camps/.../register`):** `29.6ms` warm render time (`12` queries, `39.3KB` HTML).

---

## 3. Asset Minification & Media Optimization Results

| Asset | Unminified | Minified (`maxcare:minify-assets`) | Savings |
|---|---|---|---|
| `maxcare-design-system.css` | 4,114 B | **2,616 B** | **-36.4%** |
| `maxcare-webmcp.js` | 7,379 B | **4,699 B** | **-36.3%** |
| `maxcare-analytics.js` | 4,784 B | **3,022 B** | **-36.8%** |

- **Image Compression & Modern Formats:** `MediaUploadService` automatically compresses uploaded images, strips EXIF metadata, and generates sibling `.webp` and `.avif` files where supported by PHP GD.
- **Core Web Vitals Optimizations Implemented:**
  - **LCP (Largest Contentful Paint):** Hero and treatment banner `<x-ui.image>` presets render with `loading="eager"` and `fetchpriority="high"`; Google Fonts use `preconnect` + `display=swap`; custom scripts load with `defer`.
  - **CLS (Cumulative Layout Shift):** Every `<x-ui.image>` enforces explicit `width`, `height`, and Tailwind `aspect-[...]` container dimensions to prevent layout shift.
  - **Caching & CDN:** Short-TTL `Cache-Control: public, max-age=300` emitted on `/sitemap.xml`, `/robots.txt`, `/llms.txt`, and `/.well-known/mcp/server-card.json`; optional HTTPS CDN asset base URL (`cdn_asset_base_url`) supported in `ClinicSetting`.

---

## 4. Cross-Browser & Device Testing Status (Honest Environmental Scope)

| Browser / Platform | Automated Status | Notes / Pre-Launch UAT Requirement |
|---|---|---|
| **Responsive Grid / Breakpoints (Mobile `sm`, Tablet `md`/`lg`, Desktop `xl`)** | **Verified in Templates & DOM** | Mobile-first Tailwind breakpoints, responsive drawer menu (`Toggle Menu`), scrollable data tables, mobile-first QR scanner viewport verified in Blade & automated checks. |
| **Chrome (Desktop / Android)** | **Installed locally; headless blocked by OS sandbox policy** | Manual visual & camera QR scanner UAT required on staging HTTPS URL before production cutover. |
| **Microsoft Edge (Desktop)** | **Installed locally; headless blocked by OS sandbox policy** | Manual visual smoke check recommended on staging HTTPS URL. |
| **Safari (iOS / macOS)** | **Not available on Windows host** | Manual iPhone Safari camera QR scanner & layout check required on staging HTTPS URL (WebRTC camera requires HTTPS). |
| **Firefox (Desktop)** | **Not installed on Windows host** | Manual smoke check recommended on staging HTTPS URL. |
