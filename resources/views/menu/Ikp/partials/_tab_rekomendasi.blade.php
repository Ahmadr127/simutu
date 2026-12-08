{{-- Tab 4: Rekomendasi & Tindak Lanjut Tim Mutu + Pilihan Jenis SKP --}}
@php
    $standaloneForm = $standaloneForm ?? false;
    $readonly = !$isTimMutu;
    $skpVal = old('skp_kode', $ikp->skp_kode);
    $rekVal = old('rekomendasi_mutu', $ikp->rekomendasi_mutu);
    $tlVal = old('tindak_lanjut_mutu', $ikp->tindak_lanjut_mutu);
    $skpOptions = $skpList ?? config('ikp.skp', []);
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h5 class="fw-bold text-dark mb-1">Rekomendasi &amp; Tindak Lanjut Tim Mutu</h5>
        <p class="text-muted small mb-0">
            @if ($isTimMutu)
                Tetapkan klasifikasi Sasaran Keselamatan Pasien (SKP), rekomendasi perbaikan, dan tindak lanjut untuk unit terkait.
            @else
                Rekomendasi, tindak lanjut, dan klasifikasi SKP yang ditetapkan oleh Tim Mutu / Komite Keselamatan Pasien (hanya-baca).
            @endif
        </p>
    </div>
    @if ($ikp->rekomendasi_updated_at)
        <span class="badge bg-light text-secondary border fw-normal py-2 px-3" style="font-size: 0.76rem;">
            <i class="bi bi-clock-history me-1"></i>
            Diperbarui {{ $ikp->rekomendasi_updated_at->format('d/m/Y H:i') }}
            @if ($ikp->rekomendasiPengubah)
                oleh <strong class="text-dark">{{ $ikp->rekomendasiPengubah->nama_lengkap ?: $ikp->rekomendasiPengubah->username }}</strong>
            @endif
        </span>
    @endif
</div>

@if ($readonly)
    {{-- Mode Read-Only untuk Unit --}}
    @php
        $hasMutuFollowup = $ikp->skp_kode || $ikp->rekomendasi_mutu || $ikp->tindak_lanjut_mutu;
    @endphp
    @if (!$hasMutuFollowup)
        <div class="alert alert-light border text-center py-4 mb-0" style="border-radius: 10px; background: #f8fafc;">
            <i class="bi bi-hourglass-split fs-3 text-secondary d-block mb-2"></i>
            <div class="fw-semibold text-dark mb-1">Belum Ada Rekomendasi dari Tim Mutu</div>
            <p class="text-muted small mb-0">
                Tim Mutu belum mengisi klasifikasi SKP, rekomendasi, maupun rencana tindak lanjut untuk insiden ini.
            </p>
        </div>
    @else
        <div class="mb-4">
            <label class="form-label fw-bold text-dark mb-2" style="font-size: 0.92rem;">Sasaran Keselamatan Pasien (SKP)</label>
            <div>
                @if ($ikp->skpLabel())
                    <span class="badge px-3 py-2 fw-semibold" style="background: #e6f4f3; color: #007774; border: 1px solid #99d6d2; font-size: 0.84rem;">
                        <i class="bi bi-check2-square me-1"></i> {{ $ikp->skpLabel() }}
                    </span>
                @else
                    <span class="text-muted fst-italic small">Belum ditetapkan Tim Mutu</span>
                @endif
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label fw-bold text-dark mb-2" style="font-size: 0.92rem;">Rekomendasi Tim Mutu</label>
            <div class="p-3 rounded border text-dark" style="background-color: #f8fafc; border-color: #e2e8f0 !important; line-height: 1.7; font-size: 0.92rem;">
                {!! $ikp->rekomendasi_mutu ? nl2br(e(trim($ikp->rekomendasi_mutu))) : '<span class="text-muted fst-italic">Belum diisi oleh Tim Mutu.</span>' !!}
            </div>
        </div>

        <div class="mb-2">
            <label class="form-label fw-bold text-dark mb-2" style="font-size: 0.92rem;">Rencana Tindak Lanjut</label>
            <div class="p-3 rounded border text-dark" style="background-color: #f8fafc; border-color: #e2e8f0 !important; line-height: 1.7; font-size: 0.92rem;">
                {!! $ikp->tindak_lanjut_mutu ? nl2br(e(trim($ikp->tindak_lanjut_mutu))) : '<span class="text-muted fst-italic">Belum diisi oleh Tim Mutu.</span>' !!}
            </div>
        </div>
    @endif
@else
    {{-- Mode Editable untuk Tim Mutu --}}
    @if ($standaloneForm)
        <form action="{{ route('ikp.rekomendasi.save', $ikp) }}" method="POST">
            @csrf
    @endif

    <div class="row g-3">
        <div class="col-md-8 col-lg-7">
            <label class="ikp-field-label" for="skp_kode">
                Jenis Sasaran Keselamatan Pasien (SKP)
            </label>
            <select name="skp_kode" id="skp_kode" class="form-select @error('skp_kode') is-invalid @enderror">
                <option value="">-- Belum Ditentukan (Fallback Mapping Otomatis) --</option>
                @foreach ($skpOptions as $num => $namaSkp)
                    @php $optVal = "SKP {$num}"; @endphp
                    <option value="{{ $optVal }}" {{ $skpVal === $optVal ? 'selected' : '' }}>
                        SKP {{ $num }} &mdash; {{ $namaSkp }}
                    </option>
                @endforeach
                <option value="NON_SKP" {{ $skpVal === 'NON_SKP' ? 'selected' : '' }}>
                    Non-SKP / Lainnya (Tidak terkait langsung SKP 1–6)
                </option>
            </select>
            <div class="form-text small">
                Pilihan SKP di sini menjadi acuan utama pada grafik <strong>Sasaran Keselamatan Pasien (SKP)</strong> di halaman Analisis &amp; Grafik IKP.
            </div>
            @error('skp_kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12">
            <label class="ikp-field-label" for="rekomendasi_mutu">
                Rekomendasi Perbaikan (Tim Mutu)
            </label>
            <textarea name="rekomendasi_mutu" id="rekomendasi_mutu" rows="4"
                      class="form-control @error('rekomendasi_mutu') is-invalid @enderror"
                      placeholder="Tuliskan rekomendasi perbaikan sistem, SOP, pelatihan, atau langkah korektif dari Tim Mutu...">{{ $rekVal }}</textarea>
            @error('rekomendasi_mutu')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12">
            <label class="ikp-field-label" for="tindak_lanjut_mutu">
                Rencana Tindak Lanjut &amp; Evaluasi
            </label>
            <textarea name="tindak_lanjut_mutu" id="tindak_lanjut_mutu" rows="4"
                      class="form-control @error('tindak_lanjut_mutu') is-invalid @enderror"
                      placeholder="Tuliskan rencana tindak lanjut, penanggung jawab, target waktu, dan instruksi bukti yang perlu diunggah unit di Tab Bukti Tindak Lanjut...">{{ $tlVal }}</textarea>
            @error('tindak_lanjut_mutu')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>

    @if ($standaloneForm)
            <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-primary fw-semibold px-4">
                    <i class="bi bi-save me-1"></i> Simpan Rekomendasi &amp; SKP
                </button>
            </div>
        </form>
    @endif
@endif
