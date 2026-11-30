<?php
declare(strict_types=1);

/**
 * Reusable category card partial.
 * Expects $catSlug (string), $catLabel (string), $catMeta (array), and $catCount (int).
 */
$iconKey = $catMeta['icon'] ?? 'disc';
$blurb = $catMeta['blurb'] ?? '';
?>
<div class="col">
    <a href="<?= e(build_shop_url(['category' => $catSlug])) ?>"
       class="category-card surface-card h-100 d-flex flex-column justify-content-between p-3 text-decoration-none">
        <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
            <span class="category-icon-box" aria-hidden="true">
                <?php if ($iconKey === 'disc'): ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.5"/>
                    </svg>
                <?php elseif ($iconKey === 'gamepad'): ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="6" width="20" height="12" rx="4"/><path d="M6 12h4M8 10v4M15 11h.01M18 13h.01"/>
                    </svg>
                <?php elseif ($iconKey === 'tower'): ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="6" y="2" width="12" height="20" rx="2"/><circle cx="12" cy="8" r="2"/><path d="M9 16h6"/>
                    </svg>
                <?php elseif ($iconKey === 'laptop'): ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/>
                    </svg>
                <?php elseif ($iconKey === 'monitor'): ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>
                    </svg>
                <?php elseif ($iconKey === 'keyboard'): ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 10h.01M10 10h.01M14 10h.01M18 10h.01M7 14h10"/>
                    </svg>
                <?php elseif ($iconKey === 'wheel'): ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2"/><path d="M12 14v7M4.5 9.5l5.5 2M19.5 9.5l-5.5 2"/>
                    </svg>
                <?php elseif ($iconKey === 'gpu'): ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="6" width="20" height="11" rx="2"/><circle cx="8" cy="11.5" r="2.5"/><circle cx="15.5" cy="11.5" r="2.5"/><path d="M6 17v2M18 17v2"/>
                    </svg>
                <?php elseif ($iconKey === 'ssd'): ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="7" width="18" height="10" rx="2"/><path d="M7 11h4M15 11h2M15 14h2"/>
                    </svg>
                <?php elseif ($iconKey === 'cable'): ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17 7V3M7 7V3M5 7h14v4a7 7 0 0 1-14 0V7Z"/><path d="M12 18v3"/>
                    </svg>
                <?php else: ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3Z"/><path d="M3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3Z"/>
                    </svg>
                <?php endif; ?>
            </span>
            <span class="category-count-pill"><?= $catCount ?> <?= $catCount === 1 ? 'item' : 'items' ?></span>
        </div>
        <div>
            <h3 class="h6 fw-bold text-dark mb-1"><?= e($catLabel) ?></h3>
            <?php if ($blurb !== ''): ?>
                <p class="small text-secondary mb-0"><?= e($blurb) ?></p>
            <?php endif; ?>
        </div>
    </a>
</div>
