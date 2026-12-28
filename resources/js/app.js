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

// ─────────────────────────────────────────────────────────────────────────────
// Smart Free-Text Helper: Spellcheck + Auto-Kapitalisasi (awal teks, setelah
// titik/tanda seru/tanda tanya, dan awal baris/paragraf baru) pada <textarea>.
// Dapat dinonaktifkan per elemen dengan atribut data-no-autocap="true".
// ─────────────────────────────────────────────────────────────────────────────
const ID_ABBREV_RE = /(?:^|[\s(])(dr|drg|prof|ny|tn|nn|no|tgl|hal|mis|dll|dsb|dst|dkk|yth|jl|kec|kab|rp|vs|s\.d|a\.n|u\.p)\.$/i;

function shouldEnhanceTextarea(el) {
    if (!el || el.tagName !== 'TEXTAREA') return false;
    if (el.readOnly || el.disabled) return false;
    if (el.dataset && el.dataset.noAutocap === 'true') return false;
    return true;
}

function enableSpellcheck(el) {
    if (!shouldEnhanceTextarea(el)) return;
    if (!el.hasAttribute('spellcheck')) {
        el.setAttribute('spellcheck', 'true');
    }
    if (!el.hasAttribute('lang')) {
        el.setAttribute('lang', 'id');
    }
}

function autoCapitalizeText(text) {
    if (!text) return text;
    // 1. Kapital huruf pertama di awal teks (abaikan spasi/tanda kutip pembuka)
    let result = text.replace(/^(\s*["'(\[]*)([a-z])/, (_, prefix, ch) => prefix + ch.toUpperCase());

    // 2. Kapital huruf pertama pada paragraf / baris baru (termasuk bullet/list)
    result = result.replace(/(\r?\n[ \t]*(?:[-*•]\s+|\d+[.)]\s+)?["'(\[]*)([a-z])/g, (_, prefix, ch) => prefix + ch.toUpperCase());

    // 3. Kapital huruf pertama setelah akhir kalimat (. ! ?) diikuti spasi, kecuali singkatan umum
    result = result.replace(/([.!?][ \t]+["'(\[]*)([a-z])/g, (match, prefix, ch, offset, fullStr) => {
        if (prefix[0] === '.') {
            const beforeDot = fullStr.slice(Math.max(0, offset - 12), offset + 1);
            if (ID_ABBREV_RE.test(beforeDot)) {
                return match;
            }
        }
        return prefix + ch.toUpperCase();
    });

    return result;
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('textarea').forEach(enableSpellcheck);
});

document.addEventListener('focusin', (e) => {
    enableSpellcheck(e.target);
}, true);

document.addEventListener('input', (e) => {
    const el = e.target;
    if (!shouldEnhanceTextarea(el)) return;
    // Jangan ganggu saat user sedang menghapus/undo atau komposisi IME
    if (e.isComposing) return;
    const it = e.inputType || '';
    if (it.startsWith('delete') || it === 'historyUndo' || it === 'historyRedo') return;

    const val = el.value;
    const pos = el.selectionStart;
    if (pos === null || pos !== el.selectionEnd) {
        if (it === 'insertFromPaste') {
            const formatted = autoCapitalizeText(val);
            if (formatted !== val) {
                el.value = formatted;
            }
        }
        return;
    }

    // Jika paste, rapikan seluruh teks & jaga posisi kursor
    if (it === 'insertFromPaste') {
        const formatted = autoCapitalizeText(val);
        if (formatted !== val) {
            el.value = formatted;
            el.setSelectionRange(pos, pos);
        }
        return;
    }

    // Untuk ketikan normal: hanya kapitalkan karakter yang baru saja diketik (pos - 1)
    if (pos < 1) return;
    const ch = val.charAt(pos - 1);
    if (ch < 'a' || ch > 'z') return;

    const before = val.slice(0, pos - 1);
    let shouldCap = false;

    if (/^\s*["'(\[]*$/.test(before)) {
        // Awal teks
        shouldCap = true;
    } else if (/\r?\n[ \t]*(?:[-*•]\s+|\d+[.)]\s+)?["'(\[]*$/.test(before)) {
        // Awal baris / paragraf baru
        shouldCap = true;
    } else if (/[.!?][ \t]+["'(\[]*$/.test(before)) {
        // Setelah titik / tanda seru / tanda tanya + spasi
        const trimmedBefore = before.replace(/[ \t]+["'(\[]*$/, '');
        if (!trimmedBefore.endsWith('.') || !ID_ABBREV_RE.test(trimmedBefore.slice(-12))) {
            shouldCap = true;
        }
    }

    if (shouldCap) {
        el.value = before + ch.toUpperCase() + val.slice(pos);
        el.setSelectionRange(pos, pos);
    }
}, true);

document.addEventListener('blur', (e) => {
    const el = e.target;
    if (!shouldEnhanceTextarea(el)) return;
    const formatted = autoCapitalizeText(el.value);
    if (formatted !== el.value) {
        el.value = formatted;
    }
}, true);
