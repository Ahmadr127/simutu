@extends('layouts.app')

@section('title', 'Dashboard STARKES')
@section('subtitle', 'Ringkasan capaian Standar Akreditasi 16 Bab Kemenkes, grafik progres per Bab, dan daftar temuan tindak lanjut')

@push('css')
    @include('menu.Starkes.partials._styles')
@endpush

@section('content')
@php
    $periodeId = $selectedPeriode ? (int) $selectedPeriode->id : null;
@endphp

{{-- Header Toolbar: Periode & Export PDF --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <form method="GET" action="{{ route('starkes.dashboard') }}" class="d-flex align-items-center gap-2">
            @if ($filterBabId)
                <input type="hidden" name="filter_bab_id" value="{{ $filterBabId }}">
            @endif
            @if ($filterStatusTl)
                <input type="hidden" name="filter_status_tl" value="{{ $filterStatusTl }}">
            @endif
            <label for="starkesPeriodeSelect" class="small fw-semibold text-muted mb-0">Periode:</label>
            <select id="starkesPeriodeSelect" name="periode_id" class="form-select form-select-sm" style="min-width: 195px;" onchange="this.form.submit()">
                @foreach ($periodes as $p)
                    @php $pAktif = strtolower(trim((string) $p->status)) === 'aktif'; @endphp
                    <option value="{{ $p->id }}" {{ $periodeId === (int) $p->id ? 'selected' : '' }}>
                        {{ $p->nama_periode }} ({{ $pAktif ? 'Aktif' : 'Non-Aktif' }})
                    </option>
                @endforeach
            </select>
        </form>

        @if ($selectedPeriode)
            @if ($isPeriodeNonAktif)
                <span class="badge bg-danger text-white px-2 py-2" style="font-size: 0.74rem;">Non-Aktif (Arsip)</span>
            @else
                <span class="badge text-white px-2 py-2" style="background:#007774; font-size: 0.74rem;">Periode Aktif</span>
            @endif
        @endif

        @if (!$canWrite)
            <span class="badge bg-light text-secondary border px-2 py-2" style="font-size: 0.76rem;">
                <i class="bi bi-eye me-1"></i> Mode Baca Saja
            </span>
        @endif
    </div>

    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('starkes.export.pdf', array_filter(['periode_id' => $periodeId, 'filter_bab_id' => $filterBabId, 'filter_status_tl' => $filterStatusTl])) }}"
           target="_blank"
           class="btn btn-sm btn-danger fw-semibold">
            <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
        </a>
    </div>
</div>

{{-- Banner Penguncian Periode Non-Aktif --}}
@if ($lockBannerMessage)
    <div class="alert {{ $isPeriodeLocked ? 'alert-warning' : 'alert-info' }} d-flex align-items-center gap-2 py-2 px-3 mb-3 border-0 shadow-sm">
        <i class="bi {{ $isPeriodeLocked ? 'bi-lock-fill' : 'bi-info-circle-fill' }} fs-6"></i>
        <div class="small fw-semibold">{{ $lockBannerMessage }}</div>
    </div>
@endif

{{-- Kartu KPI Atas --}}
<div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-3">
    <div class="col">
        <div class="st-kpi-card">
            <div class="st-kpi-label">Total EP Aktif</div>
            <div class="st-kpi-value mt-1">{{ $kpi['total_ep_aktif'] }}</div>
            <div class="small text-muted mt-1" style="font-size: 0.75rem;">
                {{ $kpi['total_ep_tdd'] }} TDD dikecualikan
            </div>
        </div>
    </div>
    <div class="col">
        <div class="st-kpi-card">
            <div class="st-kpi-label">Progres Audit</div>
            <div class="st-kpi-value mt-1" style="color: #007774;">
                {{ number_format($kpi['progres_persen'], 1, ',', '.') }}%
            </div>
            <div class="small text-muted mt-1" style="font-size: 0.75rem;">
                {{ $kpi['total_ep_terisi'] }} / {{ $kpi['total_ep_aktif'] }} EP terisi
            </div>
        </div>
    </div>
    <div class="col">
        <div class="st-kpi-card">
            <div class="st-kpi-label">Capaian Total RS</div>
            <div class="st-kpi-value mt-1" style="color: {{ $kpi['status']['color'] === '#94a3b8' ? '#475569' : $kpi['status']['color'] }};">
                {{ $kpi['capaian_persen'] !== null ? number_format($kpi['capaian_persen'], 2, ',', '.') . '%' : '—' }}
            </div>
            <div class="mt-1">
                <span class="st-badge-status"
                      style="background: {{ $kpi['status']['bg'] }}; color: {{ $kpi['status']['text'] }}; border: 1px solid {{ $kpi['status']['border'] }};">
                    {{ $kpi['status']['label'] }}
                </span>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="st-kpi-card">
            <div class="st-kpi-label">Jumlah Temuan (&lt; 10)</div>
            <div class="st-kpi-value mt-1 {{ $kpi['temuan_total'] > 0 ? 'text-danger' : 'text-dark' }}">
                {{ $kpi['temuan_total'] }}
            </div>
            <div class="small text-muted mt-1" id="kpiTemuanOpen" style="font-size: 0.75rem;">
                {{ $kpi['temuan_open'] }} masih open
            </div>
        </div>
    </div>
    <div class="col">
        <div class="st-kpi-card">
            <div class="st-kpi-label">Progres TL Temuan</div>
            <div class="st-kpi-value mt-1" id="kpiTlProgres" style="color: #25396f;">
                {{ $kpi['temuan_selesai'] }} / {{ $kpi['temuan_total'] }}
            </div>
            <div class="small text-muted mt-1" id="kpiTlSub" style="font-size: 0.75rem;">
                {{ number_format($kpi['tl_persen'], 1, ',', '.') }}% selesai
            </div>
        </div>
    </div>
