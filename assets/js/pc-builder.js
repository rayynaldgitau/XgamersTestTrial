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
    const PAGE_SIZE = 15;
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // DOM references
    const stepTracker = document.getElementById('builderStepTracker');
    const accordionEl = document.getElementById('builderAccordion');
    const activeWorkspaceEl = document.getElementById('builderActiveWorkspace');
    const compatBanner = document.getElementById('builderCompatBanner');
    const stepTitleEl = document.getElementById('builderStepTitle');
    const stepDescEl = document.getElementById('builderStepDesc');
    const clearStepBtn = document.getElementById('builderClearStepBtn');
    const brandSelect = document.getElementById('builderFilterBrand');
    const maxPriceInput = document.getElementById('builderFilterMaxPrice');
    const nicheWrap = document.getElementById('builderNicheFiltersWrap');
    const sortSelect = document.getElementById('builderSortSelect');
    const extrasCatRow = document.getElementById('builderExtrasCatRow');
    const moreFiltersBtn = document.getElementById('moreFiltersBtn');
    const moreFiltersPopover = document.getElementById('moreFiltersPopover');
    const resultCountEl = document.getElementById('builderPartResultCount');
    const colHeaderEl = document.getElementById('builderColHeader');
    const gridLegendEl = document.getElementById('builderGridLegend');
    const partsListEl = document.getElementById('builderPartsGrid');
    const showMoreWrap = document.getElementById('builderShowMoreWrap');
    const showMoreBtn = document.getElementById('builderShowMoreBtn');
    const prevStepBtn = document.getElementById('builderPrevStepBtn');
    const nextStepBtn = document.getElementById('builderNextStepBtn');
    const stepCounterEl = document.getElementById('builderStepCounter');

    // Presets popover
    const presetsToggleBtn = document.getElementById('presetsToggleBtn');
    const presetsPopover = document.getElementById('presetsPopover');
    const presetsCloseBtn = document.getElementById('presetsCloseBtn');
    const presetButtons = Array.from(document.querySelectorAll('[data-preset-id]'));
    const presetRows = Array.from(document.querySelectorAll('[data-preset-row]'));

    // Preview panel
    const previewEmptyEl = document.getElementById('builderPreviewEmpty');
    const previewBodyEl = document.getElementById('builderPreviewBody');
    const previewImgEl = document.getElementById('builderPreviewImg');
    const previewPlaceholderEl = document.getElementById('builderPreviewPlaceholder');
    const previewBrandEl = document.getElementById('builderPreviewBrand');
    const previewStockEl = document.getElementById('builderPreviewStock');
    const previewNameEl = document.getElementById('builderPreviewName');
    const previewPriceEl = document.getElementById('builderPreviewPrice');
    const previewConflictEl = document.getElementById('builderPreviewConflict');
    const previewSwatchesEl = document.getElementById('builderPreviewSwatches');
    const previewSpecsEl = document.getElementById('builderPreviewSpecs');
    const previewSelectBtn = document.getElementById('builderPreviewSelectBtn');
    const previewLinkEl = document.getElementById('builderPreviewLink');

    // Summary & mobile sheet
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

    // Application State
    let activeStepIdx = 0;
    let activePresetId = null;
    let lastAddedSlot = null;
    let previewedProductId = null;
    let visibleLimit = PAGE_SIZE;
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

    const STEP_COL_LABELS = {
        case: 'Form factor / Clearances',
        cpu: 'Socket / TDP',
        motherboard: 'Socket / Form / RAM',
        gpu: 'Length / TDP',
        ram: 'Type / Spec',
        storage: 'Interface / Capacity',
        psu: 'Wattage / Spec',
        cooling: 'Type / Height',
        extras: 'Category / Stock',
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

        if (cpu && mb && cpu.meta.socket && mb.meta.socket && cpu.meta.socket !== mb.meta.socket) {
            issues.push({
                id: 'cpu-mb-socket',
                message: 'CPU socket (' + cpu.meta.socket + ') does not match Motherboard (' + mb.meta.socket + ').',
                fixStep: 'motherboard',
                fixLabel: 'Fix in Motherboard',
                steps: ['cpu', 'motherboard'],
            });
        }

        if (ram && mb && ram.meta.memory_type && mb.meta.memory_type && ram.meta.memory_type !== mb.meta.memory_type) {
            issues.push({
                id: 'ram-mb-type',
                message: 'Memory (' + ram.meta.memory_type + ') is incompatible with Motherboard (' + mb.meta.memory_type + ').',
                fixStep: 'ram',
                fixLabel: 'Fix in Memory',
                steps: ['ram', 'motherboard'],
            });
        }

        if (pcCase && mb && Array.isArray(pcCase.meta.supported_form_factors) && mb.meta.form_factor) {
            if (!pcCase.meta.supported_form_factors.includes(mb.meta.form_factor)) {
                issues.push({
                    id: 'case-mb-ff',
                    message: mb.meta.form_factor + ' board does not fit ' + pcCase.name + ' (' + pcCase.meta.supported_form_factors.join('/') + ').',
                    fixStep: 'case',
                    fixLabel: 'Fix in Case',
                    steps: ['case', 'motherboard'],
                });
            }
        }

        if (pcCase && gpu && pcCase.meta.max_gpu_mm && gpu.meta.length_mm && gpu.meta.length_mm > pcCase.meta.max_gpu_mm) {
            issues.push({
                id: 'case-gpu-len',
                message: 'GPU length (' + gpu.meta.length_mm + ' mm) exceeds case clearance (' + pcCase.meta.max_gpu_mm + ' mm).',
                fixStep: 'gpu',
                fixLabel: 'Fix in GPU',
                steps: ['case', 'gpu'],
            });
        }

        if (pcCase && cooler && pcCase.meta.max_cooler_mm && cooler.meta.cooler_type === 'Air Tower' && cooler.meta.height_mm > pcCase.meta.max_cooler_mm) {
            issues.push({
                id: 'case-cooler-ht',
                message: 'Cooler height (' + cooler.meta.height_mm + ' mm) exceeds case clearance (' + pcCase.meta.max_cooler_mm + ' mm).',
                fixStep: 'cooling',
                fixLabel: 'Fix in Cooling',
                steps: ['case', 'cooling'],
            });
        }

        const power = computePowerEstimate(buildObj);
        if (psu && power.recommendedPsu > 0 && psu.meta.wattage < power.recommendedPsu) {
            issues.push({
                id: 'psu-wattage',
                message: 'PSU (' + psu.meta.wattage + 'W) is below recommended ' + power.recommendedPsu + 'W.',
                fixStep: 'psu',
                fixLabel: 'Fix in PSU',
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

        nicheWrap.textContent = '';
        const stepNiche = nicheFiltersConfig[step.key] || {};
        const nicheKeys = Object.keys(stepNiche).slice(0, 3);
        nicheKeys.forEach(function (nKey) {
            const meta = stepNiche[nKey];
            const wrap = document.createElement('div');
            wrap.className = 'builder-niche-field';

            const lbl = document.createElement('label');
            lbl.setAttribute('for', 'builderNiche_' + nKey);
            lbl.textContent = meta.label;

            const sel = document.createElement('select');
            sel.id = 'builderNiche_' + nKey;
            sel.className = 'builder-select w-100';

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
                visibleLimit = PAGE_SIZE;
                renderPartsList();
            });

            wrap.appendChild(lbl);
            wrap.appendChild(sel);
            nicheWrap.appendChild(wrap);
        });

        extrasCatRow.textContent = '';
        if (step.key === 'extras' && Array.isArray(step.categories)) {
            extrasCatRow.hidden = false;
            const cats = [{ slug: 'all', label: 'All' }].concat(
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
                    visibleLimit = PAGE_SIZE;
                    populateStepFilterControls(step);
                    renderPartsList();
                });
                extrasCatRow.appendChild(btn);
            });
        } else {
            extrasCatRow.hidden = true;
        }

        const hasMore = nicheKeys.length > 0 || step.key === 'extras';
        if (moreFiltersBtn) {
            moreFiltersBtn.hidden = !hasMore;
            if (!hasMore && moreFiltersPopover) {
                moreFiltersPopover.hidden = true;
                moreFiltersBtn.setAttribute('aria-expanded', 'false');
            }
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

    function getRowSpecs(stepKey, prod) {
        const m = prod.meta || {};
        if (stepKey === 'case') {
            const ffs = Array.isArray(m.supported_form_factors) ? m.supported_form_factors.join('/') : '';
            const gpu = m.max_gpu_mm ? 'GPU ≤' + m.max_gpu_mm + 'mm' : '';
            return [ffs, gpu].filter(Boolean);
        }
        if (stepKey === 'cpu') {
            return [m.socket || '', m.tdp ? m.tdp + 'W' : '', m.igpu ? 'iGPU' : 'No iGPU'].filter(Boolean);
        }
        if (stepKey === 'motherboard') {
            return [m.socket || '', m.form_factor || '', m.memory_type || ''].filter(Boolean);
        }
        if (stepKey === 'gpu') {
            return [m.length_mm ? m.length_mm + 'mm' : '', m.tdp ? m.tdp + 'W' : '', m.rec_psu_w ? m.rec_psu_w + 'W+ PSU' : ''].filter(Boolean);
        }
        if (stepKey === 'ram') {
            return Array.isArray(prod.specs_pills) ? prod.specs_pills.slice(0, 2) : [];
        }
        if (stepKey === 'psu') {
            return [m.wattage ? m.wattage + 'W' : ''].concat((prod.specs_pills || []).slice(0, 1)).filter(Boolean);
        }
        if (stepKey === 'cooling') {
            return [m.cooler_type || '', m.height_mm ? m.height_mm + 'mm' : ''].filter(Boolean);
        }
        if (stepKey === 'extras') {
            return [prod.category_label || '', prod.stock || ''].filter(Boolean);
        }
        return Array.isArray(prod.specs_pills) ? prod.specs_pills.slice(0, 2) : [];
    }

    function renderColumnHeader(stepKey) {
        if (!colHeaderEl) {
            return;
        }
        colHeaderEl.textContent = '';
        const cols = [
            '',
            'Part',
            STEP_COL_LABELS[stepKey] || 'Specs',
            'Price',
            'Action',
        ];
        cols.forEach(function (label, idx) {
            const span = document.createElement('span');
            span.textContent = label;
            if (idx >= 3) {
                span.className = 'text-end';
            }
            colHeaderEl.appendChild(span);
        });
    }

    function renderPreviewPanel(productId) {
        if (!previewEmptyEl || !previewBodyEl) {
            return;
        }
        const prod = productId ? products[productId] : null;
        const step = steps[activeStepIdx];
        if (!prod || !step) {
            previewEmptyEl.hidden = false;
            previewBodyEl.hidden = true;
            return;
        }

        previewedProductId = productId;
        previewEmptyEl.hidden = true;
        previewBodyEl.hidden = false;

        const media = getProductDisplayMedia(prod.id);
        if (media.src) {
            previewImgEl.src = media.src;
            if (media.srcset) {
                previewImgEl.srcset = media.srcset;
            } else {
                previewImgEl.removeAttribute('srcset');
            }
            previewImgEl.alt = media.alt;
            previewImgEl.hidden = false;
            previewPlaceholderEl.hidden = true;
        } else {
            previewImgEl.hidden = true;
            previewPlaceholderEl.hidden = false;
        }

        previewBrandEl.textContent = prod.brand || prod.category_label;
        previewStockEl.textContent = prod.stock;
        previewNameEl.textContent = prod.name;
        previewPriceEl.textContent = formatKsh(getProductPrice(prod.id));

        const conflict = getCandidateConflictReason(step.key, prod);
        if (conflict) {
            previewConflictEl.textContent = conflict;
            previewConflictEl.hidden = false;
        } else {
            previewConflictEl.hidden = true;
        }

        // Swatches
        previewSwatchesEl.textContent = '';
        const variantKeys = prod.variants ? Object.keys(prod.variants) : [];
        if (variantKeys.length > 1) {
            previewSwatchesEl.hidden = false;
            const currentColor = state.colors[prod.id] || variantKeys[0];
            variantKeys.forEach(function (colKey) {
                const vData = prod.variants[colKey];
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'builder-swatch-btn' + (currentColor === colKey ? ' is-active' : '');
                btn.style.backgroundColor = vData.hex || '#111827';
                btn.setAttribute('aria-label', prod.name + ' colour: ' + vData.label);
                btn.setAttribute('aria-pressed', String(currentColor === colKey));
                btn.title = vData.label;
                btn.addEventListener('click', function () {
                    state.colors[prod.id] = colKey;
                    saveToSession();
                    renderPartsList();
                    renderPreviewPanel(prod.id);
                    renderSummary();
                    announce(prod.name + ' colour changed to ' + vData.label);
                });
                previewSwatchesEl.appendChild(btn);
            });
        } else {
            previewSwatchesEl.hidden = true;
        }

        // Full specs
        previewSpecsEl.textContent = '';
        const specsFull = Array.isArray(prod.specs_full) ? prod.specs_full : [];
        specsFull.forEach(function (row) {
            const wrap = document.createElement('div');
            wrap.className = 'builder-preview-spec-row';
            const dt = document.createElement('dt');
            dt.textContent = row.label;
            const dd = document.createElement('dd');
            dd.className = 'mono-nums';
            dd.textContent = row.value;
            wrap.appendChild(dt);
            wrap.appendChild(dd);
            previewSpecsEl.appendChild(wrap);
        });

        const isSelected = step.key === 'extras'
            ? state.build.extras.includes(prod.id)
            : state.build[step.key] === prod.id;
        previewSelectBtn.textContent = isSelected
            ? (step.key === 'extras' ? '✓ Selected (Remove)' : '✓ Selected')
            : (step.key === 'extras' ? 'Add extra' : 'Select part');
        previewSelectBtn.onclick = function () {
            selectPart(step.key, prod.id);
        };
        previewLinkEl.href = prod.url;

        // Highlight active preview row
        const rows = partsListEl.querySelectorAll('.builder-part-row');
        rows.forEach(function (r) {
            r.classList.toggle('is-previewed', r.dataset.productId === prod.id);
        });
    }

    function renderPartsList() {
        const step = steps[activeStepIdx];
        if (!step) {
            return;
        }
        renderColumnHeader(step.key);
        const items = filterAndSortStepProducts(step);
        partsListEl.textContent = '';

        if (resultCountEl) {
            resultCountEl.textContent = items.length + (items.length === 1 ? ' part' : ' parts');
        }

        if (items.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'p-3 text-secondary small';
            empty.textContent = 'No components match these filters. Clear brand or price filters.';
            partsListEl.appendChild(empty);
            if (showMoreWrap) {
                showMoreWrap.hidden = true;
            }
            renderPreviewPanel(null);
            return;
        }

        const slice = items.slice(0, visibleLimit);
        if (showMoreWrap && showMoreBtn) {
            const remaining = items.length - slice.length;
            showMoreWrap.hidden = remaining <= 0;
            showMoreBtn.textContent = 'Show ' + Math.min(remaining, PAGE_SIZE) + ' more (' + remaining + ' left)';
        }

        const selectedInStep = step.key === 'extras'
            ? state.build.extras[0]
            : state.build[step.key];
        const defaultPreviewId = (previewedProductId && items.some((p) => p.id === previewedProductId))
            ? previewedProductId
            : (selectedInStep && items.some((p) => p.id === selectedInStep) ? selectedInStep : slice[0].id);

        slice.forEach(function (prod) {
            const isSelected = step.key === 'extras'
                ? state.build.extras.includes(prod.id)
                : state.build[step.key] === prod.id;
            const conflictReason = getCandidateConflictReason(step.key, prod);
            const media = getProductDisplayMedia(prod.id);
            const price = getProductPrice(prod.id);

            const row = document.createElement('div');
            row.className = 'builder-part-row'
                + (isSelected ? ' is-selected' : '')
                + (conflictReason ? ' is-incompatible' : '')
                + (prod.id === defaultPreviewId ? ' is-previewed' : '');
            row.setAttribute('role', 'option');
            row.setAttribute('aria-selected', String(isSelected));
            row.setAttribute('tabindex', '0');
            row.dataset.productId = prod.id;

            // 1. Thumbnail
            const thumb = document.createElement('div');
            thumb.className = 'builder-row-thumb';
            if (media.src) {
                const img = document.createElement('img');
                img.src = media.src;
                if (media.srcset) {
                    img.srcset = media.srcset;
                }
                img.sizes = '44px';
                img.alt = '';
                img.width = 40;
                img.height = 40;
                img.loading = 'lazy';
                img.decoding = 'async';
                thumb.appendChild(img);
            } else {
                const ph = document.createElement('span');
                ph.className = 'builder-row-thumb-empty';
                ph.textContent = 'No img';
                thumb.appendChild(ph);
            }
            row.appendChild(thumb);

            // 2. Title + Brand + Swatches + Inline Conflict
            const main = document.createElement('div');
            main.className = 'builder-row-main';

            const titleLine = document.createElement('div');
            titleLine.className = 'builder-row-title-line';
            const nameEl = document.createElement('span');
            nameEl.className = 'builder-row-name';
            nameEl.textContent = prod.name;
            titleLine.appendChild(nameEl);
            if (prod.brand) {
                const brandEl = document.createElement('span');
                brandEl.className = 'builder-row-brand';
                brandEl.textContent = prod.brand;
                titleLine.appendChild(brandEl);
            }
            main.appendChild(titleLine);

            const variantKeys = prod.variants ? Object.keys(prod.variants) : [];
            if (variantKeys.length > 1) {
                const swatchRow = document.createElement('div');
                swatchRow.className = 'builder-row-swatches';
                const currentColor = state.colors[prod.id] || variantKeys[0];
                variantKeys.forEach(function (colKey) {
                    const vData = prod.variants[colKey];
                    const swBtn = document.createElement('button');
                    swBtn.type = 'button';
                    swBtn.className = 'builder-swatch-btn' + (currentColor === colKey ? ' is-active' : '');
                    swBtn.style.backgroundColor = vData.hex || '#111827';
                    swBtn.setAttribute('aria-label', prod.name + ' colour: ' + vData.label);
                    swBtn.setAttribute('aria-pressed', String(currentColor === colKey));
                    swBtn.title = vData.label;
                    swBtn.addEventListener('click', function (ev) {
                        ev.stopPropagation();
                        state.colors[prod.id] = colKey;
                        saveToSession();
                        renderPartsList();
                        renderPreviewPanel(prod.id);
                        renderSummary();
                        announce(prod.name + ' colour changed to ' + vData.label);
                    });
                    swatchRow.appendChild(swBtn);
                });
                main.appendChild(swatchRow);
            }

            if (conflictReason) {
                const note = document.createElement('div');
                note.className = 'builder-row-conflict';
                note.textContent = conflictReason;
                main.appendChild(note);
            }
            row.appendChild(main);

            // 3. Aligned Specs
            const specsCol = document.createElement('div');
            specsCol.className = 'builder-row-specs mono-nums';
            getRowSpecs(step.key, prod).forEach(function (sp) {
                const spEl = document.createElement('span');
                spEl.className = 'builder-row-spec-item';
                spEl.textContent = sp;
                specsCol.appendChild(spEl);
            });
            row.appendChild(specsCol);

            // 4. Price
            const priceEl = document.createElement('div');
            priceEl.className = 'builder-row-price mono-nums';
            priceEl.textContent = formatKsh(price);
            row.appendChild(priceEl);

            // 5. Select button
            const actionWrap = document.createElement('div');
            actionWrap.className = 'builder-row-action';
            const selectBtn = document.createElement('button');
            selectBtn.type = 'button';
            selectBtn.className = 'builder-select-btn' + (isSelected ? ' is-selected' : '');
            selectBtn.setAttribute('aria-pressed', String(isSelected));
            selectBtn.textContent = isSelected
                ? (step.key === 'extras' ? '✓ Added' : '✓ Selected')
                : (step.key === 'extras' ? 'Add' : 'Select');
            selectBtn.addEventListener('click', function (ev) {
                ev.stopPropagation();
                selectPart(step.key, prod.id);
            });
            actionWrap.appendChild(selectBtn);
            row.appendChild(actionWrap);

            // Row interactions: hover/focus previews, click/Enter selects
            row.addEventListener('mouseenter', function () {
                if (previewedProductId !== prod.id) {
                    renderPreviewPanel(prod.id);
                }
            });
            row.addEventListener('focus', function () {
                if (previewedProductId !== prod.id) {
                    renderPreviewPanel(prod.id);
                }
            });
            row.addEventListener('click', function () {
                renderPreviewPanel(prod.id);
            });
            row.addEventListener('keydown', function (ev) {
                if (ev.key === 'ArrowDown') {
                    ev.preventDefault();
                    if (row.nextElementSibling) {
                        row.nextElementSibling.focus();
                    }
                } else if (ev.key === 'ArrowUp') {
                    ev.preventDefault();
                    if (row.previousElementSibling) {
                        row.previousElementSibling.focus();
                    }
                } else if (ev.key === 'Enter' || ev.key === ' ') {
                    if (ev.target === row) {
                        ev.preventDefault();
                        selectPart(step.key, prod.id);
                    }
                }
            });

            partsListEl.appendChild(row);
        });

        renderPreviewPanel(defaultPreviewId);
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
        previewedProductId = productId;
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
        previewedProductId = null;
        visibleLimit = PAGE_SIZE;
        state.filters.brand = '';
        state.filters.maxPrice = '';
        state.filters.niche = {};
        state.filters.extrasCat = 'all';
        maxPriceInput.value = '';
        renderStepHeaderAndFilters();
        renderAccordion();
        renderPartsList();
        renderStepTracker();
    }

    function renderAccordion() {
        if (!accordionEl || !activeWorkspaceEl) {
            return;
        }
        const { issues } = evaluateCompatibility(state.build);
        const conflictSteps = new Set();
        issues.forEach(function (iss) {
            iss.steps.forEach((s) => conflictSteps.add(s));
        });

        const items = Array.from(accordionEl.querySelectorAll('.builder-acc-item'));
        items.forEach(function (item, idx) {
            const key = item.dataset.accStep;
            const step = steps[idx];
            const isOpen = idx === activeStepIdx;
            const trigger = item.querySelector('[data-acc-trigger]');
            const chosenEl = item.querySelector('[data-acc-chosen]');
            const priceEl = item.querySelector('[data-acc-price]');
            const actionEl = item.querySelector('[data-acc-action]');

            item.classList.toggle('is-open', isOpen);
            item.classList.toggle('has-conflict', conflictSteps.has(key));
            if (trigger) {
                trigger.setAttribute('aria-expanded', String(isOpen));
            }

            let isChosen = false;
            let chosenText = step && step.optional ? 'Optional' : 'Not selected';
            let chosenPrice = '';

            if (key === 'extras') {
                if (state.build.extras.length > 0) {
                    isChosen = true;
                    chosenText = state.build.extras.length + ' extra' + (state.build.extras.length === 1 ? '' : 's');
                    const exSum = state.build.extras.reduce((sum, id) => sum + getProductPrice(id), 0);
                    chosenPrice = formatKsh(exSum);
                }
            } else if (state.build[key] && products[state.build[key]]) {
                isChosen = true;
                chosenText = products[state.build[key]].name;
                chosenPrice = formatKsh(getProductPrice(state.build[key]));
            }

            item.classList.toggle('is-chosen', isChosen);
            if (chosenEl) {
                chosenEl.textContent = chosenText;
            }
            if (priceEl) {
                priceEl.textContent = chosenPrice;
            }
            if (actionEl) {
                actionEl.textContent = isOpen ? 'Active' : (isChosen ? 'Change' : 'Pick');
            }

            if (isOpen) {
                item.appendChild(activeWorkspaceEl);
            }
        });
    }

    function renderStepHeaderAndFilters() {
        const step = steps[activeStepIdx];
        stepTitleEl.textContent = step.title;
        stepDescEl.textContent = step.description;
        gridLegendEl.textContent = 'Available parts for ' + step.title;
        stepCounterEl.textContent = (activeStepIdx + 1) + '/' + steps.length;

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
            ? (power.estimatedLoad + 'W · Rec ' + power.recommendedPsu + 'W+')
            : '0 W';

        const slotKeys = ['cpu', 'ram', 'gpu', 'storage', 'psu'];
        slotKeys.forEach(function (slotKey) {
            const slotEl = document.querySelector('[data-vslot="' + slotKey + '"]');
            if (!slotEl) {
                return;
            }
            const pid = state.build[slotKey];
            const prod = pid ? products[pid] : null;
            slotEl.classList.toggle('is-filled', Boolean(prod));
            slotEl.classList.remove('is-just-added');
            if (prod && !prefersReducedMotion && lastAddedSlot === slotKey) {
                void slotEl.offsetWidth;
                slotEl.classList.add('is-just-added');
            }
        });
        lastAddedSlot = null;
    }

    function renderCompatibilityUI(compatResult) {
        const issues = compatResult.issues;

        compatBanner.textContent = '';
        if (issues.length === 0) {
            compatBanner.hidden = true;
        } else {
            compatBanner.hidden = false;
            issues.forEach(function (iss) {
                const row = document.createElement('div');
                row.className = 'builder-compat-item';

                const msg = document.createElement('span');
                msg.textContent = iss.message;

                const fixBtn = document.createElement('button');
                fixBtn.type = 'button';
                fixBtn.className = 'builder-link-btn flex-shrink-0';
                fixBtn.textContent = iss.fixLabel;
                fixBtn.addEventListener('click', function () {
                    closeMobileSheet();
                    goToStep(iss.fixStep);
                });

                row.appendChild(msg);
                row.appendChild(fixBtn);
                compatBanner.appendChild(row);
            });
        }

        summaryCompatEl.textContent = '';
        summaryCompatEl.classList.remove('is-ok', 'is-warn');
        if (issues.length > 0) {
            summaryCompatEl.classList.add('is-warn');
            summaryCompatEl.textContent = issues.length + ' compatibility ' + (issues.length === 1 ? 'note' : 'notes') + ' below.';
        } else {
            summaryCompatEl.classList.add('is-ok');
            summaryCompatEl.textContent = 'No compatibility conflicts.';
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
        partCountLabel.textContent = selectedCount + ' part' + (selectedCount === 1 ? '' : 's');

        if (mobileTotalEl) {
            mobileTotalEl.textContent = formatKsh(total);
        }
        if (mobileMetaEl) {
            mobileMetaEl.textContent = selectedCount + ' part' + (selectedCount === 1 ? '' : 's')
                + ' · ' + compat.power.estimatedLoad + ' W';
        }

        if (compat.power.estimatedLoad > 0) {
            waLines.push('Estimated Load: ' + compat.power.estimatedLoad + 'W (Recommended PSU: ' + compat.power.recommendedPsu + 'W+)');
        }
        waLines.push('Estimated Total: ' + formatKsh(total));
        whatsappLink.href = 'https://wa.me/' + whatsappDigits + '?text=' + encodeURIComponent(waLines.join('\n'));

        presetRows.forEach(function (row) {
            row.classList.toggle('is-active', row.dataset.presetRow === activePresetId);
        });
    }

    function createSummaryRow(step, prod, displayName, price, isExtra) {
        const li = document.createElement('li');
        li.className = 'builder-receipt-row';

        const stepEl = document.createElement('span');
        stepEl.className = 'builder-receipt-step';
        stepEl.textContent = isExtra ? 'Extra' : step.label;

        const nameBtn = document.createElement('button');
        nameBtn.type = 'button';
        nameBtn.className = 'builder-receipt-name';
        nameBtn.textContent = displayName;
        nameBtn.title = displayName;
        nameBtn.addEventListener('click', function () {
            closeMobileSheet();
            goToStep(step.key);
        });

        const priceEl = document.createElement('span');
        priceEl.className = 'builder-receipt-price mono-nums';
        priceEl.textContent = formatKsh(price);

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'builder-receipt-remove';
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

        li.appendChild(stepEl);
        li.appendChild(nameBtn);
        li.appendChild(priceEl);
        li.appendChild(removeBtn);
        return li;
    }

    function createEmptySummaryRow(step) {
        const li = document.createElement('li');
        li.className = 'builder-receipt-row is-empty';

        const stepEl = document.createElement('span');
        stepEl.className = 'builder-receipt-step';
        stepEl.textContent = step.label;

        const dashEl = document.createElement('span');
        dashEl.textContent = step.optional ? 'Optional' : '—';

        const pickBtn = document.createElement('button');
        pickBtn.type = 'button';
        pickBtn.className = 'builder-link-btn';
        pickBtn.textContent = 'Pick';
        pickBtn.setAttribute('aria-label', 'Pick ' + step.label);
        pickBtn.addEventListener('click', function () {
            closeMobileSheet();
            goToStep(step.key);
        });

        li.appendChild(stepEl);
        li.appendChild(dashEl);
        li.appendChild(pickBtn);
        return li;
    }

    function renderAll() {
        renderStepHeaderAndFilters();
        renderAccordion();
        renderStepTracker();
        renderPartsList();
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
        closePresetsPopover();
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

    function openPresetsPopover() {
        if (!presetsPopover || !presetsToggleBtn) {
            return;
        }
        presetsPopover.hidden = false;
        presetsToggleBtn.setAttribute('aria-expanded', 'true');
    }

    function closePresetsPopover() {
        if (!presetsPopover || !presetsToggleBtn || presetsPopover.hidden) {
            return;
        }
        presetsPopover.hidden = true;
        presetsToggleBtn.setAttribute('aria-expanded', 'false');
    }

    function closeMoreFilters() {
        if (!moreFiltersPopover || !moreFiltersBtn || moreFiltersPopover.hidden) {
            return;
        }
        moreFiltersPopover.hidden = true;
        moreFiltersBtn.setAttribute('aria-expanded', 'false');
    }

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

    if (accordionEl) {
        accordionEl.addEventListener('click', function (event) {
            const trigger = event.target.closest('[data-acc-trigger]');
            if (trigger && trigger.dataset.accTrigger) {
                goToStep(trigger.dataset.accTrigger);
            }
        });
    }

    if (presetsToggleBtn) {
        presetsToggleBtn.addEventListener('click', function () {
            if (presetsPopover.hidden) {
                openPresetsPopover();
            } else {
                closePresetsPopover();
            }
        });
    }

    if (presetsCloseBtn) {
        presetsCloseBtn.addEventListener('click', closePresetsPopover);
    }

    presetButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyPreset(btn.dataset.presetId);
        });
    });

    if (moreFiltersBtn) {
        moreFiltersBtn.addEventListener('click', function () {
            const nextHidden = !moreFiltersPopover.hidden;
            moreFiltersPopover.hidden = nextHidden;
            moreFiltersBtn.setAttribute('aria-expanded', String(!nextHidden));
        });
    }

    if (showMoreBtn) {
        showMoreBtn.addEventListener('click', function () {
            visibleLimit += PAGE_SIZE;
            renderPartsList();
        });
    }

    brandSelect.addEventListener('change', function () {
        state.filters.brand = brandSelect.value;
        visibleLimit = PAGE_SIZE;
        renderPartsList();
    });

    maxPriceInput.addEventListener('input', function () {
        state.filters.maxPrice = maxPriceInput.value;
        visibleLimit = PAGE_SIZE;
        renderPartsList();
    });

    sortSelect.addEventListener('change', function () {
        state.filters.sort = sortSelect.value;
        visibleLimit = PAGE_SIZE;
        renderPartsList();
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
                    shareBtn.textContent = 'Copied!';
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
            window.history.replaceState(null, '', window.location.pathname);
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

    document.addEventListener('click', function (event) {
        if (presetsPopover && !presetsPopover.hidden) {
            if (!event.target.closest('.builder-presets-wrap')) {
                closePresetsPopover();
            }
        }
        if (moreFiltersPopover && !moreFiltersPopover.hidden) {
            if (!event.target.closest('.builder-more-filters-wrap')) {
                closeMoreFilters();
            }
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeMobileSheet();
            closePresetsPopover();
            closeMoreFilters();
        }
    });

    loadInitialState();
    renderAll();
})();
