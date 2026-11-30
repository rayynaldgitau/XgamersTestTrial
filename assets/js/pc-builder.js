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
    const autoSteps = Array.isArray(config.autoSteps) ? config.autoSteps : [];
    const goals = Array.isArray(config.goals) ? config.goals : [];
    const budgets = Array.isArray(config.budgets) ? config.budgets : [];
    const presets = Array.isArray(config.presets) ? config.presets : [];
    const whatsappDigits = String(config.whatsapp || '254786178372').replace(/\D+/g, '');
    const STORAGE_KEY = 'xg_pc_builder_wizard_v1';

    // DOM references
    const stageEl = document.getElementById('builderWizardStage');
    const stepIndicatorEl = document.getElementById('wizardStepIndicator');
    const totalTopEl = document.getElementById('wizardTotalTop');
    const progressBarEl = document.getElementById('wizardProgressBar');
    const summaryToggleBtn = document.getElementById('wizardSummaryToggle');
    const summaryCountEl = document.getElementById('wizardSummaryCount');
    const summaryDrawerEl = document.getElementById('wizardSummaryDrawer');
    const summaryListEl = document.getElementById('wizardSummaryList');
    const compatBannerEl = document.getElementById('wizardCompatBanner');
    const footerNavEl = document.getElementById('wizardFooterNav');
    const backBtn = document.getElementById('wizardBackBtn');
    const skipBtn = document.getElementById('wizardSkipBtn');
    const nextBtn = document.getElementById('wizardNextBtn');
    const liveAnnouncerEl = document.getElementById('builderLiveAnnouncer');
    const printDateEl = document.getElementById('printQuoteDate');

    const EMPTY_BUILD = {
        cpu: null,
        motherboard: null,
        gpu: null,
        ram: null,
        storage: null,
        case: null,
        psu: null,
        cooling: null,
    };

    const state = {
        stepIndex: 0,
        goal: 'gaming',
        budget: '110k-160k',
        build: { ...EMPTY_BUILD },
        colors: {},
        filters: {
            brand: '',
            maxPrice: '',
            sort: 'price-asc',
        },
        showAllOptions: false,
        advancedOpen: false,
        whatsThisOpen: false,
        reviewAdvancedSlot: null,
        confirmReset: false,
        compatMessage: '',
    };

    function formatKsh(amount) {
        return 'Ksh ' + Number(amount || 0).toLocaleString('en-US');
    }

    function escHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function announce(msg) {
        if (!liveAnnouncerEl) {
            return;
        }
        liveAnnouncerEl.textContent = '';
        window.requestAnimationFrame(function () {
            liveAnnouncerEl.textContent = msg;
        });
    }

    function getProduct(id) {
        return id && products[id] ? products[id] : null;
    }

    function getPartPrice(prod) {
        if (!prod) {
            return 0;
        }
        const col = state.colors[prod.id];
        if (col && prod.variants && prod.variants[col]) {
            return Number(prod.variants[col].price || prod.price || 0);
        }
        return Number(prod.price || 0);
    }

    function getPartImage(prod) {
        if (!prod) {
            return { src: '', srcset: '', alt: '' };
        }
        const col = state.colors[prod.id];
        if (col && prod.variants && prod.variants[col]) {
            const v = prod.variants[col];
            return {
                src: v.src || prod.image_src || '',
                srcset: v.srcset || prod.image_srcset || '',
                alt: v.alt || prod.alt || prod.name,
            };
        }
        return {
            src: prod.image_src || '',
            srcset: prod.image_srcset || '',
            alt: prod.alt || prod.name,
        };
    }

    function getProductsByCategory(catSlug) {
        return Object.values(products).filter(function (p) {
            return p.category === catSlug;
        });
    }

    function getMatchingPreset() {
        const exact = presets.find(function (p) {
            return (p.goals || []).includes(state.goal) && (p.budgets || []).includes(state.budget);
        });
        if (exact) {
            return exact;
        }
        const byGoal = presets.find(function (p) {
            return (p.goals || []).includes(state.goal);
        });
        return byGoal || presets[0] || null;
    }

    function estimateLoadWattage(buildObj) {
        const b = buildObj || state.build;
        const cpu = getProduct(b.cpu);
        const gpu = getProduct(b.gpu);
        const cpuTdp = cpu && cpu.meta ? Number(cpu.meta.tdp || 65) : 65;
        const gpuTdp = gpu && gpu.meta ? Number(gpu.meta.tdp || 0) : 0;
        return cpuTdp + gpuTdp + 80;
    }

    function isCompatible(slotKey, candidate, buildObj) {
        const b = buildObj || state.build;
        const m = candidate.meta || {};
        const cpu = getProduct(b.cpu);
        const mobo = getProduct(b.motherboard);
        const gpu = getProduct(b.gpu);
        const pcCase = getProduct(b.case);
        const cooler = getProduct(b.cooling);
        const ram = getProduct(b.ram);

        if (slotKey === 'motherboard') {
            if (cpu && cpu.meta && cpu.meta.socket && m.socket !== cpu.meta.socket) {
                return false;
            }
            if (ram && ram.meta && ram.meta.memory_type && m.memory_type !== ram.meta.memory_type) {
                return false;
            }
            if (pcCase && pcCase.meta && Array.isArray(pcCase.meta.supported_form_factors)) {
                if (!pcCase.meta.supported_form_factors.includes(m.form_factor)) {
                    return false;
                }
            }
        } else if (slotKey === 'ram') {
            if (mobo && mobo.meta && mobo.meta.memory_type && m.memory_type !== mobo.meta.memory_type) {
                return false;
            }
        } else if (slotKey === 'gpu') {
            if (pcCase && pcCase.meta && pcCase.meta.max_gpu_mm && m.length_mm > pcCase.meta.max_gpu_mm) {
                return false;
            }
        } else if (slotKey === 'case') {
            const supported = Array.isArray(m.supported_form_factors) ? m.supported_form_factors : [];
            if (mobo && mobo.meta && mobo.meta.form_factor && !supported.includes(mobo.meta.form_factor)) {
                return false;
            }
            if (gpu && gpu.meta && gpu.meta.length_mm && m.max_gpu_mm && gpu.meta.length_mm > m.max_gpu_mm) {
                return false;
            }
            if (cooler && cooler.meta && cooler.meta.height_mm && m.max_cooler_mm && cooler.meta.height_mm > m.max_cooler_mm) {
                return false;
            }
        } else if (slotKey === 'psu') {
            const loadW = estimateLoadWattage(b);
            const recW = gpu && gpu.meta ? Number(gpu.meta.rec_psu_w || 450) : 450;
            const minW = Math.max(loadW, recW - 100);
            if (Number(m.wattage || 0) < minW) {
                return false;
            }
        } else if (slotKey === 'cooling') {
            if (pcCase && pcCase.meta && pcCase.meta.max_cooler_mm && m.height_mm > pcCase.meta.max_cooler_mm) {
                return false;
            }
        }

        return true;
    }

    /**
     * Keep motherboard, memory, case, cooling, and PSU silently compatible when a part changes.
     */
    function syncCompatibleParts(changedSlot) {
        const notes = [];
        const cpu = getProduct(state.build.cpu);

        // 1. Ensure motherboard matches CPU socket
        if (cpu) {
            const currentMobo = getProduct(state.build.motherboard);
            const cpuSocket = cpu.meta ? cpu.meta.socket : '';
            if (!currentMobo || (cpuSocket && currentMobo.meta.socket !== cpuSocket)) {
                const validMobo = getProductsByCategory('motherboards').find(function (mb) {
                    return mb.meta && mb.meta.socket === cpuSocket;
                });
                if (validMobo) {
                    state.build.motherboard = validMobo.id;
                    if (changedSlot === 'cpu' && currentMobo) {
                        notes.push('We updated your motherboard to match your new processor.');
                    }
                }
            }
        }

        // 2. Ensure RAM matches Motherboard memory type (DDR4 vs DDR5)
        const mobo = getProduct(state.build.motherboard);
        if (mobo) {
            const memType = mobo.meta ? mobo.meta.memory_type : '';
            const currentRam = getProduct(state.build.ram);
            if (currentRam && memType && currentRam.meta.memory_type !== memType) {
                const validRam = getProductsByCategory('memory').find(function (r) {
                    return r.meta && r.meta.memory_type === memType;
                });
                if (validRam) {
                    state.build.ram = validRam.id;
                    notes.push('We updated your memory (RAM) to match your processor and board.');
                }
            }

            // 3. Ensure Case fits Motherboard form factor
            const currentCase = getProduct(state.build.case);
            if (currentCase && !isCompatible('case', currentCase, state.build)) {
                const validCase = getProductsByCategory('cases').find(function (c) {
                    return isCompatible('case', c, state.build);
                });
                if (validCase) {
                    state.build.case = validCase.id;
                    notes.push('We switched your case to one that fits your parts.');
                }
            }
        }

        // 4. Ensure Cooling is compatible (auto-pick only if CPU requires aftermarket cooler or existing cooler is incompatible)
        const currentCooler = getProduct(state.build.cooling);
        const needsCooler = cpu && cpu.id === 'xg-cpu-r7-7700x';
        if ((needsCooler && !currentCooler) || (currentCooler && !isCompatible('cooling', currentCooler, state.build))) {
            const preset = getMatchingPreset();
            const presetCooler = preset && preset.parts && preset.parts.cooling ? getProduct(preset.parts.cooling) : null;
            if (presetCooler && isCompatible('cooling', presetCooler, state.build)) {
                state.build.cooling = presetCooler.id;
            } else {
                const fallbackCooler = getProductsByCategory('cooling').find(function (c) {
                    return isCompatible('cooling', c, state.build);
                });
                state.build.cooling = fallbackCooler ? fallbackCooler.id : null;
            }
        }

        // 5. Ensure PSU meets wattage if already chosen
        const currentPsu = getProduct(state.build.psu);
        if (currentPsu && !isCompatible('psu', currentPsu, state.build)) {
            const validPsu = getProductsByCategory('power-supplies')
                .sort(function (a, b) { return a.price - b.price; })
                .find(function (p) { return isCompatible('psu', p, state.build); });
            if (validPsu) {
                state.build.psu = validPsu.id;
                notes.push('We stepped up your power supply so your graphics card has enough power.');
            }
        }

        state.compatMessage = notes.join(' ');
    }

    function getRecommendedIdForStep(stepKey) {
        const preset = getMatchingPreset();
        const presetId = preset && preset.parts ? preset.parts[stepKey] : null;
        const presetProd = getProduct(presetId);
        if (presetProd && isCompatible(stepKey, presetProd, state.build)) {
            return presetProd.id;
        }
        const stepDef = steps.find(function (s) { return s.key === stepKey; }) ||
            autoSteps.find(function (s) { return s.key === stepKey; });
        if (!stepDef || !stepDef.category) {
            return null;
        }
        const compatList = getProductsByCategory(stepDef.category)
            .filter(function (p) { return isCompatible(stepKey, p, state.build); })
            .sort(function (a, b) { return a.price - b.price; });
        return compatList.length > 0 ? compatList[0].id : null;
    }

    function getChosenSlotKeys() {
        return ['cpu', 'gpu', 'ram', 'storage', 'case', 'psu', 'motherboard', 'cooling'];
    }

    function getBuildTotal() {
        return getChosenSlotKeys().reduce(function (sum, key) {
            return sum + getPartPrice(getProduct(state.build[key]));
        }, 0);
    }

    function getSelectedCount() {
        return getChosenSlotKeys().filter(function (key) {
            return Boolean(getProduct(state.build[key]));
        }).length;
    }

    function saveSession() {
        try {
            window.sessionStorage.setItem(STORAGE_KEY, JSON.stringify({
                stepIndex: state.stepIndex,
                goal: state.goal,
                budget: state.budget,
                build: state.build,
                colors: state.colors,
            }));
        } catch (_err) {
            // Ignore storage quota errors
        }
    }

    function loadInitialState() {
        if (config.hasShareParam && config.initialBuild) {
            const hasAnyShared = Object.values(config.initialBuild).some(Boolean);
            if (hasAnyShared) {
                state.build = { ...EMPTY_BUILD, ...config.initialBuild };
                state.colors = { ...(config.initialColors || {}) };
                syncCompatibleParts('');
                state.stepIndex = steps.length - 1;
                return;
            }
        }

        try {
            const raw = window.sessionStorage.getItem(STORAGE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (parsed && typeof parsed === 'object') {
                    if (typeof parsed.goal === 'string') {
                        state.goal = parsed.goal;
                    }
                    if (typeof parsed.budget === 'string') {
                        state.budget = parsed.budget;
                    }
                    if (parsed.build && typeof parsed.build === 'object') {
                        Object.keys(EMPTY_BUILD).forEach(function (k) {
                            const pid = parsed.build[k];
                            if (typeof pid === 'string' && getProduct(pid)) {
                                state.build[k] = pid;
                            }
                        });
                    }
                    if (parsed.colors && typeof parsed.colors === 'object') {
                        state.colors = parsed.colors;
                    }
                    if (typeof parsed.stepIndex === 'number' && parsed.stepIndex >= 0 && parsed.stepIndex < steps.length) {
                        state.stepIndex = parsed.stepIndex;
                    }
                }
            }
        } catch (_err) {
            // Ignore malformed sessionStorage
        }
    }

    function buildShareUrl() {
        const tokens = [];
        getChosenSlotKeys().forEach(function (k) {
            const pid = state.build[k];
            if (pid) {
                const col = state.colors[pid];
                tokens.push(col ? pid + '.' + col : pid);
            }
        });
        const base = window.location.origin + window.location.pathname;
        return tokens.length > 0 ? base + '?build=' + encodeURIComponent(tokens.join(',')) : base;
    }

    function buildWhatsAppUrl() {
        const lines = ['Hello XGAMERtechnologies, please check this custom PC build for me:'];
        const labels = {
            cpu: 'Processor (CPU)',
            gpu: 'Graphics card (GPU)',
            ram: 'Memory (RAM)',
            storage: 'Storage (SSD)',
            case: 'Case',
            psu: 'Power supply (PSU)',
            motherboard: 'Motherboard',
            cooling: 'Cooling',
        };
        getChosenSlotKeys().forEach(function (k) {
            const prod = getProduct(state.build[k]);
            if (prod) {
                const col = state.colors[prod.id];
                const colText = col && prod.variants && prod.variants[col] ? ' (' + prod.variants[col].label + ')' : '';
                lines.push('- ' + labels[k] + ': ' + prod.name + colText + ' — ' + formatKsh(getPartPrice(prod)));
            }
        });
        lines.push('Total: ' + formatKsh(getBuildTotal()) + ' (Free Nairobi assembly)');
        return 'https://wa.me/' + whatsappDigits + '?text=' + encodeURIComponent(lines.join('\n'));
    }

    function applyPreset(preset) {
        if (!preset || !preset.parts) {
            return;
        }
        state.build = { ...EMPTY_BUILD };
        Object.keys(preset.parts).forEach(function (k) {
            if (k in state.build && getProduct(preset.parts[k])) {
                state.build[k] = preset.parts[k];
            }
        });
        state.compatMessage = '';
        syncCompatibleParts('');
    }

    function updateTopBar() {
        const currentStep = steps[state.stepIndex] || steps[0];
        const total = getBuildTotal();
        const count = getSelectedCount();

        if (stepIndicatorEl) {
            stepIndicatorEl.textContent = 'Step ' + (state.stepIndex + 1) + ' of ' + steps.length;
        }
        if (totalTopEl) {
            totalTopEl.textContent = 'Total: ' + formatKsh(total);
        }
        if (progressBarEl) {
            progressBarEl.value = state.stepIndex + 1;
        }
        if (summaryCountEl) {
            summaryCountEl.textContent = String(count);
        }
        if (summaryListEl) {
            if (count === 0) {
                summaryListEl.innerHTML = '<li class="wizard-summary-empty">No parts chosen yet. Pick your goal below to get started.</li>';
            } else {
                const slotNames = {
                    cpu: 'Processor',
                    gpu: 'Graphics card',
                    ram: 'Memory',
                    storage: 'Storage',
                    case: 'Case',
                    psu: 'Power supply',
                    motherboard: 'Motherboard (auto)',
                    cooling: 'Cooling (auto)',
                };
                summaryListEl.innerHTML = getChosenSlotKeys().map(function (k) {
                    const p = getProduct(state.build[k]);
                    if (!p) {
                        return '';
                    }
                    return '<li class="wizard-summary-item">' +
                        '<span class="wizard-summary-role">' + escHtml(slotNames[k]) + '</span>' +
                        '<span class="wizard-summary-name">' + escHtml(p.name) + '</span>' +
                        '<span class="wizard-summary-price mono-nums">' + escHtml(formatKsh(getPartPrice(p))) + '</span>' +
                        '</li>';
                }).join('');
            }
        }

        if (compatBannerEl) {
            if (state.compatMessage && state.stepIndex > 0) {
                compatBannerEl.textContent = state.compatMessage;
                compatBannerEl.hidden = false;
            } else {
                compatBannerEl.hidden = true;
            }
        }

        // Footer nav visibility (steps 2 to 7)
        const isMiddleStep = state.stepIndex > 0 && state.stepIndex < steps.length - 1;
        if (footerNavEl) {
            footerNavEl.hidden = !isMiddleStep;
        }
        if (isMiddleStep && nextBtn && currentStep) {
            const isLastPickStep = state.stepIndex === steps.length - 2;
            nextBtn.textContent = isLastPickStep ? 'Review my build' : 'Next';
        }
    }

    function renderGoalStep(step) {
        const preset = getMatchingPreset();
        const presetTotal = preset ? preset.total : 0;
        const keyNames = [];
        if (preset && preset.parts) {
            ['cpu', 'gpu', 'ram', 'storage'].forEach(function (k) {
                const p = getProduct(preset.parts[k]);
                if (p) {
                    keyNames.push(p.name);
                }
            });
        }

        const goalsHtml = goals.map(function (g) {
            const active = state.goal === g.id;
            return '<button type="button" class="wizard-choice-tile' + (active ? ' is-selected' : '') + '" data-goal-id="' + escHtml(g.id) + '" aria-pressed="' + (active ? 'true' : 'false') + '">' +
                '<span class="wizard-choice-title">' + escHtml(g.label) + '</span>' +
                '<span class="wizard-choice-desc">' + escHtml(g.description) + '</span>' +
                '</button>';
        }).join('');

        const budgetsHtml = budgets.map(function (b) {
            const active = state.budget === b.id;
            return '<button type="button" class="wizard-budget-pill' + (active ? ' is-selected' : '') + '" data-budget-id="' + escHtml(b.id) + '" aria-pressed="' + (active ? 'true' : 'false') + '">' +
                '<span class="wizard-budget-label">' + escHtml(b.label) + '</span>' +
                '<span class="wizard-budget-hint">' + escHtml(b.hint) + '</span>' +
                '</button>';
        }).join('');

        stageEl.innerHTML =
            '<section class="wizard-screen" aria-labelledby="wizardHeading">' +
            '  <h1 id="wizardHeading" class="wizard-heading" tabindex="-1">' + escHtml(step.title) + '</h1>' +
            '  <p class="wizard-lead">' + escHtml(step.explanation) + '</p>' +
            '  <div class="wizard-section">' +
            '    <div class="wizard-goal-grid" role="group" aria-label="Main use for this PC">' + goalsHtml + '</div>' +
            '  </div>' +
            '  <div class="wizard-section">' +
            '    <h2 class="wizard-subheading">What is your budget?</h2>' +
            '    <div class="wizard-budget-grid" role="group" aria-label="Budget range">' + budgetsHtml + '</div>' +
            '  </div>' +
            (preset ? (
                '<div class="wizard-suggested-box" aria-label="Our suggested build">' +
                '  <div class="wizard-suggested-top">' +
                '    <div>' +
                '      <span class="wizard-suggested-eyebrow">Our suggested build</span>' +
                '      <h2 class="wizard-suggested-title">' + escHtml(preset.name) + '</h2>' +
                '      <p class="wizard-suggested-desc">' + escHtml(preset.subtitle) + '</p>' +
                '    </div>' +
                '    <div class="wizard-suggested-price mono-nums">' + escHtml(formatKsh(presetTotal)) + '</div>' +
                '  </div>' +
                '  <p class="wizard-suggested-parts">' + escHtml(keyNames.join(' · ')) + '</p>' +
                '  <div class="wizard-suggested-actions">' +
                '    <button type="button" id="useSuggestedBtn" class="builder-btn-primary wizard-cta-lg">Use this build</button>' +
                '    <button type="button" id="customiseStepsBtn" class="builder-btn-outline wizard-cta-lg">Customise step by step</button>' +
                '  </div>' +
                '</div>'
            ) : '') +
            '</section>';
    }

    function getFilteredCompatibleParts(step) {
        const all = getProductsByCategory(step.category);
        let compat = all.filter(function (p) {
            return isCompatible(step.key, p, state.build);
        });

        const hiddenCount = all.length - compat.length;

        if (state.filters.brand) {
            compat = compat.filter(function (p) {
                return p.brand === state.filters.brand;
            });
        }
        const maxP = Number(state.filters.maxPrice || 0);
        if (maxP > 0) {
            compat = compat.filter(function (p) {
                return getPartPrice(p) <= maxP;
            });
        }

        if (state.filters.sort === 'price-desc') {
            compat.sort(function (a, b) { return b.price - a.price; });
        } else {
            compat.sort(function (a, b) { return a.price - b.price; });
        }

        return { items: compat, hiddenCount: hiddenCount, allBrands: Array.from(new Set(all.map(function (p) { return p.brand; }).filter(Boolean))).sort() };
    }

    function getTierLabels(count) {
        if (count === 1) {
            return ['Good'];
        }
        if (count === 2) {
            return ['Good', 'Best'];
        }
        return ['Good', 'Better', 'Best'];
    }

    function renderPartStep(step) {
        const recId = getRecommendedIdForStep(step.key);
        // On Power supply step, auto-pick compatible PSU if none selected yet
        if (step.key === 'psu' && !state.build.psu && recId) {
            state.build.psu = recId;
            saveSession();
            updateTopBar();
        }
        if (!state.build[step.key] && recId && step.key !== 'gpu') {
            // Keep unselected until user clicks or skips, EXCEPT PSU which says "We picked a compatible one for you"
        }

        const filtered = getFilteredCompatibleParts(step);
        const compatParts = filtered.items;
        const limit = state.showAllOptions ? compatParts.length : 3;
        const visibleParts = compatParts.slice(0, limit);
        const tierLabels = getTierLabels(visibleParts.length);

        const selectedId = state.build[step.key];
        const goalObj = goals.find(function (g) { return g.id === state.goal; });
        const goalName = goalObj ? goalObj.label : 'your build';

        const compatHint = filtered.hiddenCount > 0
            ? '<p class="wizard-compat-note">Some options are hidden because they will not fit the parts you chose. Here are options that do.</p>'
            : '';

        const psuAutoNote = step.key === 'psu'
            ? '<p class="wizard-compat-note">We picked a compatible one for you based on your parts. You can change it below or click Next.</p>'
            : '';

        const cardsHtml = visibleParts.length === 0
            ? '<div class="wizard-empty-box"><p>No parts match those advanced filters.</p><button type="button" id="resetFiltersBtn" class="builder-btn-outline">Show all compatible options</button></div>'
            : visibleParts.map(function (prod, idx) {
                const isSelected = selectedId === prod.id;
                const isRec = recId === prod.id;
                const tier = idx < 3 ? tierLabels[idx] : 'Option ' + (idx + 1);
                const img = getPartImage(prod);
                const price = getPartPrice(prod);

                const specsHtml = (prod.plain_specs || []).map(function (sp) {
                    return '<div class="wizard-spec-row"><dt>' + escHtml(sp.label) + '</dt><dd>' + escHtml(sp.value) + '</dd></div>';
                }).join('');

                let swatchesHtml = '';
                if (prod.variants && Object.keys(prod.variants).length > 1) {
                    const activeCol = state.colors[prod.id] || Object.keys(prod.variants)[0];
                    swatchesHtml = '<div class="wizard-swatches" role="group" aria-label="Color options">' +
                        Object.keys(prod.variants).map(function (colKey) {
                            const v = prod.variants[colKey];
                            const isColActive = activeCol === colKey;
                            return '<button type="button" class="wizard-swatch-btn' + (isColActive ? ' is-selected' : '') + '" data-swatch-prod="' + escHtml(prod.id) + '" data-swatch-col="' + escHtml(colKey) + '" aria-pressed="' + (isColActive ? 'true' : 'false') + '">' +
                                '<span class="wizard-swatch-dot wizard-swatch-dot--' + escHtml(colKey) + '"></span>' +
                                '<span>' + escHtml(v.label) + '</span>' +
                                '</button>';
                        }).join('') +
                        '</div>';
                }

                return '<article class="wizard-part-card' + (isSelected ? ' is-selected' : '') + (isRec ? ' is-recommended' : '') + '">' +
                    '  <div class="wizard-part-top">' +
                    '    <span class="wizard-tier-label">' + escHtml(tier) + '</span>' +
                    (isRec ? '<span class="wizard-rec-tag">Recommended for you · Fits ' + escHtml(goalName) + '</span>' : '') +
                    '  </div>' +
                    '  <div class="wizard-part-main">' +
                    '    <div class="wizard-part-thumb">' +
                    (img.src ? '<img src="' + escHtml(img.src) + '" srcset="' + escHtml(img.srcset) + '" sizes="96px" alt="' + escHtml(img.alt) + '" width="96" height="96" loading="lazy">' : '') +
                    '    </div>' +
                    '    <div class="wizard-part-info">' +
                    '      <h2 class="wizard-part-name">' + escHtml(prod.name) + '</h2>' +
                    '      <p class="wizard-part-goodfor">' + escHtml(prod.good_for) + '</p>' +
                    swatchesHtml +
                    '    </div>' +
                    '    <div class="wizard-part-aside">' +
                    '      <div class="wizard-part-price mono-nums">' + escHtml(formatKsh(price)) + '</div>' +
                    '      <button type="button" class="' + (isSelected ? 'builder-btn-primary' : 'builder-btn-outline') + ' wizard-choose-btn" data-select-part="' + escHtml(prod.id) + '" aria-pressed="' + (isSelected ? 'true' : 'false') + '">' +
                    (isSelected ? 'Selected' : 'Choose') +
                    '      </button>' +
                    '    </div>' +
                    '  </div>' +
                    '  <details class="wizard-details">' +
                    '    <summary class="wizard-details-summary">Details</summary>' +
                    '    <dl class="wizard-spec-list">' + specsHtml + '</dl>' +
                    '  </details>' +
                    '</article>';
            }).join('');

        const seeMoreHtml = (!state.showAllOptions && compatParts.length > 3)
            ? '<button type="button" id="seeMoreOptionsBtn" class="wizard-text-link">See more options (' + (compatParts.length - 3) + ' more)</button>'
            : '';

        const brandOptions = filtered.allBrands.map(function (b) {
            return '<option value="' + escHtml(b) + '"' + (state.filters.brand === b ? ' selected' : '') + '>' + escHtml(b) + '</option>';
        }).join('');

        const advancedHtml =
            '<div class="wizard-advanced-wrap">' +
            '  <button type="button" id="advancedToggleBtn" class="wizard-text-link" aria-expanded="' + (state.advancedOpen ? 'true' : 'false') + '" aria-controls="advancedPanel">' +
            (state.advancedOpen ? 'Hide advanced options' : 'Advanced options') +
            '  </button>' +
            '  <div id="advancedPanel" class="wizard-advanced-panel"' + (state.advancedOpen ? '' : ' hidden') + '>' +
            '    <div class="wizard-advanced-grid">' +
            '      <label class="wizard-field"><span>Brand</span><select id="advBrandSelect"><option value="">All brands</option>' + brandOptions + '</select></label>' +
            '      <label class="wizard-field"><span>Sort by</span><select id="advSortSelect"><option value="price-asc"' + (state.filters.sort === 'price-asc' ? ' selected' : '') + '>Price: low to high</option><option value="price-desc"' + (state.filters.sort === 'price-desc' ? ' selected' : '') + '>Price: high to low</option></select></label>' +
            '      <label class="wizard-field"><span>Max price (Ksh)</span><input id="advMaxPriceInput" type="number" min="0" step="1000" placeholder="Any" value="' + escHtml(state.filters.maxPrice) + '"></label>' +
            '    </div>' +
            '  </div>' +
            '</div>';

        stageEl.innerHTML =
            '<section class="wizard-screen" aria-labelledby="wizardHeading">' +
            '  <div class="wizard-step-head">' +
            '    <h1 id="wizardHeading" class="wizard-heading" tabindex="-1">' + escHtml(step.title) + '</h1>' +
            '    <button type="button" id="whatsThisBtn" class="wizard-help-btn" aria-expanded="' + (state.whatsThisOpen ? 'true' : 'false') + '" aria-controls="whatsThisPanel">What&#39;s this?</button>' +
            '  </div>' +
            '  <div id="whatsThisPanel" class="wizard-help-box"' + (state.whatsThisOpen ? '' : ' hidden') + '>' + escHtml(step.whats_this) + '</div>' +
            '  <p class="wizard-lead">' + escHtml(step.explanation) + '</p>' +
            compatHint +
            psuAutoNote +
            '  <div class="wizard-cards-stack">' + cardsHtml + '</div>' +
            '  <div class="wizard-below-cards">' + seeMoreHtml + advancedHtml + '</div>' +
            '</section>';
    }

    function renderReviewStep(step) {
        // Auto-fill any missing essential compatibility parts if user jumped here
        syncCompatibleParts('');
        if (!state.build.motherboard) {
            state.build.motherboard = getRecommendedIdForStep('motherboard');
        }
        if (!state.build.psu) {
            state.build.psu = getRecommendedIdForStep('psu');
        }

        const primarySlots = [
            { key: 'cpu', label: 'Processor (CPU)', stepIdx: 1 },
            { key: 'gpu', label: 'Graphics card (GPU)', stepIdx: 2 },
            { key: 'ram', label: 'Memory (RAM)', stepIdx: 3 },
            { key: 'storage', label: 'Storage (SSD)', stepIdx: 4 },
            { key: 'case', label: 'Case', stepIdx: 5 },
            { key: 'psu', label: 'Power supply (PSU)', stepIdx: 6 },
        ];

        const primaryRowsHtml = primarySlots.map(function (slot) {
            const prod = getProduct(state.build[slot.key]);
            if (!prod) {
                return '<div class="wizard-review-row">' +
                    '  <div class="wizard-review-body">' +
                    '    <span class="wizard-review-role">' + escHtml(slot.label) + '</span>' +
                    '    <span class="wizard-review-name wizard-muted">Not selected</span>' +
                    '  </div>' +
                    '  <div class="wizard-review-end">' +
                    '    <button type="button" class="wizard-text-link" data-jump-step="' + slot.stepIdx + '">Choose</button>' +
                    '  </div>' +
                    '</div>';
            }
            const img = getPartImage(prod);
            const col = state.colors[prod.id];
            const colLabel = col && prod.variants && prod.variants[col] ? ' · ' + prod.variants[col].label : '';
            return '<div class="wizard-review-row">' +
                '  <div class="wizard-review-thumb">' +
                (img.src ? '<img src="' + escHtml(img.src) + '" alt="' + escHtml(img.alt) + '" width="56" height="56" loading="lazy">' : '') +
                '  </div>' +
                '  <div class="wizard-review-body">' +
                '    <span class="wizard-review-role">' + escHtml(slot.label) + '</span>' +
                '    <span class="wizard-review-name">' + escHtml(prod.name + colLabel) + '</span>' +
                '  </div>' +
                '  <div class="wizard-review-end">' +
                '    <span class="wizard-review-price mono-nums">' + escHtml(formatKsh(getPartPrice(prod))) + '</span>' +
                '    <button type="button" class="wizard-text-link" data-jump-step="' + slot.stepIdx + '">Change</button>' +
                '  </div>' +
                '</div>';
        }).join('');

        const autoRowsHtml = autoSteps.map(function (aStep) {
            const prod = getProduct(state.build[aStep.key]);
            const isEditing = state.reviewAdvancedSlot === aStep.key;
            let pickerHtml = '';
            if (isEditing) {
                const options = getProductsByCategory(aStep.category).filter(function (p) {
                    return isCompatible(aStep.key, p, state.build);
                });
                pickerHtml = '<div class="wizard-auto-picker">' +
                    options.map(function (opt) {
                        const active = state.build[aStep.key] === opt.id;
                        return '<button type="button" class="wizard-auto-option' + (active ? ' is-selected' : '') + '" data-auto-slot="' + escHtml(aStep.key) + '" data-auto-prod="' + escHtml(opt.id) + '">' +
                            '<span>' + escHtml(opt.name) + '</span>' +
                            '<span class="mono-nums">' + escHtml(formatKsh(opt.price)) + '</span>' +
                            '</button>';
                    }).join('') +
                    '</div>';
            }

            return '<div class="wizard-review-auto-item">' +
                '  <div class="wizard-review-row">' +
                '    <div class="wizard-review-body">' +
                '      <span class="wizard-review-role">' + escHtml(aStep.label) + ' · We picked a compatible one for you</span>' +
                '      <span class="wizard-review-name">' + escHtml(prod ? prod.name : 'Included with processor (stock cooler)') + '</span>' +
                '    </div>' +
                '    <div class="wizard-review-end">' +
                '      <span class="wizard-review-price mono-nums">' + escHtml(prod ? formatKsh(getPartPrice(prod)) : 'Included') + '</span>' +
                '      <button type="button" class="wizard-text-link" data-toggle-auto="' + escHtml(aStep.key) + '">' + (isEditing ? 'Done' : 'Change') + '</button>' +
                '    </div>' +
                '  </div>' +
                pickerHtml +
                '</div>';
        }).join('');

        const total = getBuildTotal();
        const waUrl = buildWhatsAppUrl();

        stageEl.innerHTML =
            '<section class="wizard-screen" aria-labelledby="wizardHeading">' +
            '  <h1 id="wizardHeading" class="wizard-heading" tabindex="-1">' + escHtml(step.title) + '</h1>' +
            '  <p class="wizard-lead">' + escHtml(step.explanation) + '</p>' +
            '  <div class="wizard-reassure">Our team will check this build for you before you pay.</div>' +
            '  <div class="wizard-review-card">' + primaryRowsHtml + '</div>' +
            '  <details class="wizard-auto-details"' + (state.reviewAdvancedSlot ? ' open' : '') + '>' +
            '    <summary class="wizard-auto-summary">Advanced: Motherboard &amp; Cooling (auto-picked for compatibility)</summary>' +
            '    <div class="wizard-review-card wizard-review-auto-card">' + autoRowsHtml + '</div>' +
            '  </details>' +
            '  <div class="wizard-total-box">' +
            '    <div>' +
            '      <div class="wizard-total-label">Total price</div>' +
            '      <div class="wizard-total-sub">Includes free assembly in Nairobi</div>' +
            '    </div>' +
            '    <div class="wizard-total-value mono-nums">' + escHtml(formatKsh(total)) + '</div>' +
            '  </div>' +
            '  <div class="wizard-finish-actions">' +
            '    <a href="' + escHtml(waUrl) + '" target="_blank" rel="noopener noreferrer" class="builder-btn-primary wizard-wa-btn">Send my build on WhatsApp</a>' +
            '    <div class="wizard-secondary-links">' +
            '      <button type="button" id="copyShareBtn" class="wizard-text-link">Copy share link</button>' +
            '      <button type="button" id="printQuoteBtn" class="wizard-text-link">Print quote</button>' +
            '      <button type="button" id="startOverBtn" class="wizard-text-link">Start over</button>' +
            '    </div>' +
            '    <div id="shareCopyStatus" class="wizard-copy-status" role="status" hidden>Share link copied.</div>' +
            '    <div id="startOverConfirm" class="wizard-confirm-bar"' + (state.confirmReset ? '' : ' hidden') + '>' +
            '      <span>Clear your current build and start from Step 1?</span>' +
            '      <div class="wizard-confirm-btns">' +
            '        <button type="button" id="confirmResetYes" class="builder-btn-danger">Yes, start over</button>' +
            '        <button type="button" id="confirmResetNo" class="builder-btn-outline">Keep build</button>' +
            '      </div>' +
            '    </div>' +
            '  </div>' +
            '</section>';
    }

    function render(focusHeading) {
        const step = steps[state.stepIndex] || steps[0];
        updateTopBar();

        if (step.key === 'goal') {
            renderGoalStep(step);
        } else if (step.key === 'review') {
            renderReviewStep(step);
        } else {
            renderPartStep(step);
        }

        saveSession();

        if (focusHeading) {
            const heading = document.getElementById('wizardHeading');
            if (heading) {
                heading.focus({ preventScroll: false });
            }
            window.scrollTo({ top: 0, behavior: 'auto' });
        }
    }

    function goToStep(newIndex) {
        if (newIndex < 0 || newIndex >= steps.length) {
            return;
        }
        state.stepIndex = newIndex;
        state.showAllOptions = false;
        state.advancedOpen = false;
        state.whatsThisOpen = false;
        state.reviewAdvancedSlot = null;
        state.confirmReset = false;
        state.filters = { brand: '', maxPrice: '', sort: 'price-asc' };
        render(true);
        const s = steps[newIndex];
        announce('Step ' + (newIndex + 1) + ' of ' + steps.length + ': ' + s.title);
    }

    // Top summary drawer toggle
    if (summaryToggleBtn && summaryDrawerEl) {
        summaryToggleBtn.addEventListener('click', function () {
            const isOpen = summaryToggleBtn.getAttribute('aria-expanded') === 'true';
            summaryToggleBtn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            summaryDrawerEl.hidden = isOpen;
        });
    }

    // Bottom navigation buttons
    if (backBtn) {
        backBtn.addEventListener('click', function () {
            goToStep(state.stepIndex - 1);
        });
    }

    if (skipBtn) {
        skipBtn.addEventListener('click', function () {
            const step = steps[state.stepIndex];
            if (step && step.category) {
                const recId = getRecommendedIdForStep(step.key);
                if (recId) {
                    state.build[step.key] = recId;
                    syncCompatibleParts(step.key);
                }
            }
            goToStep(state.stepIndex + 1);
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            const step = steps[state.stepIndex];
            if (step && step.category && !state.build[step.key]) {
                const recId = getRecommendedIdForStep(step.key);
                if (recId) {
                    state.build[step.key] = recId;
                    syncCompatibleParts(step.key);
                }
            }
            goToStep(state.stepIndex + 1);
        });
    }

    // Delegated stage events
    stageEl.addEventListener('click', function (e) {
        const goalBtn = e.target.closest('[data-goal-id]');
        if (goalBtn) {
            state.goal = goalBtn.getAttribute('data-goal-id') || 'gaming';
            render(false);
            return;
        }

        const budgetBtn = e.target.closest('[data-budget-id]');
        if (budgetBtn) {
            state.budget = budgetBtn.getAttribute('data-budget-id') || '110k-160k';
            render(false);
            return;
        }

        if (e.target.closest('#useSuggestedBtn')) {
            applyPreset(getMatchingPreset());
            goToStep(steps.length - 1);
            return;
        }

        if (e.target.closest('#customiseStepsBtn')) {
            applyPreset(getMatchingPreset());
            goToStep(1);
            return;
        }

        if (e.target.closest('#whatsThisBtn')) {
            state.whatsThisOpen = !state.whatsThisOpen;
            render(false);
            return;
        }

        const swatchBtn = e.target.closest('[data-swatch-prod]');
        if (swatchBtn) {
            const pid = swatchBtn.getAttribute('data-swatch-prod');
            const col = swatchBtn.getAttribute('data-swatch-col');
            if (pid && col) {
                state.colors[pid] = col;
                render(false);
            }
            return;
        }

        const selectBtn = e.target.closest('[data-select-part]');
        if (selectBtn) {
            const pid = selectBtn.getAttribute('data-select-part');
            const step = steps[state.stepIndex];
            if (pid && step && step.key) {
                state.build[step.key] = pid;
                syncCompatibleParts(step.key);
                render(false);
                const prod = getProduct(pid);
                if (prod) {
                    announce('Selected ' + prod.name);
                }
            }
            return;
        }

        if (e.target.closest('#seeMoreOptionsBtn')) {
            state.showAllOptions = true;
            render(false);
            return;
        }

        if (e.target.closest('#advancedToggleBtn')) {
            state.advancedOpen = !state.advancedOpen;
            render(false);
            return;
        }

        if (e.target.closest('#resetFiltersBtn')) {
            state.filters = { brand: '', maxPrice: '', sort: 'price-asc' };
            render(false);
            return;
        }

        const jumpBtn = e.target.closest('[data-jump-step]');
        if (jumpBtn) {
            const idx = Number(jumpBtn.getAttribute('data-jump-step'));
            if (!Number.isNaN(idx)) {
                goToStep(idx);
            }
            return;
        }

        const toggleAutoBtn = e.target.closest('[data-toggle-auto]');
        if (toggleAutoBtn) {
            const slot = toggleAutoBtn.getAttribute('data-toggle-auto');
            state.reviewAdvancedSlot = state.reviewAdvancedSlot === slot ? null : slot;
            render(false);
            return;
        }

        const autoOptBtn = e.target.closest('[data-auto-slot]');
        if (autoOptBtn) {
            const slot = autoOptBtn.getAttribute('data-auto-slot');
            const pid = autoOptBtn.getAttribute('data-auto-prod');
            if (slot && pid) {
                state.build[slot] = pid;
                syncCompatibleParts(slot);
                state.reviewAdvancedSlot = null;
                render(false);
            }
            return;
        }

        if (e.target.closest('#copyShareBtn')) {
            const url = buildShareUrl();
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(function () {
                    const statusEl = document.getElementById('shareCopyStatus');
                    if (statusEl) {
                        statusEl.hidden = false;
                    }
                    announce('Share link copied to clipboard.');
                }).catch(function () {
                    window.prompt('Copy this share link:', url);
                });
            } else {
                window.prompt('Copy this share link:', url);
            }
            return;
        }

        if (e.target.closest('#printQuoteBtn')) {
            if (printDateEl) {
                printDateEl.textContent = 'Date: ' + new Date().toLocaleDateString('en-KE');
            }
            window.print();
            return;
        }

        if (e.target.closest('#startOverBtn')) {
            state.confirmReset = true;
            render(false);
            return;
        }

        if (e.target.closest('#confirmResetNo')) {
            state.confirmReset = false;
            render(false);
            return;
        }

        if (e.target.closest('#confirmResetYes')) {
            state.build = { ...EMPTY_BUILD };
            state.colors = {};
            state.compatMessage = '';
            state.confirmReset = false;
            try {
                window.sessionStorage.removeItem(STORAGE_KEY);
            } catch (_err) {
                // Ignore
            }
            goToStep(0);
        }
    });

    stageEl.addEventListener('change', function (e) {
        if (e.target.id === 'advBrandSelect') {
            state.filters.brand = e.target.value;
            render(false);
        } else if (e.target.id === 'advSortSelect') {
            state.filters.sort = e.target.value;
            render(false);
        } else if (e.target.id === 'advMaxPriceInput') {
            state.filters.maxPrice = e.target.value;
            render(false);
        }
    });

    // Initialize
    loadInitialState();
    render(false);
})();
