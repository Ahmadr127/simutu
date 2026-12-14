{{-- Tab Usulan Risk Register (Form + 8 Jenis Risiko + Filter Multi-Bulan + Export PDF) --}}
@php
    $currentYear = \App\Services\PeriodeLockService::getActiveYear();
    $nextYear = $currentYear + 1;
    $currentMonth = (int) now()->month;
    $bulanSingkat = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agt',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $namaBulanLengkap = \App\Models\ManajemenRisiko\RiskProposal::NAMA_BULAN;
    $jenisRisikoList = $jenisRisikoList ?? \App\Models\ManajemenRisiko\RiskProposal::JENIS_RISIKO_DESCRIPTIONS;
    $usulanSelectedMonths = $usulanSelectedMonths ?? [];
    $usulanSelectedTahun = $usulanSelectedTahun ?? null;
    $usulanSelectedJenis = $usulanSelectedJenis ?? '';

    $usulanStatusStyle = [
        'diajukan' => ['label' => 'Diajukan', 'style' => 'background:#fef3c7; color:#92400e; border:1px solid #fde68a;'],
        'diterima' => ['label' => 'Diterima', 'style' => 'background:#dcfce7; color:#166534; border:1px solid #bbf7d0;'],
        'ditolak'  => ['label' => 'Ditolak',  'style' => 'background:#fee2e2; color:#991b1b; border:1px solid #fecaca;'],
    ];

    $selM = $usulanSelectedMonths;
    $uPreset = match (true) {
        empty($selM) => 'all',
        $selM === [1,2,3] => 'q1',
        $selM === [4,5,6] => 'q2',
        $selM === [7,8,9] => 'q3',
        $selM === [10,11,12] => 'q4',
        default => 'custom',
    };
    $uBulanBtnLabel = match ($uPreset) {
        'all' => 'Semua Bulan',
        'q1' => 'Q1 (Jan–Mar)',
        'q2' => 'Q2 (Apr–Jun)',
        'q3' => 'Q3 (Jul–Sep)',
        'q4' => 'Q4 (Okt–Des)',
        default => count($selM) <= 3
            ? implode(', ', array_map(fn ($m) => $bulanSingkat[$m], $selM))
            : count($selM) . ' Bulan Dipilih',
    };

    $exportParams = array_filter([
        'usulan_tahun' => $usulanSelectedTahun,
        'usulan_bulan' => !empty($selM) ? implode(',', $selM) : null,
        'usulan_jenis' => $usulanSelectedJenis !== '' ? $usulanSelectedJenis : null,
        'status_usulan' => request('status_usulan'),
    ]);
@endphp

