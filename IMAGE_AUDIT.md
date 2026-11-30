# Image Audit — Final Second Pass (Steps 4 & 5)

Second-pass visual and hash verification of all 36 products and 16 categories after replacement, 1:1 product normalization (`400x400`, `800x800`, `1200x1200` WebP), and 16:10 category cover generation (`600x375`, `1000x625`, `1400x875` WebP).

## Duplicate & Dimension Check
- Duplicate file hashes across products (`-800.webp`): **0**
- Duplicate file hashes across categories (`-1000.webp`): **0**
- Products with non-square dimensions: **0** (all verified products `800x800`)
- Categories with wrong aspect ratio: **0** (all 16 categories `1000x625`, 16:10)

## Summary by Category

| Category | Verified | Fixed | Missing |
|---|---|---|---|
| PC Games | 4 | 0 (re-normalized 1:1) | 0 |
| PlayStation Games | 3 | 3 | 0 |
| Gaming Computers | 2 | 2 | 0 |
| Refurbished Computers | 1 | 1 | 1 (`xg-refurb-stone-sff`) |
| Monitors | 2 | 2 | 0 |
| Graphics Cards | 3 | 3 (+white 4060) | 0 |
| Processors | 3 | 3 | 0 |
| Motherboards | 2 | 2 | 0 |
| Memory (RAM) | 2 | 2 (+white DDR5) | 0 |
| Storage | 2 | 1 | 0 |
| Cases | 1 | 1 (`glacier`) | 0 (1 variant: `obsidian`) |
| Power Supplies | 2 | 2 | 0 |
| Keyboards & Mice | 2 | 2 (+white G305) | 0 (1 variant: `k552 glacier`) |
| Gamepads & Racing Wheels | 2 | 2 (`cobalt`, `crimson`) | 0 |
| Cables & Adapters | 1 | 1 | 1 (`xg-cab-dp14-2m`) |
| Accessories | 1 | 1 | 1 (`xg-acc-deskmat-xl`) |
| **Total Products** | **33** | **28** | **3 (+2 colour variants)** |
| **Total Categories** | **16** | **16** | **0** |

## Products Final Audit

| Product ID | Expected | What Image Actually Shows | Status |
|---|---|---|---|
| `xg-pc-fc25` | EA Sports FC 25 (PC) | Official EA Sports FC 25 Steam header art (1:1 padded) | correct |
| `xg-pc-black-myth-wukong` | Black Myth: Wukong (PC) | Official Black Myth: Wukong Steam header art (1:1 padded) | correct |
| `xg-pc-elden-ring-sote` | Elden Ring: Shadow of the Erdtree (PC) | Official Elden Ring: Shadow of the Erdtree Steam header art (1:1 padded) | correct |
| `xg-pc-bo6` | Call of Duty: Black Ops 6 (PC) | Official Call of Duty: Black Ops 6 Steam header art (1:1 padded) | correct |
| `xg-ps5-spiderman2` | Marvel's Spider-Man 2 (PS5 Disc) | Official PlayStation Marvel's Spider-Man 2 cover art | correct |
| `xg-ps5-gt7` | Gran Turismo 7 (PS5 / PS4) | Official PlayStation Gran Turismo 7 key art | correct |
| `xg-ps5-gow-ragnarok` | God of War Ragnarök (PS5 Disc) | Official PlayStation Store God of War key art | correct |
| `xg-build-silverstone` | Silverstone FARA 514X RTX 4060 Gaming Rig | SilverStone FARA 514X mesh gaming PC with RTX GPU and ARGB fans | correct |
| `xg-build-nzxt-h510` | NZXT H510 Creator & Rendering Workstation | Built workstation inside NZXT H510 matte black chassis with GeForce GPU | correct |
| `xg-refurb-stone-sff` | Stone Ex-UK Small Form Factor Desktop (300W PSU) | Neutral `Photo coming soon` placeholder | missing |
| `xg-refurb-dell-laptop` | Dell Latitude Ex-UK Laptop (16GB / 512GB SSD) | Dell Latitude 5420 silver business laptop | correct |
| `xg-mon-27-165hz` | ASUS TUF 27" IPS 165Hz 1ms Gaming Monitor (QHD) | ASUS TUF Gaming VG27AQ 27" IPS monitor | correct |
| `xg-mon-24-144hz` | MSI Optix 24" Curved 144Hz Esports Monitor | MSI Optix G24C4 24" curved gaming monitor | correct |
| `xg-gpu-rtx-4060` | ASUS Dual GeForce RTX 4060 8GB GDDR6 OC (Black & White) | ASUS Dual RTX 4060 OC Black (`obsidian-1`) & White (`glacier-1`) | correct |
| `xg-gpu-rx-6600` | Sapphire Pulse AMD Radeon RX 6600 8GB GDDR6 | Sapphire Pulse Radeon RX 6600 dual-fan GPU | correct |
| `xg-gpu-rtx-4070s` | MSI Ventus 2X GeForce RTX 4070 Super 12GB | MSI GeForce RTX 4070 SUPER 12G VENTUS 2X OC GPU and box | correct |
| `xg-cpu-r5-5600` | AMD Ryzen 5 5600 (6-Core / 12-Thread AM4) | AMD Ryzen 5 5600 AM4 processor | correct |
| `xg-cpu-i5-13400f` | Intel Core i5-13400F (10-Core LGA 1700) | Intel Core i5-13400F LGA 1700 retail box | correct |
| `xg-cpu-r7-7700x` | AMD Ryzen 7 7700X (8-Core AM5) | AMD Ryzen 7 7700X AM5 retail box | correct |
| `xg-mb-b550m` | ASUS Prime B550M-A WiFi II (AM4 Micro-ATX) | ASUS Prime B550M-A WiFi II motherboard | correct |
| `xg-mb-b760m` | MSI PRO B760M-P DDR5 (LGA 1700 Micro-ATX) | MSI PRO B760M-P DDR5 motherboard and box | correct |
| `xg-ram-16-ddr4` | Corsair Vengeance LPX 16GB (2x8GB) DDR4 3200MHz | Corsair Vengeance LPX 2x8GB DDR4 black kit | correct |
| `xg-ram-32-ddr5` | Corsair Vengeance 32GB (2x16GB) DDR5 5600MHz (Black & White) | Corsair Vengeance DDR5 2x16GB Black (`slate-1`) & White (`glacier-1`) | correct |
| `xg-ssd-4tb-pcie4` | Samsung 990 PRO 4TB PCIe 4.0 NVMe M.2 SSD | Samsung 990 PRO 4TB NVMe M.2 SSD in tray (1:1 padded) | correct |
| `xg-ssd-1tb-pcie4` | WD Black SN770 1TB PCIe 4.0 NVMe M.2 SSD | WD Black SN770 1TB NVMe M.2 SSD and box | correct |
| `xg-case-nzxt-h5` | NZXT H5 Flow Compact Mid-Tower ATX Case | NZXT H5 Flow White (`glacier-1`); `obsidian` placeholder | partial (1 variant missing) |
| `xg-psu-650w` | Corsair CX650 650W 80+ Bronze Power Supply | Corsair CX650 650W ATX PSU | correct |
| `xg-psu-850w` | Corsair RM850e 850W 80+ Gold Fully Modular PSU | Corsair RM850e 850W 80+ Gold PSU | correct |
| `xg-km-redragon-k552` | Redragon K552 RGB Mechanical Keyboard | Redragon K552 Kumara Black (`obsidian-1`); `glacier` placeholder | partial (1 variant missing) |
| `xg-km-g305-mouse` | Logitech G305 Lightspeed Wireless Mouse (Black & White) | Logitech G305 Lightspeed Black (`obsidian-1`) & White (`glacier-1`) | correct |
| `xg-gp-dualsense` | Sony DualSense Wireless Controller (4 colours) | Glacier White, Midnight Black, Cobalt Blue, Volcanic Red | correct |
| `xg-gp-g29-wheel` | Logitech G29 Driving Force Racing Wheel & Pedals | Logitech G29 PlayStation racing wheel (1:1 padded) | correct |
| `xg-cab-hdmi21-2m` | UGREEN Braided Ultra High Speed HDMI 2.1 Cable (2m) | UGREEN 8K braided HDMI 2.1 cable | correct |
| `xg-cab-dp14-2m` | UGREEN DisplayPort 1.4 Gold-Plated Cable (2m, 165Hz+) | Neutral `Photo coming soon` placeholder | missing |
| `xg-acc-headset-71` | HyperX Cloud Stinger 2 Gaming Headset | HyperX Cloud Stinger 2 black gaming headset | correct |
| `xg-acc-deskmat-xl` | Extended Speed-Cloth Gaming Desk Mat (900x400mm) | Neutral `Photo coming soon` placeholder | missing |

