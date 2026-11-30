"""
Normalize product and category images for XGAMERtechnologies.

- Product images: trims empty margins, centers subject on a 1:1 square
  canvas with ~8% padding on #ffffff, exports 400, 800, 1200 px WebP.
- Category covers: composes/crops 16:10 landscape covers (600x375,
  1000x625, 1400x875 WebP) into assets/img/categories/<slug>-<w>.webp.
"""

import os
from PIL import Image, ImageChops, ImageOps, ImageDraw

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
CANDIDATES = r"C:\Users\rayna\.gemini\antigravity\brain\bda59b93-609c-47ea-8566-cc5ab0e5c18e\scratch\candidates"
PRODUCTS_DIR = os.path.join(ROOT, "assets", "img", "products")
CATEGORIES_DIR = os.path.join(ROOT, "assets", "img", "categories")

PRODUCT_SIZES = [400, 800, 1200]
CATEGORY_WIDTHS = [600, 1000, 1400]


def trim_uniform_border(im: Image.Image, tol: int = 18) -> Image.Image:
    """Trim uniform background margins (white, black, or transparent) around subject."""
    if im.mode in ("RGBA", "LA") or ("transparency" in im.info):
        rgba = im.convert("RGBA")
        alpha_bbox = rgba.getchannel("A").getbbox()
        if alpha_bbox:
            rgba = rgba.crop(alpha_bbox)
        # Composite onto white for consistent trimming & output
        bg = Image.new("RGBA", rgba.size, (255, 255, 255, 255))
        bg.alpha_composite(rgba)
        rgb = bg.convert("RGB")
    else:
        rgb = im.convert("RGB")

    # Sample corner pixel as background colour
    corner = rgb.getpixel((0, 0))
    # Only trim if corners are near-white or near-black (studio backdrop)
    is_white = all(c >= 235 for c in corner)
    is_black = all(c <= 20 for c in corner)
    if not (is_white or is_black):
        return rgb

    bg_img = Image.new("RGB", rgb.size, corner)
    diff = ImageChops.difference(rgb, bg_img)
    # Threshold difference
    diff_gray = diff.convert("L").point(lambda p: 255 if p > tol else 0)
    bbox = diff_gray.getbbox()
    if bbox:
        cropped = rgb.crop(bbox)
        # If background was black studio (e.g. Logitech G305), leave rgb as-is?
        # No, G305 was RGBA transparent PNG; once composited on white above, corner is white.
        return cropped
    return rgb


def make_square_product(src_path: str, out_base: str, pad_ratio: float = 0.08, bg_color=(255, 255, 255), trim: bool = True):
    """Create 400, 800, 1200 square WebP images from src_path."""
    os.makedirs(os.path.dirname(out_base), exist_ok=True)
    with Image.open(src_path) as raw:
        im = trim_uniform_border(raw) if trim else raw.convert("RGB")

        for size in PRODUCT_SIZES:
            inner = int(round(size * (1.0 - 2.0 * pad_ratio)))
            contained = ImageOps.contain(im, (inner, inner), Image.Resampling.LANCZOS)
            canvas = Image.new("RGB", (size, size), bg_color)
            x = (size - contained.width) // 2
            y = (size - contained.height) // 2
            canvas.paste(contained, (x, y))
            canvas.save(f"{out_base}-{size}.webp", "WEBP", quality=88, method=6)


