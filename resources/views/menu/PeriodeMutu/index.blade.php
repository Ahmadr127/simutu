@extends('layouts.app')

@section('title', 'Manajemen Periode Mutu')
@section('subtitle', 'Halaman untuk mengelola periode waktu pelaporan mutu, closing bulanan, serta aktivasi indikator dan SPM per tahun.')

@push('css')
<style>
    .pm-card,
    .pm-card .card-body,
    .pm-card .dataTables_wrapper,
    .pm-card .table-responsive {
        overflow: visible !important;
    }
    @media (max-width: 1199.98px) {
        .pm-card .table-responsive {
            overflow-x: auto !important;
            padding-bottom: 120px;
            margin-bottom: -120px;
        }
    }
    .pm-row-active > td {
        background-color: #f0fdfa !important;
        --bs-table-bg: #f0fdfa;
        --bs-table-accent-bg: #f0fdfa;
    }
    .pm-action-group {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        flex-wrap: nowrap;
    }
    .pm-action-btn {
        height: 28px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 0 10px !important;
        font-size: 0.78rem;
        font-weight: 600;
        line-height: 1 !important;
        white-space: nowrap;
    }
    .pm-kebab-btn {
        width: 28px;
        height: 28px;
        padding: 0 !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        line-height: 1 !important;
    }
    .pm-action-btn i,
    .pm-kebab-btn i {
        width: auto !important;
        height: auto !important;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        line-height: 1 !important;
        margin: 0 !important;
    }
    .pm-action-btn i::before,
    .pm-kebab-btn i::before {
        display: block !important;
        line-height: 1 !important;
        vertical-align: 0 !important;
    }
    .pm-action-btn span {
        display: inline-flex;
        align-items: center;
        line-height: 1;
    }
    .pm-kebab-btn::after {
        display: none !important;
    }
    .pm-dropdown-menu {
        min-width: 210px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12);
        padding: 0.3rem 0;
        z-index: 1080;
    }
    .pm-dropdown-menu .dropdown-item {
        font-size: 0.82rem;
        padding: 0.44rem 0.85rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .pm-dropdown-menu .dropdown-item.disabled {
        opacity: 0.58;
        cursor: not-allowed;
        pointer-events: auto;
    }
</style>
@endpush

@php
    $bulanIndoSingkat = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agt',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $formatTanggalIndo = static function ($dateStr) use ($bulanIndoSingkat): string {
        $c = \Carbon\Carbon::parse($dateStr);
        $bln = $bulanIndoSingkat[(int) $c->month] ?? $c->format('M');
        return $c->format('d') . ' ' . $bln . ' ' . $c->format('Y');
    };
@endphp