</div>

{{-- Grafik Batang Horizontal Capaian 16 Bab --}}
<div class="st-panel p-3 p-md-4 mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-0 text-dark">Grafik Capaian Standar Akreditasi per 16 Bab</h6>
            <div class="small text-muted">
                Periode {{ $selectedPeriode?->nama_periode ?? '-' }} &middot; Ambang Rapor:
                <span class="fw-semibold" style="color: {{ $aturan['warna_hijau'] ?? '#059669' }};">&ge; {{ number_format($aturan['batas_hijau'], 0) }}% ({{ $aturan['label_hijau'] }})</span>,
                <span class="fw-semibold" style="color: {{ $aturan['warna_kuning'] ?? '#d97706' }};">&ge; {{ number_format($aturan['batas_kuning'], 0) }}% ({{ $aturan['label_kuning'] }})</span>,
                <span class="fw-semibold" style="color: {{ $aturan['warna_merah'] ?? '#dc2626' }};">&lt; {{ number_format($aturan['batas_kuning'], 0) }}% ({{ $aturan['label_merah'] }})</span>
            </div>
        </div>
    </div>
    <div style="height: {{ max(320, count($babRecap) * 28 + 40) }}px; position: relative;">
        <canvas id="starkesBabChart"></canvas>
    </div>
</div>

