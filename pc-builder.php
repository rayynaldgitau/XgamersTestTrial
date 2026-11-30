<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/catalog-helpers.php';
require_once __DIR__ . '/includes/builder-presets.php';

$pageTitle = 'PC Builder | XGAMERtechnologies Nairobi';
$pageDescription = 'Configure your custom gaming or workstation PC online with live compatibility checks, power estimates, Ksh pricing, and WhatsApp quote export.';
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

// Build indexed catalog of whitelisted products for PC Builder
$productIndex = [];
foreach (PRODUCTS as $product) {
    $productIndex[$product['id']] = $product;
}

$builderCategorySlugs = [];
foreach (BUILDER_STEPS as $step) {
    if (!empty($step['category'])) {
        $builderCategorySlugs[] = $step['category'];
    }
    if (!empty($step['categories']) && is_array($step['categories'])) {
        foreach ($step['categories'] as $cSlug) {
            $builderCategorySlugs[] = $cSlug;
        }
    }
}
$builderCategorySlugs = array_values(array_unique($builderCategorySlugs));

$builderProducts = [];
$stepNicheFilters = [];
foreach (BUILDER_STEPS as $step) {
    $sKey = $step['key'];
    if (!empty($step['category'])) {
        $stepNicheFilters[$sKey] = get_category_niche_options(PRODUCTS, $step['category']);
    } else {
        $stepNicheFilters[$sKey] = [];
    }
}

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

    $specPills = [];
    foreach (($product['niche'] ?? []) as $nVal) {
        if (is_string($nVal) && $nVal !== '') {
            $specPills[] = $nVal;
        }
    }
    if ($specPills === [] && !empty($product['size'])) {
        $specPills[] = (string) $product['size'];
    }

    $builderProducts[$product['id']] = [
        'id' => $product['id'],
        'name' => $product['name'],
        'category' => $product['category'],
        'category_label' => PRODUCT_CATEGORIES[$product['category']] ?? $product['category'],
        'brand' => (string) ($product['brand'] ?? ''),
        'price' => (int) $product['price'],
        'availability' => (string) ($product['availability'] ?? 'in-stock'),
        'stock' => (string) ($product['stock'] ?? 'In Stock'),
        'rating' => (float) ($product['rating'] ?? 4.5),
        'sales_count' => (int) ($product['sales_count'] ?? 0),
        'created_at' => (string) ($product['created_at'] ?? ''),
        'featured' => !empty($product['featured']),
        'niche' => $product['niche'] ?? [],
        'specs_pills' => array_slice($specPills, 0, 4),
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
    'case' => null,
    'cpu' => null,
    'motherboard' => null,
    'gpu' => null,
    'ram' => null,
    'storage' => null,
    'psu' => null,
    'cooling' => null,
    'extras' => [],
];
$initialColors = [];
$shareNotice = '';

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
        foreach (BUILDER_STEPS as $step) {
            $sKey = $step['key'];
            if ($sKey === 'extras') {
                if (in_array($prod['category'], $step['categories'], true)) {
                    if (!in_array($pid, $initialBuild['extras'], true)) {
                        $initialBuild['extras'][] = $pid;
                        $assigned = true;
                    }
                }
            } elseif (($step['category'] ?? '') === $prod['category'] && $initialBuild[$sKey] === null) {
                $initialBuild[$sKey] = $pid;
                $assigned = true;
            }
            if ($assigned) {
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
        $shareNotice = 'Loaded ' . $loadedCount . ' shared component' . ($loadedCount === 1 ? '' : 's') . ' from link.';
    }
}

// Compute preset totals for display
$presetsPayload = [];
foreach (BUILDER_PRESETS as $preset) {
    $presetTotal = 0;
    $validParts = [];
    foreach ($preset['parts'] as $sKey => $val) {
        if ($sKey === 'extras' && is_array($val)) {
            $validExtras = [];
            foreach ($val as $exId) {
                if (isset($builderProducts[$exId])) {
                    $validExtras[] = $exId;
                    $presetTotal += $builderProducts[$exId]['price'];
                }
            }
            if ($validExtras !== []) {
                $validParts['extras'] = $validExtras;
            }
        } elseif (is_string($val) && isset($builderProducts[$val])) {
            $validParts[$sKey] = $val;
            $presetTotal += $builderProducts[$val]['price'];
        }
    }
    $presetsPayload[] = [
        'id' => $preset['id'],
        'name' => $preset['name'],
        'subtitle' => $preset['subtitle'],
        'image' => $preset['image'],
        'alt' => $preset['alt'],
        'parts' => $validParts,
        'total' => $presetTotal,
    ];
}

