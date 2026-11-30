<?php
declare(strict_types=1);

/**
 * Reusable privacy-friendly OpenStreetMap shop locator partial.
 * Expects includes/config.php to be loaded.
 */
$mapEmbedUrl = shop_osm_embed_url();
$directionsUrl = shop_osm_directions_url();
$googleMapsUrl = shop_google_maps_url();
?>
<div class="row g-4 align-items-stretch">
    <div class="col-lg-7">
        <div class="shop-map-card surface-card p-3 h-100 d-flex flex-column">
            <div class="shop-map-frame js-map-container"
                 data-map-src="<?= e($mapEmbedUrl) ?>"
                 data-map-title="OpenStreetMap showing XGAMERtechnologies at <?= e(SHOP_LOCATION['short_address']) ?>">
                <div class="shop-map-placeholder">
                    <div class="shop-map-pin" aria-hidden="true">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                    </div>
                    <p class="fw-semibold text-dark mb-1"><?= e(SHOP_LOCATION['name']) ?> — Nairobi CBD</p>
                    <p class="small text-secondary mb-3">
                        <?= e(SHOP_LOCATION['short_address']) ?><br>
                        <span class="text-secondary">Map stays unloaded until requested to protect your privacy and data.</span>
                    </p>
                    <button type="button" class="btn btn-primary btn-touch js-load-map-btn">
                        Show map
                    </button>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-3 pt-3 mt-auto small">
                <a href="<?= e($directionsUrl) ?>"
                   class="footer-link fw-semibold d-inline-flex align-items-center gap-1"
                   target="_blank"
                   rel="noopener noreferrer">
                    Get directions
                </a>
                <a href="<?= e($googleMapsUrl) ?>"
                   class="footer-link fw-semibold d-inline-flex align-items-center gap-1"
                   target="_blank"
                   rel="noopener noreferrer">
                    Open in Google Maps
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <aside class="surface-card p-4 h-100 d-flex flex-column justify-content-between" aria-label="Shop location and hours">
            <div>
                <h3 class="h5 fw-bold mb-3">Visit Shop 501</h3>
                <dl class="mb-4">
                    <dt class="small text-uppercase text-secondary">Address</dt>
                    <dd class="mb-3 fw-semibold"><?= e(SHOP_LOCATION['address']) ?></dd>

                    <dt class="small text-uppercase text-secondary">Phone &amp; WhatsApp</dt>
                    <dd class="mb-3">
                        <a class="footer-link fw-semibold" href="tel:<?= e(SHOP_LOCATION['phone_primary']) ?>"><?= e(SHOP_LOCATION['phone_primary']) ?></a>
                        <span class="text-secondary"> / </span>
                        <a class="footer-link fw-semibold" href="tel:<?= e(SHOP_LOCATION['phone_secondary']) ?>"><?= e(SHOP_LOCATION['phone_secondary']) ?></a>
                    </dd>

                    <dt class="small text-uppercase text-secondary">Opening Hours</dt>
                    <dd class="mb-0"><?= e(SHOP_LOCATION['hours']) ?></dd>
                </dl>
            </div>
            <a href="<?= e(whatsapp_url(SHOP_LOCATION['whatsapp_digits'], 'Hello XGAMERtechnologies, I am heading to Shop 501 at Veteran House.')) ?>"
               class="btn btn-outline-primary btn-touch w-100"
               target="_blank"
               rel="noopener noreferrer">
                Message Us on WhatsApp
            </a>
        </aside>
    </div>
</div>
