<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/catalog-helpers.php';
require_once __DIR__ . '/includes/builder-presets.php';

$pageTitle = 'PC Builder | XGAMERtechnologies Nairobi';
$pageDescription = 'Build a custom PC step by step in plain language. Compatible parts, Ksh pricing, free Nairobi assembly, and WhatsApp quote.';
$activePage = 'pc-builder';
$extraScripts = ['assets/js/pc-builder.js'];

/**
 * Parse an integer millimeter or wattage value from a spec string (e.g. "227 mm" -> 227).
 */
function parse_spec_int(string $value): int
{
    if (preg_match('/(\d+)/', $value, $matches) === 1) {
        return (int) $matches[1];
    }
    return 0;
}

/**
 * Resolve responsive image URLs for a product or variant slug.
 *
 * @return array{src: string, srcset: string, width: int, height: int}
 */
function resolve_builder_image(string $slug, int $width = 800, int $height = 800): array
{
    $trimmed = trim($slug);
    if ($trimmed === '') {
        return ['src' => '', 'srcset' => '', 'width' => $width, 'height' => $height];
    }
    if (str_starts_with($trimmed, 'assets/img/categories/')) {
        $safe = preg_replace('/[^a-z0-9\-\/]/', '', $trimmed) ?? '';
        return [
            'src' => $safe . '-1000.webp',
            'srcset' => $safe . '-600.webp 600w, ' . $safe . '-1000.webp 1000w, ' . $safe . '-1400.webp 1400w',
            'width' => $width,
            'height' => $height,
        ];
    }
    if (str_starts_with($trimmed, 'assets/')) {
        $safe = preg_replace('/[^a-z0-9\-\/]/', '', $trimmed) ?? '';
        return [
            'src' => $safe . '-400.webp',
            'srcset' => $safe . '-400.webp 400w, ' . $safe . '-800.webp 800w',
            'width' => $width,
            'height' => $height,
        ];
    }
    return ['src' => '', 'srcset' => '', 'width' => $width, 'height' => $height];
}

/**
 * Derive normalized compatibility and power metadata from a PRODUCTS item.
 *
 * @param array<string, mixed> $product
 * @return array<string, mixed>
 */
function extract_builder_meta(array $product): array
{
    $cat = (string) ($product['category'] ?? '');
    $niche = $product['niche'] ?? [];
    $specs = $product['specs'] ?? [];
    $meta = [];

    if ($cat === 'cases') {
        $ffRaw = (string) ($specs['Chassis']['Form Factor'] ?? $niche['form_factor'] ?? 'ATX');
        $supported = [];
        $ffTokens = array_map('trim', explode('/', $ffRaw));
        foreach (['ATX', 'Micro-ATX', 'Mini-ITX'] as $ff) {
            foreach ($ffTokens as $tok) {
                if (strcasecmp($tok, $ff) === 0) {
                    $supported[] = $ff;
                    break;
                }
            }
        }
        if ($supported === []) {
            $supported = ['ATX', 'Micro-ATX', 'Mini-ITX'];
        }
        $meta['supported_form_factors'] = $supported;
        $meta['max_gpu_mm'] = parse_spec_int((string) ($specs['Chassis']['Max GPU Length'] ?? '340'));
        $meta['max_cooler_mm'] = parse_spec_int((string) ($specs['Chassis']['Max Cooler Height'] ?? '160'));
    } elseif ($cat === 'processors') {
        $meta['socket'] = (string) ($niche['socket'] ?? '');
        $meta['igpu'] = (($niche['igpu'] ?? 'No') === 'Yes');
        $tdp = parse_spec_int((string) ($specs['Power']['TDP'] ?? ''));
        if ($tdp === 0) {
            $tdp = match ($product['id']) {
                'xg-cpu-r7-7700x' => 105,
                'xg-cpu-i5-13400f' => 65,
                default => 65,
            };
        }
        $meta['tdp'] = $tdp;
    } elseif ($cat === 'motherboards') {
        $meta['socket'] = (string) ($niche['socket'] ?? '');
        $meta['form_factor'] = (string) ($niche['form_factor'] ?? 'ATX');
        $meta['memory_type'] = (string) ($niche['memory_type'] ?? 'DDR4');
    } elseif ($cat === 'graphics-cards') {
        $meta['length_mm'] = parse_spec_int((string) ($niche['length'] ?? $specs['Dimensions']['Length'] ?? '220'));
        $tdp = parse_spec_int((string) ($specs['Power']['TDP'] ?? ''));
        if ($tdp === 0) {
            $tdp = match ($product['id']) {
                'xg-gpu-rtx-4070s' => 220,
                'xg-gpu-rx-6600' => 132,
                default => 115,
            };
        }
        $meta['tdp'] = $tdp;
        $recPsu = parse_spec_int((string) ($specs['Power']['Recommended PSU'] ?? ''));
        $meta['rec_psu_w'] = $recPsu > 0 ? $recPsu : ($tdp >= 200 ? 650 : 500);
    } elseif ($cat === 'memory') {
        $meta['memory_type'] = (string) ($niche['memory_type'] ?? 'DDR4');
    } elseif ($cat === 'power-supplies') {
        $meta['wattage'] = parse_spec_int((string) ($niche['wattage'] ?? '650'));
    } elseif ($cat === 'cooling') {
        $meta['cooler_type'] = (string) ($niche['cooler_type'] ?? 'Air Tower');
        $meta['height_mm'] = parse_spec_int((string) ($specs['Cooling']['Height'] ?? $niche['height'] ?? '155'));
    }

    return $meta;
}

