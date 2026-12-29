<?php

namespace App\Http\Controllers\Ikp;

use App\Http\Controllers\Controller;
use App\Models\Ikp\Ikp;
use App\Services\Ikp\IkpAksesService;
use App\Services\Ikp\IkpDashboardService;
use App\Services\MasterCacheService;
use App\Services\PeriodeLockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class IkpExportController extends Controller
{
    /**
     * Export PDF Rekap Laporan IKP (terisolasi unit binaan bagi non-Tim Mutu & bebas konten Just Culture).
     */
    public function rekapPdf(Request $request): Response
    {
        $user = Auth::user();
        if (!$user || !$user->hasPermission('ikp')) {
            abort(403, 'Anda tidak memiliki izin untuk mengekspor rekap IKP.');
        }

        $isTimMutu = IkpAksesService::isTimMutu($user);
        $userUnitIds = $user->unitIds();

        // Validasi Anti-IDOR untuk parameter unit_id
        $selectedUnitId = null;
        if ($request->filled('unit_id') && is_numeric($request->input('unit_id'))) {
            $reqUnitId = (int) $request->input('unit_id');
            if (!$isTimMutu && !$user->hasUnit($reqUnitId)) {
                abort(403, 'Anda tidak memiliki akses untuk mengekspor rekap IKP unit lain.');
            }
            $selectedUnitId = $reqUnitId;
        }

        $rawTahun = $request->input('tahun');
        $tahun = ($rawTahun === 'all')
            ? null
            : (($rawTahun !== null && $rawTahun !== '' && is_numeric($rawTahun)) ? (int) $rawTahun : PeriodeLockService::getActiveYear());

        $rawBulan = $request->input('bulan');
        $selectedMonths = [];
        if (is_array($rawBulan)) {
            $selectedMonths = array_values(array_unique(array_filter(
                array_map('intval', $rawBulan),
                fn ($m) => $m >= 1 && $m <= 12
            )));
            sort($selectedMonths);
        } elseif ($rawBulan !== null && $rawBulan !== '' && is_numeric($rawBulan)) {
            $mInt = (int) $rawBulan;
            if ($mInt >= 1 && $mInt <= 12) {
                $selectedMonths = [$mInt];
            }
        }

        $query = Ikp::query()
            ->select([
                'id',
                'unit_id',
                'tgl_waktu_insiden',
                'waktu_submit',
                'response_time_hours',
                'response_time_category',
                'insiden',
                'jenis_insiden_kode',
                'grade_risiko',
                'grade_label_snapshot',
                'grade_warna_snapshot',
                'status_laporan',
            ])
            ->with([
                'unit:id,nama_unit',
                'jenisInsiden:kode,nama',
                'gradeRisiko:grade,label,warna_hex',
            ]);

        if (!$isTimMutu) {
            $query->whereIn('unit_id', $userUnitIds);
        }
        if ($selectedUnitId !== null) {
            $query->where('unit_id', $selectedUnitId);
        }
        if ($tahun !== null) {
            $query->whereRaw('EXTRACT(YEAR FROM tgl_waktu_insiden) = ?', [$tahun]);
        }
        if (!empty($selectedMonths)) {
            $placeholders = implode(',', array_fill(0, count($selectedMonths), '?'));
            $query->whereRaw("EXTRACT(MONTH FROM tgl_waktu_insiden)::int IN ({$placeholders})", $selectedMonths);
        }
        if ($request->filled('jenis_insiden')) {
            $query->where('jenis_insiden_kode', trim((string) $request->input('jenis_insiden')));
        }
        if ($request->filled('grade_risiko')) {
            $grade = strtolower(trim((string) $request->input('grade_risiko')));
            $query->whereRaw('LOWER(grade_risiko) = ?', [$grade]);
        }
        if ($request->filled('status_laporan')) {
            $query->where('status_laporan', trim((string) $request->input('status_laporan')));
        }
        if ($request->filled('respon_time')) {
            $rt = trim((string) $request->input('respon_time'));
            if ($rt === 'tepat_waktu') {
                $query->whereIn('response_time_category', [Ikp::RT_LT_24H, Ikp::RT_24_48H]);
            } elseif (in_array($rt, [Ikp::RT_LT_24H, Ikp::RT_24_48H, Ikp::RT_GT_48H], true)) {
                $query->where('response_time_category', $rt);
            }
        }
        if ($request->filled('q')) {
            $like = '%' . trim((string) $request->input('q')) . '%';
            $query->where('insiden', 'ILIKE', $like);
        }

        $items = $query->orderByDesc('tgl_waktu_insiden')->orderByDesc('id')->get();

        // Hitung ringkasan dari hasil terfilter (100% bebas Just Culture)
        $total = $items->count();
        $rtTepat = 0;
        $rtLt24 = 0;
        $rt2448 = 0;
        $rtGt48 = 0;
        $gradeCounts = ['BIRU' => 0, 'HIJAU' => 0, 'KUNING' => 0, 'MERAH' => 0, 'LAIN' => 0];
        $jenisCounts = [];

        foreach ($items as $it) {
            $cat = (string) ($it->response_time_category ?? '');
            if ($cat === Ikp::RT_LT_24H) {
                $rtTepat++;
                $rtLt24++;
            } elseif ($cat === Ikp::RT_24_48H) {
                $rtTepat++;
                $rt2448++;
            } elseif ($cat === Ikp::RT_GT_48H) {
                $rtGt48++;
            }

            $gCode = strtoupper((string) ($it->grade_risiko ?? ''));
            if (isset($gradeCounts[$gCode])) {
                $gradeCounts[$gCode]++;
            } else {
                $gradeCounts['LAIN']++;
            }

            $jLabel = (string) ($it->jenisInsiden->nama ?? $it->jenis_insiden_kode ?? 'Lainnya');
            $jenisCounts[$jLabel] = ($jenisCounts[$jLabel] ?? 0) + 1;
        }

        $unitsMap = MasterCacheService::unitsById();
        if ($selectedUnitId !== null) {
            $scopeUnitLabel = (string) ($unitsMap[$selectedUnitId]['nama_unit'] ?? ('Unit #' . $selectedUnitId));
        } elseif ($isTimMutu) {
            $scopeUnitLabel = 'Seluruh Unit RS Azra';
        } else {
            $names = [];
            foreach ($userUnitIds as $uid) {
                if (!empty($unitsMap[$uid]['nama_unit'])) {
                    $names[] = (string) $unitsMap[$uid]['nama_unit'];
                }
            }
            $scopeUnitLabel = !empty($names) ? implode(', ', $names) : 'Unit Binaan';
        }

        $namaBulan = PeriodeLockService::NAMA_BULAN;
        if (!empty($selectedMonths)) {
            $bulanText = implode(', ', array_map(fn ($m) => $namaBulan[$m] ?? (string) $m, $selectedMonths));
            $periodeLabel = $tahun ? "{$bulanText} {$tahun}" : $bulanText;
        } else {
            $periodeLabel = $tahun ? "Tahun {$tahun} (Januari – Desember)" : 'Seluruh Periode';
        }

        $logoPath = public_path('assets/logo/logo-azraa.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $statusLabels = [
            Ikp::STATUS_DRAFT => 'Draf',
            Ikp::STATUS_DILAPORKAN => 'Dilaporkan',
            Ikp::STATUS_INVESTIGASI => 'Investigasi',
            Ikp::STATUS_DITUGASKAN => 'Ditugaskan',
            Ikp::STATUS_SELESAI => 'Selesai',
        ];

        $pdf = Pdf::loadView('menu.ExportPdf.ikp-rekap', [
            'items' => $items,
            'total' => $total,
            'rtTepat' => $rtTepat,
            'rtPersen' => $total > 0 ? (int) round(($rtTepat / $total) * 100) : 0,
            'rtLt24' => $rtLt24,
            'rt2448' => $rt2448,
            'rtGt48' => $rtGt48,
            'gradeCounts' => $gradeCounts,
            'jenisCounts' => $jenisCounts,
            'scopeUnitLabel' => $scopeUnitLabel,
            'periodeLabel' => $periodeLabel,
            'printedAt' => now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB',
            'printedBy' => (string) ($user->nama_lengkap ?? $user->username ?? '-'),
            'statusLabels' => $statusLabels,
            'logoBase64' => $logoBase64,
        ])->setPaper('A4', 'landscape');

        $slugTahun = $tahun ?? 'Semua';

        return $pdf->stream("Rekap_IKP_{$slugTahun}_" . now('Asia/Jakarta')->format('Ymd') . '.pdf');
    }

    public function pdf(Request $request, Ikp $ikp): Response
    {
        $user = Auth::user();
        if (!IkpAksesService::bisaLihat($user, $ikp)) {
            abort(403, 'Anda tidak berhak mencetak laporan IKP ini.');
        }

        $canJustCulture = IkpAksesService::bisaJustCulture($user, $ikp);
        $includeJustCulture = $canJustCulture && $request->boolean('include_just_culture');

        $ikp->load([
            'unit', 'pembuat', 'rekomendasiPengubah', 'justCulturePengubah', 'attachments.uploader',
            'penanggungBiaya', 'jenisKelamin', 'jenisInsiden', 'spesialisasi',
            'dampak', 'probabilitas', 'gradeRisiko',
            'pelaporPertama', 'kategoriPasien', 'tempatInsiden',
            'tindakLanjutOleh', 'insidenSamaPelayananLain',
            'tipeInsiden', 'subTipeInsiden', 'derajatHarm',
            'rootCauseKategori', 'rootCauseSub',
            'orangTerlibat', 'orangTerlibatJenis',
            'prosesLevel1', 'prosesLevel2', 'prosesLevel3',
            'caraDeteksi', 'dampakFasyankes',
            'unitTerkait', 'tipeHarm', 'faktorKontributor',
            'mitigasiPasien', 'mitigasiFasyankes', 'mitigasiPenyebab',
            'perbaikanPasien', 'perbaikanFasyankes',
            'risikoPasien', 'risikoPetugas', 'risikoFasyankes', 'risikoFaktor',
        ]);

        // Susun hierarki faktor kontributor (Level 1 -> Level 2 -> Level 3)
        $items = $ikp->faktorKontributor->sortBy('urutan');
        $l2 = $items->where('level', 2)->groupBy('kode_induk');
        $l3 = $items->where('level', 3)->groupBy('kode_induk');
        $faktorTree = [];
        foreach ($items->where('level', 1) as $f1) {
            $subList = [];
            foreach ($l2->get($f1->kode, collect()) as $f2) {
                $subList[] = [
                    'nama' => $f2->nama,
                    'children' => $l3->get($f2->kode, collect())->pluck('nama')->values()->all(),
                ];
            }
            $faktorTree[] = [
                'nama' => $f1->nama,
                'children' => $subList,
            ];
        }

        $logoPath = public_path('assets/logo/logo-azraa.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $tanggalSlug = $ikp->tgl_waktu_insiden
            ? $ikp->tgl_waktu_insiden->format('dmy')
            : date('dmy');

        $pdf = Pdf::loadView('menu.ExportPdf.ikp', [
            'ikp' => $ikp,
            'faktorTree' => $faktorTree,
            'logoBase64' => $logoBase64,
            'includeJustCulture' => $includeJustCulture,
            'justCultureConfig' => $includeJustCulture ? IkpController::justCultureConfig() : [],
        ])->setPaper('A4', 'portrait');

        $suffix = $includeJustCulture ? '_JustCulture' : '';

        return $pdf->stream('Laporan_IKP_' . $ikp->id . '_' . $tanggalSlug . $suffix . '.pdf');
    }

    /**
     * Cetak PDF khusus Formulir Evaluasi Just Culture RS Azra (Halaman 3-6) — Khusus Tim Mutu.
     */
    public function justCulturePdf(Ikp $ikp): Response
    {
        $user = Auth::user();
        if (!IkpAksesService::bisaJustCulture($user, $ikp)) {
            abort(403, 'Anda tidak berhak mencetak Formulir Evaluasi Just Culture untuk laporan IKP ini.');
        }

        $ikp->load(['unit', 'pembuat', 'justCulturePengubah', 'jenisInsiden', 'unitTerkait']);

        $logoPath = public_path('assets/logo/logo-azraa.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $tanggalSlug = $ikp->tgl_waktu_insiden
            ? $ikp->tgl_waktu_insiden->format('dmy')
            : date('dmy');

        $pdf = Pdf::loadView('menu.ExportPdf.ikp-just-culture', [
            'ikp' => $ikp,
            'logoBase64' => $logoBase64,
            'justCultureConfig' => IkpController::justCultureConfig(),
        ])->setPaper('A4', 'portrait');

        return $pdf->stream('Formulir_Just_Culture_IKP_' . $ikp->id . '_' . $tanggalSlug . '.pdf');
    }
}
