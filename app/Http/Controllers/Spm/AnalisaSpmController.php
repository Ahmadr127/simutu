<?php

namespace App\Http\Controllers\Spm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\SpmHasilAnalisa;
use App\Services\PeriodeLockService;
use Carbon\Carbon;

class AnalisaSpmController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $roleId = $user->role_id;
        
        $periode = DB::table('tbl_periode')->where('status', 'aktif')->first();

        if (!$periode) {
            return back()->with('error', 'Periode mutu aktif belum disetting');
        }

        $periodeMulai = Carbon::parse($periode->tanggal_mulai);
        $periodeSelesai = Carbon::parse($periode->tanggal_selesai);

        $tahunAktif = PeriodeLockService::getPeriodeYears();
        $defaultActiveYear = PeriodeLockService::getActiveYear();
        
        // Reset filters if coming from a different page
        $prevPath = parse_url(url()->previous(), PHP_URL_PATH);
        $currPath = $request->getPathInfo();
        if ($prevPath !== $currPath && !$request->ajax() && !$request->hasAny(['bulan', 'tahun', 'unit_id', 'kategori_spm', 'page'])) {
            session()->forget('simmutu_filters');
        }

        // Use structured session for filters
        $filters = session('simmutu_filters', []);

        if ($request->filled('tahun')) {
            $tahun = (int) $request->tahun;
        } elseif (!empty($filters['tahun'])) {
            $tahun = (int) $filters['tahun'];
        } else {
            $tahun = $defaultActiveYear;
        }

        if (!$request->has('bulan')) {
            $bulan = (int) ($filters['bulan'] ?? now()->month);
        } else {
            $bulan = max(1, min(12, (int) $request->bulan));
        }

        $periodeDipilih = DB::table('tbl_periode')
            ->where('tahun', $tahun)
            ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->first() ?? $periode;

        $isPeriodeLocked = PeriodeLockService::isMonthClosed($tahun, $bulan, $user);
        $lockBanner = PeriodeLockService::lockBannerMessage($tahun, $bulan);

        $isAdminMutu = $user->hasPermission('cap_indikator_semua_unit');
        $unitIdFilter = $request->unit_id ?? ($filters['unit_id'] ?? null);
        if ($isAdminMutu) {
            if ($request->has('unit_id')) {
                $unitIdFilter = $request->unit_id ?: null;
            }
        } elseif ($user->hasMultipleUnits()) {
            if ($request->has('unit_id')) {
                $unitIdFilter = ($request->unit_id && $user->hasUnit((int) $request->unit_id))
                    ? (int) $request->unit_id
                    : null;
            } elseif ($unitIdFilter && !$user->hasUnit((int) $unitIdFilter)) {
                $unitIdFilter = null;
            }
        } else {
            $unitIdFilter = $user->unit_id;
        }

        $kategori = $request->kategori_spm ?? ($filters['kategori'] ?? null);

        // Update session with new structured data
        $filters = [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'unit_id' => $unitIdFilter,
            'kategori' => $kategori
        ];
        session(['simmutu_filters' => $filters]);

        $kategori = $request->kategori_spm ?? null;

        $spmsQuery = DB::table('tbl_spm')
            ->leftJoin('tbl_unit', 'tbl_unit.id', '=', 'tbl_spm.unit_id')
            ->join('tbl_spm_periode', function ($join) use ($periodeDipilih) {
                $join->on('tbl_spm.id', '=', 'tbl_spm_periode.spm_id')
                     ->where('tbl_spm_periode.periode_id', $periodeDipilih->id)
                     ->where('tbl_spm_periode.status', 'aktif');
            })
            ->select('tbl_spm.*', 'tbl_unit.nama_unit');
        if (strtolower((string) $periodeDipilih->status) === 'aktif') {
            $spmsQuery->where('tbl_spm.status_spm', 'aktif');
        }
            
        if ($unitIdFilter) {
            $spmsQuery->where('tbl_spm.unit_id', $unitIdFilter);
        } elseif (!$isAdminMutu) {
            $spmsQuery->whereIn('tbl_spm.unit_id', $user->unitIds());
        }
        $spms = $spmsQuery->get();

        $spmIds = $spms->pluck('id')->toArray();

        // =============================
        // ANALISA PER BULAN
        // =============================
        $analisaRows = DB::table('tbl_spm_hasil_analisa')
            ->whereYear('tanggal_analisa', $tahun)
            ->whereMonth('tanggal_analisa', $bulan)
            ->whereIn('spm_id', $spmIds)
            ->get()
            ->keyBy('spm_id');

        $analisaData = [];

        foreach ($spms as $spm) {
            $rowAnalisa = $analisaRows->get($spm->id);
            $analisaData[$spm->id] = [
                'analisa' => optional($rowAnalisa)->analisa ?? '-',
                'tindak_lanjut' => optional($rowAnalisa)->tindak_lanjut ?? '-',
            ];
        }

        $units = [];
        if ($isAdminMutu) {
            $units = DB::table('tbl_unit')->where('status_unit', 'aktif')->orderBy('nama_unit')->get();
        } elseif ($user->hasMultipleUnits()) {
            $units = DB::table('tbl_unit')
                ->where('status_unit', 'aktif')
                ->whereIn('id', $user->unitIds())
                ->orderBy('nama_unit')
                ->get();
        }

        return view('menu.spm.analisa-spm.index', [
            'spms' => $spms,
            'analisaData' => $analisaData,
            'firstSpm' => $spms->first(),
            'tahunAktif' => $tahunAktif,
            'periodeMulai' => $periodeMulai,
            'periodeSelesai' => $periodeSelesai,
            'tahunDipilih' => $tahun,
            'bulanDipilih' => $bulan,
            'kategoriDipilih' => $kategori,
            'units' => $units,
            'selectedUnitId' => (int)$unitIdFilter,
            'isPeriodeLocked' => $isPeriodeLocked,
            'lockBanner' => $lockBanner,
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $tahun = (int) $request->tahun;
        $bulan = (int) $request->bulan;

        PeriodeLockService::abortIfLocked($tahun, $bulan, $user);

        $tanggalAnalisa = Carbon::createFromDate($tahun, $bulan, 1);

        $spmOwnerUnitId = DB::table('tbl_spm')->where('id', $request->spm_id)->value('unit_id');
        if ($user->hasPermission('cap_indikator_semua_unit')) {
            $unitId = $request->unit_id ?? $spmOwnerUnitId ?? $user->unit_id;
        } else {
            $candidateUnitId = (int) ($request->unit_id ?: ($spmOwnerUnitId ?: $user->unit_id));
            if (!$user->hasUnit($candidateUnitId)) {
                return response()->json(['success' => false, 'message' => 'Akses unit ditolak.'], 403);
            }
            $unitId = $candidateUnitId;
        }

        SpmHasilAnalisa::updateOrCreate(
            [
                'spm_id' => $request->spm_id,
                'unit_id' => $unitId,
                'tanggal_analisa' => $tanggalAnalisa->format('Y-m-d')
            ],
            [
                'analisa' => $request->analisa,
                'tindak_lanjut' => $request->tindak_lanjut,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Analisa berhasil disimpan'
        ]);
    }

    public function chartData(Request $request, $spmId)
    {
        $tahun = $request->tahun ?? date('Y');

        $spm = DB::table('tbl_spm')->where('id', $spmId)->first();

        if (!$spm) {
            return response()->json([
                'target'    => array_fill(0, 12, null),
                'realisasi' => array_fill(0, 12, null),
            ]);
        }

        $user = Auth::user();
        if (!$user || (!$user->hasPermission('cap_indikator_semua_unit') && !$user->hasUnit((int) $spm->unit_id))) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses ke grafik analisa SPM unit lain.',
                'error_code' => 'ERR-ACC-403',
            ], 403);
        }

        $rows = DB::table('tbl_spm_laporan_dan_analis')
            ->where('spm_id', $spmId)
            ->whereBetween('tanggal_laporan', ["$tahun-01-01", "$tahun-12-31"])
            ->selectRaw('
                EXTRACT(MONTH FROM tanggal_laporan) as bulan,
                CASE 
                    WHEN SUM(denominator) > 0 THEN ROUND(SUM(numerator) * 100.0 / SUM(denominator), 2)
                    ELSE NULL
                END as nilai
            ')
            ->groupByRaw('EXTRACT(MONTH FROM tanggal_laporan)')
            ->orderBy('bulan')
            ->get();

        $target    = array_fill(0, 12, $spm->target_spm);
        $realisasi = array_fill(0, 12, null);

        foreach ($rows as $row) {
            $realisasi[(int)$row->bulan - 1] = $row->nilai;
        }

        return response()->json([
            'target'    => $target,
            'realisasi' => $realisasi,
        ]);
    }
}