def make_category_single(src_path: str, slug: str, crop_top_pct: float = 0.0, crop_bottom_pct: float = 0.0, bg_color=(24, 32, 46), mode: str = "cover", centering=(0.5, 0.5)):
    """Create 16:10 category cover images at 600, 1000, 1400 widths."""
    os.makedirs(CATEGORIES_DIR, exist_ok=True)
    with Image.open(src_path) as raw:
        if raw.mode in ("RGBA", "LA"):
            bg = Image.new("RGBA", raw.size, (*bg_color, 255))
            bg.alpha_composite(raw.convert("RGBA"))
            im = bg.convert("RGB")
        else:
            im = raw.convert("RGB")

        if crop_top_pct > 0 or crop_bottom_pct > 0:
            w, h = im.size
            im = im.crop((0, int(h * crop_top_pct), w, int(h * (1.0 - crop_bottom_pct))))

        for w in CATEGORY_WIDTHS:
            h = int(round(w * 10 / 16))
            if mode == "cover":
                out = ImageOps.fit(im, (w, h), Image.Resampling.LANCZOS, centering=centering)
            else:
                # Pad on dark studio backdrop with subject shifted slightly up to leave calm bottom space for overlay
                trimmed = trim_uniform_border(im)
                max_w = int(w * 0.80)
                max_h = int(h * 0.74)
                contained = ImageOps.contain(trimmed, (max_w, max_h), Image.Resampling.LANCZOS)
                out = Image.new("RGB", (w, h), bg_color)
                x = (w - contained.width) // 2
                y = int((h * 0.84 - contained.height) / 2)
                out.paste(contained, (x, max(int(h * 0.05), y)))
            out.save(os.path.join(CATEGORIES_DIR, f"{slug}-{w}.webp"), "WEBP", quality=88, method=6)


def make_category_row(src_paths: list[str], slug: str, bg_color=(15, 23, 42)):
    """Compose a clean horizontal row of product/game covers on a 16:10 canvas."""
    os.makedirs(CATEGORIES_DIR, exist_ok=True)
    n = len(src_paths)
    for w in CATEGORY_WIDTHS:
        h = int(round(w * 10 / 16))
        canvas = Image.new("RGB", (w, h), bg_color)
        pad_x = int(w * 0.04)
        gap = int(w * 0.025)
        usable_w = w - 2 * pad_x - gap * (n - 1)
        slot_w = usable_w // n
        slot_h = int(h * 0.72)
        y_top = int(h * 0.08)

        for i, p in enumerate(src_paths):
            with Image.open(p) as raw:
                if raw.mode in ("RGBA", "LA"):
                    bg = Image.new("RGBA", raw.size, (*bg_color, 255))
                    bg.alpha_composite(raw.convert("RGBA"))
                    im = bg.convert("RGB")
                else:
                    im = raw.convert("RGB")
                # Trim white borders if studio product shot
                im = trim_uniform_border(im)
                contained = ImageOps.contain(im, (slot_w, slot_h), Image.Resampling.LANCZOS)
                x = pad_x + i * (slot_w + gap) + (slot_w - contained.width) // 2
                y = y_top + (slot_h - contained.height) // 2
                canvas.paste(contained, (x, y))
        canvas.save(os.path.join(CATEGORIES_DIR, f"{slug}-{w}.webp"), "WEBP", quality=88, method=6)


