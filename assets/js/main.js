(function () {
    'use strict';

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

        const whatsappDigits = (cartDrawer && cartDrawer.dataset.whatsapp) || '254786178372';
        const lines = items.map(
            (item) => `- ${item.name} x${item.qty} (${formatKsh(item.price * item.qty)})`
        );
        const message = `Hello XGAMERtechnologies, I would like to order:\n${lines.join('\n')}\nTotal: ${formatKsh(subtotal)}`;
        cartCheckoutLink.href = `https://wa.me/${whatsappDigits}?text=${encodeURIComponent(message)}`;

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
            decBtn.addEventListener('click', () => updateQty(item.id, -1));

            const incBtn = document.createElement('button');
            incBtn.type = 'button';
            incBtn.className = 'btn btn-outline-primary btn-sm btn-touch px-2';
            incBtn.textContent = '+';
            incBtn.setAttribute('aria-label', `Increase quantity of ${item.name}`);
            incBtn.addEventListener('click', () => updateQty(item.id, 1));

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn btn-link btn-sm text-danger px-2';
            removeBtn.textContent = 'Remove';
            removeBtn.setAttribute('aria-label', `Remove ${item.name} from cart`);
            removeBtn.addEventListener('click', () => removeItem(item.id));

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
        const existing = items.find((item) => item.id === product.id);
        if (existing) {
            existing.qty += 1;
        } else {
            items.push({
                id: product.id,
                name: product.name,
                price: Number(product.price),
                qty: 1,
            });
        }
        saveCart(items);
        renderCart();
        announce(`${product.name} added to cart.`);
    }

    function updateQty(id, delta) {
        const items = loadCart()
            .map((item) => (item.id === id ? { ...item, qty: item.qty + delta } : item))
            .filter((item) => item.qty > 0);
        saveCart(items);
        renderCart();
    }

    function removeItem(id) {
        const items = loadCart().filter((item) => item.id !== id);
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

    document.querySelectorAll('.js-add-to-cart').forEach((btn) => {
        btn.addEventListener('click', function () {
            const product = {
                id: btn.dataset.productId || '',
                name: btn.dataset.productName || 'Product',
                price: Number(btn.dataset.productPrice || '0'),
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
})();
