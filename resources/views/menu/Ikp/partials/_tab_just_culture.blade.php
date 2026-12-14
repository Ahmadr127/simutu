{{-- Tab 5: Formulir Evaluasi Just Culture RS Azra (Bagian I-VI, Khusus Tim Mutu) --}}
@php
    $standaloneForm = $standaloneForm ?? false;
    $suffix = $standaloneForm ? 'show' : 'edit';
    $jcConfig = $justCultureConfig ?? \App\Http\Controllers\Ikp\IkpController::justCultureConfig();
    $savedJc = is_array($ikp->just_culture_data) ? $ikp->just_culture_data : [];

    $defaultNomor = 'IKP-' . str_pad((string) ($ikp->id ?? 0), 4, '0', STR_PAD_LEFT) . '/' . ($ikp->tgl_waktu_insiden?->format('Y') ?? now()->format('Y'));
    $defaultDeskripsi = trim(
        ($ikp->insiden ?: '')
        . ($ikp->kronologis ? "\n" . $ikp->kronologis : '')
    );

    $jcNomor = old('just_culture_data.nomor_laporan', $savedJc['nomor_laporan'] ?? $defaultNomor);
    $jcTglEvaluasi = old('just_culture_data.tanggal_evaluasi', $savedJc['tanggal_evaluasi'] ?? now()->format('Y-m-d'));
    $jcTimEvaluator = old('just_culture_data.tim_evaluator', $savedJc['tim_evaluator'] ?? '');
    $jcDeskripsi = old('just_culture_data.deskripsi_insiden', $savedJc['deskripsi_insiden'] ?? $defaultDeskripsi);

    $jcKunci = old('just_culture_data.pertanyaan_kunci', $savedJc['pertanyaan_kunci'] ?? []);
    $jcPendukung = old('just_culture_data.pertanyaan_pendukung', $savedJc['pertanyaan_pendukung'] ?? []);

    $jcRingkasan = old('just_culture_data.ringkasan_temuan', $savedJc['ringkasan_temuan'] ?? $ikp->just_culture_kesimpulan ?? '');
    $jcKategori = old('just_culture_kategori', $ikp->just_culture_kategori ?? ($savedJc['kategori_perilaku'] ?? ''));
    $jcGrayArea = old('just_culture_data.penjelasan_gray_area', $savedJc['penjelasan_gray_area'] ?? '');

    $jcRespInd = old('just_culture_data.respons_individu', $savedJc['respons_individu'] ?? []);
    $jcRespSis = old('just_culture_data.respons_sistem', $savedJc['respons_sistem'] ?? '');

    $savedPengesahan = is_array($savedJc['pengesahan'] ?? null) ? $savedJc['pengesahan'] : [];
    $pengesahanDefs = [
        'mengetahui_2' => [
            'slot' => 'Mengetahui 2',
            'legacy_key' => 'ketua_2',
            'placeholder_jabatan' => 'Jabatan / Unit...',
        ],
        'mengetahui_1' => [
            'slot' => 'Mengetahui 1',
            'legacy_key' => 'ketua_1',
            'placeholder_jabatan' => 'Jabatan / Unit...',
        ],
        'dibuat_oleh' => [
            'slot' => 'Dibuat oleh',
            'legacy_key' => 'kepala_unit',
            'placeholder_jabatan' => 'Jabatan / Unit...',
        ],
    ];

    $jcEvalInitial = \App\Http\Controllers\Ikp\IkpController::evaluateJustCultureDecisionTree(is_array($jcKunci) ? $jcKunci : []);
    $modalId = 'modalPanduanJustCulture_' . $suffix;
    $wrapId = 'jcFormWrap_' . $suffix;
@endphp

