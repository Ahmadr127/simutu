import './bootstrap';
import './components/sidebar';
import './components/datatables';
import 'datatables.net-bs5';
import $ from 'jquery';
window.$ = window.jQuery = $;

// Hitung ruang bawah aktual untuk <select class="form-select"> agar tidak salah flip akibat body { zoom: 90% }
function updateSelectFlipDirection(target) {
    const sel = target && target.closest ? target.closest('select.form-select') : null;
    if (!sel) return;
    const rect = sel.getBoundingClientRect();
    const vh = window.innerHeight || document.documentElement.clientHeight;
    const spaceBelow = vh - rect.bottom;
    const spaceAbove = rect.top;
    const needed = Math.min(250, Math.max(120, (sel.options?.length || 5) * 34 + 16));
    sel.classList.toggle('picker-flip-up', spaceBelow < needed && spaceAbove > spaceBelow);
}

document.addEventListener('pointerdown', (e) => updateSelectFlipDirection(e.target), true);
document.addEventListener('focusin', (e) => updateSelectFlipDirection(e.target), true);
