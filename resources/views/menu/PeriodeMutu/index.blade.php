@extends('layouts.app')

@section('title', 'Manajemen Periode Mutu')
@section('subtitle', 'Halaman untuk mengelola periode waktu pelaporan mutu, closing bulanan, serta aktivasi indikator dan SPM per tahun.')

@section('content')
    <section class="section">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div id="table-actions-content" class="d-none">
                    <a href="{{ route('periode-mutu.create') }}" class="btn btn-primary btn-sm px-3 rounded-pill" style="height: 38px; display: flex; align-items: center; gap: 5px;">
                        <i class="bi bi-plus-lg"></i> Tambah Periode
                    </a>
                </div>

                <table class="table table-striped table-hover align-middle" id="table1">
                    <thead>
                        <tr>
                            <th class="text-center">NO</th>
                            <th>NAMA PERIODE</th>
                            <th class="text-center">TAHUN</th>
                            <th class="text-center">RENTANG TANGGAL</th>
                            <th class="text-center">INDIKATOR AKTIF</th>
                            <th class="text-center">SPM AKTIF</th>
                            <th class="text-center">CLOSING</th>
                            <th class="text-center">STATUS</th>
                            <th class="text-center" style="min-width: 290px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($periodes as $i => $periode)
                            @php
                                $closingPayload = [
                                    'id' => $periode->id,
                                    'nama_periode' => $periode->nama_periode,
                                    'tahun' => (int) $periode->tahun,
                                    'status' => $periode->status,
                                    'action_url' => route('periode-mutu.closing', $periode->id),
                                    'closings' => $periode->closings_map ?? [],
                                ];
                            @endphp
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td class="fw-semibold">{{ $periode->nama_periode }}</td>
                                <td class="text-center fw-semibold">{{ $periode->tahun }}</td>
                                <td class="text-center text-muted small">
                                    {{ \Carbon\Carbon::parse($periode->tanggal_mulai)->format('d M Y') }}
                                    &ndash;
                                    {{ \Carbon\Carbon::parse($periode->tanggal_selesai)->format('d M Y') }}
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $periode->indikator_aktif_count > 0 ? 'bg-primary' : 'bg-secondary' }}">
                                        {{ $periode->indikator_aktif_count }} Indikator
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $periode->spm_aktif_count > 0 ? 'bg-info text-dark' : 'bg-secondary' }}">
                                        {{ $periode->spm_aktif_count }} SPM
                                    </span>
                                </td>
                                <td class="text-center">
                                    @if (($periode->closed_months_count ?? 0) > 0)
                                        <span class="badge text-white fw-semibold" style="background-color: #dc2626;">
                                            <i class="bi bi-lock-fill me-1"></i>{{ $periode->closed_months_count }}/12 Bulan
                                        </span>
                                    @else
                                        <span class="badge bg-light text-secondary border">0/12 Bulan</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if ($periode->status === 'aktif')
                                        <span class="badge bg-success px-2 py-1 fw-semibold">Aktif</span>
                                    @else
                                        <span class="badge text-white px-2 py-1 fw-semibold" style="background-color: #dc2626;">Non-Aktif</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex align-items-center gap-1 flex-wrap justify-content-center">
                                        <button type="button"
                                            class="btn btn-outline-danger btn-sm fw-semibold js-open-closing"
                                            data-periode='@json($closingPayload)'
                                            title="Closing / Buka Kunci Bulanan (Januari–Desember)">
                                            <i class="bi bi-lock me-1"></i>Closing
                                        </button>

                                        <a href="{{ route('periode-mutu.kelola-indikator', $periode->id) }}"
                                            class="btn btn-primary btn-sm"
                                            title="Kelola & Salin Indikator / SPM Periode">
                                            <i class="bi bi-list-check me-1"></i>Kelola
                                        </a>

                                        @if ($periode->status !== 'aktif')
                                            <form action="{{ route('periode-mutu.aktif', $periode->id) }}" method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('Aktifkan periode {{ $periode->nama_periode }} ({{ $periode->tahun }})? Histori indikator periode lama tetap utuh.')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-success btn-sm" title="Aktifkan Periode Ini">
                                                    <i class="bi bi-check-circle me-1"></i>Aktifkan
                                                </button>
                                            </form>
                                        @endif

                                        <a href="{{ route('periode-mutu.edit', $periode->id) }}"
                                            class="btn btn-warning btn-sm text-white"
                                            title="Edit Periode">
                                            <i class="bi bi-pencil"></i>
                                        </a>

                                        @php
                                            $canDelete = $periode->status !== 'aktif'
                                                && $periode->indikator_aktif_count === 0
                                                && $periode->spm_aktif_count === 0;
                                        @endphp
                                        <form action="{{ route('periode-mutu.destroy', $periode->id) }}" method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('Yakin ingin menghapus periode {{ $periode->nama_periode }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="btn btn-danger btn-sm"
                                                title="{{ $canDelete ? 'Hapus Periode' : 'Periode aktif atau sudah memiliki data tidak dapat dihapus' }}"
                                                {{ $canDelete ? '' : 'disabled' }}>
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted">
                                    Belum ada periode mutu
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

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
                aBtn.addEventListener('click', function () {
                    const bNum = Number(this.dataset.bulan);
                    const act = this.dataset.action;
                    const bName = namaBulan[bNum] || ('Bulan ' + bNum);
                    const q = act === 'close'
                        ? `Tutup (Closing) bulan ${bName} ${p.tahun}? Akun unit tidak akan bisa mengubah data pada bulan ini.`
                        : `Buka kembali kunci bulan ${bName} ${p.tahun} agar unit dapat melakukan revisi?`;
                    if (!confirm(q)) return;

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