<div id="{{ $wrapId }}">
    {{-- Header Aksi Tab 5 --}}
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h5 class="fw-bold text-dark mb-0">Formulir Evaluasi Just Culture — Rumah Sakit Azra</h5>
            </div>
            <p class="text-muted small mb-0">
                Evaluasi perilaku berbasis <em>Decision Tree</em> (bukan <em>scoring system</em>) mengacu pada Algoritme Just Culture RS Azra. Tidak terlihat oleh akun Unit.
            </p>
            @if ($ikp->just_culture_updated_at)
                <div class="text-muted mt-1" style="font-size: 0.76rem;">
                    <i class="bi bi-clock-history me-1"></i>
                    Terakhir diperbarui:
                    <strong>{{ $ikp->just_culture_updated_at->format('d/m/Y H:i') }} WIB</strong>
                    @if ($ikp->justCulturePengubah)
                        oleh <strong>{{ $ikp->justCulturePengubah->nama_lengkap ?: $ikp->justCulturePengubah->username }}</strong>
                    @endif
                </div>
            @endif
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-primary fw-semibold"
                    data-bs-toggle="modal" data-bs-target="#{{ $modalId }}">
                <i class="bi bi-book me-1"></i> Panduan Algoritme Just Culture (7 Langkah)
            </button>
            @if ($ikp->exists)
                <a href="{{ route('ikp.just-culture.pdf', $ikp) }}" target="_blank"
                   class="btn btn-sm btn-danger fw-semibold">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF Just Culture
                </a>
            @endif
        </div>
    </div>

    {{-- Petunjuk Penggunaan Formulir --}}
    <div class="alert alert-light border mb-4 py-2 px-3" style="border-radius: 10px; background: #f8fafc; border-color: #cbd5e1 !important;">
        <div class="fw-bold text-dark small mb-1">
            <i class="bi bi-info-circle-fill text-primary me-1"></i> Petunjuk Penggunaan Formulir
        </div>
        <div class="small text-secondary">
            Formulir ini adalah <strong>DECISION TREE (pohon keputusan)</strong>, bukan <em>scoring system</em>. Pertanyaan dibagi menjadi:
            <strong>(1) Pertanyaan Kunci (Q1–Q3)</strong>: menentukan alur keputusan utama;
            <strong>(2) Pertanyaan Pendukung</strong>: membantu memahami konteks, bukan menentukan kategori.
        </div>
    </div>

    @if ($standaloneForm)
        <form action="{{ route('ikp.just-culture.save', $ikp) }}" method="POST">
            @csrf
    @endif

    {{-- HEADER & BAGIAN I: RINGKASAN INSIDEN --}}
    <div class="border rounded-3 p-3 mb-4" style="border-color: #e2e8f0 !important; background: #ffffff;">
        <div class="fw-bold text-dark mb-3 pb-2 border-bottom" style="font-size: 0.92rem; color: #25396f !important;">
            BAGIAN I: RINGKASAN INSIDEN &amp; IDENTITAS EVALUASI
        </div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="ikp-field-label" for="jc_nomor_{{ $suffix }}">Nomor Laporan Insiden</label>
                <input type="text" name="just_culture_data[nomor_laporan]" id="jc_nomor_{{ $suffix }}"
                       class="form-control form-control-sm" value="{{ $jcNomor }}"
                       placeholder="Contoh: IKP-0001/{{ now()->format('Y') }}">
            </div>
            <div class="col-md-4">
                <label class="ikp-field-label">Tanggal Insiden</label>
                <input type="text" class="form-control form-control-sm bg-light" readonly
                       value="{{ $ikp->tgl_waktu_insiden ? $ikp->tgl_waktu_insiden->format('d/m/Y H:i') . ' WIB' : '-' }}">
            </div>
            <div class="col-md-4">
                <label class="ikp-field-label">Unit / Instalasi</label>
                <input type="text" class="form-control form-control-sm bg-light" readonly
                       value="{{ $ikp->unit?->nama_unit ?? '-' }}">
            </div>
            <div class="col-md-4">
                <label class="ikp-field-label" for="jc_tgl_eval_{{ $suffix }}">Tanggal Evaluasi</label>
                <input type="date" name="just_culture_data[tanggal_evaluasi]" id="jc_tgl_eval_{{ $suffix }}"
                       class="form-control form-control-sm" value="{{ $jcTglEvaluasi }}">
            </div>
            <div class="col-md-8">
                <label class="ikp-field-label" for="jc_evaluator_{{ $suffix }}">Tim Evaluator</label>
                <input type="text" name="just_culture_data[tim_evaluator]" id="jc_evaluator_{{ $suffix }}"
                       class="form-control form-control-sm" value="{{ $jcTimEvaluator }}"
                       placeholder="Contoh: Komite PMKP, Kepala Instalasi, Komite Keperawatan / Medik">
            </div>
            <div class="col-12">
                <label class="ikp-field-label" for="jc_deskripsi_{{ $suffix }}">Deskripsi Singkat Insiden</label>
                <textarea name="just_culture_data[deskripsi_insiden]" id="jc_deskripsi_{{ $suffix }}" rows="3"
                          class="form-control form-control-sm"
                          placeholder="Ringkasan singkat insiden yang dievaluasi...">{{ $jcDeskripsi }}</textarea>
            </div>
        </div>
    </div>

    {{-- BAGIAN II: DECISION TREE - PERTANYAAN KUNCI (Q1-Q3) --}}
    <div class="border rounded-3 p-3 mb-4" style="border-color: #e2e8f0 !important; background: #ffffff;">
        <div class="fw-bold text-dark mb-2 pb-2 border-bottom" style="font-size: 0.92rem; color: #25396f !important;">
            BAGIAN II: DECISION TREE &mdash; PERTANYAAN KUNCI (Q1&ndash;Q3)
        </div>

        <div class="table-responsive mb-3">
            <table class="table table-bordered align-middle mb-0" style="font-size: 0.86rem;">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 55px;">Q</th>
                        <th>Pertanyaan Kunci</th>
                        <th class="text-center" style="width: 175px;">Jawaban</th>
                        <th style="width: 205px;">Arah Keputusan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($jcConfig['pertanyaan_kunci'] as $qKey => $qDef)
                        @php $ans = is_array($jcKunci) ? ($jcKunci[$qKey] ?? '') : ''; @endphp
                        <tr class="jc-kunci-row" data-q="{{ $qKey }}">
                            <td class="text-center fw-bold" style="color: #25396f;">{{ $qDef['kode'] }}</td>
                            <td class="fw-semibold text-dark">{{ $qDef['pertanyaan'] }}</td>
                            <td class="text-center">
                                <div class="d-inline-flex align-items-center gap-3">
                                    @foreach (['ya' => 'YA', 'tidak' => 'TIDAK'] as $val => $lbl)
                                        @php $radId = "jc_kunci_{$qKey}_{$val}_{$suffix}"; @endphp
                                        <div class="form-check form-check-inline m-0">
                                            <input class="form-check-input jc-kunci-radio" type="radio"
                                                   data-q="{{ $qKey }}"
                                                   name="just_culture_data[pertanyaan_kunci][{{ $qKey }}]"
                                                   id="{{ $radId }}" value="{{ $val }}"
                                                   {{ $ans === $val ? 'checked' : '' }}>
                                            <label class="form-check-label fw-bold small text-dark" for="{{ $radId }}">{{ $lbl }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td class="small">
                                <div class="text-success fw-semibold">{{ $qDef['arah_ya'] }}</div>
                                <div class="text-secondary">{{ $qDef['arah_tidak'] }}</div>
                                <div class="jc-row-hint small text-muted mt-1" style="display: none;"></div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Banner Rekomendasi Real-Time Decision Tree --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 p-3 rounded-3 border jc-decision-banner"
             style="background: #f8fafc; border-color: #cbd5e1 !important;">
            <div>
                <div class="small fw-bold text-uppercase jc-decision-kicker" style="letter-spacing: 0.4px; font-size: 0.72rem; color: #475569;">
                    Rekomendasi Otomatis Decision Tree (Q1&ndash;Q3)
                </div>
                <div class="mt-2 d-flex flex-wrap align-items-center gap-2">
                    <span class="badge px-3 py-2 fw-bold jc-decision-badge" style="display: none; font-size: 0.8rem;"></span>
                    <span class="fw-semibold jc-decision-text" style="font-size: 0.86rem; color: #64748b;">
                        Jawab Pertanyaan Kunci Q1&ndash;Q3 untuk melihat rekomendasi otomatis.
                    </span>
                </div>
            </div>
            <div class="flex-shrink-0">
                <button type="button" class="btn btn-sm btn-success fw-semibold px-3 jc-apply-rec-btn" style="display: none;">
                    <i class="bi bi-check2-circle me-1"></i> Terapkan ke Kategori Final
                </button>
            </div>
        </div>
    </div>

    {{-- BAGIAN III: PERTANYAAN PENDUKUNG (UNTUK KONTEKS) --}}
    <div class="border rounded-3 p-3 mb-4" style="border-color: #e2e8f0 !important; background: #ffffff;">
        <div class="fw-bold text-dark mb-1" style="font-size: 0.92rem; color: #25396f !important;">
            BAGIAN III: PERTANYAAN PENDUKUNG (Untuk Konteks)
        </div>
        <p class="small text-muted fst-italic mb-3">
            Catatan: Pertanyaan di bawah ini membantu memahami konteks, tetapi <strong>TIDAK</strong> mengubah kesimpulan jika Q1&ndash;Q3 sudah jelas.
        </p>

        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="table-light">
                    <tr>
                        <th>Pertanyaan Pendukung</th>
                        <th class="text-center" style="width: 85px;">YA</th>
                        <th class="text-center" style="width: 85px;">TIDAK</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($jcConfig['pertanyaan_pendukung'] as $grpKey => $group)
                        <tr style="background: #f1f5f9;">
                            <td colspan="3" class="fw-bold text-dark text-center py-2">
                                {{ $group['judul'] }}
                            </td>
                        </tr>
                        @foreach ($group['items'] as $pKey => $pLabel)
                            @php $pAns = is_array($jcPendukung) ? ($jcPendukung[$pKey] ?? '') : ''; @endphp
                            <tr>
                                <td class="text-dark px-3 py-2">{{ $pLabel }}</td>
                                <td class="text-center">
                                    <input class="form-check-input" type="radio"
                                           name="just_culture_data[pertanyaan_pendukung][{{ $pKey }}]"
                                           id="jc_p_{{ $pKey }}_ya_{{ $suffix }}" value="ya"
                                           {{ $pAns === 'ya' ? 'checked' : '' }}>
                                </td>
                                <td class="text-center">
                                    <input class="form-check-input" type="radio"
                                           name="just_culture_data[pertanyaan_pendukung][{{ $pKey }}]"
                                           id="jc_p_{{ $pKey }}_tidak_{{ $suffix }}" value="tidak"
                                           {{ $pAns === 'tidak' ? 'checked' : '' }}>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- BAGIAN IV: KESIMPULAN & DISKUSI KOMITE --}}
    <div class="border rounded-3 p-3 mb-4" style="border-color: #e2e8f0 !important; background: #ffffff;">
        <div class="fw-bold text-dark mb-3 pb-2 border-bottom" style="font-size: 0.92rem; color: #25396f !important;">
            BAGIAN IV: KESIMPULAN &amp; DISKUSI KOMITE
        </div>

        <div class="mb-3">
            <label class="ikp-field-label" for="jc_ringkasan_{{ $suffix }}">Ringkasan Temuan Komite</label>
            <textarea name="just_culture_data[ringkasan_temuan]" id="jc_ringkasan_{{ $suffix }}" rows="3"
                      class="form-control form-control-sm"
                      placeholder="Tuliskan ringkasan hasil pembahasan dan temuan komite...">{{ $jcRingkasan }}</textarea>
        </div>

        <div class="mb-3">
            <label class="ikp-field-label d-block">Kategori Perilaku Final (pilih satu)</label>
            <div class="row g-2">
                @foreach ($jcConfig['kategori'] as $katKey => $kat)
                    @php
                        $katId = "jc_kat_{$katKey}_{$suffix}";
                        $isChecked = $jcKategori === $katKey;
                    @endphp
                    <div class="col-md-4">
                        <label class="d-flex align-items-start gap-2 p-3 rounded border h-100 jc-kat-card"
                               for="{{ $katId }}"
                               data-kat="{{ $katKey }}"
                               data-bg="{{ $kat['badge_bg'] }}"
                               data-border="{{ $kat['border_color'] }}"
                               style="cursor: pointer; background: {{ $isChecked ? $kat['badge_bg'] : '#ffffff' }}; border-color: {{ $isChecked ? $kat['border_color'] : '#e2e8f0' }} !important;">
                            <input class="form-check-input mt-1 flex-shrink-0 jc-kat-radio" type="radio"
                                   name="just_culture_kategori"
                                   id="{{ $katId }}" value="{{ $katKey }}"
                                   style="margin-left: 0; float: none;"
                                   {{ $isChecked ? 'checked' : '' }}>
                            <div>
                                <div class="fw-bold" style="font-size: 0.86rem; color: {{ $kat['badge_color'] }};">
                                    {{ $kat['label'] }}
                                </div>
                                <div class="small text-muted mt-1">{{ $kat['deskripsi'] }}</div>
                            </div>
                        </label>
                    </div>
                @endforeach
            </div>
        </div>

        <div>
            <label class="ikp-field-label" for="jc_gray_area_{{ $suffix }}">
                Penjelasan Keputusan (Jika <em>Gray Area</em>)
            </label>
            <textarea name="just_culture_data[penjelasan_gray_area]" id="jc_gray_area_{{ $suffix }}" rows="3"
                      class="form-control form-control-sm"
                      placeholder="Isi alasan pertimbangan komite apabila hasil berada di Gray Area (mis. Q1 = YA tetapi Q2 = TIDAK)...">{{ $jcGrayArea }}</textarea>
        </div>
    </div>

    {{-- BAGIAN V: RESPONS YANG DIREKOMENDASIKAN --}}
    <div class="border rounded-3 p-3 mb-4" style="border-color: #e2e8f0 !important; background: #ffffff;">
        <div class="fw-bold text-dark mb-3 pb-2 border-bottom" style="font-size: 0.92rem; color: #25396f !important;">
            BAGIAN V: RESPONS YANG DIREKOMENDASIKAN
        </div>

        <div class="mb-3">
            <label class="ikp-field-label d-block">Respons untuk Individu</label>
            <div class="row g-2 p-3 rounded border" style="background: #fafbfc; border-color: #e2e8f0 !important;">
                @foreach ($jcConfig['respons_individu'] as $rKey => $rLabel)
                    @php $cbId = "jc_ri_{$rKey}_{$suffix}"; @endphp
                    <div class="col-md-6 col-lg-4">
                        <div class="form-check m-0">
                            <input class="form-check-input" type="checkbox"
                                   name="just_culture_data[respons_individu][]"
                                   id="{{ $cbId }}" value="{{ $rKey }}"
                                   {{ is_array($jcRespInd) && in_array($rKey, $jcRespInd, true) ? 'checked' : '' }}>
                            <label class="form-check-label small text-dark" for="{{ $cbId }}">{{ $rLabel }}</label>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div>
            <label class="ikp-field-label" for="jc_resp_sistem_{{ $suffix }}">Respons untuk Sistem</label>
            <textarea name="just_culture_data[respons_sistem]" id="jc_resp_sistem_{{ $suffix }}" rows="3"
                      class="form-control form-control-sm"
                      placeholder="Perbaikan SOP, redesign alur kerja, penambahan safeguard, evaluasi beban kerja/shift, dll...">{{ $jcRespSis }}</textarea>
        </div>
    </div>

    {{-- BAGIAN VI: PENGESAHAN --}}
    <div class="border rounded-3 p-3 mb-3" style="border-color: #e2e8f0 !important; background: #ffffff;">
        <div class="fw-bold text-dark mb-3 pb-2 border-bottom" style="font-size: 0.92rem; color: #25396f !important;">
            BAGIAN VI: PENGESAHAN (UNTUK CETAK PDF)
        </div>
        <div class="row g-3">
            @foreach ($pengesahanDefs as $pKey => $pMeta)
                @php
                    $legacyKey = $pMeta['legacy_key'] ?? null;
                    $pRow = $savedPengesahan[$pKey] ?? ($legacyKey ? ($savedPengesahan[$legacyKey] ?? []) : []);
                    $valJab = old("just_culture_data.pengesahan.{$pKey}.jabatan", $pRow['jabatan'] ?? '');
                    $valNama = old("just_culture_data.pengesahan.{$pKey}.nama", $pRow['nama'] ?? '');
                    $valTgl = old("just_culture_data.pengesahan.{$pKey}.tanggal", $pRow['tanggal'] ?? '');
                @endphp
                <div class="col-md-4">
                    <div class="p-3 rounded border h-100" style="background: #fafbfc; border-color: #e2e8f0 !important;">
                        <div class="fw-bold text-dark mb-2 pb-1 border-bottom" style="font-size: 0.86rem; color: #25396f !important;">{{ $pMeta['slot'] }}</div>
                        <div class="mb-2">
                            <label class="form-label small text-muted mb-1">Nama</label>
                            <input type="text" name="just_culture_data[pengesahan][{{ $pKey }}][nama]"
                                   class="form-control form-control-sm" value="{{ $valNama }}"
                                   placeholder="Nama lengkap &amp; gelar">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small text-muted mb-1">Jabatan</label>
                            <input type="text" name="just_culture_data[pengesahan][{{ $pKey }}][jabatan]"
                                   class="form-control form-control-sm" value="{{ $valJab }}"
                                   placeholder="{{ $pMeta['placeholder_jabatan'] }}">
                        </div>
                        <div>
                            <label class="form-label small text-muted mb-1">Tanggal</label>
                            <input type="date" name="just_culture_data[pengesahan][{{ $pKey }}][tanggal]"
                                   class="form-control form-control-sm" value="{{ $valTgl }}">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @if ($standaloneForm)
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top">
                @if ($ikp->exists)
                    <a href="{{ route('ikp.just-culture.pdf', $ikp) }}" target="_blank"
                       class="btn btn-outline-danger fw-semibold">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF Just Culture
                    </a>
                @else
                    <span></span>
                @endif
                <button type="submit" class="btn btn-primary fw-semibold px-4">
                    <i class="bi bi-save me-1"></i> Simpan Evaluasi Just Culture
                </button>
            </div>
        </form>
    @endif