/**
 * Plain-language summary and beginner-friendly spec labels for builder parts.
 *
 * @return array{good_for: string, plain_specs: array<int, array{label: string, value: string}>}
 */
function build_beginner_copy(array $product): array
{
    $id = (string) ($product['id'] ?? '');
    $niche = $product['niche'] ?? [];
    $specs = $product['specs'] ?? [];

    $goodForMap = [
        'xg-cpu-r5-5600' => 'Great for study, everyday work, and smooth 1080p gaming.',
        'xg-cpu-i5-13400f' => 'Fast 10-core processor for multitasking, office work, and gaming.',
        'xg-cpu-r7-7700x' => 'Top speed for heavy video editing, 3D design, and demanding games.',
        'xg-gpu-rx-6600' => 'Best-value graphics for smooth 1080p games and everyday video.',
        'xg-gpu-rtx-4060' => 'Great for modern games at high settings and fast video exports.',
        'xg-gpu-rtx-4070s' => 'Built for 1440p/4K gaming and heavy 3D rendering.',
        'xg-ram-16-ddr4' => 'Plenty of desk space for study, lots of browser tabs, and gaming.',
        'xg-ram-32-ddr5' => 'Extra-fast, roomy memory for video editing, 3D work, and heavy multitasking.',
        'xg-ssd-1tb-pcie4' => 'Fast startup and enough space for Windows, apps, photos, and ~15 games.',
        'xg-ssd-4tb-pcie4' => 'Huge, ultra-fast drive for large video projects and big game libraries.',
        'xg-case-compact-matx' => 'Compact, tidy size with a mesh front to keep parts cool.',
        'xg-case-nzxt-h5' => 'Roomy mid-size case with great airflow and a clear glass side.',
        'xg-psu-450w' => 'Reliable everyday power for starter and mid-range builds.',
        'xg-psu-650w' => 'Steady power with extra room for gaming graphics cards.',
        'xg-psu-850w' => 'High-capacity gold-rated power for top-tier graphics and quiet running.',
        'xg-mb-b550m' => 'Compact board with built-in Wi-Fi for AMD Ryzen 5000 processors.',
        'xg-mb-b760m' => 'Modern board with fast DDR5 memory support for Intel processors.',
        'xg-mb-b650-atx' => 'Full-size board with Wi-Fi and fast DDR5 support for Ryzen 7000.',
        'xg-cool-ak400' => 'Quiet air cooler that keeps everyday and gaming processors cool.',
        'xg-cool-h100-aio' => 'Liquid cooler for heavy video editing and high-speed processors.',
    ];

    $labelMap = [
        'Socket' => 'Socket (connector shape)',
        'Cores' => 'Cores (workers inside)',
        'Base Clock' => 'Base speed (everyday pace)',
        'TDP' => 'Power and heat used',
        'Integrated Graphics' => 'Built-in display output',
        'VRAM' => 'VRAM (memory for graphics)',
        'Interface' => 'Slot connection',
        'Length' => 'Card length (must fit case)',
        'Recommended PSU' => 'Suggested power supply',
        'Capacity' => 'Capacity (how much it holds)',
        'Memory Type' => 'Memory generation',
        'Speed' => 'Data speed',
        'Kit Size' => 'Sticks included',
        'Storage Type' => 'Drive type',
        'Form Factor' => 'Size standard',
        'Max GPU Length' => 'Max graphics card length',
        'Max Cooler Height' => 'Max cooler height',
        'Side Panel' => 'Side window',
        'Wattage' => 'Wattage (total power)',
        'Efficiency' => 'Energy efficiency rating',
        'Modular' => 'Detachable cables',
        'Cooler Type' => 'Cooling style',
        'Height' => 'Cooler height',
        'Socket Support' => 'Fits processors',
        'Chipset' => 'Board series',
    ];

    $plainSpecs = [];
    foreach ($specs as $secRows) {
        if (!is_array($secRows)) {
            continue;
        }
        foreach ($secRows as $k => $v) {
            if (!is_string($v) || $v === '') {
                continue;
            }
            $plainLabel = $labelMap[(string) $k] ?? (string) $k;
            $plainSpecs[] = ['label' => $plainLabel, 'value' => $v];
        }
    }

    $goodFor = $goodForMap[$id] ?? (string) ($product['summary'] ?? 'Compatible part selected for your build.');
    if ($plainSpecs === [] && is_array($niche)) {
        foreach ($niche as $k => $v) {
            if (is_string($v) && $v !== '') {
                $prettyKey = ucwords(str_replace('_', ' ', (string) $k));
                $plainSpecs[] = ['label' => $labelMap[$prettyKey] ?? $prettyKey, 'value' => $v];
            }
        }
    }

    return [
        'good_for' => $goodFor,
        'plain_specs' => array_slice($plainSpecs, 0, 6),
    ];
}

