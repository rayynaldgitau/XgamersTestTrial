# PC Builder Design Direction

## Visual Direction
**Nairobi Hardware Bench** — an asymmetric, viewport-locked configurator combining PCPartPicker's scannable part rows with Framework/Apple's live product preview and a shop-floor receipt column. Built for fast part comparison without page scrolling.

## Type Pairing
- **UI & Headings:** `IBM Plex Sans` (400, 500, 600, 700) — sturdy neo-grotesque for clear hierarchy.
- **Specs, Wattage & Prices:** `IBM Plex Mono` (400, 500, 600) with `tabular-nums` — aligned columns and crisp Ksh figures.

## Palette & Roles
- `#f4f5f7` — Bench canvas
- `#ffffff` — Primary surface (rows, preview, receipt)
- `#eceef2` — Table headers & collapsed step bars
- `#111827` — Primary ink (headings, names, prices)
- `#4b5563` — Secondary ink (specs, labels)
- `#d1d5db` — Hairline 1px structural rules
- `#1d4ed8` — Cobalt accent (active step, selected state, primary CTA)
- `#15803d` / `#b91c1c` — Inline fit status / proofreading conflict notes

## Spacing & Radius Scale
- **Spacing:** `4px`, `8px`, `12px`, `16px`
- **Radius:** `2px` (tags/inputs), `4px` (buttons/thumbnails), `6px` (panels)

## Deliberately NOT Doing
- No card grids, soft shadows, gradients, glass effects, or dark/neon themes.
- No decorative icons, emojis, pill badges, or alert banners.
- No centered symmetrical layouts or multi-screen page scrolling.
