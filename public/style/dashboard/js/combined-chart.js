/**
 * Dashboard Combined Chart JS
 * Style: Matching Analisa Data
 * Dependencies: Chart.js, Bootstrap Icons
 */

(() => {
    'use strict';

    // ─────────────────────────────────────────────────────────
    // CONFIG & STATE
    // ─────────────────────────────────────────────────────────
    const config = window.DashboardChartConfig || {};
    const CHART_URL = config.chartUrl;
    const KPI_STATS_URL = config.kpiStatsUrl || '';
    const MONTHS_ALL = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const MONTHS_FULL = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const QUARTER_MAP = { Tahun: [0, 12], Q1: [0, 3], Q2: [3, 6], Q3: [6, 9], Q4: [9, 12], S1: [0, 6], S2: [6, 12] };
    const PRESET_MONTHS = {
        'Tahun': [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11],
        'S1': [0, 1, 2, 3, 4, 5],
        'S2': [6, 7, 8, 9, 10, 11],
        'Q1': [0, 1, 2],
        'Q2': [3, 4, 5],
        'Q3': [6, 7, 8],
        'Q4': [9, 10, 11]
    };

    const initialQuarter = (config.defaultQuarter && PRESET_MONTHS[config.defaultQuarter])
        ? config.defaultQuarter
        : 'Tahun';
    let selectedMonths = [...PRESET_MONTHS[initialQuarter]];
    let customSelectedMonths = [];

    function getActiveMonthIndices() {
        if (currentQuarter === 'custom') {
            return (customSelectedMonths && customSelectedMonths.length > 0)
                ? customSelectedMonths
                : [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];
        }
        return PRESET_MONTHS[currentQuarter] || [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];
    }

    // ─────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────
    function getIndicatorColors(type, chartType = 'line') {
        let chartColor = '#e63757'; // Default Red (Nasional)
        if (type === 'imprs') {
            chartColor = '#198754'; // Green
        } else if (type === 'unit') {
            chartColor = '#6c757d'; // Gray
        } else if (type === 'spm') {
            chartColor = '#fd7e14'; // Orange for SPM
        } else if (type === 'kontrak_klinis') {
            chartColor = '#0dcaf0'; // Cyan/Info for Kontrak Klinis
        } else if (type === 'kontrak_manajemen') {
            chartColor = '#6f42c1'; // Purple for Kontrak Manajemen
        } else if (type === 'mutu_unit') {
            chartColor = '#0d6efd'; // Blue/Primary for Mutu Unit
        }

        const bgColor = chartType === 'bar' ? `${chartColor}cc` : `${chartColor}11`;
        return { chartColor, bgColor };
    }

    function isAbsolutItem(item) {
        return Boolean(item && (item.is_absolut || item.tipe_pengukuran === 'absolut'));
    }

    function formatCleanVal(num) {
        const rounded = Math.round(num * 100) / 100;
        return String(Number.isInteger(rounded) ? rounded : parseFloat(rounded.toFixed(2)));
    }

    function formatTargetDisplay(item) {
        if (!item) return '-';
        if (item.target_label) return item.target_label;
        const t = parseFloat(item.target_value !== undefined ? item.target_value : item.target_indikator);
        if (isNaN(t)) return '-';
        const tStr = formatCleanVal(t);
        if (isAbsolutItem(item)) {
            if (Math.abs(t) < 0.00001) return '0';
            return `${item.arah_target === 'lebih_kecil' ? '≤' : '≥'} ${tStr}`;
        }
        return `${item.arah_target === 'lebih_kecil' ? '≤' : '≥'} ${tStr}%`;
    }

    function buildYScaleConfig(item, hasilValues, opts = {}) {
        const isAbsolut = isAbsolutItem(item);
        const fontSize = opts.fontSize ?? 9;
        const fontWeight = opts.fontWeight ?? '500';
        const color = opts.color ?? '#718af0';
        const padding = opts.padding ?? 8;
        const grid = opts.grid ?? { color: '#edf2f9', drawBorder: false };

        if (isAbsolut) {
            const numericVals = (hasilValues || [])
                .filter(v => v !== null && v !== undefined && !isNaN(parseFloat(v)))
                .map(v => parseFloat(v));
            const targetNum = parseFloat(item.target_value !== undefined ? item.target_value : item.target_indikator);
            const maxVal = Math.max(0, isNaN(targetNum) ? 0 : targetNum, ...numericVals);
            return {
                beginAtZero: true,
                suggestedMax: Math.max(5, Math.ceil(maxVal) + 1),
                grid,
                ticks: {
                    font: { size: fontSize, weight: fontWeight },
                    color,
                    precision: 0,
                    padding,
                    callback: (v) => String(v)
                }
            };
        }

        const targetVal = parseFloat(item.target_value !== undefined ? item.target_value : item.target_indikator);
        return {
            beginAtZero: true,
            grid,
            ticks: {
                font: { size: fontSize, weight: fontWeight },
                color,
                stepSize: 20,
                padding,
                callback: function (v) {
                    if (!isNaN(targetVal) && v === targetVal) {
                        const formattedTarget = Number.isInteger(v) ? v : v.toFixed(2);
                        return (item.arah_target === 'lebih_kecil' ? '≤' : '≥') + formattedTarget + '%';
                    }
                    return v + '%';
                }
            },
            afterBuildTicks: (axis) => {
                if (!isNaN(targetVal)) {
                    axis.ticks = axis.ticks.filter(t => Math.abs(t.value - targetVal) > 5);
                    if (!axis.ticks.some(t => t.value === targetVal)) {
                        axis.ticks.push({ value: targetVal });
                        axis.ticks.sort((a, b) => a.value - b.value);
                    }
                }
            }
        };
    }

    // Safely convert PHP data (could be object, string, null) to a proper JS array
    function toArray(val) {
        if (Array.isArray(val)) return val;
        if (val && typeof val === 'object') return Object.values(val);
        return [];
    }

    let currentType = 'imn';
    let currentUnit = '';
    let currentQuarter = initialQuarter;
    let currentChartType = 'line';
    let currentSearch = '';
    let currentTableExportPayload = null;
    let dataCache = {};

    function getEffectiveChartType() {
        return currentChartType === 'table' ? 'line' : currentChartType;
    }
    let chartInstances = {};
    let observer = null;
    let searchTimeout = null;

    // ─────────────────────────────────────────────────────────
    // INTERSECTION OBSERVER
    // ─────────────────────────────────────────────────────────
    function initObserver() {
        if (observer) observer.disconnect();

        observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const card = entry.target;
                    const indId = card.dataset.indicatorId;
                    const json = card.dataset.jsonData ? JSON.parse(card.dataset.jsonData) : null;

                    // Add visible class for animation
                    card.classList.add('visible');

                    if (indId && json && !card.classList.contains('loaded')) {
                        // Render chart
                        renderMiniChart(json);
                        card.classList.add('loaded');
                    }

                    // We can keep observing for visibility class if we want, 
                    // but for "loaded" we only need it once.
                    // However, to keep standard behavior, we unobserve once fully loaded.
                    if (card.classList.contains('loaded')) {
                        observer.unobserve(card);
                    }
                }
            });
        }, {
            rootMargin: '50px', // Start loading slightly before they appear
            threshold: 0.1
        });
    }

    // ─────────────────────────────────────────────────────────
    // PLUGINS
    // ─────────────────────────────────────────────────────────
    const pencapaianLabelPlugin = {
        id: 'pencapaianLabel',
        afterDraw(chart) {
            const { ctx, scales: { x } } = chart;
            if (!x) return;
            const dataset = chart.data.datasets[0]; // Pencapaian
            if (!dataset || !dataset.data) return;

            const pluginOpts = chart.options.plugins?.pencapaianLabel || {};
            // High-res only when explicitly requested for PDF export, or when ticks font size is >= 18 (PDF export canvas)
            const isHighRes = pluginOpts.isHighRes !== undefined
                ? !!pluginOpts.isHighRes
                : ((x.options.ticks?.font?.size || 10) >= 18);

            const tickFontSize = x.options.ticks?.font?.size || (isHighRes ? 20 : 10);
            const tickPadding = x.options.ticks?.padding || (isHighRes ? 10 : 5);

            const fontSize = isHighRes ? 16 : 10;
            const dotRadius = isHighRes ? 4.5 : 2.5;
            const spacing = isHighRes ? 6 : 4;
            const textOffsetY = tickPadding + tickFontSize + (isHighRes ? 8 : 4);
            const dotOffsetY = textOffsetY + (fontSize / 2);

            const isAbsolut = !!pluginOpts.isAbsolut;

            ctx.save();
            ctx.font = isHighRes ? `700 ${fontSize}px sans-serif` : `600 ${fontSize}px sans-serif`;
            ctx.textBaseline = 'top';

            dataset.data.forEach((value, i) => {
                const xPos = x.getPixelForValue(i);
                if (isNaN(xPos)) return;

                const labelValue = (value !== null && value !== undefined) ? parseFloat(value) : null;
                const numText = (labelValue !== null)
                    ? (Number.isInteger(labelValue) ? String(labelValue) : labelValue.toFixed(2))
                    : null;
                const label = (numText !== null)
                    ? (isAbsolut ? numText : (numText + '%'))
                    : '-';
                const textWidth = ctx.measureText(label).width;
                const totalWidth = (dotRadius * 2) + spacing + textWidth;

                // Calculate start X to center the dot + text combo under the tick
                const startX = xPos - (totalWidth / 2);

                // Draw Dot (use dataset colors)
                ctx.beginPath();
                ctx.arc(startX + dotRadius, x.bottom + dotOffsetY, dotRadius, 0, Math.PI * 2);

                const { chartColor } = getIndicatorColors(currentType);
                ctx.fillStyle = dataset.pointBackgroundColor || dataset.borderColor || chartColor;
                ctx.fill();

                // Draw Text
                ctx.fillStyle = isHighRes ? '#1a2b4b' : '#4a5568';
                ctx.textAlign = 'left';
                ctx.fillText(label, startX + (dotRadius * 2) + spacing, x.bottom + textOffsetY);
            });
            ctx.restore();
        }
    };
    const whiteBackgroundPlugin = {
        id: 'whiteBackground',
        beforeDraw(chart) {
            const { ctx, width, height } = chart;
            ctx.save();
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, width, height);
            ctx.restore();
        }
    };

    // ─────────────────────────────────────────────────────────
    // INIT
    // ─────────────────────────────────────────────────────────
    document.addEventListener('DOMContentLoaded', () => {
        const jenisFilter = document.getElementById('jenisFilter');
        const unitFilter = document.getElementById('unitFilter');
        const tahunFilter = document.getElementById('tahunFilter');
        const searchInput = document.getElementById('indicatorSearch');
        const quarterBtns = document.querySelectorAll('.btn-quarter');

        if (jenisFilter) {
            jenisFilter.addEventListener('change', e => {
                currentType = e.target.value;
                updateHeaderTitle();
                loadAndRender(currentType, currentTahunFilter(), currentUnitFilter());
                refreshKpiCards();
            });
        }

        if (unitFilter) {
            unitFilter.addEventListener('change', e => {
                currentUnit = e.target.value;
                loadAndRender(currentType, currentTahunFilter(), currentUnitFilter());
                refreshKpiCards();
            });
        }

        if (tahunFilter) {
            tahunFilter.addEventListener('change', () => {
                dataCache = {};
                if (searchInput) searchInput.value = '';
                currentSearch = '';
                loadAndRender(currentType, currentTahunFilter(), currentUnitFilter());
                refreshKpiCards();
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', e => {
                currentSearch = e.target.value.toLowerCase().trim();
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    const cacheKey = getCacheKey();
                    if (dataCache[cacheKey]) {
                        buildGrid(currentType, dataCache[cacheKey]);
                    }
                }, 300);
            });
        }

        quarterBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                quarterBtns.forEach(b => {
                    b.classList.remove('active', 'btn-primary');
                    b.classList.add('btn-light');
                    b.setAttribute('aria-pressed', 'false');
                });
                btn.classList.add('active', 'btn-primary');
                btn.classList.remove('btn-light');
                btn.setAttribute('aria-pressed', 'true');

                // Reset Custom button styling back to normal
                const customBtn = document.getElementById('dropdownCustomBulan');
                if (customBtn) {
                    customBtn.classList.remove('btn-primary', 'active', 'text-white');
                    customBtn.classList.add('btn-light');
                }

                currentQuarter = btn.dataset.q;
                if (PRESET_MONTHS[currentQuarter]) {
                    selectedMonths = [...PRESET_MONTHS[currentQuarter]];
                    rebuildAllCharts();
                    refreshKpiCards();
                }
            });
        });

        // Custom Dropdown Open Handler (Preserve user's custom selection, never turn off choices already made)
        const dropdownCustomBulan = document.getElementById('dropdownCustomBulan');
        if (dropdownCustomBulan) {
            dropdownCustomBulan.addEventListener('show.bs.dropdown', () => {
                // Ensure checkboxes retain the user's custom selection
                document.querySelectorAll('.month-checkbox').forEach(cb => {
                    cb.checked = customSelectedMonths.includes(parseInt(cb.value, 10));
                });

                // Deactivate timeline buttons without affecting them
                quarterBtns.forEach(b => {
                    b.classList.remove('active', 'btn-primary');
                    b.classList.add('btn-light');
                    b.setAttribute('aria-pressed', 'false');
                });

                // Highlight Custom button
                dropdownCustomBulan.classList.remove('btn-light');
                dropdownCustomBulan.classList.add('btn-primary', 'active', 'text-white');
                currentQuarter = 'custom';
                selectedMonths = (customSelectedMonths && customSelectedMonths.length > 0)
                    ? [...customSelectedMonths]
                    : [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];

                if (customSelectedMonths.length > 0) {
                    rebuildAllCharts();
                    refreshKpiCards();
                }
            });
        }

        // Custom Month Checkboxes (Model A)
        const monthCheckboxes = document.querySelectorAll('.month-checkbox');
        monthCheckboxes.forEach(cb => {
            cb.addEventListener('change', () => {
                const checked = Array.from(document.querySelectorAll('.month-checkbox:checked'))
                    .map(el => parseInt(el.value, 10))
                    .sort((a, b) => a - b);

                customSelectedMonths = checked;
                selectedMonths = checked;
                rebuildAllCharts();
                refreshKpiCards();
            });
        });

        // "Semua" button in dropdown
        const btnSelectAll = document.getElementById('btnSelectAllMonths');
        if (btnSelectAll) {
            btnSelectAll.addEventListener('click', (e) => {
                e.preventDefault();
                document.querySelectorAll('.month-checkbox').forEach(cb => {
                    cb.checked = true;
                });
                customSelectedMonths = [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];
                selectedMonths = [...customSelectedMonths];
                rebuildAllCharts();
                refreshKpiCards();
            });
        }

        // "Reset" button in dropdown
        const btnReset = document.getElementById('btnResetMonths');
        if (btnReset) {
            btnReset.addEventListener('click', (e) => {
                e.preventDefault();
                document.querySelectorAll('.month-checkbox').forEach(cb => {
                    cb.checked = false;
                });
                customSelectedMonths = [];
                selectedMonths = [];
                rebuildAllCharts();
                refreshKpiCards();
            });
        }

        window.gantiTipeChart = function (type) {
            const prevType = currentChartType;
            currentChartType = type;

            const buttons = {
                line: document.getElementById('btnLine'),
                bar: document.getElementById('btnBar'),
                table: document.getElementById('btnTable')
            };

            Object.keys(buttons).forEach(key => {
                const btn = buttons[key];
                if (!btn) return;
                if (key === type) {
                    btn.classList.remove('btn-light');
                    btn.classList.add('btn-brand-standar', 'active');
                    btn.setAttribute('aria-pressed', 'true');
                } else {
                    btn.classList.remove('btn-brand-standar', 'active');
                    btn.classList.add('btn-light');
                    btn.setAttribute('aria-pressed', 'false');
                }
            });

            if (type === 'table' || prevType === 'table') {
                const json = dataCache[getCacheKey()];
                if (json) buildGrid(currentType, json);
            } else {
                rebuildAllCharts();
            }
        };

        if (config.initialMonth && Number(config.initialMonth) >= 1 && Number(config.initialMonth) <= 12) {
            const mIdx = Number(config.initialMonth) - 1;
            currentQuarter = 'custom';
            customSelectedMonths = [mIdx];
            selectedMonths = [mIdx];
            document.querySelectorAll('.month-checkbox').forEach(cb => {
                cb.checked = Number(cb.value) === mIdx;
            });
            document.querySelectorAll('.btn-quarter').forEach(b => {
                b.classList.remove('btn-primary', 'active');
                b.classList.add('btn-light');
                b.setAttribute('aria-pressed', 'false');
            });
            const lblCustom = document.getElementById('labelCustomBulan');
            if (lblCustom) lblCustom.textContent = MONTHS_ALL[mIdx] || 'Custom';
            const btnCustom = document.getElementById('dropdownCustomBulan');
            if (btnCustom) {
                btnCustom.classList.remove('btn-light');
                btnCustom.classList.add('btn-primary', 'active', 'text-white');
                const icon = btnCustom.querySelector('i');
                if (icon) {
                    icon.classList.remove('text-primary');
                    icon.classList.add('text-white');
                }
            }
        }

        if (jenisFilter) {
            currentType = jenisFilter.value;
            currentUnit = unitFilter ? unitFilter.value : '';
            updateHeaderTitle();
            loadAndRender(currentType, currentTahunFilter(), currentUnitFilter());
        }
    });

    function currentTahunFilter() {
        const el = document.getElementById('tahunFilter');
        return el ? el.value : (new Date()).getFullYear();
    }

    function currentUnitFilter() {
        const el = document.getElementById('unitFilter');
        return el ? el.value : '';
    }

    function getCacheKey() {
        return `${currentType}_${currentTahunFilter()}_${currentUnitFilter()}`;
    }

    function getKpiPeriodLabel(activeMonths) {
        const tahun = currentTahunFilter();
        if (currentQuarter === 'custom') {
            if (activeMonths.length === 12) return `Tahun ${tahun}`;
            const names = activeMonths.map(i => MONTHS_ALL[i]).join(', ');
            return `${names} ${tahun}`;
        }
        if (currentQuarter === 'Tahun') return `Tahun ${tahun}`;
        return `${currentQuarter} ${tahun}`;
    }

    async function refreshKpiCards() {
        const kpiRow = document.getElementById('kpiCardsRow');
        if (!KPI_STATS_URL || !kpiRow) return;

        const activeIndices = getActiveMonthIndices();
        const months1Based = activeIndices.map(i => i + 1);
        const periodLabel = getKpiPeriodLabel(activeIndices);

        const params = new URLSearchParams({
            tahun: currentTahunFilter(),
            months: months1Based.join(','),
            period_label: periodLabel,
            type: currentType || 'imn'
        });
        const unitId = currentUnitFilter();
        if (unitId) params.append('unit_id', unitId);

        kpiRow.style.opacity = '0.55';
        try {
            const res = await fetch(`${KPI_STATS_URL}?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) throw new Error('Gagal memuat KPI');
            const d = await res.json();

            const totalInd = d.totalIndikator ?? 0;
            const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };

            setText('kpiTotalIndikator', totalInd);
            setText('kpiCategoryBadge', d.categoryLabel || '');
            setText('kpiPeriodBadge', d.periodLabel || periodLabel);
            setText('kpiTotalUnit', `${d.totalUnit ?? 0} Unit`);

            // Card 2: Kepatuhan Pengisian
            setText('kpiRatioTerisi', `${d.totalIndikatorSudah ?? 0}/${totalInd}`);
            setText('kpiPersenTerisi', `${d.persenTerisi ?? 0}%`);
            setText('kpiChipTerisi', `${d.totalIndikatorSudah ?? 0} Terisi`);
            setText('kpiChipBelum', `${d.totalIndikatorBelum ?? 0} Belum`);

            const bar = document.getElementById('kpiProgressBar');
            if (bar) bar.style.width = `${d.persenTerisi ?? 0}%`;

            // Card 3: Capaian
            setText('kpiRatioCapaian', `${d.totalTercapai ?? 0}/${totalInd}`);
            setText('kpiPersenCapaian', `${d.persenCapaian ?? 0}%`);
            setText('kpiChipTercapai', `${d.totalTercapai ?? 0} Tercapai`);
            setText('kpiChipBelumTercapai', `${d.totalBelumTercapai ?? 0} Belum Tercapai`);

            const capaianBar = document.getElementById('kpiCapaianBar');
            if (capaianBar) capaianBar.style.width = `${d.persenCapaian ?? 0}%`;

            // Card 4: Penugasan PDSA
            setText('kpiTotalPdsa', d.pdsaTotal ?? 0);

            // Update target modal default pada seluruh Card 2 (Kepatuhan Pengisian)
            const kepatuhanCard = document.getElementById('kpiKepatuhanCard');
            if (kepatuhanCard) {
                kepatuhanCard.setAttribute('data-bs-target', (d.totalIndikatorBelum || 0) > 0 ? '#modalBelumIsi' : '#modalSudahIsi');
            }

            // Update Stacked Progress Bar & 3 Chip Link pada Card 4 (Penugasan PDSA)
            const pTotal = d.pdsaTotal || 0;
            const pReview = d.pdsaReview || 0;
            const pProses = d.pdsaAktif || 0;
            const pAcc = d.pdsaApproved || 0;

            const barReview = document.getElementById('kpiPdsaBarReview');
            const barProses = document.getElementById('kpiPdsaBarProses');
            const barAcc = document.getElementById('kpiPdsaBarAcc');
            if (barReview) barReview.style.width = `${pTotal > 0 ? ((pReview / pTotal) * 100).toFixed(1) : 0}%`;
            if (barProses) barProses.style.width = `${pTotal > 0 ? ((pProses / pTotal) * 100).toFixed(1) : 0}%`;
            if (barAcc) barAcc.style.width = `${pTotal > 0 ? ((pAcc / pTotal) * 100).toFixed(1) : 0}%`;

            setText('kpiPdsaCountReview', `${pReview} Review`);
            setText('kpiPdsaCountProses', `${pProses} Proses`);
            setText('kpiPdsaCountAcc', `${pAcc} ACC`);

            const pdsaCard = document.getElementById('kpiPdsaCard');
            if (pdsaCard) {
                const baseUrl = pdsaCard.dataset.baseUrl || '/pdsa';
                const buildPdsaUrl = (statusPdsa) => {
                    const q = new URLSearchParams({ tahun: currentTahunFilter() });
                    if (unitId) q.append('unit_id', unitId);
                    if (statusPdsa) q.append('status_pdsa', statusPdsa);
                    return `${baseUrl}?${q.toString()}`;
                };
                pdsaCard.dataset.href = buildPdsaUrl('');
                const lRev = document.getElementById('kpiPdsaLinkReview');
                const lPro = document.getElementById('kpiPdsaLinkProses');
                const lAcc = document.getElementById('kpiPdsaLinkAcc');
                if (lRev) lRev.href = buildPdsaUrl('submitted');
                if (lPro) lPro.href = buildPdsaUrl('belum_selesai');
                if (lAcc) lAcc.href = buildPdsaUrl('approved');
            }

            // Sinkronkan judul & isi modal Sudah Isi / Belum Isi
            setText('modalSudahIsiTitle', `Daftar Indikator Sudah Terisi (${d.periodLabel || periodLabel})`);
            setText('modalBelumIsiTitle', `Daftar Indikator Belum Terisi (${d.periodLabel || periodLabel})`);

            const tbodySudah = document.getElementById('modalSudahIsiTbody');
            if (tbodySudah) {
                const list = d.unitsSudah || [];
                tbodySudah.innerHTML = list.length === 0
                    ? '<tr><td colspan="3" class="text-center text-muted py-4">Belum ada indikator yang terisi pada periode ini.</td></tr>'
                    : list.map(u => `
                        <tr>
                            <td class="fw-bold text-primary">${escHtml(u.nama_unit)}</td>
                            <td><ul class="mb-0 ps-3">${(u.list_sudah || []).map(ind => `<li>${escHtml(ind)}</li>`).join('')}</ul></td>
                            <td><div class="fw-normal text-primary">${(u.list_sudah || []).length} / ${u.total_indikator}</div></td>
                        </tr>
                    `).join('');
            }

            const tbodyBelum = document.getElementById('modalBelumIsiTbody');
            if (tbodyBelum) {
                const list = d.unitsBelum || [];
                tbodyBelum.innerHTML = list.length === 0
                    ? '<tr><td colspan="3" class="text-center text-muted py-4">Seluruh indikator sudah terisi pada periode ini.</td></tr>'
                    : list.map(u => `
                        <tr>
                            <td class="fw-bold text-danger">${escHtml(u.nama_unit)}</td>
                            <td><ul class="mb-0 ps-3">${(u.list_belum || []).map(ind => `<li>${escHtml(ind)}</li>`).join('')}</ul></td>
                            <td><div class="fw-normal text-danger">${(u.list_sudah || []).length} / ${u.total_indikator}</div></td>
                        </tr>
                    `).join('');
            }
        } catch (err) {
            console.error('KPI stats error:', err);
        } finally {
            kpiRow.style.opacity = '1';
        }
    }

    function updateHeaderTitle() {
        const titleEl = document.getElementById('multiChartTitle');
        const filterEl = document.getElementById('jenisFilter');

        if (titleEl && filterEl) {
            // Simply update text content since icon and badge are now siblings
            titleEl.textContent = `${filterEl.options[filterEl.selectedIndex].text} — Tahun ${currentTahunFilter()}`;
        }
    }

    // ─────────────────────────────────────────────────────────
    // FETCH & RENDER
    // ─────────────────────────────────────────────────────────
    async function loadAndRender(type, tahun, unitId = '') {
        const cacheKey = getCacheKey();
        if (dataCache[cacheKey]) {
            updateHeaderTitle();
            return buildGrid(type, dataCache[cacheKey]);
        }

        showLoader();

        try {
            // Use URLSearchParams for robust URL construction
            const params = new URLSearchParams();
            params.append('type', type);
            params.append('tahun', tahun);
            if (unitId) params.append('unit_id', unitId);

            const res = await fetch(`${CHART_URL}?${params.toString()}`);
            const json = await res.json();
            if (!res.ok) throw new Error(json.message ?? 'Server error');

            dataCache[cacheKey] = json;
            updateHeaderTitle();
            buildGrid(type, json);
        } catch (err) {
            console.error('Fetch error:', err);
            const grid = document.getElementById('chartGrid');
            if (grid) grid.innerHTML = `<div class="chart-grid-loader text-danger">Gagal memuat data: ${err.message}</div>`;
        }
    }

    function buildGrid(type, json) {
        destroyAll();
        initObserver(); // Initialize a new observer for this batch

        const grid = document.getElementById('chartGrid');
        if (!grid) return;
        grid.innerHTML = '';

        let indikators = json.indikators ?? [];

        // Apply Search Filter Client-side
        if (currentSearch) {
            indikators = indikators.filter(ind =>
                (ind.nama || '').toLowerCase().includes(currentSearch) ||
                (ind.unit || '').toLowerCase().includes(currentSearch) ||
                (ind.kategori || '').toLowerCase().includes(currentSearch)
            );
        }

        if (indikators.length === 0) {
            grid.classList.remove('is-single-chart');
            const emptyMsg = currentSearch
                ? 'Tidak ada indikator yang sesuai dengan pencarian.'
                : (config.emptyMessage || 'Tidak ada data indikator untuk jenis dan tahun ini.');
            grid.innerHTML = `<div class="chart-grid-loader col-12 flex-column gap-2 py-5 text-muted">
                <i class="bi bi-bar-chart-line fs-2 opacity-50"></i>
                <div class="fw-medium">${emptyMsg}</div>
            </div>`;
            return;
        }

        // --- UPDATE TOTAL INDICATOR BADGE ---
        const badgeEl = document.getElementById('totalIndikatorBadge');
        if (badgeEl) {
            badgeEl.textContent = `Total: ${indikators.length} Indikator`;
        }
        // ------------------------------------

        if (currentChartType === 'table') {
            grid.classList.remove('is-single-chart');
            renderCapaianTable(grid, type, indikators);
            return;
        }

        // Jika hanya 1 kartu grafik, otomatis melebar penuh (100% / full-width)
        grid.classList.toggle('is-single-chart', indikators.length === 1);

        // Use requestAnimationFrame to chunk the grid building and avoid long tasks (TBT Optimization)
        let chunkIndex = 0;
        const chunkSize = 4;

        function renderNextChunk() {
            const end = Math.min(chunkIndex + chunkSize, indikators.length);
            for (let i = chunkIndex; i < end; i++) {
                const ind = indikators[i];
                ind.uniqueKey = ind.uniqueKey || `${ind.id}-${i}`;
                const card = createCard(ind);
                grid.appendChild(card);
                observer.observe(card);
            }
            chunkIndex = end;
            if (chunkIndex < indikators.length) {
                requestAnimationFrame(renderNextChunk);
            }
        }

        requestAnimationFrame(renderNextChunk);
    }

    function createCard(ind) {
        const wrapper = document.createElement('div');
        wrapper.className = 'chart-card';
        wrapper.id = `card-${ind.uniqueKey}`;

        // Store data for lazy loading
        wrapper.dataset.indicatorId = ind.id;
        wrapper.dataset.jsonData = JSON.stringify(ind);

        // Add click listener to open modal, but ignore clicks on the download dropdown
        wrapper.style.cursor = 'pointer';
        wrapper.onclick = function (e) {
            if (e.target.closest('.dropdown, .dropstart')) return; // Ignore dropdown clicks
            openDetailModal(ind.id);
        };

        let parts = [];
        if (ind.unit) parts.push(`<span class="me-2"><i class="bi bi-hospital me-1"></i>${escHtml(ind.unit)}</span>`);
        if (ind.kategori) parts.push(`<span><i class="bi bi-tags me-1"></i>${escHtml(ind.kategori)}</span>`);

        const subtitleHTML = parts.length > 0
            ? `<div class="chart-ind-subtitle d-flex align-items-center flex-wrap pt-1">${parts.join('')}</div>`
            : '';

        wrapper.innerHTML = `
            <div class="chart-card-header align-items-center">
                <div class="chart-ind-info">
                    <div class="chart-ind-title">${escHtml(ind.nama)}</div>
                    ${subtitleHTML}
                </div>
                <div class="d-flex align-items-center flex-shrink-0 ms-auto">
                    <div class="dropdown me-3">
                        <button class="btn btn-sm rounded d-flex align-items-center justify-content-center dropdown-toggle-custom btn-card-download" type="button" data-bs-toggle="dropdown" aria-expanded="false" data-bs-boundary="window" title="Unduh Grafik" aria-label="Unduh Grafik" style="width: 32px; height: 32px; padding: 0;">
                            <i class="bi bi-download"></i>
                        </button>
                        <ul class="dropdown-menu shadow-lg border-0 py-2 mt-1" style="font-size: 0.85rem; border-radius: 10px; min-width: 14rem;">
                            <li><h6 class="dropdown-header text-uppercase text-muted fw-bold pb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Pilihan Ekspor</h6></li>
                            <li><a class="dropdown-item py-2 px-3 fw-medium d-flex align-items-center mb-1" href="#" onclick="downloadSatuPDF(event, ${ind.id}, '${escJs(ind.nama)}', false)"><i class="bi bi-file-bar-graph fs-5 me-3 text-secondary"></i>Cetak Grafik Saja</a></li>
                            <li><a class="dropdown-item py-2 px-3 fw-medium d-flex align-items-center bg-light text-dark rounded mx-2" href="#" onclick="downloadSatuPDF(event, ${ind.id}, '${escJs(ind.nama)}', true)"><i class="bi bi-file-earmark-medical fs-5 me-3 text-danger"></i>Beserta PDSA</a></li>
                        </ul>
                    </div>

                    <div class="chart-legend d-none d-sm-flex flex-shrink-0">
                        <span class="legend-item me-2">
                            <span class="legend-dot pencapaian" style="background-color: ${getIndicatorColors(currentType).chartColor}"></span> <small>Pencapaian</small>
                        </span>
                        <span class="legend-item">
                            <span class="legend-dot standar"></span> <small>Standar: ${escHtml(formatTargetDisplay(ind))}</small>
                        </span>
                    </div>
                </div>
            </div>
            <div class="chart-card-body">
                <canvas id="canvas-${ind.uniqueKey}"></canvas>
            </div>`;
        return wrapper;
    }

    const quarterDividerPlugin = {
        id: 'quarterDivider',
        beforeDraw: (chart) => {
            const xAxis = chart.scales.x;
            const yAxis = chart.scales.y;
            if (!xAxis || !yAxis) return;

            const ctx = chart.ctx;
            ctx.save();
            ctx.strokeStyle = 'rgba(0, 0, 0, 0.15)'; // Subtle divider color
            ctx.lineWidth = 1;
            ctx.setLineDash([5, 5]);

            xAxis.ticks.forEach((tick, index) => {
                const label = tick.label || xAxis.getLabelForValue(tick.value);
                if (index < xAxis.ticks.length - 1) {
                    const nextTick = xAxis.ticks[index + 1];
                    const nextLabel = nextTick.label || xAxis.getLabelForValue(nextTick.value);
                    if ((label === 'Mar' && nextLabel === 'Apr') ||
                        (label === 'Jun' && nextLabel === 'Jul') ||
                        (label === 'Sep' && nextLabel === 'Okt')) {
                        const x1 = xAxis.getPixelForTick(index);
                        const x2 = xAxis.getPixelForTick(index + 1);
                        const x = (x1 + x2) / 2;

                        ctx.beginPath();
                        ctx.moveTo(x, yAxis.top);
                        ctx.lineTo(x, yAxis.bottom);
                        ctx.stroke();
                    }
                }
            });
            ctx.restore();
        }
    };

    function renderMiniChart(ind) {
        const ctx = document.getElementById(`canvas-${ind.uniqueKey}`);
        if (!ctx) return;

        const activeIndices = getActiveMonthIndices();
        const labels = activeIndices.map(i => MONTHS_ALL[i]);
        const allHasil = toArray(ind.hasil);
        const allTarget = toArray(ind.target);
        const hasil = activeIndices.map(i => allHasil[i] !== undefined ? allHasil[i] : null);
        const target = activeIndices.map(i => allTarget[i] !== undefined ? allTarget[i] : null);

        if (chartInstances[ind.uniqueKey]) chartInstances[ind.uniqueKey].destroy();

        const { chartColor, bgColor } = getIndicatorColors(currentType, currentChartType);
        const isAbsolut = isAbsolutItem(ind);

        chartInstances[ind.uniqueKey] = new Chart(ctx, {
            type: currentChartType,
            data: {
                labels,
                datasets: [
                    {
                        label: 'Pencapaian',
                        data: hasil,
                        borderColor: chartColor,
                        backgroundColor: bgColor,
                        borderWidth: 2.5,
                        tension: 0.35,
                        fill: currentChartType === 'line',
                        pointRadius: 4,
                        pointBackgroundColor: chartColor,
                        pointBorderColor: '#fff',
                        pointBorderWidth: 1.5,
                        order: 0
                    },
                    {
                        label: 'Standar',
                        data: target,
                        borderColor: '#2c7be5',
                        backgroundColor: currentChartType === 'bar' ? '#2c7be588' : 'transparent',
                        borderWidth: 2,
                        tension: 0.35,
                        pointRadius: 0,
                        borderDash: currentChartType === 'line' ? [6, 4] : [],
                        order: 1
                    }
                ]
            },
            options: {
                animation: false, // Disable animations for performance
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { bottom: 50 } },
                plugins: {
                    legend: { display: false },
                    pencapaianLabel: { enabled: true, isAbsolut },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: (ctx) => {
                                const val = ctx.parsed.y;
                                if (val === null || val === undefined) return ` ${ctx.dataset.label}: -`;
                                const formatted = (Number.isInteger(val) ? val : val.toFixed(2));
                                return ` ${ctx.dataset.label}: ${formatted}${isAbsolut ? '' : '%'}`;
                            }
                        }
                    }
                },
                scales: {
                    y: buildYScaleConfig(ind, hasil, {
                        fontSize: 9,
                        fontWeight: '500',
                        color: '#718af0',
                        padding: 8,
                        grid: { color: '#edf2f9', drawBorder: false }
                    }),
                    x: {
                        grid: { display: false },
                        ticks: {
                            font: { size: 10 },
                            color: '#748194',
                            padding: 5
                        }
                    }
                }
            },
            plugins: [pencapaianLabelPlugin, quarterDividerPlugin]
        });
    }

    function formatPctNumber(num, isAbsolut = false) {
        if (num === null || num === undefined || isNaN(num)) return 'N/A';
        const clean = formatCleanVal(num);
        return isAbsolut ? clean : `${clean}%`;
    }

    function formatTargetBracket(ind) {
        if (isAbsolutItem(ind)) {
            const lbl = formatTargetDisplay(ind);
            return lbl && lbl !== '-' ? `(${lbl})` : '';
        }
        const t = parseFloat(ind.target_value);
        if (isNaN(t)) return '';
        const tStr = Number.isInteger(t) ? `${t}%` : `${parseFloat(t.toFixed(2))}%`;
        if (ind.arah_target === 'lebih_kecil') return `(<= ${tStr})`;
        if (t === 100) return `(${tStr})`;
        return `(>= ${tStr})`;
    }

    function isTargetMet(val, ind) {
        if (val === null || val === undefined || isNaN(val)) return null;
        const t = parseFloat(ind.target_value);
        if (isNaN(t)) return true;
        if (ind.arah_target === 'lebih_kecil') return val <= t;
        return val >= t;
    }

    function getTablePeriodTitle(type, activeMonths) {
        const jenisLabels = {
            imn: 'INM',
            imprs: 'IMP-RS',
            unit: 'IMP-UNIT',
            kontrak_klinis: 'MUTU KONTRAK KLINIS',
            kontrak_manajemen: 'MUTU KONTRAK MANAJEMEN',
            mutu_unit: 'MUTU UNIT',
            spm: 'SPM'
        };
        const quarterLabels = {
            Tahun: 'TAHUN',
            S1: 'SEMESTER I',
            S2: 'SEMESTER II',
            Q1: 'TRIWULAN I',
            Q2: 'TRIWULAN II',
            Q3: 'TRIWULAN III',
            Q4: 'TRIWULAN IV'
        };
        const jenisText = jenisLabels[type] || type.toUpperCase();
        const tahun = currentTahunFilter();
        if (currentQuarter === 'custom') {
            const mNames = activeMonths.map(idx => MONTHS_ALL[idx].toUpperCase()).join(', ');
            return `CAPAIAN ${jenisText} (${mNames}) ${tahun}`;
        }
        const qText = quarterLabels[currentQuarter] || currentQuarter;
        return `CAPAIAN ${jenisText} ${qText} ${tahun}`;
    }

    function renderCapaianTable(grid, type, indikators) {
        const activeMonths = getActiveMonthIndices();
        const useShortMonth = activeMonths.length > 6;
        const showUnitSub = !currentUnitFilter() && type !== 'imn';
        const titleText = getTablePeriodTitle(type, activeMonths);

        const monthNames = activeMonths.map(idx => useShortMonth ? MONTHS_ALL[idx] : MONTHS_FULL[idx]);
        const monthHeadersHtml = monthNames.map(label => `<th>${escHtml(label)}</th>`).join('');

        const exportRows = [];
        let countTercapai = 0;
        let countTidakTercapai = 0;
        let countNa = 0;

        const rowsHtml = indikators.map((ind, idx) => {
            const hasilArr = toArray(ind.hasil);
            const zebraClass = (idx % 2 === 1) ? 'cell-even' : 'cell-odd';
            const isAbsolut = isAbsolutItem(ind);

            let validVals = [];
            const monthData = activeMonths.map(mIdx => {
                const raw = hasilArr[mIdx];
                const num = (raw !== null && raw !== undefined && raw !== '') ? parseFloat(raw) : null;
                if (num !== null && !isNaN(num)) validVals.push(num);
                return num;
            });

            const sumVals = validVals.reduce((acc, v) => acc + v, 0);
            const targetValNum = parseFloat(ind.target_value);
            const avgVal = validVals.length > 0
                ? ((isAbsolut && !isNaN(targetValNum) && Math.abs(targetValNum) < 0.00001)
                    ? sumVals
                    : (sumVals / validVals.length))
                : null;
            const avgMet = isTargetMet(avgVal, ind);
            const rowIsBad = (avgMet === false);

            if (avgVal === null) countNa++;
            else if (rowIsBad) countTidakTercapai++;
            else countTercapai++;

            const baseCellClass = rowIsBad ? 'cell-bad' : zebraClass;

            const exportCells = [];
            const monthCellsHtml = monthData.map(num => {
                if (num === null) {
                    exportCells.push({ text: 'N/A', cls: baseCellClass });
                    return `<td class="cell-val val-na">N/A</td>`;
                }
                const met = isTargetMet(num, ind);
                let pdfCellClass = baseCellClass;
                if (rowIsBad) {
                    pdfCellClass = (met === true) ? 'cell-good' : 'cell-bad';
                } else if (met === false) {
                    pdfCellClass = 'cell-bad';
                }
                const text = formatPctNumber(num, isAbsolut);
                exportCells.push({ text, cls: pdfCellClass });

                const webValClass = (met === false) ? 'val-not-met' : 'val-met';
                return `<td class="cell-val ${webValClass}">${text}</td>`;
            }).join('');

            const targetBracket = formatTargetBracket(ind);
            const targetPlain = targetBracket ? `Target ${targetBracket.replace(/[()]/g, '')}` : '';
            const metaParts = [];
            if (targetPlain) metaParts.push(escHtml(targetPlain));
            if (showUnitSub && ind.unit) metaParts.push(escHtml(ind.unit));
            const metaSubHtml = metaParts.length > 0
                ? `<span class="ind-meta-sub">${metaParts.join(' &bull; ')}</span>`
                : '';

            const avgText = formatPctNumber(avgVal, isAbsolut);
            const avgBadgeCls = avgVal === null ? 'is-na' : (rowIsBad ? 'is-not-met' : 'is-met');

            exportRows.push({
                no: idx + 1,
                nama: ind.nama || '-',
                target_bracket: targetBracket,
                unit: (showUnitSub && ind.unit) ? ind.unit : '',
                base_class: baseCellClass,
                cells: exportCells,
                avg_text: avgText
            });

            const rowStatusCls = avgVal === null ? '' : (rowIsBad ? 'row-not-met' : 'row-met');

            return `
                <tr class="${rowStatusCls}" onclick="openDetailModal(${Number(ind.id)})" title="Klik untuk melihat detail indikator">
                    <td class="text-center text-muted fw-semibold">${idx + 1}</td>
                    <td>
                        <div class="ind-title-main">${escHtml(ind.nama || '-')}</div>
                        ${metaSubHtml}
                    </td>
                    ${monthCellsHtml}
                    <td class="col-avg">
                        <span class="avg-badge ${avgBadgeCls}">${avgText}</span>
                    </td>
                </tr>
            `;
        }).join('');

        const unitSelect = document.getElementById('unitFilter');
        const unitLabel = (unitSelect && unitSelect.value)
            ? unitSelect.options[unitSelect.selectedIndex].text
            : '';

        currentTableExportPayload = {
            title: titleText,
            tahun: currentTahunFilter(),
            unit_name: unitLabel,
            months: monthNames,
            rows: exportRows
        };

        const wrapper = document.createElement('div');
        wrapper.className = 'capaian-table-wrapper';
        wrapper.innerHTML = `
            <div class="capaian-table-header">
                <h5 class="capaian-table-title">${escHtml(titleText)}</h5>
            </div>
            <div class="capaian-toolbar-row">
                <div class="capaian-summary-strip">
                    <div class="capaian-summary-item">
                        <span class="capaian-summary-label">Total</span>
                        <span class="capaian-summary-val">${indikators.length}</span>
                    </div>
                    <div class="capaian-summary-item">
                        <span class="capaian-summary-label">Tercapai</span>
                        <span class="capaian-summary-val" style="color: #15803d;">${countTercapai}</span>
                    </div>
                    <div class="capaian-summary-item">
                        <span class="capaian-summary-label">Tidak Tercapai</span>
                        <span class="capaian-summary-val" style="color: #dc2626;">${countTidakTercapai}</span>
                    </div>
                    <div class="capaian-summary-item">
                        <span class="capaian-summary-label">Belum Ada Data</span>
                        <span class="capaian-summary-val text-muted">${countNa}</span>
                    </div>
                </div>
                <div class="capaian-legend-inline">
                    <span><span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:#16a34a;margin-right:5px;"></span>Tercapai</span>
                    <span><span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:#dc2626;margin-right:5px;"></span>Tidak Tercapai</span>
                    <span class="text-muted">Klik baris untuk detail</span>
                </div>
            </div>
            <div class="capaian-table-box">
                <div class="table-responsive">
                    <table class="capaian-table">
                        <thead>
                            <tr class="hdr-main">
                                <th rowspan="2" style="width: 48px;">NO</th>
                                <th rowspan="2" class="text-start">INDIKATOR</th>
                                <th colspan="${activeMonths.length}">BULAN</th>
                                <th rowspan="2" style="width: 110px;">RATA-RATA</th>
                            </tr>
                            <tr class="hdr-months">
                                ${monthHeadersHtml}
                            </tr>
                        </thead>
                        <tbody>
                            ${rowsHtml}
                        </tbody>
                    </table>
                </div>
            </div>
        `;
        grid.appendChild(wrapper);
    }

    function rebuildAllCharts() {
        const cacheKey = getCacheKey();
        const json = dataCache[cacheKey];
        if (!json) return;

        if (currentChartType === 'table') {
            buildGrid(currentType, json);
            return;
        }

        (json.indikators ?? []).forEach(ind => {
            const card = document.getElementById(`card-${ind.uniqueKey}`);
            // Only rebuild if it was already lazily loaded
            if (card && card.classList.contains('loaded')) {
                renderMiniChart(ind);
            }
        });
    }

    function destroyAll() {
        Object.values(chartInstances).forEach(c => c.destroy());
        chartInstances = {};
        if (observer) observer.disconnect();
    }

    function showLoader() {
        const grid = document.getElementById('chartGrid');
        if (grid) {
            grid.innerHTML = `<div class="chart-grid-loader col-12">
                <div class="spinner-border spinner-border-sm text-primary me-2"></div>
                Memuat data indikator...
            </div>`;
        }
    }

    window.downloadSatuPDF = function (e, indId, nama, includePdsa) {
        if (e) { e.preventDefault(); e.stopPropagation(); }
        document.getElementById('inputIncludePdsa').value = includePdsa ? '1' : '0';
        submitPdfExport(null, nama, indId);
    };

    function notifyChart(type, message, title) {
        if (typeof window.simutuNotify === 'function') {
            window.simutuNotify(type, message, title);
        } else {
            console.error('[SIMUTU Chart]', title || type, message);
        }
    }

    window.downloadSemuaPDF = async function (e) {
        e.preventDefault();

        // Jika sedang di Mode Tabel: langsung export PDF Tabel Capaian
        if (currentChartType === 'table') {
            if (!currentTableExportPayload || !currentTableExportPayload.rows?.length) {
                notifyChart('warning', 'Data tabel masih kosong untuk diekspor.', 'Data Kosong');
                return;
            }
            const tableForm = document.getElementById('exportTablePdfForm');
            if (!tableForm) return;
            tableForm.querySelector('input[name="title"]').value = currentTableExportPayload.title;
            tableForm.querySelector('input[name="tahun"]').value = currentTableExportPayload.tahun;
            tableForm.querySelector('input[name="unit_name"]').value = currentTableExportPayload.unit_name;
            tableForm.querySelector('input[name="months"]').value = JSON.stringify(currentTableExportPayload.months);
            tableForm.querySelector('input[name="rows"]').value = JSON.stringify(currentTableExportPayload.rows);
            tableForm.submit();
            return;
        }

        const cacheKey = getCacheKey();
        const json = dataCache[cacheKey];
        if (!json || !json.indikators?.length) {
            notifyChart('warning', 'Tidak ada data grafik indikator untuk diekspor.', 'Data Kosong');
            return;
        }

        const indicators = json.indikators;
        const total = indicators.length;
        const batch = [];

        const overlay = document.getElementById('batchExportOverlay');
        const progress = document.getElementById('batchExportProgress');
        const form = document.getElementById('exportPdfForm');

        if (overlay) overlay.style.display = 'flex';

        try {
            // Re-use a single hidden canvas for all batch generation
            // Slightly reduced for batch to avoid massive payload/timeout, while still sharp for A4
            const tempCanvas = document.createElement('canvas');
            tempCanvas.width = 1000;
            tempCanvas.height = 500;
            tempCanvas.style.display = 'none';
            document.body.appendChild(tempCanvas);

            for (let i = 0; i < total; i++) {
                const ind = indicators[i];
                if (progress) progress.textContent = `Memproses indikator ${i + 1} / ${total}: ${ind.nama}`;

                const highResImage = await generateHighResImage(tempCanvas, ind, true);
                batch.push({
                    indicator_id: ind.id,
                    judul: ind.nama,
                    chart_image: highResImage
                });

                // Yield to main thread every item for better responsiveness in large batches
                await new Promise(r => requestAnimationFrame(r));
            }

            document.body.removeChild(tempCanvas);

            if (form) {
                const jenisText = document.getElementById('jenisFilter')?.options[document.getElementById('jenisFilter').selectedIndex].text || '';
                form.querySelector('input[name="is_batch"]').value = "1";
                form.querySelector('input[name="batch"]').value = JSON.stringify(batch);
                form.querySelector('input[name="tahun"]').value = currentTahunFilter();
                form.querySelector('input[name="judul"]').value = jenisText;
                const inputMonths = form.querySelector('input[name="selected_months"]');
                if (inputMonths) inputMonths.value = JSON.stringify(getActiveMonthIndices());
                form.submit();

                // Reset batch fields after short delay so subsequent single downloads work
                setTimeout(() => {
                    form.querySelector('input[name="is_batch"]').value = "";
                    form.querySelector('input[name="batch"]').value = "";
                }, 1000);
            }
        } catch (err) {
            console.error('Batch export error:', err);
            notifyChart('error', 'Gagal menyiapkan laporan batch PDF. Silakan coba lagi.', 'Gagal Ekspor PDF');
        } finally {
            if (overlay) overlay.style.display = 'none';
        }
    };

    async function generateHighResImage(canvas, ind, isBatch = false) {
        const activeIndices = getActiveMonthIndices();
        const labels = activeIndices.map(i => MONTHS_ALL[i]);
        const allHasil = toArray(ind.hasil);
        const allTarget = toArray(ind.target);
        const hasil = activeIndices.map(i => allHasil[i] !== undefined ? allHasil[i] : null);
        const target = activeIndices.map(i => allTarget[i] !== undefined ? allTarget[i] : null);

        // Reduced for better "non-zoomed" look on A4
        const fontSize = isBatch ? 14 : 16;
        const chartType = getEffectiveChartType();

        const tempChart = new Chart(canvas, {
            type: chartType,
            data: {
                labels,
                datasets: [
                    {
                        label: 'Pencapaian',
                        data: hasil,
                        borderColor: getIndicatorColors(currentType).chartColor,
                        backgroundColor: getIndicatorColors(currentType, chartType).bgColor,
                        borderWidth: 3,
                        tension: 0.35,
                        fill: chartType === 'line',
                        pointRadius: 5,
                        pointBackgroundColor: getIndicatorColors(currentType).chartColor,
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                    },
                    {
                        label: 'Standar',
                        data: target,
                        borderColor: '#2c7be5',
                        backgroundColor: chartType === 'bar' ? '#2c7be588' : 'transparent',
                        borderWidth: 2,
                        tension: 0.35,
                        pointRadius: 0,
                        borderDash: chartType === 'line' ? [8, 6] : [],
                    }
                ]
            },
            options: {
                animation: false,
                devicePixelRatio: 2,
                responsive: false, // Important for fixed canvas size
                layout: { padding: { bottom: 75, left: 15, right: 15 } },
                plugins: {
                    legend: { display: false },
                    pencapaianLabel: { enabled: true, isHighRes: true, isAbsolut: isAbsolutItem(ind) }
                },
                scales: {
                    y: buildYScaleConfig(ind, hasil, {
                        fontSize,
                        fontWeight: '700',
                        color: '#1a2b4b',
                        padding: isBatch ? 5 : 8,
                        grid: { color: '#edf2f9', lineWidth: 2 }
                    }),
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: fontSize, weight: '700' }, color: '#1a2b4b', padding: isBatch ? 5 : 8 }
                    }
                }
            },
            plugins: [pencapaianLabelPlugin, whiteBackgroundPlugin]
        });

        // Wait a tiny bit for render (50ms is usually enough for high-res once data is ready)
        await new Promise(r => setTimeout(r, 50));
        const img = canvas.toDataURL('image/jpeg', 0.7);
        tempChart.destroy();
        return img;
    }

    async function submitPdfExport(chart, judul, indicatorId) {
        const form = document.getElementById('exportPdfForm');
        if (!form) return;

        // --- High-Res Export Logic ---
        // Create hidden canvas for rendering high-quality image
        const tempCanvas = document.createElement('canvas');
        tempCanvas.width = 1200;  // Sharp enough for A4
        tempCanvas.height = 600;
        tempCanvas.style.display = 'none';
        document.body.appendChild(tempCanvas);

        // Get current indicator data from cache
        const cacheKey = getCacheKey();
        const json = dataCache[cacheKey];
        const ind = (json.indikators ?? []).find(i => i.id === indicatorId);

        if (!ind) {
            document.body.removeChild(tempCanvas);
            notifyChart('warning', 'Data indikator tidak ditemukan untuk diekspor.', 'Data Tidak Ditemukan');
            return;
        }

        const activeIndices = getActiveMonthIndices();
        const labels = activeIndices.map(i => MONTHS_ALL[i]);
        const allHasil = toArray(ind.hasil);
        const allTarget = toArray(ind.target);
        const hasil = activeIndices.map(i => allHasil[i] !== undefined ? allHasil[i] : null);
        const target = activeIndices.map(i => allTarget[i] !== undefined ? allTarget[i] : null);

        // Render to hidden canvas at high resolution
        const chartType = getEffectiveChartType();
        const tempChart = new Chart(tempCanvas, {
            type: chartType,
            data: {
                labels,
                datasets: [
                    {
                        label: 'Pencapaian',
                        data: hasil,
                        borderColor: '#e63757',
                        backgroundColor: chartType === 'bar' ? '#e63757cc' : '#e6375711',
                        borderWidth: 3,
                        tension: 0.35,
                        fill: chartType === 'line',
                        pointRadius: 5,
                        pointBackgroundColor: '#e63757',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                    },
                    {
                        label: 'Standar',
                        data: target,
                        borderColor: '#2c7be5',
                        backgroundColor: chartType === 'bar' ? '#2c7be588' : 'transparent',
                        borderWidth: 2,
                        tension: 0.35,
                        pointRadius: 0,
                        borderDash: chartType === 'line' ? [8, 6] : [],
                    }
                ]
            },
            options: {
                animation: false,
                devicePixelRatio: 2, // High DPI
                responsive: false, // Important for fixed canvas size
                layout: { padding: { bottom: 75, left: 15, right: 15 } },
                plugins: {
                    legend: { display: false },
                    pencapaianLabel: { enabled: true, isAbsolut: isAbsolutItem(ind) } // Ensure plugin runs
                },
                scales: {
                    y: buildYScaleConfig(ind, hasil, {
                        fontSize: 22,
                        fontWeight: '700',
                        color: '#1a2b4b',
                        padding: 15,
                        grid: { color: '#edf2f9', lineWidth: 2 }
                    }),
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 22, weight: '700' }, color: '#1a2b4b', padding: 10 }
                    }
                }
            },
            plugins: [pencapaianLabelPlugin, whiteBackgroundPlugin]
        });

        // Wait a tiny bit for render
        await new Promise(r => setTimeout(r, 100));

        const highResImage = tempCanvas.toDataURL('image/jpeg', 0.8);

        // Cleanup
        tempChart.destroy();
        document.body.removeChild(tempCanvas);

        form.querySelector('input[name="chart_image"]').value = highResImage;
        form.querySelector('input[name="judul"]').value = judul;
        form.querySelector('input[name="indicator_id"]').value = indicatorId;
        form.querySelector('input[name="tahun"]').value = currentTahunFilter();
        const inputMonths = form.querySelector('input[name="selected_months"]');
        if (inputMonths) inputMonths.value = JSON.stringify(activeIndices);
        form.submit();
    }

    // --- CHART MODAL LOGIC ---
    let mdChartInstance = null;
    let currentModalQuarter = 'Tahun';
    let cachedModalData = null;

    // Attach Event Listeners to Modal Quarter Buttons
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('#mdQuarterGroup .md-btn-quarter').forEach(btn => {
            btn.addEventListener('click', function () {
                currentModalQuarter = this.dataset.q;
                updateModalQuarterButtons();
                if (cachedModalData) renderModalContent();
            });
        });
    });

    function updateModalQuarterButtons() {
        document.querySelectorAll('#mdQuarterGroup .md-btn-quarter').forEach(btn => {
            if (btn.dataset.q === currentModalQuarter) {
                btn.classList.remove('btn-light', 'border');
                btn.classList.add('btn-primary', 'active');
            } else {
                btn.classList.remove('btn-primary', 'active');
                btn.classList.add('btn-light', 'border');
            }
        });
    }

    window.openDetailModal = async function (indId) {
        try {
            // Check if modal instance exists or create it
            const modalEl = document.getElementById('modalDetailChart');
            if (!modalEl) return;

            // Bootstrap might be loaded via import or globally
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();

            // Reset UI & scroll posisi modal ke atas
            const mdBody = modalEl.querySelector('.modal-body');
            if (mdBody) mdBody.scrollTop = 0;
            document.getElementById('mdLoader').classList.remove('d-none');
            document.getElementById('mdLoader').innerHTML = `
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <span class="ms-3 fw-semibold text-secondary">Sedang memuat rincian data...</span>
            `;
            document.getElementById('mdContent').classList.add('d-none');

            currentModalQuarter = currentQuarter; // Inherit dashboard context
            updateModalQuarterButtons();

            // Get Detail from API
            const tahun = currentTahunFilter();
            const res = await fetch(`/dashboard/indikator-detail/${indId}?tahun=${tahun}&type=${currentType}`);
            const data = await res.json();

            if (data.error) throw new Error(data.error);

            cachedModalData = data;
            renderModalContent();

        } catch (err) {
            console.error(err);
            document.getElementById('mdLoader').innerHTML = `<div class="alert alert-danger w-100 mx-4 border-0 border-start border-4 border-danger"><i class="bi bi-exclamation-triangle me-2"></i> Gagal memuat data: ${err.message}</div>`;
        }
    };

    function renderModalContent() {
        const data = cachedModalData;
        if (!data) return;

            const isAbsolut = isAbsolutItem(data.meta);

            // Populate Meta
            document.getElementById('mdIndikatorTitle').textContent = data.meta.nama_indikator;
            const mdTitleBody = document.getElementById('mdIndikatorTitleBody');
            if (mdTitleBody) mdTitleBody.textContent = data.meta.nama_indikator;
            document.getElementById('mdIndikatorUnit').innerHTML = `<i class="bi bi-hospital me-1"></i> ${data.meta.nama_unit ?? 'Seluruh Rumah Sakit'}`;
            document.getElementById('mdIndikatorKategori').innerHTML = `<i class="bi bi-tags me-1"></i> ${data.meta.kategori_indikator}`;
            document.getElementById('mdIndikatorStandar').innerHTML = `<i class="bi bi-bullseye me-1"></i> Standar: ${escHtml(formatTargetDisplay(data.meta))}`;
            
            // Slice Monthly Table and Chart Data based on currentModalQuarter
            let activeIndices = [];
            if (currentModalQuarter === 'custom') {
                activeIndices = getActiveMonthIndices();
            } else if (PRESET_MONTHS[currentModalQuarter]) {
                activeIndices = PRESET_MONTHS[currentModalQuarter];
            } else {
                activeIndices = [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];
            }

            const activeMonths = activeIndices.map(i => MONTHS_ALL[i]);
            const allMonthly = toArray(data.monthly);
            const activeMonthlyData = activeIndices.map(i => allMonthly[i] || { numerator: 0, denominator: 0, pencapaian: null });
            const allHasil = toArray(data.hasil);
            const activeHasilData = activeIndices.map(i => allHasil[i] !== undefined ? allHasil[i] : null);
            const activeTargetArray = arrayFill(0, activeIndices.length, parseFloat(data.meta.target_indikator));
            
            // Populate Monthly Table
            const tbodyBulanan = document.getElementById('mdTbodyBulanan');
            tbodyBulanan.innerHTML = '';
            
            let totalNum = 0;
            let totalDen = 0;
            let totalPencapaian = 0;
            let validMonths = 0;

            activeMonthlyData.forEach((m, idx) => {
                const target = parseFloat(data.meta.target_indikator);
                const hasPencapaian = (m.pencapaian !== null && m.pencapaian !== undefined);
                let achieved = false;
                if (hasPencapaian) {
                    if (data.meta.arah_target === 'lebih_kecil') {
                        achieved = parseFloat(m.pencapaian) <= target;
                    } else {
                        achieved = parseFloat(m.pencapaian) >= target;
                    }
                }
                const colorClass = !hasPencapaian ? 'text-secondary' : (achieved ? 'md-val-ok' : 'md-val-fail');

                const pencapaianVal = hasPencapaian
                    ? (Number(m.pencapaian).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + (isAbsolut ? '' : '%'))
                    : '-';
                const denCellText = isAbsolut ? '-' : m.denominator.toLocaleString('id-ID');

                tbodyBulanan.innerHTML += `
                    <tr>
                        <td class="fw-bold bg-light">${activeMonths[idx]}</td>
                        <td>${hasPencapaian ? m.numerator.toLocaleString('id-ID') : '-'}</td>
                        <td>${hasPencapaian ? denCellText : '-'}</td>
                        <td class="fw-bold ${colorClass}">${pencapaianVal}</td>
                    </tr>
                `;

                if (hasPencapaian) {
                    totalPencapaian += parseFloat(m.pencapaian);
                    totalNum += parseFloat(m.numerator);
                    totalDen += parseFloat(m.denominator);
                    validMonths++;
                }
            });

            // Add Summary Row for filter (Quarter/Semester/Custom)
            if (currentModalQuarter !== 'Tahun') {
                const target = parseFloat(data.meta.target_indikator);
                let avgPencapaian = null;
                if (validMonths > 0) {
                    if (isAbsolut) {
                        avgPencapaian = (Math.abs(target) < 0.00001) ? totalNum : (totalPencapaian / validMonths);
                    } else {
                        avgPencapaian = totalDen > 0 ? (totalNum / totalDen * 100) : 0;
                    }
                }
                let avgAchieved = false;
                if (avgPencapaian !== null) {
                    if (data.meta.arah_target === 'lebih_kecil') {
                        avgAchieved = avgPencapaian <= target;
                    } else {
                        avgAchieved = avgPencapaian >= target;
                    }
                }
                
                const avgColorClass = avgPencapaian === null ? 'text-secondary' : (avgAchieved ? 'md-val-ok' : 'md-val-fail');
                const avgLabel = avgPencapaian === null ? 'Belum Ada Data' : (avgAchieved ? 'Tercapai' : 'Tidak Tercapai');
                const avgPencapaianVal = avgPencapaian !== null
                    ? (Number(avgPencapaian).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + (isAbsolut ? '' : '%'))
                    : '-';
                
                let periodLabel = 'Kuartal';
                if (currentModalQuarter.startsWith('S')) periodLabel = 'Semester';
                else if (currentModalQuarter === 'custom') periodLabel = 'Periode Pilihan';

                tbodyBulanan.innerHTML += `
                    <tr class="table-secondary">
                        <td colspan="3" class="fw-bold text-center py-2">Rekap ${periodLabel} ${currentModalQuarter === 'custom' ? '' : currentModalQuarter} (${avgLabel}):</td>
                        <td class="fw-bold py-2 text-center border-start border-light ${avgColorClass}">${avgPencapaianVal}</td>
                    </tr>
                `;
            }

            // Populate PDSA Table & Dropdown Edit PDSA (hanya sesuai PDSA yang ada / sudah ditugaskan)
            const tbodyPdsa = document.getElementById('mdTbodyPdsa');
            tbodyPdsa.innerHTML = '';
            let hasPdsa = false;
            const existingPdsaList = [];
            
            let pdsaKeys = Object.keys(data.pdsa || {});
            if (currentModalQuarter !== 'Tahun') {
                if (currentModalQuarter === 'custom') {
                    const includedQuarters = new Set();
                    activeIndices.forEach(m => {
                        const qIndex = Math.floor(m / 3) + 1;
                        includedQuarters.add(`Q${qIndex}`);
                    });
                    pdsaKeys = pdsaKeys.filter(q => includedQuarters.has(q));
                } else if (currentModalQuarter.startsWith('Q')) {
                    pdsaKeys = pdsaKeys.filter(q => q === currentModalQuarter);
                } else if (currentModalQuarter === 'S1') {
                    pdsaKeys = pdsaKeys.filter(q => q === 'Q1' || q === 'Q2');
                } else if (currentModalQuarter === 'S2') {
                    pdsaKeys = pdsaKeys.filter(q => q === 'Q3' || q === 'Q4');
                }
            }

            pdsaKeys.forEach(qName => {
                const p = data.pdsa[qName];
                if (p && p.status !== 'Belum Ada') {
                    hasPdsa = true;
                    existingPdsaList.push({ quarter: qName, ...p });
                    const textOrDash = (val) => {
                        const s = (val ?? '').toString().trim();
                        return s !== '' ? escHtml(s) : '<span class="text-muted">-</span>';
                    };
                    tbodyPdsa.innerHTML += `
                        <tr>
                            <td class="fw-bold align-middle text-center">${qName}</td>
                            <td class="align-middle text-center"><span class="badge bg-${p.color}">${escHtml(p.status)}</span></td>
                            <td class="text-start align-top" style="font-size: 0.94rem; white-space: pre-wrap;">${textOrDash(p.plan)}</td>
                            <td class="text-start align-top" style="font-size: 0.94rem; white-space: pre-wrap;">${textOrDash(p.do)}</td>
                            <td class="text-start align-top" style="font-size: 0.94rem; white-space: pre-wrap;">${textOrDash(p.study)}</td>
                            <td class="text-start align-top" style="font-size: 0.94rem; white-space: pre-wrap;">${textOrDash(p.action)}</td>
                        </tr>
                    `;
                }
            });

            if (!hasPdsa) {
                const emptyMessage = currentModalQuarter !== 'Tahun' ? `Tidak ada penugasan PDSA untuk ${currentModalQuarter}.` : `Tidak ada penugasan PDSA untuk tahun ini.`;
                tbodyPdsa.innerHTML = `<tr><td colspan="6" class="text-center text-secondary py-4" style="font-size: 0.96rem;">${emptyMessage}</td></tr>`;
            }

            // Update tombol dropdown "Edit PDSA" di ujung kanan atas tabel Status PDSA
            const editPdsaWrap = document.getElementById('mdEditPdsaWrapper');
            const editPdsaBtn = document.getElementById('mdBtnEditPdsa');
            const editPdsaMenu = document.getElementById('mdEditPdsaMenu');
            if (editPdsaWrap && editPdsaBtn && editPdsaMenu) {
                if (!data.can_access_pdsa) {
                    editPdsaWrap.classList.add('d-none');
                } else {
                    editPdsaWrap.classList.remove('d-none');
                    const editableItems = existingPdsaList.filter(item => item.can_edit && item.edit_url);
                    if (existingPdsaList.length === 0) {
                        editPdsaBtn.disabled = true;
                        editPdsaBtn.classList.add('opacity-50');
                        editPdsaBtn.title = 'Belum ada penugasan PDSA pada periode ini';
                        editPdsaMenu.innerHTML = '<li><span class="dropdown-item-text text-muted small">Belum ada PDSA untuk periode ini.</span></li>';
                    } else if (editableItems.length === 0) {
                        editPdsaBtn.disabled = false;
                        editPdsaBtn.classList.remove('opacity-50');
                        editPdsaBtn.title = 'Lihat status PDSA yang tersedia';
                        editPdsaMenu.innerHTML = `<li class="dropdown-header fw-bold text-dark" style="font-size: 0.85rem;">Pilih PDSA (${existingPdsaList.length} tersedia)</li>`
                            + existingPdsaList.map(item => `
                                <li>
                                    <span class="dropdown-item disabled d-flex justify-content-between align-items-center gap-2">
                                        <span><strong>${escHtml(item.quarter)}</strong> <span class="badge bg-${item.color} ms-1">${escHtml(item.status)}</span></span>
                                        <small class="text-muted">Terkunci</small>
                                    </span>
                                </li>
                            `).join('');
                    } else {
                        editPdsaBtn.disabled = false;
                        editPdsaBtn.classList.remove('opacity-50');
                        editPdsaBtn.title = 'Pilih quarter PDSA yang ingin diisi atau diedit';
                        editPdsaMenu.innerHTML = `<li class="dropdown-header fw-bold text-dark" style="font-size: 0.85rem;">Pilih PDSA yang ingin diisi / diedit</li>`
                            + existingPdsaList.map(item => {
                                if (item.can_edit && item.edit_url) {
                                    return `
                                        <li>
                                            <a class="dropdown-item d-flex justify-content-between align-items-center gap-2" href="${item.edit_url}">
                                                <span><strong>${escHtml(item.quarter)}</strong> <span class="badge bg-${item.color} ms-1">${escHtml(item.status)}</span></span>
                                                <span class="text-primary fw-semibold" style="font-size: 0.85rem;">${escHtml(item.action_label || 'Edit PDSA')} &rarr;</span>
                                            </a>
                                        </li>
                                    `;
                                }
                                return `
                                    <li>
                                        <span class="dropdown-item disabled d-flex justify-content-between align-items-center gap-2">
                                            <span><strong>${escHtml(item.quarter)}</strong> <span class="badge bg-${item.color} ms-1">${escHtml(item.status)}</span></span>
                                            <small class="text-muted">Terkunci</small>
                                        </span>
                                    </li>
                                `;
                            }).join('');
                    }
                }
            }

        // Configure Chart
        const ctx = document.getElementById('mdChartCanvas');
        if (mdChartInstance) mdChartInstance.destroy();

        const modalChartType = getEffectiveChartType();
        const { chartColor, bgColor } = getIndicatorColors(currentType, modalChartType);

        // Update Legend Dot Color in Modal
        const mdLegendDot = document.querySelector('#modalDetailChart .legend-dot.pencapaian');
        if (mdLegendDot) {
            mdLegendDot.style.backgroundColor = chartColor;
        }

        mdChartInstance = new Chart(ctx, {
            type: modalChartType,
            data: {
                labels: activeMonths,
                datasets: [
                    {
                        label: 'Pencapaian',
                        data: activeHasilData,
                        borderColor: chartColor,
                        backgroundColor: bgColor,
                        borderWidth: 3,
                        tension: 0.35,
                        fill: modalChartType === 'line',
                        pointRadius: 5,
                        pointBackgroundColor: chartColor,
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        order: 0
                    },
                    {
                        label: 'Standar',
                        data: activeTargetArray,
                        borderColor: '#2c7be5',
                        backgroundColor: modalChartType === 'bar' ? '#2c7be588' : 'transparent',
                        borderWidth: 2,
                        tension: 0.35,
                        pointRadius: 0,
                        borderDash: modalChartType === 'line' ? [6, 4] : [],
                        order: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    pencapaianLabel: { enabled: true, isHighRes: false, isAbsolut },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: (ctx) => {
                                const val = ctx.parsed.y;
                                if (val === null || val === undefined) return ` ${ctx.dataset.label}: -`;
                                const formatted = (Number.isInteger(val) ? val : val.toFixed(2));
                                return ` ${ctx.dataset.label}: ${formatted}${isAbsolut ? '' : '%'}`;
                            }
                        }
                    }
                },
                layout: { padding: { bottom: 45 } },
                scales: {
                    y: buildYScaleConfig(data.meta, activeHasilData, {
                        fontSize: 12.5,
                        fontWeight: '600',
                        color: '#334155',
                        padding: 8,
                        grid: { borderDash: [4, 4] }
                    }),
                    x: {
                        grid: { display: false },
                        ticks: {
                            font: { size: 12.5, weight: '600' },
                            color: '#334155',
                            padding: 6
                        }
                    }
                }
            },
            plugins: [pencapaianLabelPlugin, quarterDividerPlugin]
        });

        // Show Content
        document.getElementById('mdLoader').classList.add('d-none');
        document.getElementById('mdContent').classList.remove('d-none');

    }

    function arrayFill(start, count, value) {
        return Array(count).fill(value);
    }

    function escHtml(str) {
        if (!str) return '';
        const d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }
    function escJs(str) {
        return str ? str.replace(/'/g, "\\'") : '';
    }

})();