// Collect all categories used in visible wizard steps + auto-picked compatibility steps
$builderCategorySlugs = [];
foreach (array_merge(BUILDER_STEPS, BUILDER_AUTO_STEPS) as $step) {
    if (!empty($step['category'])) {
        $builderCategorySlugs[] = $step['category'];
    }
}
$builderCategorySlugs = array_values(array_unique($builderCategorySlugs));

$builderProducts = [];
foreach (PRODUCTS as $product) {
    if (!in_array($product['category'], $builderCategorySlugs, true)) {
        continue;
    }

    $baseImage = resolve_builder_image((string) ($product['image'] ?? ''));
    $variantsData = [];
    $colors = $product['colors'] ?? [];
    $galleryByColor = [];
    foreach (($product['gallery'] ?? []) as $gItem) {
        $gSlug = (string) ($gItem['slug'] ?? '');
        foreach (array_keys(COLOR_PALETTE) as $colKey) {
            if (str_contains($gSlug, '/' . $colKey)) {
                $galleryByColor[$colKey] = [
                    'slug' => $gSlug,
                    'alt' => (string) ($gItem['alt'] ?? $product['alt']),
                ];
            }
        }
    }

    if (!empty($product['variants']) && is_array($product['variants'])) {
        foreach ($product['variants'] as $colKey => $vData) {
            if (!isset(COLOR_PALETTE[$colKey])) {
                continue;
            }
            $vImg = resolve_builder_image((string) ($vData['image'] ?? ''));
            $variantsData[$colKey] = [
                'label' => COLOR_PALETTE[$colKey]['label'],
                'hex' => COLOR_PALETTE[$colKey]['hex'],
                'price' => (int) ($vData['price'] ?? $product['price']),
                'stock' => (string) ($vData['stock'] ?? $product['stock']),
                'alt' => (string) ($vData['alt'] ?? $product['alt']),
                'src' => $vImg['src'],
                'srcset' => $vImg['srcset'],
            ];
        }
    } elseif (count($colors) > 1) {
        foreach ($colors as $colKey) {
            if (!isset(COLOR_PALETTE[$colKey])) {
                continue;
            }
            $gMatch = $galleryByColor[$colKey] ?? null;
            $vImg = $gMatch ? resolve_builder_image($gMatch['slug']) : $baseImage;
            $variantsData[$colKey] = [
                'label' => COLOR_PALETTE[$colKey]['label'],
                'hex' => COLOR_PALETTE[$colKey]['hex'],
                'price' => (int) $product['price'],
                'stock' => (string) $product['stock'],
                'alt' => $gMatch ? $gMatch['alt'] : $product['alt'],
                'src' => $vImg['src'],
                'srcset' => $vImg['srcset'],
            ];
        }
    }

    $beginnerCopy = build_beginner_copy($product);

    $builderProducts[$product['id']] = [
        'id' => $product['id'],
        'name' => $product['name'],
        'category' => $product['category'],
        'category_label' => PRODUCT_CATEGORIES[$product['category']] ?? $product['category'],
        'brand' => (string) ($product['brand'] ?? ''),
        'price' => (int) $product['price'],
        'availability' => (string) ($product['availability'] ?? 'in-stock'),
        'stock' => (string) ($product['stock'] ?? 'In Stock'),
        'featured' => !empty($product['featured']),
        'good_for' => $beginnerCopy['good_for'],
        'plain_specs' => $beginnerCopy['plain_specs'],
        'image_src' => $baseImage['src'],
        'image_srcset' => $baseImage['srcset'],
        'alt' => (string) ($product['alt'] ?? $product['name']),
        'colors' => $colors,
        'variants' => $variantsData,
        'meta' => extract_builder_meta($product),
        'url' => 'product.php?id=' . rawurlencode($product['id']),
    ];
}

