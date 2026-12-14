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
@endphp

<style>
    .simutu-toast-stack {
        position: fixed;
        top: 20px;
        right: 22px;
        z-index: 1095;
        display: flex;
        flex-direction: column;
        gap: 10px;
        width: 390px;
        max-width: calc(100vw - 28px);
        pointer-events: none;
    }
    .simutu-toast {
        pointer-events: auto;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 13px 14px 15px 14px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 4px solid var(--st-accent, #007774);
        border-radius: 12px;
        box-shadow: 0 14px 32px -8px rgba(15, 23, 42, 0.18), 0 4px 10px -2px rgba(15, 23, 42, 0.06);
        opacity: 0;
        transform: translateX(18px);
        transition: opacity 0.2s ease, transform 0.2s ease;
    }
    .simutu-toast.is-visible {
        opacity: 1;
        transform: translateX(0);
    }
    .simutu-toast.is-hiding {
        opacity: 0;
        transform: translateX(18px);
    }
    .simutu-toast.is-success { --st-accent: #059669; --st-bg: #ecfdf5; --st-fg: #059669; }
    .simutu-toast.is-error   { --st-accent: #dc2626; --st-bg: #fef2f2; --st-fg: #dc2626; }
    .simutu-toast.is-warning { --st-accent: #d97706; --st-bg: #fffbeb; --st-fg: #d97706; }
    .simutu-toast.is-info    { --st-accent: #007774; --st-bg: #e6f4f3; --st-fg: #007774; }

    .simutu-toast-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: var(--st-bg, #e6f4f3);
        color: var(--st-fg, #007774);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1.15rem;
        line-height: 1;
    }
    .simutu-toast-body {
        flex: 1 1 auto;
        min-width: 0;
        padding-top: 1px;
    }
    .simutu-toast-title {
        font-size: 0.92rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.25;
        margin-bottom: 2px;
    }
    .simutu-toast-msg {
        font-size: 0.85rem;
        color: #475569;
        line-height: 1.42;
        word-break: break-word;
    }
    .simutu-toast-list {
        margin: 4px 0 0;
        padding-left: 1.15rem;
        font-size: 0.83rem;
        color: #475569;
        line-height: 1.45;
    }
    .simutu-toast-close {
        background: transparent;
        border: 0;
        color: #94a3b8;
        width: 26px;
        height: 26px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        padding: 0;
        transition: background-color 0.14s ease, color 0.14s ease;
    }
    .simutu-toast-close:hover {
        background: #f1f5f9;
        color: #334155;
    }
    .simutu-toast-progress {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 3px;
        background: #f1f5f9;
    }
    .simutu-toast-progress-bar {
        height: 100%;
        width: 100%;
        background: var(--st-accent, #007774);
        transform-origin: left center;
    }

    [data-bs-theme="dark"] .simutu-toast {
        background: #1e2530;
        border-color: #334155;
        border-left-color: var(--st-accent, #007774);
    }
    [data-bs-theme="dark"] .simutu-toast-title { color: #f8fafc; }
    [data-bs-theme="dark"] .simutu-toast-msg,
    [data-bs-theme="dark"] .simutu-toast-list { color: #cbd5e1; }
    [data-bs-theme="dark"] .simutu-toast-close:hover { background: #334155; color: #f8fafc; }
    [data-bs-theme="dark"] .simutu-toast-progress { background: #334155; }
</style>

<div id="simutuToastStack" class="simutu-toast-stack" aria-live="polite" aria-atomic="true"></div>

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

    function showToast(payload) {
        const stack = document.getElementById('simutuToastStack');
        if (!stack || !payload) return;

        const type = TYPE_META[payload.type] ? payload.type : 'info';
        const meta = TYPE_META[type];
        const title = payload.title || meta.title;
        const duration = typeof payload.duration === 'number' ? payload.duration : meta.duration;

        let bodyHtml = '';
        if (Array.isArray(payload.items) && payload.items.length > 0) {
            const visibleItems = payload.items.slice(0, 5);
            const extraCount = payload.items.length - visibleItems.length;
            bodyHtml = `<ul class="simutu-toast-list">${visibleItems.map(i => `<li>${escapeHtml(i)}</li>`).join('')}${extraCount > 0 ? `<li class="text-muted">...dan ${extraCount} kesalahan lainnya</li>` : ''}</ul>`;
        } else {
            bodyHtml = `<div class="simutu-toast-msg">${escapeHtml(payload.message || '')}</div>`;
        }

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
            <div class="simutu-toast-progress"><div class="simutu-toast-progress-bar"></div></div>
        `;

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
            toast.classList.remove('is-visible');
            toast.classList.add('is-hiding');
            setTimeout(() => toast.remove(), 220);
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

    // Helper global yang bisa dipanggil dari AJAX/JS modul mana saja:
    // simutuNotify('success', 'Data berhasil disimpan.')
    window.simutuNotify = function (type, message, title, options) {
        showToast(Object.assign({ type, message, title }, options || {}));
    };

    const initialFlash = @json($flashToasts);
    if (Array.isArray(initialFlash) && initialFlash.length > 0) {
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
})();
</script>
