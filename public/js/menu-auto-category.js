(function () {
    function normalize(text) {
        return String(text || '')
            .toLowerCase()
            .replace(/[^a-z0-9\s]+/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function escapeRegex(s) {
        return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function containsTerm(haystack, term) {
        if (!haystack || !term) return false;
        const re = new RegExp('(?:^|\\s)' + escapeRegex(term) + '(?:$|\\s)');
        return re.test(haystack);
    }

    function findMatchingOption(options, patterns) {
        for (const pattern of patterns) {
            const p = normalize(pattern);
            for (const opt of options) {
                const c = opt.norm;
                if (c === p || c.includes(p) || (c.length >= 3 && p.includes(c))) {
                    return opt;
                }
            }
        }
        return null;
    }

    function classify(name, description, options, rules) {
        const normName = normalize(name);
        const normDesc = normalize(description);
        if (!normName && !normDesc) return null;

        // Prioritas 1: Nama menu menyebut langsung nama kategori aktif di outlet
        const sortedByLen = [...options].sort((a, b) => b.norm.length - a.norm.length);
        for (const opt of sortedByLen) {
            if (opt.norm.length >= 3 && containsTerm(normName, opt.norm)) {
                return opt;
            }
        }

        // Prioritas 2: Skor kamus kata kunci (nama 3x, deskripsi 1x)
        let bestOpt = null;
        let bestScore = 0;

        for (const rule of rules) {
            const matchedOpt = findMatchingOption(options, rule.category_patterns || []);
            if (!matchedOpt) continue;

            let score = 0;
            for (const kw of rule.keywords || []) {
                const term = normalize(kw);
                if (!term) continue;
                const specBonus = term.includes(' ') ? 2 : 0;
                if (containsTerm(normName, term)) {
                    score += 3 + specBonus;
                } else if (normDesc && containsTerm(normDesc, term)) {
                    score += 1 + (specBonus > 0 ? 1 : 0);
                }
            }

            if (score > bestScore) {
                bestScore = score;
                bestOpt = matchedOpt;
            }
        }

        return bestScore > 0 ? bestOpt : null;
    }

    window.initMenuAutoCategory = function initMenuAutoCategory(config) {
        const nameInput = document.getElementById(config.nameId || 'menu-name');
        const descInput = document.getElementById(config.descId || 'menu-description');
        const selectEl = document.getElementById(config.selectId || 'menu-category');
        const itemIdInput = document.getElementById(config.itemId || 'menu-item-id');
        const hintEl = document.getElementById(config.hintId || 'menu-category-auto-hint');
        const rules = Array.isArray(config.rules) ? config.rules : [];

        if (!nameInput || !selectEl || !rules.length) {
            return { reset() {}, pause() {} };
        }

        const options = Array.from(selectEl.options)
            .filter((o) => o.value && o.value !== 'auto')
            .map((o) => ({
                value: o.value,
                label: o.textContent.trim(),
                norm: normalize(o.textContent),
            }));

        let manualOverride = Boolean(itemIdInput && itemIdInput.value);
        let autoAppliedValue = '';

        function renderHint(mode, label) {
            if (!hintEl) return;
            if (mode === 'auto' && label) {
                hintEl.innerHTML =
                    '<span class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-[#21265d] ring-1 ring-indigo-200/80">' +
                    'Otomatis dipilih: <strong>' + label.replace(/</g, '&lt;') + '</strong>' +
                    '</span>' +
                    '<span class="text-[11px] text-slate-400">Tetap dapat diganti manual.</span>';
                hintEl.classList.remove('hidden');
            } else if (mode === 'manual') {
                hintEl.innerHTML =
                    '<span class="text-[11px] text-slate-400">Kategori diatur manual.</span>' +
                    '<button type="button" data-redetect class="text-[11px] font-semibold text-[#21265d] hover:underline">Deteksi otomatis</button>';
                hintEl.classList.remove('hidden');
                const btn = hintEl.querySelector('[data-redetect]');
                if (btn) {
                    btn.addEventListener('click', () => {
                        manualOverride = false;
                        run();
                    });
                }
            } else {
                hintEl.innerHTML = '';
                hintEl.classList.add('hidden');
            }
        }

        function run() {
            if (manualOverride) return;
            if (itemIdInput && itemIdInput.value) return;

            const match = classify(nameInput.value, descInput ? descInput.value : '', options, rules);
            if (match) {
                if (selectEl.value !== match.value) {
                    selectEl.value = match.value;
                }
                autoAppliedValue = match.value;
                renderHint('auto', match.label);
            } else {
                if (autoAppliedValue && selectEl.value === autoAppliedValue) {
                    selectEl.value = '';
                }
                autoAppliedValue = '';
                renderHint('none', '');
            }
        }

        nameInput.addEventListener('input', run);
        if (descInput) descInput.addEventListener('input', run);

        selectEl.addEventListener('change', () => {
            if (itemIdInput && itemIdInput.value) return;
            manualOverride = true;
            autoAppliedValue = '';
            renderHint(selectEl.value ? 'manual' : 'none', '');
        });

        return {
            reset() {
                manualOverride = false;
                autoAppliedValue = '';
                renderHint('none', '');
            },
            pause() {
                manualOverride = true;
                autoAppliedValue = '';
                renderHint('none', '');
            },
            run,
        };
    };
})();