// Strictly validate ?build= share URL against whitelisted product IDs and step categories
$initialBuild = [
    'cpu' => null,
    'motherboard' => null,
    'gpu' => null,
    'ram' => null,
    'storage' => null,
    'case' => null,
    'psu' => null,
    'cooling' => null,
];
$initialColors = [];
$shareNotice = '';

$allSlotDefs = array_merge(BUILDER_STEPS, BUILDER_AUTO_STEPS);
$rawBuild = filter_input(INPUT_GET, 'build', FILTER_UNSAFE_RAW);
if (is_string($rawBuild) && $rawBuild !== '') {
    $tokens = array_slice(explode(',', $rawBuild), 0, 20);
    $loadedCount = 0;
    foreach ($tokens as $token) {
        $parts = explode('.', trim($token), 2);
        $pid = $parts[0] ?? '';
        $col = $parts[1] ?? '';
        if (!isset($builderProducts[$pid])) {
            continue;
        }
        $prod = $builderProducts[$pid];
        $assigned = false;
        foreach ($allSlotDefs as $step) {
            $sKey = $step['key'];
            if (!empty($step['category']) && $step['category'] === $prod['category'] && array_key_exists($sKey, $initialBuild) && $initialBuild[$sKey] === null) {
                $initialBuild[$sKey] = $pid;
                $assigned = true;
                break;
            }
        }
        if ($assigned) {
            $loadedCount++;
            if ($col !== '' && isset($prod['variants'][$col])) {
                $initialColors[$pid] = $col;
            }
        }
    }
    if ($loadedCount > 0) {
        $shareNotice = 'Loaded ' . $loadedCount . ' shared part' . ($loadedCount === 1 ? '' : 's') . ' from link.';
    }
}

