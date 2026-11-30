(function () {
    'use strict';

    const configEl = document.getElementById('pcBuilderConfig');
    if (!configEl) {
        return;
    }

    let config;
    try {
        config = JSON.parse(configEl.textContent || '{}');
    } catch (_err) {
        return;
    }

    const products = config.products || {};
    const steps = Array.isArray(config.steps) ? config.steps : [];
    const presets = Array.isArray(config.presets) ? config.presets : [];
    const nicheFiltersConfig = config.nicheFilters || {};
    const whatsappDigits = String(config.whatsapp || '').replace(/\D+/g, '');
    const assemblyFee = Number(config.assemblyFee || 0);
    const STORAGE_KEY = 'xg_pc_builder_v1';
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // DOM references
    const stepTracker = document.getElementById('builderStepTracker');
    const compatBanner = document.getElementById('builderCompatBanner');
    const stepTitleEl = document.getElementById('builderStepTitle');
    const stepOptBadgeEl = document.getElementById('builderStepOptionalBadge');
    const stepDescEl = document.getElementById('builderStepDesc');
    const clearStepBtn = document.getElementById('builderClearStepBtn');
    const brandSelect = document.getElementById('builderFilterBrand');
    const maxPriceInput = document.getElementById('builderFilterMaxPrice');
    const nicheWrap = document.getElementById('builderNicheFiltersWrap');
    const sortSelect = document.getElementById('builderSortSelect');
    const extrasCatRow = document.getElementById('builderExtrasCatRow');
    const gridLegendEl = document.getElementById('builderGridLegend');
    const partsGridEl = document.getElementById('builderPartsGrid');
    const prevStepBtn = document.getElementById('builderPrevStepBtn');
    const nextStepBtn = document.getElementById('builderNextStepBtn');
    const stepCounterEl = document.getElementById('builderStepCounter');

    const summaryPanel = document.getElementById('builderSummaryPanel');
    const summaryBackdrop = document.getElementById('builderSummaryBackdrop');
    const mobileOpenBtn = document.getElementById('builderMobileOpenBtn');
    const sheetCloseBtn = document.getElementById('builderSheetCloseBtn');
    const mobileMetaEl = document.getElementById('builderMobileMeta');
    const mobileTotalEl = document.getElementById('builderMobileTotal');

    const partCountLabel = document.getElementById('builderPartCountLabel');
    const visualCaseName = document.getElementById('builderVisualCaseName');
    const powerSummaryEl = document.getElementById('builderPowerSummary');
    const summaryCompatEl = document.getElementById('builderSummaryCompat');
    const summaryListEl = document.getElementById('buildSummaryList');
    const subtotalEl = document.getElementById('buildSubtotalAmount');
    const totalEl = document.getElementById('buildTotalAmount');
    const whatsappLink = document.getElementById('sendBuildWhatsApp');
    const shareBtn = document.getElementById('shareBuildBtn');
    const printBtn = document.getElementById('printBuildBtn');
    const resetBtn = document.getElementById('resetBuildBtn');
    const resetConfirmBar = document.getElementById('resetConfirmBar');
    const resetYesBtn = document.getElementById('resetConfirmYesBtn');
    const resetNoBtn = document.getElementById('resetConfirmNoBtn');
    const liveAnnouncer = document.getElementById('builderLiveAnnouncer');
    const shareNoticeEl = document.getElementById('builderShareNotice');

    const presetButtons = Array.from(document.querySelectorAll('[data-preset-id]'));

    // Application State
    let activeStepIdx = 0;
    let activePresetId = null;
    let lastAddedSlot = null;
    const stepMap = new Map(steps.map((s, i) => [s.key, { step: s, index: i }]));

    const state = {
        build: {
            case: null,
            cpu: null,
            motherboard: null,
            gpu: null,
            ram: null,
            storage: null,
            psu: null,
            cooling: null,
            extras: [],
        },
        colors: {},
        filters: {
            brand: '',
            maxPrice: '',
            sort: 'featured',
            extrasCat: 'all',
            niche: {},
        },
    };

    function formatKsh(amount) {
        return 'Ksh ' + Number(amount || 0).toLocaleString('en-US');
    }

    function announce(msg) {
        if (!liveAnnouncer) {
            return;
        }
        liveAnnouncer.textContent = '';
        window.requestAnimationFrame(function () {
            liveAnnouncer.textContent = msg;
        });
    }

    function isValidProductForStep(productId, stepKey) {
        const prod = products[productId];
        const entry = stepMap.get(stepKey);
        if (!prod || !entry) {
            return false;
        }
        const step = entry.step;
        if (step.categories && Array.isArray(step.categories)) {
            return step.categories.includes(prod.category);
        }
        return prod.category === step.category;
    }

    function getProductPrice(productId) {
        const prod = products[productId];
        if (!prod) {
            return 0;
        }
        const chosenColor = state.colors[productId];
        if (chosenColor && prod.variants && prod.variants[chosenColor]) {
            return Number(prod.variants[chosenColor].price || prod.price || 0);
        }
        return Number(prod.price || 0);
    }

    function getProductDisplayMedia(productId) {
        const prod = products[productId];
        if (!prod) {
            return { src: '', srcset: '', alt: '' };
        }
        const chosenColor = state.colors[productId];
        if (chosenColor && prod.variants && prod.variants[chosenColor]) {
            const v = prod.variants[chosenColor];
            return {
                src: v.src || '',
                srcset: v.srcset || '',
                alt: v.alt || prod.alt || prod.name,
            };
        }
        return {
            src: prod.image_src || '',
            srcset: prod.image_srcset || '',
            alt: prod.alt || prod.name,
        };
    }

    function getProductColorLabel(productId) {
        const prod = products[productId];
        const chosenColor = state.colors[productId];
        if (prod && chosenColor && prod.variants && prod.variants[chosenColor]) {
            return prod.variants[chosenColor].label || '';
        }
        return '';
    }

    function sanitizeBuildPayload(rawBuild, rawColors) {
        const cleanBuild = {
            case: null,
            cpu: null,
            motherboard: null,
            gpu: null,
            ram: null,
            storage: null,
            psu: null,
            cooling: null,
            extras: [],
        };
        const cleanColors = {};

        if (rawBuild && typeof rawBuild === 'object') {
            steps.forEach(function (step) {
                const key = step.key;
                if (key === 'extras') {
                    if (Array.isArray(rawBuild.extras)) {
                        rawBuild.extras.forEach(function (pid) {
                            if (typeof pid === 'string' && isValidProductForStep(pid, 'extras') && !cleanBuild.extras.includes(pid)) {
                                cleanBuild.extras.push(pid);
                            }
                        });
                    }
                } else if (typeof rawBuild[key] === 'string' && isValidProductForStep(rawBuild[key], key)) {
                    cleanBuild[key] = rawBuild[key];
                }
            });
        }

        if (rawColors && typeof rawColors === 'object') {
            Object.keys(rawColors).forEach(function (pid) {
                const col = rawColors[pid];
                const prod = products[pid];
                if (prod && typeof col === 'string' && prod.variants && prod.variants[col]) {
                    cleanColors[pid] = col;
                }
            });
        }

        return { build: cleanBuild, colors: cleanColors };
    }

    function loadInitialState() {
        if (config.hasShareParam) {
            const cleaned = sanitizeBuildPayload(config.initialBuild, config.initialColors);
            state.build = cleaned.build;
            state.colors = cleaned.colors;
            saveToSession();
            return;
        }
        try {
            const raw = window.sessionStorage.getItem(STORAGE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                const cleaned = sanitizeBuildPayload(parsed.build, parsed.colors);
                state.build = cleaned.build;
                state.colors = cleaned.colors;
            }
        } catch (_err) {
            // Ignore storage errors
        }
    }

    function saveToSession() {
        try {
            window.sessionStorage.setItem(STORAGE_KEY, JSON.stringify({
                build: state.build,
                colors: state.colors,
            }));
        } catch (_err) {
            // Ignore storage quota errors
        }
    }

    function computePowerEstimate(buildObj) {
        const cpu = buildObj.cpu ? products[buildObj.cpu] : null;
        const gpu = buildObj.gpu ? products[buildObj.gpu] : null;
        const hasCoreParts = Boolean(cpu || gpu || buildObj.motherboard);
        const cpuTdp = cpu && cpu.meta ? Number(cpu.meta.tdp || 65) : 0;
        const gpuTdp = gpu && gpu.meta ? Number(gpu.meta.tdp || 0) : 0;
        const baseOverhead = hasCoreParts ? 85 : 0;
        const estimatedLoad = cpuTdp + gpuTdp + baseOverhead;
        const gpuRecPsu = gpu && gpu.meta ? Number(gpu.meta.rec_psu_w || 0) : 0;
        const calcRec = estimatedLoad > 0 ? Math.ceil((estimatedLoad * 1.25) / 50) * 50 : 0;
        const recommendedPsu = Math.max(gpuRecPsu, calcRec);
        return { estimatedLoad: estimatedLoad, recommendedPsu: recommendedPsu };
    }

    function evaluateCompatibility(buildObj) {
        const issues = [];
        const pcCase = buildObj.case ? products[buildObj.case] : null;
        const cpu = buildObj.cpu ? products[buildObj.cpu] : null;
        const mb = buildObj.motherboard ? products[buildObj.motherboard] : null;
        const gpu = buildObj.gpu ? products[buildObj.gpu] : null;
        const ram = buildObj.ram ? products[buildObj.ram] : null;
        const psu = buildObj.psu ? products[buildObj.psu] : null;
        const cooler = buildObj.cooling ? products[buildObj.cooling] : null;

        // 1. CPU socket vs Motherboard socket
        if (cpu && mb && cpu.meta.socket && mb.meta.socket && cpu.meta.socket !== mb.meta.socket) {
            issues.push({
                id: 'cpu-mb-socket',
                message: 'CPU socket (' + cpu.meta.socket + ') does not match Motherboard socket (' + mb.meta.socket + ').',
                fixStep: 'motherboard',
                fixLabel: 'Fix in Motherboard',
                steps: ['cpu', 'motherboard'],
            });
        }

        // 2. Memory type vs Motherboard memory type
        if (ram && mb && ram.meta.memory_type && mb.meta.memory_type && ram.meta.memory_type !== mb.meta.memory_type) {
            issues.push({
                id: 'ram-mb-type',
                message: 'Memory (' + ram.meta.memory_type + ') is incompatible with Motherboard (' + mb.meta.memory_type + ').',
                fixStep: 'ram',
                fixLabel: 'Fix in Memory',
                steps: ['ram', 'motherboard'],
            });
        }

        // 3. Case form factor vs Motherboard form factor
        if (pcCase && mb && Array.isArray(pcCase.meta.supported_form_factors) && mb.meta.form_factor) {
            if (!pcCase.meta.supported_form_factors.includes(mb.meta.form_factor)) {
                issues.push({
                    id: 'case-mb-ff',
                    message: mb.meta.form_factor + ' motherboard does not fit ' + pcCase.name + ' (' + pcCase.meta.supported_form_factors.join(' / ') + ').',
                    fixStep: 'case',
                    fixLabel: 'Fix in Case',
                    steps: ['case', 'motherboard'],
                });
            }
        }

        // 4. GPU length vs Case clearance
        if (pcCase && gpu && pcCase.meta.max_gpu_mm && gpu.meta.length_mm && gpu.meta.length_mm > pcCase.meta.max_gpu_mm) {
            issues.push({
                id: 'case-gpu-len',
                message: 'GPU length (' + gpu.meta.length_mm + ' mm) exceeds case max clearance (' + pcCase.meta.max_gpu_mm + ' mm).',
                fixStep: 'gpu',
                fixLabel: 'Fix in Graphics Card',
                steps: ['case', 'gpu'],
            });
        }

        // 5. Cooler height vs Case clearance (for air coolers)
        if (pcCase && cooler && pcCase.meta.max_cooler_mm && cooler.meta.cooler_type === 'Air Tower' && cooler.meta.height_mm > pcCase.meta.max_cooler_mm) {
            issues.push({
                id: 'case-cooler-ht',
                message: 'Cooler height (' + cooler.meta.height_mm + ' mm) exceeds case max clearance (' + pcCase.meta.max_cooler_mm + ' mm).',
                fixStep: 'cooling',
                fixLabel: 'Fix in Cooling',
                steps: ['case', 'cooling'],
            });
        }

        // 6. PSU wattage vs Estimated load / Recommended PSU
        const power = computePowerEstimate(buildObj);
        if (psu && power.recommendedPsu > 0 && psu.meta.wattage < power.recommendedPsu) {
            issues.push({
                id: 'psu-wattage',
                message: 'PSU (' + psu.meta.wattage + 'W) is below recommended ' + power.recommendedPsu + 'W for this build (est. load ' + power.estimatedLoad + 'W).',
                fixStep: 'psu',
                fixLabel: 'Fix in Power Supply',
                steps: ['psu'],
            });
        }

        return { issues: issues, power: power };
    }

    function getCandidateConflictReason(stepKey, candidate) {
        if (stepKey === 'extras') {
            return '';
        }
        const hypothetical = Object.assign({}, state.build);
        hypothetical[stepKey] = candidate.id;
        const result = evaluateCompatibility(hypothetical);
        const relevant = result.issues.find(function (iss) {
            return iss.steps.includes(stepKey);
        });
        return relevant ? relevant.message : '';
    }

    function getStepProducts(step) {
        const list = [];
        Object.keys(products).forEach(function (pid) {
            const prod = products[pid];
            if (step.categories && Array.isArray(step.categories)) {
                if (step.categories.includes(prod.category)) {
                    list.push(prod);
                }
            } else if (prod.category === step.category) {
                list.push(prod);
            }
        });
        return list;
    }

    function populateStepFilterControls(step) {
        const stepProducts = getStepProducts(step);

        // Brands
        const brands = Array.from(new Set(stepProducts.map((p) => p.brand).filter(Boolean))).sort();
        brandSelect.textContent = '';
        const allOpt = document.createElement('option');
        allOpt.value = '';
        allOpt.textContent = 'All brands';
        brandSelect.appendChild(allOpt);
        brands.forEach(function (b) {
            const opt = document.createElement('option');
            opt.value = b;
            opt.textContent = b;
            brandSelect.appendChild(opt);
        });
        brandSelect.value = brands.includes(state.filters.brand) ? state.filters.brand : '';
        state.filters.brand = brandSelect.value;

        // Niche filters
        nicheWrap.textContent = '';
        const stepNiche = nicheFiltersConfig[step.key] || {};
        const nicheKeys = Object.keys(stepNiche).slice(0, 2);
        nicheKeys.forEach(function (nKey) {
            const meta = stepNiche[nKey];
            const col = document.createElement('div');
            col.className = 'flex-grow-1';

            const lbl = document.createElement('label');
            lbl.className = 'form-label small text-secondary mb-1';
            lbl.setAttribute('for', 'builderNiche_' + nKey);
            lbl.textContent = meta.label;

            const sel = document.createElement('select');
            sel.id = 'builderNiche_' + nKey;
            sel.className = 'form-select form-select-sm builder-filter-control';

            const anyOpt = document.createElement('option');
            anyOpt.value = '';
            anyOpt.textContent = 'All';
            sel.appendChild(anyOpt);

            meta.values.forEach(function (val) {
                const o = document.createElement('option');
                o.value = val;
                o.textContent = val;
                sel.appendChild(o);
            });

            sel.value = state.filters.niche[nKey] || '';
            sel.addEventListener('change', function () {
                state.filters.niche[nKey] = sel.value;
                renderPartsGrid();
            });

            col.appendChild(lbl);
            col.appendChild(sel);
            nicheWrap.appendChild(col);
        });

        // Extras category pills
        extrasCatRow.textContent = '';
        if (step.key === 'extras' && Array.isArray(step.categories)) {
            extrasCatRow.hidden = false;
            const cats = [{ slug: 'all', label: 'All Extras' }].concat(
                step.categories.map(function (cSlug) {
                    const first = stepProducts.find((p) => p.category === cSlug);
                    return { slug: cSlug, label: first ? first.category_label : cSlug };
                })
            );
            cats.forEach(function (c) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'builder-extras-cat-pill' + (state.filters.extrasCat === c.slug ? ' is-active' : '');
                btn.textContent = c.label;
                btn.addEventListener('click', function () {
                    state.filters.extrasCat = c.slug;
                    populateStepFilterControls(step);
                    renderPartsGrid();
                });
                extrasCatRow.appendChild(btn);
            });
        } else {
            extrasCatRow.hidden = true;
        }
    }

    function filterAndSortStepProducts(step) {
        let items = getStepProducts(step);
        const maxP = state.filters.maxPrice !== '' ? Number(state.filters.maxPrice) : null;

        items = items.filter(function (p) {
            if (step.key === 'extras' && state.filters.extrasCat !== 'all' && p.category !== state.filters.extrasCat) {
                return false;
            }
            if (state.filters.brand && p.brand !== state.filters.brand) {
                return false;
            }
            if (maxP !== null && !Number.isNaN(maxP) && maxP > 0 && getProductPrice(p.id) > maxP) {
                return false;
            }
            for (const nKey of Object.keys(state.filters.niche)) {
                const wanted = state.filters.niche[nKey];
                if (wanted && String((p.niche && p.niche[nKey]) || '') !== wanted) {
                    return false;
                }
            }
            return true;
        });

        const sortKey = state.filters.sort || 'featured';
        items.sort(function (a, b) {
            if (sortKey === 'price-asc') {
                return getProductPrice(a.id) - getProductPrice(b.id);
            }
            if (sortKey === 'price-desc') {
                return getProductPrice(b.id) - getProductPrice(a.id);
            }
            if (sortKey === 'rating-desc') {
                return (b.rating || 0) - (a.rating || 0);
            }
            if (sortKey === 'newest') {
                return String(b.created_at || '').localeCompare(String(a.created_at || ''));
            }
            if (sortKey === 'bestselling') {
                return (b.sales_count || 0) - (a.sales_count || 0);
            }
            if (sortKey === 'name-asc') {
                return a.name.localeCompare(b.name);
            }
            return (b.featured ? 1 : 0) - (a.featured ? 1 : 0);
        });

        return items;
    }

    function createCheckSvg() {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('width', '16');
        svg.setAttribute('height', '16');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2.5');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');
        const poly = document.createElementNS('http://www.w3.org/2000/svg', 'polyline');
        poly.setAttribute('points', '20 6 9 17 4 12');
        svg.appendChild(poly);
        return svg;
    }

    function createWarnSvg() {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('width', '16');
        svg.setAttribute('height', '16');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');
        const tri = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        tri.setAttribute('d', 'M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z');
        const l1 = document.createElementNS('http://www.w3.org/2000/svg', 'line');
        l1.setAttribute('x1', '12');
        l1.setAttribute('y1', '9');
        l1.setAttribute('x2', '12');
        l1.setAttribute('y2', '13');
        const l2 = document.createElementNS('http://www.w3.org/2000/svg', 'line');
        l2.setAttribute('x1', '12');
        l2.setAttribute('y1', '17');
        l2.setAttribute('x2', '12.01');
        l2.setAttribute('y2', '17');
        svg.appendChild(tri);
        svg.appendChild(l1);
        svg.appendChild(l2);
        return svg;
    }

    function createPlaceholderEl(label) {
        const wrap = document.createElement('div');
        wrap.className = 'photo-coming-soon w-100 h-100';
        wrap.setAttribute('role', 'img');
        wrap.setAttribute('aria-label', label);
        const span = document.createElement('span');
        span.textContent = 'Photo coming soon';
        wrap.appendChild(span);
        return wrap;
    }

    function renderPartsGrid() {
        const step = steps[activeStepIdx];
        if (!step) {
            return;
        }
        const items = filterAndSortStepProducts(step);
        partsGridEl.textContent = '';

        if (items.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'surface-card p-4 text-center text-secondary';
            empty.textContent = 'No components match your current filters. Try clearing brand or price filters.';
            partsGridEl.appendChild(empty);
            return;
        }

        items.forEach(function (prod) {
            const isSelected = step.key === 'extras'
                ? state.build.extras.includes(prod.id)
                : state.build[step.key] === prod.id;
            const conflictReason = getCandidateConflictReason(step.key, prod);
            const media = getProductDisplayMedia(prod.id);
            const price = getProductPrice(prod.id);

            const card = document.createElement('article');
            card.className = 'builder-part-card'
                + (isSelected ? ' is-selected' : '')
                + (conflictReason ? ' is-incompatible' : '');

            // Image tile
            const tile = document.createElement('div');
            tile.className = 'builder-card-tile';
            if (media.src) {
                const img = document.createElement('img');
                img.src = media.src;
                if (media.srcset) {
                    img.srcset = media.srcset;
                }
                img.sizes = '(max-width: 767px) 80vw, 240px';
                img.alt = media.alt;
                img.width = 400;
                img.height = 400;
                img.loading = 'lazy';
                img.decoding = 'async';
                img.className = 'builder-card-img';
                tile.appendChild(img);
            } else {
                tile.appendChild(createPlaceholderEl(prod.name + ' photo coming soon'));
            }
            card.appendChild(tile);

            // Body
            const body = document.createElement('div');
            body.className = 'builder-card-body';

            // Top row: Brand + Stock badge
            const topMeta = document.createElement('div');
            topMeta.className = 'd-flex align-items-center justify-content-between gap-2 mb-1';
            const brandSpan = document.createElement('span');
            brandSpan.className = 'small text-secondary fw-semibold';
            brandSpan.textContent = prod.brand || prod.category_label;

            const stockBadge = document.createElement('span');
            const isOut = prod.availability === 'out-of-stock';
            const isPre = prod.availability === 'pre-order' || prod.stock === 'Low Stock';
            stockBadge.className = 'badge rounded-pill ' + (isOut ? 'badge-stock-out' : (isPre ? 'badge-condition-refurb' : 'badge-condition-new'));
            stockBadge.textContent = prod.stock;
            topMeta.appendChild(brandSpan);
            topMeta.appendChild(stockBadge);
            body.appendChild(topMeta);

            // Title
            const titleEl = document.createElement('h3');
            titleEl.className = 'h6 fw-bold mb-2';
            titleEl.textContent = prod.name;
            body.appendChild(titleEl);

            // Key specs
            if (Array.isArray(prod.specs_pills) && prod.specs_pills.length > 0) {
                const specList = document.createElement('div');
                specList.className = 'builder-spec-list';
                prod.specs_pills.forEach(function (sp) {
                    const pill = document.createElement('span');
                    pill.className = 'builder-spec-pill';
                    pill.textContent = sp;
                    specList.appendChild(pill);
                });
                body.appendChild(specList);
            }

            // Color variant swatches
            const variantKeys = prod.variants ? Object.keys(prod.variants) : [];
            if (variantKeys.length > 1) {
                const swatchRow = document.createElement('div');
                swatchRow.className = 'builder-swatch-row';
                const currentColor = state.colors[prod.id] || variantKeys[0];

                variantKeys.forEach(function (colKey) {
                    const vData = prod.variants[colKey];
                    const swBtn = document.createElement('button');
                    swBtn.type = 'button';
                    swBtn.className = 'builder-swatch-btn' + (currentColor === colKey ? ' is-active' : '');
                    swBtn.style.backgroundColor = vData.hex || '#1e293b';
                    swBtn.setAttribute('aria-label', prod.name + ' colour: ' + vData.label);
                    swBtn.setAttribute('aria-pressed', String(currentColor === colKey));
                    swBtn.title = vData.label;
                    swBtn.addEventListener('click', function () {
                        state.colors[prod.id] = colKey;
                        saveToSession();
                        renderPartsGrid();
                        renderSummary();
                        announce(prod.name + ' colour changed to ' + vData.label);
                    });
                    swatchRow.appendChild(swBtn);
                });
                body.appendChild(swatchRow);
            }

            // Conflict warning
            if (conflictReason) {
                const warnBox = document.createElement('div');
                warnBox.className = 'builder-conflict-note';
                warnBox.appendChild(createWarnSvg());
                const warnText = document.createElement('span');
                warnText.textContent = conflictReason;
                warnBox.appendChild(warnText);
                body.appendChild(warnBox);
            }

            // Price
            const priceEl = document.createElement('p');
            priceEl.className = 'h6 fw-bold text-dark mb-3 mt-auto tabular-nums';
            priceEl.textContent = formatKsh(price);
            body.appendChild(priceEl);

            // Actions row: Select + View details
            const actionsRow = document.createElement('div');
            actionsRow.className = 'd-flex align-items-center gap-2';

            const selectBtn = document.createElement('button');
            selectBtn.type = 'button';
            selectBtn.className = 'btn btn-sm flex-grow-1 builder-select-btn '
                + (isSelected ? 'btn-primary' : 'btn-outline-primary');
            selectBtn.setAttribute('aria-pressed', String(isSelected));
            if (isSelected) {
                selectBtn.appendChild(createCheckSvg());
                const txt = document.createElement('span');
                txt.textContent = step.key === 'extras' ? 'Selected (Remove)' : 'Selected';
                selectBtn.appendChild(txt);
            } else {
                selectBtn.textContent = step.key === 'extras' ? 'Add extra' : 'Select part';
            }

            selectBtn.addEventListener('click', function () {
                selectPart(step.key, prod.id);
            });

            const detailsLink = document.createElement('a');
            detailsLink.href = prod.url;
            detailsLink.target = '_blank';
            detailsLink.rel = 'noopener noreferrer';
            detailsLink.className = 'builder-details-link';
            detailsLink.textContent = 'View details';

            actionsRow.appendChild(selectBtn);
            actionsRow.appendChild(detailsLink);
            body.appendChild(actionsRow);

            card.appendChild(body);
            partsGridEl.appendChild(card);
        });
    }

    function hideShareNotice() {
        if (shareNoticeEl) {
            shareNoticeEl.hidden = true;
        }
    }

    function selectPart(stepKey, productId) {
        activePresetId = null;
        hideShareNotice();
        if (stepKey === 'extras') {
            const idx = state.build.extras.indexOf(productId);
            if (idx >= 0) {
                state.build.extras.splice(idx, 1);
                announce('Removed ' + products[productId].name + ' from extras.');
            } else {
                state.build.extras.push(productId);
                lastAddedSlot = 'storage';
                announce('Added ' + products[productId].name + ' to extras.');
            }
        } else {
            state.build[stepKey] = productId;
            lastAddedSlot = stepKey;
            announce('Selected ' + products[productId].name + '.');
        }
        saveToSession();
        renderAll();
    }

    function clearStepSelection(stepKey) {
        activePresetId = null;
        if (stepKey === 'extras') {
            state.build.extras = [];
        } else {
            state.build[stepKey] = null;
        }
        saveToSession();
        renderAll();
        announce('Cleared selection for ' + stepMap.get(stepKey).step.label + '.');
    }

    function goToStep(stepKeyOrIndex) {
        let nextIdx = activeStepIdx;
        if (typeof stepKeyOrIndex === 'number') {
            nextIdx = Math.max(0, Math.min(steps.length - 1, stepKeyOrIndex));
        } else if (stepMap.has(stepKeyOrIndex)) {
            nextIdx = stepMap.get(stepKeyOrIndex).index;
        }
        activeStepIdx = nextIdx;
        state.filters.brand = '';
        state.filters.maxPrice = '';
        state.filters.niche = {};
        state.filters.extrasCat = 'all';
        maxPriceInput.value = '';
        renderStepHeaderAndFilters();
        renderPartsGrid();
        renderStepTracker();
    }

    function renderStepHeaderAndFilters() {
        const step = steps[activeStepIdx];
        stepTitleEl.textContent = step.title;
        stepDescEl.textContent = step.description;
        stepOptBadgeEl.hidden = !step.optional;
        gridLegendEl.textContent = 'Available parts for ' + step.title;
        stepCounterEl.textContent = 'Step ' + (activeStepIdx + 1) + ' of ' + steps.length;

        const hasSelection = step.key === 'extras'
            ? state.build.extras.length > 0
            : Boolean(state.build[step.key]);
        clearStepBtn.hidden = !(step.optional && hasSelection);

        prevStepBtn.disabled = activeStepIdx === 0;
        nextStepBtn.disabled = activeStepIdx === steps.length - 1;

        populateStepFilterControls(step);
    }

    function renderStepTracker() {
        const { issues } = evaluateCompatibility(state.build);
        const conflictSteps = new Set();
        issues.forEach(function (iss) {
            iss.steps.forEach((s) => conflictSteps.add(s));
        });

        const buttons = Array.from(stepTracker.querySelectorAll('.builder-step-btn'));
        buttons.forEach(function (btn, idx) {
            const key = btn.dataset.stepKey;
            const isActive = idx === activeStepIdx;
            const isChosen = key === 'extras'
                ? state.build.extras.length > 0
                : Boolean(state.build[key]);
            const hasConflict = conflictSteps.has(key);

            btn.classList.toggle('is-active', isActive);
            btn.classList.toggle('is-chosen', isChosen);
            btn.classList.toggle('has-conflict', hasConflict);
            if (isActive) {
                btn.setAttribute('aria-current', 'step');
            } else {
                btn.removeAttribute('aria-current');
            }
        });
    }

    function renderVisualDiagram(power) {
        const pcCase = state.build.case ? products[state.build.case] : null;
        visualCaseName.textContent = pcCase ? pcCase.name : 'No case selected';
        powerSummaryEl.textContent = power.estimatedLoad > 0
            ? ('Est. ' + power.estimatedLoad + ' W • Rec. ' + power.recommendedPsu + ' W+')
            : 'Est. 0 W';

        const slotKeys = ['cpu', 'ram', 'gpu', 'storage', 'psu'];
        slotKeys.forEach(function (slotKey) {
            const slotEl = document.querySelector('[data-vslot="' + slotKey + '"]');
            if (!slotEl) {
                return;
            }
            const pid = state.build[slotKey];
            const prod = pid ? products[pid] : null;
            slotEl.textContent = '';
            slotEl.classList.toggle('is-filled', Boolean(prod));
            slotEl.classList.remove('is-just-added');

            if (prod) {
                const media = getProductDisplayMedia(pid);
                if (media.src) {
                    const img = document.createElement('img');
                    img.src = media.src;
                    img.alt = prod.name;
                    img.className = 'builder-vslot-thumb';
                    slotEl.appendChild(img);
                } else {
                    const lbl = document.createElement('span');
                    lbl.className = 'builder-vslot-label text-primary';
                    lbl.textContent = slotKey.toUpperCase() + ' ✓';
                    slotEl.appendChild(lbl);
                }
                if (!prefersReducedMotion && lastAddedSlot === slotKey) {
                    void slotEl.offsetWidth;
                    slotEl.classList.add('is-just-added');
                }
            } else {
                const lbl = document.createElement('span');
                lbl.className = 'builder-vslot-label';
                lbl.textContent = slotKey;
                slotEl.appendChild(lbl);
            }
        });
        lastAddedSlot = null;
    }

    function renderCompatibilityUI(compatResult) {
        const issues = compatResult.issues;

        // Top banner in left workspace
        compatBanner.textContent = '';
        if (issues.length === 0) {
            compatBanner.hidden = true;
        } else {
            compatBanner.hidden = false;
            issues.forEach(function (iss) {
                const row = document.createElement('div');
                row.className = 'builder-compat-item';

                const left = document.createElement('div');
                left.className = 'd-flex align-items-center gap-2';
                left.appendChild(createWarnSvg());
                const msg = document.createElement('span');
                msg.textContent = iss.message;
                left.appendChild(msg);

                const fixBtn = document.createElement('button');
                fixBtn.type = 'button';
                fixBtn.className = 'btn btn-outline-danger btn-sm';
                fixBtn.textContent = iss.fixLabel;
                fixBtn.addEventListener('click', function () {
                    goToStep(iss.fixStep);
                });

                row.appendChild(left);
                row.appendChild(fixBtn);
                compatBanner.appendChild(row);
            });
        }

        // Summary panel compatibility status
        summaryCompatEl.textContent = '';
        summaryCompatEl.classList.remove('is-ok', 'is-warn');
        if (issues.length > 0) {
            summaryCompatEl.classList.add('is-warn');
            const wrap = document.createElement('div');
            wrap.className = 'd-flex align-items-start gap-2 fw-semibold';
            wrap.appendChild(createWarnSvg());
            const txt = document.createElement('span');
            txt.textContent = issues.length + ' compatibility ' + (issues.length === 1 ? 'issue' : 'issues') + ' found. See details above.';
            wrap.appendChild(txt);
            summaryCompatEl.appendChild(wrap);
        } else {
            summaryCompatEl.classList.add('is-ok');
            const wrap = document.createElement('div');
            wrap.className = 'd-flex align-items-center gap-2 fw-semibold';
            wrap.appendChild(createCheckSvg());
            const txt = document.createElement('span');
            txt.textContent = 'No compatibility conflicts detected.';
            wrap.appendChild(txt);
            summaryCompatEl.appendChild(wrap);
        }
    }

    function renderSummary() {
        const compat = evaluateCompatibility(state.build);
        renderVisualDiagram(compat.power);
        renderCompatibilityUI(compat);

        summaryListEl.textContent = '';
        let subtotal = 0;
        let selectedCount = 0;
        const waLines = ['Hello XGAMERtechnologies, here is my custom PC build:'];

        steps.forEach(function (step) {
            if (step.key === 'extras') {
                state.build.extras.forEach(function (exId) {
                    const prod = products[exId];
                    if (!prod) {
                        return;
                    }
                    selectedCount++;
                    const price = getProductPrice(exId);
                    subtotal += price;
                    const colorLabel = getProductColorLabel(exId);
                    const fullName = prod.name + (colorLabel ? ' (' + colorLabel + ')' : '');
                    waLines.push('- Extra: ' + fullName + ' — ' + formatKsh(price));
                    summaryListEl.appendChild(createSummaryRow(step, prod, fullName, price, true));
                });
                return;
            }

            const pid = state.build[step.key];
            const prod = pid ? products[pid] : null;
            if (prod) {
                selectedCount++;
                const price = getProductPrice(pid);
                subtotal += price;
                const colorLabel = getProductColorLabel(pid);
                const fullName = prod.name + (colorLabel ? ' (' + colorLabel + ')' : '');
                waLines.push('- ' + step.label + ': ' + fullName + ' — ' + formatKsh(price));
                summaryListEl.appendChild(createSummaryRow(step, prod, fullName, price, false));
            } else {
                summaryListEl.appendChild(createEmptySummaryRow(step));
            }
        });

        const total = subtotal + assemblyFee;
        subtotalEl.textContent = formatKsh(subtotal);
        totalEl.textContent = formatKsh(total);
        partCountLabel.textContent = selectedCount + ' part' + (selectedCount === 1 ? '' : 's') + ' selected';

        if (mobileTotalEl) {
            mobileTotalEl.textContent = formatKsh(total);
        }
        if (mobileMetaEl) {
            mobileMetaEl.textContent = selectedCount + ' part' + (selectedCount === 1 ? '' : 's')
                + ' • Est. ' + compat.power.estimatedLoad + ' W';
        }

        if (compat.power.estimatedLoad > 0) {
            waLines.push('Estimated Load: ' + compat.power.estimatedLoad + 'W (Recommended PSU: ' + compat.power.recommendedPsu + 'W+)');
        }
        waLines.push('Estimated Total: ' + formatKsh(total));
        whatsappLink.href = 'https://wa.me/' + whatsappDigits + '?text=' + encodeURIComponent(waLines.join('\n'));

        presetButtons.forEach(function (btn) {
            btn.classList.toggle('is-active', btn.dataset.presetId === activePresetId);
        });
    }

    function createSummaryRow(step, prod, displayName, price, isExtra) {
        const li = document.createElement('li');
        li.className = 'builder-summary-row';

        const thumb = document.createElement('div');
        thumb.className = 'builder-summary-thumb';
        const media = getProductDisplayMedia(prod.id);
        if (media.src) {
            const img = document.createElement('img');
            img.src = media.src;
            img.alt = '';
            img.width = 40;
            img.height = 40;
            img.loading = 'lazy';
            thumb.appendChild(img);
        } else {
            const dot = document.createElement('span');
            dot.className = 'small text-secondary fw-bold';
            dot.textContent = step.label.slice(0, 3).toUpperCase();
            thumb.appendChild(dot);
        }

        const meta = document.createElement('div');
        meta.className = 'builder-summary-meta';
        const stepLbl = document.createElement('div');
        stepLbl.className = 'small text-secondary';
        stepLbl.textContent = isExtra ? 'Extra' : step.label;
        const nameEl = document.createElement('div');
        nameEl.className = 'small fw-semibold text-truncate';
        nameEl.textContent = displayName;
        const priceEl = document.createElement('div');
        priceEl.className = 'small fw-bold text-primary tabular-nums';
        priceEl.textContent = formatKsh(price);
        meta.appendChild(stepLbl);
        meta.appendChild(nameEl);
        meta.appendChild(priceEl);

        const actions = document.createElement('div');
        actions.className = 'builder-summary-actions';

        const editBtn = document.createElement('button');
        editBtn.type = 'button';
        editBtn.className = 'btn btn-outline-primary builder-mini-btn';
        editBtn.textContent = 'Edit';
        editBtn.setAttribute('aria-label', 'Edit ' + step.label);
        editBtn.addEventListener('click', function () {
            closeMobileSheet();
            goToStep(step.key);
        });

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'btn btn-outline-secondary builder-mini-btn';
        removeBtn.textContent = '×';
        removeBtn.setAttribute('aria-label', 'Remove ' + prod.name);
        removeBtn.addEventListener('click', function () {
            activePresetId = null;
            if (isExtra) {
                state.build.extras = state.build.extras.filter((id) => id !== prod.id);
            } else {
                state.build[step.key] = null;
            }
            saveToSession();
            renderAll();
            announce('Removed ' + prod.name);
        });

        actions.appendChild(editBtn);
        actions.appendChild(removeBtn);

        li.appendChild(thumb);
        li.appendChild(meta);
        li.appendChild(actions);
        return li;
    }

    function createEmptySummaryRow(step) {
        const li = document.createElement('li');
        li.className = 'builder-summary-row is-empty justify-content-between';

        const left = document.createElement('div');
        const lbl = document.createElement('span');
        lbl.className = 'small fw-semibold';
        lbl.textContent = step.label;
        const sub = document.createElement('span');
        sub.className = 'small text-secondary ms-1';
        sub.textContent = step.optional ? '(Optional)' : '(Not selected)';
        left.appendChild(lbl);
        left.appendChild(sub);

        const chooseBtn = document.createElement('button');
        chooseBtn.type = 'button';
        chooseBtn.className = 'btn btn-outline-primary builder-mini-btn';
        chooseBtn.textContent = 'Choose';
        chooseBtn.setAttribute('aria-label', 'Choose ' + step.label);
        chooseBtn.addEventListener('click', function () {
            closeMobileSheet();
            goToStep(step.key);
        });

        li.appendChild(left);
        li.appendChild(chooseBtn);
        return li;
    }

    function renderAll() {
        renderStepHeaderAndFilters();
        renderStepTracker();
        renderPartsGrid();
        renderSummary();
    }

    function applyPreset(presetId) {
        const preset = presets.find((p) => p.id === presetId);
        if (!preset) {
            return;
        }
        hideShareNotice();
        const cleaned = sanitizeBuildPayload(preset.parts, state.colors);
        state.build = cleaned.build;
        activePresetId = presetId;
        lastAddedSlot = 'gpu';
        saveToSession();
        renderAll();
        announce('Loaded ' + preset.name + ' preset.');
    }

    function buildShareUrl() {
        const tokens = [];
        steps.forEach(function (step) {
            if (step.key === 'extras') {
                state.build.extras.forEach(function (pid) {
                    const col = state.colors[pid];
                    tokens.push(col ? (pid + '.' + col) : pid);
                });
            } else {
                const pid = state.build[step.key];
                if (pid) {
                    const col = state.colors[pid];
                    tokens.push(col ? (pid + '.' + col) : pid);
                }
            }
        });
        const url = new URL(window.location.href);
        url.search = tokens.length > 0 ? ('?build=' + encodeURIComponent(tokens.join(','))) : '';
        return url.toString();
    }

    // Mobile Bottom Sheet controls
    function openMobileSheet() {
        if (!summaryPanel || !summaryBackdrop) {
            return;
        }
        summaryPanel.classList.add('is-sheet-open');
        summaryBackdrop.hidden = false;
        if (mobileOpenBtn) {
            mobileOpenBtn.setAttribute('aria-expanded', 'true');
        }
        if (sheetCloseBtn) {
            sheetCloseBtn.focus();
        }
    }

    function closeMobileSheet() {
        if (!summaryPanel || !summaryBackdrop) {
            return;
        }
        if (!summaryPanel.classList.contains('is-sheet-open')) {
            return;
        }
        summaryPanel.classList.remove('is-sheet-open');
        summaryBackdrop.hidden = true;
        if (mobileOpenBtn) {
            mobileOpenBtn.setAttribute('aria-expanded', 'false');
            mobileOpenBtn.focus();
        }
    }

    // Event bindings
    if (stepTracker) {
        stepTracker.addEventListener('click', function (event) {
            const btn = event.target.closest('.builder-step-btn');
            if (btn && btn.dataset.stepKey) {
                goToStep(btn.dataset.stepKey);
            }
        });
    }

    presetButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyPreset(btn.dataset.presetId);
        });
    });

    brandSelect.addEventListener('change', function () {
        state.filters.brand = brandSelect.value;
        renderPartsGrid();
    });

    maxPriceInput.addEventListener('input', function () {
        state.filters.maxPrice = maxPriceInput.value;
        renderPartsGrid();
    });

    sortSelect.addEventListener('change', function () {
        state.filters.sort = sortSelect.value;
        renderPartsGrid();
    });

    clearStepBtn.addEventListener('click', function () {
        clearStepSelection(steps[activeStepIdx].key);
    });

    prevStepBtn.addEventListener('click', function () {
        goToStep(activeStepIdx - 1);
    });

    nextStepBtn.addEventListener('click', function () {
        goToStep(activeStepIdx + 1);
    });

    if (shareBtn) {
        shareBtn.addEventListener('click', function () {
            const url = buildShareUrl();
            window.history.replaceState(null, '', url);
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(function () {
                    shareBtn.textContent = 'Link copied!';
                    announce('Share link copied to clipboard.');
                    window.setTimeout(function () {
                        shareBtn.textContent = 'Save & Share';
                    }, 2200);
                }).catch(function () {
                    announce('Share URL updated in address bar.');
                });
            } else {
                announce('Share URL updated in address bar.');
            }
        });
    }

    if (printBtn) {
        printBtn.addEventListener('click', function () {
            window.print();
        });
    }

    if (resetBtn && resetConfirmBar) {
        resetBtn.addEventListener('click', function () {
            resetConfirmBar.hidden = false;
            if (resetNoBtn) {
                resetNoBtn.focus();
            }
        });
        resetNoBtn.addEventListener('click', function () {
            resetConfirmBar.hidden = true;
            resetBtn.focus();
        });
        resetYesBtn.addEventListener('click', function () {
            activePresetId = null;
            hideShareNotice();
            state.build = {
                case: null,
                cpu: null,
                motherboard: null,
                gpu: null,
                ram: null,
                storage: null,
                psu: null,
                cooling: null,
                extras: [],
            };
            state.colors = {};
            resetConfirmBar.hidden = true;
            saveToSession();
            const cleanUrl = window.location.pathname;
            window.history.replaceState(null, '', cleanUrl);
            renderAll();
            announce('Build reset.');
        });
    }

    if (mobileOpenBtn) {
        mobileOpenBtn.addEventListener('click', openMobileSheet);
    }
    if (sheetCloseBtn) {
        sheetCloseBtn.addEventListener('click', closeMobileSheet);
    }
    if (summaryBackdrop) {
        summaryBackdrop.addEventListener('click', closeMobileSheet);
    }
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeMobileSheet();
        }
    });

    loadInitialState();
    renderAll();
})();
