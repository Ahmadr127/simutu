(() => {
    'use strict';

    const cfg = window.BudayaConfig || {};
    const YEAR_COLORS = ['#94a3b8', '#64748b', '#cbd5e1', '#52b2b0', '#007774'];

    let currentData = cfg.initialData || { years: [], averages: [], dimensi: [] };
    let currentPreset = cfg.activePreset || '3y';
    let selectedDimId = cfg.focusDimensiId || null;
    let mainChart = null;
    let subChart = null;

    const fmtId = (v) => (v === null || v === undefined)
        ? '-'
        : Number(v).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const fmtShort = (v) => (v === null || v === undefined)
        ? '-'
        : String(Number(v)).replace('.', ',');

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));

    function paletteForYears(count) {
        if (count <= 1) return ['#007774'];
        if (count === 2) return ['#94a3b8', '#007774'];
        if (count === 3) return ['#cbd5e1', '#52b2b0', '#007774'];
        if (count === 4) return ['#cbd5e1', '#94a3b8', '#52b2b0', '#007774'];
        const out = [];
        for (let i = 0; i < count; i++) {
            out.push(YEAR_COLORS[i % YEAR_COLORS.length]);
        }
        out[count - 1] = '#007774';
        return out;
    }

    const barLabelPlugin = {
        id: 'bkBarLabels',
        afterDatasetsDraw(chart) {
            const { ctx } = chart;
            const isHoriz = chart.options.indexAxis === 'y';
            ctx.save();
            ctx.font = '600 10px Nunito, sans-serif';
            ctx.fillStyle = '#1e293b';

            chart.data.datasets.forEach((ds, dsIdx) => {
                const meta = chart.getDatasetMeta(dsIdx);
                if (meta.hidden) return;
                meta.data.forEach((bar, i) => {
                    const v = ds.data[i];
                    if (v === null || v === undefined) return;
                    if (isHoriz) {
                        ctx.textAlign = 'left';
                        ctx.textBaseline = 'middle';
                        ctx.fillText(`${fmtShort(v)}%`, bar.x + 5, bar.y);
                    } else {
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'bottom';
                        ctx.fillText(fmtShort(v), bar.x, bar.y - 4);
                    }
                });
            });
            ctx.restore();
        }
    };

    function renderAverages(data) {
        const container = document.getElementById('bkAverageCards');
        if (!container) return;
        const avgs = data.averages || [];
        const colClass = avgs.length <= 2 ? 'col-6' : (avgs.length === 3 ? 'col-md-4' : 'col-6 col-lg');

        container.innerHTML = avgs.map((row, idx) => {
            const isLast = idx === avgs.length - 1;
            const color = isLast ? '#007774' : '#334155';
            const deltaHtml = row.delta !== null && row.delta !== undefined
                ? `<span class="small fw-bold ms-1" style="color:${row.delta >= 0 ? '#16a34a' : '#dc2626'};">${row.delta >= 0 ? '+' : ''}${fmtShort(row.delta)}%</span>`
                : '';
            const respHtml = row.jumlah_responden
                ? `${Number(row.jumlah_responden).toLocaleString('id-ID')} responden`
                : (row.bulan_pelaksanaan || 'Survei tahunan');

            const versiBadge = row.versi_kuesioner
                ? `<span class="badge bg-light text-secondary border ms-1" style="font-size:0.68rem;">${esc(row.versi_kuesioner)}</span>`
                : '';

            return `
                <div class="${colClass}">
                    <div class="bk-avg-card">
                        <div class="small fw-bold text-uppercase text-muted d-flex align-items-center justify-content-between" style="font-size:0.74rem;">
                            <span>Rata-rata Tahun ${row.tahun}</span>
                            ${versiBadge}
                        </div>
                        <div class="d-flex align-items-baseline mt-1">
                            <span class="fw-bold" style="font-size:1.55rem; color:${color}; line-height:1.15;">${fmtId(row.rata_rata)}%</span>
                            ${deltaHtml}
                        </div>
                        <div class="small text-muted mt-1" style="font-size:0.76rem;">${esc(respHtml)}</div>
                    </div>
                </div>`;
        }).join('');
    }

    function renderMainChart(data) {
        const canvas = document.getElementById('bkMainChart');
        const legendEl = document.getElementById('bkChartLegend');
        if (!canvas || typeof Chart === 'undefined') return;

        if (mainChart) {
            mainChart.destroy();
            mainChart = null;
        }

        const years = data.years || [];
        const dims = data.dimensi || [];
        const colors = paletteForYears(years.length);

        if (legendEl) {
            legendEl.innerHTML = years.map((yr, i) =>
                `<span class="d-inline-flex align-items-center gap-1"><span style="width:10px;height:10px;border-radius:3px;background:${colors[i]};display:inline-block;"></span>${yr}</span>`
            ).join('');
        }

        const datasets = years.map((yr, i) => ({
            label: String(yr),
            data: dims.map(d => (d.scores && d.scores[yr] !== undefined ? d.scores[yr] : null)),
            backgroundColor: colors[i],
            borderRadius: 4,
            barPercentage: 0.82,
            categoryPercentage: 0.72,
            maxBarThickness: 28,
        }));

        mainChart = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: dims.map(d => d.nama_singkat),
                datasets,
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 20, right: 6, left: 4, bottom: 0 } },
                onClick: (_evt, elems) => {
                    if (elems && elems.length > 0) {
                        const d = dims[elems[0].index];
                        if (d) {
                            selectedDimId = d.id;
                            renderDrilldown(currentData);
                            const card = document.getElementById('bkDrilldownCard');
                            if (card) card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        }
                    }
                },
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            title: (items) => dims[items[0].dataIndex]?.nama || items[0].label,
                            label: (ctx) => ` ${ctx.dataset.label}: ${fmtId(ctx.raw)}%`,
                            footer: () => 'Klik untuk melihat drill-down sub-indikator',
                        },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        border: { display: false },
                        ticks: { stepSize: 20, color: '#64748b', callback: v => `${v}%` },
                        grid: { color: '#f1f5f9' },
                    },
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: '#1e293b', font: { size: 12, weight: '600' } },
                    },
                },
            },
            plugins: years.length <= 4 ? [barLabelPlugin] : [],
        });
    }

    function renderDrilldown(data) {
        const dims = data.dimensi || [];
        const years = data.years || [];
        const tabsEl = document.getElementById('bkDimensiTabs');
        const descEl = document.getElementById('bkDrilldownDesc');
        const headEl = document.getElementById('bkSubTableHead');
        const bodyEl = document.getElementById('bkSubTableBody');

        if (dims.length === 0) return;

        let activeDim = dims.find(d => Number(d.id) === Number(selectedDimId)) || dims[0];
        selectedDimId = activeDim.id;

        if (tabsEl) {
            tabsEl.innerHTML = dims.map(d => {
                const isAct = Number(d.id) === Number(activeDim.id);
                const latestTxt = d.latest !== null && d.latest !== undefined ? ` (${fmtShort(d.latest)}%)` : '';
                return `<button type="button" class="bk-dim-tab ${isAct ? 'is-active' : ''}" data-dim-id="${d.id}">${esc(d.nama)}${latestTxt}</button>`;
            }).join('');

            tabsEl.querySelectorAll('.bk-dim-tab').forEach(btn => {
                btn.addEventListener('click', () => {
                    selectedDimId = Number(btn.getAttribute('data-dim-id'));
                    renderDrilldown(currentData);
                });
            });
        }

        if (descEl) {
            descEl.textContent = activeDim.deskripsi || `Rincian sub-indikator pada ${activeDim.nama}.`;
        }

        if (headEl) {
            headEl.innerHTML =
                `<th>Sub-Indikator</th>` +
                years.map(y => `<th class="text-center" style="width:95px;">${y}</th>`).join('') +
                `<th class="text-center" style="width:110px;">Status</th>`;
        }

        const subs = activeDim.subs || [];
        const versionByYear = {};
        (data.averages || []).forEach(a => {
            if (a.versi_kuesioner) versionByYear[a.tahun] = a.versi_kuesioner;
        });
        let hasAnyNa = false;

        if (bodyEl) {
            if (subs.length === 0) {
                bodyEl.innerHTML = `<tr><td colspan="${years.length + 2}" class="text-center text-muted py-4">Belum ada sub-indikator pada dimensi ini.</td></tr>`;
            } else {
                bodyEl.innerHTML = subs.map(s => {
                    const latest = s.latest;
                    const badgeCls = latest === null ? 'bg-light text-muted' : (latest < 60 ? 'bk-score-low' : (latest < 75 ? 'bk-score-mid' : 'bk-score-high'));
                    const statusLabel = latest === null ? 'N/A' : (latest < 60 ? 'Fokus Perbaikan' : (latest < 75 ? 'Cukup' : 'Baik'));

                    const yearCells = years.map((y, i) => {
                        const val = s.scores ? s.scores[y] : null;
                        const isLast = i === years.length - 1;
                        if (val === null || val === undefined) {
                            hasAnyNa = true;
                            const vNote = versionByYear[y] ? `Tidak tersedia pada versi kuesioner ${versionByYear[y]} (${y})` : `Data sub-indikator belum tersedia untuk tahun ${y}`;
                            return `<td class="text-center ${isLast ? 'fw-bold text-dark' : 'text-secondary'}"><span class="text-muted" title="${esc(vNote)}">N/A</span></td>`;
                        }
                        return `<td class="text-center ${isLast ? 'fw-bold text-dark' : 'text-secondary'}">${fmtId(val)}%</td>`;
                    }).join('');

                    return `
                        <tr>
                            <td>
                                <div class="fw-semibold text-dark small">${esc(s.nama)}</div>
                                <div class="text-muted" style="font-size:0.72rem;">${esc(s.kode)}</div>
                            </td>
                            ${yearCells}
                            <td class="text-center"><span class="bk-score-badge ${badgeCls}">${statusLabel}</span></td>
                        </tr>`;
                }).join('');
            }
        }

        const naNoteEl = document.getElementById('bkNaNote');
        if (naNoteEl) {
            if (hasAnyNa) {
                const verPairs = years
                    .filter(y => versionByYear[y])
                    .map(y => `${y}: ${versionByYear[y]}`);
                const verText = verPairs.length > 0 ? ` (${verPairs.join(', ')})` : '';
                naNoteEl.innerHTML = `<i class="bi bi-info-circle me-1"></i><strong>Keterangan N/A:</strong> Sub-indikator tidak tersedia pada versi kuesioner tahun terkait${esc(verText)}.`;
                naNoteEl.classList.remove('d-none');
            } else {
                naNoteEl.classList.add('d-none');
            }
        }

        // Sub-indikator horizontal bar chart (tahun terakhir terpilih)
        const subCanvas = document.getElementById('bkSubChart');
        if (subCanvas && typeof Chart !== 'undefined') {
            if (subChart) {
                subChart.destroy();
                subChart = null;
            }
            const latestYr = years.length > 0 ? years[years.length - 1] : '';
            const subLabels = subs.map(s => s.nama.length > 26 ? s.nama.slice(0, 26) + '...' : s.nama);
            const subVals = subs.map(s => s.latest);
            const subColors = subVals.map(v => v === null || v === undefined ? '#cbd5e1' : (v < 60 ? '#dc2626' : (v < 75 ? '#eab308' : '#007774')));

            subChart = new Chart(subCanvas, {
                type: 'bar',
                data: {
                    labels: subLabels,
                    datasets: [{
                        label: `Skor ${latestYr}`,
                        data: subVals,
                        backgroundColor: subColors,
                        borderRadius: 5,
                        maxBarThickness: 24,
                    }],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: { padding: { top: 4, right: 42, left: 4, bottom: 4 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            callbacks: {
                                title: (items) => subs[items[0].dataIndex]?.nama || items[0].label,
                                label: (ctx) => ` Tahun ${latestYr}: ${fmtId(ctx.raw)}%`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            max: 100,
                            border: { display: false },
                            ticks: { stepSize: 25, color: '#64748b', callback: v => `${v}%` },
                            grid: { color: '#f1f5f9' },
                        },
                        y: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { color: '#334155', font: { size: 11, weight: '600' } },
                        },
                    },
                },
                plugins: [barLabelPlugin],
            });
        }
    }

    function renderAll(data) {
        currentData = data;
        const hasData = Array.isArray(data.years) && data.years.length > 0;
        const emptyEl = document.getElementById('bkEmptyState');
        const mainEl = document.getElementById('bkMainSections');

        if (emptyEl) emptyEl.classList.toggle('d-none', hasData);
        if (mainEl) mainEl.classList.toggle('d-none', !hasData);

        if (!hasData) return;

        renderAverages(data);
        renderMainChart(data);
        renderDrilldown(data);
    }

    document.addEventListener('DOMContentLoaded', () => {
        const presetBtns = document.querySelectorAll('.js-bk-preset');
        const yearCbs = document.querySelectorAll('.js-bk-year-cb');
        const customBtn = document.getElementById('bkCustomYearBtn');
        const customLbl = document.getElementById('bkCustomYearLabel');
        const contentWrap = document.getElementById('bkContentWrap');
        const btnExportPdf = document.getElementById('btnBkExportPdf');

        function syncControls(preset, years) {
            currentPreset = preset;
            presetBtns.forEach(b => b.classList.toggle('is-active', b.getAttribute('data-preset') === preset));
            if (customBtn) customBtn.classList.toggle('is-active', preset === 'custom');
            if (customLbl) {
                customLbl.textContent = preset === 'custom' && years.length > 0
                    ? `${years.length} Tahun Dipilih`
                    : 'Pilih Tahun';
            }
            yearCbs.forEach(cb => {
                cb.checked = years.includes(Number(cb.value));
            });
        }

        async function fetchByFilter(preset, years) {
            if (!cfg.dataUrl) return;
            const params = new URLSearchParams();
            if (preset === 'custom') {
                if (years.length > 0) params.set('years', years.join(','));
            } else {
                params.set('preset', preset);
            }

            if (contentWrap) contentWrap.style.opacity = '0.55';
            try {
                const res = await fetch(`${cfg.dataUrl}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) throw new Error('Gagal memuat data Budaya Keselamatan');
                const json = await res.json();
                syncControls(preset, json.years || []);
                renderAll(json);
            } catch (err) {
                console.error(err);
            } finally {
                if (contentWrap) contentWrap.style.opacity = '1';
            }
        }

        presetBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const p = btn.getAttribute('data-preset') || '3y';
                fetchByFilter(p, []);
            });
        });

        yearCbs.forEach(cb => {
            cb.addEventListener('change', () => {
                const picked = Array.from(yearCbs).filter(c => c.checked).map(c => Number(c.value)).sort((a, b) => a - b);
                if (picked.length === 0) {
                    renderAll({ ...currentData, years: [], averages: [] });
                    syncControls('custom', []);
                    return;
                }
                fetchByFilter('custom', picked);
            });
        });

        if (btnExportPdf) {
            btnExportPdf.addEventListener('click', () => {
                const form = document.getElementById('bkExportPdfForm');
                if (!form) return;
                document.getElementById('bkPdfYears').value = (currentData.years || []).join(',');
                document.getElementById('bkPdfPreset').value = currentPreset;
                let chartDataUrl = '';
                if (mainChart && mainChart.canvas) {
                    const src = mainChart.canvas;
                    const tmp = document.createElement('canvas');
                    tmp.width = src.width;
                    tmp.height = src.height;
                    const ctx = tmp.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, tmp.width, tmp.height);
                    ctx.drawImage(src, 0, 0);
                    chartDataUrl = tmp.toDataURL('image/png', 1.0);
                }
                document.getElementById('bkPdfChartImage').value = chartDataUrl;
                form.submit();
            });
        }

        syncControls(currentPreset, currentData.years || []);
        renderAll(currentData);
    });
})();