// Compute preset totals for display
$presetsPayload = [];
foreach (BUILDER_PRESETS as $preset) {
    $presetTotal = 0;
    $validParts = [];
    foreach ($preset['parts'] as $sKey => $val) {
        if (is_string($val) && isset($builderProducts[$val])) {
            $validParts[$sKey] = $val;
            $presetTotal += $builderProducts[$val]['price'];
        }
    }
    $presetsPayload[] = [
        'id' => $preset['id'],
        'name' => $preset['name'],
        'subtitle' => $preset['subtitle'],
        'goals' => $preset['goals'],
        'budgets' => $preset['budgets'],
        'parts' => $validParts,
        'total' => $presetTotal,
    ];
}

$builderConfig = [
    'whatsapp' => SITE_INFO['whatsapp_digits'],
    'steps' => BUILDER_STEPS,
    'autoSteps' => BUILDER_AUTO_STEPS,
    'goals' => BUILDER_GOALS,
    'budgets' => BUILDER_BUDGETS,
    'products' => $builderProducts,
    'presets' => $presetsPayload,
    'initialBuild' => $initialBuild,
    'initialColors' => $initialColors,
    'hasShareParam' => is_string($rawBuild) && $rawBuild !== '',
    'shareNotice' => $shareNotice,
];

require __DIR__ . '/includes/header.php';
?>

<div class="builder-shell">
    <div class="builder-container">
        <!-- Print-only header -->
        <div class="print-quote-header">
            <h1>XGAMERtechnologies — Custom PC Build Quote</h1>
            <p>Nairobi, Kenya · WhatsApp +254 786 178 372 · Free Nairobi assembly</p>
            <p id="printQuoteDate"></p>
        </div>

        <!-- Slim top bar: step indicator + running total + collapsible build summary -->
        <header class="wizard-topbar" aria-label="Build progress">
            <div class="wizard-topbar-row">
                <div class="wizard-step-meta">
                    <span id="wizardStepIndicator" class="wizard-step-indicator">Step 1 of 8</span>
                    <span id="wizardTotalTop" class="wizard-total-pill mono-nums">Total: Ksh 0</span>
                </div>
                <button type="button"
                        id="wizardSummaryToggle"
                        class="wizard-summary-toggle"
                        aria-expanded="false"
                        aria-controls="wizardSummaryDrawer">
                    Your build so far (<span id="wizardSummaryCount">0</span>)
                </button>
            </div>
            <progress id="wizardProgressBar" class="wizard-progress" max="8" value="1" aria-hidden="true"></progress>

            <div id="wizardSummaryDrawer" class="wizard-summary-drawer" hidden>
                <ul id="wizardSummaryList" class="wizard-summary-list"></ul>
            </div>
        </header>

        <?php if ($shareNotice !== ''): ?>
            <div id="wizardShareBanner" class="wizard-notice-banner" role="status">
                <?= e($shareNotice) ?>
            </div>
        <?php endif; ?>

        <div id="wizardCompatBanner" class="wizard-notice-banner" role="status" hidden></div>

        <!-- Main single-column wizard stage -->
        <main id="builderWizardStage" class="wizard-stage" aria-live="polite">
            <noscript>
                <div class="wizard-card">
                    <h1>PC Builder requires JavaScript</h1>
                    <p>Please enable JavaScript to use the step-by-step PC builder, or message us directly on WhatsApp at +254 786 178 372.</p>
                </div>
            </noscript>
        </main>

        <!-- Bottom wizard navigation (shown on steps 2-7) -->
        <nav id="wizardFooterNav" class="wizard-footer-nav" aria-label="Step navigation" hidden>
            <button type="button" id="wizardBackBtn" class="builder-btn-outline wizard-nav-btn">
                Back
            </button>
            <button type="button" id="wizardSkipBtn" class="wizard-skip-link">
                Skip, use our recommendation
            </button>
            <button type="button" id="wizardNextBtn" class="builder-btn-primary wizard-nav-btn">
                Next
            </button>
        </nav>

        <div id="builderLiveAnnouncer" class="visually-hidden" aria-live="polite" aria-atomic="true"></div>
    </div>
</div>

<script id="pcBuilderConfig" type="application/json"><?= json_encode($builderConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
