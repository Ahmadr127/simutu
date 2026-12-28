@extends('layouts.app')

@section('title', 'Edit Profil Indikator')
@section('subtitle', 'Lengkapi atau perbarui narasi dan metodologi pengukuran profil indikator mutu')

@php
    $dimensiSelected = array_map(
        'strval',
        (array) old(
            'dimensi_mutu_id',
            !empty($data->dimensi_mutu_id)
                ? array_values(array_filter(array_map('trim', explode(',', (string) $data->dimensi_mutu_id))))
                : []
        )
    );
    $kategoriSelected = (array) old(
        'kategori_indikator',
        !empty($data->kategori_indikator)
            ? array_values(array_filter(array_map('trim', explode(',', (string) $data->kategori_indikator))))
            : []
    );
    $selectedKategoriImprs = old('kategori_id', $data->kategori_id ?? '');
    $selectedJenisIndikator = old('jenis_indikator_id', $data->jenis_indikator_id ?? '');
    $selectedPeriodePengumpulan = old('periode_pengumpulan_data_id', $data->periode_pengumpulan_data_id ?? '');
    $selectedPeriodeAnalisis = old('periode_analisis_data_id', $data->periode_analisis_data_id ?? '');
    $selectedPenyajianData = old('penyajian_data_id', $data->penyajian_data_id ?? '');
@endphp

