# DESIGN.md - XeonFinancePHP

## Design Read
Reading this as: Personal finance web application for Indonesian individuals, in a warm Neobank-inspired editorial fintech style, dial ENERGY 2 / RHYTHM 2 / MOTION 2.

## Identity & Rationale (R-31)
- **Color Palette (Neobank Yellow + Warm Paper + Charcoal Ink):** Inspired by Neobank's warm yellow clarity, anchored on warm alabaster (`#FAF9F5`) and crisp white (`#FFFFFF`) surfaces so daily expense logging and financial numbers remain readable in daylight without dark-mode fatigue.
  - Primary Canvas: `#FAF9F5`
  - Surface / Card: `#FFFFFF` with `#E6E2D6` 1px borders and subtle layered shadow (`0 2px 10px rgba(20, 20, 19, 0.045), 0 1px 2px rgba(20, 20, 19, 0.03)`) so white cards separate cleanly from warm paper without heavy floating blur.
  - Primary Ink: `#141413` (contrast > 18:1 on white, > 13:1 on `#FFCC00`)
  - Secondary Ink: `#57534E` (contrast 7.1:1 on white)
  - Brand Accent: `#FFCC00` (hover `#E5B600`, tint `#FEF7CC`) reserved for primary CTAs, active navigation markers, and the Net Worth hero card. Yellow is never used as text on white; white is never used as text on yellow.
  - Semantic Data Colors (amounts & statuses only): Income `#15803D`, Expense `#B91C1C`, Transfer `#1D4ED8`, Warning `#B45309`.
- **Brand Assets (PNG):** Custom generated `logo-xeon.png` (geometric obsidian-charcoal X mark on Neobank yellow), `auth-visual.png` (matte editorial card showcase on `/login` & `/register`), and `wallet-empty.png` (minimal cardholder illustration for empty states).
- **Typography:** `Plus Jakarta Sans` (with system sans-serif fallback) chosen for clean Indonesian legibility. All monetary values enforce `font-variant-numeric: tabular-nums`.
- **Layout Rhythm (RHYTHM 2):** Desktop uses a refined 260px grouped sidebar (`Utama`, `Perencanaan`, `Analisis`); mobile (< 1024px) switches to a compact header plus a 5-item bottom navigation bar with >= 44px touch targets.
- **Motion & Interactive Visuals (MOTION 2):**
  - **GSAP 3:** Purposeful entrance choreography (`stagger: 0.05`, short 0.45s `power2.out`), smooth Rupiah count-up on Net Worth & Cashflow KPIs, and crisp modal scale/fade transitions. Automatically bypassed when `prefers-reduced-motion: reduce` is active.
  - **Chart.js 4:** Interactive grouped bar + net cashflow line chart (6 months) and category expense doughnut chart with Rupiah tooltips, honest 0-baseline axes, and clean fallback if offline.
  - **Three.js:** Lightweight interactive 3D geometric gold/charcoal ambient accent inside the Dashboard Net Worth hero and Auth showcase, reacting smoothly to pointer movement and automatically disabled when reduced-motion is preferred or WebGL is unavailable.
- **Iconography & Copy:** Custom inline SVG icons (1.85px stroke). Zero decorative emoji in headings, buttons, or badges. Zero em-dashes in UI copy.
