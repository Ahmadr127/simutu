@php
    $isEdit = isset($indikator) && $indikator !== null;
    $kamus = $kamus ?? null;

    $selectedKategoris = old(
        'kategori_indikator',
        $kamus && !empty($kamus->kategori_indikator)
            ? array_values(array_filter(array_map('trim', explode(',', (string) $kamus->kategori_indikator))))
            : []
    );

    $selectedDimensi = array_map(
        'strval',
        (array) old(
            'dimensi_mutu_id',
            $kamus && !empty($kamus->dimensi_mutu_id)
                ? array_values(array_filter(array_map('trim', explode(',', (string) $kamus->dimensi_mutu_id))))
                : []
        )
    );

    $tipePengukuran = old('tipe_pengukuran', $isEdit ? ($indikator->tipe_pengukuran ?? 'persentase') : 'persentase');
    $arahTarget = old('arah_target', $isEdit ? ($indikator->arah_target ?? 'lebih_besar') : 'lebih_besar');
    $satuanDefault = \App\Models\tbl_indikator::satuanLabelFromType($tipePengukuran);
    $statusVal = old('status_indikator', $isEdit ? ($indikator->status_indikator ?? 'aktif') : 'aktif');
    $selectedKategoriImprs = old('kategori_id', $kamus->kategori_id ?? '');
    $selectedJenisIndikator = old('jenis_indikator_id', $kamus->jenis_indikator_id ?? '');
    $selectedPeriodePengumpulan = old('periode_pengumpulan_data_id', $kamus->periode_pengumpulan_data_id ?? '');
    $selectedPeriodeAnalisis = old('periode_analisis_data_id', $kamus->periode_analisis_data_id ?? '');
    $selectedPenyajianData = old('penyajian_data_id', $kamus->penyajian_data_id ?? '');

    $profilFieldsAnyFilled = $isEdit || collect([
        'dasar_pemikiran', 'tujuan', 'definisi_operasional', 'satuan_pengukuran',
        'numerator', 'denominator', 'target_pencapaian', 'kriteria_inklusi',
        'kriteria_eksklusi', 'formula', 'metode_pengumpulan_data', 'sumber_data',
        'instrumen_pengambilan_data', 'populasi', 'sampel', 'penanggung_jawab',
        'jenis_indikator_id', 'periode_pengumpulan_data_id', 'periode_analisis_data_id', 'penyajian_data_id'
    ])->contains(fn ($f) => old($f) !== null && old($f) !== '');
@endphp

