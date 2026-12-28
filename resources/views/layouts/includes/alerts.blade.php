@php
    $flashToasts = [];

    if (session('success')) {
        $flashToasts[] = [
            'type' => 'success',
            'title' => 'Berhasil',
            'message' => (string) session('success'),
        ];
    }
    if (session('error')) {
        $flashToasts[] = [
            'type' => 'error',
            'title' => 'Gagal',
            'message' => (string) session('error'),
        ];
    }
    if (session('warning')) {
        $flashToasts[] = [
            'type' => 'warning',
            'title' => 'Peringatan',
            'message' => (string) session('warning'),
        ];
    }
    if (session('info') || session('status')) {
        $flashToasts[] = [
            'type' => 'info',
            'title' => 'Informasi',
            'message' => (string) (session('info') ?: session('status')),
        ];
    }
    if (isset($errors) && $errors->any()) {
        $flashToasts[] = [
            'type' => 'error',
            'title' => 'Periksa Kembali Isian',
            'items' => $errors->all(),
        ];
    }

    $flashRenderId = !empty($flashToasts) ? uniqid('simutu_fl_', true) : '';
@endphp

<style>
    .simutu-toast-stack {
        position: fixed;
        top: 22px;
        right: 24px;
        z-index: 1095;
        display: flex;
        flex-direction: column;
        gap: 12px;
        width: 410px;
        max-width: calc(100vw - 28px);
        pointer-events: none;
    }
    .simutu-toast {
        pointer-events: auto;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: flex-start;
        gap: 13px;
        padding: 14px 16px 17px 16px;
        border: 0;
        border-radius: 14px;
        color: #ffffff;
        background: var(--st-bg, linear-gradient(135deg, #007774 0%, #005c5a 100%));
        box-shadow: var(--st-shadow, 0 16px 34px -8px rgba(0, 119, 116, 0.42), 0 4px 12px -2px rgba(15, 23, 42, 0.14));
        opacity: 0;
        transform: translateY(-10px) scale(0.98);
        transition: opacity 0.22s ease, transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .simutu-toast.is-visible {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
    .simutu-toast.is-hiding {
        opacity: 0;
        transform: translateY(-8px) scale(0.98);
    }
    .simutu-toast.is-success {
        --st-bg: linear-gradient(135deg, #059669 0%, #047857 100%);
        --st-shadow: 0 16px 34px -8px rgba(5, 150, 105, 0.46), 0 4px 12px -2px rgba(15, 23, 42, 0.14);
    }
    .simutu-toast.is-error {
        --st-bg: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
        --st-shadow: 0 16px 34px -8px rgba(220, 38, 38, 0.46), 0 4px 12px -2px rgba(15, 23, 42, 0.14);
    }
    .simutu-toast.is-warning {
        --st-bg: linear-gradient(135deg, #d97706 0%, #b45309 100%);
        --st-shadow: 0 16px 34px -8px rgba(217, 119, 6, 0.44), 0 4px 12px -2px rgba(15, 23, 42, 0.14);
    }
    .simutu-toast.is-info {
        --st-bg: linear-gradient(135deg, #007774 0%, #005c5a 100%);
        --st-shadow: 0 16px 34px -8px rgba(0, 119, 116, 0.44), 0 4px 12px -2px rgba(15, 23, 42, 0.14);
    }

    .simutu-toast-icon {
        width: 38px;
        height: 38px;
        border-radius: 11px;
        background: rgba(255, 255, 255, 0.2);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1.25rem;
        line-height: 1;
    }
    .simutu-toast-body {
        flex: 1 1 auto;
        min-width: 0;
        padding-top: 1px;
    }
    .simutu-toast-title {
        font-size: 0.96rem;
        font-weight: 800;
        color: #ffffff;
        line-height: 1.25;
        margin-bottom: 3px;
        letter-spacing: -0.01em;
    }
    .simutu-toast-msg {
        font-size: 0.86rem;
        color: rgba(255, 255, 255, 0.94);
        line-height: 1.42;
        word-break: break-word;
    }
    .simutu-toast-list {
        margin: 4px 0 0;
        padding-left: 1.15rem;
        font-size: 0.84rem;
        color: rgba(255, 255, 255, 0.94);
        line-height: 1.45;
    }
    .simutu-toast-code {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 8px;
        padding: 3px 9px;
        border-radius: 6px;
        background: rgba(255, 255, 255, 0.18);
        border: 1px solid rgba(255, 255, 255, 0.28);
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.02em;
        color: #ffffff;
        user-select: all;
    }
    .simutu-toast-code code {
        color: inherit;
        background: transparent;
        padding: 0;
        font-size: inherit;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }
    .simutu-toast-close {
        background: rgba(255, 255, 255, 0.16);
        border: 0;
        color: #ffffff;
        width: 28px;
        height: 28px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        padding: 0;
        transition: background-color 0.15s ease;
    }
    .simutu-toast-close:hover {
        background: rgba(255, 255, 255, 0.28);
        color: #ffffff;
    }
    .simutu-toast-progress {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 4px;
        background: rgba(255, 255, 255, 0.2);
    }
    .simutu-toast-progress-bar {
        height: 100%;
        width: 100%;
        background: rgba(255, 255, 255, 0.85);
        transform-origin: left center;
    }

    /* =========================================================================
       GLOBAL CONFIRMATION MODAL (window.simutuConfirm & [data-confirm])
       z-index 1090: selalu tampil di atas Bootstrap Modal (1055) & di bawah Toast (1095)
       ========================================================================= */
    .simutu-confirm-backdrop {
        position: fixed;
        inset: 0;
        z-index: 1090;
        background: rgba(15, 23, 42, 0.52);
        backdrop-filter: blur(2px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.16s ease, visibility 0.16s ease;
    }
    .simutu-confirm-backdrop.is-open {
        opacity: 1;
        visibility: visible;
    }
    .simutu-confirm-dialog {
        width: 100%;
        max-width: 520px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.30);
        overflow: hidden;
        transform: translateY(8px) scale(0.97);
        transition: transform 0.18s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .simutu-confirm-backdrop.is-open .simutu-confirm-dialog {
        transform: translateY(0) scale(1);
    }
    .simutu-confirm-body {
        padding: 1.65rem 1.75rem 1.45rem;
        display: flex;
        align-items: flex-start;
        gap: 1.15rem;
    }
    .simutu-confirm-icon {
        width: 54px;
        height: 54px;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        flex-shrink: 0;
    }
    .simutu-confirm-icon.is-danger {
        background: #fee2e2;
        color: #dc2626;
    }
    .simutu-confirm-icon.is-warning {
        background: #fef3c7;
        color: #d97706;
    }
    .simutu-confirm-icon.is-primary {
        background: #e6f4f3;
        color: #007774;
    }
    .simutu-confirm-title {
        font-size: 1.25rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.3;
        margin: 0 0 0.5rem;
    }
    .simutu-confirm-message {
        font-size: 1.04rem;
        font-weight: 500;
        color: #334155;
        line-height: 1.55;
        margin: 0;
        word-break: break-word;
    }
    .simutu-confirm-footer {
        padding: 1.05rem 1.75rem;
        background: #f8fafc;
        border-top: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 0.75rem;
    }
    .simutu-confirm-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        min-height: 44px;
        padding: 0.62rem 1.35rem;
        border-radius: 10px;
        font-size: 0.98rem;
        font-weight: 700;
        cursor: pointer;
        border: 1px solid transparent;
        transition: background-color 0.14s ease, border-color 0.14s ease, color 0.14s ease;
    }
    .simutu-confirm-btn.is-cancel {
        background: #ffffff;
        border-color: #cbd5e1;
        color: #334155;
    }
    .simutu-confirm-btn.is-cancel:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .simutu-confirm-btn.is-danger {
        background: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
    }
    .simutu-confirm-btn.is-danger:hover {
        background: #b91c1c;
        border-color: #b91c1c;
    }
    .simutu-confirm-btn.is-warning {
        background: #d97706;
        border-color: #d97706;
        color: #ffffff;
    }
    .simutu-confirm-btn.is-warning:hover {
        background: #b45309;
        border-color: #b45309;
    }
    .simutu-confirm-btn.is-primary {
        background: #007774;
        border-color: #007774;
        color: #ffffff;
    }
    .simutu-confirm-btn.is-primary:hover {
        background: #005f5c;
        border-color: #005f5c;
    }
    [data-bs-theme="dark"] .simutu-confirm-dialog {
        background: #1e293b;
        border-color: #334155;
    }
    [data-bs-theme="dark"] .simutu-confirm-title {
        color: #f8fafc;
    }
    [data-bs-theme="dark"] .simutu-confirm-message {
        color: #cbd5e1;
    }
    [data-bs-theme="dark"] .simutu-confirm-footer {
        background: #172033;
        border-top-color: #334155;
    }
    [data-bs-theme="dark"] .simutu-confirm-btn.is-cancel {
        background: #273449;
        border-color: #475569;
        color: #e2e8f0;
    }
    [data-bs-theme="dark"] .simutu-confirm-btn.is-cancel:hover {
        background: #334155;
        color: #ffffff;
    }
</style>

<div id="simutuToastStack" class="simutu-toast-stack" aria-live="polite" aria-atomic="true"></div>

<div id="simutuConfirmBackdrop"
     class="simutu-confirm-backdrop"
     role="dialog"
     aria-modal="true"
     aria-labelledby="simutuConfirmTitle"
     aria-describedby="simutuConfirmMessage"
     aria-hidden="true">
    <div class="simutu-confirm-dialog">
        <div class="simutu-confirm-body">
            <div id="simutuConfirmIcon" class="simutu-confirm-icon is-danger">
                <i id="simutuConfirmIconGlyph" class="bi bi-exclamation-triangle-fill"></i>
            </div>
            <div class="min-w-0 flex-grow-1">
                <h6 id="simutuConfirmTitle" class="simutu-confirm-title">Konfirmasi</h6>
                <p id="simutuConfirmMessage" class="simutu-confirm-message"></p>
            </div>
        </div>
        <div class="simutu-confirm-footer">
            <button type="button" id="simutuConfirmCancelBtn" class="simutu-confirm-btn is-cancel">Batal</button>
            <button type="button" id="simutuConfirmOkBtn" class="simutu-confirm-btn is-danger">Ya, Lanjutkan</button>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.__simutuToastInitialized) return;
    window.__simutuToastInitialized = true;

    const TYPE_META = {
        success: { icon: 'bi-check-circle-fill', title: 'Berhasil', duration: 5000 },
        error:   { icon: 'bi-x-circle-fill', title: 'Gagal', duration: 8000 },
        warning: { icon: 'bi-exclamation-triangle-fill', title: 'Peringatan', duration: 6500 },
        info:    { icon: 'bi-info-circle-fill', title: 'Informasi', duration: 5000 },
    };

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function isBackForwardNavigation() {
        try {
            const entries = performance.getEntriesByType && performance.getEntriesByType('navigation');
            if (entries && entries.length > 0 && entries[0].type === 'back_forward') {
                return true;
            }
            if (performance.navigation && performance.navigation.type === 2) {
                return true;
            }
        } catch (_) {}
        return false;
    }

    const activeToastKeys = new Map();

    function buildToastKey(type, title, payload) {
        const itemsStr = Array.isArray(payload.items) ? payload.items.join('|') : '';
        return [
            type,
            String(title || ''),
            String(payload.message || ''),
            itemsStr,
            String(payload.code || ''),
        ].join('::');
    }

    function showToast(payload) {
        const stack = document.getElementById('simutuToastStack');
        if (!stack || !payload) return;

        const type = TYPE_META[payload.type] ? payload.type : 'info';
        const meta = TYPE_META[type];
        const title = payload.title || meta.title;
        const isPersistent = payload.persistent === true || payload.duration === 0;
        const duration = isPersistent
            ? 0
            : (typeof payload.duration === 'number' && payload.duration > 0 ? payload.duration : meta.duration);

        const dedupKey = buildToastKey(type, title, payload);
        const nowTs = Date.now();
        const existingEntry = activeToastKeys.get(dedupKey);
        if (existingEntry && (existingEntry.el?.isConnected || (nowTs - existingEntry.ts) < 2500)) {
            return;
        }

        let bodyHtml = '';
        if (Array.isArray(payload.items) && payload.items.length > 0) {
            const visibleItems = payload.items.slice(0, 5);
            const extraCount = payload.items.length - visibleItems.length;
            bodyHtml = `<ul class="simutu-toast-list">${visibleItems.map(i => `<li>${escapeHtml(i)}</li>`).join('')}${extraCount > 0 ? `<li style="opacity:0.85;">...dan ${extraCount} kesalahan lainnya</li>` : ''}</ul>`;
        } else {
            bodyHtml = `<div class="simutu-toast-msg">${escapeHtml(payload.message || '')}</div>`;
        }

        if (payload.code) {
            bodyHtml += `<div class="simutu-toast-code"><span>Kode:</span><code>${escapeHtml(payload.code)}</code></div>`;
        }

        const progressHtml = duration > 0
            ? '<div class="simutu-toast-progress"><div class="simutu-toast-progress-bar"></div></div>'
            : '';

        const toast = document.createElement('div');
        toast.className = `simutu-toast is-${type}`;
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        toast.innerHTML = `
            <div class="simutu-toast-icon"><i class="bi ${meta.icon}"></i></div>
            <div class="simutu-toast-body">
                <div class="simutu-toast-title">${escapeHtml(title)}</div>
                ${bodyHtml}
            </div>
            <button type="button" class="simutu-toast-close" aria-label="Tutup notifikasi">
                <i class="bi bi-x-lg" style="font-size: 0.78rem;"></i>
            </button>
            ${progressHtml}
        `;

        activeToastKeys.set(dedupKey, { el: toast, ts: nowTs });
        stack.appendChild(toast);
        requestAnimationFrame(() => toast.classList.add('is-visible'));

        const bar = toast.querySelector('.simutu-toast-progress-bar');
        let remaining = duration;
        let startTime = Date.now();
        let timerId = null;
        let closed = false;

        function closeToast() {
            if (closed) return;
            closed = true;
            if (timerId) clearTimeout(timerId);
            const curr = activeToastKeys.get(dedupKey);
            if (curr && curr.el === toast) {
                activeToastKeys.delete(dedupKey);
            }
            toast.classList.remove('is-visible');
            toast.classList.add('is-hiding');
            setTimeout(() => toast.remove(), 230);
        }

        function startTimer() {
            if (duration <= 0 || closed) return;
            startTime = Date.now();
            if (bar) {
                bar.style.transition = `transform ${remaining}ms linear`;
                requestAnimationFrame(() => {
                    bar.style.transform = 'scaleX(0)';
                });
            }
            timerId = setTimeout(closeToast, remaining);
        }

        function pauseTimer() {
            if (duration <= 0 || closed) return;
            if (timerId) clearTimeout(timerId);
            const elapsed = Date.now() - startTime;
            remaining = Math.max(0, remaining - elapsed);
            if (bar) {
                const ratio = Math.max(0, Math.min(1, remaining / duration));
                bar.style.transition = 'none';
                bar.style.transform = `scaleX(${ratio})`;
            }
        }

        toast.querySelector('.simutu-toast-close').addEventListener('click', closeToast);
        toast.addEventListener('mouseenter', pauseTimer);
        toast.addEventListener('mouseleave', startTimer);

        startTimer();
    }

    // Bersihkan toast lama jika browser memulihkan halaman dari bfcache (tombol Back/Forward)
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            activeToastKeys.clear();
            const stack = document.getElementById('simutuToastStack');
            if (stack) stack.innerHTML = '';
        }
    });

    // Helper global yang bisa dipanggil dari AJAX/JS modul mana saja:
    // simutuNotify('success', 'Data berhasil disimpan.')
    window.simutuNotify = function (type, message, title, options) {
        showToast(Object.assign({ type, message, title }, options || {}));
    };

    // =========================================================================
    // GLOBAL CONFIRM MODAL: window.simutuConfirm(message, options)
    // + Delegasi otomatis untuk form[data-confirm] dan button/a[data-confirm]
    // =========================================================================
    const confirmBackdrop = document.getElementById('simutuConfirmBackdrop');
    const confirmIconWrap = document.getElementById('simutuConfirmIcon');
    const confirmIconGlyph = document.getElementById('simutuConfirmIconGlyph');
    const confirmTitleEl = document.getElementById('simutuConfirmTitle');
    const confirmMsgEl = document.getElementById('simutuConfirmMessage');
    const confirmCancelBtn = document.getElementById('simutuConfirmCancelBtn');
    const confirmOkBtn = document.getElementById('simutuConfirmOkBtn');

    let pendingConfirmResolve = null;

    function resolveActiveConfirm(result) {
        if (confirmBackdrop) {
            confirmBackdrop.classList.remove('is-open');
            confirmBackdrop.setAttribute('aria-hidden', 'true');
        }
        const resolver = pendingConfirmResolve;
        pendingConfirmResolve = null;
        if (typeof resolver === 'function') {
            resolver(Boolean(result));
        }
    }

    function detectConfirmDefaults(message) {
        const txt = String(message || '');
        if (/hapus|permanen/i.test(txt)) {
            return {
                type: 'danger',
                title: 'Konfirmasi Hapus',
                confirmText: 'Ya, Hapus',
                icon: 'bi-trash3-fill',
            };
        }
        if (/tutup|closing|non-?aktif/i.test(txt)) {
            return {
                type: 'warning',
                title: 'Konfirmasi Tindakan',
                confirmText: 'Ya, Lanjutkan',
                icon: 'bi-exclamation-triangle-fill',
            };
        }
        return {
            type: 'primary',
            title: 'Konfirmasi',
            confirmText: 'Ya, Lanjutkan',
            icon: 'bi-question-circle-fill',
        };
    }

    window.simutuConfirm = function (message, options) {
        const opts = (options && typeof options === 'object') ? options : {};
        if (!confirmBackdrop) {
            return Promise.resolve(window.confirm(String(message || 'Lanjutkan tindakan ini?')));
        }
        if (pendingConfirmResolve) {
            resolveActiveConfirm(false);
        }

        const defaults = detectConfirmDefaults(message);
        const type = ['danger', 'warning', 'primary'].includes(opts.type) ? opts.type : defaults.type;
        const iconMap = {
            danger: 'bi-trash3-fill',
            warning: 'bi-exclamation-triangle-fill',
            primary: 'bi-question-circle-fill',
        };

        confirmTitleEl.textContent = opts.title || defaults.title;
        confirmMsgEl.textContent = String(message || 'Apakah Anda yakin ingin melanjutkan?');
        confirmCancelBtn.textContent = opts.cancelText || 'Batal';
        confirmOkBtn.textContent = opts.confirmText || defaults.confirmText;

        confirmIconWrap.className = `simutu-confirm-icon is-${type}`;
        confirmIconGlyph.className = `bi ${opts.icon || iconMap[type] || defaults.icon}`;
        confirmOkBtn.className = `simutu-confirm-btn is-${type}`;

        confirmBackdrop.setAttribute('aria-hidden', 'false');
        requestAnimationFrame(() => {
            confirmBackdrop.classList.add('is-open');
            if (type === 'danger') {
                confirmCancelBtn.focus();
            } else {
                confirmOkBtn.focus();
            }
        });

        return new Promise((resolve) => {
            pendingConfirmResolve = resolve;
        });
    };

    if (confirmCancelBtn) {
        confirmCancelBtn.addEventListener('click', () => resolveActiveConfirm(false));
    }
    if (confirmOkBtn) {
        confirmOkBtn.addEventListener('click', () => resolveActiveConfirm(true));
    }
    if (confirmBackdrop) {
        confirmBackdrop.addEventListener('click', function (e) {
            if (e.target === confirmBackdrop) {
                resolveActiveConfirm(false);
            }
        });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && pendingConfirmResolve) {
            e.preventDefault();
            e.stopPropagation();
            resolveActiveConfirm(false);
        }
    });

    function readConfirmOptsFromEl(el) {
        return {
            title: el.getAttribute('data-confirm-title') || undefined,
            type: el.getAttribute('data-confirm-type') || undefined,
            confirmText: el.getAttribute('data-confirm-ok') || undefined,
            cancelText: el.getAttribute('data-confirm-cancel') || undefined,
        };
    }

    // Delegasi otomatis form[data-confirm]
    document.addEventListener('submit', async function (e) {
        const form = e.target;
        if (!form || !form.matches || !form.matches('form[data-confirm]')) return;
        if (form.dataset.simutuConfirmed === '1') {
            delete form.dataset.simutuConfirmed;
            return;
        }
        e.preventDefault();
        e.stopPropagation();

        const msg = form.getAttribute('data-confirm') || 'Lanjutkan tindakan ini?';
        const submitter = e.submitter || null;
        const ok = await window.simutuConfirm(msg, readConfirmOptsFromEl(form));
        if (!ok) return;

        form.dataset.simutuConfirmed = '1';
        if (submitter && typeof form.requestSubmit === 'function') {
            form.requestSubmit(submitter);
        } else {
            form.submit();
        }
    }, true);

    // Delegasi otomatis button[data-confirm] dan a[data-confirm]
    document.addEventListener('click', async function (e) {
        const trigger = e.target && e.target.closest ? e.target.closest('button[data-confirm], a[data-confirm]') : null;
        if (!trigger) return;
        if (trigger.dataset.simutuConfirmed === '1') {
            delete trigger.dataset.simutuConfirmed;
            return;
        }
        e.preventDefault();
        e.stopPropagation();

        const msg = trigger.getAttribute('data-confirm') || 'Lanjutkan tindakan ini?';
        const ok = await window.simutuConfirm(msg, readConfirmOptsFromEl(trigger));
        if (!ok) return;

        if (trigger.tagName === 'A' && trigger.href) {
            window.location.href = trigger.href;
            return;
        }
        trigger.dataset.simutuConfirmed = '1';
        trigger.click();
    }, true);

    const initialFlash = @json($flashToasts);
    const flashRenderId = @json($flashRenderId);

    if (Array.isArray(initialFlash) && initialFlash.length > 0 && !isBackForwardNavigation()) {
        let alreadyShown = false;
        if (flashRenderId) {
            try {
                if (sessionStorage.getItem(flashRenderId) === '1') {
                    alreadyShown = true;
                } else {
                    sessionStorage.setItem(flashRenderId, '1');
                }
            } catch (_) {}
        }

        if (!alreadyShown) {
            const triggerInitial = () => {
                initialFlash.forEach((item, idx) => {
                    setTimeout(() => showToast(item), idx * 120);
                });
            };
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', triggerInitial);
            } else {
                triggerInitial();
            }
        }
    }
})();
</script>