## Categories Final Audit

| Category Slug | Expected | What Image Actually Shows | Status |
|---|---|---|---|
| `gaming-computers` | Custom gaming desktop tower | SilverStone FARA 514X RTX gaming PC (16:10) | correct |
| `graphics-cards` | NVIDIA RTX / AMD Radeon GPUs | MSI GeForce RTX 4070 SUPER VENTUS 2X OC + box (16:10) | correct |
| `pc-games` | Latest PC game releases | Row of Black Myth: Wukong, EA FC 25, Elden Ring SotE covers (16:10) | correct |
| `playstation-games` | PlayStation 5 & 4 game discs | Row of Spider-Man 2, Gran Turismo 7, God of War covers (16:10) | correct |
| `refurbished-computers` | Ex-UK refurbished laptops & desktops | Dell Latitude 5420 silver business laptop (16:10) | correct |
| `monitors` | High refresh rate gaming monitors | ASUS TUF Gaming VG27AQ 27" IPS monitor (16:10) | correct |
| `keyboards-mice` | Mechanical keyboards & wireless mice | Redragon K552 keyboard + Logitech G305 mouse (16:10) | correct |
| `gamepads-wheels` | Wireless controllers & racing wheels | Logitech G29 wheel + Sony DualSense Cobalt Blue (16:10) | correct |
| `storage` | PCIe 4.0 NVMe M.2 SSDs | WD Black SN770 1TB NVMe M.2 SSD + box (16:10) | correct |
| `accessories` | Gaming headsets & desk mats | HyperX Cloud Stinger 2 gaming headset (16:10) | correct |
| `processors` | AMD Ryzen & Intel Core CPUs | AMD Ryzen 7 7700X + Intel Core i5-13400F boxes (16:10) | correct |
| `motherboards` | AM4 & LGA 1700 motherboards | ASUS Prime B550M-A WiFi II motherboard (16:10) | correct |
| `memory` | DDR4 & DDR5 RAM kits | Corsair Vengeance 32GB DDR5 black kit (16:10) | correct |
| `cases` | Mid-tower ATX cases | NZXT H5 Flow White mid-tower ATX case (16:10) | correct |
| `power-supplies` | 80+ Bronze & Gold PSUs | Corsair RM850e 850W 80+ Gold PSU (16:10) | correct |
| `cables-adapters` | HDMI 2.1 & DisplayPort 1.4 cables | UGREEN braided 8K HDMI 2.1 cable (16:10) | correct |
