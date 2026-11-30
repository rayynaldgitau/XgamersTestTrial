    </main>

    <div id="cartBackdrop" class="cart-backdrop" hidden></div>
    <aside id="cartDrawer"
           class="cart-drawer bg-white border-start shadow-lg"
           role="dialog"
           aria-modal="true"
           aria-labelledby="cartDrawerTitle"
           data-whatsapp="<?= e(SITE_INFO['whatsapp_digits']) ?>"
           hidden>
        <div class="d-flex align-items-center justify-content-between p-3 border-bottom">
            <h2 id="cartDrawerTitle" class="h5 fw-bold mb-0">Your Cart</h2>
            <button type="button"
                    id="cartCloseBtn"
                    class="btn btn-outline-primary btn-sm btn-touch px-3"
                    aria-label="Close shopping cart">
                Close
            </button>
        </div>
        <div id="cartItemsContainer" class="cart-drawer-body p-3 flex-grow-1 overflow-auto"></div>
        <div class="p-3 border-top bg-light">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="fw-semibold">Subtotal</span>
                <span id="cartSubtotal" class="h5 fw-bold mb-0">Ksh 0</span>
            </div>
            <div class="d-flex gap-2">
                <button type="button" id="cartClearBtn" class="btn btn-outline-primary btn-touch">Clear</button>
                <a id="cartCheckoutLink"
                   href="#"
                   class="btn btn-primary btn-touch flex-grow-1"
                   target="_blank"
                   rel="noopener noreferrer">
                    Order Cart on WhatsApp
                </a>
            </div>
        </div>
    </aside>
    <div id="cartLiveRegion" class="visually-hidden" aria-live="polite"></div>

    <footer class="site-footer border-top bg-light">
        <div class="container py-5">
            <div class="row g-4">
                <div class="col-lg-5">
                    <p class="h5 fw-bold mb-2"><?= e(SITE_INFO['name']) ?></p>
                    <p class="text-secondary mb-3">
                        <?= e(SITE_INFO['tagline']) ?>. Custom gaming &amp; rendering rigs, Ex-UK refurbished desktops and laptops, genuine components, consoles, and PC games.
                    </p>
                    <p class="mb-1">
                        <strong>Visit Us:</strong> <?= e(SITE_INFO['address']) ?>
                    </p>
                    <p class="mb-1">
                        <strong>Phone:</strong>
                        <a class="footer-link" href="tel:<?= e(SITE_INFO['phone_primary']) ?>"><?= e(SITE_INFO['phone_primary']) ?></a>
                        /
                        <a class="footer-link" href="tel:<?= e(SITE_INFO['phone_secondary']) ?>"><?= e(SITE_INFO['phone_secondary']) ?></a>
                    </p>
                    <p class="mb-0 text-secondary">
                        <strong>Hours:</strong> <?= e(SITE_INFO['hours']) ?>
                    </p>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <h2 class="h6 fw-bold text-uppercase mb-3">Pages</h2>
                    <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                        <?php foreach (NAV_ITEMS as $item): ?>
                            <li>
                                <a class="footer-link" href="<?= e($item['href']) ?>"><?= e($item['label']) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="col-sm-6 col-lg-4">
                    <h2 class="h6 fw-bold text-uppercase mb-3">Shop Categories</h2>
                    <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                        <?php foreach (PRODUCT_CATEGORIES as $slug => $label): ?>
                            <?php if ($slug === 'all') { continue; } ?>
                            <li>
                                <a class="footer-link" href="shop.php?category=<?= e($slug) ?>"><?= e($label) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <hr class="my-4">

            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 small text-secondary">
                <p class="mb-0">&copy; <?= date('Y') ?> <?= e(SITE_INFO['legal_name']) ?>. All rights reserved.</p>
                <p class="mb-0">
                    <a class="footer-link"
                       href="<?= e(whatsapp_url(SITE_INFO['whatsapp_digits'], 'Hello XGAMERtechnologies, I have a support question.')) ?>"
                       target="_blank"
                       rel="noopener noreferrer">
                        WhatsApp Sales &amp; Support
                    </a>
                </p>
            </div>
        </div>
    </footer>

    <script src="assets/js/main.js" defer></script>
    <?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
        <?php foreach ($extraScripts as $scriptPath): ?>
            <script src="<?= e($scriptPath) ?>" defer></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