def main():
    # 1. Existing products -> re-normalize to 1:1 square WebP (400, 800, 1200)
    # Keep a backup of original 1200/800 before overwriting
    existing_jobs = [
        ("xg-pc-fc25/view-1", os.path.join(PRODUCTS_DIR, "xg-pc-fc25", "view-1-1200.webp"), False, (17, 24, 39)),
        ("xg-pc-fc25/view-2", os.path.join(PRODUCTS_DIR, "xg-pc-fc25", "view-2-1200.webp"), False, (17, 24, 39)),
        ("xg-pc-fc25/view-3", os.path.join(PRODUCTS_DIR, "xg-pc-fc25", "view-3-1200.webp"), False, (17, 24, 39)),
        ("xg-pc-black-myth-wukong/view-1", os.path.join(PRODUCTS_DIR, "xg-pc-black-myth-wukong", "view-1-1200.webp"), False, (17, 24, 39)),
        ("xg-pc-black-myth-wukong/view-2", os.path.join(PRODUCTS_DIR, "xg-pc-black-myth-wukong", "view-2-1200.webp"), False, (17, 24, 39)),
        ("xg-pc-black-myth-wukong/view-3", os.path.join(PRODUCTS_DIR, "xg-pc-black-myth-wukong", "view-3-1200.webp"), False, (17, 24, 39)),
        ("xg-pc-elden-ring-sote/view-1", os.path.join(PRODUCTS_DIR, "xg-pc-elden-ring-sote", "view-1-1200.webp"), False, (17, 24, 39)),
        ("xg-pc-elden-ring-sote/view-2", os.path.join(PRODUCTS_DIR, "xg-pc-elden-ring-sote", "view-2-1200.webp"), False, (17, 24, 39)),
        ("xg-pc-elden-ring-sote/view-3", os.path.join(PRODUCTS_DIR, "xg-pc-elden-ring-sote", "view-3-1200.webp"), False, (17, 24, 39)),
        ("xg-pc-bo6/view-1", os.path.join(PRODUCTS_DIR, "xg-pc-bo6", "view-1-1200.webp"), False, (17, 24, 39)),
        ("xg-pc-bo6/view-2", os.path.join(PRODUCTS_DIR, "xg-pc-bo6", "view-2-1200.webp"), False, (17, 24, 39)),
        ("xg-pc-bo6/view-3", os.path.join(PRODUCTS_DIR, "xg-pc-bo6", "view-3-1200.webp"), False, (17, 24, 39)),
        ("xg-ssd-4tb-pcie4/view-1", os.path.join(PRODUCTS_DIR, "xg-ssd-4tb-pcie4", "view-1-1200.webp"), True, (255, 255, 255)),
        ("xg-ssd-4tb-pcie4/view-2", os.path.join(PRODUCTS_DIR, "xg-ssd-4tb-pcie4", "view-2-1200.webp"), True, (255, 255, 255)),
        ("xg-gp-dualsense/glacier-1", os.path.join(PRODUCTS_DIR, "xg-gp-dualsense", "glacier-1-1200.webp"), True, (255, 255, 255)),
        ("xg-gp-dualsense/obsidian", os.path.join(PRODUCTS_DIR, "xg-gp-dualsense", "obsidian-1200.webp"), True, (255, 255, 255)),
        ("xg-gp-g29-wheel/view-1", os.path.join(PRODUCTS_DIR, "xg-gp-g29-wheel", "view-1-1200.webp"), True, (255, 255, 255)),
        ("xg-gp-g29-wheel/view-2", os.path.join(PRODUCTS_DIR, "xg-gp-g29-wheel", "view-2-1200.webp"), True, (255, 255, 255)),
    ]
    # Copy existing sources to scratch/orig first so re-runs don't degrade
    orig_dir = os.path.join(CANDIDATES, "orig_existing")
    os.makedirs(orig_dir, exist_ok=True)
    for rel, src, trim, bg in existing_jobs:
        safe = rel.replace("/", "_") + ".webp"
        cached = os.path.join(orig_dir, safe)
        if not os.path.exists(cached) and os.path.exists(src):
            Image.open(src).save(cached, "WEBP", lossless=True)
        if os.path.exists(cached):
            make_square_product(cached, os.path.normpath(os.path.join(PRODUCTS_DIR, rel)), pad_ratio=0.08, bg_color=bg, trim=trim)

    # 2. Newly sourced verified products
    new_products = [
        ("xg-ps5-spiderman2/view-1", os.path.join(CANDIDATES, "spiderman2_0.png"), False, (255, 255, 255)),
        ("xg-ps5-gt7/view-1", os.path.join(CANDIDATES, "gt7_0.png"), False, (255, 255, 255)),
        ("xg-ps5-gow-ragnarok/view-1", os.path.join(CANDIDATES, "gow_0.png"), False, (255, 255, 255)),
        ("xg-build-silverstone/view-1", os.path.join(CANDIDATES, "fara514x_0.jpg"), False, (17, 24, 39)),
        ("xg-build-nzxt-h510/view-1", os.path.join(CANDIDATES, "h510_build_p1.jpg"), True, (255, 255, 255)),
        ("xg-mon-27-165hz/view-1", os.path.join(CANDIDATES, "mon_vg27aq_0.png"), True, (255, 255, 255)),
        ("xg-mon-24-144hz/view-1", os.path.join(CANDIDATES, "msi_g24c4.webp"), True, (255, 255, 255)),
        ("xg-gpu-rtx-4060/obsidian-1", os.path.join(CANDIDATES, "rtx4060_black_0.jpg"), True, (255, 255, 255)),
        ("xg-gpu-rtx-4060/glacier-1", os.path.join(CANDIDATES, "rtx4060_white_0.jpg"), True, (255, 255, 255)),
        ("xg-gpu-rx-6600/view-1", os.path.join(CANDIDATES, "sapphire_rx6600.png"), True, (255, 255, 255)),
        ("xg-gpu-rtx-4070s/view-1", os.path.join(CANDIDATES, "msi_rtx4070s.webp"), True, (255, 255, 255)),
        ("xg-cpu-r5-5600/view-1", os.path.join(CANDIDATES, "ryzen5_5600_0.jpg"), False, (139, 58, 30)),
        ("xg-cpu-i5-13400f/view-1", os.path.join(CANDIDATES, "i5_13400f.jpg"), False, (255, 255, 255)),
        ("xg-cpu-r7-7700x/view-1", os.path.join(CANDIDATES, "ryzen7_7700x.jpg"), True, (255, 255, 255)),
        ("xg-mb-b550m/view-1", os.path.join(CANDIDATES, "mb_b550m_0.jpg"), True, (255, 255, 255)),
        ("xg-mb-b760m/view-1", os.path.join(CANDIDATES, "msi_b760m.webp"), True, (255, 255, 255)),
        ("xg-ram-16-ddr4/view-1", os.path.join(CANDIDATES, "ram_ddr4_1.webp"), True, (255, 255, 255)),
        ("xg-ram-32-ddr5/slate-1", os.path.join(CANDIDATES, "ram_ddr5_black2_1.webp"), True, (255, 255, 255)),
        ("xg-ram-32-ddr5/glacier-1", os.path.join(CANDIDATES, "ram_ddr5_white_1.webp"), True, (255, 255, 255)),
        ("xg-ssd-1tb-pcie4/view-1", os.path.join(CANDIDATES, "sn770_tpu_0.jpg"), False, (17, 24, 39)),
        ("xg-case-nzxt-h5/glacier-1", os.path.join(CANDIDATES, "h5flow_p3_p1.jpg"), True, (255, 255, 255)),
        ("xg-psu-650w/view-1", os.path.join(CANDIDATES, "psu_cx650_2_1.webp"), True, (255, 255, 255)),
        ("xg-psu-850w/view-1", os.path.join(CANDIDATES, "psu_rm850e_1.webp"), True, (255, 255, 255)),
        ("xg-km-redragon-k552/obsidian-1", os.path.join(CANDIDATES, "k552_tpu_p0.jpg"), True, (255, 255, 255)),
        ("xg-km-g305-mouse/obsidian-1", os.path.join(CANDIDATES, "g305_wht_1.png"), True, (255, 255, 255)),
        ("xg-km-g305-mouse/glacier-1", os.path.join(CANDIDATES, "g305_blk_1.png"), True, (255, 255, 255)),
        ("xg-gp-dualsense/cobalt-1", os.path.join(CANDIDATES, "dualsense_cobalt.jpg"), True, (255, 255, 255)),
        ("xg-gp-dualsense/crimson-1", os.path.join(CANDIDATES, "dualsense_crimson.jpg"), True, (255, 255, 255)),
        ("xg-cab-hdmi21-2m/view-1", os.path.join(CANDIDATES, "ugreen_hdmi.webp"), True, (255, 255, 255)),
        ("xg-acc-headset-71/view-1", os.path.join(CANDIDATES, "stinger2_tpu_0.jpg"), False, (17, 24, 39)),
    ]
    for rel, src, trim, bg in new_products:
        make_square_product(src, os.path.join(PRODUCTS_DIR, rel), pad_ratio=0.08, bg_color=bg, trim=trim)

    # Dell Latitude 5420: crop top 6% to remove small Notebookcheck corner badge
    dell_src = os.path.join(CANDIDATES, "dell_5420_0.jpg")
    with Image.open(dell_src) as im:
        w, h = im.size
        cropped_dell = im.crop((0, int(h * 0.06), w, h))
        dell_clean = os.path.join(CANDIDATES, "dell_5420_clean.jpg")
        cropped_dell.save(dell_clean, "JPEG", quality=92)
    make_square_product(dell_clean, os.path.join(PRODUCTS_DIR, "xg-refurb-dell-laptop", "view-1"), pad_ratio=0.08, bg_color=(255, 255, 255), trim=False)

    # 3. Category Covers (16:10 landscape, 600 / 1000 / 1400 px wide)
    make_category_single(os.path.join(CANDIDATES, "fara514x_0.jpg"), "gaming-computers", mode="cover", centering=(0.25, 0.5))
    make_category_single(os.path.join(CANDIDATES, "msi_rtx4070s.webp"), "graphics-cards", mode="pad", bg_color=(24, 32, 46))
    make_category_row([
        os.path.join(orig_dir, "xg-pc-black-myth-wukong_view-1.webp"),
        os.path.join(orig_dir, "xg-pc-fc25_view-1.webp"),
        os.path.join(orig_dir, "xg-pc-elden-ring-sote_view-1.webp"),
    ], "pc-games", bg_color=(15, 23, 42))
    make_category_row([
        os.path.join(CANDIDATES, "spiderman2_0.png"),
        os.path.join(CANDIDATES, "gt7_0.png"),
        os.path.join(CANDIDATES, "gow_0.png"),
    ], "playstation-games", bg_color=(15, 23, 42))
    make_category_single(dell_clean, "refurbished-computers", mode="cover", centering=(0.5, 0.45))
    make_category_single(os.path.join(CANDIDATES, "mon_vg27aq_0.png"), "monitors", mode="pad", bg_color=(24, 32, 46))
    make_category_row([
        os.path.join(CANDIDATES, "k552_tpu_p0.jpg"),
        os.path.join(CANDIDATES, "g305_wht_1.png"),
    ], "keyboards-mice", bg_color=(24, 32, 46))
    make_category_row([
        os.path.join(orig_dir, "xg-gp-g29-wheel_view-1.webp"),
        os.path.join(CANDIDATES, "dualsense_cobalt.jpg"),
    ], "gamepads-wheels", bg_color=(24, 32, 46))
    make_category_single(os.path.join(CANDIDATES, "sn770_tpu_0.jpg"), "storage", mode="cover", centering=(0.5, 0.45))
    make_category_single(os.path.join(CANDIDATES, "stinger2_tpu_0.jpg"), "accessories", mode="cover", centering=(0.5, 0.35))
    make_category_row([
        os.path.join(CANDIDATES, "ryzen7_7700x.jpg"),
        os.path.join(CANDIDATES, "i5_13400f.jpg"),
    ], "processors", bg_color=(24, 32, 46))
    make_category_single(os.path.join(CANDIDATES, "mb_b550m_0.jpg"), "motherboards", mode="pad", bg_color=(24, 32, 46))
    make_category_single(os.path.join(CANDIDATES, "ram_ddr5_black2_1.webp"), "memory", mode="pad", bg_color=(24, 32, 46))
    make_category_single(os.path.join(CANDIDATES, "h5flow_p3_p1.jpg"), "cases", mode="pad", bg_color=(24, 32, 46))
    make_category_single(os.path.join(CANDIDATES, "psu_rm850e_1.webp"), "power-supplies", mode="pad", bg_color=(24, 32, 46))
    make_category_single(os.path.join(CANDIDATES, "ugreen_hdmi.webp"), "cables-adapters", mode="pad", bg_color=(24, 32, 46))

    print("Done normalizing products and categories.")


if __name__ == "__main__":
    main()
