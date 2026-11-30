(function () {
    'use strict';

    const CART_KEY = 'xgamer_cart_v1';

    // Clear cart after confirmed order
    const confirmedSection = document.querySelector('[data-clear-cart="1"]');
    if (confirmedSection) {
        try {
            window.localStorage.removeItem(CART_KEY);
        } catch {
            // Ignore storage errors
        }
        const printBtn = document.getElementById('printReceiptBtn');
        if (printBtn) {
            printBtn.addEventListener('click', () => window.print());
        }
        return;
    }

    const workspace = document.getElementById('checkoutWorkspace');
    const emptyState = document.getElementById('checkoutEmptyState');
    if (!workspace) {
        return;
    }

    let catalog = {};
    let deliveryZones = {};
    let freeCbdThreshold = 15000;
    try {
        catalog = JSON.parse(workspace.dataset.catalog || '{}');
        deliveryZones = JSON.parse(workspace.dataset.delivery || '{}');
        freeCbdThreshold = Number(workspace.dataset.freeCbd || '15000');
    } catch {
        // Fallback to empty
    }

    const form = document.getElementById('checkoutForm');
    const cartJsonInput = document.getElementById('checkoutCartJson');
    const summaryItemsList = document.getElementById('summaryItemsList');
    const summarySubtotalEl = document.getElementById('summarySubtotal');
    const summaryDeliveryEl = document.getElementById('summaryDelivery');
    const summaryTotalEl = document.getElementById('summaryTotal');
    const mobileSummaryCount = document.getElementById('mobileSummaryCount');
    const mobileSummaryTotal = document.getElementById('mobileSummaryTotal');
    const mobileSummaryMount = document.getElementById('mobileSummaryMount');
    const desktopSummaryCard = document.getElementById('desktopSummaryCard');
    const placeOrderBtn = document.getElementById('placeOrderBtn');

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
            // Ignore quota errors
        }
    }

    function formatKsh(amount) {
        return 'Ksh ' + Number(amount).toLocaleString('en-KE');
    }

    function getSelectedFulfillment() {
        const checked = form.querySelector('input[name="fulfillment"]:checked');
        return checked ? checked.value : 'pickup';
    }

    function getSelectedZone() {
        const select = document.getElementById('co-zone');
        return select ? select.value : 'nairobi_cbd';
    }

    function computeDeliveryFee(subtotal) {
        if (getSelectedFulfillment() !== 'delivery') {
            return 0;
        }
        const zone = deliveryZones[getSelectedZone()];
        if (!zone) {
            return 0;
        }
        if (zone.free_above !== null && subtotal >= Number(zone.free_above)) {
            return 0;
        }
        return Number(zone.fee || 0);
    }

    function syncMobileSummaryMount() {
        if (!mobileSummaryMount || !desktopSummaryCard) {
            return;
        }
        const isMobile = window.innerWidth < 992;
        if (isMobile && desktopSummaryCard.parentElement !== mobileSummaryMount) {
            mobileSummaryMount.appendChild(desktopSummaryCard);
        } else if (!isMobile && desktopSummaryCard.parentElement === mobileSummaryMount) {
            const desktopCol = document.querySelector('.checkout-summary-col');
            if (desktopCol) {
                desktopCol.appendChild(desktopSummaryCard);
            }
        }
    }

    function renderSummary() {
        const items = loadCart();
        if (items.length === 0) {
            workspace.hidden = true;
            if (emptyState) {
                emptyState.hidden = false;
            }
            return;
        }

        workspace.hidden = false;
        if (emptyState) {
            emptyState.hidden = true;
        }

        let subtotal = 0;
        let totalQty = 0;
        const cleanPayload = [];
        summaryItemsList.innerHTML = '';

        items.forEach((item) => {
            const cat = catalog[item.id] || {};
            const unitPrice = Number(item.price || cat.price || 0);
            const qty = Math.max(1, Math.min(20, Number(item.qty || 1)));
            const imgBase = item.image || cat.image || '';
            const lineTotal = unitPrice * qty;
            subtotal += lineTotal;
            totalQty += qty;

            cleanPayload.push({
                id: item.id,
                qty: qty,
                color: item.color || '',
            });

            const li = document.createElement('li');
            li.className = 'checkout-summary-item';

            const thumbWrap = document.createElement('div');
            thumbWrap.className = 'checkout-summary-thumb';
            if (imgBase) {
                const img = document.createElement('img');
                img.src = imgBase + '-400.webp';
                img.alt = item.name || cat.name || 'Product';
                img.width = 56;
                img.height = 56;
                img.loading = 'lazy';
                thumbWrap.appendChild(img);
            }

            const info = document.createElement('div');
            info.className = 'checkout-summary-info';

            const title = document.createElement('p');
            title.className = 'fw-semibold small mb-0';
            title.textContent = item.name || cat.name || 'Product';
            info.appendChild(title);

            if (item.color) {
                const colorLine = document.createElement('p');
                colorLine.className = 'small text-secondary mb-0';
                colorLine.textContent = 'Colour: ' + item.color;
                info.appendChild(colorLine);
            }

            const unitLine = document.createElement('p');
            unitLine.className = 'small text-secondary mb-1';
            unitLine.textContent = formatKsh(unitPrice) + ' each';
            info.appendChild(unitLine);

            const controls = document.createElement('div');
            controls.className = 'checkout-qty-controls';

            const decBtn = document.createElement('button');
            decBtn.type = 'button';
            decBtn.className = 'checkout-qty-btn';
            decBtn.textContent = '-';
            decBtn.setAttribute('aria-label', 'Decrease quantity of ' + (item.name || 'item'));
            decBtn.addEventListener('click', () => updateCartQty(item.id, item.color || '', -1));

            const qtySpan = document.createElement('span');
            qtySpan.className = 'checkout-qty-val';
            qtySpan.textContent = String(qty);

            const incBtn = document.createElement('button');
            incBtn.type = 'button';
            incBtn.className = 'checkout-qty-btn';
            incBtn.textContent = '+';
            incBtn.setAttribute('aria-label', 'Increase quantity of ' + (item.name || 'item'));
            incBtn.addEventListener('click', () => updateCartQty(item.id, item.color || '', 1));

            const remBtn = document.createElement('button');
            remBtn.type = 'button';
            remBtn.className = 'btn btn-link btn-sm text-danger p-0 ms-2';
            remBtn.textContent = 'Remove';
            remBtn.addEventListener('click', () => removeCartItem(item.id, item.color || ''));

            controls.append(decBtn, qtySpan, incBtn, remBtn);
            info.appendChild(controls);

            const priceEl = document.createElement('span');
            priceEl.className = 'fw-semibold small text-nowrap';
            priceEl.textContent = formatKsh(lineTotal);

            li.append(thumbWrap, info, priceEl);
            summaryItemsList.appendChild(li);
        });

        const deliveryFee = computeDeliveryFee(subtotal);
        const total = subtotal + deliveryFee;

        if (cartJsonInput) {
            cartJsonInput.value = JSON.stringify(cleanPayload);
        }
        if (summarySubtotalEl) {
            summarySubtotalEl.textContent = formatKsh(subtotal);
        }
        if (summaryDeliveryEl) {
            summaryDeliveryEl.textContent = deliveryFee === 0 ? 'Free' : formatKsh(deliveryFee);
        }
        if (summaryTotalEl) {
            summaryTotalEl.textContent = formatKsh(total);
        }
        if (mobileSummaryCount) {
            mobileSummaryCount.textContent = String(totalQty);
        }
        if (mobileSummaryTotal) {
            mobileSummaryTotal.textContent = formatKsh(total);
        }
    }

    function updateCartQty(id, color, delta) {
        const items = loadCart()
            .map((item) =>
                item.id === id && (item.color || '') === color
                    ? { ...item, qty: Math.max(0, Math.min(20, Number(item.qty || 1) + delta)) }
                    : item
            )
            .filter((item) => item.qty > 0);
        saveCart(items);
        renderSummary();
    }

    function removeCartItem(id, color) {
        const items = loadCart().filter((item) => !(item.id === id && (item.color || '') === color));
        saveCart(items);
        renderSummary();
    }

    // Progressive step accordion
    const steps = Array.from(document.querySelectorAll('.checkout-step'));

    function setFieldError(input, errId, msg) {
        const errEl = document.getElementById(errId);
        if (msg) {
            input.classList.add('is-invalid');
            input.setAttribute('aria-invalid', 'true');
            input.setAttribute('aria-describedby', errId);
            if (errEl) {
                errEl.textContent = msg;
                errEl.classList.add('d-block');
            }
            return false;
        }
        input.classList.remove('is-invalid');
        input.removeAttribute('aria-invalid');
        input.removeAttribute('aria-describedby');
        if (errEl) {
            errEl.textContent = '';
            errEl.classList.remove('d-block');
        }
        return true;
    }

    function validateStep(stepNum) {
        if (stepNum === 1) {
            const nameIn = document.getElementById('co-name');
            const emailIn = document.getElementById('co-email');
            const phoneIn = document.getElementById('co-phone');
            let ok = true;
            if (!nameIn.value.trim() || nameIn.value.trim().length < 2) {
                ok = setFieldError(nameIn, 'co-name-err', 'Please enter your full name (at least 2 characters).') && ok;
            } else {
                setFieldError(nameIn, 'co-name-err', '');
            }
            if (!emailIn.value.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailIn.value.trim())) {
                ok = setFieldError(emailIn, 'co-email-err', 'Please enter a valid email address.') && ok;
            } else {
                setFieldError(emailIn, 'co-email-err', '');
            }
            if (!/^(?:\+?254|0)[17][0-9\s\-]{7,12}$/.test(phoneIn.value.trim())) {
                ok = setFieldError(phoneIn, 'co-phone-err', 'Please enter a valid Kenyan phone number (e.g. 0712 345 678).') && ok;
            } else {
                setFieldError(phoneIn, 'co-phone-err', '');
            }
            return ok;
        }
        if (stepNum === 2 && getSelectedFulfillment() === 'delivery') {
            const addrIn = document.getElementById('co-address');
            if (!addrIn.value.trim() || addrIn.value.trim().length < 5) {
                return setFieldError(addrIn, 'co-address-err', 'Please enter your street, building, or estate for delivery.');
            }
            setFieldError(addrIn, 'co-address-err', '');
        }
        return true;
    }

    function getStepPreview(stepNum) {
        if (stepNum === 1) {
            const name = document.getElementById('co-name').value.trim();
            const phone = document.getElementById('co-phone').value.trim();
            return name + ' · ' + phone;
        }
        if (stepNum === 2) {
            if (getSelectedFulfillment() === 'pickup') {
                return 'Pick up at Shop 501, Veteran House (Free)';
            }
            const zoneSelect = document.getElementById('co-zone');
            const zoneText = zoneSelect.options[zoneSelect.selectedIndex]?.text.split('—')[0].trim() || '';
            return 'Delivery to ' + document.getElementById('co-address').value.trim() + ' (' + zoneText + ')';
        }
        if (stepNum === 3) {
            const selected = form.querySelector('input[name="payment_method"]:checked');
            const label = selected?.closest('label')?.querySelector('strong')?.textContent || 'M-Pesa';
            return label;
        }
        return '';
    }

    function openStep(targetStep) {
        steps.forEach((sec) => {
            const num = Number(sec.dataset.step);
            const body = sec.querySelector('.checkout-step-body');
            const editBtn = sec.querySelector('.js-step-edit');
            const preview = sec.querySelector('.js-step-preview');
            const isTarget = num === targetStep;

            sec.classList.toggle('is-open', isTarget);
            if (body) {
                body.hidden = !isTarget;
            }
            if (num < targetStep) {
                if (editBtn) editBtn.hidden = false;
                if (preview) {
                    preview.textContent = getStepPreview(num);
                    preview.hidden = false;
                }
            } else {
                if (editBtn) editBtn.hidden = true;
                if (preview) preview.hidden = true;
            }
        });
    }

    document.querySelectorAll('.js-step-next').forEach((btn) => {
        btn.addEventListener('click', () => {
            const nextStep = Number(btn.dataset.next);
            const currentStep = nextStep - 1;
            if (validateStep(currentStep)) {
                openStep(nextStep);
                const targetSec = form.querySelector(`.checkout-step[data-step="${nextStep}"]`);
                const firstFocus = targetSec?.querySelector('input:not([type="hidden"]), select, button');
                if (firstFocus) {
                    firstFocus.focus();
                }
            }
        });
    });

    document.querySelectorAll('.js-step-edit').forEach((btn) => {
        btn.addEventListener('click', () => {
            openStep(Number(btn.dataset.step));
        });
    });

    const deliveryFields = document.getElementById('deliveryAddressFields');
    form.querySelectorAll('input[name="fulfillment"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            if (deliveryFields) {
                deliveryFields.hidden = getSelectedFulfillment() !== 'delivery';
            }
            renderSummary();
        });
    });

    const zoneSelect = document.getElementById('co-zone');
    if (zoneSelect) {
        zoneSelect.addEventListener('change', renderSummary);
    }

    // If server returned errors, open the step with the first invalid field
    const firstServerInvalid = form.querySelector('.is-invalid');
    if (firstServerInvalid) {
        const errStep = firstServerInvalid.closest('.checkout-step');
        if (errStep) {
            openStep(Number(errStep.dataset.step));
        }
    }

    form.addEventListener('submit', (event) => {
        if (!validateStep(1) || !validateStep(2)) {
            event.preventDefault();
            const firstErr = form.querySelector('.is-invalid');
            if (firstErr) {
                const errStep = firstErr.closest('.checkout-step');
                if (errStep) {
                    openStep(Number(errStep.dataset.step));
                }
                firstErr.focus();
            }
            return;
        }
        renderSummary();
        if (placeOrderBtn) {
            placeOrderBtn.disabled = true;
            placeOrderBtn.textContent = 'Placing order...';
        }
    });

    syncMobileSummaryMount();
    window.addEventListener('resize', syncMobileSummaryMount);
    renderSummary();
})();
