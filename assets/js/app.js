document.addEventListener('DOMContentLoaded', () => {
    const bodyEl = document.body;
    const toastStack = document.getElementById('finaraToasts');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileMenuSheet = document.getElementById('mobileMenuSheet');
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
    const isDesktop = () => window.matchMedia('(min-width: 768px)').matches;
    

    // Collapsible Gemini-style Sidebar Rail (>= 768px) + Instant-Swap Tooltip + Ctrl+B
    const htmlEl = document.documentElement;
    const railToggleBtn = document.getElementById('railToggleBtn');
    const railTooltip = document.getElementById('railTooltip');
    let tipVisible = false;
    let tipHideTimer = null;

    const hideRailTip = () => {
        if (!railTooltip) return;
        railTooltip.classList.remove('visible');
        railTooltip.setAttribute('aria-hidden', 'true');
        clearTimeout(tipHideTimer);
        tipHideTimer = setTimeout(() => { tipVisible = false; }, 160);
    };

    const showRailTip = (el) => {
        if (!railTooltip || !isDesktop() || htmlEl.getAttribute('data-rail') !== 'collapsed') return;
        const text = el.getAttribute('data-tip');
        if (!text) return;
        clearTimeout(tipHideTimer);
        const rect = el.getBoundingClientRect();
        railTooltip.textContent = text;
        railTooltip.style.left = Math.round(rect.right + 12) + 'px';
        railTooltip.style.top = Math.round(rect.top + rect.height / 2) + 'px';
        railTooltip.setAttribute('data-instant', tipVisible ? '1' : '0');
        railTooltip.classList.add('visible');
        railTooltip.setAttribute('aria-hidden', 'false');
        tipVisible = true;
    };

    const syncRailBtn = (collapsed) => {
        if (!railToggleBtn) return;
        railToggleBtn.setAttribute('aria-expanded', String(!collapsed));
        railToggleBtn.setAttribute('data-tip', collapsed ? 'Perbesar menu' : '');
        railToggleBtn.setAttribute('title', collapsed ? 'Perbesar menu (Ctrl+B)' : 'Perkecil menu (Ctrl+B)');
    };

    const setRailCollapsed = (collapsed) => {
        if (collapsed) htmlEl.setAttribute('data-rail', 'collapsed');
        else htmlEl.removeAttribute('data-rail');
        try { localStorage.setItem('finara_rail_collapsed', collapsed ? '1' : '0'); } catch (e) {}
        syncRailBtn(collapsed);
        hideRailTip();
        setTimeout(() => window.dispatchEvent(new Event('resize')), 190);
    };

    if (railToggleBtn) {
        syncRailBtn(isDesktop() && htmlEl.getAttribute('data-rail') === 'collapsed');
        railToggleBtn.addEventListener('click', (e) => {
            e.preventDefault();
            setRailCollapsed(htmlEl.getAttribute('data-rail') !== 'collapsed');
        });
    }

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b' && isDesktop() && railToggleBtn) {
            e.preventDefault();
            setRailCollapsed(htmlEl.getAttribute('data-rail') !== 'collapsed');
        }
    });

    if (railTooltip) {
        document.querySelectorAll('.sidebar [data-tip]').forEach((el) => {
            el.addEventListener('mouseenter', () => showRailTip(el));
            el.addEventListener('focus', () => showRailTip(el));
            el.addEventListener('mouseleave', hideRailTip);
            el.addEventListener('blur', hideRailTip);
        });
        const navScrollEl = document.getElementById('sidebarNav');
        if (navScrollEl) navScrollEl.addEventListener('scroll', hideRailTip, { passive: true });
        window.addEventListener('resize', hideRailTip);
    }

    const prefetched = new Set();
    const shouldPrefetch = (a) => {
        if (!a || !a.href || a.hasAttribute('data-no-prefetch')) return false;
        const href = a.getAttribute('href') || '';
        if (!href || href.startsWith('#') || href.startsWith('javascript:')) return false;
        if (/logout|export=|hapus|delete|notifikasi/i.test(href)) return false;
        try {
            const u = new URL(a.href, window.location.origin);
            if (u.origin !== window.location.origin) return false;
            if (u.pathname === window.location.pathname && u.search === window.location.search) return false;
            return true;
        } catch (e) { return false; }
    };

    const doPrefetch = (a) => {
        if (!shouldPrefetch(a) || prefetched.has(a.href)) return;
        prefetched.add(a.href);
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.href = a.href;
        link.as = 'document';
        document.head.appendChild(link);
    };

    document.addEventListener('mouseenter', (e) => {
        const a = e.target && e.target.closest ? e.target.closest('a[data-prefetch]') : null;
        if (a) doPrefetch(a);
    }, true);
    document.addEventListener('touchstart', (e) => {
        const a = e.target && e.target.closest ? e.target.closest('a[data-prefetch]') : null;
        if (a) doPrefetch(a);
    }, { passive: true });

    const scrollKey = () => 'finara_scroll:' + window.location.pathname + window.location.search;
    try {
        const saved = sessionStorage.getItem(scrollKey());
        if (saved !== null) {
            sessionStorage.removeItem(scrollKey());
            const y = parseInt(saved, 10);
            if (!Number.isNaN(y) && y > 0) requestAnimationFrame(() => window.scrollTo({ top: y, behavior: 'instant' }));
        }
    } catch (e) {}

    const saveScroll = () => {
        try { sessionStorage.setItem(scrollKey(), String(Math.round(window.scrollY))); } catch (e) {}
    };

    const toastIcons = {
        success: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9 12l2 2 4-4"/></svg>',
        danger: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.4 4.2L2.35 18a1.85 1.85 0 0 0 1.6 2.75h16.1a1.85 1.85 0 0 0 1.6-2.75L13.6 4.2a1.85 1.85 0 0 0-3.2 0z"/><path d="M12 9.25v4"/><circle cx="12" cy="16.5" r="0.85" fill="currentColor" stroke="none"/></svg>',
        warning: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.4 4.2L2.35 18a1.85 1.85 0 0 0 1.6 2.75h16.1a1.85 1.85 0 0 0 1.6-2.75L13.6 4.2a1.85 1.85 0 0 0-3.2 0z"/><path d="M12 9.25v4"/><circle cx="12" cy="16.5" r="0.85" fill="currentColor" stroke="none"/></svg>',
        info: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><circle cx="12" cy="8.25" r="0.85" fill="currentColor" stroke="none"/></svg>'
    };

    window.finaraToast = (type, message) => {
        if (!toastStack || !message) return;
        const el = document.createElement('div');
        el.className = 'toast toast-' + (type || 'info');
        el.setAttribute('role', 'status');
        el.innerHTML = (toastIcons[type] || toastIcons.info) + '<span></span>';
        el.querySelector('span').textContent = message;
        toastStack.appendChild(el);
        requestAnimationFrame(() => el.classList.add('show'));
        let remaining = 3200, startedAt = Date.now(), timer = null;
        const dismiss = () => { el.classList.remove('show'); setTimeout(() => el.remove(), 180); };
        const start = () => { startedAt = Date.now(); clearTimeout(timer); timer = setTimeout(dismiss, remaining); };
        const pause = () => { clearTimeout(timer); remaining = Math.max(600, remaining - (Date.now() - startedAt)); };
        el.addEventListener('mouseenter', pause);
        el.addEventListener('mouseleave', start);
        start();
    };

    window.finaraSetUnread = (count) => {
        const n = Math.max(0, parseInt(count, 10) || 0);
        bodyEl.setAttribute('data-unread', String(n));
        document.querySelectorAll('[data-unread-badge]').forEach((el) => { el.hidden = n <= 0; el.textContent = n > 99 ? '99+' : String(n); });
        document.querySelectorAll('[data-unread-dot]').forEach((el) => { el.hidden = n <= 0; el.textContent = n > 9 ? '9+' : String(n); });
        document.querySelectorAll('[data-unread-minidot]').forEach((el) => { el.hidden = n <= 0; });
    };

    const FOCUSABLE = 'a[href], button:not([disabled]), textarea:not([disabled]), input:not([type="hidden"]):not(.fn-native-hidden):not([disabled]), select:not(.fn-native-hidden):not([disabled]), [tabindex]:not([tabindex="-1"])';
    let lastTriggerEl = null;

    const getOpenModal = () => {
        const list = document.querySelectorAll('.modal.open');
        return list.length ? list[list.length - 1] : null;
    };

    const openModalById = (id, triggerEl = null) => {
        const modal = document.getElementById(id);
        if (!modal) return null;
        lastTriggerEl = triggerEl || document.activeElement;
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        bodyEl.classList.add('modal-locked');
        requestAnimationFrame(() => {
            if (typeof window.finaraSyncControls === 'function') window.finaraSyncControls(modal);
            const auto = modal.querySelector('[data-autofocus="1"]');
            const target = auto || modal.querySelector(FOCUSABLE);
            if (target) setTimeout(() => target.focus(), 60);
        });
        return modal;
    };

    const closeModal = (modal) => {
        if (!modal || !modal.classList.contains('open')) return;
        closeActivePopover(false);
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        if (!document.querySelector('.modal.open')) {
            bodyEl.classList.remove('modal-locked');
            if (lastTriggerEl && typeof lastTriggerEl.focus === 'function' && document.body.contains(lastTriggerEl)) lastTriggerEl.focus();
            lastTriggerEl = null;
        }
    };

    window.finaraOpenModal = openModalById;
    window.finaraCloseModal = closeModal;

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Tab') {
            const modal = getOpenModal();
            if (!modal) return;
            const items = Array.from(modal.querySelectorAll(FOCUSABLE)).filter((el) => el.offsetParent !== null);
            if (!items.length) return;
            const first = items[0], last = items[items.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        } else if (e.key === 'Escape') {
            if (activePopover) return;
            if (confirmResolver) { finishConfirm(false); return; }
            const modal = getOpenModal();
            if (modal) closeModal(modal);
            closeSheet();
        }
    });

    const confirmModal = document.getElementById('confirmModal');
    const confirmMessage = document.getElementById('confirmMessage');
    const confirmOkBtn = document.getElementById('confirmOkBtn');
    let confirmResolver = null;

    const finishConfirm = (result) => {
        if (confirmModal) closeModal(confirmModal);
        if (confirmResolver) { const fn = confirmResolver; confirmResolver = null; fn(result); }
    };

    if (confirmOkBtn) confirmOkBtn.addEventListener('click', () => finishConfirm(true));
    document.querySelectorAll('[data-confirm-cancel]').forEach((el) => el.addEventListener('click', () => finishConfirm(false)));

    window.finaraConfirm = (message, okText = 'Hapus') => {
        if (!confirmModal) return Promise.resolve(window.confirm(message));
        if (confirmMessage) confirmMessage.textContent = message || 'Lanjutkan tindakan ini?';
        if (confirmOkBtn) confirmOkBtn.textContent = okText;
        openModalById('confirmModal');
        setTimeout(() => confirmOkBtn && confirmOkBtn.focus(), 70);
        return new Promise((resolve) => { confirmResolver = resolve; });
    };

    const openSheet = () => {
        if (!mobileMenuSheet) return;
        mobileMenuSheet.classList.add('open');
        mobileMenuSheet.setAttribute('aria-hidden', 'false');
        bodyEl.classList.add('nav-locked');
        if (mobileMenuBtn) mobileMenuBtn.setAttribute('aria-expanded', 'true');
    };
    const closeSheet = () => {
        if (!mobileMenuSheet) return;
        mobileMenuSheet.classList.remove('open');
        mobileMenuSheet.setAttribute('aria-hidden', 'true');
        bodyEl.classList.remove('nav-locked');
        if (mobileMenuBtn) mobileMenuBtn.setAttribute('aria-expanded', 'false');
    };

    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', (e) => {
            e.preventDefault();
            if (mobileMenuSheet && mobileMenuSheet.classList.contains('open')) closeSheet();
            else openSheet();
        });
    }
    document.querySelectorAll('[data-close-sheet]').forEach((el) => el.addEventListener('click', closeSheet));
    window.addEventListener('resize', () => { if (isDesktop()) closeSheet(); });

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-open-modal]');
        if (trigger) { e.preventDefault(); closeSheet(); openModalById(trigger.getAttribute('data-open-modal'), trigger); return; }
        const closer = e.target.closest('[data-close-modal]');
        if (closer) { closeModal(closer.closest('.modal')); return; }
        const alertClose = e.target.closest('.alert-close');
        if (alertClose) { const box = alertClose.closest('.alert'); if (box) box.remove(); return; }
        const filterBtn = e.target.closest('[data-toggle-filters]');
        if (filterBtn) {
            const target = document.getElementById(filterBtn.getAttribute('data-toggle-filters'));
            if (target) {
                const open = target.classList.toggle('is-open');
                filterBtn.setAttribute('aria-expanded', String(open));
                if (open && typeof window.finaraSyncControls === 'function') window.finaraSyncControls(target);
            }
            return;
        }
        const pwBtn = e.target.closest('[data-toggle-password]');
        if (pwBtn) {
            const input = document.getElementById(pwBtn.getAttribute('data-toggle-password'));
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            pwBtn.setAttribute('aria-pressed', String(show));
            pwBtn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi');
            const eyeOpen = pwBtn.querySelector('.pw-eye-open');
            const eyeOff = pwBtn.querySelector('.pw-eye-off');
            if (eyeOpen && eyeOff) { eyeOpen.hidden = show; eyeOff.hidden = !show; }
            return;
        }
        const demoChip = e.target.closest('[data-demo-email]');
        if (demoChip) {
            const emailEl = document.getElementById('email');
            const passEl = document.getElementById('kata_sandi');
            if (emailEl) emailEl.value = demoChip.getAttribute('data-demo-email') || '';
            if (passEl) passEl.value = demoChip.getAttribute('data-demo-pass') || '';
            document.querySelectorAll('[data-demo-email]').forEach((c) => c.classList.remove('active'));
            demoChip.classList.add('active');
            if (emailEl) emailEl.focus();
        }
    });

    const initTabs = (scope = document) => {
        scope.querySelectorAll('[data-tab-group]').forEach((group) => {
            if (group.dataset.tabInit === '1') return;
            group.dataset.tabInit = '1';
            const groupName = group.getAttribute('data-tab-group');
            const buttons = Array.from(group.querySelectorAll('[data-tab-target]'));
            const panes = Array.from(document.querySelectorAll(`[data-tab-pane="${groupName}"]`));
            const selectTab = (btn) => {
                const target = btn.getAttribute('data-tab-target');
                buttons.forEach((b) => {
                    const active = b === btn;
                    b.setAttribute('aria-selected', String(active));
                    b.setAttribute('tabindex', active ? '0' : '-1');
                });
                panes.forEach((p) => {
                    p.hidden = p.getAttribute('data-tab-id') !== target;
                });
                if (typeof window.finaraOnTabShown === 'function') window.finaraOnTabShown(groupName, target);
                window.dispatchEvent(new Event('resize'));
            };
            buttons.forEach((btn, idx) => {
                btn.addEventListener('click', () => selectTab(btn));
                btn.addEventListener('keydown', (e) => {
                    if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                        e.preventDefault();
                        const dir = e.key === 'ArrowRight' ? 1 : -1;
                        const next = buttons[(idx + dir + buttons.length) % buttons.length];
                        next.focus();
                        selectTab(next);
                    }
                });
            });
        });
    };

    const initProgressBars = (scope = document) => {
        scope.querySelectorAll('.progress-fill[data-scale]').forEach((b) => {
            b.style.setProperty('--p', b.getAttribute('data-scale'));
        });
    };

    const categoryFilters = {};
    const initCategoryFilters = (scope = document) => {
        scope.querySelectorAll('[data-jenis-toggle]').forEach((toggleBox) => {
            const key = toggleBox.getAttribute('data-jenis-toggle');
            const selectEl = document.querySelector(`[data-kat-filter="${key}"]`);
            if (!selectEl || toggleBox.dataset.catInit === '1') return;
            toggleBox.dataset.catInit = '1';
            const allOptions = Array.from(selectEl.querySelectorAll('option[data-jenis]')).map((opt) => ({ value: opt.value, text: opt.textContent, jenis: opt.getAttribute('data-jenis') }));
            const applyFilter = (preferredVal) => {
                const checked = toggleBox.querySelector('input[type="radio"]:checked');
                const jenis = checked ? checked.value : 'PENGELUARAN';
                const prevVal = preferredVal !== undefined ? preferredVal : selectEl.value;
                selectEl.innerHTML = '<option value="">Pilih kategori</option>';
                allOptions.filter((o) => o.jenis === jenis).forEach((o) => {
                    const opt = document.createElement('option');
                    opt.value = o.value; opt.textContent = o.text; opt.setAttribute('data-jenis', o.jenis);
                    if (o.value === prevVal) opt.selected = true;
                    selectEl.appendChild(opt);
                });
                if (typeof window.finaraSyncControls === 'function') window.finaraSyncControls(selectEl.parentElement || document);
            };
            toggleBox.querySelectorAll('input[type="radio"]').forEach((r) => r.addEventListener('change', () => applyFilter()));
            categoryFilters[key] = applyFilter;
            applyFilter();
        });

        scope.querySelectorAll('select[data-jenis-select]').forEach((jenisSel) => {
            const key = jenisSel.getAttribute('data-jenis-select');
            const katSel = document.querySelector(`select[data-kat-target="${key}"]`);
            if (!katSel || jenisSel.dataset.catInit === '1') return;
            jenisSel.dataset.catInit = '1';
            const rawOptions = Array.from(katSel.querySelectorAll('option[data-jenis]')).map((o) => ({ value: o.value, text: o.textContent, jenis: o.getAttribute('data-jenis') }));
            const refresh = (preferredVal) => {
                const jenis = jenisSel.value;
                const current = preferredVal !== undefined ? preferredVal : katSel.value;
                katSel.innerHTML = '<option value="">Pilih kategori</option>';
                rawOptions.filter((o) => jenis === '' || o.jenis === jenis).forEach((o) => {
                    const el = document.createElement('option');
                    el.value = o.value; el.textContent = o.text; el.setAttribute('data-jenis', o.jenis);
                    if (o.value === current) el.selected = true;
                    katSel.appendChild(el);
                });
                if (typeof window.finaraSyncControls === 'function') window.finaraSyncControls(katSel.parentElement || document);
            };
            jenisSel.addEventListener('change', () => refresh());
            categoryFilters[key] = refresh;
            refresh();
        });
    };

    window.finaraApplyCatFilter = (key, val) => {
        if (typeof categoryFilters[key] === 'function') categoryFilters[key](val);
        if (typeof window.finaraSyncControls === 'function') window.finaraSyncControls(document);
    };

    let liveController = null;
    const liveNavigate = async (targetUrl, push = true) => {
        const mainEl = document.getElementById('pageMainContent');
        if (!mainEl) { window.location.assign(targetUrl); return; }
        closeActivePopover(false);
        if (liveController) liveController.abort();
        liveController = new AbortController();
        try {
            const res = await fetch(targetUrl, { credentials: 'same-origin', signal: liveController.signal, headers: { 'X-Finara-Partial': '1' } });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const newMain = doc.getElementById('pageMainContent');
            if (!newMain) throw new Error('Missing main container');
            mainEl.innerHTML = newMain.innerHTML;
            const slot = document.getElementById('topbarControlSlot');
            const newSlot = doc.getElementById('topbarControlSlot');
            if (slot && newSlot) slot.innerHTML = newSlot.innerHTML;
            if (doc.title) document.title = doc.title;
            const newFilterAttr = doc.body.getAttribute('data-notif-filter');
            if (newFilterAttr) document.body.setAttribute('data-notif-filter', newFilterAttr);
            if (push) history.pushState({ finaraLive: true }, '', targetUrl);
            initAllDynamicUI(document);
            if (typeof window.finaraInitPage === 'function') window.finaraInitPage();
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            window.location.assign(targetUrl);
        }
    };

    window.finaraLiveNavigate = liveNavigate;
    window.addEventListener('popstate', () => liveNavigate(window.location.href, false));
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[data-live-nav]');
        if (!a || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
        e.preventDefault();
        liveNavigate(a.href, true);
    });

    const submitLiveGetForm = (form) => {
        const action = form.getAttribute('action') || window.location.pathname;
        const fd = new FormData(form);
        const params = new URLSearchParams();
        for (const [k, v] of fd.entries()) { if (String(v).trim() !== '') params.set(k, String(v)); }
        const qs = params.toString();
        liveNavigate(qs ? `${action}?${qs}` : action, true);
    };

    document.addEventListener('change', (e) => {
        const form = e.target && e.target.closest ? e.target.closest('form[data-live-form]') : null;
        if (!form || form.method.toLowerCase() !== 'get') return;
        if (e.target.matches('input[type="text"], input[type="search"]')) return;
        submitLiveGetForm(form);
    });

    let searchDebounce = null;
    document.addEventListener('input', (e) => {
        const inp = e.target;
        if (!inp || !inp.matches('input[data-live-search]')) return;
        const form = inp.closest('form[data-live-form]');
        if (!form) return;
        clearTimeout(searchDebounce);
        searchDebounce = setTimeout(() => submitLiveGetForm(form), 280);
    });

    window.finaraPostAjax = async (form) => {
        const fd = new FormData(form);
        fd.append('ajax', '1');
        const url = form.getAttribute('action') || window.location.href;
        const res = await fetch(url, {
            method: 'POST', body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-Token': csrfToken },
            credentials: 'same-origin',
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Terjadi kesalahan.');
        return data;
    };

    const removeRowSmooth = (el, onEmptySelector) => {
        if (!el) return;
        const group = el.closest('.date-group');
        el.remove();
        if (group && !group.querySelector('[data-row-item]')) group.remove();
        if (onEmptySelector) {
            const remaining = document.querySelectorAll('#pageMainContent [data-row-item]').length;
            if (remaining === 0) { const emptyBox = document.querySelector(onEmptySelector); if (emptyBox) emptyBox.hidden = false; }
        }
    };

    const setBtnLoading = (btn, loading, text) => {
        if (!btn) return;
        if (loading) {
            btn.dataset.origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.classList.add('is-loading');
            if (text && !btn.classList.contains('btn-action-ico')) btn.textContent = text;
        } else {
            btn.disabled = false;
            btn.classList.remove('is-loading');
            if (btn.dataset.origHtml) btn.innerHTML = btn.dataset.origHtml;
        }
    };

    document.addEventListener('submit', async (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.hasAttribute('data-live-form') && form.method.toLowerCase() === 'get') { e.preventDefault(); submitLiveGetForm(form); return; }

        const confirmMsg = form.getAttribute('data-confirm');
        const isAjax = form.hasAttribute('data-ajax');
        const submitBtn = form.querySelector('button[type="submit"]');
        const loadingText = form.getAttribute('data-loading-text') || 'Menyimpan...';

        if (!isAjax) {
            if (confirmMsg && form.dataset.confirmed !== '1') {
                e.preventDefault();
                const ok = await window.finaraConfirm(confirmMsg, form.getAttribute('data-confirm-ok') || 'Hapus');
                if (ok) { form.dataset.confirmed = '1'; saveScroll(); setBtnLoading(submitBtn, true, loadingText); form.submit(); }
                return;
            }
            if (form.dataset.submitting === '1') { e.preventDefault(); return; }
            form.dataset.submitting = '1';
            if (form.hasAttribute('data-preserve-scroll')) saveScroll();
            if (form.method.toLowerCase() === 'post') {
                setBtnLoading(submitBtn, true, loadingText);
            }
            return;
        }

        e.preventDefault();
        if (confirmMsg) {
            const ok = await window.finaraConfirm(confirmMsg, form.getAttribute('data-confirm-ok') || 'Hapus');
            if (!ok) return;
        }
        setBtnLoading(submitBtn, true, loadingText);
        try {
            const data = await window.finaraPostAjax(form);
            setBtnLoading(submitBtn, false);
            if (data.ok) {
                window.finaraToast('success', data.message || 'Berhasil.');
                if (typeof data.unread === 'number') window.finaraSetUnread(data.unread);
                const mode = form.getAttribute('data-ajax');
                if (mode === 'remove-row') removeRowSmooth(form.closest('[data-row-item]'), form.getAttribute('data-empty-show'));
                if (typeof window.finaraAfterAjax === 'function') window.finaraAfterAjax(mode, data, form);
            } else {
                window.finaraToast('danger', data.message || 'Gagal memproses permintaan.');
            }
        } catch (err) {
            setBtnLoading(submitBtn, false);
            window.finaraToast('danger', err.message || 'Koneksi gagal. Coba ulangi.');
        }
    });

    const ID_MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const ID_MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const ID_WEEKDAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    const ICO_CHEVRON = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 9.5L12 15l5.5-5.5"/></svg>';
    const ICO_CHECK = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19.25 6.75L9.5 16.5 4.75 11.75"/></svg>';
    const ICO_CAL = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="4.5" width="17" height="16" rx="2.25"/><path d="M8 2.75v3.25M16 2.75v3.25M3.5 9.5h17"/></svg>';
    const ICO_PREV = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 6.5L9 12l5.5 5.5"/></svg>';
    const ICO_NEXT = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.5 6.5L15 12l-5.5 5.5"/></svg>';
    const ICO_X = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 7L7 17M7 7l10 10"/></svg>';

    let activePopover = null;
    const closeActivePopover = (returnFocus = false) => {
        if (!activePopover) return;
        const { pop, wrap, btn } = activePopover;
        pop.classList.remove('open');
        wrap.classList.remove('is-open');
        btn.setAttribute('aria-expanded', 'false');
        activePopover = null;
        setTimeout(() => { if (!pop.classList.contains('open')) pop.remove(); }, 150);
        if (returnFocus && btn && document.body.contains(btn)) btn.focus();
    };

    const positionPopover = (pop, trigger, minWidth) => {
        const rect = trigger.getBoundingClientRect();
        const vw = window.innerWidth, vh = window.innerHeight;
        const w = Math.max(minWidth || rect.width, rect.width);
        pop.style.width = Math.min(w, vw - 24) + 'px';
        pop.style.left = '0px'; pop.style.top = '0px';
        const pRect = pop.getBoundingClientRect();
        let left = rect.left;
        if (left + pRect.width > vw - 12) left = Math.max(12, vw - pRect.width - 12);
        const spaceBelow = vh - rect.bottom - 12, spaceAbove = rect.top - 12;
        let top;
        if (spaceBelow >= pRect.height || spaceBelow >= spaceAbove) { top = rect.bottom + 6; pop.classList.remove('is-up'); }
        else { top = Math.max(12, rect.top - pRect.height - 6); pop.classList.add('is-up'); }
        pop.style.left = Math.round(left) + 'px';
        pop.style.top = Math.round(top) + 'px';
    };

    document.addEventListener('pointerdown', (e) => {
        if (!activePopover) return;
        if (activePopover.pop.contains(e.target) || activePopover.wrap.contains(e.target)) return;
        closeActivePopover(false);
    });
    window.addEventListener('resize', () => closeActivePopover(false));
    window.addEventListener('scroll', (e) => {
        if (!activePopover) return;
        if (e.target && e.target instanceof Node && activePopover.pop.contains(e.target)) return;
        closeActivePopover(false);
    }, true);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && activePopover) { e.stopPropagation(); closeActivePopover(true); }
    }, true);

    const enhancedSelects = new WeakMap();
    const syncSelectUI = (sel) => {
        const meta = enhancedSelects.get(sel);
        if (!meta) return;
        const opt = sel.options[sel.selectedIndex];
        meta.label.textContent = (opt ? opt.textContent.trim() : '') || 'Pilih';
        meta.btn.classList.toggle('is-placeholder', !opt || opt.value === '');
        meta.btn.disabled = sel.disabled;
    };

    const enhanceSelect = (sel) => {
        if (enhancedSelects.has(sel) || sel.multiple || sel.hasAttribute('data-native')) return;
        const wrap = document.createElement('div');
        wrap.className = 'fn-select';
        sel.parentNode.insertBefore(wrap, sel);
        wrap.appendChild(sel);
        sel.classList.add('fn-native-hidden');
        sel.setAttribute('tabindex', '-1');
        sel.setAttribute('aria-hidden', 'true');

        const btn = document.createElement('button');
        btn.type = 'button'; btn.className = 'fn-select-btn';
        btn.setAttribute('aria-haspopup', 'listbox'); btn.setAttribute('aria-expanded', 'false');
        if (sel.getAttribute('aria-label')) btn.setAttribute('aria-label', sel.getAttribute('aria-label'));
        const label = document.createElement('span'); label.className = 'fn-select-label';
        const chev = document.createElement('span'); chev.className = 'fn-select-chev'; chev.innerHTML = ICO_CHEVRON;
        btn.append(label, chev); wrap.appendChild(btn);

        if (sel.id) {
            const lbl = document.querySelector(`label[for="${CSS.escape(sel.id)}"]`);
            if (lbl) lbl.addEventListener('click', (e) => { e.preventDefault(); btn.focus(); btn.click(); });
        }

        const openMenu = () => {
            if (sel.disabled) return;
            if (activePopover && activePopover.wrap === wrap) { closeActivePopover(false); return; }
            closeActivePopover(false);
            const pop = document.createElement('div'); pop.className = 'fn-popover';
            const list = document.createElement('ul'); list.className = 'fn-select-list'; list.setAttribute('role', 'listbox');
            let sbTimer = null;
            list.addEventListener('scroll', () => {
                list.classList.add('is-scrolling');
                clearTimeout(sbTimer);
                sbTimer = setTimeout(() => list.classList.remove('is-scrolling'), 650);
            }, { passive: true });
            const opts = Array.from(sel.options);
            let focusIdx = Math.max(0, sel.selectedIndex);
            const renderFocus = () => {
                list.querySelectorAll('.fn-opt').forEach((li, i) => {
                    li.classList.toggle('is-focused', i === focusIdx);
                    if (i === focusIdx) li.scrollIntoView({ block: 'nearest' });
                });
            };
            opts.forEach((o, i) => {
                const li = document.createElement('li');
                li.className = 'fn-opt' + (i === sel.selectedIndex ? ' is-selected' : '');
                li.setAttribute('role', 'option'); li.setAttribute('aria-selected', String(i === sel.selectedIndex));
                const sp = document.createElement('span'); sp.textContent = o.textContent.trim();
                const chk = document.createElement('span'); chk.className = 'fn-opt-check'; chk.innerHTML = ICO_CHECK;
                li.append(sp, chk);
                li.addEventListener('click', () => {
                    sel.selectedIndex = i;
                    sel.dispatchEvent(new Event('change', { bubbles: true }));
                    syncSelectUI(sel);
                    closeActivePopover(true);
                });
                list.appendChild(li);
            });
            pop.appendChild(list); document.body.appendChild(pop); positionPopover(pop, btn);
            wrap.classList.add('is-open'); btn.setAttribute('aria-expanded', 'true');
            requestAnimationFrame(() => { pop.classList.add('open'); renderFocus(); });
            const onKey = (e) => {
                if (!activePopover || activePopover.pop !== pop) { document.removeEventListener('keydown', onKey); return; }
                if (e.key === 'ArrowDown') { e.preventDefault(); focusIdx = (focusIdx + 1) % opts.length; renderFocus(); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); focusIdx = (focusIdx - 1 + opts.length) % opts.length; renderFocus(); }
                else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (opts[focusIdx]) { sel.selectedIndex = focusIdx; sel.dispatchEvent(new Event('change', { bubbles: true })); syncSelectUI(sel); }
                    document.removeEventListener('keydown', onKey); closeActivePopover(true);
                }
            };
            document.addEventListener('keydown', onKey);
            activePopover = { pop, wrap, btn };
        };

        btn.addEventListener('click', openMenu);
        btn.addEventListener('keydown', (e) => {
            if ((e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === ' ') && (!activePopover || activePopover.wrap !== wrap)) { e.preventDefault(); openMenu(); }
        });
        sel.addEventListener('change', () => syncSelectUI(sel));
        new MutationObserver(() => syncSelectUI(sel)).observe(sel, { childList: true, subtree: true, attributes: true });
        enhancedSelects.set(sel, { wrap, btn, label });
        syncSelectUI(sel);
    };

    const enhancedDates = new WeakMap();
    const pad2 = (n) => (n < 10 ? '0' + n : String(n));
    const parseIsoDate = (str) => {
        if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return null;
        const [y, m, d] = str.split('-').map(Number);
        const dt = new Date(y, m - 1, d);
        return (dt.getFullYear() === y && dt.getMonth() === m - 1 && dt.getDate() === d) ? dt : null;
    };
    const formatDisplayDate = (str) => {
        const dt = parseIsoDate(str);
        return dt ? dt.getDate() + ' ' + ID_MONTHS_SHORT[dt.getMonth()] + ' ' + dt.getFullYear() : '';
    };
    const toIsoDate = (y, m, d) => `${y}-${pad2(m + 1)}-${pad2(d)}`;

    const syncDateUI = (inp) => {
        const meta = enhancedDates.get(inp);
        if (!meta) return;
        const formatted = formatDisplayDate(inp.value);
        meta.label.textContent = formatted || 'Pilih tanggal';
        meta.btn.classList.toggle('is-placeholder', !formatted);
        if (meta.clearBtn) meta.clearBtn.hidden = !formatted || inp.required;
        meta.btn.disabled = inp.disabled;
    };

    const enhanceDate = (inp) => {
        if (enhancedDates.has(inp) || inp.hasAttribute('data-native')) return;
        const wrap = document.createElement('div'); wrap.className = 'fn-date';
        inp.parentNode.insertBefore(wrap, inp); wrap.appendChild(inp);
        inp.classList.add('fn-native-hidden'); inp.setAttribute('tabindex', '-1'); inp.setAttribute('aria-hidden', 'true');

        const btn = document.createElement('button'); btn.type = 'button'; btn.className = 'fn-date-btn';
        btn.setAttribute('aria-haspopup', 'dialog'); btn.setAttribute('aria-expanded', 'false');
        const lead = document.createElement('span'); lead.className = 'fn-date-lead'; lead.innerHTML = ICO_CAL;
        const label = document.createElement('span'); label.className = 'fn-date-label tabular';

        let clearBtn = null;
        if (!inp.required) {
            clearBtn = document.createElement('span'); clearBtn.className = 'fn-date-clear';
            clearBtn.setAttribute('role', 'button'); clearBtn.setAttribute('aria-label', 'Hapus tanggal'); clearBtn.innerHTML = ICO_X;
            clearBtn.addEventListener('click', (e) => {
                e.stopPropagation(); inp.value = ''; inp.dispatchEvent(new Event('change', { bubbles: true })); syncDateUI(inp);
                if (activePopover && activePopover.wrap === wrap) closeActivePopover(false);
            });
        }
        btn.append(lead, label); if (clearBtn) btn.appendChild(clearBtn); wrap.appendChild(btn);

        if (inp.id) {
            const lbl = document.querySelector(`label[for="${CSS.escape(inp.id)}"]`);
            if (lbl) lbl.addEventListener('click', (e) => { e.preventDefault(); btn.focus(); btn.click(); });
        }

        const openCal = () => {
            if (inp.disabled) return;
            if (activePopover && activePopover.wrap === wrap) { closeActivePopover(false); return; }
            closeActivePopover(false);
            const now = new Date(), selected = parseIsoDate(inp.value);
            let viewYear = selected ? selected.getFullYear() : now.getFullYear();
            let viewMonth = selected ? selected.getMonth() : now.getMonth();
            let mode = 'days';

            const pop = document.createElement('div'); pop.className = 'fn-popover fn-cal-popover';
            pop.setAttribute('role', 'dialog'); pop.setAttribute('aria-label', 'Pilih tanggal');

            const renderCal = () => {
                pop.innerHTML = '';
                const head = document.createElement('div'); head.className = 'fn-cal-head';
                const titleBtn = document.createElement('button'); titleBtn.type = 'button'; titleBtn.className = 'fn-cal-title-btn';
                titleBtn.innerHTML = `<span>${mode === 'days' ? ID_MONTHS[viewMonth] + ' ' + viewYear : String(viewYear)}</span>${ICO_CHEVRON}`;
                titleBtn.addEventListener('click', () => { mode = mode === 'days' ? 'months' : 'days'; renderCal(); });
                const nav = document.createElement('div'); nav.className = 'fn-cal-nav';
                const prevBtn = document.createElement('button'); prevBtn.type = 'button'; prevBtn.className = 'fn-cal-nav-btn'; prevBtn.setAttribute('aria-label', 'Sebelumnya'); prevBtn.innerHTML = ICO_PREV;
                prevBtn.addEventListener('click', () => { if (mode === 'days') { viewMonth--; if (viewMonth < 0) { viewMonth = 11; viewYear--; } } else viewYear--; renderCal(); });
                const nextBtn = document.createElement('button'); nextBtn.type = 'button'; nextBtn.className = 'fn-cal-nav-btn'; nextBtn.setAttribute('aria-label', 'Berikutnya'); nextBtn.innerHTML = ICO_NEXT;
                nextBtn.addEventListener('click', () => { if (mode === 'days') { viewMonth++; if (viewMonth > 11) { viewMonth = 0; viewYear++; } } else viewYear++; renderCal(); });
                nav.append(prevBtn, nextBtn); head.append(titleBtn, nav); pop.appendChild(head);

                if (mode === 'months') {
                    const mGrid = document.createElement('div'); mGrid.className = 'fn-cal-months';
                    ID_MONTHS_SHORT.forEach((mName, mIdx) => {
                        const mb = document.createElement('button'); mb.type = 'button';
                        mb.className = 'fn-cal-month-btn' + (mIdx === viewMonth ? ' is-active' : ''); mb.textContent = mName;
                        mb.addEventListener('click', () => { viewMonth = mIdx; mode = 'days'; renderCal(); });
                        mGrid.appendChild(mb);
                    });
                    pop.appendChild(mGrid);
                } else {
                    const wRow = document.createElement('div'); wRow.className = 'fn-cal-weekdays';
                    ID_WEEKDAYS.forEach((wd) => { const s = document.createElement('span'); s.textContent = wd; wRow.appendChild(s); });
                    pop.appendChild(wRow);
                    const grid = document.createElement('div'); grid.className = 'fn-cal-grid';
                    const firstDay = new Date(viewYear, viewMonth, 1);
                    const startOffset = (firstDay.getDay() + 6) % 7;
                    const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
                    const prevMonthDays = new Date(viewYear, viewMonth, 0).getDate();
                    const todayIso = toIsoDate(now.getFullYear(), now.getMonth(), now.getDate()), selIso = inp.value;
                    for (let cell = 0; cell < 42; cell++) {
                        let cy = viewYear, cm = viewMonth, cd, isOut = false;
                        if (cell < startOffset) { isOut = true; cm = viewMonth - 1; if (cm < 0) { cm = 11; cy--; } cd = prevMonthDays - startOffset + cell + 1; }
                        else if (cell >= startOffset + daysInMonth) { isOut = true; cm = viewMonth + 1; if (cm > 11) { cm = 0; cy++; } cd = cell - (startOffset + daysInMonth) + 1; }
                        else { cd = cell - startOffset + 1; }
                        const iso = toIsoDate(cy, cm, cd);
                        const db = document.createElement('button'); db.type = 'button';
                        db.className = 'fn-cal-day' + (isOut ? ' is-out' : '') + (iso === todayIso ? ' is-today' : '') + (iso === selIso ? ' is-selected' : '');
                        db.textContent = String(cd);
                        db.addEventListener('click', () => { inp.value = iso; inp.dispatchEvent(new Event('change', { bubbles: true })); syncDateUI(inp); closeActivePopover(true); });
                        grid.appendChild(db);
                    }
                    pop.appendChild(grid);
                }

                const foot = document.createElement('div'); foot.className = 'fn-cal-foot';
                const todayBtn = document.createElement('button'); todayBtn.type = 'button'; todayBtn.className = 'fn-cal-foot-btn'; todayBtn.textContent = 'Hari ini';
                todayBtn.addEventListener('click', () => { inp.value = toIsoDate(now.getFullYear(), now.getMonth(), now.getDate()); inp.dispatchEvent(new Event('change', { bubbles: true })); syncDateUI(inp); closeActivePopover(true); });
                foot.appendChild(todayBtn);
                if (!inp.required) {
                    const clr = document.createElement('button'); clr.type = 'button'; clr.className = 'fn-cal-foot-btn is-muted'; clr.textContent = 'Hapus';
                    clr.addEventListener('click', () => { inp.value = ''; inp.dispatchEvent(new Event('change', { bubbles: true })); syncDateUI(inp); closeActivePopover(true); });
                    foot.appendChild(clr);
                }
                pop.appendChild(foot);
            };
            renderCal(); document.body.appendChild(pop); positionPopover(pop, btn, 296);
            wrap.classList.add('is-open'); btn.setAttribute('aria-expanded', 'true');
            requestAnimationFrame(() => pop.classList.add('open'));
            activePopover = { pop, wrap, btn };
        };

        btn.addEventListener('click', openCal);
        inp.addEventListener('change', () => syncDateUI(inp));
        enhancedDates.set(inp, { wrap, btn, label, clearBtn });
        syncDateUI(inp);
    };

    const enhancedRupiah = new WeakMap();
    const formatDots = (digits) => {
        const clean = String(digits || '').replace(/[^0-9]/g, '').slice(0, 15).replace(/^0+(?=\d)/, '');
        return clean ? clean.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    };
    const formatRupiahScale = (digits) => {
        const clean = String(digits || '').replace(/[^0-9]/g, '');
        if (!clean) return '';
        const num = Number(clean);
        if (!Number.isFinite(num) || num < 1000) return '';
        const fmt = (v) => String(Math.round(v * 100) / 100).replace('.', ',');
        if (num >= 1e12) return 'Rp' + fmt(num / 1e12) + ' triliun';
        if (num >= 1e9) return 'Rp' + fmt(num / 1e9) + ' miliar';
        if (num >= 1e6) return 'Rp' + fmt(num / 1e6) + ' juta';
        return 'Rp' + fmt(num / 1e3) + ' ribu';
    };

    const syncRupiahUI = (inp, preserveCaret = false) => {
        const meta = enhancedRupiah.get(inp);
        if (!meta) return;
        const raw = inp.value;
        let digitsBeforeCaret = 0;
        if (preserveCaret && document.activeElement === inp && typeof inp.selectionStart === 'number') {
            digitsBeforeCaret = raw.slice(0, inp.selectionStart).replace(/[^0-9]/g, '').length;
        }
        const formatted = formatDots(raw);
        if (inp.value !== formatted) {
            inp.value = formatted;
            if (preserveCaret && document.activeElement === inp && typeof inp.setSelectionRange === 'function') {
                let pos = 0, seen = 0;
                while (pos < formatted.length && seen < digitsBeforeCaret) { if (/[0-9]/.test(formatted[pos])) seen++; pos++; }
                inp.setSelectionRange(pos, pos);
            }
        }
        const scale = formatRupiahScale(formatted);
        if (meta.hintEl) { meta.hintEl.textContent = scale; meta.hintEl.hidden = !scale; }
    };

    const enhanceRupiah = (inp) => {
        if (enhancedRupiah.has(inp)) return;
        let hintEl = null;
        const formGroup = inp.closest('.form-group');
        if (formGroup) {
            const lbl = formGroup.querySelector('label');
            if (lbl && !lbl.parentElement.classList.contains('fn-label-hint-row')) {
                const row = document.createElement('div'); row.className = 'fn-label-hint-row';
                lbl.parentNode.insertBefore(row, lbl); row.appendChild(lbl);
                hintEl = document.createElement('span'); hintEl.className = 'fn-nominal-hint'; hintEl.hidden = true;
                row.appendChild(hintEl);
            } else if (lbl) {
                hintEl = lbl.parentElement.querySelector('.fn-nominal-hint');
            }
        }
        inp.addEventListener('input', () => syncRupiahUI(inp, true));
        inp.addEventListener('blur', () => syncRupiahUI(inp, false));
        inp.addEventListener('paste', () => setTimeout(() => syncRupiahUI(inp, false), 0));
        enhancedRupiah.set(inp, { hintEl });
        syncRupiahUI(inp, false);
    };

    window.finaraSyncControls = (root = document) => {
        const scope = root && root.querySelectorAll ? root : document;
        scope.querySelectorAll('select').forEach((sel) => { if (!enhancedSelects.has(sel)) enhanceSelect(sel); else syncSelectUI(sel); });
        scope.querySelectorAll('input[type="date"]').forEach((inp) => { if (!enhancedDates.has(inp)) enhanceDate(inp); else syncDateUI(inp); });
        scope.querySelectorAll('input[type="text"][inputmode="numeric"], input[data-rupiah]').forEach((inp) => { if (!enhancedRupiah.has(inp)) enhanceRupiah(inp); else syncRupiahUI(inp, false); });
    };

    const initAllDynamicUI = (scope = document) => {
        initTabs(scope);
        initProgressBars(scope);
        initCategoryFilters(scope);
        window.finaraSyncControls(scope);
    };

    initAllDynamicUI(document);
});

window.formatRupiahChart = (val) => {
    const num = Number(val || 0);
    return (num < 0 ? '-' : '') + 'Rp' + Math.abs(Math.round(num)).toLocaleString('id-ID');
};

window.formatRupiahShort = (val) => {
    const num = Math.abs(Number(val || 0));
    const sign = Number(val || 0) < 0 ? '-' : '';
    if (num >= 1e9) { const m = num / 1e9; return sign + 'Rp' + (Number.isInteger(m) ? m : m.toFixed(1).replace('.', ',')) + ' M'; }
    if (num >= 1e6) { const jt = num / 1e6; return sign + 'Rp' + (Number.isInteger(jt) ? jt : jt.toFixed(1).replace('.', ',')) + ' jt'; }
    if (num >= 1e3) return sign + 'Rp' + Math.round(num / 1e3) + ' rb';
    return sign + 'Rp' + Math.round(num);
};