@section('content')
    <section id="basic-vertical-layouts">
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

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h5 class="card-title mb-0 fw-bold text-dark">Form Lengkapi / Edit Profil Indikator Mutu</h5>
                    <small class="text-muted">Perubahan dapat disimpan bertahap hingga seluruh elemen profil lengkap.</small>
                </div>
                <a href="{{ route('export.profile', $data->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Pratinjau PDF Profil
                </a>
            </div>

            <div class="card-body pt-4">
                @if (!empty($targetPeriode) && strtolower((string) ($targetPeriode->status ?? '')) !== 'aktif')
                    <div class="alert alert-info border-0 shadow-sm mb-4 d-flex align-items-center gap-2" style="border-radius: 10px;">
                        <i class="bi bi-calendar2-event-fill"></i>
                        <span>
                            Anda sedang melengkapi profil indikator untuk <strong>Periode {{ $targetPeriode->tahun }}</strong>.
                            Perubahan tersimpan khusus untuk periode {{ $targetPeriode->tahun }} dan tidak mengubah profil periode berjalan.
                        </span>
                    </div>
                @endif
                <form action="{{ route('kamus-indikator.update', $data->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="target_periode_id" value="{{ old('target_periode_id', $targetPeriodeId ?? '') }}">

                    <div class="row mb-3 align-items-center">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold mb-0">Judul Indikator</label>
                        </div>
                        <div class="col-md-9">
                            <input type="text" class="form-control bg-light" value="{{ $data->nama_indikator }}" readonly>
                            <input type="hidden" name="indikator_id" value="{{ $data->indikator_id }}">
                        </div>
                    </div>

                    <div class="row mb-3 align-items-center">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold mb-0">Unit</label>
                        </div>
                        <div class="col-md-9">
                            <input type="text" class="form-control bg-light" value="{{ $data->nama_unit ?? '-' }}" readonly>
                        </div>
                    </div>

                    @if (!empty($data->nama_spk_mou))
                        <div class="row mb-3 align-items-center">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold mb-0">Nama SPK / MoU / Mitra</label>
                            </div>
                            <div class="col-md-9">
                                <input type="text" class="form-control bg-light" value="{{ $data->nama_spk_mou }}" readonly>
                            </div>
                        </div>
                    @endif

                    {{-- KATEGORI INDIKATOR --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">
                                Kategori Indikator @if ($isAdminMutu)<span class="text-danger">*</span>@endif
                            </label>
                        </div>
                        <div class="col-md-9">
                            @if ($isAdminMutu)
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach (['Prioritas Unit', 'Nasional', 'Prioritas RS', 'Mutu Kontrak Klinis', 'Mutu Kontrak Manajemen', 'Mutu Unit'] as $kategori)
                                        @php $katId = 'kategori_' . strtolower(str_replace(' ', '_', $kategori)); @endphp
                                        <input type="checkbox"
                                            class="btn-check kategori-indikator"
                                            name="kategori_indikator[]"
                                            id="{{ $katId }}"
                                            value="{{ $kategori }}"
                                            {{ in_array($kategori, $kategoriSelected, true) ? 'checked' : '' }}>
                                        <label class="btn btn-outline-primary btn-sm px-3" for="{{ $katId }}">
                                            {{ $kategori }}
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <div class="d-flex flex-wrap gap-1 mb-1">
                                    @forelse ($kategoriSelected as $kat)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">{{ $kat }}</span>
                                    @empty
                                        <span class="text-muted">-</span>
                                    @endforelse
                                </div>
                                <small class="text-muted">Kategori dan target standar indikator dikelola oleh Tim Mutu pada Master Indikator.</small>
                            @endif
                        </div>
                    </div>

                    @if ($isAdminMutu)
                        <div id="kategoriImprsWrapper" class="row mb-3 align-items-center d-none">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold mb-0">Kategori IMP-RS <span class="text-danger">*</span></label>
                            </div>
                            <div class="col-md-9">
                                <select name="kategori_id" id="kategori_id_select" class="form-select">
                                    <option value="">-- Pilih Kategori IMP-RS --</option>
                                    @foreach ($kategoriImprs as $item)
                                        <option value="{{ $item->id }}"
                                            {{ (string) $selectedKategoriImprs === (string) $item->id ? 'selected' : '' }}>
                                            {{ $item->nama_kategori_imprs }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endif

                    <hr class="my-4">

                    {{-- 1. Dasar Pemikiran --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Dasar Pemikiran</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="dasar_pemikiran" class="form-control" rows="3">{{ old('dasar_pemikiran', $data->dasar_pemikiran) }}</textarea>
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
                                        <input class="form-check-input" type="checkbox"
                                            name="dimensi_mutu_id[]"
                                            value="{{ $d->id }}"
                                            id="dimensi_{{ $d->id }}"
                                            {{ in_array((string) $d->id, $dimensiSelected, true) ? 'checked' : '' }}>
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
                            <textarea name="tujuan" class="form-control" rows="3">{{ old('tujuan', $data->tujuan) }}</textarea>
                        </div>
                    </div>

                    {{-- 4. Definisi Operasional --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Definisi Operasional</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="definisi_operasional" class="form-control" rows="3">{{ old('definisi_operasional', $data->definisi_operasional) }}</textarea>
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
                            @php
                                $satuanMaster = \App\Models\tbl_indikator::satuanLabelFor($data);
                            @endphp
                            <input type="text" name="satuan_pengukuran" class="form-control bg-light"
                                value="{{ $satuanMaster }}" readonly>
                            <small class="text-muted d-block mt-1">
                                Mengikuti Tipe Pengukuran di Master Indikator.
                            </small>
                        </div>
                    </div>

                    {{-- 7. Numerator --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Numerator (Pembilang)</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="numerator" class="form-control" rows="2">{{ old('numerator', $data->numerator) }}</textarea>
                        </div>
                    </div>

                    {{-- 8. Denominator --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Denominator (Penyebut)</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="denominator" class="form-control" rows="2">{{ old('denominator', $data->denominator) }}</textarea>
                        </div>
                    </div>

                    {{-- 9. Target Pencapaian --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Target Pencapaian</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="target_pencapaian" class="form-control" rows="1">{{ old('target_pencapaian', $data->target_pencapaian) }}</textarea>
                        </div>
                    </div>

                    {{-- 10. Kriteria Inklusi --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Kriteria Inklusi</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="kriteria_inklusi" class="form-control" rows="2">{{ old('kriteria_inklusi', $data->kriteria_inklusi) }}</textarea>
                        </div>
                    </div>

                    {{-- 11. Kriteria Eksklusi --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Kriteria Eksklusi</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="kriteria_eksklusi" class="form-control" rows="2">{{ old('kriteria_eksklusi', $data->kriteria_eksklusi) }}</textarea>
                        </div>
                    </div>

                    {{-- 12. Formula --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Formula</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="formula" class="form-control" rows="2">{{ old('formula', $data->formula) }}</textarea>
                        </div>
                    </div>

                    {{-- 13. Metode Pengumpulan Data --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Metode Pengumpulan Data</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="metode_pengumpulan_data" class="form-control" rows="2">{{ old('metode_pengumpulan_data', $data->metode_pengumpulan_data) }}</textarea>
                        </div>
                    </div>

                    {{-- 14. Sumber Data --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Sumber Data</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="sumber_data" class="form-control" rows="2">{{ old('sumber_data', $data->sumber_data) }}</textarea>
                        </div>
                    </div>

                    {{-- 15. Instrumen Pengambilan Data --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Instrumen Pengambilan Data</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="instrumen_pengambilan_data" class="form-control" rows="2">{{ old('instrumen_pengambilan_data', $data->instrumen_pengambilan_data) }}</textarea>
                        </div>
                    </div>

                    {{-- 16. Populasi --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Populasi</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="populasi" class="form-control" rows="2">{{ old('populasi', $data->populasi) }}</textarea>
                        </div>
                    </div>

                    {{-- 17. Sampel --}}
                    <div class="row mb-3 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Sampel</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="sampel" class="form-control" rows="2">{{ old('sampel', $data->sampel) }}</textarea>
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
                    <div class="row mb-4 align-items-start">
                        <div class="col-md-3 pt-1">
                            <label class="form-label fw-semibold mb-0">Penanggung Jawab</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="penanggung_jawab" class="form-control" rows="1"
                                placeholder="Isi penanggung jawab...">{{ old('penanggung_jawab', $data->penanggung_jawab) }}</textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('master-indikator.index', !empty($targetPeriodeId) ? ['periode_id' => $targetPeriodeId] : []) }}" class="btn btn-light-secondary">Kembali</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check-circle me-1"></i> Simpan Profil
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection

@if ($isAdminMutu)
@push('js')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const indikatorCheckbox = document.querySelectorAll('.kategori-indikator');
            const kategoriWrapper = document.getElementById('kategoriImprsWrapper');
            const imprsSelect = document.getElementById('kategori_id_select');

            function toggleKategori() {
                let isPrioritasRS = false;
                indikatorCheckbox.forEach(cb => {
                    if (cb.checked && cb.value === 'Prioritas RS') {
                        isPrioritasRS = true;
                    }
                });
                kategoriWrapper.classList.toggle('d-none', !isPrioritasRS);
                if (imprsSelect) {
                    if (isPrioritasRS) {
                        imprsSelect.setAttribute('required', 'required');
                    } else {
                        imprsSelect.removeAttribute('required');
                    }
                }
            }

            indikatorCheckbox.forEach(cb => {
                cb.addEventListener('change', toggleKategori);
            });

            toggleKategori();
        });
    </script>
@endpush
@endif