<div class="row g-4">
    {{-- Form Pengajuan Usulan Risk Register Baru --}}
    <div class="col-12 col-lg-5">
        <div class="card shadow-sm border-0" style="border-radius: 12px;">
            <div class="card-header bg-light border-bottom py-3 px-4">
                <h6 class="mb-0 fw-bold" style="color: #25396f;">
                    <i class="bi bi-plus-circle me-1 text-success"></i> Ajukan Usulan Risk Register Baru
                </h6>
                <div class="small text-muted mt-1">
                    Unit kerja maupun SPI dapat mengusulkan risiko baru secara bulanan untuk tinjauan Komite Mutu.
                </div>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('manajemen-risiko.usulan.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3">
                        <div class="col-6 col-md-5">
                            <label class="form-label small fw-semibold text-dark">Tahun Usulan <span class="text-danger">*</span></label>
                            <select name="tahun_usulan" class="form-select form-select-sm @error('tahun_usulan') is-invalid @enderror" required>
                                <option value="{{ $currentYear }}" {{ (int) old('tahun_usulan', $nextYear) === (int) $currentYear ? 'selected' : '' }}>
                                    {{ $currentYear }} (Tahun Berjalan)
                                </option>
                                <option value="{{ $nextYear }}" {{ (int) old('tahun_usulan', $nextYear) === (int) $nextYear ? 'selected' : '' }}>
                                    {{ $nextYear }} (Tahun Depan)
                                </option>
                            </select>
                            @error('tahun_usulan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-6 col-md-7">
                            <label class="form-label small fw-semibold text-dark">Bulan <span class="text-danger">*</span></label>
                            <select name="bulan" class="form-select form-select-sm @error('bulan') is-invalid @enderror" required>
                                @foreach ($namaBulanLengkap as $mNum => $mName)
                                    <option value="{{ $mNum }}" {{ (int) old('bulan', $currentMonth) === (int) $mNum ? 'selected' : '' }}>
                                        {{ $mName }}
                                    </option>
                                @endforeach
                            </select>
                            @error('bulan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Unit Pengusul</label>
                            <select name="unit_id" class="form-select form-select-sm @error('unit_id') is-invalid @enderror">
                                @foreach ($units as $u)
                                    <option value="{{ $u->id }}" {{ (string) old('unit_id', Auth::user()->unit_id) === (string) $u->id ? 'selected' : '' }}>
                                        {{ $u->nama_unit }}
                                    </option>
                                @endforeach
                            </select>
                            @error('unit_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Judul / Pernyataan Risiko Usulan <span class="text-danger">*</span></label>
                            <input type="text" name="judul_risiko" maxlength="255"
                                   class="form-control form-control-sm @error('judul_risiko') is-invalid @enderror"
                                   value="{{ old('judul_risiko') }}"
                                   placeholder="Contoh: Risiko keterlambatan kalibrasi alat elektromedis kritis" required>
                            @error('judul_risiko')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark" for="usulanJenisCreate">
                                Jenis Risiko <span class="text-danger">*</span>
                            </label>
                            <select name="jenis_risiko" id="usulanJenisCreate"
                                    class="form-select form-select-sm @error('jenis_risiko') is-invalid @enderror" required>
                                <option value="">-- Pilih Jenis Risiko --</option>
                                @foreach ($jenisRisikoList as $jKey => $jDesc)
                                    <option value="{{ $jKey }}" title="{{ $jDesc }}" {{ old('jenis_risiko') === $jKey ? 'selected' : '' }}>
                                        {{ $jKey }}
                                    </option>
                                @endforeach
                            </select>
                            @error('jenis_risiko')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="small mt-1 px-2 py-1 rounded text-secondary d-none"
                                 id="usulanJenisCreateHelp"
                                 style="background: #f8fafc; border: 1px solid #e2e8f0; font-size: 0.74rem; line-height: 1.4;"></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Uraian (Kronologis) <span class="text-danger">*</span></label>
                            <textarea name="uraian_usulan" rows="4"
                                      class="form-control form-control-sm @error('uraian_usulan') is-invalid @enderror"
                                      placeholder="Jelaskan kronologis / latar belakang risiko, penyebab, potensi dampak, serta usulan mitigasi awal..." required>{{ old('uraian_usulan') }}</textarea>
                            @error('uraian_usulan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Lampiran Pendukung (Opsional)</label>
                            <input type="file" name="file_usulan"
                                   class="form-control form-control-sm @error('file_usulan') is-invalid @enderror"
                                   accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png">
                            <div class="form-text small">Format PDF, JPG, atau PNG (maks. 5 MB).</div>
                            @error('file_usulan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12 pt-1">
                            <button type="submit" class="btn btn-sm btn-success w-100 fw-semibold py-2">
                                <i class="bi bi-send me-1"></i> Kirim Usulan Risk Register
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Daftar Status Usulan Risk Register + Filter Multi-Bulan + Export PDF --}}
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
            <div class="card-header bg-light border-bottom py-3 px-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div>
                        <h6 class="mb-0 fw-bold" style="color: #25396f;">Daftar Status Usulan Risk Register</h6>
                        <div class="small text-muted">Menampilkan {{ $proposals->count() }} usulan</div>
                    </div>
                    <a href="{{ route('manajemen-risiko.usulan.export.pdf', $exportParams) }}"
                       target="_blank" class="btn btn-sm btn-danger fw-semibold px-3">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
                    </a>
                </div>

                {{-- Filter Multi-Bulan + Tahun + Jenis Risiko + Status --}}
                <form method="GET" action="{{ route('manajemen-risiko.index') }}" id="formFilterUsulan">
                    <input type="hidden" name="tab" value="usulan">
                    <div class="row g-2 align-items-end">
                        <div class="col-6 col-md-2">
                            <select name="usulan_tahun" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">Semua Thn</option>
                                @foreach ($tahunList as $th)
                                    <option value="{{ $th }}" {{ (string) $usulanSelectedTahun === (string) $th ? 'selected' : '' }}>
                                        {{ $th }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-6 col-md-4">
                            <div class="dropdown w-100">
                                <button class="btn btn-sm btn-outline-secondary w-100 d-flex justify-content-between align-items-center text-truncate bg-white text-dark"
                                        type="button" id="usulanBulanBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                                        aria-expanded="false" style="border-color: #ced4da;">
                                    <span class="text-truncate" id="usulanBulanLabel">{{ $uBulanBtnLabel }}</span>
                                    <i class="bi bi-calendar3 ms-1 text-primary"></i>
                                </button>
                                <div class="dropdown-menu p-3 shadow-lg border-0" aria-labelledby="usulanBulanBtn" style="min-width: 280px; border-radius: 10px; z-index: 1050;">
                                    <div class="d-flex flex-wrap gap-1 mb-2 pb-2 border-bottom">
                                        <button type="button" class="btn btn-xs px-2 py-1 {{ $uPreset === 'all' ? 'btn-primary' : 'btn-light border' }} js-usulan-preset" data-months="">Semua</button>
                                        <button type="button" class="btn btn-xs px-2 py-1 {{ $uPreset === 'q1' ? 'btn-primary' : 'btn-light border' }} js-usulan-preset" data-months="1,2,3">Q1</button>
                                        <button type="button" class="btn btn-xs px-2 py-1 {{ $uPreset === 'q2' ? 'btn-primary' : 'btn-light border' }} js-usulan-preset" data-months="4,5,6">Q2</button>
                                        <button type="button" class="btn btn-xs px-2 py-1 {{ $uPreset === 'q3' ? 'btn-primary' : 'btn-light border' }} js-usulan-preset" data-months="7,8,9">Q3</button>
                                        <button type="button" class="btn btn-xs px-2 py-1 {{ $uPreset === 'q4' ? 'btn-primary' : 'btn-light border' }} js-usulan-preset" data-months="10,11,12">Q4</button>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="small fw-bold text-dark">Custom Bulan</span>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-danger" id="btnUsulanResetMonths" style="font-size: 0.76rem;">Reset</button>
                                    </div>
                                    <div class="row g-2 mb-3">
                                        @foreach ($bulanSingkat as $mNum => $mLbl)
                                            <div class="col-4">
                                                <div class="form-check m-0 d-flex align-items-center">
                                                    <input class="form-check-input mt-0 me-1 js-usulan-month-cb" type="checkbox"
                                                           name="usulan_bulan[]" value="{{ $mNum }}" id="usulanM_{{ $mNum }}"
                                                           {{ in_array($mNum, $selM, true) ? 'checked' : '' }} style="cursor: pointer;">
                                                    <label class="form-check-label small text-dark" for="usulanM_{{ $mNum }}" style="cursor: pointer;">{{ $mLbl }}</label>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">Terapkan Bulan</button>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-md-3">
                            <select name="usulan_jenis" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">Semua Jenis</option>
                                @foreach ($jenisRisikoList as $jKey => $jDesc)
                                    <option value="{{ $jKey }}" {{ $usulanSelectedJenis === $jKey ? 'selected' : '' }}>
                                        {{ $jKey }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-6 col-md-3">
                            <select name="status_usulan" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">Semua Status</option>
                                @foreach ($statusUsulanLabels as $sk => $sl)
                                    <option value="{{ $sk }}" {{ request('status_usulan') === $sk ? 'selected' : '' }}>
                                        {{ $sl }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 mr-table">
                    <thead>
                        <tr>
                            <th class="px-3" style="width: 95px;">Bulan / Thn</th>
                            <th>Usulan Risiko, Jenis &amp; Unit</th>
                            <th class="text-center" style="width: 95px;">Status</th>
                            <th class="text-center px-3" style="width: 118px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($proposals as $prop)
                            @php
                                $stMeta = $usulanStatusStyle[$prop->status_usulan] ?? $usulanStatusStyle['diajukan'];
                                $propPayload = [
                                    'id' => $prop->id,
                                    'tahun_usulan' => $prop->tahun_usulan,
                                    'bulan' => $prop->bulan ?: $currentMonth,
                                    'unit_id' => $prop->unit_id,
                                    'unit_nama' => $prop->unit?->nama_unit ?? '-',
                                    'judul_risiko' => $prop->judul_risiko,
                                    'jenis_risiko' => $prop->jenis_risiko ?? '',
                                    'uraian_usulan' => $prop->uraian_usulan,
                                    'status_usulan' => $prop->status_usulan,
                                    'catatan_mutu' => $prop->catatan_mutu ?? '',
                                    'update_url' => route('manajemen-risiko.usulan.update', $prop),
                                    'status_url' => route('manajemen-risiko.usulan.status', $prop),
                                ];
                                $canEditProp = $isTimMutu || ((int) $prop->created_by === (int) Auth::id() && $prop->status_usulan === 'diajukan');
                            @endphp
                            <tr>
                                <td class="px-3 text-nowrap">
                                    <div class="fw-bold text-dark small">{{ $prop->bulanLabel() }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $prop->tahun_usulan }}</div>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                        @if ($prop->jenis_risiko)
                                            <span class="badge rounded-pill px-2 py-1"
                                                  style="background: #eef2ff; color: #3730a3; border: 1px solid #c7d2fe; font-size: 0.68rem;"
                                                  title="{{ $prop->jenisRisikoDeskripsi() }}">
                                                {{ $prop->jenis_risiko }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="fw-semibold text-dark">{{ $prop->judul_risiko }}</div>
                                    <div class="small text-muted mt-1" style="line-height: 1.45;">
                                        {{ Str::limit($prop->uraian_usulan, 140) }}
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mt-1" style="font-size: 0.74rem; color: #64748b;">
                                        <span><i class="bi bi-building me-1"></i>{{ $prop->unit?->nama_unit ?? '-' }}</span>
                                        <span>&middot;</span>
                                        <span>{{ $prop->pembuat?->nama_lengkap ?: ($prop->pembuat?->username ?? '-') }}</span>
                                        @if ($prop->file_path)
                                            <a href="{{ route('manajemen-risiko.usulan.file', $prop) }}" target="_blank" class="mr-doc-chip" title="Lihat Lampiran">
                                                <i class="bi bi-paperclip text-primary"></i> {{ Str::limit($prop->file_name ?: 'Lampiran', 22) }}
                                            </a>
                                            @if ($canEditProp)
                                                <form action="{{ route('manajemen-risiko.usulan.file.destroy', $prop) }}" method="POST" class="d-inline"
                                                      onsubmit="return confirm('Hapus lampiran file {{ addslashes($prop->file_name ?: 'usulan ini') }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-link btn-sm text-danger p-0" style="font-size: 0.78rem;" title="Hapus Lampiran">
                                                        <i class="bi bi-x-circle"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                    @if ($prop->catatan_mutu)
                                        <div class="mt-2 px-2 py-1 rounded small" style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-size: 0.75rem;">
                                            <strong>Catatan Tim Mutu:</strong> {{ $prop->catatan_mutu }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge px-2 py-1" style="{{ $stMeta['style'] }} font-size: 0.74rem;">
                                        {{ $stMeta['label'] }}
                                    </span>
                                </td>
                                <td class="text-center px-3 text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        @if ($canEditProp)
                                            <button type="button" class="btn btn-sm btn-warning text-white py-1 px-2 js-open-edit-usulan"
                                                    data-proposal='@json($propPayload)' title="Edit Usulan">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                        @endif
                                        @if ($isTimMutu)
                                            <button type="button" class="btn btn-sm btn-primary py-1 px-2 js-open-review-usulan"
                                                    data-proposal='@json($propPayload)' title="Review / Tindak Lanjuti">
                                                <i class="bi bi-check2-square"></i>
                                            </button>
                                        @endif
                                        @if ($canEditProp)
                                            <form action="{{ route('manajemen-risiko.usulan.destroy', $prop) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Hapus usulan Risk Register ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-5 small">
                                    Belum ada usulan Risk Register untuk filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal Edit Usulan Risk Register --}}
<div class="modal fade mr-modal-scroll" id="modalEditUsulan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form id="formEditUsulan" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            @csrf
            @method('PUT')
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold mb-0" style="color: #0f172a; font-size: 1.02rem;">Edit Usulan Risk Register</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-semibold text-dark">Tahun Usulan <span class="text-danger">*</span></label>
                        <select name="tahun_usulan" id="editUsulanTahun" class="form-select form-select-sm" required>
                            <option value="{{ $currentYear }}">{{ $currentYear }} (Tahun Berjalan)</option>
                            <option value="{{ $nextYear }}">{{ $nextYear }} (Tahun Depan)</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-semibold text-dark">Bulan <span class="text-danger">*</span></label>
                        <select name="bulan" id="editUsulanBulan" class="form-select form-select-sm" required>
                            @foreach ($namaBulanLengkap as $mNum => $mName)
                                <option value="{{ $mNum }}">{{ $mName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold text-dark">Unit Pengusul</label>
                        <select name="unit_id" id="editUsulanUnit" class="form-select form-select-sm">
                            @foreach ($units as $u)
                                <option value="{{ $u->id }}">{{ $u->nama_unit }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-dark">Judul / Pernyataan Risiko Usulan <span class="text-danger">*</span></label>
                        <input type="text" name="judul_risiko" id="editUsulanJudul" maxlength="255" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-dark">Jenis Risiko <span class="text-danger">*</span></label>
                        <select name="jenis_risiko" id="editUsulanJenis" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Jenis Risiko --</option>
                            @foreach ($jenisRisikoList as $jKey => $jDesc)
                                <option value="{{ $jKey }}" title="{{ $jDesc }}">{{ $jKey }}</option>
                            @endforeach
                        </select>
                        <div class="small mt-1 px-2 py-1 rounded text-secondary d-none"
                             id="editUsulanJenisHelp"
                             style="background: #f8fafc; border: 1px solid #e2e8f0; font-size: 0.74rem; line-height: 1.4;"></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-dark">Uraian (Kronologis) <span class="text-danger">*</span></label>
                        <textarea name="uraian_usulan" id="editUsulanUraian" rows="4" class="form-control form-control-sm" required></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-dark">Ganti Lampiran Pendukung (Opsional)</label>
                        <input type="file" name="file_usulan" class="form-control form-control-sm" accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top py-2 px-4">
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-warning text-white fw-semibold px-4">
                    <i class="bi bi-save me-1"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const jenisDescMap = @json($jenisRisikoList);

    function bindJenisHelper(selectId, helpId) {
        const sel = document.getElementById(selectId);
        const help = document.getElementById(helpId);
        if (!sel || !help) return;
        function sync() {
            const desc = jenisDescMap[sel.value] || '';
            if (desc) {
                help.textContent = desc;
                help.classList.remove('d-none');
            } else {
                help.textContent = '';
                help.classList.add('d-none');
            }
        }
        sel.addEventListener('change', sync);
        sync();
    }
    bindJenisHelper('usulanJenisCreate', 'usulanJenisCreateHelp');
    bindJenisHelper('editUsulanJenis', 'editUsulanJenisHelp');

    // Preset & Reset multi-bulan Usulan
    const filterForm = document.getElementById('formFilterUsulan');
    document.querySelectorAll('.js-usulan-preset').forEach(btn => {
        btn.addEventListener('click', function () {
            const raw = this.dataset.months || '';
            const picked = raw ? raw.split(',').map(Number) : [];
            document.querySelectorAll('.js-usulan-month-cb').forEach(cb => {
                cb.checked = picked.includes(Number(cb.value));
            });
            if (filterForm) filterForm.submit();
        });
    });
    const resetBtn = document.getElementById('btnUsulanResetMonths');
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            document.querySelectorAll('.js-usulan-month-cb').forEach(cb => { cb.checked = false; });
        });
    }

    // Modal Edit Usulan
    document.querySelectorAll('.js-open-edit-usulan').forEach(btn => {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.dataset.proposal || '{}');
            const f = document.getElementById('formEditUsulan');
            if (!f) return;
            f.action = d.update_url || '';
            const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v ?? ''; };
            const thSel = document.getElementById('editUsulanTahun');
            if (thSel) {
                thSel.querySelectorAll('option.js-legacy-year-opt').forEach(opt => opt.remove());
                const thVal = String(d.tahun_usulan ?? '');
                if (thVal && !Array.from(thSel.options).some(o => o.value === thVal)) {
                    const legacyOpt = document.createElement('option');
                    legacyOpt.value = thVal;
                    legacyOpt.textContent = thVal + ' (Data Lama)';
                    legacyOpt.className = 'js-legacy-year-opt';
                    thSel.insertBefore(legacyOpt, thSel.firstChild);
                }
                thSel.value = thVal;
            }
            setVal('editUsulanBulan', d.bulan);
            setVal('editUsulanUnit', d.unit_id || '');
            setVal('editUsulanJudul', d.judul_risiko);
            setVal('editUsulanJenis', d.jenis_risiko || '');
            setVal('editUsulanUraian', d.uraian_usulan);
            const jSel = document.getElementById('editUsulanJenis');
            if (jSel) jSel.dispatchEvent(new Event('change'));
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditUsulan')).show();
        });
    });
});
</script>
@endpush
