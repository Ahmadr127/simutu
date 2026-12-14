<?php

namespace App\Http\Controllers\Starkes;

use App\Http\Controllers\Controller;
use App\Models\Starkes\StarkesAturan;
use App\Models\Starkes\StarkesBab;
use App\Models\Starkes\StarkesEp;
use App\Models\Starkes\StarkesPenilaian;
use App\Models\User;
use App\Services\PeriodeLockService;
use App\Services\StarkesImportService;
use App\Services\StarkesService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StarkesController extends Controller
{
    public function __construct(
        private readonly StarkesService $starkesService,
        private readonly StarkesImportService $importService
    ) {}

    /**
     * Akses tulis modul STARKES: khusus Administrator, Tim Mutu, dan SPI.
     */
    private function canWrite(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->isTimMutuOrAdmin()
            || $user->isKomiteMutu()
            || $user->isSpi();
    }

    /**
     * Cek apakah periode berstatus aktif.
     */
    private function isPeriodeAktif(?object $periode): bool
    {
        return $periode !== null && strtolower(trim((string) $periode->status)) === 'aktif';
    }

    /**
     * Cek apakah user boleh mengubah penilaian pada periode terpilih.
     * Periode non-aktif dikunci 100% read-only untuk semua role (termasuk Administrator & Tim Mutu).
     */
    private function canEditPeriode(?User $user, ?object $periode): bool
    {
        if (!$this->canWrite($user)) {
            return false;
        }

        if (!$this->isPeriodeAktif($periode)) {
            return false;
        }

        if (PeriodeLockService::isYearLocked((int) $periode->tahun, $user)) {
            return false;
        }

        return true;
    }

    /**
     * Validasi otorisasi tulis di backend (403 Forbidden jika ditolak).
     */
    private function authorizeWrite(?User $user, ?object $periode = null, bool $enforcePeriodeLock = true): void
    {
        if (!$this->canWrite($user)) {
            abort(403, 'Anda tidak memiliki izin tulis pada modul Audit Akreditasi (STARKES).');
        }

        if ($enforcePeriodeLock && $periode !== null) {
            if (!$this->isPeriodeAktif($periode)) {
                abort(403, 'Periode ini berstatus non-aktif (Arsip). Tidak dapat menambah atau mengubah data pada periode non-aktif.');
            }
            PeriodeLockService::abortIfLocked((int) $periode->tahun, null, $user);
        }
    }

    /**
     * Konteks periode & status penguncian bersama untuk halaman STARKES.
     *
     * @return array<string, mixed>
     */
    private function resolvePeriodeContext(Request $request, ?User $user): array
    {
        $periodes = $this->starkesService->getPeriodes();
        $requestedPeriodeId = $request->filled('periode_id') ? (int) $request->query('periode_id') : null;
        $selectedPeriode = $this->starkesService->resolvePeriode($requestedPeriodeId);
        $periodeId = $selectedPeriode ? (int) $selectedPeriode->id : 0;

        $isPeriodeNonAktif = $selectedPeriode ? !$this->isPeriodeAktif($selectedPeriode) : false;
        $isPeriodeLocked = $isPeriodeNonAktif
            || ($selectedPeriode ? PeriodeLockService::isYearLocked((int) $selectedPeriode->tahun, $user) : false);
        $lockBannerMessage = $isPeriodeNonAktif && $selectedPeriode
            ? "Periode {$selectedPeriode->nama_periode} berstatus non-aktif (Arsip — Mode Baca Saja). Pengisian dan perubahan penilaian dikunci."
            : ($isPeriodeLocked && $selectedPeriode
                ? PeriodeLockService::lockBannerMessage((int) $selectedPeriode->tahun)
                : null);

        return [
            'periodes'          => $periodes,
            'selectedPeriode'   => $selectedPeriode,
            'periodeId'         => $periodeId,
            'isPeriodeNonAktif' => $isPeriodeNonAktif,
            'isPeriodeLocked'   => $isPeriodeLocked,
            'lockBannerMessage' => $lockBannerMessage,
            'canWrite'          => $this->canWrite($user),
            'canEditPenilaian'  => $this->canEditPeriode($user, $selectedPeriode),
        ];
    }

    /**
     * Backward compatibility untuk /starkes (redirect otomatis sesuai ?tab=).
     */
    public function index(Request $request): RedirectResponse
    {
        $rawTab = (string) $request->query('tab', 'dashboard');
        $params = $request->except('tab');

        return match ($rawTab) {
            'capaian-standar', 'penilaian' => redirect()->route('starkes.capaian', $params),
            'master-data', 'master'        => redirect()->route('starkes.master', $params),
            default                        => redirect()->route('starkes.dashboard', $params),
        };
    }

    /**
     * Halaman 1: Dashboard STARKES (KPI, Grafik & Rekap 16 Bab, Daftar Temuan/PR).
     */
    public function dashboard(Request $request)
    {
        $user = Auth::user();
        $ctx = $this->resolvePeriodeContext($request, $user);
        $aturan = $this->starkesService->getAturan();

        $filterBabId = $request->filled('filter_bab_id') ? (int) $request->query('filter_bab_id') : null;
        $filterStatusTl = $request->filled('filter_status_tl') ? (string) $request->query('filter_status_tl') : null;

        $dashboardData = $ctx['periodeId'] > 0
            ? $this->starkesService->getDashboardData($ctx['periodeId'], $filterBabId, $filterStatusTl)
            : [
                'aturan'      => $aturan,
                'kpi'         => $this->starkesService->computeKpiFromRecap([], $aturan),
                'bab_recap'   => [],
                'temuan_list' => collect(),
            ];

        return view('menu.Starkes.dashboard', [
            'canWrite'          => $ctx['canWrite'],
            'canEditPenilaian'  => $ctx['canEditPenilaian'],
            'canUpdateTl'       => $ctx['canEditPenilaian'] && ($user?->hasPermission('starkes_capaian') ?? false),
            'periodes'          => $ctx['periodes'],
            'selectedPeriode'   => $ctx['selectedPeriode'],
            'isPeriodeNonAktif' => $ctx['isPeriodeNonAktif'],
            'isPeriodeLocked'   => $ctx['isPeriodeLocked'],
            'lockBannerMessage' => $ctx['lockBannerMessage'],
            'aturan'            => $aturan,
            'kpi'               => $dashboardData['kpi'],
            'babRecap'          => $dashboardData['bab_recap'],
            'temuanList'        => $dashboardData['temuan_list'],
            'filterBabId'       => $filterBabId,
            'filterStatusTl'    => $filterStatusTl,
        ]);
    }

    /**
     * Halaman 2: Capaian Standar STARKES (Pemilih 16 Bab + Checklist Penilaian EP).
     */
    public function capaianStandar(Request $request)
    {
        $user = Auth::user();
        $ctx = $this->resolvePeriodeContext($request, $user);
        $aturan = $this->starkesService->getAturan();

        $babRecap = $ctx['periodeId'] > 0
            ? $this->starkesService->getBabRecap($ctx['periodeId'], $aturan)
            : [];

        $selectedBabId = null;
        $selectedBabRecap = null;
        $checklistEps = collect();
        $statusFilter = (string) $request->query('status', 'semua');
        $search = trim((string) $request->query('q', ''));

        if (!empty($babRecap)) {
            $reqBabId = $request->filled('bab_id') ? (int) $request->query('bab_id') : null;
            $reqBabKode = $request->filled('bab') ? strtoupper(trim((string) $request->query('bab'))) : null;

            foreach ($babRecap as $b) {
                if ($reqBabId && (int) $b['id'] === $reqBabId) {
                    $selectedBabRecap = $b;
                    break;
                }
                if ($reqBabKode && strtoupper((string) $b['kode']) === $reqBabKode) {
                    $selectedBabRecap = $b;
                    break;
                }
            }
            if (!$selectedBabRecap) {
                $selectedBabRecap = $babRecap[0];
            }
            $selectedBabId = (int) $selectedBabRecap['id'];

            if ($ctx['periodeId'] > 0) {
                $checklistEps = $this->starkesService->getChecklistByBab(
                    $ctx['periodeId'],
                    $selectedBabId,
                    $statusFilter,
                    $search
                );
            }
        }

        return view('menu.Starkes.capaian-standar', [
            'canWrite'          => $ctx['canWrite'],
            'canEditPenilaian'  => $ctx['canEditPenilaian'],
            'periodes'          => $ctx['periodes'],
            'selectedPeriode'   => $ctx['selectedPeriode'],
            'isPeriodeNonAktif' => $ctx['isPeriodeNonAktif'],
            'isPeriodeLocked'   => $ctx['isPeriodeLocked'],
            'lockBannerMessage' => $ctx['lockBannerMessage'],
            'aturan'            => $aturan,
            'babRecap'          => $babRecap,
            'selectedBabId'     => $selectedBabId,
            'selectedBabRecap'  => $selectedBabRecap,
            'checklistEps'      => $checklistEps,
            'statusFilter'      => $statusFilter,
            'search'            => $search,
        ]);
    }

    /**
     * Halaman 3: Master STARKES (Ambang Batas, Smart Import Excel, CRUD Bab & EP dengan pagination 25).
     */
    public function masterData(Request $request)
    {
        $user = Auth::user();
        $this->authorizeWrite($user, null, false);

        $aturan = $this->starkesService->getAturan();

        $masterBabFilter = $request->filled('master_bab_id') ? (int) $request->query('master_bab_id') : null;
        $masterSearch = trim((string) $request->query('master_q', ''));

        $masterBabs = StarkesBab::query()
            ->withCount([
                'eps',
                'eps as active_eps_count' => fn ($q) => $q->where('is_aktif', true),
            ])
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $epQuery = StarkesEp::query()
            ->with('bab:id,kode,nama,kelompok')
            ->join('tbl_starkes_bab as b', 'b.id', '=', 'tbl_starkes_ep.bab_id')
            ->select('tbl_starkes_ep.*')
            ->orderBy('b.urutan')
            ->orderBy('tbl_starkes_ep.urutan')
            ->orderBy('tbl_starkes_ep.id');

        if ($masterBabFilter) {
            $epQuery->where('tbl_starkes_ep.bab_id', $masterBabFilter);
        }
        if ($masterSearch !== '') {
            $term = '%' . $masterSearch . '%';
            $epQuery->where(function ($q) use ($term) {
                $q->where('tbl_starkes_ep.kode_ep', 'ILIKE', $term)
                    ->orWhere('tbl_starkes_ep.elemen_penilaian', 'ILIKE', $term)
                    ->orWhere('tbl_starkes_ep.bukti_regulasi', 'ILIKE', $term)
                    ->orWhere('b.kode', 'ILIKE', $term);
            });
        }

        $masterEps = $epQuery->paginate(25)->withQueryString();

        return view('menu.Starkes.master', [
            'aturan'          => $aturan,
            'masterBabs'      => $masterBabs,
            'masterEps'       => $masterEps,
            'masterBabFilter' => $masterBabFilter,
            'masterSearch'    => $masterSearch,
        ]);
    }

    /**
     * Simpan / reset penilaian 1 EP pada 1 periode (AJAX JSON).
     */
    public function savePenilaian(Request $request): JsonResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'periode_id'      => ['required', 'integer', 'exists:tbl_periode,id'],
            'ep_id'           => ['required', 'integer', 'exists:tbl_starkes_ep,id'],
            'skor'            => ['nullable', 'string', Rule::in(['10', '5', '0', 'TDD', ''])],
            'temuan'          => ['nullable', 'string', 'max:5000'],
            'rekomendasi_rtl' => ['nullable', 'string', 'max:5000'],
            'pic'             => ['nullable', 'string', 'max:150'],
            'target_selesai'  => ['nullable', 'date'],
            'status_tl'       => ['nullable', 'string', Rule::in(['belum', 'proses', 'selesai', ''])],
        ]);

        $periode = DB::table('tbl_periode')
            ->where('id', (int) $validated['periode_id'])
            ->first(['id', 'nama_periode', 'tahun', 'status']);

        $this->authorizeWrite($user, $periode, true);

        $ep = StarkesEp::query()->findOrFail((int) $validated['ep_id']);
        $skor = isset($validated['skor']) && $validated['skor'] !== '' ? (string) $validated['skor'] : null;

        // Validasi ketat: EP regulasi (opsi_skor === '10-0') dilarang diberi skor 5
        if ($ep->opsi_skor === StarkesEp::OPSI_10_0 && $skor === '5') {
            return response()->json([
                'ok'      => false,
                'message' => 'EP Regulasi (opsi skor 10-0) hanya menerima skor 10, 0, atau TDD.',
                'errors'  => [
                    'skor' => ['Skor 5 tidak berlaku untuk EP dengan opsi skor 10-0.'],
                ],
            ], 422);
        }

        $penilaianData = null;

        if ($skor === null) {
            StarkesPenilaian::query()
                ->where('periode_id', (int) $validated['periode_id'])
                ->where('ep_id', (int) $ep->id)
                ->delete();
        } else {
            $isTemuan = in_array($skor, ['5', '0'], true);
            $statusTl = null;
            if ($isTemuan) {
                $rawStatus = trim((string) ($validated['status_tl'] ?? ''));
                $statusTl = in_array($rawStatus, ['belum', 'proses', 'selesai'], true)
                    ? $rawStatus
                    : StarkesPenilaian::STATUS_BELUM;
            }

            $penilaian = StarkesPenilaian::updateOrCreate(
                [
                    'periode_id' => (int) $validated['periode_id'],
                    'ep_id'      => (int) $ep->id,
                ],
                [
                    'skor'            => $skor,
                    'temuan'          => $isTemuan ? ($this->nullIfEmpty($validated['temuan'] ?? null)) : null,
                    'rekomendasi_rtl' => $isTemuan ? ($this->nullIfEmpty($validated['rekomendasi_rtl'] ?? null)) : null,
                    'pic'             => $isTemuan ? ($this->nullIfEmpty($validated['pic'] ?? null)) : null,
                    'target_selesai'  => $isTemuan ? ($validated['target_selesai'] ?? null) : null,
                    'status_tl'       => $statusTl,
                    'dinilai_oleh'    => $user->id,
                    'dinilai_at'      => now(),
                ]
            );

            $penilaianData = [
                'id'              => $penilaian->id,
                'skor'            => $penilaian->skor,
                'temuan'          => $penilaian->temuan,
                'rekomendasi_rtl' => $penilaian->rekomendasi_rtl,
                'pic'             => $penilaian->pic,
                'target_selesai'  => $penilaian->target_selesai?->format('Y-m-d'),
                'status_tl'       => $penilaian->status_tl,
                'dinilai_at'      => $penilaian->dinilai_at?->format('d/m/Y H:i'),
                'penilai_nama'    => $user->nama_lengkap,
            ];
        }

        $babRecap = $this->starkesService->getBabRecap((int) $validated['periode_id']);
        $kpi = $this->starkesService->computeKpiFromRecap($babRecap);
        $babSummary = null;
        foreach ($babRecap as $b) {
            if ((int) $b['id'] === (int) $ep->bab_id) {
                $babSummary = $b;
                break;
            }
        }

        return response()->json([
            'ok'          => true,
            'message'     => $skor === null ? 'Penilaian dikosongkan.' : 'Penilaian berhasil disimpan.',
            'penilaian'   => $penilaianData,
            'bab_summary' => $babSummary,
            'kpi'         => $kpi,
        ]);
    }

    /**
     * Update cepat Status TL temuan dari Halaman Dashboard STARKES.
     */
    public function updateStatusTl(Request $request, StarkesPenilaian $penilaian): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        $periode = DB::table('tbl_periode')
            ->where('id', (int) $penilaian->periode_id)
            ->first(['id', 'nama_periode', 'tahun', 'status']);

        $this->authorizeWrite($user, $periode, true);

        $validated = $request->validate([
            'status_tl' => ['required', 'string', Rule::in(['belum', 'proses', 'selesai'])],
        ]);

        $penilaian->update([
            'status_tl' => $validated['status_tl'],
        ]);

        if ($request->expectsJson()) {
            $babRecap = $this->starkesService->getBabRecap((int) $penilaian->periode_id);
            return response()->json([
                'ok'        => true,
                'message'   => 'Status tindak lanjut diperbarui.',
                'status_tl' => $penilaian->status_tl,
                'kpi'       => $this->starkesService->computeKpiFromRecap($babRecap),
            ]);
        }

        return back()->with('success', 'Status tindak lanjut temuan berhasil diperbarui.');
    }

    /**
     * Export PDF rapor capaian 16 Bab + daftar Temuan/PR pada periode terpilih.
     */
    public function exportPdf(Request $request)
    {
        $requestedPeriodeId = $request->filled('periode_id') ? (int) $request->query('periode_id') : null;
        $selectedPeriode = $this->starkesService->resolvePeriode($requestedPeriodeId);
        $periodeId = $selectedPeriode ? (int) $selectedPeriode->id : 0;

        $filterBabId = $request->filled('filter_bab_id') ? (int) $request->query('filter_bab_id') : null;
        $filterStatusTl = $request->filled('filter_status_tl') ? (string) $request->query('filter_status_tl') : null;

        $data = $periodeId > 0
            ? $this->starkesService->getDashboardData($periodeId, $filterBabId, $filterStatusTl)
            : [
                'aturan'      => $this->starkesService->getAturan(),
                'kpi'         => $this->starkesService->computeKpiFromRecap([]),
                'bab_recap'   => [],
                'temuan_list' => collect(),
            ];

        $logoPath = public_path('img/logo_azra.png');
        if (!file_exists($logoPath)) {
            $logoPath = public_path('favicon_azra.png');
        }
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/' . pathinfo($logoPath, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('menu.ExportPdf.starkes', [
            'selectedPeriode' => $selectedPeriode,
            'aturan'          => $data['aturan'],
            'kpi'             => $data['kpi'],
            'babRecap'        => $data['bab_recap'],
            'temuanList'      => $data['temuan_list'],
            'logoBase64'      => $logoBase64,
            'printedAt'       => now()->format('d/m/Y H:i'),
            'printedBy'       => Auth::user()?->nama_lengkap ?? '-',
        ])->setPaper('a4', 'portrait');

        $tahunLabel = $selectedPeriode ? $selectedPeriode->tahun : date('Y');
        $filename = "Rapor_Audit_Akreditasi_STARKES_{$tahunLabel}.pdf";

        return $pdf->stream($filename);
    }

    /**
     * Perbarui ambang batas warna rapor STARKES (tbl_starkes_aturan).
     */
    public function updateAturan(Request $request): RedirectResponse
    {
        $this->authorizeWrite(Auth::user(), null, false);

        $validated = $request->validate([
            'batas_kuning' => ['required', 'numeric', 'gt:0', 'lt:100'],
            'batas_hijau'  => ['required', 'numeric', 'gt:batas_kuning', 'lte:100'],
            'label_hijau'  => ['required', 'string', 'max:60'],
            'label_kuning' => ['required', 'string', 'max:60'],
            'label_merah'  => ['required', 'string', 'max:60'],
            'warna_hijau'  => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'warna_kuning' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'warna_merah'  => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [
            'batas_hijau.gt' => 'Batas Kategori Baik harus lebih besar dari Batas Kategori Menengah.',
        ]);

        $aturan = StarkesAturan::query()->orderBy('id')->first();
        if ($aturan) {
            $aturan->update($validated);
        } else {
            StarkesAturan::create($validated);
        }

        $this->starkesService->clearAturanCache();

        return redirect()
            ->route('starkes.master')
            ->with('success', 'Pengaturan ambang batas warna STARKES berhasil diperbarui.');
    }

    /**
     * Smart Import file .xlsx / .csv khusus ke Master EP (tidak menimpa penilaian audit).
     */
    public function importExcel(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $this->authorizeWrite($user, null, false);

        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $uploaded = $request->file('file');
        $ext = strtolower((string) $uploaded->getClientOriginalExtension());
        if (!in_array($ext, ['xlsx', 'csv'], true)) {
            return redirect()
                ->route('starkes.master')
                ->with('error', 'Format file tidak valid. Unggah file .xlsx atau .csv.');
        }

        try {
            $summary = $this->importService->importFile(
                $uploaded->getRealPath(),
                $ext,
                null,
                false,
                $user->id
            );

            $msg = "Import selesai (sheet {$summary['sheet_name']}, header baris {$summary['header_row']}): "
                . "{$summary['created']} EP baru, {$summary['updated']} diperbarui, "
                . "{$summary['duplicates_skipped']} baris duplikat dilewati"
                . ($summary['failed'] > 0 ? ", {$summary['failed']} gagal" : '') . '.';

            return redirect()
                ->route('starkes.master')
                ->with('success', $msg)
                ->with('starkes_import_summary', $summary);
        } catch (\Throwable $e) {
            return redirect()
                ->route('starkes.master')
                ->with('error', 'Gagal mengimpor file: ' . $e->getMessage());
        }
    }

    /**
     * Unduh file template .xlsx STARKES.
     */
    public function downloadTemplate(): BinaryFileResponse
    {
        $this->authorizeWrite(Auth::user(), null, false);

        $tmpXlsx = $this->importService->generateTemplateXlsx();

        return response()
            ->download($tmpXlsx, 'Template_Audit_Akreditasi_STARKES.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Tambah Bab baru pada tbl_starkes_bab.
     */
    public function storeBab(Request $request): RedirectResponse
    {
        $this->authorizeWrite(Auth::user(), null, false);

        $validated = $request->validate([
            'kode'     => ['required', 'string', 'max:20', 'unique:tbl_starkes_bab,kode'],
            'nama'     => ['required', 'string', 'max:150'],
            'kelompok' => ['required', 'string', 'max:100'],
            'urutan'   => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        StarkesBab::create([
            'kode'     => strtoupper(trim($validated['kode'])),
            'nama'     => trim($validated['nama']),
            'kelompok' => trim($validated['kelompok']),
            'urutan'   => (int) ($validated['urutan'] ?? ((StarkesBab::max('urutan') ?? 0) + 1)),
            'is_aktif' => true,
        ]);

        return back()->with('success', 'Bab STARKES berhasil ditambahkan.');
    }

    /**
     * Perbarui data Bab pada tbl_starkes_bab.
     */
    public function updateBab(Request $request, StarkesBab $bab): RedirectResponse
    {
        $this->authorizeWrite(Auth::user(), null, false);

        $validated = $request->validate([
            'kode'     => ['required', 'string', 'max:20', Rule::unique('tbl_starkes_bab', 'kode')->ignore($bab->id)],
            'nama'     => ['required', 'string', 'max:150'],
            'kelompok' => ['required', 'string', 'max:100'],
            'urutan'   => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $bab->update([
            'kode'     => strtoupper(trim($validated['kode'])),
            'nama'     => trim($validated['nama']),
            'kelompok' => trim($validated['kelompok']),
            'urutan'   => (int) ($validated['urutan'] ?? $bab->urutan),
        ]);

        return back()->with('success', "Bab {$bab->kode} berhasil diperbarui.");
    }

    /**
     * Toggle status aktif/non-aktif Bab.
     */
    public function toggleBab(StarkesBab $bab): RedirectResponse
    {
        $this->authorizeWrite(Auth::user(), null, false);

        $bab->update(['is_aktif' => !$bab->is_aktif]);
        $label = $bab->is_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Bab {$bab->kode} berhasil {$label}.");
    }

    /**
     * Tambah Elemen Penilaian (EP) manual.
     */
    public function storeEp(Request $request): RedirectResponse
    {
        $this->authorizeWrite(Auth::user(), null, false);

        $validated = $request->validate([
            'bab_id'           => ['required', 'integer', 'exists:tbl_starkes_bab,id'],
            'kode_ep'          => [
                'required',
                'string',
                'max:100',
                Rule::unique('tbl_starkes_ep', 'kode_ep')->where(fn ($q) => $q->where('bab_id', $request->input('bab_id'))),
            ],
            'elemen_penilaian' => ['required', 'string'],
            'kode_metode'      => ['nullable', 'string', 'max:40'],
            'bukti_regulasi'   => ['nullable', 'string'],
            'metode_audit'     => ['nullable', 'string'],
            'opsi_skor'        => ['required', 'string', Rule::in(StarkesEp::VALID_OPSI_SKOR)],
            'urutan'           => ['nullable', 'integer', 'min:0'],
        ]);

        $nextUrutan = (int) ($validated['urutan'] ?? ((StarkesEp::where('bab_id', $validated['bab_id'])->max('urutan') ?? 0) + 1));

        StarkesEp::create([
            'bab_id'           => (int) $validated['bab_id'],
            'kode_ep'          => preg_replace('/\s+/', ' ', trim($validated['kode_ep'])),
            'elemen_penilaian' => trim($validated['elemen_penilaian']),
            'kode_metode'      => $this->nullIfEmpty($validated['kode_metode'] ?? null),
            'bukti_regulasi'   => $this->nullIfEmpty($validated['bukti_regulasi'] ?? null),
            'metode_audit'     => $this->nullIfEmpty($validated['metode_audit'] ?? null),
            'opsi_skor'        => $validated['opsi_skor'],
            'urutan'           => $nextUrutan,
            'is_aktif'         => true,
        ]);

        return back()->with('success', 'Elemen Penilaian (EP) berhasil ditambahkan.');
    }

    /**
     * Perbarui Elemen Penilaian (EP) manual.
     */
    public function updateEp(Request $request, StarkesEp $ep): RedirectResponse
    {
        $this->authorizeWrite(Auth::user(), null, false);

        $validated = $request->validate([
            'bab_id'           => ['required', 'integer', 'exists:tbl_starkes_bab,id'],
            'kode_ep'          => [
                'required',
                'string',
                'max:100',
                Rule::unique('tbl_starkes_ep', 'kode_ep')
                    ->where(fn ($q) => $q->where('bab_id', $request->input('bab_id')))
                    ->ignore($ep->id),
            ],
            'elemen_penilaian' => ['required', 'string'],
            'kode_metode'      => ['nullable', 'string', 'max:40'],
            'bukti_regulasi'   => ['nullable', 'string'],
            'metode_audit'     => ['nullable', 'string'],
            'opsi_skor'        => ['required', 'string', Rule::in(StarkesEp::VALID_OPSI_SKOR)],
            'urutan'           => ['nullable', 'integer', 'min:0'],
        ]);

        $ep->update([
            'bab_id'           => (int) $validated['bab_id'],
            'kode_ep'          => preg_replace('/\s+/', ' ', trim($validated['kode_ep'])),
            'elemen_penilaian' => trim($validated['elemen_penilaian']),
            'kode_metode'      => $this->nullIfEmpty($validated['kode_metode'] ?? null),
            'bukti_regulasi'   => $this->nullIfEmpty($validated['bukti_regulasi'] ?? null),
            'metode_audit'     => $this->nullIfEmpty($validated['metode_audit'] ?? null),
            'opsi_skor'        => $validated['opsi_skor'],
            'urutan'           => (int) ($validated['urutan'] ?? $ep->urutan),
        ]);

        return back()->with('success', "Elemen Penilaian {$ep->kode_ep} berhasil diperbarui.");
    }

    /**
     * Toggle status aktif/non-aktif EP.
     */
    public function toggleEp(StarkesEp $ep): RedirectResponse
    {
        $this->authorizeWrite(Auth::user(), null, false);

        $ep->update(['is_aktif' => !$ep->is_aktif]);
        $label = $ep->is_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "EP {$ep->kode_ep} berhasil {$label}.");
    }

    private function nullIfEmpty(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $t = trim($val);
        return $t === '' ? null : $t;
    }
}