@if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm mb-4" style="border-radius: 10px;">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Terdapat kesalahan pada input:</div>
        <ul class="mb-0 ps-3 small">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- ================= BAGIAN A: IDENTITAS, KATEGORI, & TARGET (WAJIB) ================= --}}
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h5 class="card-title mb-0 fw-bold text-dark">
                <i class="bi bi-sliders2 me-1 text-primary"></i> Bagian A — Identitas, Kategori, &amp; Target Indikator
            </h5>
            <small class="text-muted">Field wajib agar indikator langsung aktif di Pengisian, Validasi, Analisa, dan Dashboard.</small>
        </div>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Wajib Diisi</span>
    </div>

    <div class="card-body pt-4">
        {{-- NAMA INDIKATOR --}}
        <div class="row mb-3 align-items-center">
            <div class="col-md-3">
                <label class="form-label fw-semibold mb-0">Nama Indikator <span class="text-danger">*</span></label>
            </div>
            <div class="col-md-9">
                <input type="text" name="nama_indikator" maxlength="255"
                    class="form-control @error('nama_indikator') is-invalid @enderror"
                    value="{{ old('nama_indikator', $isEdit ? $indikator->nama_indikator : '') }}"
                    placeholder="Masukkan nama indikator mutu..." required>
                @error('nama_indikator')
                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                @enderror
            </div>
        </div>

        {{-- UNIT --}}
        <div class="row mb-3 align-items-center">
            <div class="col-md-3">
                <label class="form-label fw-semibold mb-0">Unit <span class="text-danger">*</span></label>
            </div>
            <div class="col-md-9">
                @if (!empty($units))
                    <select name="unit_id" class="form-select @error('unit_id') is-invalid @enderror" required>
                        @if (!$isEdit)
                            <option value="">-- Pilih Unit --</option>
                        @endif
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}"
                                {{ (string) old('unit_id', $isEdit ? $indikator->unit_id : '') === (string) $unit->id ? 'selected' : '' }}>
                                {{ $unit->nama_unit }}
                            </option>
                        @endforeach
                    </select>
                @elseif (!empty($unitUser))
                    <input type="text" class="form-control bg-light" value="{{ $unitUser->nama_unit }}" readonly>
                    <input type="hidden" name="unit_id" value="{{ $unitUser->id }}">
                @endif
                @error('unit_id')
                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                @enderror
            </div>
        </div>

        {{-- KATEGORI INDIKATOR (MULTI-CHECKBOX) --}}
        <div class="row mb-3 align-items-start">
            <div class="col-md-3 pt-1">
                <label class="form-label fw-semibold mb-0">Kategori Indikator <span class="text-danger">*</span></label>
                <small class="text-muted d-block">Bisa pilih lebih dari satu</small>
            </div>
            <div class="col-md-9">
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($kategoriList as $kategori)
                        @php $katId = 'kat_' . strtolower(str_replace(' ', '_', $kategori)); @endphp
                        <input type="checkbox"
                            class="btn-check kategori-indikator"
                            name="kategori_indikator[]"
                            id="{{ $katId }}"
                            value="{{ $kategori }}"
                            {{ in_array($kategori, $selectedKategoris, true) ? 'checked' : '' }}>
                        <label class="btn btn-outline-primary btn-sm px-3 py-1" for="{{ $katId }}">
                            {{ $kategori }}
                        </label>
                    @endforeach
                </div>
                @error('kategori_indikator')
                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                @enderror
            </div>
        </div>

        {{-- KATEGORI IMP-RS (DINAMIS: HANYA SAAT PRIORITAS RS DICENTANG) --}}
        <div id="kategoriImprsWrapper" class="row mb-3 align-items-center d-none">
            <div class="col-md-3">
                <label class="form-label fw-semibold mb-0">Kategori IMP-RS <span class="text-danger">*</span></label>
            </div>
            <div class="col-md-9">
                <select name="kategori_id" id="kategori_id_select" class="form-select @error('kategori_id') is-invalid @enderror">
                    <option value="">-- Pilih Kategori IMP-RS --</option>
                    @foreach ($kategoriImprs as $item)
                        <option value="{{ $item->id }}"
                            {{ (string) $selectedKategoriImprs === (string) $item->id ? 'selected' : '' }}>
                            {{ $item->nama_kategori_imprs }}
                        </option>
                    @endforeach
                </select>
                @error('kategori_id')
                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                @enderror
            </div>
        </div>

        {{-- NAMA SPK / MOU / MITRA (DINAMIS: HANYA SAAT MUTU KONTRAK DICENTANG) --}}
        <div id="namaSpkMouWrapper" class="row mb-3 align-items-start d-none">
            <div class="col-md-3 pt-1">
                <label class="form-label fw-semibold mb-0">Nama SPK / MoU / Mitra</label>
            </div>
            <div class="col-md-9">
                <input type="text" name="nama_spk_mou" id="nama_spk_mou_input" maxlength="255"
                    class="form-control @error('nama_spk_mou') is-invalid @enderror"
                    value="{{ old('nama_spk_mou', $isEdit ? ($indikator->nama_spk_mou ?? '') : '') }}"
                    placeholder="Contoh: SPK Lab Rujukan PT Prodia / MoU Laundry PT Mitra Sejahtera">
                <small class="text-muted d-block mt-1">
                    Otomatis ditampilkan karena kategori Mutu Kontrak Klinis / Mutu Kontrak Manajemen dipilih.
                </small>
                @error('nama_spk_mou')
                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                @enderror
            </div>
        </div>

        {{-- TIPE / SATUAN PENGUKURAN --}}
        <div class="row mb-3 align-items-start">
            <div class="col-md-3 pt-1">
                <label class="form-label fw-semibold mb-0">Tipe / Satuan Pengukuran <span class="text-danger">*</span></label>
                <small class="text-muted d-block">Menentukan rumus &amp; tampilan</small>
            </div>
            <div class="col-md-9">
                <div class="d-flex flex-wrap gap-2">
                    <input type="radio" class="btn-check tipe-pengukuran-radio" name="tipe_pengukuran"
                        id="tipe_persentase" value="persentase"
                        {{ $tipePengukuran === 'persentase' ? 'checked' : '' }}>
                    <label class="btn btn-outline-primary btn-sm px-3 py-1" for="tipe_persentase">
                        Persentase (%)
                    </label>

                    <input type="radio" class="btn-check tipe-pengukuran-radio" name="tipe_pengukuran"
                        id="tipe_absolut" value="absolut"
                        {{ $tipePengukuran === 'absolut' ? 'checked' : '' }}>
                    <label class="btn btn-outline-primary btn-sm px-3 py-1" for="tipe_absolut">
                        Absolut (Angka Kejadian)
                    </label>
                </div>
                <small class="text-muted d-block mt-1" id="tipePengukuranHint">
                    {{ $tipePengukuran === 'absolut'
                        ? 'Pengukuran berbasis jumlah kejadian (tanpa denominator / tanpa %). Standar zero incident = 0.'
                        : 'Pengukuran berbasis rasio Numerator / Denominator × 100%.' }}
                </small>
                @error('tipe_pengukuran')
                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                @enderror
            </div>
        </div>

        {{-- BLOK KRITERIA & TARGET (KHUSUS PERSENTASE) --}}
        <div id="persentaseTargetSection" class="{{ $tipePengukuran === 'absolut' ? 'd-none' : '' }}">
            {{-- KRITERIA PENCAPAIAN --}}
            <div class="row mb-3 align-items-center">
                <div class="col-md-3">
                    <label class="form-label fw-semibold mb-0">Kriteria Pencapaian <span class="text-danger">*</span></label>
                </div>
                <div class="col-md-9">
                    <select name="arah_target" id="arah_target"
                        class="form-select @error('arah_target') is-invalid @enderror" {{ $tipePengukuran === 'absolut' ? '' : 'required' }}>
                        <option value="lebih_besar" {{ $arahTarget === 'lebih_besar' ? 'selected' : '' }}>
                            Lebih Besar / Sama Dengan ( &ge; )
                        </option>
                        <option value="lebih_kecil" {{ $arahTarget === 'lebih_kecil' ? 'selected' : '' }}>
                            Lebih Kecil / Sama Dengan ( &le; )
                        </option>
                        <option value="range" id="opt_arah_range" {{ $arahTarget === 'range' ? 'selected' : '' }}>
                            Range (Min - Max)
                        </option>
                    </select>
                </div>
            </div>

            {{-- TARGET SINGLE --}}
            <div id="target_single">
                <div class="row mb-3 align-items-center">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold mb-0">
                            Target Indikator (%) <span class="text-danger">*</span>
                        </label>
                    </div>
                    <div class="col-md-9">
                        <div class="input-group">
                            <input type="number" step="0.01" name="target_indikator" id="target_indikator_input"
                                class="form-control @error('target_indikator') is-invalid @enderror"
                                value="{{ old('target_indikator', $isEdit ? $indikator->target_indikator : '') }}"
                                placeholder="Masukkan angka target (mis. 80 atau 100)">
                            <span class="input-group-text">%</span>
                        </div>
                        @error('target_indikator')
                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- TARGET RANGE --}}
            <div id="target_range" style="display: none;">
                <div class="row mb-3 align-items-center">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold mb-0">Target Minimum (%) <span class="text-danger">*</span></label>
                    </div>
                    <div class="col-md-9">
                        <input type="number" step="0.01" name="target_min"
                            class="form-control @error('target_min') is-invalid @enderror"
                            value="{{ old('target_min', $isEdit ? $indikator->target_min : '') }}">
                    </div>
                </div>
                <div class="row mb-3 align-items-center">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold mb-0">Target Maksimum (%) <span class="text-danger">*</span></label>
                    </div>
                    <div class="col-md-9">
                        <input type="number" step="0.01" name="target_max"
                            class="form-control @error('target_max') is-invalid @enderror"
                            value="{{ old('target_max', $isEdit ? $indikator->target_max : '') }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- BLOK TARGET ABSOLUT (DEFAULT 0, FLEKSIBEL > 0) --}}
        @php
            $absolutTargetInit = old(
                'target_indikator',
                ($isEdit && $tipePengukuran === 'absolut' && $indikator->target_indikator !== null)
                    ? \App\Models\tbl_indikator::formatNumberClean($indikator->target_indikator)
                    : '0'
            );
            $absolutArahInit = old(
                'arah_target',
                ($isEdit && $tipePengukuran === 'absolut' && in_array($indikator->arah_target ?? '', ['lebih_kecil', 'lebih_besar'], true))
                    ? $indikator->arah_target
                    : 'lebih_kecil'
            );
            $showAbsolutArahInit = ($tipePengukuran === 'absolut' && is_numeric($absolutTargetInit) && (float) $absolutTargetInit > 0);
        @endphp
        <div id="absolutTargetSection" class="{{ $tipePengukuran === 'absolut' ? '' : 'd-none' }}">
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">
                        Target Absolut <span class="text-danger">*</span>
                    </label>
                </div>
                <div class="col-md-9">
                    <input type="number" min="0" step="any" name="target_indikator" id="target_absolut_input"
                        class="form-control @error('target_indikator') is-invalid @enderror"
                        value="{{ $absolutTargetInit }}"
                        placeholder="0"
                        {{ $tipePengukuran === 'absolut' ? 'required' : 'disabled' }}>
                    <small class="text-muted d-block mt-1">
                        Default 0 (Zero Incident: 0 kejadian = Tercapai). Ubah angka hanya jika standar bukan 0.
                    </small>
                    @error('target_indikator')
                        <small class="text-danger d-block mt-1">{{ $message }}</small>
                    @enderror
                </div>
            </div>

            <div id="arahTargetAbsolutRow" class="row mb-3 align-items-center {{ $showAbsolutArahInit ? '' : 'd-none' }}">
                <div class="col-md-3">
                    <label class="form-label fw-semibold mb-0">Kriteria Pencapaian <span class="text-danger">*</span></label>
                </div>
                <div class="col-md-9">
                    <select name="arah_target" id="arah_target_absolut"
                        class="form-select @error('arah_target') is-invalid @enderror"
                        {{ $tipePengukuran === 'absolut' ? '' : 'disabled' }}>
                        <option value="lebih_kecil" {{ $absolutArahInit === 'lebih_kecil' ? 'selected' : '' }}>
                            &le; Maksimal (Lebih Kecil / Sama Dengan)
                        </option>
                        <option value="lebih_besar" {{ $absolutArahInit === 'lebih_besar' ? 'selected' : '' }}>
                            &ge; Minimal (Lebih Besar / Sama Dengan)
                        </option>
                    </select>
                    @error('arah_target')
                        <small class="text-danger d-block mt-1">{{ $message }}</small>
                    @enderror
                </div>
            </div>
        </div>

        {{-- KETERANGAN --}}
        <div class="row mb-3 align-items-start">
            <div class="col-md-3 pt-1">
                <label class="form-label fw-semibold mb-0">Keterangan</label>
            </div>
            <div class="col-md-9">
                <textarea name="keterangan" rows="2"
                    class="form-control @error('keterangan') is-invalid @enderror"
                    placeholder="Keterangan singkat indikator (opsional)">{{ old('keterangan', $isEdit ? $indikator->keterangan : '') }}</textarea>
            </div>
        </div>

        {{-- STATUS INDIKATOR --}}
        <div class="row mb-2 align-items-center">
            <div class="col-md-3">
                <label class="form-label fw-semibold mb-0">Status Indikator <span class="text-danger">*</span></label>
            </div>
            <div class="col-md-9 d-flex gap-4">
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="status_indikator" id="status_aktif"
                        value="aktif" {{ $statusVal === 'aktif' ? 'checked' : '' }}>
                    <label class="form-check-label" for="status_aktif">Aktif</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="status_indikator" id="status_nonaktif"
                        value="non-aktif" {{ $statusVal === 'non-aktif' ? 'checked' : '' }}>
                    <label class="form-check-label" for="status_nonaktif">Non-Aktif</label>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ================= BAGIAN B: PROFIL INDIKATOR (OPSIONAL SAAT SIMPAN AWAL) ================= --}}
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h5 class="card-title mb-0 fw-bold text-dark">
                <i class="bi bi-journal-text me-1 text-primary"></i> Bagian B — Profil Indikator
            </h5>
            <small class="text-muted">Seluruh elemen profil akreditasi (dapat diisi sekarang atau dilengkapi menyusul).</small>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge border" style="background: #fffbeb; color: #b45309; border-color: #fde68a !important;">Opsional Saat Simpan Awal</span>
            <button type="button" class="btn btn-outline-secondary btn-sm"
                data-bs-toggle="collapse" data-bs-target="#collapseProfilIndikator"
                aria-expanded="{{ $profilFieldsAnyFilled ? 'true' : 'false' }}"
                aria-controls="collapseProfilIndikator">
                <i class="bi bi-chevron-expand me-1"></i> Tampilkan / Sembunyikan
            </button>
        </div>
    </div>

    <div class="px-4 pt-3">
        <div class="alert alert-info border-0 py-2 px-3 mb-0 small d-flex align-items-start gap-2"
             style="background: #f0f9ff; color: #0c4a6e; border-radius: 8px;">
            <i class="bi bi-info-circle-fill mt-1 flex-shrink-0"></i>
            <span>Profil indikator wajib dilengkapi untuk akreditasi, namun dapat disimpan terlebih dahulu agar indikator langsung aktif dan dilengkapi menyusul melalui menu Master Indikator maupun Profil Indikator.</span>
        </div>
    </div>

    <div class="collapse {{ $profilFieldsAnyFilled ? 'show' : '' }}" id="collapseProfilIndikator">
        <div class="card-body pt-4">
            {{-- 1. Dasar Pemikiran --}}
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Dasar Pemikiran</label>
                </div>
                <div class="col-md-9">
                    <textarea name="dasar_pemikiran" class="form-control" rows="3"
                        placeholder="Latar belakang / regulasi dasar pemilihan indikator...">{{ old('dasar_pemikiran', $kamus->dasar_pemikiran ?? '') }}</textarea>
                </div>
            </div>

            {{-- 2. Dimensi Mutu --}}
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Dimensi Mutu</label>
                </div>
                <div class="col-md-9">
                    <div class="d-flex flex-wrap gap-3">
                        @foreach ($dimensi as $d)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="dimensi_mutu_id[]"
                                    value="{{ $d->id }}" id="dimensi_{{ $d->id }}"
                                    {{ in_array((string) $d->id, $selectedDimensi, true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="dimensi_{{ $d->id }}">
                                    {{ $d->nama_dimensi_mutu }}
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- 3. Tujuan --}}
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Tujuan</label>
                </div>
                <div class="col-md-9">
                    <textarea name="tujuan" class="form-control" rows="3"
                        placeholder="Tujuan pengukuran indikator...">{{ old('tujuan', $kamus->tujuan ?? '') }}</textarea>
                </div>
            </div>

            {{-- 4. Definisi Operasional --}}
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Definisi Operasional</label>
                </div>
                <div class="col-md-9">
                    <textarea name="definisi_operasional" class="form-control" rows="3"
                        placeholder="Definisi operasional indikator...">{{ old('definisi_operasional', $kamus->definisi_operasional ?? '') }}</textarea>
                </div>
            </div>

            {{-- 5. Jenis Indikator --}}
            <div class="row mb-3 align-items-center">
                <div class="col-md-3">
                    <label class="form-label fw-semibold mb-0">Jenis Indikator</label>
                </div>
                <div class="col-md-9 d-flex flex-wrap gap-2">
                    @foreach ($jenisIndikator as $item)
                        @php $jId = 'jenis_' . $item->id; @endphp
                        <input type="radio" class="btn-check" name="jenis_indikator_id" id="{{ $jId }}"
                            value="{{ $item->id }}"
                            {{ (string) $selectedJenisIndikator === (string) $item->id ? 'checked' : '' }}>
                        <label class="btn btn-outline-primary btn-sm px-3" for="{{ $jId }}">
                            {{ $item->nama_jenis_indikator }}
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- 6. Satuan Pengukuran --}}
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Satuan Pengukuran</label>
                </div>
                <div class="col-md-9">
                    <input type="text" name="satuan_pengukuran" id="satuan_pengukuran_field"
                        class="form-control bg-light"
                        value="{{ old('satuan_pengukuran', $satuanDefault) }}" readonly>
                    <small class="text-muted d-block mt-1">
                        Otomatis tersinkronisasi dengan Tipe Pengukuran pada Bagian A.
                    </small>
                </div>
            </div>

            {{-- 7. Numerator --}}
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Numerator (Pembilang)</label>
                </div>
                <div class="col-md-9">
                    <textarea name="numerator" class="form-control" rows="2"
                        placeholder="Uraian numerator / pembilang...">{{ old('numerator', $kamus->numerator ?? '') }}</textarea>
                </div>
            </div>

            {{-- 8. Denominator --}}
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Denominator (Penyebut)</label>
                </div>
                <div class="col-md-9">
                    <textarea name="denominator" class="form-control" rows="2"
                        placeholder="Uraian denominator / penyebut...">{{ old('denominator', $kamus->denominator ?? '') }}</textarea>
                </div>
            </div>

            {{-- 9. Target Pencapaian --}}
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Target Pencapaian</label>
                </div>
                <div class="col-md-9">
                    <textarea name="target_pencapaian" id="target_pencapaian_field" class="form-control" rows="1"
                        placeholder="Kosongkan agar terisi otomatis dari Target Indikator di Bagian A (mis. ≥ 90% atau 0)">{{ old('target_pencapaian', $kamus->target_pencapaian ?? '') }}</textarea>
                </div>
            </div>

            {{-- 10. Kriteria Inklusi --}}
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Kriteria Inklusi</label>
                </div>
                <div class="col-md-9">
                    <textarea name="kriteria_inklusi" class="form-control" rows="2"
                        placeholder="Kriteria inklusi...">{{ old('kriteria_inklusi', $kamus->kriteria_inklusi ?? '') }}</textarea>
                </div>
            </div>

            {{-- 11. Kriteria Eksklusi --}}
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Kriteria Eksklusi</label>
                </div>
                <div class="col-md-9">
                    <textarea name="kriteria_eksklusi" class="form-control" rows="2"
                        placeholder="Kriteria eksklusi...">{{ old('kriteria_eksklusi', $kamus->kriteria_eksklusi ?? '') }}</textarea>
                </div>
            </div>

            {{-- 12. Formula --}}
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Formula</label>
                </div>
                <div class="col-md-9">
                    <textarea name="formula" class="form-control" rows="2"
                        placeholder="Rumus perhitungan indikator...">{{ old('formula', $kamus->formula ?? '') }}</textarea>
                </div>
            </div>

            {{-- 13. Metode Pengumpulan Data --}}
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Metode Pengumpulan Data</label>
                </div>
                <div class="col-md-9">
                    <textarea name="metode_pengumpulan_data" class="form-control" rows="2"
                        placeholder="Contoh: Retrospektif / Observasi / Sensus Harian...">{{ old('metode_pengumpulan_data', $kamus->metode_pengumpulan_data ?? '') }}</textarea>
                </div>
            </div>

            {{-- 14. Sumber Data --}}
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Sumber Data</label>
                </div>
                <div class="col-md-9">
                    <textarea name="sumber_data" class="form-control" rows="2"
                        placeholder="Contoh: Rekam Medis, Logbook, SIMRS...">{{ old('sumber_data', $kamus->sumber_data ?? '') }}</textarea>
                </div>
            </div>

            {{-- 15. Instrumen Pengambilan Data --}}
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Instrumen Pengambilan Data</label>
                </div>
                <div class="col-md-9">
                    <textarea name="instrumen_pengambilan_data" class="form-control" rows="2"
                        placeholder="Contoh: Formulir observasi, checklist audit...">{{ old('instrumen_pengambilan_data', $kamus->instrumen_pengambilan_data ?? '') }}</textarea>
                </div>
            </div>

            {{-- 16. Populasi --}}
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Populasi</label>
                </div>
                <div class="col-md-9">
                    <textarea name="populasi" class="form-control" rows="2"
                        placeholder="Populasi pengukuran...">{{ old('populasi', $kamus->populasi ?? '') }}</textarea>
                </div>
            </div>

            {{-- 17. Sampel --}}
            <div class="row mb-3 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Sampel</label>
                </div>
                <div class="col-md-9">
                    <textarea name="sampel" class="form-control" rows="2"
                        placeholder="Besar sampel & cara pengambilan sampel...">{{ old('sampel', $kamus->sampel ?? '') }}</textarea>
                </div>
            </div>

            {{-- 18. Periode Pengumpulan Data --}}
            <div class="row mb-3 align-items-center">
                <div class="col-md-3">
                    <label class="form-label fw-semibold mb-0">Periode Pengumpulan Data</label>
                </div>
                <div class="col-md-9 d-flex flex-wrap gap-2">
                    @foreach ($periodePengumpulan as $item)
                        @php $pId = 'pengumpulan_' . $item->id; @endphp
                        <input type="radio" class="btn-check" name="periode_pengumpulan_data_id"
                            id="{{ $pId }}" value="{{ $item->id }}"
                            {{ (string) $selectedPeriodePengumpulan === (string) $item->id ? 'checked' : '' }}>
                        <label class="btn btn-outline-primary btn-sm px-3" for="{{ $pId }}">
                            {{ $item->nama_periode_pengumpulan_data }}
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- 19. Periode Analisis & Pelaporan Data --}}
            <div class="row mb-3 align-items-center">
                <div class="col-md-3">
                    <label class="form-label fw-semibold mb-0">Periode Analisis &amp; Pelaporan Data</label>
                </div>
                <div class="col-md-9 d-flex flex-wrap gap-2">
                    @foreach ($periodeAnalisis as $item)
                        @php $aId = 'analisis_' . $item->id; @endphp
                        <input type="radio" class="btn-check" name="periode_analisis_data_id"
                            id="{{ $aId }}" value="{{ $item->id }}"
                            {{ (string) $selectedPeriodeAnalisis === (string) $item->id ? 'checked' : '' }}>
                        <label class="btn btn-outline-primary btn-sm px-3" for="{{ $aId }}">
                            {{ $item->nama_periode_analisis_data }}
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- 20. Penyajian Data --}}
            <div class="row mb-3 align-items-center">
                <div class="col-md-3">
                    <label class="form-label fw-semibold mb-0">Penyajian Data</label>
                </div>
                <div class="col-md-9 d-flex flex-wrap gap-2">
                    @foreach ($penyajianData as $item)
                        @php $sId = 'penyajian_' . $item->id; @endphp
                        <input type="radio" class="btn-check" name="penyajian_data_id"
                            id="{{ $sId }}" value="{{ $item->id }}"
                            {{ (string) $selectedPenyajianData === (string) $item->id ? 'checked' : '' }}>
                        <label class="btn btn-outline-primary btn-sm px-3" for="{{ $sId }}">
                            {{ $item->nama_penyajian_data }}
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- 21. Penanggung Jawab --}}
            <div class="row mb-2 align-items-start">
                <div class="col-md-3 pt-1">
                    <label class="form-label fw-semibold mb-0">Penanggung Jawab</label>
                </div>
                <div class="col-md-9">
                    <textarea name="penanggung_jawab" class="form-control" rows="1"
                        placeholder="Jabatan / PIC penanggung jawab indikator...">{{ old('penanggung_jawab', $kamus->penanggung_jawab ?? '') }}</textarea>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ================= TOMBOL SIMPAN ================= --}}
