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

    $specFlat = [];
    foreach (($product['specs'] ?? []) as $secLabel => $secRows) {
        if (!is_array($secRows)) {
            continue;
        }
        foreach ($secRows as $k => $v) {
            if (is_string($v) && $v !== '') {
                $specFlat[] = ['label' => (string) $k, 'value' => $v];
            }
        }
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
        'specs_full' => array_slice($specFlat, 0, 8),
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
    $keyPartsSummary = [];
    foreach (['cpu', 'gpu', 'ram', 'storage'] as $kpKey) {
        if (!empty($validParts[$kpKey]) && isset($builderProducts[$validParts[$kpKey]])) {
            $keyPartsSummary[] = $builderProducts[$validParts[$kpKey]]['name'];
        }
    }
    $presetsPayload[] = [
        'id' => $preset['id'],
        'name' => $preset['name'],
        'subtitle' => $preset['subtitle'],
        'key_parts' => implode(' · ', $keyPartsSummary),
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

<div class="builder-shell">
    <!-- Compact Top Bar -->
    <header class="builder-topbar">
        <div class="builder-topbar-inner">
            <div class="builder-title-group">
                <h1 class="builder-h1">PC Builder</h1>
                <p class="builder-tagline">Pick compatible parts in Ksh. Free Nairobi assembly.</p>
                <?php if ($shareNotice !== ''): ?>
                    <span id="builderShareNotice" class="builder-share-note" role="status"><?= e($shareNotice) ?></span>
                <?php endif; ?>
            </div>

            <div class="builder-presets-wrap">
                <button type="button"
                        id="presetsToggleBtn"
                        class="builder-btn-outline"
                        aria-expanded="false"
                        aria-controls="presetsPopover"
                        aria-haspopup="true">
                    Presets (<?= count($presetsPayload) ?>)
                </button>

                <div id="presetsPopover" class="builder-presets-popover" role="region" aria-label="Quick-start presets" hidden>
                    <div class="builder-presets-popover-head">
                        <span>Reference builds</span>
                        <button type="button" id="presetsCloseBtn" class="builder-link-btn">Close</button>
                    </div>
                    <table class="builder-presets-table">
                        <thead>
                            <tr>
                                <th scope="col">Build</th>
                                <th scope="col">Key parts</th>
                                <th scope="col" class="text-end">Price</th>
                                <th scope="col" class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($presetsPayload as $preset): ?>
                                <tr data-preset-row="<?= e($preset['id']) ?>">
                                    <td>
                                        <span class="builder-preset-name"><?= e($preset['name']) ?></span>
                                        <span class="builder-preset-sub"><?= e($preset['subtitle']) ?></span>
                                    </td>
                                    <td class="builder-preset-parts"><?= e($preset['key_parts']) ?></td>
                                    <td class="builder-preset-price text-end mono-nums"><?= e(format_ksh($preset['total'])) ?></td>
                                    <td class="text-end">
                                        <button type="button"
                                                class="builder-btn-outline builder-btn-xs"
                                                data-preset-id="<?= e($preset['id']) ?>">
                                            Load
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </header>

    <!-- Slim Single-Line Step Progress Tracker -->
    <nav class="builder-steps-nav" aria-label="PC Builder steps">
        <ol id="builderStepTracker" class="builder-step-list">
            <?php foreach (BUILDER_STEPS as $idx => $step): ?>
                <li class="builder-step-item">
                    <button type="button"
                            class="builder-step-btn<?= $idx === 0 ? ' is-active' : '' ?>"
                            data-step-key="<?= e($step['key']) ?>"
                            <?= $idx === 0 ? 'aria-current="step"' : '' ?>>
                        <span class="builder-step-num mono-nums"><?= $idx + 1 ?>.</span>
                        <span class="builder-step-label"><?= e($step['label']) ?></span>
                        <span class="builder-step-mark" aria-hidden="true"></span>
                    </button>
                </li>
            <?php endforeach; ?>
        </ol>
    </nav>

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

    <!-- 3-Zone Workbench -->
    <div class="builder-bench">
        <!-- Zone 1: Accordion Steps & Dense Part List -->
        <section class="builder-bench-main" aria-label="Component selection">
            <div id="builderAccordion" class="builder-accordion">
                <?php foreach (BUILDER_STEPS as $idx => $step): ?>
                    <div class="builder-acc-item<?= $idx === 0 ? ' is-open' : '' ?>"
                         data-acc-step="<?= e($step['key']) ?>">
                        <button type="button"
                                class="builder-acc-header"
                                aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>"
                                data-acc-trigger="<?= e($step['key']) ?>">
                            <span class="builder-acc-num mono-nums"><?= $idx + 1 ?></span>
                            <span class="builder-acc-name"><?= e($step['label']) ?></span>
                            <span class="builder-acc-chosen" data-acc-chosen="<?= e($step['key']) ?>">
                                <?= !empty($step['optional']) ? 'Optional' : 'Not selected' ?>
                            </span>
                            <span class="builder-acc-price mono-nums" data-acc-price="<?= e($step['key']) ?>"></span>
                            <span class="builder-acc-action" data-acc-action="<?= e($step['key']) ?>">
                                <?= $idx === 0 ? 'Active' : 'Pick' ?>
                            </span>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Active Step Workspace -->
            <div id="builderActiveWorkspace" class="builder-active-workspace">
                <div class="builder-step-bar">
                    <div class="builder-step-bar-text">
                        <h2 id="builderStepTitle" class="builder-step-h2">Computer Case</h2>
                        <p id="builderStepDesc" class="builder-step-desc">Pick a case. Everything else has to fit it.</p>
                    </div>
                    <div class="builder-step-bar-actions">
                        <button type="button" id="builderClearStepBtn" class="builder-link-btn" hidden>Clear</button>
                        <button type="button" id="builderPrevStepBtn" class="builder-btn-outline builder-btn-xs" disabled>Prev</button>
                        <span id="builderStepCounter" class="builder-step-counter mono-nums">1/9</span>
                        <button type="button" id="builderNextStepBtn" class="builder-btn-outline builder-btn-xs">Next</button>
                    </div>
                </div>

                <!-- Compact 1-Line Filter Bar -->
                <div id="builderFilterBar" class="builder-filter-bar" aria-label="Filter and sort parts">
                    <div class="builder-filter-field">
                        <label for="builderFilterBrand" class="visually-hidden">Brand</label>
                        <select id="builderFilterBrand" class="builder-select">
                            <option value="">All brands</option>
                        </select>
                    </div>
                    <div class="builder-filter-field">
                        <label for="builderFilterMaxPrice" class="visually-hidden">Max price in Ksh</label>
                        <input type="number" id="builderFilterMaxPrice" class="builder-input mono-nums" min="0" step="500" placeholder="Max Ksh">
                    </div>
                    <div class="builder-filter-field">
                        <label for="builderSortSelect" class="visually-hidden">Sort by</label>
                        <select id="builderSortSelect" class="builder-select">
                            <?php foreach (SHOP_SORT_OPTIONS as $sortVal => $sortLabel): ?>
                                <option value="<?= e($sortVal) ?>"><?= e($sortLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="builder-more-filters-wrap">
                        <button type="button"
                                id="moreFiltersBtn"
                                class="builder-btn-outline builder-btn-xs"
                                aria-expanded="false"
                                aria-controls="moreFiltersPopover">
                            More filters
                        </button>
                        <div id="moreFiltersPopover" class="builder-more-popover" hidden>
                            <div id="builderNicheFiltersWrap" class="builder-niche-wrap"></div>
                            <div id="builderExtrasCatRow" class="builder-extras-cats" hidden></div>
                        </div>
                    </div>
                    <span id="builderPartResultCount" class="builder-result-count mono-nums"></span>
                </div>

                <!-- Sticky Table Column Header -->
                <div id="builderColHeader" class="builder-col-header" aria-hidden="true"></div>

                <!-- Scrollable Part Rows -->
                <fieldset class="builder-parts-fieldset">
                    <legend id="builderGridLegend" class="visually-hidden">Available parts for Computer Case</legend>
                    <div id="builderPartsGrid" class="builder-parts-list" role="listbox" aria-label="Parts list"></div>
                </fieldset>

                <div id="builderShowMoreWrap" class="builder-show-more-wrap" hidden>
                    <button type="button" id="builderShowMoreBtn" class="builder-btn-outline builder-btn-xs">Show more parts</button>
                </div>
            </div>
        </section>

        <!-- Zone 2: Fixed Part Preview Panel -->
        <aside id="builderPreviewPanel" class="builder-bench-preview" aria-label="Part preview">
            <div id="builderPreviewEmpty" class="builder-preview-empty">
                Hover, focus, or select a part to inspect photos and full specs.
            </div>
            <div id="builderPreviewBody" class="builder-preview-body" hidden>
                <div class="builder-preview-photo">
                    <img id="builderPreviewImg" src="" alt="" width="400" height="400" decoding="async">
                    <div id="builderPreviewPlaceholder" class="photo-coming-soon w-100 h-100" hidden>
                        <span>Photo coming soon</span>
                    </div>
                </div>
                <div class="builder-preview-meta">
                    <div class="builder-preview-top">
                        <span id="builderPreviewBrand" class="builder-preview-brand"></span>
                        <span id="builderPreviewStock" class="builder-preview-stock mono-nums"></span>
                    </div>
                    <h3 id="builderPreviewName" class="builder-preview-name"></h3>
                    <div id="builderPreviewPrice" class="builder-preview-price mono-nums"></div>
                    <div id="builderPreviewConflict" class="builder-proof-note is-warn" hidden></div>
                    <div id="builderPreviewSwatches" class="builder-preview-swatches" hidden></div>
                    <dl id="builderPreviewSpecs" class="builder-preview-specs"></dl>
                    <div class="builder-preview-actions">
                        <button type="button" id="builderPreviewSelectBtn" class="builder-btn-primary">Select part</button>
                        <a id="builderPreviewLink" href="#" target="_blank" rel="noopener noreferrer" class="builder-link-btn">Full specs</a>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Zone 3: Receipt Summary & Technical Case Diagram -->
        <div id="builderSummaryBackdrop" class="builder-sheet-backdrop" hidden></div>
        <aside id="builderSummaryPanel" class="builder-bench-summary" aria-labelledby="build-summary-heading">
            <div class="builder-summary-head">
                <div>
                    <h2 id="build-summary-heading" class="builder-summary-h2">Build sheet</h2>
                    <span id="builderPartCountLabel" class="builder-summary-count mono-nums">0 parts</span>
                </div>
                <button type="button" id="builderSheetCloseBtn" class="builder-btn-outline builder-btn-xs d-lg-none">
                    Close
                </button>
            </div>

            <div class="builder-summary-scroll">
                <!-- Technical Line-Drawing Case Spec Diagram -->
                <div class="builder-visual-wrap" aria-label="Chassis layout diagram">
                    <svg class="builder-case-svg" viewBox="0 0 320 156" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Technical PC chassis layout">
                        <!-- Outer chassis frame -->
                        <rect x="10" y="10" width="300" height="136" rx="2" stroke="#111827" stroke-width="1.5"/>
                        <!-- Front intake grill lines -->
                        <line x1="22" y1="16" x2="22" y2="140" stroke="#9ca3af" stroke-width="1"/>
                        <line x1="26" y1="16" x2="26" y2="140" stroke="#9ca3af" stroke-width="1" stroke-dasharray="3 3"/>
                        <!-- Motherboard tray -->
                        <rect x="40" y="20" width="154" height="92" stroke="#9ca3af" stroke-width="1"/>
                        <!-- PSU shroud -->
                        <rect x="40" y="118" width="260" height="22" stroke="#4b5563" stroke-width="1"/>
                        <!-- Drive cage -->
                        <rect x="204" y="20" width="96" height="92" stroke="#9ca3af" stroke-width="1" stroke-dasharray="4 3"/>

                        <!-- Callout slots -->
                        <g data-vslot="cpu" class="builder-svg-slot">
                            <rect x="64" y="30" width="44" height="32" rx="1" stroke="#6b7280" stroke-width="1"/>
                            <text x="86" y="49" text-anchor="middle" class="builder-svg-lbl">CPU</text>
                        </g>
                        <g data-vslot="ram" class="builder-svg-slot">
                            <rect x="116" y="30" width="28" height="32" rx="1" stroke="#6b7280" stroke-width="1"/>
                            <text x="130" y="49" text-anchor="middle" class="builder-svg-lbl">RAM</text>
                        </g>
                        <g data-vslot="gpu" class="builder-svg-slot">
                            <rect x="56" y="72" width="116" height="28" rx="1" stroke="#6b7280" stroke-width="1"/>
                            <text x="114" y="89" text-anchor="middle" class="builder-svg-lbl">GPU</text>
                        </g>
                        <g data-vslot="storage" class="builder-svg-slot">
                            <rect x="216" y="32" width="72" height="28" rx="1" stroke="#6b7280" stroke-width="1"/>
                            <text x="252" y="49" text-anchor="middle" class="builder-svg-lbl">M.2 SSD</text>
                        </g>
                        <g data-vslot="psu" class="builder-svg-slot">
                            <rect x="52" y="122" width="84" height="14" rx="1" stroke="#6b7280" stroke-width="1"/>
                            <text x="94" y="132" text-anchor="middle" class="builder-svg-lbl">PSU</text>
                        </g>
                    </svg>
                    <div class="builder-visual-meta mono-nums">
                        <span id="builderVisualCaseName" class="text-truncate">No case selected</span>
                        <span id="builderPowerSummary" aria-live="polite">0 W</span>
                    </div>
                </div>

                <!-- Proofreading Compatibility Notes -->
                <div id="builderSummaryCompat" class="builder-proof-box" aria-live="polite"></div>
                <div id="builderCompatBanner" class="builder-proof-list" role="status" aria-live="polite" hidden></div>

                <!-- Receipt-style Itemised List -->
                <ul id="buildSummaryList" class="builder-receipt-list"></ul>
            </div>

            <!-- Sticky Receipt Totals & Actions -->
            <div class="builder-receipt-footer">
                <div class="builder-receipt-totals" aria-live="polite">
                    <div class="builder-receipt-line">
                        <span>Subtotal</span>
                        <span id="buildSubtotalAmount" class="mono-nums">Ksh 0</span>
                    </div>
                    <div class="builder-receipt-line">
                        <span>Assembly &amp; testing</span>
                        <span id="buildAssemblyFee" class="mono-nums">Ksh 0</span>
                    </div>
                    <div class="builder-receipt-total">
                        <span>Total</span>
                        <span id="buildTotalAmount" class="mono-nums">Ksh 0</span>
                    </div>
                </div>

                <div class="builder-receipt-actions">
                    <a id="sendBuildWhatsApp"
                       href="<?= e(whatsapp_url(SITE_INFO['whatsapp_digits'], 'Hello XGAMERtechnologies, I would like a quote for a custom PC build.')) ?>"
                       class="builder-btn-primary w-100"
                       target="_blank"
                       rel="noopener noreferrer">
                        Send on WhatsApp
                    </a>
                    <div class="builder-receipt-subactions">
                        <button type="button" id="shareBuildBtn" class="builder-btn-outline builder-btn-xs">Save &amp; Share</button>
                        <button type="button" id="printBuildBtn" class="builder-btn-outline builder-btn-xs">Print</button>
                        <button type="button" id="resetBuildBtn" class="builder-btn-outline builder-btn-xs">Reset</button>
                    </div>
                    <div id="resetConfirmBar" class="builder-reset-confirm" hidden>
                        <span>Clear all parts?</span>
                        <div>
                            <button type="button" id="resetConfirmYesBtn" class="builder-btn-danger builder-btn-xs">Clear</button>
                            <button type="button" id="resetConfirmNoBtn" class="builder-btn-outline builder-btn-xs">Cancel</button>
                        </div>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>

<!-- Mobile Sticky Bottom Bar -->
<div id="builderMobileBar" class="builder-mobile-bar d-lg-none" aria-label="Build total summary">
    <div class="builder-mobile-bar-inner">
        <div class="min-w-0">
            <div class="builder-mobile-meta mono-nums text-truncate" id="builderMobileMeta">0 parts · 0 W</div>
            <div class="builder-mobile-total mono-nums" id="builderMobileTotal">Ksh 0</div>
        </div>
        <button type="button"
                id="builderMobileOpenBtn"
                class="builder-btn-primary"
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
