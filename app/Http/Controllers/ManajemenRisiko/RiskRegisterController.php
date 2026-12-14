<?php

namespace App\Http\Controllers\ManajemenRisiko;

use App\Http\Controllers\Controller;
use App\Models\ManajemenRisiko\RiskAttachment;
use App\Models\ManajemenRisiko\RiskMonitoring;
use App\Models\ManajemenRisiko\RiskProposal;
use App\Models\ManajemenRisiko\RiskRegister;
use App\Models\tbl_unit;
use App\Models\User;
use App\Services\Ikp\IkpAnalitikService;
use App\Services\MasterCacheService;
use App\Services\PeriodeLockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RiskRegisterController extends Controller
{
    public static function isTimMutu(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->isTimMutuOrAdmin() || $user->isKomiteMutu();
    }

    private function canAccessRisk(User $user, RiskRegister $risk): bool
    {
        if (self::isTimMutu($user)) {
            return true;
        }

        if ($risk->unit_id && $user->hasUnit((int) $risk->unit_id)) {
            return true;
        }

        return $risk->kategori === RiskRegister::KATEGORI_TINGKAT_RS;
    }

    private function canEditRisk(User $user, RiskRegister $risk): bool
    {
        if (self::isTimMutu($user)) {
            return true;
        }

        return (bool) $risk->status_aktif && $risk->unit_id !== null && $user->hasUnit((int) $risk->unit_id);
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $isTimMutu = self::isTimMutu($user);

        $activeTab = $request->input('tab') === 'usulan' ? 'usulan' : 'pemantauan';
        $tahunBerjalan = PeriodeLockService::getActiveYear();
        $bulanBerjalan = (int) now()->month;

        $selectedTahun = $request->filled('tahun') ? (int) $request->input('tahun') : $tahunBerjalan;
        $selectedBulan = $request->filled('bulan') ? max(1, min(12, (int) $request->input('bulan'))) : $bulanBerjalan;
        $isPeriodeLocked = PeriodeLockService::isMonthClosed($selectedTahun, $selectedBulan, $user);
        $lockBanner = PeriodeLockService::lockBannerMessage($selectedTahun, $selectedBulan);
        $selectedKategori = $request->filled('kategori') && array_key_exists((string) $request->input('kategori'), RiskRegister::KATEGORI_LABELS)
            ? (string) $request->input('kategori')
            : '';
        $selectedUnitId = null;
        if ($request->filled('unit_id')) {
            $reqUid = (int) $request->input('unit_id');
            if ($isTimMutu || $user->hasUnit($reqUid)) {
                $selectedUnitId = $reqUid;
            }
        }
        $q = trim((string) $request->input('q', ''));

        // Daftar tahun tersedia (dari periode terdaftar + risk register + proposals + tahun aktif & depan)
        $tahunRisk = RiskRegister::query()->distinct()->pluck('tahun')->map(fn ($y) => (int) $y)->all();
        $tahunProp = RiskProposal::query()->distinct()->pluck('tahun_usulan')->map(fn ($y) => (int) $y)->all();
        $tahunList = array_values(array_unique(array_merge([$tahunBerjalan, $tahunBerjalan + 1], PeriodeLockService::getPeriodeYears(), $tahunRisk, $tahunProp)));
        rsort($tahunList);

        // Query pemantauan Risk Register — hanya dieksekusi saat tab aktif = pemantauan
        $risks = collect();
        $totalRisiko = 0;
        $terpantauBulan = 0;
        $adaKejadianBulan = 0;
        $tidakAdaKejadianBulan = 0;

        if ($activeTab === 'pemantauan') {
            $riskQuery = RiskRegister::query()
                ->with([
                    'unit:id,nama_unit',
                    'monitorings' => fn ($mq) => $mq->where('tahun', $selectedTahun)->orderBy('bulan'),
                    'attachments.uploader:id,nama_lengkap,username',
                ])
                ->where('tahun', $selectedTahun)
                ->where('status_aktif', true)
                ->when(!$isTimMutu, function ($qb) use ($user) {
                    $qb->where(function ($sub) use ($user) {
                        $sub->whereIn('unit_id', $user->unitIds())
                            ->orWhere('kategori', RiskRegister::KATEGORI_TINGKAT_RS);
                    });
                })
                ->when($selectedKategori !== '', fn ($qb) => $qb->where('kategori', $selectedKategori))
                ->when($selectedUnitId, fn ($qb) => $qb->where('unit_id', $selectedUnitId))
                ->when($q !== '', function ($qb) use ($q) {
                    $like = '%' . $q . '%';
                    $qb->where(function ($sub) use ($like) {
                        $sub->where('pernyataan_risiko', 'ILIKE', $like)
                            ->orWhere('upaya_mitigasi', 'ILIKE', $like)
                            ->orWhere('keterangan_kendala', 'ILIKE', $like);
                    });
                })
                ->orderByDesc('status_aktif')
                ->orderBy('kategori')
                ->orderBy('id');

            $risks = $riskQuery->get();

            // Hitung ringkasan aktif bulan terpilih
            $totalRisiko = $risks->where('status_aktif', true)->count();
            foreach ($risks as $r) {
                if (!$r->status_aktif) {
                    continue;
                }
                $m = $r->monitorings->firstWhere('bulan', $selectedBulan);
                if ($m) {
                    $terpantauBulan++;
                    if ($m->status_kejadian === RiskMonitoring::STATUS_ADA) {
                        $adaKejadianBulan++;
                    } else {
                        $tidakAdaKejadianBulan++;
                    }
                }
            }
        }

        // Daftar Usulan Risk Register — pada tab pemantauan cukup 1 query COUNT untuk badge pending
        $usulanSelectedTahun = $request->filled('usulan_tahun') ? (int) $request->input('usulan_tahun') : null;
        $usulanSelectedMonths = IkpAnalitikService::parseMonths($request->input('usulan_bulan'));
        $jenisRisikoList = MasterCacheService::jenisRisikoDescriptions();
        $usulanSelectedJenis = $request->filled('usulan_jenis') && array_key_exists((string) $request->input('usulan_jenis'), $jenisRisikoList)
            ? (string) $request->input('usulan_jenis')
            : '';

        $proposalBaseScope = RiskProposal::query()
            ->when(!$isTimMutu, function ($qb) use ($user) {
                $qb->where(function ($sub) use ($user) {
                    $sub->whereIn('unit_id', $user->unitIds())
                        ->orWhere('created_by', $user->id);
                });
            });

        if ($activeTab === 'usulan') {
            $proposals = (clone $proposalBaseScope)
                ->with(['unit:id,nama_unit', 'pembuat:id,nama_lengkap,username'])
                ->when($usulanSelectedTahun, fn ($qb) => $qb->where('tahun_usulan', $usulanSelectedTahun))
                ->when(!empty($usulanSelectedMonths), fn ($qb) => $qb->whereIn('bulan', $usulanSelectedMonths))
                ->when($usulanSelectedJenis !== '', fn ($qb) => $qb->where('jenis_risiko', $usulanSelectedJenis))
                ->when($request->filled('status_usulan'), fn ($qb) => $qb->where('status_usulan', (string) $request->input('status_usulan')))
                ->orderByRaw("CASE WHEN status_usulan = 'diajukan' THEN 0 WHEN status_usulan = 'diterima' THEN 1 ELSE 2 END ASC")
                ->orderByDesc('tahun_usulan')
                ->orderByDesc('bulan')
                ->orderByDesc('id')
                ->get();
            $usulanPendingCount = $proposals->where('status_usulan', RiskProposal::STATUS_DIAJUKAN)->count();
        } else {
            $proposals = collect();
            $usulanPendingCount = (clone $proposalBaseScope)
                ->where('status_usulan', RiskProposal::STATUS_DIAJUKAN)
                ->count();
        }

        $allUnits = MasterCacheService::units();
        $units = $isTimMutu
            ? $allUnits
            : $allUnits->whereIn('id', $user->unitIds())->values();

        $defaultSemester = $selectedBulan <= 6 ? 'S1' : 'S2';

        return view('menu.ManajemenRisiko.index', [
            'isTimMutu' => $isTimMutu,
            'activeTab' => $activeTab,
            'risks' => $risks,
            'proposals' => $proposals,
            'units' => $units,
            'tahunList' => $tahunList,
            'selectedTahun' => $selectedTahun,
            'selectedBulan' => $selectedBulan,
            'isPeriodeLocked' => $isPeriodeLocked,
            'lockBanner' => $lockBanner,
            'selectedKategori' => $selectedKategori,
            'usulanSelectedTahun' => $usulanSelectedTahun,
            'usulanSelectedMonths' => $usulanSelectedMonths,
            'usulanSelectedJenis' => $usulanSelectedJenis,
            'jenisRisikoList' => MasterCacheService::jenisRisikoDescriptions(),
            'selectedUnitId' => $selectedUnitId,
            'searchQuery' => $q,
            'defaultSemester' => $defaultSemester,
            'kategoriLabels' => RiskRegister::KATEGORI_LABELS,
            'jenisDokumenLabels' => RiskAttachment::JENIS_LABELS,
            'statusUsulanLabels' => RiskProposal::STATUS_LABELS,
            'summary' => [
                'total_risiko' => $totalRisiko,
                'terpantau' => $terpantauBulan,
                'ada_kejadian' => $adaKejadianBulan,
                'tidak_ada_kejadian' => $tidakAdaKejadianBulan,
                'usulan_pending' => $usulanPendingCount,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $isTimMutu = self::isTimMutu($user);

        $allowedKategori = $isTimMutu
            ? array_keys(RiskRegister::KATEGORI_LABELS)
            : [RiskRegister::KATEGORI_TINGKAT_UNIT];

        $validated = $request->validate([
            'kategori' => ['required', Rule::in($allowedKategori)],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'unit_id' => ['nullable', 'integer', 'exists:tbl_unit,id'],
            'pernyataan_risiko' => ['required', 'string'],
            'upaya_mitigasi' => ['required', 'string'],
            'keterangan_kendala' => ['nullable', 'string'],
            'lampiran' => ['nullable', 'array', 'max:10'],
            'lampiran.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'lampiran.*.mimes' => 'Format file bukti harus PDF, JPG, atau PNG.',
            'lampiran.*.max' => 'Ukuran setiap file bukti maksimal 5 MB.',
        ]);

        PeriodeLockService::abortIfLocked((int) $validated['tahun'], (int) $validated['bulan'], $user);

        $unitId = $validated['unit_id'] ?? null;
        if ($validated['kategori'] === RiskRegister::KATEGORI_TINGKAT_RS) {
            $unitId = $unitId ?: null;
        } elseif (!$isTimMutu) {
            $unitId = ($unitId && $user->hasUnit((int) $unitId)) ? (int) $unitId : (int) $user->unit_id;
        } elseif ($validated['kategori'] === RiskRegister::KATEGORI_TINGKAT_UNIT && !$unitId) {
            return back()->withErrors(['unit_id' => 'Unit kerja wajib dipilih untuk Risk Register Tingkat Unit.'])->withInput();
        }

        DB::transaction(function () use ($validated, $unitId, $user, $request) {
            $risk = RiskRegister::create([
                'kategori' => $validated['kategori'],
                'tahun' => (int) $validated['tahun'],
                'unit_id' => $unitId,
                'pernyataan_risiko' => trim($validated['pernyataan_risiko']),
                'upaya_mitigasi' => trim($validated['upaya_mitigasi']),
                'keterangan_kendala' => ($validated['keterangan_kendala'] ?? '') !== '' ? trim($validated['keterangan_kendala']) : null,
                'status_aktif' => true,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $this->storeFiles($risk, null, RiskAttachment::JENIS_MITIGASI, $request, 'lampiran');
        });

        return redirect()
            ->route('manajemen-risiko.index', [
                'kategori' => $validated['kategori'],
                'tahun' => $validated['tahun'],
                'bulan' => $request->input('bulan', now()->month),
            ])
            ->with('success', 'Data Risk Register berhasil ditambahkan.');
    }

    public function update(Request $request, RiskRegister $riskRegister): RedirectResponse
    {
        $user = Auth::user();
        if (!$this->canEditRisk($user, $riskRegister)) {
            abort(403, 'Anda tidak berhak mengubah Risk Register ini.');
        }

        $isTimMutu = self::isTimMutu($user);
        $allowedKategori = $isTimMutu
            ? array_keys(RiskRegister::KATEGORI_LABELS)
            : [RiskRegister::KATEGORI_TINGKAT_UNIT];

        $validated = $request->validate([
            'kategori' => ['required', Rule::in($allowedKategori)],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'unit_id' => ['nullable', 'integer', 'exists:tbl_unit,id'],
            'pernyataan_risiko' => ['required', 'string'],
            'upaya_mitigasi' => ['required', 'string'],
            'keterangan_kendala' => ['nullable', 'string'],
            'status_aktif' => ['nullable', 'boolean'],
        ]);

        $unitId = $validated['unit_id'] ?? null;
        if (!$isTimMutu) {
            $unitId = ($unitId && $user->hasUnit((int) $unitId)) ? (int) $unitId : $riskRegister->unit_id;
        } elseif ($validated['kategori'] === RiskRegister::KATEGORI_TINGKAT_UNIT && !$unitId) {
            return back()->withErrors(['unit_id' => 'Unit kerja wajib dipilih untuk Risk Register Tingkat Unit.'])->withInput();
        }

        $riskRegister->update([
            'kategori' => $validated['kategori'],
            'tahun' => (int) $validated['tahun'],
            'unit_id' => $unitId,
            'pernyataan_risiko' => trim($validated['pernyataan_risiko']),
            'upaya_mitigasi' => trim($validated['upaya_mitigasi']),
            'keterangan_kendala' => ($validated['keterangan_kendala'] ?? '') !== '' ? trim($validated['keterangan_kendala']) : null,
            'status_aktif' => $request->has('status_aktif') ? (bool) $request->input('status_aktif') : $riskRegister->status_aktif,
            'updated_by' => $user->id,
        ]);

        return back()->with('success', 'Data Risk Register berhasil diperbarui.');
    }

    public function destroy(RiskRegister $riskRegister): RedirectResponse
    {
        $user = Auth::user();
        if (!self::isTimMutu($user)) {
            abort(403, 'Hanya Admin / Tim Mutu yang dapat menghapus Risk Register.');
        }

        foreach ($riskRegister->attachments as $att) {
            if ($att->file_path && Storage::disk('local')->exists($att->file_path)) {
                Storage::disk('local')->delete($att->file_path);
            }
        }
        $riskRegister->delete();

        return back()->with('success', 'Data Risk Register berhasil dihapus.');
    }

    /**
     * Toggle / ubah cepat status kejadian bulan terpilih langsung dari tabel.
     */
    public function quickToggleStatus(Request $request, RiskRegister $riskRegister): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (!$this->canEditRisk($user, $riskRegister)) {
            abort(403, 'Anda tidak berhak mengubah status pemantauan risiko ini.');
        }

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'status_kejadian' => ['required', Rule::in([RiskMonitoring::STATUS_TIDAK_ADA, RiskMonitoring::STATUS_ADA])],
        ]);

        PeriodeLockService::abortIfLocked((int) $validated['tahun'], (int) $validated['bulan'], $user);

        $monitoring = RiskMonitoring::updateOrCreate(
            [
                'risk_register_id' => $riskRegister->id,
                'tahun' => (int) $validated['tahun'],
                'bulan' => (int) $validated['bulan'],
            ],
            [
                'status_kejadian' => $validated['status_kejadian'],
                'updated_by' => $user->id,
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'monitoring_id' => $monitoring->id,
                'status_kejadian' => $monitoring->status_kejadian,
                'status_label' => $monitoring->statusLabel(),
            ]);
        }

        return back()->with('success', 'Status pemantauan bulan terpilih berhasil diperbarui.');
    }

    /**
     * Halaman khusus Pemantauan & Tindak Lanjut per Risk Register (pengganti popup agar lebih lega).
     */
    public function showMonitoring(Request $request, RiskRegister $riskRegister): View
    {
        $user = Auth::user();
        if (!$this->canAccessRisk($user, $riskRegister)) {
            abort(403, 'Anda tidak berhak mengakses pemantauan Risk Register ini.');
        }

        $tahun = $request->filled('tahun') ? (int) $request->input('tahun') : (int) $riskRegister->tahun;
        $bulan = $request->filled('bulan') ? max(1, min(12, (int) $request->input('bulan'))) : (int) now()->month;

        $riskRegister->load([
            'unit',
            'monitorings' => fn ($mq) => $mq->where('tahun', $tahun)->orderBy('bulan'),
            'attachments.uploader',
        ]);

        $monitoringsByMonth = $riskRegister->monitorings->keyBy('bulan');
        $currentMonitoring = $monitoringsByMonth->get($bulan);

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $namaBulanSingkat = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agt',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $isPeriodeLocked = PeriodeLockService::isMonthClosed($tahun, $bulan, $user);
        $lockBanner = PeriodeLockService::lockBannerMessage($tahun, $bulan);
        $canEdit = $this->canEditRisk($user, $riskRegister) && !$isPeriodeLocked;
        $defaultSemester = $bulan <= 6 ? 'S1' : 'S2';
        $defaultJenis = $request->filled('jenis_dokumen') && array_key_exists((string) $request->input('jenis_dokumen'), RiskAttachment::JENIS_LABELS)
            ? (string) $request->input('jenis_dokumen')
            : (($currentMonitoring && $currentMonitoring->status_kejadian === RiskMonitoring::STATUS_ADA)
                ? RiskAttachment::JENIS_KEJADIAN_RCA
                : RiskAttachment::JENIS_MITIGASI);

        return view('menu.ManajemenRisiko.monitoring', [
            'risk' => $riskRegister,
            'canEdit' => $canEdit,
            'isPeriodeLocked' => $isPeriodeLocked,
            'lockBanner' => $lockBanner,
            'isTimMutu' => self::isTimMutu($user),
            'selectedTahun' => $tahun,
            'selectedBulan' => $bulan,
            'bulanLabel' => $namaBulan[$bulan] ?? '',
            'namaBulan' => $namaBulan,
            'namaBulanSingkat' => $namaBulanSingkat,
            'monitoringsByMonth' => $monitoringsByMonth,
            'currentMonitoring' => $currentMonitoring,
            'defaultSemester' => $defaultSemester,
            'defaultJenis' => $defaultJenis,
            'jenisDokumenLabels' => RiskAttachment::JENIS_LABELS,
            'kategoriLabels' => RiskRegister::KATEGORI_LABELS,
            'backParams' => array_filter([
                'tahun' => $tahun,
                'bulan' => $bulan,
                'kategori' => $request->input('kategori'),
                'unit_id' => $request->input('unit_id'),
            ]),
        ]);
    }

    /**
     * Simpan Evaluasi, RTL, Keterangan Kendala, dan Upload Bukti dari Halaman Pemantauan.
     */
    public function saveMonitoring(Request $request, RiskRegister $riskRegister): RedirectResponse
    {
        $user = Auth::user();
        if (!$this->canEditRisk($user, $riskRegister)) {
            abort(403, 'Anda tidak berhak memperbarui pemantauan risiko ini.');
        }

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'status_kejadian' => ['required', Rule::in([RiskMonitoring::STATUS_TIDAK_ADA, RiskMonitoring::STATUS_ADA])],
            'kronologis' => ['nullable', 'string'],
            'redesign_mitigasi' => ['nullable', 'string'],
            'kendala_bulan' => ['nullable', 'string'],
            'evaluasi' => ['nullable', 'string'],
            'rencana_tindak_lanjut' => ['nullable', 'string'],
            'jenis_dokumen' => ['nullable', Rule::in(array_keys(RiskAttachment::JENIS_LABELS))],
            'lampiran' => ['nullable', 'array', 'max:10'],
            'lampiran.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'lampiran.*.mimes' => 'Format file bukti harus PDF, JPG, atau PNG.',
            'lampiran.*.max' => 'Ukuran setiap file bukti maksimal 5 MB.',
        ]);

        PeriodeLockService::abortIfLocked((int) $validated['tahun'], (int) $validated['bulan'], $user);

        // Penting: TIDAK menimpa pernyataan_risiko maupun upaya_mitigasi awal di Master (tbl_risk_registers)
        DB::transaction(function () use ($riskRegister, $validated, $user, $request) {
            $kronologis = trim((string) ($validated['kronologis'] ?? ''));
            $redesign = trim((string) ($validated['redesign_mitigasi'] ?? ''));
            $kendalaBulan = trim((string) ($validated['kendala_bulan'] ?? ''));
            $evaluasi = trim((string) ($validated['evaluasi'] ?? ''));
            $rtl = trim((string) ($validated['rencana_tindak_lanjut'] ?? ''));

            $monitoring = RiskMonitoring::updateOrCreate(
                [
                    'risk_register_id' => $riskRegister->id,
                    'tahun' => (int) $validated['tahun'],
                    'bulan' => (int) $validated['bulan'],
                ],
                [
                    'status_kejadian' => $validated['status_kejadian'],
                    'kronologis' => $kronologis !== '' ? $kronologis : null,
                    'redesign_mitigasi' => $redesign !== '' ? $redesign : null,
                    'kendala_bulan' => $kendalaBulan !== '' ? $kendalaBulan : null,
                    'evaluasi' => $evaluasi !== '' ? $evaluasi : ($kronologis !== '' ? $kronologis : null),
                    'rencana_tindak_lanjut' => $rtl !== '' ? $rtl : ($redesign !== '' ? $redesign : null),
                    'updated_by' => $user->id,
                ]
            );

            $jenisDok = $validated['jenis_dokumen']
                ?? ($validated['status_kejadian'] === RiskMonitoring::STATUS_ADA
                    ? RiskAttachment::JENIS_KEJADIAN_RCA
                    : RiskAttachment::JENIS_MITIGASI);

            $this->storeFiles($riskRegister, $monitoring->id, $jenisDok, $request, 'lampiran');
        });

        return back()->with('success', 'Pemantauan bulanan, redesign mitigasi, dan dokumen bukti berhasil disimpan.');
    }

    /**
     * Preview / Unduh lampiran bukti Risk Register secara privat (terautentikasi & terotorisasi).
     */
    public function viewAttachment(RiskAttachment $attachment): BinaryFileResponse|StreamedResponse
    {
        $user = Auth::user();
        $risk = $attachment->riskRegister;

        if (!$risk || !$this->canAccessRisk($user, $risk)) {
            abort(403, 'Anda tidak berhak mengakses dokumen bukti ini.');
        }

        if (!Storage::disk('local')->exists($attachment->file_path)) {
            abort(404, 'File dokumen tidak ditemukan di server.');
        }

        $safeName = str_replace(['"', "\r", "\n"], '', $attachment->file_name);

        if (request()->query('download') == '1') {
            return Storage::disk('local')->download($attachment->file_path, $safeName);
        }

        $path = Storage::disk('local')->path($attachment->file_path);
        $mime = mime_content_type($path) ?: 'application/octet-stream';

        return response()->file($path, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $safeName . '"',
        ]);
    }

    public function destroyAttachment(RiskAttachment $attachment): RedirectResponse
    {
        $user = Auth::user();
        $risk = $attachment->riskRegister;

        if (!$risk || !$this->canEditRisk($user, $risk)) {
            abort(403, 'Anda tidak berhak menghapus dokumen bukti ini.');
        }
        PeriodeLockService::abortIfLocked((int) $risk->tahun, $attachment->monitoring?->bulan ? (int) $attachment->monitoring->bulan : null, $user);

        if ($attachment->file_path && Storage::disk('local')->exists($attachment->file_path)) {
            Storage::disk('local')->delete($attachment->file_path);
        }
        $attachment->delete();

        return back()->with('success', 'Dokumen bukti Risk Register berhasil dihapus.');
    }

    /**
     * Ganti dokumen bukti Risk Register dengan file baru dan hapus file fisik lama dari storage.
     */
    public function replaceAttachment(Request $request, RiskAttachment $attachment): RedirectResponse
    {
        $user = Auth::user();
        $risk = $attachment->riskRegister;

        if (!$risk || !$this->canEditRisk($user, $risk)) {
            abort(403, 'Anda tidak berhak mengganti dokumen bukti Risk Register ini.');
        }
        PeriodeLockService::abortIfLocked((int) $risk->tahun, $attachment->monitoring?->bulan ? (int) $attachment->monitoring->bulan : null, $user);

        $request->validate([
            'file_pengganti' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'file_pengganti.required' => 'Pilih file pengganti (PDF/JPG/PNG).',
            'file_pengganti.mimes' => 'Format file pengganti harus PDF, JPG, atau PNG.',
            'file_pengganti.max' => 'Ukuran file pengganti maksimal 5 MB.',
        ]);

        $file = $request->file('file_pengganti');
        $oldPath = $attachment->file_path;
        $newPath = $file->store('risk_attachments', 'local');

        $attachment->update([
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $newPath,
            'file_size' => $file->getSize(),
            'uploaded_by' => $user->id,
        ]);

        if ($oldPath && $oldPath !== $newPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        return back()->with('success', 'Dokumen bukti Risk Register berhasil diganti dengan file baru.');
    }

    /**
     * Export PDF Semester (6 Bulan: S1 Jan-Jun / S2 Jul-Des) atau per 1 Risk Register.
     */
    public function exportPdf(Request $request): Response
    {
        $user = Auth::user();
        $isTimMutu = self::isTimMutu($user);

        $tahun = $request->filled('tahun') ? (int) $request->input('tahun') : (int) now()->year;
        $semester = strtoupper((string) $request->input('semester', now()->month <= 6 ? 'S1' : 'S2'));
        if (!in_array($semester, ['S1', 'S2'], true)) {
            $semester = 'S1';
        }
        $months = $semester === 'S1' ? [1, 2, 3, 4, 5, 6] : [7, 8, 9, 10, 11, 12];
        $semesterLabel = $semester === 'S1' ? 'Semester 1 (Januari – Juni)' : 'Semester 2 (Juli – Desember)';

        $kategori = $request->filled('kategori') && array_key_exists((string) $request->input('kategori'), RiskRegister::KATEGORI_LABELS)
            ? (string) $request->input('kategori')
            : '';
        $riskId = $request->filled('risk_id') ? (int) $request->input('risk_id') : null;
        $unitId = null;
        if ($request->filled('unit_id')) {
            $reqUid = (int) $request->input('unit_id');
            if ($isTimMutu || $user->hasUnit($reqUid)) {
                $unitId = $reqUid;
            }
        }

        $risks = RiskRegister::query()
            ->with([
                'unit',
                'monitorings' => fn ($mq) => $mq->where('tahun', $tahun)->whereIn('bulan', $months)->orderBy('bulan'),
                'attachments',
            ])
            ->when($riskId, fn ($qb) => $qb->where('id', $riskId))
            ->when(!$riskId, fn ($qb) => $qb->where('tahun', $tahun)->where('status_aktif', true))
            ->when(!$isTimMutu, function ($qb) use ($user) {
                $qb->where(function ($sub) use ($user) {
                    $sub->whereIn('unit_id', $user->unitIds())
                        ->orWhere('kategori', RiskRegister::KATEGORI_TINGKAT_RS);
                });
            })
            ->when(!$riskId && $kategori !== '', fn ($qb) => $qb->where('kategori', $kategori))
            ->when(!$riskId && $unitId, fn ($qb) => $qb->where('unit_id', $unitId))
            ->orderBy('kategori')
            ->orderBy('id')
            ->get();

        $logoPath = public_path('assets/logo/logo-azraa.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $unitName = $unitId ? (tbl_unit::find($unitId)?->nama_unit ?? 'Semua Unit') : ($isTimMutu ? 'Seluruh Unit' : ($user->unit?->nama_unit ?? '-'));
        $kategoriTitle = $kategori !== '' ? (RiskRegister::KATEGORI_LABELS[$kategori] ?? $kategori) : 'Seluruh Kategori Risk Register';

        $pdf = Pdf::loadView('menu.ExportPdf.risk-register', [
            'risks' => $risks,
            'tahun' => $tahun,
            'semester' => $semester,
            'semesterLabel' => $semesterLabel,
            'months' => $months,
            'kategoriTitle' => $kategoriTitle,
            'unitName' => $unitName,
            'logoBase64' => $logoBase64,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('A4', 'landscape');

        $slug = $riskId ? "Risk_Register_{$riskId}_{$semester}_{$tahun}" : "Laporan_Risk_Register_{$semester}_{$tahun}";

        return $pdf->stream("{$slug}.pdf");
    }

    private function storeFiles(RiskRegister $risk, ?int $monitoringId, string $jenisDokumen, Request $request, string $inputName): void
    {
        if (!$request->hasFile($inputName)) {
            return;
        }

        $files = $request->file($inputName);
        if (!is_array($files)) {
            $files = [$files];
        }

        foreach ($files as $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }

            $storedPath = $file->store('risk_attachments', 'local');

            RiskAttachment::create([
                'risk_register_id' => $risk->id,
                'monitoring_id' => $monitoringId,
                'jenis_dokumen' => $jenisDokumen,
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $storedPath,
                'file_size' => $file->getSize(),
                'uploaded_by' => Auth::id(),
            ]);
        }
    }
}
