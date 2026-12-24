# MAXCARE CLINICS — Healthcare Design System & Redesign Mockup Specification

**Status:** Design System, Reusable Components & Live Database-Connected Mockups Ready for Stakeholder Approval  
**Preview URLs (Local XAMPP — Live Database Connected, Production Views Untouched):**
- **Component & Design System Showcase:** `/design-preview/system`
- **Public Homepage Redesign Mockup (All 15 Sections):** `/design-preview/homepage`
- **Staff Administration Portal Redesign Mockup:** `/design-preview/admin`

---

## 1. Brand Color Tokens & WCAG 2.1 AA Contrast Matrix

| Token | Hex | Role | Contrast Ratio | WCAG AA |
|---|---|---|---|---|
| `--mc-teal` | `#063833` | Primary brand, primary buttons, dark headers, active nav | **13.5 : 1** on `#FFFFFF` / **12.4 : 1** on `#F7F5F0` | **AAA Pass** |
| `--mc-red` | `#A70000` | Secondary accent, urgent clinical actions, destructive CTAs (selective use only) | **7.7 : 1** on `#FFFFFF` | **AAA Pass** |
| `--mc-ivory` | `#F7F5F0` | Warm clinical surface alternating sections & subtle cards | Base surface | Pass |
| `--mc-gold` | `#C6A66B` | Champagne gold luxury accents, dividers, subtle icons & highlights (text uses `#8B6E36` for 4.8:1 AA) | **4.8 : 1** (`#8B6E36` on `#FFFFFF`) | **AA Pass** |
| `--mc-white` | `#FFFFFF` | Primary clean canvas & cards | Base canvas | Pass |
| `--mc-ink` | `#182B28` | Primary headings & high-emphasis labels | **15.1 : 1** on `#FFFFFF` | **AAA Pass** |
| `--mc-body` | `#53615D` | Body paragraphs & clinical descriptions | **6.4 : 1** on `#FFFFFF` / **5.9 : 1** on `#F7F5F0` | **AA/AAA Pass** |
| `--mc-border` | `#E6E9E5` | Hairline structural dividers & card borders | Non-text UI boundary | Pass |

---

## 2. Typography Hierarchy

- **Headings:** `Plus Jakarta Sans` (`600`, `700`, `800`), tight tracking (`-0.02em`), crisp clinical authority.
- **Body & UI Controls:** `Inter` (`400`, `500`, `600`), relaxed reading rhythm (`leading-relaxed`, `15px–16px` body).

---

## 3. Standardized Image Proportions (`config/media.php` + `<x-ui.image />`)

| Preset | Aspect Ratio | Target Dimensions | Loading | Usage |
|---|---|---|---|---|
| `hero` | `16:10` / `16:9` | `1600 × 900` | `eager` | Homepage & International Hero |
| `doctor` | `4:5` | `600 × 750` | `lazy` | Specialist Portraits |
| `service_card` | `16:10` | `800 × 500` | `lazy` | Treatment Cards |
| `treatment_banner` | `21:9` | `1400 × 600` | `eager` | Individual Treatment Detail Banner |
| `transformation` | `4:3` | `800 × 600` | `lazy` | Before & After Comparison Slider |
| `camp_gallery` | `3:2` | `900 × 600` | `lazy` | Medical & Dental Camp Cards |

Every `<x-ui.image>` enforces explicit `width`/`height` attributes, `decoding="async"`, automatic `<picture>` WebP source detection when `.webp` sibling exists, meaningful `alt` text, and an authentic Maxcare fallback frame.

---

## 4. Reusable Component Library (`resources/views/components/ui/`)

1. `<x-ui.button>` — `primary` (`#063833`), `secondary` (white + `#063833` border), `danger` (`#A70000` selective), `whatsapp` (`#128C7E`), `ghost`, plus `disabled`, `loading`, and `size` (`sm`, `md`, `lg`).
2. `<x-ui.input>`, `<x-ui.select>`, `<x-ui.textarea>` — Consistent labels (`for`/`id`), validation error states (`#A70000`), helper text, disabled styling.
3. `<x-ui.search-box>` — Labeled search bar with icon, placeholder, inline filter slot, Search + Reset actions.
4. `<x-ui.navbar>` — Minimal top contact bar + sticky crisp white navigation with dark teal CTA & mobile drawer.
5. `<x-ui.card>` — Unified `16px` radius, `#E6E9E5` border, optional hover lift, header/footer slots.
6. `<x-ui.badge>` — `teal`, `gold`, `red`, `ivory`, `success`, `neutral`.
7. `<x-ui.breadcrumb>` — Accessible `<nav aria-label="Breadcrumb">` trail.
8. `<x-ui.modal>` — Accessible Alpine dialog (`Escape` close, `role="dialog"`, `aria-modal="true"`).
9. `<x-ui.dropdown>` — Accessible click-away dropdown menu.
10. `<x-ui.table>` — Responsive clinical table with subtle ivory hover states.
11. `<x-ui.pagination>` — Branded dark teal pagination controls.
12. `<x-ui.tabs>` — ARIA `tablist`/`tab` interactive switcher.
13. `<x-ui.alert>` — `info`, `success`, `warning`, `error` banners with dismissible option.
14. `<x-ui.toast>` — Live-region (`aria-live="polite"`) Alpine toast notification queue.
15. `<x-ui.spinner>` — Minimal loading spinner & content skeleton states.
16. `<x-ui.empty-state>` — Clean clinical empty state with icon, guidance & CTA slot.
17. `<x-ui.error-state>` — Structured recovery/error state with retry action.
18. `<x-ui.image>` — Preset-driven responsive `<picture>` / `<img>` wrapper.