@section('content')
    <section class="section">
        <div class="card border-0 shadow-sm pm-card">
            <div class="card-body">
                <div id="table-actions-content" class="d-none">
                    <a href="{{ route('periode-mutu.create') }}" class="btn btn-primary btn-sm px-3 rounded-pill" style="height: 38px; display: flex; align-items: center; gap: 5px;">
                        <i class="bi bi-plus-lg"></i> Tambah Periode
                    </a>
                </div>

                <table class="table table-hover align-middle" id="table1" data-empty-text="Belum ada data periode mutu.">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 48px;">NO</th>
                            <th class="text-nowrap">NAMA PERIODE</th>
                            <th class="text-center">TAHUN</th>
                            <th class="text-center text-nowrap">RENTANG TANGGAL</th>
                            <th class="text-center text-nowrap">INDIKATOR AKTIF</th>
                            <th class="text-center text-nowrap">SPM AKTIF</th>
                            <th class="text-center">CLOSING</th>
                            <th class="text-center">STATUS</th>
                            <th class="text-center" style="width: 235px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($periodes as $i => $periode)
                            @php
                                $isAktif = $periode->status === 'aktif';
                                $canClosing = (bool) ($periode->can_closing ?? $isAktif);
                                $canDelete = (bool) ($periode->can_delete ?? false);
                                $closingPayload = [
                                    'id' => $periode->id,
                                    'nama_periode' => $periode->nama_periode,
                                    'tahun' => (int) $periode->tahun,
                                    'status' => $periode->status,
                                    'action_url' => route('periode-mutu.closing', $periode->id),
                                    'closings' => $periode->closings_map ?? [],
                                ];
                                $deleteReason = $isAktif
                                    ? 'Periode sedang aktif'
                                    : ($periode->has_transactions
                                        ? 'Sudah memiliki histori laporan'
                                        : 'Sudah memiliki data indikator / SPM');
                            @endphp
                            <tr class="{{ $isAktif ? 'pm-row-active' : '' }}">
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td class="fw-semibold text-nowrap">{{ $periode->nama_periode }}</td>
                                <td class="text-center fw-semibold">{{ $periode->tahun }}</td>
                                <td class="text-center text-muted small text-nowrap">
                                    {{ $formatTanggalIndo($periode->tanggal_mulai) }}
                                    &ndash;
                                    {{ $formatTanggalIndo($periode->tanggal_selesai) }}
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="badge {{ $periode->indikator_aktif_count > 0 ? 'bg-primary' : 'bg-secondary' }}">
                                        {{ $periode->indikator_aktif_count }} Indikator
                                    </span>
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="badge {{ $periode->spm_aktif_count > 0 ? 'bg-info text-dark' : 'bg-secondary' }}">
                                        {{ $periode->spm_aktif_count }} SPM
                                    </span>
                                </td>
                                <td class="text-center text-nowrap">
                                    @if (($periode->closed_months_count ?? 0) > 0)
                                        <span class="badge text-white fw-semibold" style="background-color: #dc2626;">
                                            <i class="bi bi-lock-fill me-1"></i>{{ $periode->closed_months_count }}/12 Bulan
                                        </span>
                                    @else
                                        <span class="badge bg-light text-secondary border">0/12 Bulan</span>
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">
                                    @if ($isAktif)
                                        <span class="badge bg-success px-2 py-1 fw-semibold">Aktif</span>
                                    @else
                                        <span class="badge text-white px-2 py-1 fw-semibold" style="background-color: #dc2626;">Non-Aktif</span>
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">
                                    <div class="pm-action-group">
                                        {{-- Tombol Utama: Kelola --}}
                                        <a href="{{ route('periode-mutu.kelola-indikator', $periode->id) }}"
                                            class="btn btn-primary btn-sm pm-action-btn"
                                            title="Kelola & Salin Indikator / SPM Periode">
                                            <i class="bi bi-list-check"></i>
                                            <span>Kelola</span>
                                        </a>

                                        {{-- Tombol Sekunder: Closing (merah) --}}
                                        @if ($canClosing)
                                            <button type="button"
                                                class="btn btn-outline-danger btn-sm pm-action-btn js-open-closing"
                                                data-periode='@json($closingPayload)'
                                                title="Kelola Closing / Buka Kunci Bulanan (Januari–Desember)">
                                                <i class="bi bi-lock"></i>
                                                <span>Closing</span>
                                            </button>
                                        @else
                                            <span class="d-inline-block" tabindex="0" title="Periode belum diaktifkan">
                                                <button type="button"
                                                    class="btn btn-outline-danger btn-sm pm-action-btn"
                                                    disabled
                                                    style="pointer-events: none; opacity: 0.45;">
                                                    <i class="bi bi-lock"></i>
                                                    <span>Closing</span>
                                                </button>
                                            </span>
                                        @endif

                                        {{-- Dropdown Menu Aksi Lanjutan (⋮) --}}
                                        <div class="dropdown">
                                            <button type="button"
                                                class="btn btn-outline-secondary btn-sm pm-kebab-btn"
                                                data-bs-toggle="dropdown"
                                                data-bs-display="static"
                                                aria-expanded="false"
                                                title="Aksi lainnya">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end pm-dropdown-menu">
                                                @if (!$isAktif)
                                                    <li>
                                                        <button type="button"
                                                            class="dropdown-item text-success fw-semibold js-open-aktifkan"
                                                            data-action-url="{{ route('periode-mutu.aktif', $periode->id) }}"
                                                            data-nama="{{ $periode->nama_periode }}"
                                                            data-tahun="{{ $periode->tahun }}"
                                                            data-indikator="{{ $periode->indikator_aktif_count }}"
                                                            data-spm="{{ $periode->spm_aktif_count }}">
                                                            <i class="bi bi-check-circle-fill"></i>
                                                            <span>Aktifkan Periode</span>
                                                        </button>
                                                    </li>
                                                @endif
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('periode-mutu.edit', $periode->id) }}">
                                                        <i class="bi bi-pencil-square text-warning"></i>
                                                        <span>Edit Periode</span>
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider my-1"></li>
                                                <li>
                                                    @if ($canDelete)
                                                        <form action="{{ route('periode-mutu.destroy', $periode->id) }}" method="POST"
                                                            class="m-0"
                                                            data-confirm="Yakin ingin menghapus periode {{ $periode->nama_periode }} ({{ $periode->tahun }}) secara permanen?"
                                                            data-confirm-title="Hapus Periode"
                                                            data-confirm-ok="Ya, Hapus">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="dropdown-item text-danger fw-semibold">
                                                                <i class="bi bi-trash"></i>
                                                                <span>Hapus Periode</span>
                                                            </button>
                                                        </form>
                                                    @else
                                                        <span class="dropdown-item disabled text-muted flex-column align-items-start gap-0 py-2"
                                                            title="{{ $deleteReason }}">
                                                            <span class="d-inline-flex align-items-center gap-2 text-danger opacity-75">
                                                                <i class="bi bi-trash"></i>
                                                                <span>Hapus Periode</span>
                                                            </span>
                                                            <small class="text-muted ms-4" style="font-size: 0.72rem;">{{ $deleteReason }}</small>
                                                        </span>
                                                    @endif
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Modal Konfirmasi Aktivasi Periode --}}
    <div class="modal fade" id="modalAktifkanPeriode" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="formAktifkanPeriode" method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                @csrf
                @method('PATCH')
                <div class="modal-header bg-white border-bottom py-3 px-4">
                    <h5 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2" style="color: #0f172a; font-size: 1.05rem;">
                        <i class="bi bi-exclamation-triangle-fill text-warning"></i>
                        <span>Konfirmasi Aktifkan Periode</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-3 text-dark" style="font-size: 0.94rem; line-height: 1.55;">
                        Anda akan mengaktifkan <strong id="aktNamaPeriode">-</strong> (<strong id="aktTahunPeriode">-</strong>) sebagai periode pelaporan berjalan untuk <strong>seluruh unit RS Azra</strong>.
                    </p>
                    <ul class="small text-secondary mb-3 ps-3" style="line-height: 1.65;">
                        <li>Periode yang sedang aktif saat ini akan otomatis berubah menjadi <strong>Non-Aktif</strong> (mode baca saja bagi akun unit).</li>
                        <li>Daftar aktif di seluruh unit akan disinkronkan ke <strong id="aktRingkasanData">-</strong> milik periode ini.</li>
                        <li>Seluruh data histori laporan, validasi, analisa, dan profil periode sebelumnya <strong>tetap tersimpan utuh</strong>.</li>
                    </ul>
                    <div class="small text-muted">
                        Pastikan pengisian dan verifikasi periode berjalan sudah selesai sebelum mengganti periode aktif.
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2 px-4 gap-2">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm fw-semibold px-3">
                        <i class="bi bi-check-circle me-1"></i>Ya, Aktifkan Periode
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Closing Bulanan (Januari–Desember) khusus Admin & Tim Mutu --}}
    <div class="modal fade" id="modalPeriodeClosing" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                <div class="modal-header bg-white border-bottom py-3 px-4">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" style="color: #0f172a; font-size: 1.05rem;">
                            Closing Bulanan &mdash; <span id="closingModalTitle">-</span>
                        </h5>
                        <div class="small text-muted mt-1" id="closingModalSub">
                            Bulan yang di-closing akan menjadi mode baca saja (read-only) bagi akun unit di seluruh modul.
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-danger py-2 px-3 small mb-3 d-none" id="closingNonAktifAlert">
                        <i class="bi bi-exclamation-octagon-fill me-1"></i>
                        <strong>Periode Non-Aktif:</strong> Seluruh bulan pada periode ini otomatis terkunci (mode baca saja) bagi akun unit.
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark mb-1">Catatan Closing / Reopen (Opsional)</label>
                        <input type="text" id="closingCatatanInput" class="form-control form-control-sm" maxlength="500"
                               placeholder="Contoh: Closing rutin setelah rapat verifikasi bulanan tanggal 10">
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-uppercase text-muted">
                                    <th style="width: 48px;" class="text-center">Bln</th>
                                    <th>Nama Bulan</th>
                                    <th class="text-center" style="width: 145px;">Status</th>
                                    <th>Riwayat Terakhir</th>
                                    <th class="text-end" style="width: 165px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="closingMonthsTbody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2 px-4">
                    <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <form id="formToggleClosing" method="POST" class="d-none">
        @csrf
        <input type="hidden" name="bulan" id="closingHiddenBulan">
        <input type="hidden" name="action" id="closingHiddenAction">
        <input type="hidden" name="catatan" id="closingHiddenCatatan">
    </form>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Modal Konfirmasi Aktifkan Periode
    const aktModalEl = document.getElementById('modalAktifkanPeriode');
    const aktForm = document.getElementById('formAktifkanPeriode');
    const aktNama = document.getElementById('aktNamaPeriode');
    const aktTahun = document.getElementById('aktTahunPeriode');
    const aktRingkasan = document.getElementById('aktRingkasanData');

    document.querySelectorAll('.js-open-aktifkan').forEach(btn => {
        btn.addEventListener('click', function () {
            if (!aktModalEl || !aktForm) return;
            aktForm.action = this.dataset.actionUrl || '';
            if (aktNama) aktNama.textContent = this.dataset.nama || '-';
            if (aktTahun) aktTahun.textContent = this.dataset.tahun || '-';
            if (aktRingkasan) {
                aktRingkasan.textContent = `${this.dataset.indikator || 0} Indikator Mutu & ${this.dataset.spm || 0} SPM`;
            }
            bootstrap.Modal.getOrCreateInstance(aktModalEl).show();
        });
    });

    // 3. Modal Closing Bulanan
    const namaBulan = @json($namaBulan ?? []);
    const modalEl = document.getElementById('modalPeriodeClosing');
    const titleEl = document.getElementById('closingModalTitle');
    const nonAktifEl = document.getElementById('closingNonAktifAlert');
    const tbody = document.getElementById('closingMonthsTbody');
    const catatanInput = document.getElementById('closingCatatanInput');
    const toggleForm = document.getElementById('formToggleClosing');
    const hiddenBulan = document.getElementById('closingHiddenBulan');
    const hiddenAction = document.getElementById('closingHiddenAction');
    const hiddenCatatan = document.getElementById('closingHiddenCatatan');

    function esc(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    document.querySelectorAll('.js-open-closing').forEach(btn => {
        btn.addEventListener('click', function () {
            const p = JSON.parse(this.dataset.periode || '{}');
            if (!modalEl || !tbody) return;

            if (titleEl) titleEl.textContent = `${p.nama_periode || ''} (${p.tahun || ''})`;
            if (nonAktifEl) nonAktifEl.classList.toggle('d-none', p.status === 'aktif');
            if (catatanInput) catatanInput.value = '';
            if (toggleForm) toggleForm.action = p.action_url || '';

            const closings = p.closings || {};
            let html = '';
            for (let m = 1; m <= 12; m++) {
                const info = closings[m] || closings[String(m)] || null;
                const isClosed = !!(info && info.is_closed);
                const statusBadge = isClosed
                    ? '<span class="badge text-white fw-semibold px-2 py-1" style="background-color:#dc2626;"><i class="bi bi-lock-fill me-1"></i>Terkunci (Closing)</span>'
                    : '<span class="badge bg-success px-2 py-1 fw-semibold"><i class="bi bi-unlock me-1"></i>Terbuka</span>';

                let history = '<span class="text-muted small">-</span>';
                if (info) {
                    if (isClosed && info.closed_at) {
                        history = `<div class="small text-dark">Ditutup ${esc(info.closed_at)}${info.closed_by_name ? ' · ' + esc(info.closed_by_name) : ''}</div>`;
                    } else if (!isClosed && info.reopened_at) {
                        history = `<div class="small text-muted">Dibuka ulang ${esc(info.reopened_at)}${info.reopened_by_name ? ' · ' + esc(info.reopened_by_name) : ''}</div>`;
                    }
                    if (info.catatan) {
                        history += `<div class="text-muted" style="font-size:0.74rem;">${esc(info.catatan)}</div>`;
                    }
                }

                const actionBtn = isClosed
                    ? `<button type="button" class="btn btn-sm btn-outline-success fw-semibold js-submit-closing" data-bulan="${m}" data-action="reopen"><i class="bi bi-unlock me-1"></i>Buka Kunci</button>`
                    : `<button type="button" class="btn btn-sm btn-danger fw-semibold js-submit-closing" data-bulan="${m}" data-action="close"><i class="bi bi-lock-fill me-1"></i>Tutup Bulan</button>`;

                html += `
                    <tr>
                        <td class="text-center fw-bold text-muted">${m}</td>
                        <td class="fw-semibold text-dark">${esc(namaBulan[m] || ('Bulan ' + m))}</td>
                        <td class="text-center">${statusBadge}</td>
                        <td>${history}</td>
                        <td class="text-end">${actionBtn}</td>
                    </tr>
                `;
            }
            tbody.innerHTML = html;

            tbody.querySelectorAll('.js-submit-closing').forEach(aBtn => {
                aBtn.addEventListener('click', async function () {
                    const bNum = Number(this.dataset.bulan);
                    const act = this.dataset.action;
                    const bName = namaBulan[bNum] || ('Bulan ' + bNum);
                    const q = act === 'close'
                        ? `Tutup (Closing) bulan ${bName} ${p.tahun}? Akun unit tidak akan bisa mengubah data pada bulan ini.`
                        : `Buka kembali kunci bulan ${bName} ${p.tahun} agar unit dapat melakukan revisi?`;
                    const ok = await window.simutuConfirm(q, {
                        title: act === 'close' ? 'Konfirmasi Closing Bulan' : 'Buka Kunci Bulan',
                        confirmText: act === 'close' ? 'Ya, Closing' : 'Ya, Buka Kunci',
                        type: act === 'close' ? 'warning' : 'primary',
                    });
                    if (!ok) return;

                    hiddenBulan.value = String(bNum);
                    hiddenAction.value = act;
                    hiddenCatatan.value = catatanInput ? catatanInput.value.trim() : '';
                    toggleForm.submit();
                });
            });

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    });
});
</script>
@endpush
