<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/data.php';

$pageTitle = 'PC Builder | XGAMERtechnologies Nairobi';
$pageDescription = 'Configure your custom gaming or rendering PC online, see live Ksh pricing, and send your parts list directly to XGAMERtechnologies on WhatsApp.';
$activePage = 'pc-builder';
$extraScripts = ['assets/js/pc-builder.js'];

$initialTotal = 0;
foreach (PC_BUILDER_PARTS as $group) {
    $initialTotal += (int) $group['options'][0]['price'];
}

require __DIR__ . '/includes/header.php';
?>

<section class="py-5 bg-light border-bottom">
    <div class="container">
        <h1 class="display-6 fw-bold mb-2">Custom PC Builder</h1>
        <p class="text-secondary mb-0">
            Select your components below to calculate an instant estimate in Ksh and send your build directly to our Nairobi assembly team.
        </p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-4 align-items-start">
            <div class="col-lg-7">
                <form id="pcBuilderForm" class="surface-card p-4" data-whatsapp="<?= e(SITE_INFO['whatsapp_digits']) ?>">
                    <h2 class="h4 fw-bold mb-4">Select Components</h2>

                    <?php foreach (PC_BUILDER_PARTS as $partKey => $group): ?>
                        <?php $selectId = 'part-' . $partKey; ?>
                        <div class="mb-3">
                            <label for="<?= e($selectId) ?>" class="form-label fw-semibold">
                                <?= e($group['label']) ?>
                            </label>
                            <select id="<?= e($selectId) ?>"
                                    name="<?= e($partKey) ?>"
                                    class="form-select builder-select"
                                    data-part-label="<?= e($group['label']) ?>">
                                <?php foreach ($group['options'] as $option): ?>
                                    <option value="<?= e($option['id']) ?>"
                                            data-price="<?= e((string) $option['price']) ?>"
                                            data-name="<?= e($option['name']) ?>">
                                        <?= e($option['name']) ?> — <?= e(format_ksh((int) $option['price'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endforeach; ?>

                    <div class="pt-2">
                        <button type="button" id="resetBuildBtn" class="btn btn-outline-primary btn-touch">
                            Reset Selections
                        </button>
                    </div>
                </form>
            </div>

            <div class="col-lg-5">
                <aside class="surface-card p-4" aria-labelledby="build-summary-heading">
                    <h2 id="build-summary-heading" class="h4 fw-bold mb-3">Build Summary</h2>
                    <ul id="buildSummaryList" class="list-group list-group-flush mb-4">
                        <?php foreach (PC_BUILDER_PARTS as $group): ?>
                            <?php $first = $group['options'][0]; ?>
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <span class="d-block small text-secondary"><?= e($group['label']) ?></span>
                                    <span class="fw-semibold"><?= e($first['name']) ?></span>
                                </div>
                                <span class="fw-semibold text-nowrap"><?= e(format_ksh((int) $first['price'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <div class="p-3 bg-light rounded-3 border mb-4" aria-live="polite">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold">Estimated Total</span>
                            <span id="buildTotalAmount" class="h4 fw-bold text-primary mb-0">
                                <?= e(format_ksh($initialTotal)) ?>
                            </span>
                        </div>
                        <p class="small text-secondary mb-0 mt-1">
                            Includes assembly &amp; burn-in testing at Veteran House, Moi Avenue.
                        </p>
                    </div>

                    <a id="sendBuildWhatsApp"
                       href="<?= e(whatsapp_url(SITE_INFO['whatsapp_digits'], 'Hello XGAMERtechnologies, I would like a quote for a custom PC build.')) ?>"
                       class="btn btn-primary btn-lg btn-touch w-100"
                       target="_blank"
                       rel="noopener noreferrer">
                        Send Build to WhatsApp
                    </a>
                </aside>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
