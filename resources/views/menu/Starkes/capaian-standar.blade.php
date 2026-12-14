@extends('layouts.app')

@section('title', 'Capaian Standar STARKES')
@section('subtitle', 'Penilaian checklist elemen penilaian (EP) per 16 Bab Kemenkes beserta pencatatan temuan dan rencana tindak lanjut')

@push('css')
    @include('menu.Starkes.partials._styles')
@endpush

@section('content')
@php
    $periodeId = $selectedPeriode ? (int) $selectedPeriode->id : null;
@endphp

{{-- Header Toolbar: Periode --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <form method="GET" action="{{ route('starkes.capaian') }}" class="d-flex align-items-center gap-2">
            @if ($selectedBabId)
                <input type="hidden" name="bab_id" value="{{ $selectedBabId }}">
            @endif
            @if ($statusFilter && $statusFilter !== 'semua')
                <input type="hidden" name="status" value="{{ $statusFilter }}">
            @endif
            @if ($search !== '')
                <input type="hidden" name="q" value="{{ $search }}">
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
</div>

{{-- Banner Penguncian Periode Non-Aktif --}}
@if ($lockBannerMessage)
    <div class="alert {{ $isPeriodeLocked ? 'alert-warning' : 'alert-info' }} d-flex align-items-center gap-2 py-2 px-3 mb-3 border-0 shadow-sm">
        <i class="bi {{ $isPeriodeLocked ? 'bi-lock-fill' : 'bi-info-circle-fill' }} fs-6"></i>
        <div class="small fw-semibold">{{ $lockBannerMessage }}</div>
    </div>
@endif

{{-- Pemilih 16 Bab dengan Progres Ringkas --}}
<div class="st-panel p-3 mb-3">
    <div class="small fw-bold text-uppercase text-muted mb-2" style="letter-spacing: 0.4px; font-size: 0.72rem;">
        Pilih Bab Standar Akreditasi ({{ count($babRecap) }} Bab)
    </div>
    <div class="d-flex flex-wrap gap-2">
        @foreach ($babRecap as $b)
            @php $isSel = (int) $selectedBabId === (int) $b['id']; @endphp
            <a href="{{ route('starkes.capaian', array_filter(['periode_id' => $periodeId, 'bab_id' => $b['id']])) }}"
               class="st-bab-pill {{ $isSel ? 'is-active' : '' }}"
               data-bab-id="{{ $b['id'] }}"
               title="{{ $b['nama'] }} ({{ $b['kelompok'] }})">
                <span class="st-pill-dot" style="background: {{ $b['status']['color'] }};"></span>
                <span>{{ $b['kode'] }}</span>
                <span class="st-pill-count">{{ $b['ep_terisi'] }}/{{ $b['ep_aktif'] }}</span>
            </a>
        @endforeach
    </div>
</div>

@if ($selectedBabRecap)
    {{-- Header Ringkasan Bab Terpilih (diperbarui real-time saat simpan AJAX) --}}
    <div class="st-panel p-3 p-md-4 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="px-2 py-1 rounded fw-bold"
                          style="font-size: 0.72rem; background: {{ $selectedBabRecap['kelompok_style']['bg'] }}; color: {{ $selectedBabRecap['kelompok_style']['text'] }}; border: 1px solid {{ $selectedBabRecap['kelompok_style']['border'] }};">
                        {{ $selectedBabRecap['kelompok'] }}
                    </span>
                    <h5 class="fw-bold mb-0 text-dark">
                        {{ $selectedBabRecap['kode'] }} — {{ $selectedBabRecap['nama'] }}
                    </h5>
                </div>
                <div class="small text-muted mt-1">
                    Skor: <strong id="babHeaderSkor" class="text-dark">{{ $selectedBabRecap['skor_didapat'] }}/{{ $selectedBabRecap['skor_maksimal'] }}</strong>
                    &middot; Progres: <strong id="babHeaderProgres" class="text-dark">{{ $selectedBabRecap['ep_terisi'] }}/{{ $selectedBabRecap['ep_aktif'] }} EP ({{ number_format($selectedBabRecap['progres_persen'], 1, ',', '.') }}%)</strong>
                    &middot; Temuan Open: <strong id="babHeaderTemuan" class="text-danger">{{ $selectedBabRecap['temuan_open'] }}</strong>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end">
                    <div class="small text-muted fw-semibold" style="font-size: 0.72rem;">CAPAIAN BAB</div>
                    <div class="fs-4 fw-bold lh-1" id="babHeaderCapaian"
                         style="font-variant-numeric: tabular-nums; color: {{ $selectedBabRecap['status']['key'] === 'belum' ? '#64748b' : $selectedBabRecap['status']['color'] }};">
                        {{ $selectedBabRecap['capaian_persen'] !== null ? number_format($selectedBabRecap['capaian_persen'], 2, ',', '.') . '%' : '—' }}
                    </div>
                </div>
                <span id="babHeaderBadge" class="st-badge-status"
                      style="background: {{ $selectedBabRecap['status']['bg'] }}; color: {{ $selectedBabRecap['status']['text'] }}; border: 1px solid {{ $selectedBabRecap['status']['border'] }};">
                    {{ $selectedBabRecap['status']['label'] }}
                </span>
            </div>
        </div>

        {{-- Toolbar Filter Status & Pencarian (Sejajar) --}}
        <hr class="my-3" style="border-color: #e2e8f0;">
        <form method="GET" action="{{ route('starkes.capaian') }}" class="st-filter-bar">
            @if ($periodeId)
                <input type="hidden" name="periode_id" value="{{ $periodeId }}">
            @endif
            <input type="hidden" name="bab_id" value="{{ $selectedBabId }}">

            <select name="status" class="form-select st-filter-select" onchange="this.form.submit()">
                <option value="semua" {{ $statusFilter === 'semua' ? 'selected' : '' }}>Semua Status Penilaian</option>
                <option value="belum" {{ $statusFilter === 'belum' ? 'selected' : '' }}>Belum Dinilai</option>
                <option value="terpenuhi" {{ $statusFilter === 'terpenuhi' ? 'selected' : '' }}>Terpenuhi (Skor 10)</option>
                <option value="temuan" {{ $statusFilter === 'temuan' ? 'selected' : '' }}>Temuan (Skor 5 / 0)</option>
                <option value="tdd" {{ $statusFilter === 'tdd' ? 'selected' : '' }}>Tidak Dapat Diterapkan (TDD)</option>
            </select>

            <div class="input-group st-filter-search">
                <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                <input type="text" name="q" value="{{ $search }}" class="form-control"
                       placeholder="Cari Standar / EP, uraian elemen penilaian, atau bukti regulasi...">
                <button type="submit" class="btn btn-success fw-semibold px-3" style="background: #007774; border-color: #007774;">Cari</button>
            </div>

            <div class="st-filter-right">
                @if ($statusFilter !== 'semua' || $search !== '')
                    <a href="{{ route('starkes.capaian', array_filter(['periode_id' => $periodeId, 'bab_id' => $selectedBabId])) }}"
                       class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center px-2" style="height: 32px; font-size: 0.8rem;">Reset Filter</a>
                @else
                    <span class="small text-muted text-nowrap">{{ $checklistEps->count() }} EP ditampilkan</span>
                @endif
            </div>
        </form>
    </div>

    {{-- Daftar Checklist EP Interaktif --}}
    @forelse ($checklistEps as $idx => $ep)
        @php
            $curSkor = $ep->skor !== null ? (string) $ep->skor : '';
            $isRegulasi = $ep->opsi_skor === '10-0';
            $isTemuan = in_array($curSkor, ['5', '0'], true);
            $cardClass = $curSkor === '10'
                ? 'is-terpenuhi'
                : ($isTemuan ? 'is-temuan' : ($curSkor === 'TDD' ? 'is-tdd' : ''));
        @endphp
        <div class="st-ep-card {{ $cardClass }}" data-ep-id="{{ $ep->ep_id }}" data-current-skor="{{ $curSkor }}">
            <div class="row g-3 align-items-start">
                <div class="col-12 col-lg-8">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="st-chip-kode" style="font-weight: 600;">#{{ $idx + 1 }}</span>
                        <span class="fw-bold text-dark" style="font-size: 0.94rem;">{{ $ep->kode_ep }}</span>
                        @if (filled($ep->kode_metode))
                            <span class="st-chip-kode">{{ $ep->kode_metode }}</span>
                        @endif
                        <span class="{{ $isRegulasi ? 'st-chip-opsi-10-0' : 'st-chip-opsi-10-5-0' }}">
                            Opsi Skor: {{ $ep->opsi_skor }}{{ $isRegulasi ? ' (Regulasi)' : '' }}
                        </span>
                    </div>

                    <div class="text-dark mb-2" style="font-size: 0.88rem; line-height: 1.48;">
                        {{ $ep->elemen_penilaian }}
                    </div>

                    @if ($ep->bukti_regulasi || $ep->metode_audit)
                        <div class="st-meta-box">
                            @if ($ep->bukti_regulasi)
                                <div><strong>Bukti / Regulasi:</strong> {{ $ep->bukti_regulasi }}</div>
                            @endif
                            @if ($ep->metode_audit)
                                <div class="{{ $ep->bukti_regulasi ? 'mt-1' : '' }}"><strong>Metode Audit:</strong> {{ $ep->metode_audit }}</div>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Tombol Skor --}}
                <div class="col-12 col-lg-4">
                    <div class="d-flex flex-column align-items-lg-end gap-2">
                        <div class="d-flex flex-wrap align-items-center gap-1">
                            @if ($canEditPenilaian)
                                <button type="button"
                                        class="st-score-btn js-score-btn {{ $curSkor === '10' ? 'active-10' : '' }}"
                                        data-score="10"
                                        title="Terpenuhi Lengkap (Skor 10)">10</button>

                                <button type="button"
                                        class="st-score-btn js-score-btn {{ $curSkor === '5' ? 'active-5' : '' }}"
                                        data-score="5"
                                        {{ $isRegulasi ? 'disabled' : '' }}
                                        title="{{ $isRegulasi ? 'EP Regulasi hanya berlaku skor 10, 0, atau TDD' : 'Terpenuhi Sebagian (Skor 5)' }}">5</button>

                                <button type="button"
                                        class="st-score-btn js-score-btn {{ $curSkor === '0' ? 'active-0' : '' }}"
                                        data-score="0"
                                        title="Tidak Terpenuhi (Skor 0)">0</button>

                                <button type="button"
                                        class="st-score-btn js-score-btn {{ $curSkor === 'TDD' ? 'active-TDD' : '' }}"
                                        data-score="TDD"
                                        title="Tidak Dapat Diterapkan (dikecualikan dari pembagi)">TDD</button>

                                <button type="button"
                                        class="st-reset-btn js-reset-score"
                                        title="Kosongkan penilaian EP ini">
                                    <i class="bi bi-x-lg"></i> Kosongkan
                                </button>
                            @else
                                @if ($curSkor !== '')
                                    @php
                                        $roBadge = match ($curSkor) {
                                            '10'    => 'bg-success text-white',
                                            '5'     => 'bg-warning text-dark',
                                            '0'     => 'bg-danger text-white',
                                            'TDD'   => 'bg-secondary text-white',
                                            default => 'bg-light text-dark',
                                        };
                                    @endphp
                                    <span class="badge {{ $roBadge }} px-3 py-2" style="font-size: 0.85rem;">Skor: {{ $curSkor }}</span>
                                @else
                                    <span class="st-chip-kode">Belum Dinilai</span>
                                @endif
                            @endif
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <span class="st-save-state js-save-state text-muted">
                                @if ($ep->dinilai_at)
                                    Dinilai {{ \Carbon\Carbon::parse($ep->dinilai_at)->format('d/m/Y H:i') }}{{ $ep->penilai_nama ? ' · ' . $ep->penilai_nama : '' }}
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Panel Temuan & RTL Otomatis saat skor 5 atau 0 --}}
            <div class="st-temuan-panel js-temuan-panel {{ $isTemuan ? '' : 'd-none' }}">
                <div class="small fw-bold text-danger mb-2">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Catatan Temuan &amp; Rencana Tindak Lanjut (Skor &lt; 10)
                </div>

                @if ($canEditPenilaian)
                    <div class="row g-2">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold mb-1">Temuan / Catatan Auditor</label>
                            <textarea class="form-control form-control-sm js-field-temuan" rows="2"
                                      placeholder="Uraikan temuan ketidaksesuaian yang ditemukan saat telusur...">{{ $ep->temuan }}</textarea>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold mb-1">Rekomendasi / RTL</label>
                            <textarea class="form-control form-control-sm js-field-rekomendasi" rows="2"
                                      placeholder="Tuliskan rencana tindak lanjut perbaikan...">{{ $ep->rekomendasi_rtl }}</textarea>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold mb-1">PIC</label>
                            <input type="text" class="form-control form-control-sm js-field-pic"
                                   value="{{ $ep->pic }}" placeholder="Nama PIC / Penanggung Jawab">
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label small fw-semibold mb-1">Target Selesai</label>
                            <input type="date" class="form-control form-control-sm js-field-target"
                                   value="{{ $ep->target_selesai }}">
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label small fw-semibold mb-1">Status TL</label>
                            <select class="form-select form-select-sm js-field-status-tl">
                                <option value="belum" {{ ($ep->status_tl ?: 'belum') === 'belum' ? 'selected' : '' }}>Belum</option>
                                <option value="proses" {{ $ep->status_tl === 'proses' ? 'selected' : '' }}>Proses</option>
                                <option value="selesai" {{ $ep->status_tl === 'selesai' ? 'selected' : '' }}>Selesai</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-2 d-flex align-items-end">
                            <button type="button" class="btn btn-sm btn-success w-100 fw-semibold js-save-notes-btn"
                                    style="background: #007774; border-color: #007774;">
                                <i class="bi bi-save me-1"></i> Simpan
                            </button>
                        </div>
                    </div>
                @else
                    <div class="row g-2 small">
                        <div class="col-12 col-md-6">
                            <div class="text-muted fw-semibold">Temuan / Catatan Auditor:</div>
                            <div style="white-space: pre-line;">{{ $ep->temuan ?: '—' }}</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="text-muted fw-semibold">Rekomendasi / RTL:</div>
                            <div style="white-space: pre-line;">{{ $ep->rekomendasi_rtl ?: '—' }}</div>
                        </div>
                        <div class="col-6 col-md-4"><strong>PIC:</strong> {{ $ep->pic ?: '—' }}</div>
                        <div class="col-6 col-md-4"><strong>Target:</strong> {{ $ep->target_selesai ? \Carbon\Carbon::parse($ep->target_selesai)->format('d/m/Y') : '—' }}</div>
                        <div class="col-12 col-md-4"><strong>Status TL:</strong> {{ ucfirst($ep->status_tl ?: 'belum') }}</div>
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="st-panel p-5 text-center text-muted">
            <i class="bi bi-clipboard2-x fs-2 d-block mb-2"></i>
            <div class="fw-semibold">Tidak ada Elemen Penilaian yang cocok dengan filter ini.</div>
            @if ($canWrite && $selectedBabRecap['ep_total'] === 0 && auth()->user()->hasPermission('starkes_master'))
                <div class="small mt-2">
                    Silakan impor instrumen STARKES atau tambahkan EP pada halaman
                    <a href="{{ route('starkes.master') }}" class="fw-semibold" style="color: #007774;">Master STARKES</a>.
                </div>
            @endif
        </div>
    @endforelse