$builderConfig = [
    'whatsapp' => SITE_INFO['whatsapp_digits'],
    'assemblyFee' => 0,
    'steps' => BUILDER_STEPS,
    'sortOptions' => SHOP_SORT_OPTIONS,
    'nicheFilters' => $stepNicheFilters,
    'products' => $builderProducts,
    'presets' => $presetsPayload,
    'initialBuild' => $initialBuild,
    'initialColors' => $initialColors,
    'hasShareParam' => is_string($rawBuild) && $rawBuild !== '',
];

require __DIR__ . '/includes/header.php';
?>

<section class="py-4 bg-white border-bottom builder-page-header">
    <div class="container">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
            <div>
                <h1 class="h2 fw-bold mb-1">Custom PC Builder</h1>
                <p class="text-secondary mb-0">Pick compatible components step by step, check power headroom, and export your Ksh quote.</p>
            </div>
            <?php if ($shareNotice !== ''): ?>
                <div id="builderShareNotice" class="badge rounded-pill badge-tag-new px-3 py-2 align-self-start align-self-md-center" role="status">
                    <?= e($shareNotice) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Quick-Start Presets -->
<section class="py-4 section-band-b builder-presets-section" aria-labelledby="presets-heading">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h2 id="presets-heading" class="h5 fw-bold mb-0">Quick-start presets</h2>
            <span class="small text-secondary">Load a curated base, then swap any part</span>
        </div>
        <div class="builder-presets-grid">
            <?php foreach ($presetsPayload as $preset): ?>
                <button type="button"
                        class="builder-preset-card text-start"
                        data-preset-id="<?= e($preset['id']) ?>">
                    <div class="builder-preset-thumb">
                        <?= render_image(
                            $preset['image'],
                            $preset['alt'],
                            'builder-preset-img',
                            false,
                            '(max-width: 767px) 50vw, 20vw',
                            400,
                            400
                        ) ?>
                    </div>
                    <div class="builder-preset-body">
                        <span class="builder-preset-title"><?= e($preset['name']) ?></span>
                        <span class="builder-preset-sub"><?= e($preset['subtitle']) ?></span>
                        <span class="builder-preset-price"><?= e(format_ksh($preset['total'])) ?></span>
                    </div>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Step Progress Tracker -->
<nav class="builder-steps-nav bg-white border-top border-bottom" aria-label="PC Builder steps">
    <div class="container">
        <ol id="builderStepTracker" class="builder-step-list list-unstyled mb-0">
            <?php foreach (BUILDER_STEPS as $idx => $step): ?>
                <li class="builder-step-item">
                    <button type="button"
                            class="builder-step-btn<?= $idx === 0 ? ' is-active' : '' ?>"
                            data-step-key="<?= e($step['key']) ?>"
                            <?= $idx === 0 ? 'aria-current="step"' : '' ?>>
                        <span class="builder-step-num" aria-hidden="true"><?= $idx + 1 ?></span>
                        <span class="builder-step-check" aria-hidden="true" hidden>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                        </span>
                        <span class="builder-step-text">
                            <span class="builder-step-label"><?= e($step['label']) ?></span>
                            <?php if (!empty($step['optional'])): ?>
                                <span class="builder-step-opt">Optional</span>
                            <?php endif; ?>
                        </span>
                    </button>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</nav>