<div class="d-flex justify-content-end gap-2 mb-4">
    <a href="{{ route('master-indikator.index') }}" class="btn btn-light-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
    <button type="submit" class="btn btn-primary px-4">
        <i class="bi bi-check-circle me-1"></i> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Indikator' }}
    </button>
</div>

@push('js')
<script>
    (function () {
        function formatCleanNumJs(val) {
            const num = parseFloat(val);
            if (isNaN(num)) return '0';
            if (Math.abs(num - Math.round(num)) < 0.00001) return String(Math.round(num));
            return String(parseFloat(num.toFixed(2)));
        }

        function isAutoGeneratedTargetPencapaian(val) {
            const s = (val || '').trim();
            if (s === '' || s === '0' || s.includes('%')) return true;
            return /^[≤≥<>=\s]*\d+(\.\d+)?$/.test(s);
        }

        function syncAbsolutTargetState(forceSyncTargetPencapaian) {
            const absInput = document.getElementById('target_absolut_input');
            const absArahRow = document.getElementById('arahTargetAbsolutRow');
            const absArahSelect = document.getElementById('arah_target_absolut');
            const targetPencapaianField = document.getElementById('target_pencapaian_field');

            const raw = absInput ? absInput.value.trim() : '0';
            const num = raw === '' ? 0 : parseFloat(raw);
            const isGtZero = (!isNaN(num) && num > 0);

            if (absArahRow) {
                absArahRow.classList.toggle('d-none', !isGtZero);
            }
            if (absArahSelect && !isGtZero) {
                absArahSelect.value = 'lebih_kecil';
            }

            if (targetPencapaianField && (forceSyncTargetPencapaian || isAutoGeneratedTargetPencapaian(targetPencapaianField.value))) {
                if (!isGtZero) {
                    targetPencapaianField.value = '0';
                } else {
                    const arah = absArahSelect ? absArahSelect.value : 'lebih_kecil';
                    const symbol = (arah === 'lebih_besar') ? '≥' : '≤';
                    targetPencapaianField.value = `${symbol} ${formatCleanNumJs(num)}`;
                }
            }
        }

        function toggleTargetInput() {
            const isAbsolut = (getSelectedTipePengukuran() === 'absolut');
            const arahSelect = document.getElementById('arah_target');
            const single = document.getElementById('target_single');
            const range = document.getElementById('target_range');
            const targetSingle = document.getElementById('target_indikator_input');
            const targetMin = document.querySelector('input[name="target_min"]');
            const targetMax = document.querySelector('input[name="target_max"]');
            const absInput = document.getElementById('target_absolut_input');
            const absArahSelect = document.getElementById('arah_target_absolut');

            if (isAbsolut) {
                // Disable persentase inputs agar tidak konflik name saat submit
                if (arahSelect) {
                    arahSelect.removeAttribute('required');
                    arahSelect.disabled = true;
                }
                if (targetSingle) {
                    targetSingle.removeAttribute('required');
                    targetSingle.disabled = true;
                }
                if (targetMin) {
                    targetMin.removeAttribute('required');
                    targetMin.disabled = true;
                }
                if (targetMax) {
                    targetMax.removeAttribute('required');
                    targetMax.disabled = true;
                }

                // Enable absolut inputs
                if (absInput) {
                    absInput.disabled = false;
                    absInput.setAttribute('required', 'required');
                    if (absInput.value.trim() === '') {
                        absInput.value = '0';
                    }
                }
                if (absArahSelect) {
                    absArahSelect.disabled = false;
                }

                syncAbsolutTargetState(false);
                return;
            }

            // Disable absolut inputs saat mode persentase
            if (absInput) {
                absInput.removeAttribute('required');
                absInput.disabled = true;
            }
            if (absArahSelect) {
                absArahSelect.disabled = true;
            }

            // Enable persentase inputs
            if (arahSelect) {
                arahSelect.disabled = false;
                arahSelect.setAttribute('required', 'required');
            }
            if (targetSingle) targetSingle.disabled = false;
            if (targetMin) targetMin.disabled = false;
            if (targetMax) targetMax.disabled = false;

            const arah = arahSelect ? arahSelect.value : 'lebih_besar';

            if (arah === 'range') {
                single.style.display = 'none';
                range.style.display = 'block';
                targetSingle.removeAttribute('required');
                targetMin.setAttribute('required', 'required');
                targetMax.setAttribute('required', 'required');
            } else {
                single.style.display = 'block';
                range.style.display = 'none';
                targetSingle.setAttribute('required', 'required');
                targetMin.removeAttribute('required');
                targetMax.removeAttribute('required');
            }
        }

        function toggleKategoriDependents() {
            const checkboxes = document.querySelectorAll('.kategori-indikator');
            const imprsWrapper = document.getElementById('kategoriImprsWrapper');
            const imprsSelect = document.getElementById('kategori_id_select');
            const spkWrapper = document.getElementById('namaSpkMouWrapper');

            let isPrioritasRs = false;
            let isKontrak = false;

            checkboxes.forEach(function (cb) {
                if (!cb.checked) return;
                if (cb.value === 'Prioritas RS') {
                    isPrioritasRs = true;
                }
                if (cb.value === 'Mutu Kontrak Klinis' || cb.value === 'Mutu Kontrak Manajemen') {
                    isKontrak = true;
                }
            });

            imprsWrapper.classList.toggle('d-none', !isPrioritasRs);
            if (imprsSelect) {
                if (isPrioritasRs) {
                    imprsSelect.setAttribute('required', 'required');
                } else {
                    imprsSelect.removeAttribute('required');
                }
            }

            spkWrapper.classList.toggle('d-none', !isKontrak);
        }

        function getSelectedTipePengukuran() {
            const checked = document.querySelector('.tipe-pengukuran-radio:checked');
            return checked ? checked.value : 'persentase';
        }

        function syncTipePengukuran(isUserAction) {
            const tipe = getSelectedTipePengukuran();
            const isAbsolut = (tipe === 'absolut');

            const persentaseSection = document.getElementById('persentaseTargetSection');
            const absolutSection = document.getElementById('absolutTargetSection');
            const tipeHint = document.getElementById('tipePengukuranHint');
            const satuanField = document.getElementById('satuan_pengukuran_field');
            const targetPencapaianField = document.getElementById('target_pencapaian_field');

            if (persentaseSection) {
                persentaseSection.classList.toggle('d-none', isAbsolut);
            }
            if (absolutSection) {
                absolutSection.classList.toggle('d-none', !isAbsolut);
            }
            if (satuanField) {
                satuanField.value = isAbsolut ? 'Absolut' : 'Persentase (%)';
            }
            if (tipeHint) {
                tipeHint.textContent = isAbsolut
                    ? 'Pengukuran berbasis jumlah kejadian (tanpa denominator / tanpa %). Standar zero incident = 0.'
                    : 'Pengukuran berbasis rasio Numerator / Denominator × 100%.';
            }

            toggleTargetInput();

            if (isAbsolut) {
                syncAbsolutTargetState(isUserAction);
            } else if (isUserAction && targetPencapaianField && isAutoGeneratedTargetPencapaian(targetPencapaianField.value)) {
                targetPencapaianField.value = '';
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            syncTipePengukuran(false);
            toggleKategoriDependents();

            const arahSelect = document.getElementById('arah_target');
            if (arahSelect) {
                arahSelect.addEventListener('change', toggleTargetInput);
            }

            const absInput = document.getElementById('target_absolut_input');
            if (absInput) {
                absInput.addEventListener('input', function () {
                    syncAbsolutTargetState(false);
                });
                absInput.addEventListener('change', function () {
                    syncAbsolutTargetState(false);
                });
            }

            const absArahSelect = document.getElementById('arah_target_absolut');
            if (absArahSelect) {
                absArahSelect.addEventListener('change', function () {
                    syncAbsolutTargetState(false);
                });
            }

            document.querySelectorAll('.tipe-pengukuran-radio').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    syncTipePengukuran(true);
                });
            });

            document.querySelectorAll('.kategori-indikator').forEach(function (cb) {
                cb.addEventListener('change', toggleKategoriDependents);
            });
        });
    })();
</script>
@endpush
