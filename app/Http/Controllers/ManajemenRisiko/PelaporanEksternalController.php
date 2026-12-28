<?php

namespace App\Http\Controllers\ManajemenRisiko;

use App\Http\Controllers\Controller;
use App\Models\ManajemenRisiko\PelaporanEksternalLog;
use App\Models\ManajemenRisiko\PelaporanEksternalMaster;
use App\Services\Ikp\IkpAksesService;
use App\Services\MasterCacheService;
use App\Services\PeriodeLockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PelaporanEksternalController extends Controller
{
    /**
     * Susun data kartu 12 laporan + matriks riwayat tahunan untuk tampilan web & Export PDF.
     * Memperhitungkan siklus bulanan (12x/tahun) dan triwulan PPRA (4x/tahun: bulan 1, 4, 7, 10).
     *
     * @return array<string, mixed>
     */
    private function buildMatrixData(int $tahun, int $selectedBulan, bool $isTimMutu = false): array
    {
        $user = Auth::user();
        $masters = MasterCacheService::pelaporanEksternalMasters();

        $logsYear = PelaporanEksternalLog::query()
            ->select(['id', 'master_id', 'tahun', 'bulan', 'tanggal_lapor', 'file_name', 'catatan'])
            ->where('tahun', $tahun)
            ->get()
            ->groupBy('master_id');

        $cards = [];
        $wajibBulan = 0;
        $terlaporBulan = 0;
        $tepatWaktuBulan = 0;
        $terlambatBulan = 0;
        $belumBulan = 0;
        $overdueBelumBulan = 0;
        $totalLogTahun = 0;
        $totalTepatTahun = 0;
        $totalTelatTahun = 0;
        $totalOverdueTahun = 0;
        $targetTahun = 0;
        $bulananCount = 0;
        $triwulanCount = 0;
        $triwulanDescriptions = [];
        $monthlyTotals = array_fill(1, 12, 0);
        $monthlyTargets = array_fill(1, 12, 0);

        foreach ($masters as $m) {
            $mLogs = $logsYear->get($m->id, collect());
            $logsByMonth = $mLogs->keyBy('bulan');
            $isTriwulan = $m->isTriwulan();
            $scheduledMonths = $m->scheduledMonths();
            if ($isTriwulan) {
                $triwulanCount++;
                $triwulanDescriptions[] = $m->kode . ' (bulan ' . implode(', ', $scheduledMonths) . ')';
            } else {
                $bulananCount++;
            }
            $annualTarget = $m->targetPerTahun();
            $targetTahun += $annualTarget;

            $isScheduledCurrent = $m->isScheduledForMonth($selectedBulan);
            $currentLog = $isScheduledCurrent ? $logsByMonth->get($selectedBulan) : null;
            $currentTimeliness = $currentLog
                ? ($m->evaluateTimeliness($currentLog->tanggal_lapor, $tahun, $selectedBulan) ?? 'tepat_waktu')
                : null;

            $monthsMap = [];
            $rowTepat = 0;
            $rowTelat = 0;
            $annualCount = 0;

            for ($b = 1; $b <= 12; $b++) {
                $isSched = in_array($b, $scheduledMonths, true);
                if (!$isSched) {
                    $monthsMap[$b] = [
                        'log' => null,
                        'status' => 'tidak_wajib',
                        'scheduled' => false,
                    ];
                    continue;
                }

                $monthlyTargets[$b]++;
                $bLog = $logsByMonth->get($b);
                if ($bLog) {
                    $monthlyTotals[$b]++;
                    $annualCount++;
                    $tl = $m->evaluateTimeliness($bLog->tanggal_lapor, $tahun, $b) ?? 'tepat_waktu';
                    if ($tl === 'terlambat') {
                        $rowTelat++;
                        $totalTelatTahun++;
                    } else {
                        $rowTepat++;
                        $totalTepatTahun++;
                    }
                    $monthsMap[$b] = [
                        'log' => $bLog,
                        'status' => $tl,
                        'scheduled' => true,
                    ];
                } else {
                    $isOverdue = $m->isOverdue($tahun, $b);
                    if ($isOverdue) {
                        $totalOverdueTahun++;
                    }
                    $monthsMap[$b] = [
                        'log' => null,
                        'status' => $isOverdue ? 'belum_terlambat' : 'belum',
                        'scheduled' => true,
                        'overdue' => $isOverdue,
                    ];
                }
            }

            $annualPct = $annualTarget > 0 ? (int) round(($annualCount / $annualTarget) * 100) : 0;
            $totalLogTahun += $annualCount;

            $currentIsOverdue = $isScheduledCurrent && !$currentLog && $m->isOverdue($tahun, $selectedBulan);

            // Ringkasan bulan terpilih — hanya hitung laporan yang memang wajib di bulan tersebut
            if ($isScheduledCurrent) {
                $wajibBulan++;
                if ($currentLog) {
                    $terlaporBulan++;
                    if ($currentTimeliness === 'terlambat') {
                        $terlambatBulan++;
                    } else {
                        $tepatWaktuBulan++;
                    }
                } else {
                    $belumBulan++;
                    if ($currentIsOverdue) {
                        $overdueBelumBulan++;
                    }
                }
            }

            // Data slot TW dinamis berdasarkan scheduledSlots() khusus laporan triwulan
            $twSlots = [];
            if ($isTriwulan) {
                foreach ($m->scheduledSlots() as $slotNum => $slotMeta) {
                    $slotMonth = $slotMeta['bulan'];
                    $sCell = $monthsMap[$slotMonth] ?? ['log' => null, 'status' => 'belum'];
                    $sLog = $sCell['log'];
                    $twSlots[$slotNum] = [
                        'slot' => $slotNum,
                        'bulan' => $slotMonth,
                        'label' => $slotMeta['label'],
                        'status' => $sCell['status'],
                        'has_log' => $sLog !== null,
                        'tanggal_lapor' => $sLog?->tanggal_lapor?->format('Y-m-d') ?? '',
                        'catatan' => $sLog?->catatan ?? '',
                        'file_name' => $sLog?->file_name ?? '',
                        'file_url' => $sLog ? route('pelaporan-eksternal.file', $sLog) : '',
                        'download_url' => $sLog ? route('pelaporan-eksternal.file', ['log' => $sLog->id, 'download' => 1]) : '',
                        'delete_url' => $sLog ? route('pelaporan-eksternal.destroy', $sLog) : '',
                        'can_modify' => ($isTimMutu || !$m->isOverdue($tahun, $slotMonth))
                            && !PeriodeLockService::isMonthClosed($tahun, $slotMonth, $user),
                    ];
                }
            }

            $cards[] = [
                'master' => $m,
                'is_triwulan' => $isTriwulan,
                'is_scheduled_current' => $isScheduledCurrent,
                'annual_count' => $annualCount,
                'annual_target' => $annualTarget,
                'annual_pct' => $annualPct,
                'current_log' => $currentLog,
                'current_timeliness' => $currentTimeliness,
                'current_is_overdue' => $currentIsOverdue,
                'current_periode_locked' => PeriodeLockService::isMonthClosed($tahun, $selectedBulan, $user),
                'current_can_modify' => ($isTimMutu || !$m->isOverdue($tahun, $selectedBulan))
                    && !PeriodeLockService::isMonthClosed($tahun, $selectedBulan, $user),
                'effective_deadline_day' => $m->effectiveDeadlineDay($tahun, $selectedBulan),
                'months_map' => $monthsMap,
                'tw_slots' => $twSlots,
                'tepat_count' => $rowTepat,
                'telat_count' => $rowTelat,
            ];
        }

        $totalMaster = $masters->count();
        $persenBulan = $wajibBulan > 0 ? (int) round(($terlaporBulan / $wajibBulan) * 100) : 0;

        return [
            'cards' => $cards,
            'monthly_totals' => $monthlyTotals,
            'monthly_targets' => $monthlyTargets,
            'summary' => [
                'total_master' => $totalMaster,
                'bulanan_count' => $bulananCount,
                'triwulan_count' => $triwulanCount,
                'triwulan_summary' => implode('; ', $triwulanDescriptions),
                'wajib_bulan' => $wajibBulan,
                'terlapor_bulan' => $terlaporBulan,
                'tepat_waktu_bulan' => $tepatWaktuBulan,
                'terlambat_bulan' => $terlambatBulan,
                'belum_bulan' => $belumBulan,
                'overdue_belum_bulan' => $overdueBelumBulan,
                'persen_bulan' => $persenBulan,
                'total_log_tahun' => $totalLogTahun,
                'total_tepat_tahun' => $totalTepatTahun,
                'total_telat_tahun' => $totalTelatTahun,
                'total_overdue_tahun' => $totalOverdueTahun,
                'target_tahun' => $targetTahun,
            ],
        ];
    }

    public function index(Request $request): View
    {
        $tahunBerjalan = PeriodeLockService::getActiveYear();
        $bulanBerjalan = (int) now()->month;

        $selectedTahun = $request->filled('tahun') ? (int) $request->input('tahun') : $tahunBerjalan;
        $selectedBulan = $request->filled('bulan') ? max(1, min(12, (int) $request->input('bulan'))) : $bulanBerjalan;

        $tahunDb = PelaporanEksternalLog::query()->distinct()->pluck('tahun')->map(fn ($y) => (int) $y)->all();
        $tahunList = array_values(array_unique(array_merge([$tahunBerjalan], PeriodeLockService::getPeriodeYears(), $tahunDb)));
        rsort($tahunList);

        $user = Auth::user();
        $canManageMaster = (bool) $user?->hasPermission('cap_mr_kelola_semua_unit');
        $isPeriodeLocked = PeriodeLockService::isMonthClosed($selectedTahun, $selectedBulan, $user);
        $lockBanner = PeriodeLockService::lockBannerMessage($selectedTahun, $selectedBulan);
        $matrix = $this->buildMatrixData($selectedTahun, $selectedBulan, $canManageMaster);

        return view('menu.PelaporanEksternal.index', [
            'cards' => $matrix['cards'],
            'monthlyTotals' => $matrix['monthly_totals'],
            'monthlyTargets' => $matrix['monthly_targets'],
            'summary' => $matrix['summary'],
            'tahunList' => $tahunList,
            'selectedTahun' => $selectedTahun,
            'selectedBulan' => $selectedBulan,
            'canManageMaster' => $canManageMaster,
            'isPeriodeLocked' => $isPeriodeLocked,
            'lockBanner' => $lockBanner,
        ]);
    }

    /**
     * Simpan atau perbarui bukti pelaporan eksternal (foto/screenshot JPG/PNG atau PDF) untuk bulan/periode terpilih.
     */
    public function storeOrUpdate(Request $request, PelaporanEksternalMaster $master): RedirectResponse
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $bulan = max(1, min(12, (int) $request->input('bulan', now()->month)));

        if (!$master->isScheduledForMonth($bulan)) {
            $bulanList = implode(', ', $master->scheduledMonths());

            return back()->with('error', "Laporan {$master->kode} menggunakan siklus Triwulan dan hanya dijadwalkan pada bulan: {$bulanList}.");
        }

        $existing = PelaporanEksternalLog::query()
            ->where('master_id', $master->id)
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->first();

        $user = Auth::user();
        $isTimMutu = (bool) $user?->hasPermission('cap_mr_kelola_semua_unit');
        PeriodeLockService::abortIfLocked($tahun, $bulan, $user);

        if ($existing !== null && !$isTimMutu && $master->isOverdue($tahun, $bulan)) {
            abort(403, 'Batas waktu pelaporan telah terlewati. Penggantian atau perubahan bukti pelaporan terkunci untuk akun Unit; hubungi Tim Mutu atau Administrator jika diperlukan revisi.');
        }

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'penanggung_jawab' => ['nullable', 'string', 'max:120'],
            'catatan' => ['nullable', 'string'],
            'file_bukti' => [$existing ? 'nullable' : 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'file_bukti.required' => 'Mohon unggah bukti screenshot/foto (JPG/PNG) atau dokumen PDF pelaporan.',
            'file_bukti.mimes' => 'Format file bukti harus JPG, PNG, atau PDF.',
            'file_bukti.max' => 'Ukuran file bukti maksimal 5 MB.',
        ]);

        // Kunci tanggal_lapor sesuai waktu unggah sistem (anti-backdate):
        // - Upload baru: selalu gunakan tanggal server saat ini (now()->toDateString()).
        // - Edit data tersimpan: pertahankan tanggal_lapor asli sistem (tidak bisa dimundurkan).
        $lockedTanggalLapor = $existing && $existing->tanggal_lapor
            ? $existing->tanggal_lapor->format('Y-m-d')
            : now()->format('Y-m-d');

        if ($request->has('penanggung_jawab')) {
            $pic = trim((string) ($validated['penanggung_jawab'] ?? ''));
            $master->update(['penanggung_jawab' => $pic !== '' ? $pic : null]);
            MasterCacheService::clearPelaporanEksternal();
        }

        $oldFilePath = $existing?->file_path;
        $filePath = $oldFilePath;
        $fileName = $existing?->file_name;
        $replacedFile = false;

        if ($request->hasFile('file_bukti') && $request->file('file_bukti')->isValid()) {
            $file = $request->file('file_bukti');
            $fileName = $file->getClientOriginalName();
            $filePath = $file->store('pelaporan_eksternal', 'local');
            $replacedFile = true;
        }

        PelaporanEksternalLog::updateOrCreate(
            [
                'master_id' => $master->id,
                'tahun' => (int) $validated['tahun'],
                'bulan' => (int) $validated['bulan'],
            ],
            [
                'tanggal_lapor' => $lockedTanggalLapor,
                'file_path' => $filePath,
                'file_name' => $fileName,
                'catatan' => ($validated['catatan'] ?? '') !== '' ? trim($validated['catatan']) : null,
                'uploaded_by' => Auth::id(),
            ]
        );

        if ($replacedFile && $oldFilePath && $oldFilePath !== $filePath && Storage::disk('local')->exists($oldFilePath)) {
            Storage::disk('local')->delete($oldFilePath);
        }

        $redirectBulan = $request->filled('return_bulan')
            ? max(1, min(12, (int) $request->input('return_bulan')))
            : (int) $validated['bulan'];

        return redirect()
            ->route('pelaporan-eksternal.index', ['tahun' => $validated['tahun'], 'bulan' => $redirectBulan])
            ->with('success', "Bukti pelaporan {$master->kode} berhasil disimpan.");
    }

    /**
     * Preview inline / unduh bukti pelaporan eksternal (privat via Storage::disk('local')).
     */
    public function viewFile(PelaporanEksternalLog $log): BinaryFileResponse|StreamedResponse
    {
        if (!$log->file_path || !Storage::disk('local')->exists($log->file_path)) {
            abort(404, 'File bukti pelaporan tidak ditemukan di server.');
        }

        $safeName = str_replace(['"', "\r", "\n"], '', $log->file_name ?: basename($log->file_path));

        if (request()->query('download') == '1') {
            return Storage::disk('local')->download($log->file_path, $safeName);
        }

        $path = Storage::disk('local')->path($log->file_path);
        $mime = mime_content_type($path) ?: 'application/octet-stream';

        return response()->file($path, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $safeName . '"',
        ]);
    }

    public function destroy(Request $request, PelaporanEksternalLog $log): RedirectResponse
    {
        $user = Auth::user();
        $isTimMutu = (bool) $user?->hasPermission('cap_mr_kelola_semua_unit');
        PeriodeLockService::abortIfLocked((int) $log->tahun, (int) $log->bulan, $user);
        $master = $log->master;

        if (!$isTimMutu && $master && $master->isOverdue((int) $log->tahun, (int) $log->bulan)) {
            abort(403, 'Batas waktu pelaporan telah terlewati. Penghapusan bukti pelaporan terkunci untuk akun Unit; hubungi Tim Mutu atau Administrator jika diperlukan.');
        }

        $tahun = $log->tahun;
        $bulan = $request->filled('return_bulan')
            ? max(1, min(12, (int) $request->input('return_bulan')))
            : $log->bulan;

        if ($log->file_path && Storage::disk('local')->exists($log->file_path)) {
            Storage::disk('local')->delete($log->file_path);
        }
        $log->delete();

        return redirect()
            ->route('pelaporan-eksternal.index', ['tahun' => $tahun, 'bulan' => $bulan])
            ->with('success', 'Bukti pelaporan eksternal berhasil dihapus.');
    }

    /**
     * Export PDF Matriks Riwayat Tahunan (12 Laporan Wajib — Bulan 1 s.d. 12).
     */
    public function exportPdf(Request $request): Response
    {
        $tahun = $request->filled('tahun') ? (int) $request->input('tahun') : PeriodeLockService::getActiveYear();
        $bulan = $request->filled('bulan') ? max(1, min(12, (int) $request->input('bulan'))) : (int) now()->month;

        $matrix = $this->buildMatrixData($tahun, $bulan);

        $logoPath = public_path('assets/logo/logo-azraa.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('menu.ExportPdf.pelaporan-eksternal', [
            'tahun' => $tahun,
            'cards' => $matrix['cards'],
            'monthlyTotals' => $matrix['monthly_totals'],
            'monthlyTargets' => $matrix['monthly_targets'],
            'summary' => $matrix['summary'],
            'logoBase64' => $logoBase64,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('A4', 'landscape');

        return $pdf->stream("Laporan_Pelaporan_Eksternal_{$tahun}.pdf");
    }

    // ------------------------------------------------------------------
    // Kelola Master Pelaporan Eksternal (Khusus Administrator & Tim Mutu)
    // ------------------------------------------------------------------
    private function authorizeMasterManager(): void
    {
        if (!Auth::user()?->hasPermission('cap_mr_kelola_semua_unit')) {
            abort(403, 'Anda tidak memiliki izin untuk mengelola Master Pelaporan Eksternal.');
        }
    }

    public function masterIndex(): View
    {
        $this->authorizeMasterManager();

        $masters = MasterCacheService::pelaporanEksternalMasters(false);

        return view('menu.PelaporanEksternal.master', [
            'masters' => $masters,
            'namaBulan' => PelaporanEksternalMaster::NAMA_BULAN,
        ]);
    }

    public function storeMaster(Request $request): RedirectResponse
    {
        $this->authorizeMasterManager();

        $request->merge(['kode' => strtoupper(trim((string) $request->input('kode', '')))]);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('tbl_pelaporan_eksternal_master', 'kode')],
            'nama' => ['required', 'string', 'max:180'],
            'siklus' => ['required', Rule::in([PelaporanEksternalMaster::SIKLUS_BULANAN, PelaporanEksternalMaster::SIKLUS_TRIWULAN])],
            'deadline_tanggal' => ['required', 'integer', 'min:1', 'max:31'],
            'bulan_jadwal' => ['nullable', 'array'],
            'bulan_jadwal.*' => ['integer', 'min:1', 'max:12'],
            'penanggung_jawab' => ['nullable', 'string', 'max:120'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'kode.unique' => 'Kode laporan eksternal sudah terdaftar.',
            'deadline_tanggal.min' => 'Tanggal deadline minimal 1.',
            'deadline_tanggal.max' => 'Tanggal deadline maksimal 31.',
        ]);

        $bulanJadwal = null;
        if ($validated['siklus'] === PelaporanEksternalMaster::SIKLUS_TRIWULAN) {
            $months = array_values(array_unique(array_map('intval', $validated['bulan_jadwal'] ?? [])));
            sort($months);
            $bulanJadwal = !empty($months) ? $months : PelaporanEksternalMaster::TRIWULAN_MONTHS;
        }

        $urutan = $validated['urutan'] ?? ((int) PelaporanEksternalMaster::max('urutan') + 1);

        PelaporanEksternalMaster::create([
            'kode' => $validated['kode'],
            'nama' => trim($validated['nama']),
            'siklus' => $validated['siklus'],
            'bulan_jadwal' => $bulanJadwal,
            'deadline_tanggal' => (int) $validated['deadline_tanggal'],
            'penanggung_jawab' => ($validated['penanggung_jawab'] ?? '') !== '' ? trim($validated['penanggung_jawab']) : null,
            'urutan' => (int) $urutan,
            'is_aktif' => true,
        ]);

        MasterCacheService::clearPelaporanEksternal();

        return redirect()
            ->route('pelaporan-eksternal.master.index')
            ->with('success', "Master laporan {$validated['kode']} berhasil ditambahkan.");
    }

    public function updateMaster(Request $request, PelaporanEksternalMaster $master): RedirectResponse
    {
        $this->authorizeMasterManager();

        $request->merge(['kode' => strtoupper(trim((string) $request->input('kode', '')))]);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('tbl_pelaporan_eksternal_master', 'kode')->ignore($master->id)],
            'nama' => ['required', 'string', 'max:180'],
            'siklus' => ['required', Rule::in([PelaporanEksternalMaster::SIKLUS_BULANAN, PelaporanEksternalMaster::SIKLUS_TRIWULAN])],
            'deadline_tanggal' => ['required', 'integer', 'min:1', 'max:31'],
            'bulan_jadwal' => ['nullable', 'array'],
            'bulan_jadwal.*' => ['integer', 'min:1', 'max:12'],
            'penanggung_jawab' => ['nullable', 'string', 'max:120'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $bulanJadwal = null;
        if ($validated['siklus'] === PelaporanEksternalMaster::SIKLUS_TRIWULAN) {
            $months = array_values(array_unique(array_map('intval', $validated['bulan_jadwal'] ?? [])));
            sort($months);
            $bulanJadwal = !empty($months) ? $months : PelaporanEksternalMaster::TRIWULAN_MONTHS;
        }

        $master->update([
            'kode' => $validated['kode'],
            'nama' => trim($validated['nama']),
            'siklus' => $validated['siklus'],
            'bulan_jadwal' => $bulanJadwal,
            'deadline_tanggal' => (int) $validated['deadline_tanggal'],
            'penanggung_jawab' => ($validated['penanggung_jawab'] ?? '') !== '' ? trim($validated['penanggung_jawab']) : null,
            'urutan' => (int) ($validated['urutan'] ?? $master->urutan),
        ]);

        MasterCacheService::clearPelaporanEksternal();

        return redirect()
            ->route('pelaporan-eksternal.master.index')
            ->with('success', "Master laporan {$master->kode} berhasil diperbarui.");
    }

    public function toggleMaster(PelaporanEksternalMaster $master): RedirectResponse
    {
        $this->authorizeMasterManager();

        $master->update(['is_aktif' => !$master->is_aktif]);
        MasterCacheService::clearPelaporanEksternal();

        $statusLabel = $master->is_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('pelaporan-eksternal.master.index')
            ->with('success', "Master laporan {$master->kode} berhasil {$statusLabel}.");
    }
}