{{-- Tabel Rekap 16 Bab --}}
<div class="st-panel p-3 p-md-4 mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-0 text-dark">Rekapitulasi Capaian 16 Bab STARKES</h6>
            <div class="small text-muted">Klik baris Bab atau batang grafik untuk langsung membuka checklist Capaian Standar pada Bab terkait.</div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle st-table mb-0">
            <thead>
                <tr>
                    <th>Kelompok</th>
                    <th>Bab</th>
                    <th class="text-center">EP Aktif</th>
                    <th class="text-center">Terisi</th>
                    <th class="text-center">Progres</th>
                    <th class="text-center">Skor</th>
                    <th class="text-center">Capaian</th>
                    <th>Status Warna</th>
                    <th class="text-center">Temuan Open</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($babRecap as $b)
                    @php
                        $babCapaianUrl = route('starkes.capaian', array_filter(['periode_id' => $periodeId, 'bab_id' => $b['id']]));
                    @endphp
                    <tr class="js-starkes-bab-row" data-href="{{ $babCapaianUrl }}" style="cursor: pointer;" title="Buka Capaian Standar {{ $b['kode'] }}">
                        <td>
                            <span class="px-2 py-1 rounded fw-bold"
                                  style="font-size: 0.7rem; background: {{ $b['kelompok_style']['bg'] }}; color: {{ $b['kelompok_style']['text'] }}; border: 1px solid {{ $b['kelompok_style']['border'] }};">
                                {{ $b['kelompok'] }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ $babCapaianUrl }}" class="text-decoration-none d-block">
                                <div class="fw-bold text-dark">{{ $b['kode'] }}</div>
                                <div class="small text-muted" style="font-size: 0.78rem;">{{ $b['nama'] }}</div>
                            </a>
                        </td>
                        <td class="text-center fw-semibold">{{ $b['ep_aktif'] }}</td>
                        <td class="text-center">{{ $b['ep_terisi'] }}</td>
                        <td class="text-center" style="min-width: 110px;">
                            <div class="small fw-semibold">{{ number_format($b['progres_persen'], 1, ',', '.') }}%</div>
                            <div class="progress mt-1" style="height: 5px; background: #e2e8f0;">
                                <div class="progress-bar" style="width: {{ min(100, $b['progres_persen']) }}%; background: #007774;"></div>
                            </div>
                        </td>
                        <td class="text-center text-muted" style="font-variant-numeric: tabular-nums;">
                            {{ $b['skor_didapat'] }}/{{ $b['skor_maksimal'] }}
                        </td>
                        <td class="text-center fw-bold" style="color: {{ $b['status']['color'] === '#94a3b8' ? '#475569' : $b['status']['color'] }}; font-variant-numeric: tabular-nums;">
                            {{ $b['capaian_persen'] !== null ? number_format($b['capaian_persen'], 2, ',', '.') . '%' : '—' }}
                        </td>
                        <td>
                            <span class="st-badge-status"
                                  style="background: {{ $b['status']['bg'] }}; color: {{ $b['status']['text'] }}; border: 1px solid {{ $b['status']['border'] }};">
                                {{ $b['status']['label'] }}
                            </span>
                        </td>
                        <td class="text-center">
                            @if ($b['temuan_open'] > 0)
                                <span class="badge bg-danger rounded-pill">{{ $b['temuan_open'] }}</span>
                            @else
                                <span class="text-muted">0</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('starkes.capaian', array_filter(['periode_id' => $periodeId, 'bab_id' => $b['id']])) }}"
                               class="btn btn-sm {{ $canEditPenilaian ? 'btn-outline-success' : 'btn-outline-secondary' }} fw-semibold py-1 px-2"
                               style="font-size: 0.76rem; white-space: nowrap;">
                                {{ $canEditPenilaian ? 'Nilai Bab Ini' : 'Lihat Bab' }} <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">Belum ada Bab STARKES aktif.</td>
                    </tr>
                @endforelse
            </tbody>
            @if (!empty($babRecap))
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="2">TOTAL RUMAH SAKIT ({{ $kpi['total_bab'] }} BAB)</td>
                        <td class="text-center">{{ $kpi['total_ep_aktif'] }}</td>
                        <td class="text-center">{{ $kpi['total_ep_terisi'] }}</td>
                        <td class="text-center">{{ number_format($kpi['progres_persen'], 1, ',', '.') }}%</td>
                        <td class="text-center">{{ $kpi['skor_didapat'] }}/{{ $kpi['skor_maksimal'] }}</td>
                        <td class="text-center" style="color: {{ $kpi['status']['color'] === '#94a3b8' ? '#475569' : $kpi['status']['color'] }};">
                            {{ $kpi['capaian_persen'] !== null ? number_format($kpi['capaian_persen'], 2, ',', '.') . '%' : '—' }}
                        </td>
                        <td>
                            <span class="st-badge-status"
                                  style="background: {{ $kpi['status']['bg'] }}; color: {{ $kpi['status']['text'] }}; border: 1px solid {{ $kpi['status']['border'] }};">
                                {{ $kpi['status']['label'] }}
                            </span>
                        </td>
                        <td class="text-center">{{ $kpi['temuan_open'] }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

{{-- Tabel Daftar Temuan / PR (skor < 10) --}}
<div class="st-panel p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-0 text-dark">Daftar Temuan &amp; Tindak Lanjut (Skor &lt; 10)</h6>
            <div class="small text-muted">Menampilkan seluruh Elemen Penilaian dengan skor 5 atau 0 yang memerlukan perbaikan.</div>
        </div>
        <form method="GET" action="{{ route('starkes.dashboard') }}" class="d-flex flex-wrap align-items-center gap-2">
            @if ($periodeId)
                <input type="hidden" name="periode_id" value="{{ $periodeId }}">
            @endif
            <select name="filter_bab_id" class="form-select form-select-sm" style="width: auto; min-width: 150px;" onchange="this.form.submit()">
                <option value="">Semua Bab</option>
                @foreach ($babRecap as $b)
                    <option value="{{ $b['id'] }}" {{ (int) $filterBabId === (int) $b['id'] ? 'selected' : '' }}>
                        {{ $b['kode'] }} ({{ $b['temuan_total'] }})
                    </option>
                @endforeach
            </select>
            <select name="filter_status_tl" class="form-select form-select-sm" style="width: auto; min-width: 150px;" onchange="this.form.submit()">
                <option value="">Semua Status TL</option>
                <option value="belum" {{ $filterStatusTl === 'belum' ? 'selected' : '' }}>Belum</option>
                <option value="proses" {{ $filterStatusTl === 'proses' ? 'selected' : '' }}>Proses</option>
                <option value="selesai" {{ $filterStatusTl === 'selesai' ? 'selected' : '' }}>Selesai</option>
            </select>
            @if ($filterBabId || $filterStatusTl)
                <a href="{{ route('starkes.dashboard', array_filter(['periode_id' => $periodeId])) }}"
                   class="btn btn-sm btn-reset-soft">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-top st-table mb-0">
            <thead>
                <tr>
                    <th>Bab</th>
                    <th style="min-width: 150px;">Standar / EP</th>
                    <th class="text-center">Skor</th>
                    <th style="min-width: 200px;">Temuan / Catatan Auditor</th>
                    <th style="min-width: 200px;">Rekomendasi / RTL</th>
                    <th>PIC</th>
                    <th>Target Selesai</th>
                    <th style="min-width: 155px;">Status TL</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($temuanList as $tm)
                    @php
                        $tlStatus = $tm->status_tl ?: 'belum';
                        $tlBadge = match ($tlStatus) {
                            'selesai' => ['bg' => '#ecfdf5', 'text' => '#047857', 'border' => '#a7f3d0', 'label' => 'Selesai'],
                            'proses'  => ['bg' => '#fefce8', 'text' => '#a16207', 'border' => '#fde047', 'label' => 'Proses'],
                            default   => ['bg' => '#fef2f2', 'text' => '#b91c1c', 'border' => '#fecaca', 'label' => 'Belum'],
                        };
                    @endphp
                    <tr>
                        <td class="fw-bold text-dark">{{ $tm->bab_kode }}</td>
                        <td>
                            <a href="{{ route('starkes.capaian', array_filter(['periode_id' => $periodeId, 'bab_id' => $tm->bab_id, 'q' => $tm->kode_ep])) }}"
                               class="fw-bold text-decoration-none" style="color: #007774;">
                                {{ $tm->kode_ep }}
                            </a>
                            <div class="small text-muted mt-1" style="font-size: 0.76rem;">
                                {{ \Illuminate\Support\Str::limit($tm->elemen_penilaian, 110) }}
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="badge {{ (string) $tm->skor === '0' ? 'bg-danger' : 'bg-warning text-dark' }} px-2 py-1">
                                {{ $tm->skor }}
                            </span>
                        </td>
                        <td style="white-space: pre-line;">{{ $tm->temuan ?: '—' }}</td>
                        <td style="white-space: pre-line;">{{ $tm->rekomendasi_rtl ?: '—' }}</td>
                        <td>{{ $tm->pic ?: '—' }}</td>
                        <td style="white-space: nowrap;">
                            {{ $tm->target_selesai ? $tm->target_selesai->format('d/m/Y') : '—' }}
                        </td>
                        <td>
                            @if ($canUpdateTl)
                                <select class="form-select form-select-sm js-status-tl-select"
                                        data-url="{{ route('starkes.penilaian.status-tl', $tm->id) }}">
                                    <option value="belum" {{ $tlStatus === 'belum' ? 'selected' : '' }}>Belum</option>
                                    <option value="proses" {{ $tlStatus === 'proses' ? 'selected' : '' }}>Proses</option>
                                    <option value="selesai" {{ $tlStatus === 'selesai' ? 'selected' : '' }}>Selesai</option>
                                </select>
                                <span class="js-tl-feedback"></span>
                            @else
                                <span class="st-badge-status"
                                      style="background: {{ $tlBadge['bg'] }}; color: {{ $tlBadge['text'] }}; border: 1px solid {{ $tlBadge['border'] }};">
                                    {{ $tlBadge['label'] }}
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            Tidak ada temuan (skor &lt; 10) pada filter saat ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('js')
<script src="{{ asset('js/chart.umd.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('starkesBabChart');
    const babData = @json($babRecap);
    const capaianBaseUrl = @json(route('starkes.capaian'));
    const activePeriodeId = @json($periodeId);

    function buildBabCapaianUrl(babId) {
        const params = new URLSearchParams();
        if (activePeriodeId) params.set('periode_id', String(activePeriodeId));
        params.set('bab_id', String(babId));
        return `${capaianBaseUrl}?${params.toString()}`;
    }

    document.querySelectorAll('.js-starkes-bab-row').forEach(function (row) {
        row.addEventListener('click', function (e) {
            if (e.target.closest('a, button, select, input')) return;
            const href = this.dataset.href;
            if (href) window.location.href = href;
        });
    });

    if (canvas && window.Chart && Array.isArray(babData) && babData.length > 0) {
        const labels = babData.map(b => `${b.kode} — ${b.nama}`);
        const values = babData.map(b => b.capaian_persen !== null ? Number(b.capaian_persen) : 0);
        const colors = babData.map(b => b.capaian_persen !== null ? (b.status?.color || '#007774') : '#cbd5e1');

        const chartInstance = new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Capaian (%)',
                    data: values,
                    backgroundColor: colors,
                    borderRadius: 5,
                    barThickness: 18,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                onHover: function (event, elements) {
                    const target = event?.native?.target;
                    if (!target) return;
                    const yScale = chartInstance.scales?.y;
                    const overRow = elements.length > 0 || (yScale && event.y >= yScale.top && event.y <= yScale.bottom);
                    target.style.cursor = overRow ? 'pointer' : 'default';
                },
                onClick: function (event, elements) {
                    let idx = elements.length > 0 ? elements[0].index : null;
                    if (idx === null && chartInstance.scales?.y) {
                        const yScale = chartInstance.scales.y;
                        if (event.y >= yScale.top && event.y <= yScale.bottom) {
                            const valIdx = yScale.getValueForPixel(event.y);
                            if (Number.isInteger(valIdx) && valIdx >= 0 && valIdx < babData.length) {
                                idx = valIdx;
                            }
                        }
                    }
                    if (idx !== null && babData[idx]) {
                        window.location.href = buildBabCapaianUrl(babData[idx].id);
                    }
                },
                scales: {
                    x: {
                        min: 0,
                        max: 100,
                        ticks: {
                            callback: v => v + '%',
                            font: { size: 11 }
                        },
                        grid: { color: '#f1f5f9' }
                    },
                    y: {
                        ticks: {
                            font: { size: 11, weight: '600' },
                            color: '#334155'
                        },
                        grid: { display: false }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                const b = babData[ctx.dataIndex];
                                if (!b) return '';
                                if (b.capaian_persen === null) {
                                    return ` Belum Diaudit (0/${b.ep_aktif} EP)`;
                                }
                                return ` Capaian: ${Number(b.capaian_persen).toFixed(2)}% (${b.skor_didapat}/${b.skor_maksimal}) · ${b.status?.label || ''}`;
                            }
                        }
                    }
                }
            }
        });
    }

    // Update cepat Status TL dari Halaman Dashboard STARKES
    const csrfToken = @json(csrf_token());
    document.querySelectorAll('.js-status-tl-select').forEach(function (sel) {
        sel.addEventListener('change', async function () {
            const url = this.dataset.url;
            const rowStatus = this.closest('td')?.querySelector('.js-tl-feedback');
            this.disabled = true;
            if (rowStatus) {
                rowStatus.textContent = 'Menyimpan...';
                rowStatus.className = 'js-tl-feedback small text-muted d-block mt-1';
            }
            try {
                const res = await fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ status_tl: this.value })
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    throw new Error(data.message || 'Gagal memperbarui status TL.');
                }
                if (rowStatus) {
                    rowStatus.textContent = 'Tersimpan';
                    rowStatus.className = 'js-tl-feedback small text-success d-block mt-1';
                }
                if (data.kpi) {
                    const tlEl = document.getElementById('kpiTlProgres');
                    const tlSubEl = document.getElementById('kpiTlSub');
                    const tmOpenEl = document.getElementById('kpiTemuanOpen');
                    if (tlEl) tlEl.textContent = `${data.kpi.temuan_selesai} / ${data.kpi.temuan_total}`;
                    if (tlSubEl) tlSubEl.textContent = `${Number(data.kpi.tl_persen || 0).toFixed(1).replace('.', ',')}% selesai`;
                    if (tmOpenEl) tmOpenEl.textContent = `${data.kpi.temuan_open} masih open`;
                }
            } catch (err) {
                if (rowStatus) {
                    rowStatus.textContent = err.message || 'Gagal menyimpan';
                    rowStatus.className = 'js-tl-feedback small text-danger d-block mt-1';
                }
            } finally {
                this.disabled = false;
            }
        });
    });
});
</script>
@endpush
