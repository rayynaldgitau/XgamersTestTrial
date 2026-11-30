<?php
declare(strict_types=1);

/**
 * Reusable promotional poster slide partial.
 * Expects $poster (array), $slideIndex (int), and $totalSlides (int).
 */
$isActiveSlide = ($slideIndex === 0);
$themeClass = 'poster-theme-' . preg_replace('/[^a-z]/', '', $poster['theme'] ?? 'cobalt');
$graphic = $poster['graphic'] ?? 'games';
?>
<article class="promo-slide <?= e($themeClass) ?><?= $isActiveSlide ? ' is-active' : '' ?>"
         role="group"
         aria-roledescription="slide"
         aria-label="Promotion <?= $slideIndex + 1 ?> of <?= $totalSlides ?>: <?= e($poster['title']) ?>"
         aria-hidden="<?= $isActiveSlide ? 'false' : 'true' ?>"
         data-slide-index="<?= $slideIndex ?>">
    <div class="row align-items-center g-3 g-lg-4 h-100">
        <div class="col-md-7">
            <span class="poster-badge d-inline-block mb-2"><?= e($poster['badge']) ?></span>
            <h2 class="poster-title h2 fw-bold mb-2"><?= e($poster['title']) ?></h2>
            <p class="poster-subtitle mb-3"><?= e($poster['subtitle']) ?></p>
            <?php if (!empty($poster['chips']) && is_array($poster['chips'])): ?>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <?php foreach ($poster['chips'] as $chip): ?>
                        <span class="poster-chip"><?= e($chip) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <a href="<?= e($poster['href']) ?>"
               class="btn poster-cta btn-touch px-4"
               tabindex="<?= $isActiveSlide ? '0' : '-1' ?>">
                <?= e($poster['cta']) ?>
            </a>
        </div>
        <div class="col-md-5 d-none d-md-flex justify-content-center">
            <div class="poster-artwork" role="img" aria-label="<?= e($poster['alt']) ?>">
                <?php if ($graphic === 'games'): ?>
                    <svg viewBox="0 0 240 160" width="240" height="160" fill="none" aria-hidden="true">
                        <rect x="20" y="28" width="200" height="104" rx="28" fill="rgba(255,255,255,0.14)" stroke="rgba(255,255,255,0.5)" stroke-width="2.5"/>
                        <path d="M74 64v32M58 80h32" stroke="#fff" stroke-width="6" stroke-linecap="round"/>
                        <circle cx="158" cy="70" r="7" fill="#fff"/>
                        <circle cx="178" cy="84" r="7" fill="rgba(255,255,255,0.8)"/>
                        <circle cx="158" cy="98" r="7" fill="rgba(255,255,255,0.8)"/>
                        <circle cx="138" cy="84" r="7" fill="rgba(255,255,255,0.8)"/>
                    </svg>
                <?php elseif ($graphic === 'tower'): ?>
                    <svg viewBox="0 0 240 160" width="240" height="160" fill="none" aria-hidden="true">
                        <rect x="72" y="16" width="96" height="128" rx="12" fill="rgba(255,255,255,0.14)" stroke="rgba(255,255,255,0.55)" stroke-width="2.5"/>
                        <circle cx="120" cy="56" r="22" stroke="#fff" stroke-width="3"/>
                        <circle cx="120" cy="56" r="8" fill="#fff"/>
                        <circle cx="120" cy="106" r="16" stroke="rgba(255,255,255,0.75)" stroke-width="2.5"/>
                        <rect x="86" y="130" width="68" height="4" rx="2" fill="#fff"/>
                    </svg>
                <?php elseif ($graphic === 'laptop'): ?>
                    <svg viewBox="0 0 240 160" width="240" height="160" fill="none" aria-hidden="true">
                        <rect x="44" y="24" width="152" height="92" rx="10" fill="rgba(255,255,255,0.14)" stroke="rgba(255,255,255,0.6)" stroke-width="2.5"/>
                        <path d="M24 124h192l-10 14H34l-10-14Z" fill="rgba(255,255,255,0.3)" stroke="rgba(255,255,255,0.6)" stroke-width="2"/>
                        <path d="M98 70l14 14 30-30" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                <?php elseif ($graphic === 'gear'): ?>
                    <svg viewBox="0 0 240 160" width="240" height="160" fill="none" aria-hidden="true">
                        <rect x="30" y="22" width="136" height="84" rx="10" fill="rgba(255,255,255,0.14)" stroke="rgba(255,255,255,0.55)" stroke-width="2.5"/>
                        <path d="M84 106v18M62 124h44" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
                        <rect x="178" y="64" width="34" height="58" rx="17" fill="rgba(255,255,255,0.22)" stroke="#fff" stroke-width="2.5"/>
                        <line x1="195" y1="74" x2="195" y2="86" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
                    </svg>
                <?php else: ?>
                    <svg viewBox="0 0 240 160" width="240" height="160" fill="none" aria-hidden="true">
                        <circle cx="120" cy="80" r="52" fill="rgba(255,255,255,0.14)" stroke="rgba(255,255,255,0.55)" stroke-width="2.5"/>
                        <path d="M138 56a20 20 0 0 0-26 26l-24 24a6 6 0 0 0 8 8l24-24a20 20 0 0 0 26-26l-10 10-8-8 10-10Z" stroke="#fff" stroke-width="3" stroke-linejoin="round"/>
                    </svg>
                <?php endif; ?>
            </div>
        </div>
    </div>
</article>
