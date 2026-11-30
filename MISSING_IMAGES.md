# Missing Product Images

The following products and colour variants do not have an exact verified product photograph available and currently display the neutral **"Photo coming soon"** placeholder instead of a generic or mismatched photo.

## Missing Products (3)
1. `xg-refurb-stone-sff` — **Stone Ex-UK Small Form Factor Desktop (300W PSU)**
   - Reason: Only Stone PC Mini (`stone-pc-mini`) was found on Stone Refurb; no verified photo of the Stone SFF 300W desktop chassis.
2. `xg-cab-dp14-2m` — **UGREEN DisplayPort 1.4 Gold-Plated Cable (2m, 165Hz+)**
   - Reason: Not listed in current `ugreen.com` / `us.ugreen.com` storefront catalog (only DisplayPort 2.1 16ft was listed).
3. `xg-acc-deskmat-xl` — **Extended Speed-Cloth Gaming Desk Mat (900x400mm)** (`XGAMER` house-brand)
   - Reason: Custom/unbranded XGAMER Gear item with no official manufacturer product photo.

## Missing Colour Variants (2)
1. `xg-case-nzxt-h5` (`obsidian` / Matte Black) — NZXT H5 Flow Compact Mid-Tower ATX Case (Matte Black)
   - Note: `glacier` (Matte White) is verified and present.
2. `xg-km-redragon-k552` (`glacier` / White) — Redragon K552 RGB Mechanical Keyboard (White)
   - Note: `obsidian` (Black) is verified and present.

## How to Supply Images
Place WebP files at `assets/img/products/<product-slug>/` in `400`, `800`, and `1200` square widths (or add the source image to `assets/build_images.py` and re-run `python assets/build_images.py`), then update the corresponding entry and `image_source` in `includes/data.php`.
