(function () {
    'use strict';

    // Sticky header scroll shadow
    const siteHeader = document.getElementById('siteHeader');
    if (siteHeader) {
        const updateHeaderShadow = () => {
            siteHeader.classList.toggle('is-scrolled', window.scrollY > 8);
        };
        window.addEventListener('scroll', updateHeaderShadow, { passive: true });
        updateHeaderShadow();
    }

    // Mobile hamburger menu
    const toggleBtn = document.getElementById('navToggleBtn');
    const navCollapse = document.getElementById('primaryNav');

    if (toggleBtn && navCollapse) {
        toggleBtn.addEventListener('click', function () {
            const isExpanded = toggleBtn.getAttribute('aria-expanded') === 'true';
            toggleBtn.setAttribute('aria-expanded', String(!isExpanded));
            navCollapse.classList.toggle('show', !isExpanded);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && navCollapse.classList.contains('show')) {
                toggleBtn.setAttribute('aria-expanded', 'false');
                navCollapse.classList.remove('show');
                toggleBtn.focus();
            }
        });
    }

    // Desktop Shop categories dropdown
    const shopDropdownBtn = document.getElementById('shopDropdownBtn');
    const shopDropdownMenu = document.getElementById('shopDropdownMenu');

    if (shopDropdownBtn && shopDropdownMenu) {
        const closeShopDropdown = (restoreFocus) => {
            shopDropdownMenu.hidden = true;
            shopDropdownBtn.setAttribute('aria-expanded', 'false');
            if (restoreFocus) {
                shopDropdownBtn.focus();
            }
        };

        shopDropdownBtn.addEventListener('click', function () {
            const willOpen = shopDropdownMenu.hidden;
            shopDropdownMenu.hidden = !willOpen;
            shopDropdownBtn.setAttribute('aria-expanded', String(willOpen));
        });

        shopDropdownBtn.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                shopDropdownMenu.hidden = false;
                shopDropdownBtn.setAttribute('aria-expanded', 'true');
                const firstItem = shopDropdownMenu.querySelector('.nav-dropdown-item');
                if (firstItem) {
                    firstItem.focus();
                }
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !shopDropdownMenu.hidden) {
                closeShopDropdown(true);
            }
        });

        document.addEventListener('click', function (event) {
            if (!shopDropdownMenu.hidden && !event.target.closest('.nav-dropdown')) {
                closeShopDropdown(false);
            }
        });
    }

    // Accessible promotional poster carousel
    const promoCarousel = document.getElementById('promoCarousel');
    if (promoCarousel) {
        const slides = Array.from(promoCarousel.querySelectorAll('.promo-slide'));
        const dots = Array.from(promoCarousel.querySelectorAll('.promo-dot'));
        const prevBtn = document.getElementById('promoPrevBtn');
        const nextBtn = document.getElementById('promoNextBtn');
        const pauseBtn = document.getElementById('promoPauseBtn');
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        let currentSlide = 0;
        let isPaused = prefersReducedMotion;
        let autoTimer = null;

        const updateSlide = (nextIndex) => {
            if (slides.length === 0) {
                return;
            }
            currentSlide = (nextIndex + slides.length) % slides.length;
            slides.forEach((slide, idx) => {
                const active = idx === currentSlide;
                slide.classList.toggle('is-active', active);
                slide.setAttribute('aria-hidden', String(!active));
                const cta = slide.querySelector('.poster-cta');
                if (cta) {
                    cta.setAttribute('tabindex', active ? '0' : '-1');
                }
            });
            dots.forEach((dot, idx) => {
                const active = idx === currentSlide;
                dot.classList.toggle('is-active', active);
                dot.setAttribute('aria-selected', String(active));
            });
        };

        const stopAuto = () => {
            if (autoTimer !== null) {
                window.clearInterval(autoTimer);
                autoTimer = null;
            }
        };

        const startAuto = () => {
            stopAuto();
            if (!isPaused && slides.length > 1) {
                autoTimer = window.setInterval(() => updateSlide(currentSlide + 1), 6000);
            }
        };

        const syncPauseButton = () => {
            if (!pauseBtn) {
                return;
            }
            pauseBtn.setAttribute('aria-pressed', String(isPaused));
            pauseBtn.textContent = isPaused ? 'Play' : 'Pause';
            pauseBtn.setAttribute('aria-label', isPaused ? 'Play promotions' : 'Pause promotions');
        };

        if (prevBtn) {
            prevBtn.addEventListener('click', () => updateSlide(currentSlide - 1));
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', () => updateSlide(currentSlide + 1));
        }
        dots.forEach((dot) => {
            dot.addEventListener('click', () => {
                const target = Number(dot.dataset.slideTo || '0');
                updateSlide(target);
            });
        });

        if (pauseBtn) {
            syncPauseButton();
            pauseBtn.addEventListener('click', () => {
                isPaused = !isPaused;
                syncPauseButton();
                if (isPaused) {
                    stopAuto();
                } else {
                    startAuto();
                }
            });
        }

        promoCarousel.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                updateSlide(currentSlide - 1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                updateSlide(currentSlide + 1);
            }
        });

        let pointerStartX = null;
        promoCarousel.addEventListener('pointerdown', (event) => {
            pointerStartX = event.clientX;
        });
        promoCarousel.addEventListener('pointerup', (event) => {
            if (pointerStartX === null) {
                return;
            }
            const deltaX = event.clientX - pointerStartX;
            pointerStartX = null;
            if (Math.abs(deltaX) >= 40) {
                updateSlide(deltaX < 0 ? currentSlide + 1 : currentSlide - 1);
            }
        });

        promoCarousel.addEventListener('mouseenter', stopAuto);
        promoCarousel.addEventListener('mouseleave', startAuto);
        promoCarousel.addEventListener('focusin', stopAuto);
        promoCarousel.addEventListener('focusout', startAuto);

        startAuto();
    }

    // Shopping cart state persisted in localStorage
    const CART_KEY = 'xgamer_cart_v1';
    const cartOpenBtn = document.getElementById('cartOpenBtn');
    const cartCloseBtn = document.getElementById('cartCloseBtn');
    const cartDrawer = document.getElementById('cartDrawer');
    const cartBackdrop = document.getElementById('cartBackdrop');
    const cartCountBadge = document.getElementById('cartCountBadge');
    const cartItemsContainer = document.getElementById('cartItemsContainer');
    const cartSubtotalEl = document.getElementById('cartSubtotal');
    const cartCheckoutLink = document.getElementById('cartCheckoutLink');
    const cartClearBtn = document.getElementById('cartClearBtn');
    const cartLiveRegion = document.getElementById('cartLiveRegion');

    function loadCart() {
        try {
            const raw = window.localStorage.getItem(CART_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    }

    function saveCart(items) {
        try {
            window.localStorage.setItem(CART_KEY, JSON.stringify(items));
        } catch {
            // Ignore storage quota errors
        }
    }

    function formatKsh(amount) {
        return 'Ksh ' + Number(amount).toLocaleString('en-KE');
    }

    function announce(message) {
        if (cartLiveRegion) {
            cartLiveRegion.textContent = message;
        }
    }

    function renderCart() {
        const items = loadCart();
        const totalQty = items.reduce((sum, item) => sum + item.qty, 0);
        const subtotal = items.reduce((sum, item) => sum + item.price * item.qty, 0);

        if (cartCountBadge) {
            cartCountBadge.textContent = String(totalQty);
        }
        if (cartSubtotalEl) {
            cartSubtotalEl.textContent = formatKsh(subtotal);
        }

        if (!cartItemsContainer || !cartCheckoutLink) {
            return;
        }

        cartItemsContainer.innerHTML = '';
        if (items.length === 0) {
            const emptyMsg = document.createElement('p');
            emptyMsg.className = 'text-secondary mb-0';
            emptyMsg.textContent = 'Your cart is empty. Add games, PCs, or accessories to order.';
            cartItemsContainer.appendChild(emptyMsg);
            cartCheckoutLink.setAttribute('aria-disabled', 'true');
            cartCheckoutLink.classList.add('disabled');
            cartCheckoutLink.href = '#';
            return;
        }

        cartCheckoutLink.removeAttribute('aria-disabled');
        cartCheckoutLink.classList.remove('disabled');
        cartCheckoutLink.href = 'checkout.php';

        items.forEach((item) => {
            const row = document.createElement('div');
            row.className = 'd-flex align-items-start justify-content-between gap-2 pb-3 mb-3 border-bottom';

            const info = document.createElement('div');
            info.className = 'flex-grow-1';

            const title = document.createElement('p');
            title.className = 'fw-semibold small mb-1';
            title.textContent = item.name;

            const price = document.createElement('p');
            price.className = 'text-secondary small mb-0';
            price.textContent = `${formatKsh(item.price)} x ${item.qty}`;

            info.appendChild(title);
            info.appendChild(price);

            const controls = document.createElement('div');
            controls.className = 'd-flex align-items-center gap-1';

            const decBtn = document.createElement('button');
            decBtn.type = 'button';
            decBtn.className = 'btn btn-outline-primary btn-sm btn-touch px-2';
            decBtn.textContent = '-';
            decBtn.setAttribute('aria-label', `Decrease quantity of ${item.name}`);
            decBtn.addEventListener('click', () => updateQty(item.id, -1, item.color));

            const incBtn = document.createElement('button');
            incBtn.type = 'button';
            incBtn.className = 'btn btn-outline-primary btn-sm btn-touch px-2';
            incBtn.textContent = '+';
            incBtn.setAttribute('aria-label', `Increase quantity of ${item.name}`);
            incBtn.addEventListener('click', () => updateQty(item.id, 1, item.color));

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn btn-link btn-sm text-danger px-2';
            removeBtn.textContent = 'Remove';
            removeBtn.setAttribute('aria-label', `Remove ${item.name} from cart`);
            removeBtn.addEventListener('click', () => removeItem(item.id, item.color));

            controls.appendChild(decBtn);
            controls.appendChild(incBtn);
            controls.appendChild(removeBtn);

            row.appendChild(info);
            row.appendChild(controls);
            cartItemsContainer.appendChild(row);
        });
    }

    function addToCart(product) {
        const items = loadCart();
        const itemColor = product.color || '';
        const existing = items.find((item) => item.id === product.id && (item.color || '') === itemColor);
        if (existing) {
            existing.qty += 1;
        } else {
            items.push({
                id: product.id,
                name: product.name,
                price: Number(product.price),
                image: product.image || '',
                color: itemColor,
                qty: 1,
            });
        }
        saveCart(items);
        renderCart();
        announce(`${product.name} added to cart.`);
    }

    function updateQty(id, delta, color) {
        const targetColor = color || '';
        const items = loadCart()
            .map((item) => (item.id === id && (item.color || '') === targetColor ? { ...item, qty: item.qty + delta } : item))
            .filter((item) => item.qty > 0);
        saveCart(items);
        renderCart();
    }

    function removeItem(id, color) {
        const targetColor = color || '';
        const items = loadCart().filter((item) => !(item.id === id && (item.color || '') === targetColor));
        saveCart(items);
        renderCart();
        announce('Item removed from cart.');
    }

    function openCart() {
        if (!cartDrawer || !cartBackdrop || !cartOpenBtn) {
            return;
        }
        renderCart();
        cartDrawer.hidden = false;
        cartBackdrop.hidden = false;
        cartOpenBtn.setAttribute('aria-expanded', 'true');
        if (cartCloseBtn) {
            cartCloseBtn.focus();
        }
    }

    function closeCart() {
        if (!cartDrawer || !cartBackdrop || !cartOpenBtn) {
            return;
        }
        cartDrawer.hidden = true;
        cartBackdrop.hidden = true;
        cartOpenBtn.setAttribute('aria-expanded', 'false');
        cartOpenBtn.focus();
    }

    document.addEventListener('click', (event) => {
        const btn = event.target.closest('.js-add-to-cart');
        if (!btn || btn.disabled) {
            return;
        }
        const product = {
            id: btn.dataset.productId || '',
            name: btn.dataset.productName || 'Product',
            price: Number(btn.dataset.productPrice || '0'),
            image: btn.dataset.productImage || '',
            color: btn.dataset.productColor || '',
        };
        if (!product.id) {
            return;
        }
        addToCart(product);

        const originalText = btn.textContent;
        btn.textContent = 'Added';
        window.setTimeout(() => {
            btn.textContent = originalText;
        }, 900);
    });

    if (cartOpenBtn) {
        cartOpenBtn.addEventListener('click', openCart);
    }
    if (cartCloseBtn) {
        cartCloseBtn.addEventListener('click', closeCart);
    }
    if (cartBackdrop) {
        cartBackdrop.addEventListener('click', closeCart);
    }
    if (cartClearBtn) {
        cartClearBtn.addEventListener('click', () => {
            saveCart([]);
            renderCart();
            announce('Cart cleared.');
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && cartDrawer && !cartDrawer.hidden) {
            closeCart();
        }
    });

    renderCart();

    // Home horizontal product rail scroll buttons
    document.querySelectorAll('.js-rail-prev, .js-rail-next').forEach((btn) => {
        btn.addEventListener('click', () => {
            const rail = document.getElementById(btn.dataset.rail || '');
            if (!rail) {
                return;
            }
            const dir = btn.classList.contains('js-rail-next') ? 1 : -1;
            const step = Math.max(260, Math.round(rail.clientWidth * 0.75));
            rail.scrollBy({ left: dir * step, behavior: 'smooth' });
        });
    });

    // Shop off-canvas filter drawer & instant progressive-enhanced filtering
    const filterSidebar = document.getElementById('shopFilterSidebar');
    const filterOpenBtn = document.getElementById('shopFilterOpenBtn');
    const filterCloseBtn = document.getElementById('shopFilterCloseBtn');
    const filterBackdrop = document.getElementById('shopFilterBackdrop');

    const closeFilterDrawer = () => {
        if (!filterSidebar) {
            return;
        }
        filterSidebar.classList.remove('is-open');
        if (filterBackdrop) {
            filterBackdrop.hidden = true;
        }
        if (filterOpenBtn) {
            filterOpenBtn.setAttribute('aria-expanded', 'false');
            filterOpenBtn.focus();
        }
    };

    if (filterOpenBtn && filterSidebar) {
        filterOpenBtn.addEventListener('click', () => {
            filterSidebar.classList.add('is-open');
            if (filterBackdrop) {
                filterBackdrop.hidden = false;
            }
            filterOpenBtn.setAttribute('aria-expanded', 'true');
            if (filterCloseBtn) {
                filterCloseBtn.focus();
            }
        });
    }
    if (filterCloseBtn) {
        filterCloseBtn.addEventListener('click', closeFilterDrawer);
    }
    if (filterBackdrop) {
        filterBackdrop.addEventListener('click', closeFilterDrawer);
    }
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && filterSidebar && filterSidebar.classList.contains('is-open')) {
            closeFilterDrawer();
        }
    });

    // Price slider sync
    const priceSlider = document.getElementById('filterPriceSlider');
    const maxPriceInput = document.getElementById('filterMaxPrice');
    const priceSliderValue = document.getElementById('filterPriceSliderValue');
    if (priceSlider && maxPriceInput && priceSliderValue) {
        priceSlider.addEventListener('input', () => {
            const val = Number(priceSlider.value);
            maxPriceInput.value = String(val);
            priceSliderValue.textContent = 'Ksh ' + val.toLocaleString('en-KE');
        });
    }

    // Instant Shop GET form & link updates without full page reload
    const shopFilterForm = document.getElementById('shopFilterForm');
    const shopSortForm = document.getElementById('shopSortForm');
    const shopSortSelect = document.getElementById('shopSortSelect');
    const shopResultsPane = document.getElementById('shopResultsPane');
    const shopResultsCount = document.getElementById('shopResultsCount');

    const fetchAndSwapShop = async (targetUrl, pushState) => {
        if (!shopResultsPane) {
            window.location.href = targetUrl;
            return;
        }
        try {
            const response = await fetch(targetUrl, { headers: { 'X-Requested-With': 'fetch' } });
            if (!response.ok) {
                window.location.href = targetUrl;
                return;
            }
            const html = await response.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nextPane = doc.getElementById('shopResultsPane');
            const nextCount = doc.getElementById('shopResultsCount');
            const nextSortForm = doc.getElementById('shopSortForm');
            const nextFilterForm = doc.getElementById('shopFilterForm');

            if (nextPane) {
                shopResultsPane.innerHTML = nextPane.innerHTML;
            }
            if (shopResultsCount && nextCount) {
                shopResultsCount.textContent = nextCount.textContent;
            }
            if (shopSortForm && nextSortForm) {
                shopSortForm.innerHTML = nextSortForm.innerHTML;
                const rewiredSort = document.getElementById('shopSortSelect');
                if (rewiredSort) {
                    rewiredSort.addEventListener('change', () => {
                        const params = new URLSearchParams(new FormData(shopSortForm));
                        fetchAndSwapShop('shop.php?' + params.toString(), true);
                    });
                }
            }
            if (shopFilterForm && nextFilterForm) {
                shopFilterForm.innerHTML = nextFilterForm.innerHTML;
            }
            if (pushState) {
                window.history.pushState({ shopUrl: targetUrl }, '', targetUrl);
            }
        } catch (err) {
            window.location.href = targetUrl;
        }
    };

    const submitShopFilterForm = () => {
        if (!shopFilterForm) {
            return;
        }
        const formData = new FormData(shopFilterForm);
        const params = new URLSearchParams();
        for (const [key, value] of formData.entries()) {
            if (String(value).trim() !== '') {
                params.append(key, String(value));
            }
        }
        const url = params.toString() ? 'shop.php?' + params.toString() : 'shop.php';
        fetchAndSwapShop(url, true);
    };

    if (shopFilterForm && shopResultsPane) {
        shopFilterForm.addEventListener('submit', (event) => {
            event.preventDefault();
            submitShopFilterForm();
        });
        shopFilterForm.addEventListener('change', (event) => {
            if (event.target.matches('input[type="checkbox"], input[type="radio"], input[type="range"], input[type="number"]')) {
                submitShopFilterForm();
            }
        });
    }

    if (shopSortSelect && shopSortForm && shopResultsPane) {
        shopSortSelect.addEventListener('change', () => {
            const params = new URLSearchParams(new FormData(shopSortForm));
            fetchAndSwapShop('shop.php?' + params.toString(), true);
        });
    }

    if (shopResultsPane) {
        shopResultsPane.addEventListener('click', (event) => {
            const link = event.target.closest('a.js-filter-chip, .pagination a.page-link');
            if (!link || !link.getAttribute('href')) {
                return;
            }
            event.preventDefault();
            fetchAndSwapShop(link.getAttribute('href'), true);
        });

        window.addEventListener('popstate', () => {
            fetchAndSwapShop(window.location.href, false);
        });
    }

    // Product Detail Page: Gallery thumbnails & Colour variant swatches
    const pdpMediaWrap = document.getElementById('pdpMainMediaWrap');
    if (pdpMediaWrap) {
        const setMainImage = (basePath, altText, width, height) => {
            if (!basePath) {
                const ph = document.createElement('div');
                ph.className = 'photo-coming-soon pdp-main-img';
                ph.setAttribute('role', 'img');
                ph.setAttribute('aria-label', altText || 'Photo coming soon');
                ph.innerHTML = '<svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10.5" r="1.5"/><path d="m21 15-5-5L5 19"/></svg><span>Photo coming soon</span>';
                pdpMediaWrap.replaceChildren(ph);
                return;
            }
            let img = document.getElementById('pdpMainImage');
            if (!img) {
                img = document.createElement('img');
                img.id = 'pdpMainImage';
                img.className = 'pdp-main-img';
                img.sizes = '(max-width: 991px) 100vw, 50vw';
                img.setAttribute('itemprop', 'image');
                pdpMediaWrap.replaceChildren(img);
            }
            img.src = basePath + '-800.webp';
            img.srcset = basePath + '-400.webp 400w, ' + basePath + '-800.webp 800w, ' + basePath + '-1200.webp 1200w';
            if (width) {
                img.width = Number(width);
            }
            if (height) {
                img.height = Number(height);
            }
            if (altText) {
                img.alt = altText;
            }
        };

        const thumbButtons = Array.from(document.querySelectorAll('.js-pdp-thumb'));
        thumbButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                thumbButtons.forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                setMainImage(btn.dataset.slug || '', btn.dataset.alt || '', btn.dataset.width, btn.dataset.height);
            });
        });

        const swatchButtons = Array.from(document.querySelectorAll('.js-pdp-swatch'));
        const colorNameEl = document.getElementById('pdpSelectedColorName');
        const priceEl = document.getElementById('pdpPriceDisplay');
        const memberPriceEl = document.getElementById('pdpMemberPriceDisplay');
        const stockBadgeEl = document.getElementById('pdpStockBadge');
        const addToCartBtn = document.getElementById('pdpAddToCartBtn');
        const waBtn = document.getElementById('pdpWhatsAppBtn');

        swatchButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                swatchButtons.forEach((b) => {
                    b.classList.remove('is-active');
                    b.setAttribute('aria-pressed', 'false');
                });
                btn.classList.add('is-active');
                btn.setAttribute('aria-pressed', 'true');

                const label = btn.dataset.colorLabel || '';
                const varPrice = Number(btn.dataset.variantPrice || '0');
                const varMember = Number(btn.dataset.variantMemberPrice || '0');
                const varStock = btn.dataset.variantStock || 'In Stock';
                const varImage = btn.dataset.variantImage || '';
                const varWidth = btn.dataset.variantWidth || '800';
                const varHeight = btn.dataset.variantHeight || '600';

                if (colorNameEl) {
                    colorNameEl.textContent = label;
                }
                const prodTitle = addToCartBtn ? addToCartBtn.dataset.productName : 'Product';
                setMainImage(varImage, prodTitle + ' in ' + label, varWidth, varHeight);
                if (priceEl && varPrice > 0) {
                    priceEl.textContent = 'Ksh ' + varPrice.toLocaleString('en-KE');
                }
                if (memberPriceEl && varMember > 0) {
                    memberPriceEl.textContent = 'Ksh ' + varMember.toLocaleString('en-KE');
                }
                if (stockBadgeEl) {
                    stockBadgeEl.textContent = varStock;
                }
                if (addToCartBtn) {
                    const baseName = (addToCartBtn.dataset.productName || '').replace(/\s*\([^)]*\)$/, '');
                    const variantName = baseName + ' (' + label + ')';
                    addToCartBtn.dataset.productPrice = String(varPrice);
                    addToCartBtn.dataset.productName = variantName;
                    addToCartBtn.dataset.productColor = label;
                    if (varImage) {
                        addToCartBtn.dataset.productImage = varImage;
                    }
                    if (waBtn) {
                        const phone = (document.getElementById('cartDrawer')?.dataset.whatsapp) || '254786178372';
                        const msg = 'Hello XGAMERtechnologies, I would like to order: ' + variantName + ' (Ksh ' + varPrice.toLocaleString('en-KE') + ').';
                        waBtn.href = 'https://wa.me/' + phone + '?text=' + encodeURIComponent(msg);
                    }
                }
            });
        });
    }

    // Privacy-friendly lazy OpenStreetMap embed
    document.querySelectorAll('.js-load-map-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const container = btn.closest('.js-map-container');
            if (!container) {
                return;
            }
            const src = container.dataset.mapSrc || '';
            const title = container.dataset.mapTitle || 'XGAMERtechnologies shop location map';
            if (!src) {
                return;
            }
            const iframe = document.createElement('iframe');
            iframe.src = src;
            iframe.title = title;
            iframe.loading = 'lazy';
            iframe.referrerPolicy = 'no-referrer-when-downgrade';
            iframe.className = 'shop-map-iframe';
            container.replaceChildren(iframe);
        });
    });

    // Services page: pre-select service when clicking "Book this service"
    const serviceSelect = document.getElementById('service-type');
    const serviceNameInput = document.getElementById('service-name');
    if (serviceSelect) {
        document.querySelectorAll('.js-book-service').forEach((btn) => {
            btn.addEventListener('click', () => {
                const chosen = btn.dataset.serviceName || '';
                if (chosen) {
                    serviceSelect.value = chosen;
                }
                if (serviceNameInput) {
                    window.setTimeout(() => serviceNameInput.focus({ preventScroll: true }), 250);
                }
            });
        });
    }
})();
