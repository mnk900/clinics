# 05 — MAXCARE CLINICS Accessibility Audit Report (WCAG 2.1 AA Readiness)

**Audit Date:** December 24, 2026  
**Standard Referenced:** WCAG 2.1 Level AA  
**Scope:** All 28 public pages, booking & enquiry forms, international portal, camp registration, and staff admin interface.

---

## 1. Automated Structural Accessibility Checks (28 Public Pages)

| Accessibility Criterion | WCAG Ref | Pages Audited | Failures | Status |
|---|---|---|---|---|
| **Document Language (`<html lang="en">`)** | 3.1.1 (A) | 28 | 0 | **PASS** |
| **Skip-to-Content Link (`#main-content`)** | 2.4.1 (A) | 28 | 0 | **PASS** |
| **Main Landmark (`<main id="main-content">`)** | 1.3.1 (A) | 28 | 0 | **PASS** |
| **Primary Heading (`<h1>`) Present** | 2.4.6 (AA) | 28 | 0 | **PASS** |
| **Image Alternative Text (`alt="..."`)** | 1.1.1 (A) | All `<img>` tags across 28 pages | 0 missing | **PASS** |
| **Decorative Icons Hidden (`aria-hidden="true"`)** | 1.1.1 (A) | Navigation, buttons, badges, cards | 0 critical | **PASS** |
| **Navigation & Breadcrumb Landmarks (`aria-label`)** | 1.3.1 / 2.4.8 | Header `<nav aria-label="Main Navigation">`, `<nav aria-label="Breadcrumb">` | 0 | **PASS** |
| **Interactive Controls & Menu Disclosure (`aria-expanded`, `aria-label`)** | 4.1.2 (A) | Mobile drawer, specialty dropdown, FAQ accordions, WhatsApp button | 0 | **PASS** |
| **Keyboard Focus States & Contrast** | 2.4.7 / 1.4.3 (AA) | Dark teal `#063833` on white `#FFFFFF` (13.6:1), Dark ink `#182B28` on ivory `#F7F5F0` (13.3:1), Body `#53615D` on white `#FFFFFF` (6.3:1) | 0 | **PASS** |

---

## 2. Color Contrast Verification (Brand Palette)
- `#063833` (Primary Dark Teal) + `#FFFFFF` (White text): **13.6:1** (Exceeds WCAG AAA)
- `#182B28` (Dark Ink) + `#F7F5F0` (Warm Ivory): **13.3:1** (Exceeds WCAG AAA)
- `#53615D` (Body Text) + `#FFFFFF` (White): **6.3:1** (Exceeds WCAG AA normal text)
- `#A70000` (Selective Action Red) + `#FFFFFF` (White text): **7.9:1** (Exceeds WCAG AAA)
- `#182B28` (Dark Ink) + `#C6A66B` (Champagne Gold button): **6.1:1** (Exceeds WCAG AA)

---

## 3. Manual Accessibility Verification Still Recommended Pre-Launch
1. Full keyboard-only Tab/Shift+Tab/Escape walkthrough with screen readers (NVDA on Windows / VoiceOver on iOS Safari) on the interactive multi-step Booking calendar and Mobile QR Scanner camera overlay.
2. Live Lighthouse Accessibility audit on the deployed `https://maxcareclinics.pk/` URL after staging deployment.