@endif
@endsection

@if ($canEditPenilaian)
@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const saveUrl = @json(route('starkes.penilaian.save'));
    const csrfToken = @json(csrf_token());
    const periodeId = @json($periodeId);

    function updateHeaderStats(babSummary) {
        if (!babSummary) return;
        const progEl = document.getElementById('babHeaderProgres');
        const skorEl = document.getElementById('babHeaderSkor');
        const capEl = document.getElementById('babHeaderCapaian');
        const badgeEl = document.getElementById('babHeaderBadge');
        const tmEl = document.getElementById('babHeaderTemuan');
        const pillCount = document.querySelector(`.st-bab-pill[data-bab-id="${babSummary.id}"] .st-pill-count`);
        const pillDot = document.querySelector(`.st-bab-pill[data-bab-id="${babSummary.id}"] .st-pill-dot`);

        if (progEl) {
            progEl.textContent = `${babSummary.ep_terisi}/${babSummary.ep_aktif} EP (${Number(babSummary.progres_persen || 0).toFixed(1).replace('.', ',')}%)`;
        }
        if (skorEl) {
            skorEl.textContent = `${babSummary.skor_didapat}/${babSummary.skor_maksimal}`;
        }
        if (capEl) {
            capEl.textContent = babSummary.capaian_persen !== null
                ? Number(babSummary.capaian_persen).toFixed(2).replace('.', ',') + '%'
                : '—';
            capEl.style.color = (babSummary.status && babSummary.status.key !== 'belum')
                ? babSummary.status.color
                : '#64748b';
        }
        if (badgeEl && babSummary.status) {
            badgeEl.textContent = babSummary.status.label;
            badgeEl.style.background = babSummary.status.bg;
            badgeEl.style.color = babSummary.status.text;
            badgeEl.style.borderColor = babSummary.status.border;
        }
        if (tmEl) {
            tmEl.textContent = babSummary.temuan_open;
        }
        if (pillCount) {
            pillCount.textContent = `${babSummary.ep_terisi}/${babSummary.ep_aktif}`;
        }
        if (pillDot && babSummary.status) {
            pillDot.style.background = babSummary.status.color;
        }
    }

    function applyCardState(card, skor) {
        card.dataset.currentSkor = skor || '';
        card.classList.remove('is-terpenuhi', 'is-temuan', 'is-tdd');
        if (skor === '10') card.classList.add('is-terpenuhi');
        else if (skor === '5' || skor === '0') card.classList.add('is-temuan');
        else if (skor === 'TDD') card.classList.add('is-tdd');

        card.querySelectorAll('.js-score-btn').forEach(btn => {
            btn.classList.remove('active-10', 'active-5', 'active-0', 'active-TDD');
            if (skor && btn.dataset.score === skor) {
                btn.classList.add('active-' + skor);
            }
        });

        const panel = card.querySelector('.js-temuan-panel');
        if (panel) {
            if (skor === '5' || skor === '0') {
                panel.classList.remove('d-none');
            } else {
                panel.classList.add('d-none');
            }
        }
    }

    async function saveEpCard(card, explicitSkor) {
        const epId = Number(card.dataset.epId);
        const skor = explicitSkor !== undefined ? explicitSkor : (card.dataset.currentSkor || '');
        const stateEl = card.querySelector('.js-save-state');

        const temuan = card.querySelector('.js-field-temuan')?.value ?? '';
        const rekomendasi = card.querySelector('.js-field-rekomendasi')?.value ?? '';
        const pic = card.querySelector('.js-field-pic')?.value ?? '';
        const target = card.querySelector('.js-field-target')?.value ?? '';
        const statusTl = card.querySelector('.js-field-status-tl')?.value ?? 'belum';

        if (stateEl) {
            stateEl.textContent = 'Menyimpan...';
            stateEl.className = 'st-save-state js-save-state text-muted';
        }

        try {
            const res = await fetch(saveUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    periode_id: periodeId,
                    ep_id: epId,
                    skor: skor,
                    temuan: temuan,
                    rekomendasi_rtl: rekomendasi,
                    pic: pic,
                    target_selesai: target || null,
                    status_tl: statusTl
                })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal menyimpan penilaian.');
            }

            applyCardState(card, skor);
            updateHeaderStats(data.bab_summary);

            if (stateEl) {
                stateEl.textContent = skor ? 'Tersimpan' : 'Dikosongkan';
                stateEl.className = 'st-save-state js-save-state text-success';
            }
        } catch (err) {
            if (stateEl) {
                stateEl.textContent = err.message || 'Gagal menyimpan';
                stateEl.className = 'st-save-state js-save-state text-danger';
            }
        }
    }

    document.querySelectorAll('.st-ep-card').forEach(function (card) {
        card.querySelectorAll('.js-score-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (this.disabled) return;
                saveEpCard(card, this.dataset.score);
            });
        });

        const resetBtn = card.querySelector('.js-reset-score');
        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                saveEpCard(card, '');
            });
        }

        const saveNotesBtn = card.querySelector('.js-save-notes-btn');
        if (saveNotesBtn) {
            saveNotesBtn.addEventListener('click', function () {
                saveEpCard(card, card.dataset.currentSkor || '');
            });
        }
    });
});
</script>
@endpush
@endif
