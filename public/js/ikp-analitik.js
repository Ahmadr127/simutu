(() => {
    'use strict';

    const cfg = window.IkpAnalitikConfig || {};
    const BULAN_SINGKAT = {
        1: 'Jan', 2: 'Feb', 3: 'Mar', 4: 'Apr',
        5: 'Mei', 6: 'Jun', 7: 'Jul', 8: 'Agt',
        9: 'Sep', 10: 'Okt', 11: 'Nov', 12: 'Des',
    };

    const charts = {
        jenis: null,
        pita: null,
        rt: null,
        lokasi: null,
        skp: null,
    };

    // Plugin inline Chart.js untuk menampilkan angka jumlah di atas/ujung setiap batang
    const barValueLabelPlugin = {
        id: 'ikpBarValueLabels',
        afterDatasetsDraw(chart) {
            const { ctx } = chart;
            const isHorizontal = chart.options.indexAxis === 'y';
            ctx.save();
            ctx.font = '700 11px Nunito, sans-serif';
            ctx.fillStyle = '#1e293b';

            chart.data.datasets.forEach((dataset, dsIdx) => {
                const meta = chart.getDatasetMeta(dsIdx);
                if (meta.hidden) return;
                meta.data.forEach((bar, idx) => {
                    const val = dataset.data[idx];
                    if (val === null || val === undefined) return;
                    if (isHorizontal) {
                        ctx.textAlign = 'left';
                        ctx.textBaseline = 'middle';
                        ctx.fillText(String(val), bar.x + 6, bar.y);
                    } else {
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'bottom';
                        ctx.fillText(String(val), bar.x, bar.y - 5);
                    }
                });
            });
            ctx.restore();
        },
    };

    function getMaxY(values) {
        const m = Math.max(0, ...values.map(v => Number(v || 0)));
        if (m <= 3) return 5;
        return Math.ceil(m * 1.22);
    }

    function destroyChart(key) {
        if (charts[key]) {
            charts[key].destroy();
            charts[key] = null;
        }
    }

    function renderVerticalBar(key, canvasId, labels, values, colors, tooltipTitles) {
        const canvas = document.getElementById(canvasId);
        if (!canvas || typeof Chart === 'undefined') return;
        destroyChart(key);

        charts[key] = new Chart(canvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    data: values,
                    backgroundColor: colors,
                    borderRadius: 6,
                    maxBarThickness: 44,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 22, right: 6, left: 4, bottom: 0 } },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            title: (items) => {
                                const idx = items[0].dataIndex;
                                return (tooltipTitles && tooltipTitles[idx]) || items[0].label;
                            },
                            label: (ctx) => ` ${ctx.raw} kasus`,
                        },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        suggestedMax: getMaxY(values),
                        border: { display: false },
                        ticks: { precision: 0, color: '#64748b', font: { size: 11 } },
                        grid: { color: '#f1f5f9' },
                    },
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: '#334155', font: { size: 11, weight: '600' } },
                    },
                },
            },
            plugins: [barValueLabelPlugin],
        });
    }

    function renderHorizontalBar(key, canvasId, labels, values, color, tooltipTitles) {
        const canvas = document.getElementById(canvasId);
        if (!canvas || typeof Chart === 'undefined') return;
        destroyChart(key);

        const wrap = canvas.parentElement;
        if (wrap) {
            const minH = Math.max(270, labels.length * 36 + 50);
            wrap.style.height = `${minH}px`;
        }

        charts[key] = new Chart(canvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    data: values,
                    backgroundColor: color,
                    borderRadius: 5,
                    maxBarThickness: 26,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 4, right: 32, left: 4, bottom: 4 } },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            title: (items) => {
                                const idx = items[0].dataIndex;
                                return (tooltipTitles && tooltipTitles[idx]) || items[0].label;
                            },
                            label: (ctx) => ` ${ctx.raw} kasus`,
                        },
                    },
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        suggestedMax: getMaxY(values),
                        border: { display: false },
                        ticks: { precision: 0, color: '#64748b', font: { size: 11 } },
                        grid: { color: '#f1f5f9' },
                    },
                    y: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: '#334155', font: { size: 11, weight: '600' } },
                    },
                },
            },
            plugins: [barValueLabelPlugin],
        });
    }

    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function renderRankBadge(rank) {
        if (rank === 1) {
            return '<span class="d-inline-flex align-items-center justify-content-center fw-bold" style="width:28px;height:28px;border-radius:8px;background:#fef3c7;color:#b45309;border:1px solid #fde68a;">#1</span>';
        }
        if (rank === 2) {
            return '<span class="d-inline-flex align-items-center justify-content-center fw-bold" style="width:28px;height:28px;border-radius:8px;background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;">#2</span>';
        }
        if (rank === 3) {
            return '<span class="d-inline-flex align-items-center justify-content-center fw-bold" style="width:28px;height:28px;border-radius:8px;background:#ffedd5;color:#c2410c;border:1px solid #fed7aa;">#3</span>';
        }
        return `<span class="text-muted fw-semibold">#${rank}</span>`;
    }

    function formatHours(val) {
        if (val === null || val === undefined || Number.isNaN(Number(val))) return '-';
        const num = Number(val);
        return `${num.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} jam`;
    }

    function renderChampionLeaderboard(data) {
        if (!data.champion_leaderboard || !document.getElementById('modalChampionLeaderboard')) {
            return;
        }
        const lb = data.champion_leaderboard;
        const byUnit = Array.isArray(lb.by_unit) ? lb.by_unit : [];
        const byUser = Array.isArray(lb.by_user) ? lb.by_user : [];

        const periodeEl = document.getElementById('champModalPeriode');
        if (periodeEl) periodeEl.textContent = data.periode_label || '-';

        const unitCountEl = document.getElementById('champUnitCount');
        if (unitCountEl) unitCountEl.textContent = byUnit.length;

        const userCountEl = document.getElementById('champUserCount');
        if (userCountEl) userCountEl.textContent = byUser.length;

        const unitBody = document.getElementById('champUnitBody');
        if (unitBody) {
            if (!byUnit.length) {
                unitBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Belum ada kandidat champion (&le; 1&times;24 jam) pada periode ini.</td></tr>';
            } else {
                unitBody.innerHTML = byUnit.map(row => `
                    <tr>
                        <td class="text-center">${renderRankBadge(row.rank)}</td>
                        <td class="fw-semibold text-dark">${escHtml(row.nama_unit)}</td>
                        <td class="text-center">
                            <span class="badge rounded-pill px-3 py-1" style="background:#ecfdf5;color:#059669;font-size:0.8rem;">
                                ${row.champion_count} laporan
                            </span>
                        </td>
                        <td class="text-center text-muted small">
                            <strong class="text-dark">${row.persen_champion}%</strong>
                            <span>(${row.champion_count}/${row.total_laporan})</span>
                        </td>
                        <td class="text-end fw-semibold text-dark">${formatHours(row.avg_hours)}</td>
                    </tr>
                `).join('');
            }
        }

        const userBody = document.getElementById('champUserBody');
        if (userBody) {
            if (!byUser.length) {
                userBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Belum ada pelapor kandidat champion (&le; 1&times;24 jam) pada periode ini.</td></tr>';
            } else {
                userBody.innerHTML = byUser.map(row => `
                    <tr>
                        <td class="text-center">${renderRankBadge(row.rank)}</td>
                        <td class="fw-semibold text-dark">${escHtml(row.nama_pelapor)}</td>
                        <td class="text-muted small">${escHtml(row.nama_unit)}</td>
                        <td class="text-center">
                            <span class="badge rounded-pill px-3 py-1" style="background:#ecfdf5;color:#059669;font-size:0.8rem;">
                                ${row.champion_count}/${row.total_laporan}
                            </span>
                        </td>
                        <td class="text-end fw-semibold text-dark">${formatHours(row.avg_hours)}</td>
                    </tr>
                `).join('');
            }
        }
    }

    function renderAll(data) {
        const summary = data.summary || {};
        const total = Number(summary.total || 0);
        const setText = (id, v) => {
            const el = document.getElementById(id);
            if (el) el.textContent = v;
        };

        setText('statTotalInsiden', total);
        setText('statPeriodeLabel', data.periode_label || '-');
        setText('statRtPersen', `${summary.persen_tepat_waktu ?? 0}%`);
        setText('statRtRatio', `${summary.tepat_waktu ?? 0}/${total} tepat waktu`);
        setText('statRtLt24', summary.lt_24h ?? 0);
        setText('statRisikoTinggi', summary.risiko_tinggi ?? 0);
        if (summary.risiko_tinggi_label) setText('statRisikoTinggiSub', summary.risiko_tinggi_label);
        if (summary.jenis_insiden_label) setText('chartJenisSubtitle', summary.jenis_insiden_label);

        renderChampionLeaderboard(data);

        const emptyEl = document.getElementById('ikpAnalitikEmpty');
        const chartsEl = document.getElementById('ikpAnalitikCharts');
        if (emptyEl) emptyEl.classList.toggle('d-none', total > 0);
        if (chartsEl) chartsEl.classList.toggle('d-none', total === 0);

        if (total === 0) {
            Object.keys(charts).forEach(destroyChart);
            return;
        }

        const c = data.charts || {};

        // 1. Jenis Insiden
        const jenis = c.jenis_insiden || [];
        const jenisPalette = ['#dc2626', '#f97316', '#0ea5e9', '#eab308', '#64748b', '#7c3aed', '#0d9488'];
        renderVerticalBar(
            'jenis',
            'chartIkpJenis',
            jenis.map(i => i.label),
            jenis.map(i => i.jumlah),
            jenis.map((_, idx) => jenisPalette[idx % jenisPalette.length]),
            jenis.map(i => i.nama)
        );

        // 2. Pita Risiko
        const pita = c.pita_risiko || [];
        renderVerticalBar(
            'pita',
            'chartIkpPita',
            pita.map(i => i.label),
            pita.map(i => i.jumlah),
            pita.map(i => i.color),
            pita.map(i => `Grade ${i.label}`)
        );

        // 3. Respon Time
        const rt = c.respon_time || [];
        renderVerticalBar(
            'rt',
            'chartIkpResponTime',
            rt.map(i => i.label),
            rt.map(i => i.jumlah),
            rt.map(i => i.color),
            rt.map(i => `Respon Time ${i.label}`)
        );

        // 4. Lokasi / Unit Terkait (Horizontal Bar Chart)
        const lokasi = c.lokasi_unit || [];
        renderHorizontalBar(
            'lokasi',
            'chartIkpLokasi',
            lokasi.map(i => i.label),
            lokasi.map(i => i.jumlah),
            '#007774',
            lokasi.map(i => i.label)
        );

        // 5. SKP (Sasaran Keselamatan Pasien)
        const skp = c.skp || [];
        renderVerticalBar(
            'skp',
            'chartIkpSkp',
            skp.map(i => i.kode === 'NON_SKP' ? 'Non-SKP' : i.label),
            skp.map(i => i.jumlah),
            '#25396f',
            skp.map(i => i.nama)
        );
    }

    document.addEventListener('DOMContentLoaded', () => {
        const tahunSel = document.getElementById('analitikTahun');
        const unitTerkaitSel = document.getElementById('analitikUnitTerkait');
        const unitPelaporSel = document.getElementById('analitikUnitPelapor');
        const presetBtns = document.querySelectorAll('.js-analitik-preset');
        const monthCbs = document.querySelectorAll('.js-analitik-month-cb');
        const customBtn = document.getElementById('analitikCustomBulanBtn');
        const customLabel = document.getElementById('analitikCustomLabel');
        const btnSelectAll = document.getElementById('btnAnalitikSelectAll');
        const btnResetMonths = document.getElementById('btnAnalitikResetMonths');
        const btnResetAll = document.getElementById('btnAnalitikResetAll');
        const btnEmptyReset = document.getElementById('btnAnalitikEmptyReset');
        const contentWrap = document.getElementById('ikpAnalitikContent');

        function getSelectedMonths() {
            const arr = Array.from(monthCbs)
                .filter(cb => cb.checked)
                .map(cb => Number(cb.value))
                .sort((a, b) => a - b);
            return arr.length === 12 ? [] : arr;
        }

        function syncPresetButtons(months) {
            const key = months.join(',');
            const presetMap = {
                '': 'all',
                '1,2,3': 'q1',
                '4,5,6': 'q2',
                '7,8,9': 'q3',
                '10,11,12': 'q4',
            };
            const matched = presetMap[key] || 'custom';

            presetBtns.forEach(btn => {
                const isActive = btn.getAttribute('data-preset') === matched;
                btn.classList.toggle('is-active', isActive);
            });

            if (customBtn && customLabel) {
                const isCustom = matched === 'custom';
                customBtn.classList.toggle('is-active', isCustom);
                if (isCustom) {
                    customLabel.textContent = months.length <= 3
                        ? months.map(m => BULAN_SINGKAT[m]).join(', ')
                        : `${months.length} Bulan`;
                } else {
                    customLabel.textContent = 'Custom Bulan';
                }
            }
        }

        async function fetchAndRender() {
            if (!cfg.dataUrl) return;
            const months = getSelectedMonths();
            syncPresetButtons(months);

            const params = new URLSearchParams();
            if (tahunSel && tahunSel.value) params.set('tahun', tahunSel.value);
            if (months.length > 0) params.set('bulan', months.join(','));
            if (unitTerkaitSel && unitTerkaitSel.value) params.set('unit_terkait', unitTerkaitSel.value);
            if (unitPelaporSel && unitPelaporSel.value) params.set('unit_id', unitPelaporSel.value);

            if (contentWrap) contentWrap.style.opacity = '0.55';
            try {
                const res = await fetch(`${cfg.dataUrl}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) throw new Error('Gagal memuat data analisis IKP');
                const json = await res.json();
                renderAll(json);
            } catch (err) {
                console.error(err);
            } finally {
                if (contentWrap) contentWrap.style.opacity = '1';
            }
        }

        presetBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const raw = btn.getAttribute('data-months') || '';
                const picked = raw ? raw.split(',').map(Number) : [];
                monthCbs.forEach(cb => { cb.checked = picked.includes(Number(cb.value)); });
                fetchAndRender();
            });
        });

        monthCbs.forEach(cb => cb.addEventListener('change', fetchAndRender));
        if (tahunSel) tahunSel.addEventListener('change', fetchAndRender);
        if (unitTerkaitSel) unitTerkaitSel.addEventListener('change', fetchAndRender);
        if (unitPelaporSel) unitPelaporSel.addEventListener('change', fetchAndRender);

        if (btnSelectAll) {
            btnSelectAll.addEventListener('click', () => {
                monthCbs.forEach(cb => { cb.checked = true; });
                fetchAndRender();
            });
        }
        if (btnResetMonths) {
            btnResetMonths.addEventListener('click', () => {
                monthCbs.forEach(cb => { cb.checked = false; });
                fetchAndRender();
            });
        }

        function resetAllFilters() {
            if (tahunSel) tahunSel.value = cfg.defaultYear ? String(cfg.defaultYear) : '';
            if (unitTerkaitSel) unitTerkaitSel.value = '';
            if (unitPelaporSel) unitPelaporSel.value = '';
            monthCbs.forEach(cb => { cb.checked = false; });
            fetchAndRender();
        }
        if (btnResetAll) btnResetAll.addEventListener('click', resetAllFilters);
        if (btnEmptyReset) btnEmptyReset.addEventListener('click', resetAllFilters);

        // Render awal dari payload server
        syncPresetButtons(getSelectedMonths());
        if (cfg.initialData) {
            renderAll(cfg.initialData);
        }
    });
})();
