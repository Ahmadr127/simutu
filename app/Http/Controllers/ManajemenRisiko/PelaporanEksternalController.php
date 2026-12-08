<?php

namespace App\Http\Controllers\ManajemenRisiko;

use App\Http\Controllers\Controller;
use App\Models\ManajemenRisiko\PelaporanEksternalLog;
use App\Models\ManajemenRisiko\PelaporanEksternalMaster;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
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
    private function buildMatrixData(int $tahun, int $selectedBulan): array
    {
        $masters = PelaporanEksternalMaster::query()
            ->where('is_aktif', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $logsYear = PelaporanEksternalLog::query()
            ->with('uploader')
            ->where('tahun', $tahun)
            ->get()
            ->groupBy('master_id');

        $cards = [];
        $wajibBulan = 0;
        $terlaporBulan = 0;
        $tepatWaktuBulan = 0;
        $terlambatBulan = 0;
        $belumBulan = 0;
        $totalLogTahun = 0;
        $totalTepatTahun = 0;
        $totalTelatTahun = 0;
        $targetTahun = 0;
        $monthlyTotals = array_fill(1, 12, 0);
        $monthlyTargets = array_fill(1, 12, 0);

        foreach ($masters as $m) {
            $mLogs = $logsYear->get($m->id, collect());
            $logsByMonth = $mLogs->keyBy('bulan');
            $isTriwulan = $m->isTriwulan();
            $scheduledMonths = $m->scheduledMonths();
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
                    $monthsMap[$b] = [
                        'log' => null,
                        'status' => 'belum',
                        'scheduled' => true,
                    ];
                }
            }

            $annualPct = $annualTarget > 0 ? (int) round(($annualCount / $annualTarget) * 100) : 0;
            $totalLogTahun += $annualCount;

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
                }
            }

            // Data slot TW 1..4 khusus laporan triwulan (PPRA) agar kartu & modal mudah menampilkan & upload tiap TW
            $twSlots = [];
            if ($isTriwulan) {
                foreach (PelaporanEksternalMaster::TRIWULAN_SLOTS as $slotNum => $slotMeta) {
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
                'wajib_bulan' => $wajibBulan,
                'terlapor_bulan' => $terlaporBulan,
                'tepat_waktu_bulan' => $tepatWaktuBulan,
                'terlambat_bulan' => $terlambatBulan,
                'belum_bulan' => $belumBulan,
                'persen_bulan' => $persenBulan,
                'total_log_tahun' => $totalLogTahun,
                'total_tepat_tahun' => $totalTepatTahun,
                'total_telat_tahun' => $totalTelatTahun,
                'target_tahun' => $targetTahun,
            ],
        ];
    }

    public function index(Request $request): View
    {
        $tahunBerjalan = (int) now()->year;
        $bulanBerjalan = (int) now()->month;

        $selectedTahun = $request->filled('tahun') ? (int) $request->input('tahun') : $tahunBerjalan;
        $selectedBulan = $request->filled('bulan') ? max(1, min(12, (int) $request->input('bulan'))) : $bulanBerjalan;

        $tahunDb = PelaporanEksternalLog::query()->distinct()->pluck('tahun')->map(fn ($y) => (int) $y)->all();
        $tahunList = array_values(array_unique(array_merge([$tahunBerjalan], $tahunDb)));
        rsort($tahunList);

        $matrix = $this->buildMatrixData($selectedTahun, $selectedBulan);

        return view('menu.PelaporanEksternal.index', [
            'cards' => $matrix['cards'],
            'monthlyTotals' => $matrix['monthly_totals'],
            'monthlyTargets' => $matrix['monthly_targets'],
            'summary' => $matrix['summary'],
            'tahunList' => $tahunList,
            'selectedTahun' => $selectedTahun,
            'selectedBulan' => $selectedBulan,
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
            return back()->with('error', "Laporan {$master->kode} menggunakan siklus Triwulan dan hanya dijadwalkan pada bulan 1 (Januari / TW 1), 4 (April / TW 2), 7 (Juli / TW 3), dan 10 (Oktober / TW 4).");
        }

        $existing = PelaporanEksternalLog::query()
            ->where('master_id', $master->id)
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->first();

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tanggal_lapor' => ['required', 'date'],
            'penanggung_jawab' => ['nullable', 'string', 'max:120'],
            'catatan' => ['nullable', 'string'],
            'file_bukti' => [$existing ? 'nullable' : 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'file_bukti.required' => 'Mohon unggah bukti screenshot/foto (JPG/PNG) atau dokumen PDF pelaporan.',
            'file_bukti.mimes' => 'Format file bukti harus JPG, PNG, atau PDF.',
            'file_bukti.max' => 'Ukuran file bukti maksimal 5 MB.',
        ]);

        if ($request->has('penanggung_jawab')) {
            $pic = trim((string) ($validated['penanggung_jawab'] ?? ''));
            $master->update(['penanggung_jawab' => $pic !== '' ? $pic : null]);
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
                'tanggal_lapor' => $validated['tanggal_lapor'],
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

    public function destroy(PelaporanEksternalLog $log): RedirectResponse
    {
        $tahun = $log->tahun;
        $bulan = $log->bulan;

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
        $tahun = $request->filled('tahun') ? (int) $request->input('tahun') : (int) now()->year;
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
}
