<?php

namespace App\Http\Controllers\IndikatorMutu;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Services\IndikatorMutuService;
use App\Services\PeriodeLockService;

class AnalisaController extends Controller
{
    protected $indikatorService;

    public function __construct(IndikatorMutuService $indikatorService)
    {
        $this->indikatorService = $indikatorService;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $roleId = $user->role_id;
        $periode = $this->indikatorService->getPeriodeAktif();

        $periodeMulai = Carbon::parse($periode->tanggal_mulai);
        $periodeSelesai = Carbon::parse($periode->tanggal_selesai);

        $tahunAktif = PeriodeLockService::getPeriodeYears();
        $defaultActiveYear = PeriodeLockService::getActiveYear();

        // Reset filters if coming from a different page
        $prevPath = parse_url(url()->previous(), PHP_URL_PATH);
        $currPath = $request->getPathInfo();
        if ($prevPath !== $currPath && !$request->ajax() && !$request->hasAny(['bulan', 'tahun', 'unit_id', 'kategori_indikator', 'page'])) {
            session()->forget('simmutu_filters');
        }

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

        $kategori = $request->kategori_indikator ?? ($filters['kategori'] ?? null);

        // Update session with new structured data
        $filters = [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'unit_id' => $unitIdFilter,
            'kategori' => $kategori
        ];
        session(['simmutu_filters' => $filters]);

        $indikators = $this->indikatorService->getIndikator(
            $user,
            $kategori,
            $unitIdFilter ? (int) $unitIdFilter : null,
            $tahun
        );
        $indikatorIds = $indikators->pluck('id')->toArray();

        // =============================
        // ANALISA PER BULAN
        // =============================
        $analisaRows = DB::table('tbl_hasil_analisa')
            ->whereYear('tanggal_analisa', $tahun)
            ->whereMonth('tanggal_analisa', $bulan)
            ->whereIn('indikator_id', $indikatorIds)
            ->get()
            ->keyBy('indikator_id');

        $analisaData = [];

        foreach ($indikators as $ind) {
            $rowAnalisa = $analisaRows->get($ind->id);
            $analisaData[$ind->id] = [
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

        return view('menu.IndikatorMutu.analisa-data.index', [
            'indikators' => $indikators,
            'analisaData' => $analisaData,
            'firstIndikator' => $indikators->first(),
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

        // Ambil bulan & tahun dari request
        $tahun = (int) $request->tahun;
        $bulan = (int) $request->bulan;

        PeriodeLockService::abortIfLocked($tahun, $bulan, $user);

        // Buat tanggal sesuai filter (tanggal 1 saja cukup)
        $tanggalAnalisa = Carbon::createFromDate($tahun, $bulan, 1);

        $indikatorOwnerUnitId = DB::table('tbl_indikator')->where('id', $request->indikator_id)->value('unit_id');
        if (!$indikatorOwnerUnitId) {
            return response()->json(['success' => false, 'message' => 'Indikator tidak ditemukan.'], 404);
        }

        if ($user->hasPermission('cap_indikator_semua_unit')) {
            $unitId = $request->unit_id ?? $indikatorOwnerUnitId ?? $user->unit_id;
        } else {
            if (!$user->hasUnit((int) $indikatorOwnerUnitId)) {
                return response()->json(['success' => false, 'message' => 'Akses unit ditolak.'], 403);
            }
            $unitId = (int) $indikatorOwnerUnitId;
        }

        DB::table('tbl_hasil_analisa')->updateOrInsert(
            [
                'indikator_id' => $request->indikator_id,
                'unit_id' => $unitId,
                'tanggal_analisa' => $tanggalAnalisa
            ],
            [
                'analisa' => $request->analisa,
                'tindak_lanjut' => $request->tindak_lanjut,
                'updated_at' => now(),
                'created_at' => now()
            ]
        );

        return response()->json(['success' => true]);
    }

    public function chartData(Request $request, $indikatorId)
    {
        $tahun = $request->tahun ?? date('Y');

        $indikator = DB::table('tbl_indikator')
            ->where('id', $indikatorId)
            ->first();

        if (!$indikator) {
            return response()->json([
                'target' => array_fill(0, 12, null),
                'realisasi' => array_fill(0, 12, null),
                'tipe_pengukuran' => 'persentase',
                'is_absolut' => false,
                'target_label' => '-',
            ]);
        }

        $user = Auth::user();
        if (!$user || (!$user->hasPermission('cap_indikator_semua_unit') && !$user->hasUnit((int) $indikator->unit_id))) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses ke grafik analisa indikator unit lain.',
                'error_code' => 'ERR-ACC-403',
            ], 403);
        }

        $isAbsolut = \App\Models\tbl_indikator::isAbsolutRow($indikator);

        $rows = DB::table('tbl_laporan_dan_analis')
            ->where('indikator_id', $indikatorId)
            ->whereBetween('tanggal_laporan', ["$tahun-01-01", "$tahun-12-31"])
            ->selectRaw(
                $isAbsolut
                    ? 'EXTRACT(MONTH FROM tanggal_laporan) as bulan, CASE WHEN COUNT(id) > 0 THEN SUM(numerator) ELSE NULL END as nilai'
                    : 'EXTRACT(MONTH FROM tanggal_laporan) as bulan, CASE WHEN SUM(denominator) > 0 THEN ROUND(SUM(numerator) * 100.0 / SUM(denominator), 2) ELSE NULL END as nilai'
            )
            ->groupByRaw('EXTRACT(MONTH FROM tanggal_laporan)')
            ->orderBy('bulan')
            ->get();

        $target = array_fill(0, 12, (float) $indikator->target_indikator);
        $realisasi = array_fill(0, 12, null);

        foreach ($rows as $row) {
            $realisasi[(int) $row->bulan - 1] = $row->nilai !== null ? (float) $row->nilai : null;
        }

        return response()->json([
            'target' => $target,
            'realisasi' => $realisasi,
            'tipe_pengukuran' => $indikator->tipe_pengukuran ?? 'persentase',
            'is_absolut' => $isAbsolut,
            'target_label' => \App\Models\tbl_indikator::formatTargetRow($indikator),
            'arah_target' => $indikator->arah_target ?? 'lebih_besar',
            'target_value' => (float) $indikator->target_indikator,
        ]);
    }
}