</div>

{{-- MODAL PANDUAN ALGORITME JUST CULTURE RS AZRA (7 LANGKAH — HALAMAN 1-2 PDF) --}}
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="border-radius: 14px;">
            <div class="modal-header border-bottom" style="background: #f8fafc;">
                <div>
                    <h5 class="modal-title fw-bold" style="color: #25396f;">
                        Algoritme Just Culture Rumah Sakit Azra (7 Langkah)
                    </h5>
                    <div class="small text-muted">Referensi cepat evaluator sebelum mengisi Formulir Evaluasi Just Culture</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-column gap-3">
                    @foreach ($jcConfig['algoritme_7_langkah'] as $step)
                        <div class="p-3 rounded-3 border" style="background: #ffffff; border-color: #e2e8f0 !important;">
                            <div class="fw-bold text-dark mb-1" style="font-size: 0.9rem; color: #25396f !important;">
                                {{ $step['judul'] }}
                            </div>
                            @if (!empty($step['subjudul']))
                                <div class="small fw-semibold text-secondary mb-1">{{ $step['subjudul'] }}</div>
                            @endif
                            <ul class="mb-0 ps-3 small text-dark">
                                @foreach ($step['butir'] as $line)
                                    <li class="mb-1">{{ $line }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const wrap = document.getElementById(@json($wrapId));
    if (!wrap) return;

    const katMeta = @json($jcConfig['kategori']);
    const banner = wrap.querySelector('.jc-decision-banner');
    const kickerEl = wrap.querySelector('.jc-decision-kicker');
    const textEl = wrap.querySelector('.jc-decision-text');
    const badgeEl = wrap.querySelector('.jc-decision-badge');
    const applyBtn = wrap.querySelector('.jc-apply-rec-btn');
    const kickerTone = {
        human_error: '#065f46',
        at_risk: '#854d0e',
        reckless: '#991b1b',
    };
    let currentRec = null;

    function getAnswer(q) {
        const checked = wrap.querySelector(`.jc-kunci-radio[data-q="${q}"]:checked`);
        return checked ? checked.value : '';
    }

    function updateRowStates(q1, q2) {
        const rowQ2 = wrap.querySelector('.jc-kunci-row[data-q="q2"]');
        const rowQ3 = wrap.querySelector('.jc-kunci-row[data-q="q3"]');
        const hintQ2 = rowQ2 ? rowQ2.querySelector('.jc-row-hint') : null;
        const hintQ3 = rowQ3 ? rowQ3.querySelector('.jc-row-hint') : null;

        if (rowQ2 && hintQ2) {
            if (q1 === 'tidak') {
                rowQ2.style.opacity = '0.55';
                hintQ2.textContent = 'Lewati Q2 (karena Q1 = TIDAK -> langsung ke Q3).';
                hintQ2.style.display = 'block';
            } else {
                rowQ2.style.opacity = '1';
                hintQ2.style.display = 'none';
            }
        }

        if (rowQ3 && hintQ3) {
            if (q1 === 'ya' && q2 === 'ya') {
                rowQ3.style.opacity = '0.55';
                hintQ3.textContent = 'Keputusan sudah jelas di Q2 (HUMAN ERROR).';
                hintQ3.style.display = 'block';
            } else {
                rowQ3.style.opacity = '1';
                hintQ3.style.display = 'none';
            }
        }
    }

    function evaluate() {
        const q1 = getAnswer('q1');
        const q2 = getAnswer('q2');
        const q3 = getAnswer('q3');
        updateRowStates(q1, q2);

        let rec = null;
        let msg = 'Jawab Pertanyaan Kunci Q1–Q3 untuk melihat rekomendasi otomatis.';

        if (q1 === 'ya') {
            if (q2 === 'ya') {
                rec = 'human_error';
                msg = '';
            } else if (q2 === 'tidak') {
                if (q3 === 'ya') {
                    rec = 'reckless';
                    msg = 'Gray Area — pertimbangkan penjelasan komite';
                } else if (q3 === 'tidak') {
                    rec = 'at_risk';
                    msg = 'Gray Area — pertimbangkan penjelasan komite';
                } else {
                    msg = 'Lanjutkan ke Q3 untuk menentukan rekomendasi (Gray Area).';
                }
            } else {
                msg = 'Lanjutkan ke Q2 (Substitution Test).';
            }
        } else if (q1 === 'tidak') {
            if (q3 === 'ya') {
                rec = 'reckless';
                msg = '';
            } else if (q3 === 'tidak') {
                rec = 'at_risk';
                msg = '';
            } else {
                msg = 'Lanjutkan ke Q3 untuk menentukan rekomendasi.';
            }
        }

        currentRec = rec;

        if (rec && katMeta[rec]) {
            const m = katMeta[rec];
            const toneColor = kickerTone[rec] || m.badge_color;
            if (banner) {
                banner.style.background = m.badge_bg;
                banner.style.borderColor = m.border_color;
            }
            if (kickerEl) {
                kickerEl.style.color = toneColor;
            }
            if (badgeEl) {
                badgeEl.textContent = m.label;
                badgeEl.style.background = m.badge_color;
                badgeEl.style.color = '#ffffff';
                badgeEl.style.display = 'inline-block';
            }
            if (textEl) {
                textEl.textContent = msg;
                textEl.style.color = toneColor;
                textEl.style.display = msg ? 'inline' : 'none';
            }
            if (applyBtn) {
                applyBtn.style.display = 'inline-flex';
            }
        } else {
            if (banner) {
                banner.style.background = '#f8fafc';
                banner.style.borderColor = '#cbd5e1';
            }
            if (kickerEl) {
                kickerEl.style.color = '#475569';
            }
            if (badgeEl) badgeEl.style.display = 'none';
            if (textEl) {
                textEl.textContent = msg;
                textEl.style.color = '#64748b';
                textEl.style.display = 'inline';
            }
            if (applyBtn) applyBtn.style.display = 'none';
        }
    }

    function refreshKatCards() {
        wrap.querySelectorAll('.jc-kat-card').forEach(card => {
            const radio = card.querySelector('.jc-kat-radio');
            if (radio && radio.checked) {
                card.style.background = card.dataset.bg;
                card.style.borderColor = card.dataset.border;
            } else {
                card.style.background = '#ffffff';
                card.style.borderColor = '#e2e8f0';
            }
        });
    }

    wrap.querySelectorAll('.jc-kunci-radio').forEach(r => r.addEventListener('change', evaluate));
    wrap.querySelectorAll('.jc-kat-radio').forEach(r => r.addEventListener('change', refreshKatCards));

    if (applyBtn) {
        applyBtn.addEventListener('click', function () {
            if (!currentRec) return;
            const target = wrap.querySelector(`.jc-kat-radio[value="${currentRec}"]`);
            if (target) {
                target.checked = true;
                refreshKatCards();
            }
        });
    }

    evaluate();
    refreshKatCards();
})();
</script>