<!-- Main Two-Column Workspace -->
<section class="py-4 section-band-a builder-workspace">
    <div class="container">
        <!-- Print-only Quote Header -->
        <div class="print-quote-header">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                <div>
                    <h2 class="h4 fw-bold mb-1"><?= e(SITE_INFO['name']) ?> — Custom PC Quote</h2>
                    <p class="small mb-0"><?= e(SITE_INFO['address']) ?></p>
                    <p class="small mb-0">Tel / WhatsApp: <?= e(SITE_INFO['phone_primary']) ?> | <?= e(SITE_INFO['hours']) ?></p>
                </div>
                <div class="text-end small">
                    <p class="mb-0 fw-semibold">Date: <span id="printQuoteDate"><?= e(date('Y-m-d')) ?></span></p>
                    <p class="mb-0 text-secondary">Prices in Kenyan Shillings (Ksh)</p>
                </div>
            </div>
        </div>

        <div class="row g-4 align-items-start">
            <!-- Left Column: Active Step Picker -->
            <div class="col-lg-7 col-xl-8 builder-picker-col">
                <!-- Compatibility Banner -->
                <div id="builderCompatBanner" class="builder-compat-banner mb-3" role="status" aria-live="polite" hidden></div>

                <!-- Active Step Header -->
                <div class="surface-card p-3 p-md-4 mb-3">
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <h2 id="builderStepTitle" class="h4 fw-bold mb-0">Computer Case</h2>
                                <span id="builderStepOptionalBadge" class="badge rounded-pill badge-condition-refurb" hidden>Optional</span>
                            </div>
                            <p id="builderStepDesc" class="text-secondary small mb-0">
                                Choose a chassis that fits your motherboard form factor and GPU length.
                            </p>
                        </div>
                        <button type="button" id="builderClearStepBtn" class="btn btn-outline-primary btn-sm btn-touch" hidden>
                            Clear selection
                        </button>
                    </div>

                    <!-- Per-Step Filter & Sort Bar -->
                    <div id="builderFilterBar" class="builder-filter-bar" aria-label="Filter and sort parts">
                        <div class="row g-2 align-items-end">
                            <div class="col-6 col-md-3">
                                <label for="builderFilterBrand" class="form-label small text-secondary mb-1">Brand</label>
                                <select id="builderFilterBrand" class="form-select form-select-sm builder-filter-control">
                                    <option value="">All brands</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label for="builderFilterMaxPrice" class="form-label small text-secondary mb-1">Max Price (Ksh)</label>
                                <input type="number" id="builderFilterMaxPrice" class="form-control form-control-sm builder-filter-control" min="0" step="500" placeholder="Any price">
                            </div>
                            <div id="builderNicheFiltersWrap" class="col-12 col-md-3 d-flex flex-wrap gap-2"></div>
                            <div class="col-12 col-md-3">
                                <label for="builderSortSelect" class="form-label small text-secondary mb-1">Sort by</label>
                                <select id="builderSortSelect" class="form-select form-select-sm builder-filter-control">
                                    <?php foreach (SHOP_SORT_OPTIONS as $sortVal => $sortLabel): ?>
                                        <option value="<?= e($sortVal) ?>"><?= e($sortLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div id="builderExtrasCatRow" class="mt-2 pt-2 border-top d-flex flex-wrap gap-1" hidden></div>
                    </div>
                </div>

                <!-- Part Cards Grid -->
                <fieldset class="builder-parts-fieldset">
                    <legend id="builderGridLegend" class="visually-hidden">Available parts for Computer Case</legend>
                    <div id="builderPartsGrid" class="builder-parts-grid"></div>
                </fieldset>

                <!-- Step Prev/Next Footer -->
                <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                    <button type="button" id="builderPrevStepBtn" class="btn btn-outline-primary btn-touch" disabled>
                        Previous step
                    </button>
                    <span id="builderStepCounter" class="small text-secondary fw-semibold">Step 1 of 9</span>
                    <button type="button" id="builderNextStepBtn" class="btn btn-primary btn-touch">
                        Next step
                    </button>
                </div>
            </div>

            <!-- Right Column: Sticky Summary & Live Build Visual -->
            <div class="col-lg-5 col-xl-4 builder-summary-col">
                <div id="builderSummaryBackdrop" class="builder-sheet-backdrop" hidden></div>
                <aside id="builderSummaryPanel"
                       class="surface-card builder-summary-panel"
                       aria-labelledby="build-summary-heading">
                    <div class="builder-sheet-header d-flex align-items-center justify-content-between p-3 border-bottom">
                        <div>
                            <h2 id="build-summary-heading" class="h5 fw-bold mb-0">Your build</h2>
                            <span id="builderPartCountLabel" class="small text-secondary">0 parts selected</span>
                        </div>
                        <button type="button" id="builderSheetCloseBtn" class="btn btn-outline-primary btn-sm btn-touch d-lg-none">
                            Close
                        </button>
                    </div>

                    <div class="builder-summary-scroll p-3">
                        <!-- Live Build Visual (Clean SVG Case + Part Slots) -->
                        <div class="builder-visual-wrap mb-3" aria-label="Live build diagram">
                            <div class="builder-case-diagram">
                                <svg class="builder-case-svg" viewBox="0 0 320 220" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                    <!-- Outer chassis -->
                                    <rect x="8" y="8" width="304" height="204" rx="10" fill="#f8fafc" stroke="#cbd5e1" stroke-width="2"/>
                                    <!-- Front mesh / intake panel -->
                                    <rect x="16" y="16" width="24" height="188" rx="4" fill="#eef2f6" stroke="#cbd5e1" stroke-width="1"/>
                                    <!-- Top fan vents -->
                                    <line x1="64" y1="14" x2="210" y2="14" stroke="#94a3b8" stroke-width="2" stroke-dasharray="6 4"/>
                                    <!-- Motherboard tray outline -->
                                    <rect x="52" y="24" width="170" height="132" rx="6" fill="#ffffff" stroke="#e2e8f0" stroke-width="1.5"/>
                                    <!-- PSU shroud -->
                                    <rect x="52" y="162" width="248" height="42" rx="6" fill="#f1f5f9" stroke="#cbd5e1" stroke-width="1.5"/>
                                    <!-- Drive bay -->
                                    <rect x="232" y="24" width="68" height="132" rx="6" fill="#f8fafc" stroke="#e2e8f0" stroke-width="1.5"/>
                                </svg>

                                <!-- Positioned Interactive Visual Slots -->
                                <div class="builder-visual-slots">
                                    <div class="builder-vslot builder-vslot-cpu" data-vslot="cpu">
                                        <span class="builder-vslot-label">CPU</span>
                                    </div>
                                    <div class="builder-vslot builder-vslot-ram" data-vslot="ram">
                                        <span class="builder-vslot-label">RAM</span>
                                    </div>
                                    <div class="builder-vslot builder-vslot-gpu" data-vslot="gpu">
                                        <span class="builder-vslot-label">GPU</span>
                                    </div>
                                    <div class="builder-vslot builder-vslot-storage" data-vslot="storage">
                                        <span class="builder-vslot-label">Storage</span>
                                    </div>
                                    <div class="builder-vslot builder-vslot-psu" data-vslot="psu">
                                        <span class="builder-vslot-label">PSU</span>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 px-1 small">
                                <span id="builderVisualCaseName" class="text-secondary text-truncate">No case selected</span>
                                <span id="builderPowerSummary" class="fw-semibold text-nowrap" aria-live="polite">Est. 0 W</span>
                            </div>
                        </div>

                        <!-- Compatibility & Power Summary Box -->
                        <div id="builderSummaryCompat" class="builder-summary-compat mb-3" aria-live="polite"></div>

                        <!-- Itemised Parts List -->
                        <ul id="buildSummaryList" class="builder-summary-list list-unstyled mb-3"></ul>

                        <!-- Totals -->
                        <div class="builder-totals-box p-3 rounded-3 border bg-light mb-3" aria-live="polite">
                            <div class="d-flex justify-content-between small text-secondary mb-1">
                                <span>Parts Subtotal</span>
                                <span id="buildSubtotalAmount" class="tabular-nums">Ksh 0</span>
                            </div>
                            <div class="d-flex justify-content-between small text-secondary mb-2">
                                <span>Assembly &amp; Burn-in Testing</span>
                                <span id="buildAssemblyFee" class="tabular-nums">Included (Ksh 0)</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <span class="fw-bold">Estimated Total</span>
                                <span id="buildTotalAmount" class="h4 fw-bold text-primary mb-0 tabular-nums">Ksh 0</span>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="builder-actions d-grid gap-2">
                            <a id="sendBuildWhatsApp"
                               href="<?= e(whatsapp_url(SITE_INFO['whatsapp_digits'], 'Hello XGAMERtechnologies, I would like a quote for a custom PC build.')) ?>"
                               class="btn btn-primary btn-touch w-100"
                               target="_blank"
                               rel="noopener noreferrer">
                                Send build on WhatsApp
                            </a>
                            <div class="row g-2">
                                <div class="col-6">
                                    <button type="button" id="shareBuildBtn" class="btn btn-outline-primary btn-sm btn-touch w-100">
                                        Save &amp; Share
                                    </button>
                                </div>
                                <div class="col-6">
                                    <button type="button" id="printBuildBtn" class="btn btn-outline-primary btn-sm btn-touch w-100">
                                        Print / PDF Quote
                                    </button>
                                </div>
                            </div>
                            <button type="button" id="resetBuildBtn" class="btn btn-outline-secondary btn-sm btn-touch w-100">
                                Reset build
                            </button>
                            <div id="resetConfirmBar" class="p-2 rounded-2 border bg-white d-flex align-items-center justify-content-between gap-2" hidden>
                                <span class="small fw-semibold">Clear all selected parts?</span>
                                <div class="d-flex gap-1">
                                    <button type="button" id="resetConfirmYesBtn" class="btn btn-danger btn-sm">Clear</button>
                                    <button type="button" id="resetConfirmNoBtn" class="btn btn-outline-secondary btn-sm">Cancel</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</section>

<!-- Mobile Sticky Bottom Bar -->
<div id="builderMobileBar" class="builder-mobile-bar d-lg-none" aria-label="Build total summary">
    <div class="container d-flex align-items-center justify-content-between gap-2">
        <div class="min-w-0">
            <div class="small text-secondary text-truncate" id="builderMobileMeta">0 parts • Est. 0 W</div>
            <div class="fw-bold text-primary tabular-nums" id="builderMobileTotal">Ksh 0</div>
        </div>
        <button type="button"
                id="builderMobileOpenBtn"
                class="btn btn-primary btn-touch px-3 text-nowrap"
                aria-controls="builderSummaryPanel"
                aria-expanded="false">
            Your build
        </button>
    </div>
</div>

<!-- Live Announcer for Screen Readers -->
<div id="builderLiveAnnouncer" class="visually-hidden" aria-live="polite"></div>

<!-- Validated Catalog & Configuration JSON (non-executable data block) -->
<script id="pcBuilderConfig" type="application/json"><?= json_encode($builderConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
