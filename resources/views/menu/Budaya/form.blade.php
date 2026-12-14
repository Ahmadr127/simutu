@extends('layouts.app')

@section('title', $mode === 'edit' ? 'Edit Survei Budaya Keselamatan' : 'Input Survei Budaya Keselamatan')
@section('subtitle', 'Pengisian skor hasil survei tahunan per dimensi dan sub-indikator (0–100%)')

@section('content')
<section class="section">
    <div class="mb-3">
        <a href="{{ route('budaya-keselamatan.index') }}" class="text-decoration-none fw-semibold text-secondary d-inline-flex align-items-center gap-1" style="font-size: 0.88rem;">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Budaya Keselamatan</span>
        </a>
    </div>

    <form method="POST"
          action="{{ $mode === 'edit' ? route('budaya-keselamatan.update', $survei) : route('budaya-keselamatan.store') }}">
        @csrf
        @if ($mode === 'edit')
            @method('PUT')
        @endif

        {{-- Informasi Umum Survei --}}
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
            <div class="card-header bg-light border-bottom py-3 px-4">
                <h6 class="mb-0 fw-bold" style="color: #25396f;">Informasi Survei Tahunan</h6>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold text-dark">Tahun Survei <span class="text-danger">*</span></label>
                        <input type="number" name="tahun" class="form-control @error('tahun') is-invalid @enderror"
                               value="{{ old('tahun', $survei->tahun) }}" min="2000" max="2100" required>
                        @error('tahun')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-dark">Versi Kuesioner</label>
                        <input type="text" name="versi_kuesioner" list="versiKuesionerOpts"
                               class="form-control @error('versi_kuesioner') is-invalid @enderror"
                               value="{{ old('versi_kuesioner', $survei->versi_kuesioner) }}"
                               placeholder="Contoh: AHRQ 1.0 / AHRQ 2.0">
                        <datalist id="versiKuesionerOpts">
                            <option value="AHRQ 1.0">
                            <option value="AHRQ 2.0">
                            <option value="SOPS 2.0">
                        </datalist>
                        @error('versi_kuesioner')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-dark">Periode Pelaksanaan</label>
                        <input type="text" name="bulan_pelaksanaan" class="form-control @error('bulan_pelaksanaan') is-invalid @enderror"
                               value="{{ old('bulan_pelaksanaan', $survei->bulan_pelaksanaan) }}" placeholder="Contoh: Juli – Agustus 2027">
                        @error('bulan_pelaksanaan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-dark">Jumlah Responden</label>
                        <input type="number" name="jumlah_responden" class="form-control @error('jumlah_responden') is-invalid @enderror"
                               value="{{ old('jumlah_responden', $survei->jumlah_responden) }}" min="0" placeholder="Contoh: 320">
                        @error('jumlah_responden')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-dark">Catatan &amp; Program Tindak Lanjut Tahun Berikutnya</label>
                        <textarea name="catatan_tindak_lanjut" rows="3" class="form-control @error('catatan_tindak_lanjut') is-invalid @enderror"
                                  placeholder="Tuliskan ringkasan evaluasi dan fokus program perbaikan budaya keselamatan...">{{ old('catatan_tindak_lanjut', $survei->catatan_tindak_lanjut) }}</textarea>
                        @error('catatan_tindak_lanjut')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Skor 5 Dimensi & Sub-Indikator --}}
        @foreach ($dimensiList as $dim)
            <div class="card shadow-sm border-0 mb-3" style="border-radius: 12px;">
                <div class="card-header bg-light border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="mb-0 fw-bold" style="color: #25396f;">{{ $dim->nama }}</h6>
                        @if ($dim->deskripsi)
                            <div class="small text-muted">{{ $dim->deskripsi }}</div>
                        @endif
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <label class="small fw-semibold text-dark mb-0 text-nowrap">Skor Dimensi (%):</label>
                        <input type="number" step="0.01" min="0" max="100"
                               name="dimensi[{{ $dim->id }}]"
                               id="dim_input_{{ $dim->id }}"
                               class="form-control form-control-sm fw-bold text-primary"
                               style="width: 110px;"
                               value="{{ old("dimensi.{$dim->id}", $dimensiScores[$dim->id] ?? '') }}"
                               placeholder="0 - 100">
                        @if ($dim->subIndikator->isNotEmpty())
                            <button type="button" class="btn btn-sm btn-outline-secondary js-calc-avg"
                                    data-dim-id="{{ $dim->id }}" title="Isi otomatis dari rata-rata sub-indikator">
                                Rata-rata
                            </button>
                        @endif
                    </div>
                </div>
                <div class="card-body px-4 py-3">
                    @if ($dim->subIndikator->isNotEmpty())
                        <div class="row g-3 mb-3">
                            @foreach ($dim->subIndikator as $sub)
                                <div class="col-md-4">
                                    <label class="form-label small text-secondary fw-semibold mb-1">{{ $sub->nama }}</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" step="0.01" min="0" max="100"
                                               name="sub[{{ $sub->id }}]"
                                               class="form-control js-sub-input-{{ $dim->id }}"
                                               value="{{ old("sub.{$sub->id}", $subScores[$sub->id] ?? '') }}"
                                               placeholder="0 - 100">
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <div>
                        <label class="form-label small text-secondary fw-semibold mb-1">
                            Catatan Analisis / Key Insights {{ $dim->nama }} (opsional, 1 poin per baris)
                        </label>
                        <textarea name="dimensi_catatan[{{ $dim->id }}]" rows="3" class="form-control form-control-sm"
                                  placeholder="Tuliskan poin analisis penting untuk dimensi ini...">{{ old("dimensi_catatan.{$dim->id}", $dimensiCatatan[$dim->id] ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        @endforeach

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('budaya-keselamatan.index') }}" class="btn btn-outline-secondary px-4">Batal</a>
            <button type="submit" class="btn btn-primary fw-semibold px-4">
                <i class="bi bi-save me-1"></i> {{ $mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Survei Tahunan' }}
            </button>
        </div>
    </form>
</section>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-calc-avg').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const dimId = this.getAttribute('data-dim-id');
            const subInputs = document.querySelectorAll(`.js-sub-input-${dimId}`);
            const vals = [];
            subInputs.forEach(inp => {
                const v = parseFloat(inp.value);
                if (!Number.isNaN(v)) vals.push(v);
            });
            const target = document.getElementById(`dim_input_${dimId}`);
            if (target && vals.length > 0) {
                const avg = vals.reduce((a, b) => a + b, 0) / vals.length;
                target.value = avg.toFixed(2);
            }
        });
    });
});
</script>
@endpush
