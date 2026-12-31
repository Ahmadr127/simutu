<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use App\Services\MasterCacheService;
use App\Services\PeriodeLockService;
use App\Traits\DashboardChartTrait;

class DashboardController extends Controller
{
    use DashboardChartTrait;

    /**
     * Hanya role dengan capability cap_dashboard_overview yang boleh mengakses Dashboard Overview global (4 Kuadran).
     */
    private function canViewOverview(?\App\Models\User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->hasPermission('cap_dashboard_overview');
    }

    /**
     * AJAX endpoint untuk dashboard combined chart.
     */
    public function getChartData(): \Illuminate\Http\JsonResponse
    {
        $type  = request('type', 'imn');
        $tahun = (int) request('tahun', $this->getTahunPeriodeAktif());
        $reqUnitId = request('unit_id');

        // Cek filter unit jika bukan admin/mutu (mendukung Multi-Unit + Anti-IDOR)
        $user = Auth::user();
        $isTimMutu = $user->hasPermission('cap_indikator_semua_unit');
        if ($isTimMutu) {
            $unitId = $reqUnitId ?: null;
        } else {
            if ($reqUnitId !== null && $reqUnitId !== '' && !$user->hasUnit((int) $reqUnitId)) {
                return response()->json([
                    'message' => 'Anda tidak memiliki akses ke grafik indikator unit lain.',
                    'error_code' => 'ERR-ACC-403',
                ], 403);
            }
            $unitId = ($reqUnitId !== null && $reqUnitId !== '')
                ? (int) $reqUnitId
                : ($user->hasMultipleUnits() ? $user->unitIds() : $user->unit_id);
        }

        return match ($type) {
            'imprs'             => $this->allImprsChartData($tahun, $unitId),
            'unit'              => $this->allUnitChartData($tahun, $unitId),
            'kontrak_klinis'    => $this->allKontrakKlinisChartData($tahun, $unitId),
            'kontrak_manajemen' => $this->allKontrakManajemenChartData($tahun, $unitId),
            'mutu_unit'         => $this->allMutuUnitChartData($tahun, $unitId),
            'spm'               => $this->allSpmChartData($tahun, $unitId),
            default             => $this->allImnChartData($tahun, $unitId),
        };
    }

    public function index()
    {
        $user = Auth::user();

        // Khusus Tim Mutu / Admin / Direktur / SPI / Manager: tampilkan Dashboard Utama 4 Kuadran
        if ($this->canViewOverview($user)) {
            $tahunBerjalan = PeriodeLockService::getActiveYear();
            $bulanBerjalan = (int) now()->month;

            $daftarTahun = DB::table('tbl_periode')
                ->selectRaw('EXTRACT(YEAR FROM tanggal_mulai)::int AS tahun')
                ->groupByRaw('EXTRACT(YEAR FROM tanggal_mulai)')
                ->orderByRaw('EXTRACT(YEAR FROM tanggal_mulai) DESC')
                ->pluck('tahun')
                ->toArray();

            if (!in_array($tahunBerjalan, $daftarTahun)) {
                array_unshift($daftarTahun, $tahunBerjalan);
            }
            rsort($daftarTahun);

            $selectedTahun = (int) request('tahun', $tahunBerjalan);
            $bulanParam    = request('bulan');
            if ($bulanParam === null) {
                $selectedBulan = $bulanBerjalan;
            } elseif ($bulanParam === 'all' || $bulanParam === '') {
                $selectedBulan = null;
            } else {
                $selectedBulan = (int) $bulanParam;
            }

            $overviewMutu    = $this->getOverviewIndikatorMutu($selectedTahun, $selectedBulan);
            $overviewStarkes = app(\App\Services\StarkesService::class)->getOverviewSummary($selectedTahun);
            $overviewIkp     = app(\App\Services\Ikp\IkpDashboardService::class)->ringkasan($tahunBerjalan, null);
            $overviewRisiko  = app(\App\Services\ManajemenRisiko\ManajemenRisikoService::class)->ringkasanDashboard($tahunBerjalan, $bulanBerjalan);
            $overviewBudaya  = app(\App\Services\Budaya\BudayaKeselamatanService::class)->rollingDashboard(3);

            $tahunIkp = DB::table('tbl_ikp')
                ->whereNotNull('tgl_waktu_insiden')
                ->selectRaw('EXTRACT(YEAR FROM tgl_waktu_insiden)::int AS tahun')
                ->groupByRaw('EXTRACT(YEAR FROM tgl_waktu_insiden)')
                ->pluck('tahun')
                ->toArray();
            $daftarTahunIkp = array_values(array_unique(array_merge($daftarTahun, $tahunIkp)));
            rsort($daftarTahunIkp);

            return view('admin.dashboard-overview', [
                'daftarTahun'     => $daftarTahun,
                'daftarTahunIkp'  => $daftarTahunIkp,
                'selectedTahun'   => $selectedTahun,
                'selectedBulan'   => $selectedBulan,
                'overviewMutu'    => $overviewMutu,
                'overviewStarkes' => $overviewStarkes,
                'overviewIkp'     => $overviewIkp,
                'overviewRisiko'  => $overviewRisiko,
                'overviewBudaya'  => $overviewBudaya,
            ]);
        }

        // Untuk Unit Kerja: tampilkan Pusat Tugas Unit (ringan, tanpa memuat Chart.js / combined-chart)
        $tahunBerjalan = PeriodeLockService::getActiveYear();
        $unitDashboard = app(\App\Services\UnitDashboardService::class)->build(
            $user,
            $tahunBerjalan,
            (int) now()->month
        );

        return view('admin.dashboard-unit', [
            'unitDashboard' => $unitDashboard,
            'tahunAktif'    => $tahunBerjalan,
        ]);
    }

    public function indikatorMutu()
    {
        $user = Auth::user();
        $roleId = $user->role_id;
        $canViewAllUnits = $user->hasPermission('cap_indikator_semua_unit');

        if (!$canViewAllUnits && request()->filled('unit_id') && !$user->hasUnit((int) request('unit_id'))) {
            abort(403, 'Anda tidak memiliki akses ke grafik indikator unit lain.');
        }

        $validTypes = ['imn', 'imprs', 'unit', 'kontrak_klinis', 'kontrak_manajemen', 'mutu_unit', 'spm'];
        $hasExplicitType = request()->filled('type') && in_array((string) request('type'), $validTypes, true);
        $selectedType = $hasExplicitType ? (string) request('type') : 'imn';

        $tahunBerjalan = PeriodeLockService::getActiveYear();
        $reqTahun = request('tahun');
        $selectedTahun = ($reqTahun && is_numeric($reqTahun)) ? (int) $reqTahun : $tahunBerjalan;

        $reqBulan = request('bulan');
        $selectedBulanParam = ($reqBulan && is_numeric($reqBulan) && (int) $reqBulan >= 1 && (int) $reqBulan <= 12)
            ? (int) $reqBulan
            : null;
        $isExplicitAllMonths = ($reqBulan === 'all');

        $defaultQuarter = 'Q' . (int) ceil(now()->month / 3);
        $quarterMonthMap = [
            'Q1' => [1, 2, 3],
            'Q2' => [4, 5, 6],
            'Q3' => [7, 8, 9],
            'Q4' => [10, 11, 12],
        ];
        $namaBulanIndo = PeriodeLockService::NAMA_BULAN;

        if ($selectedBulanParam) {
            $defaultMonths = [$selectedBulanParam];
            $resolvedQuarter = 'custom';
            $initialPeriodLabel = $namaBulanIndo[$selectedBulanParam] . ' ' . $selectedTahun;
        } elseif ($isExplicitAllMonths) {
            $defaultMonths = range(1, 12);
            $resolvedQuarter = 'Tahun';
            $initialPeriodLabel = 'Tahun ' . $selectedTahun;
        } else {
            $defaultMonths = $canViewAllUnits ? $quarterMonthMap[$defaultQuarter] : range(1, 12);
            $resolvedQuarter = $canViewAllUnits ? $defaultQuarter : 'Tahun';
            $initialPeriodLabel = $resolvedQuarter . ' ' . $selectedTahun;
        }

        // Satu sumber daftar tahun dari tbl_periode (urut terbaru)
        $daftarTahun = PeriodeLockService::getPeriodeYears();
        if (!in_array($tahunBerjalan, $daftarTahun, true)) {
            $daftarTahun[] = $tahunBerjalan;
        }
        if (!in_array($selectedTahun, $daftarTahun, true)) {
            $daftarTahun[] = $selectedTahun;
        }
        rsort($daftarTahun);

        $allUnits = MasterCacheService::units();
        $availableUnits = $canViewAllUnits
            ? $allUnits
            : $allUnits->whereIn('id', $user->unitIds())->values();

        $unitDashboard = null;
        $categoryCounts = null;
        $kpiStats = [];

        if ($canViewAllUnits) {
            $kpiStats = $this->computeKpiStats(
                $selectedTahun,
                $defaultMonths,
                null,
                $selectedType
            );
        } else {
            $unitDashboard = app(\App\Services\UnitDashboardService::class)->build(
                $user,
                $selectedTahun,
                (int) now()->month
            );
            $categoryCounts = $unitDashboard['category_counts'];

            if (!$hasExplicitType) {
                $selectedType = $unitDashboard['auto_default_type'];
            }
        }

        $data = [
            'roleId'             => $roleId,
            'canViewAllUnits'    => $canViewAllUnits,
            'unitDashboard'      => $unitDashboard,
            'categoryCounts'     => $categoryCounts,
            'tahunAktif'         => $selectedTahun,
            'defaultType'        => $selectedType,
            'selectedBulanParam' => $selectedBulanParam,
            'defaultQuarter'     => $resolvedQuarter,
            'periodLabel'        => $initialPeriodLabel,
            'daftarTahun'        => $daftarTahun,
            'units'              => $availableUnits,
            ...$kpiStats,
        ];

        return view('admin.dashboard', $data);
    }

    /**
     * AJAX endpoint untuk memperbarui KPI Card di Dashboard Indikator Mutu sesuai kategori, timeline & unit.
     */
    public function getKpiStats(Request $request): \Illuminate\Http\JsonResponse
    {
        $user = Auth::user();
        $isTimMutu = $user->hasPermission('cap_indikator_semua_unit');

        $tahun = (int) $request->input('tahun', now()->year);
        $reqUnitId = $request->input('unit_id');
        if ($isTimMutu) {
            $unitId = $reqUnitId ?: null;
        } elseif ($user->hasMultipleUnits()) {
            $unitId = ($reqUnitId && $user->hasUnit((int) $reqUnitId))
                ? (int) $reqUnitId
                : $user->unitIds();
        } else {
            $unitId = $user->unit_id;
        }
        $type = (string) $request->input('type', 'imn');

        $monthsRaw = $request->input('months');
        $months = [];
        if (is_string($monthsRaw) && $monthsRaw !== '') {
            $decoded = json_decode($monthsRaw, true);
            $parts = is_array($decoded) ? $decoded : explode(',', $monthsRaw);
            $months = array_values(array_unique(array_filter(array_map('intval', $parts), fn($m) => $m >= 1 && $m <= 12)));
        } elseif (is_array($monthsRaw)) {
            $months = array_values(array_unique(array_filter(array_map('intval', $monthsRaw), fn($m) => $m >= 1 && $m <= 12)));
        }
        if (empty($months)) {
            $months = range(1, 12);
        }

        $stats = $this->computeKpiStats($tahun, $months, $unitId, $type);
        $stats['periodLabel'] = $request->input('period_label', 'Tahun ' . $tahun);

        return response()->json($stats);
    }

    /**
     * Evaluasi apakah nilai capaian memenuhi standar target sesuai arah_target indikator.
     */
    private function isTargetTercapai(float $nilai, float $target, ?string $arahTarget, ?float $targetMin = null, ?float $targetMax = null): bool
    {
        return match ($arahTarget) {
            'lebih_kecil', '<=' => $nilai <= $target,
            'sama_dengan', '='  => abs($nilai - $target) < 0.01,
            'range'             => ($targetMin !== null && $targetMax !== null)
                ? ($nilai >= $targetMin && $nilai <= $targetMax)
                : ($nilai >= $target),
            default             => $nilai >= $target,
        };
    }

    /**
     * Hitung KPI Card secara dinamis berdasarkan Tahun, Daftar Bulan (1..12), Unit (opsional), dan Kategori (type).
     */
    private function computeKpiStats(int $tahun, array $months1Based, $unitId = null, string $type = 'imn'): array
    {
        $months1Based = array_values(array_unique(array_map('intval', $months1Based)));
        if (empty($months1Based)) {
            $months1Based = range(1, 12);
        }

        $categoryMap = [
            'imn'               => ['label' => 'INM',               'like' => '%Nasional%'],
            'imprs'             => ['label' => 'IMP-RS',            'like' => '%Prioritas RS%'],
            'unit'              => ['label' => 'IMP-Unit',          'like' => '%Prioritas Unit%'],
            'kontrak_klinis'    => ['label' => 'Kontrak Klinis',    'like' => '%Mutu Kontrak Klinis%'],
            'kontrak_manajemen' => ['label' => 'Kontrak Manajemen', 'like' => '%Mutu Kontrak Manajemen%'],
            'mutu_unit'         => ['label' => 'Mutu Unit',         'like' => '%Mutu Unit%'],
            'spm'               => ['label' => 'SPM',               'like' => null],
            'all'               => ['label' => 'Semua Kategori',    'like' => null],
        ];
        if (!isset($categoryMap[$type])) {
            $type = 'imn';
        }
        $categoryLabel = $categoryMap[$type]['label'];

        $unitsMap = collect(MasterCacheService::unitsById())->map(fn ($u) => $u['nama_unit']);
        $unitsSudah = [];
        $unitsBelum = [];
        $totalIndikator = 0;
        $totalIndikatorSudah = 0;
        $totalIndikatorBelum = 0;
        $totalTercapai = 0;
        $totalBelumTercapai = 0;
        $activeUnitIds = [];
        $filteredIndikatorIds = [];

        $periodeId = $this->resolvePeriodeIdForTahun($tahun);

        if ($type === 'spm') {
            $unitAggSub = DB::table('tbl_spm_unit as su')
                ->join('tbl_unit as u', 'u.id', '=', 'su.unit_id')
                ->selectRaw("su.spm_id, STRING_AGG(u.nama_unit, ', ' ORDER BY su.urutan, u.nama_unit) AS nama_units")
                ->groupBy('su.spm_id');

            $spmQuery = DB::table('tbl_spm as s')
                ->leftJoin('tbl_unit as u', 'u.id', '=', 's.unit_id')
                ->leftJoinSub($unitAggSub, 'su_agg', function ($join) {
                    $join->on('su_agg.spm_id', '=', 's.id');
                })
                ->select(
                    's.id',
                    's.nama_spm as nama',
                    's.unit_id',
                    DB::raw("COALESCE(su_agg.nama_units, u.nama_unit, 'Semua Unit') AS nama_unit"),
                    's.target_spm as target',
                    's.target_min',
                    's.target_max',
                    's.arah_target'
                )
                ->orderByRaw("COALESCE(su_agg.nama_units, u.nama_unit, '') ASC")
                ->orderBy('s.urutan')
                ->orderBy('s.id');

            if ($periodeId) {
                $spmQuery->join('tbl_spm_periode as sp', 'sp.spm_id', '=', 's.id')
                    ->where('sp.periode_id', $periodeId)
                    ->where('sp.status', 'aktif');
            } else {
                $spmQuery->where('s.status_spm', 'aktif');
            }

            $filterUnitIds = is_array($unitId)
                ? array_values(array_filter(array_map('intval', $unitId)))
                : ($unitId ? [(int) $unitId] : []);

            if (!empty($filterUnitIds)) {
                $spmQuery->whereExists(function ($sub) use ($filterUnitIds) {
                    $sub->select(DB::raw(1))
                        ->from('tbl_spm_unit as su_f')
                        ->whereColumn('su_f.spm_id', 's.id')
                        ->whereIn('su_f.unit_id', $filterUnitIds);
                });
            }

            $items = $spmQuery->get();
            $totalIndikator = $items->count();
            $spmIds = $items->pluck('id')->all();

            $spmUnitsMap = \App\Models\Spm::unitsMapBySpmIds($spmIds);

            $laporanBySpm = collect();
            if (!empty($spmIds)) {
                $laporanBySpm = DB::table('tbl_spm_laporan_dan_analis')
                    ->whereIn('spm_id', $spmIds)
                    ->whereYear('tanggal_laporan', $tahun)
                    ->whereIn(DB::raw('EXTRACT(MONTH FROM tanggal_laporan)::int'), $months1Based)
                    ->selectRaw('spm_id, SUM(numerator) AS total_num, SUM(denominator) AS total_den, COUNT(*) AS jml_row')
                    ->groupBy('spm_id')
                    ->get()
                    ->keyBy('spm_id');
            }

            $groupedByUnit = $items->groupBy(fn($i) => $i->nama_unit ?: ($unitsMap[$i->unit_id] ?? 'Semua Unit'));
            foreach ($groupedByUnit as $unitName => $uItems) {
                $sudah = [];
                $belum = [];

                foreach ($uItems as $item) {
                    foreach ($spmUnitsMap[(int) $item->id] ?? [] as $uRow) {
                        $activeUnitIds[(int) $uRow['id']] = true;
                    }
                    if (empty($spmUnitsMap[(int) $item->id]) && $item->unit_id) {
                        $activeUnitIds[(int) $item->unit_id] = true;
                    }

                    $lap = $laporanBySpm->get($item->id);
                    $hasData = $lap && ((float) $lap->total_num != 0.0 || (float) $lap->total_den != 0.0);

                    if ($hasData) {
                        $sudah[] = $item->nama;
                        $totalIndikatorSudah++;
                        $nilai = (float) $lap->total_den > 0
                            ? round(((float) $lap->total_num / (float) $lap->total_den) * 100, 2)
                            : 0.0;
                        $tMin = isset($item->target_min) ? (float) $item->target_min : null;
                        $tMax = isset($item->target_max) ? (float) $item->target_max : null;
                        if ($this->isTargetTercapai($nilai, (float) $item->target, $item->arah_target, $tMin, $tMax)) {
                            $totalTercapai++;
                        } else {
                            $totalBelumTercapai++;
                        }
                    } else {
                        $belum[] = $item->nama;
                        $totalIndikatorBelum++;
                    }
                }

                if (count($sudah) > 0) {
                    $unitsSudah[] = (object) [
                        'nama_unit'       => $unitName,
                        'list_sudah'      => $sudah,
                        'total_indikator' => $uItems->count(),
                    ];
                }
                if (count($belum) > 0) {
                    $unitsBelum[] = (object) [
                        'nama_unit'       => $unitName,
                        'list_belum'      => $belum,
                        'list_sudah'      => $sudah,
                        'total_indikator' => $uItems->count(),
                    ];
                }
            }
        } else {
            $indQuery = DB::table('tbl_indikator as i')
                ->join('tbl_kamus_indikator as ki', 'ki.id', '=', 'i.kamus_indikator_id')
                ->join('tbl_indikator_periode as ip', 'ip.indikator_id', '=', 'i.id')
                ->leftJoin('tbl_unit as u', 'u.id', '=', 'i.unit_id')
                ->where('ip.status', 'aktif')
                ->select('i.id', 'i.nama_indikator as nama', 'i.unit_id', 'u.nama_unit', 'i.target_indikator as target', 'i.arah_target', 'i.tipe_pengukuran', 'i.target_min', 'i.target_max')
                ->orderBy('u.nama_unit')
                ->orderByRaw('COALESCE(i.root_indikator_id, i.id) ASC');

            if ($periodeId) {
                $indQuery->where('ip.periode_id', $periodeId);
            } else {
                $indQuery->where('i.status_indikator', 'aktif');
            }

            if ($categoryMap[$type]['like'] !== null) {
                $indQuery->where('ki.kategori_indikator', 'LIKE', $categoryMap[$type]['like']);
            }
            $this->applyUnitFilter($indQuery, 'i.unit_id', $unitId);

            $items = $indQuery->get();
            $totalIndikator = $items->count();
            $filteredIndikatorIds = $items->pluck('id')->all();

            $laporanByInd = collect();
            if (!empty($filteredIndikatorIds)) {
                $lapQuery = DB::table('tbl_laporan_dan_analis')
                    ->whereIn('indikator_id', $filteredIndikatorIds)
                    ->whereYear('tanggal_laporan', $tahun)
                    ->whereIn(DB::raw('EXTRACT(MONTH FROM tanggal_laporan)::int'), $months1Based);
                $this->applyUnitFilter($lapQuery, 'unit_id', $unitId);
                $laporanByInd = $lapQuery
                    ->selectRaw('indikator_id, SUM(numerator) AS total_num, SUM(denominator) AS total_den, COUNT(*) AS jml_row')
                    ->groupBy('indikator_id')
                    ->get()
                    ->keyBy('indikator_id');
            }

            $groupedByUnit = $items->groupBy(fn($i) => $i->unit_id ?? 0);
            foreach ($groupedByUnit as $uId => $uItems) {
                if ($uId) $activeUnitIds[$uId] = true;
                $unitName = $uItems->first()->nama_unit ?? ($unitsMap[$uId] ?? 'Semua Unit');
                $sudah = [];
                $belum = [];

                foreach ($uItems as $item) {
                    $lap = $laporanByInd->get($item->id);
                    $isAbsolut = (($item->tipe_pengukuran ?? 'persentase') === 'absolut');
                    $hasData = $lap && ($isAbsolut
                        ? ((int) $lap->jml_row > 0)
                        : ((float) $lap->total_num != 0.0 || (float) $lap->total_den != 0.0));

                    if ($hasData) {
                        $sudah[] = $item->nama;
                        $totalIndikatorSudah++;
                        $nilai = $isAbsolut
                            ? round((float) $lap->total_num, 2)
                            : ((float) $lap->total_den > 0
                                ? round(((float) $lap->total_num / (float) $lap->total_den) * 100, 2)
                                : 0.0);
                        $tMin = isset($item->target_min) ? (float) $item->target_min : null;
                        $tMax = isset($item->target_max) ? (float) $item->target_max : null;
                        if ($this->isTargetTercapai($nilai, (float) $item->target, $item->arah_target, $tMin, $tMax)) {
                            $totalTercapai++;
                        } else {
                            $totalBelumTercapai++;
                        }
                    } else {
                        $belum[] = $item->nama;
                        $totalIndikatorBelum++;
                    }
                }

                if (count($sudah) > 0) {
                    $unitsSudah[] = (object) [
                        'nama_unit'       => $unitName,
                        'list_sudah'      => $sudah,
                        'total_indikator' => $uItems->count(),
                    ];
                }
                if (count($belum) > 0) {
                    $unitsBelum[] = (object) [
                        'nama_unit'       => $unitName,
                        'list_belum'      => $belum,
                        'list_sudah'      => $sudah,
                        'total_indikator' => $uItems->count(),
                    ];
                }
            }
        }

        $persenTerisi = $totalIndikator > 0 ? (int) round(($totalIndikatorSudah / $totalIndikator) * 100) : 0;
        $persenCapaian = $totalIndikator > 0 ? (int) round(($totalTercapai / $totalIndikator) * 100) : 0;

        // Penugasan PDSA untuk kuartal yang mencakup bulan terpilih (ikut tersinkron kategori indikator)
        $quarters = array_values(array_unique(array_map(
            fn($m) => 'Q' . (int) ceil($m / 3),
            $months1Based
        )));

        $pdsaTotal = 0;
        $pdsaReview = 0;
        $pdsaAktif = 0;
        $pdsaApproved = 0;

        if ($type !== 'spm' && ($type === 'all' || !empty($filteredIndikatorIds))) {
            $pdsaQuery = DB::table('tbl_pdsa_assignments')
                ->where('tahun', $tahun)
                ->whereIn('quarter', $quarters);
            $this->applyUnitFilter($pdsaQuery, 'unit_id', $unitId);
            if ($type !== 'all') {
                $pdsaQuery->whereIn('indikator_id', $filteredIndikatorIds);
            }
            $pdsaRows = $pdsaQuery->select('status_pdsa')->get();

            $pdsaTotal    = $pdsaRows->count();
            $pdsaReview   = $pdsaRows->where('status_pdsa', 'submitted')->count();
            $pdsaAktif    = $pdsaRows->whereIn('status_pdsa', ['assigned', 'proses', 'revised'])->count();
            $pdsaApproved = $pdsaRows->where('status_pdsa', 'approved')->count();
        }

        return [
            'categoryType'        => $type,
            'categoryLabel'       => $categoryLabel,
            'totalIndikator'      => $totalIndikator,
            'totalUnit'           => count($activeUnitIds),
            'totalIndikatorSudah' => $totalIndikatorSudah,
            'totalIndikatorBelum' => $totalIndikatorBelum,
            'persenTerisi'        => $persenTerisi,
            'totalTercapai'       => $totalTercapai,
            'totalBelumTercapai'  => $totalBelumTercapai,
            'persenCapaian'       => $persenCapaian,
            'unitsSudah'          => $unitsSudah,
            'unitsBelum'          => $unitsBelum,
            'pdsaTotal'           => $pdsaTotal,
            'pdsaReview'          => $pdsaReview,
            'pdsaAktif'           => $pdsaAktif,
            'pdsaApproved'        => $pdsaApproved,
        ];
    }

    /**
     * AJAX endpoint khusus filter Kuadran 1 (Indikator Mutu) agar tidak me-reload kuadran lain.
     */
    public function overviewMutuData(Request $request): \Illuminate\Http\JsonResponse
    {
        if (!$this->canViewOverview(Auth::user())) {
            abort(403, 'Anda tidak memiliki akses ke ringkasan Dashboard Overview global.');
        }

        $tahun = (int) $request->input('tahun', PeriodeLockService::getActiveYear());
        $bulanParam = $request->input('bulan');
        if ($bulanParam === null) {
            $bulan = (int) now()->month;
        } elseif ($bulanParam === 'all' || $bulanParam === '') {
            $bulan = null;
        } else {
            $bulan = (int) $bulanParam;
        }

        $data = $this->getOverviewIndikatorMutu($tahun, $bulan);
        $data['starkes'] = app(\App\Services\StarkesService::class)->getOverviewSummary($tahun);

        return response()->json($data);
    }

    /**
     * AJAX endpoint khusus filter Kuadran 2 (IKP) agar tidak me-reload kuadran lain.
     */
    public function overviewIkpData(Request $request): \Illuminate\Http\JsonResponse
    {
        if (!$this->canViewOverview(Auth::user())) {
            abort(403, 'Anda tidak memiliki akses ke ringkasan Dashboard IKP global.');
        }

        $tahun = (int) $request->input('tahun', PeriodeLockService::getActiveYear());
        $bulanParam = $request->input('bulan');
        if ($bulanParam === null || $bulanParam === 'all' || $bulanParam === '') {
            $bulan = null;
        } else {
            $bulan = (int) $bulanParam;
        }

        return response()->json(
            app(\App\Services\Ikp\IkpDashboardService::class)->ringkasan($tahun, $bulan)
        );
    }

    /**
     * AJAX endpoint khusus auto-refresh Mode TV untuk Kuadran 3 (Manajemen Risiko) & Kuadran 4 (Budaya Keselamatan).
     */
    public function overviewRisikoBudayaData(): \Illuminate\Http\JsonResponse
    {
        if (!$this->canViewOverview(Auth::user())) {
            abort(403, 'Anda tidak memiliki akses ke ringkasan Dashboard Overview global.');
        }

        $tahunBerjalan = PeriodeLockService::getActiveYear();
        $bulanBerjalan = (int) now()->month;

        return response()->json([
            'overviewRisiko' => app(\App\Services\ManajemenRisiko\ManajemenRisikoService::class)
                ->ringkasanDashboard($tahunBerjalan, $bulanBerjalan),
            'overviewBudaya' => app(\App\Services\Budaya\BudayaKeselamatanService::class)
                ->rollingDashboard(3),
            'updated_at'     => now('Asia/Jakarta')->format('H:i'),
        ]);
    }

    public function ikp(Request $request)
    {
        $params = array_filter([
            'tahun' => $request->input('tahun'),
            'bulan' => $request->input('bulan') === 'all' ? null : $request->input('bulan'),
        ]);

        return redirect()->route('ikp.index', $params);
    }

    public function manajemenRisiko(Request $request)
    {
        return redirect()->route('manajemen-risiko.index', $request->query());
    }

    public function budayaKeselamatan()
    {
        return redirect()->route('budaya-keselamatan.index');
    }

    /**
     * Ringkasan data live Indikator Mutu (Kuadran 1 Dashboard Utama Tim Mutu).
     */
    private function getOverviewIndikatorMutu(int $tahun, ?int $bulan = null): array
    {
        $periodeId = $this->resolvePeriodeIdForTahun($tahun);

        $indQuery = DB::table('tbl_indikator as i')
            ->leftJoin('tbl_kamus_indikator as ki', 'ki.id', '=', 'i.kamus_indikator_id')
            ->select('i.id', 'ki.kategori_indikator');

        if ($periodeId) {
            $indQuery->join('tbl_indikator_periode as ip', 'ip.indikator_id', '=', 'i.id')
                ->where('ip.periode_id', $periodeId)
                ->where('ip.status', 'aktif');
        } else {
            $indQuery->where('i.status_indikator', 'aktif');
        }

        $indikators = $indQuery->get();

        // ID indikator yang sudah terisi pada tahun (& bulan jika dipilih)
        $laporanQuery = DB::table('tbl_laporan_dan_analis')
            ->whereYear('tanggal_laporan', $tahun);
        if ($bulan) {
            $laporanQuery->whereMonth('tanggal_laporan', $bulan);
        }
        $terisiIds = $laporanQuery->distinct()->pluck('indikator_id')->flip();

        // Data PDSA pada tahun terpilih (dan kuartal sesuai bulan jika bulan dipilih)
        $pdsaQuery = DB::table('tbl_pdsa_assignments')
            ->where('tahun', $tahun);
        if ($bulan) {
            $quarter = 'Q' . (int) ceil($bulan / 3);
            $pdsaQuery->where('quarter', $quarter);
        }
        $pdsaRows = $pdsaQuery->select('indikator_id', 'status_pdsa')->get()->groupBy('indikator_id');

        $categoryDefs = [
            ['key' => 'imn',               'label' => 'INM',               'desc' => 'Nasional',          'match' => 'Nasional'],
            ['key' => 'imprs',             'label' => 'IMP-RS',            'desc' => 'Prioritas RS',      'match' => 'Prioritas RS'],
            ['key' => 'unit',              'label' => 'IMP-Unit',          'desc' => 'Prioritas Unit',    'match' => 'Prioritas Unit'],
            ['key' => 'kontrak_klinis',    'label' => 'Mutu Kontrak Klinis',    'desc' => 'Mutu Kontrak Klinis',    'match' => 'Mutu Kontrak Klinis'],
            ['key' => 'kontrak_manajemen', 'label' => 'Mutu Kontrak Manajemen', 'desc' => 'Mutu Kontrak Manajemen', 'match' => 'Mutu Kontrak Manajemen'],
            ['key' => 'mutu_unit',         'label' => 'Mutu Unit',         'desc' => 'Lokal / Unit',      'match' => 'Mutu Unit'],
        ];

        $categories = [];
        $totalIndikator = 0;
        $totalTerisi = 0;
        $totalPdsaTerisi = 0;
        $totalPdsaAssigned = 0;

        foreach ($categoryDefs as $def) {
            $matched = $indikators->filter(function ($item) use ($def) {
                return stripos((string) $item->kategori_indikator, $def['match']) !== false;
            });

            $total = $matched->count();
            $terisi = $matched->filter(fn($item) => $terisiIds->has($item->id))->count();

            $pdsaTotal = 0;
            $pdsaTerisi = 0;
            foreach ($matched as $item) {
                $rows = $pdsaRows->get($item->id, collect());
                $pdsaTotal += $rows->count();
                $pdsaTerisi += $rows->whereIn('status_pdsa', ['submitted', 'approved'])->count();
            }

            $categories[] = [
                'key'         => $def['key'],
                'label'       => $def['label'],
                'desc'        => $def['desc'],
                'total'       => $total,
                'terisi'      => $terisi,
                'pdsa_total'  => $pdsaTotal,
                'pdsa_terisi' => $pdsaTerisi,
                'has_pdsa'    => true,
            ];

            $totalIndikator += $total;
            $totalTerisi += $terisi;
            $totalPdsaTerisi += $pdsaTerisi;
            $totalPdsaAssigned += $pdsaTotal;
        }

        // Kategori ke-7: SPM (disaring sesuai periode tahun terpilih)
        $spmQuery = DB::table('tbl_spm as s');
        if ($periodeId) {
            $spmQuery->join('tbl_spm_periode as sp', 'sp.spm_id', '=', 's.id')
                ->where('sp.periode_id', $periodeId)
                ->where('sp.status', 'aktif');
        } else {
            $spmQuery->where('s.status_spm', 'aktif');
        }
        $spmIds = $spmQuery->pluck('s.id');
        $spmLaporanQuery = DB::table('tbl_spm_laporan_dan_analis')
            ->whereYear('tanggal_laporan', $tahun);
        if ($bulan) {
            $spmLaporanQuery->whereMonth('tanggal_laporan', $bulan);
        }
        $spmTerisiIds = $spmLaporanQuery->distinct()->pluck('spm_id')->flip();
        $spmTotal = $spmIds->count();
        $spmTerisi = $spmIds->filter(fn($id) => $spmTerisiIds->has($id))->count();

        $categories[] = [
            'key'         => 'spm',
            'label'       => 'SPM',
            'desc'        => 'Pelayanan Minimal',
            'total'       => $spmTotal,
            'terisi'      => $spmTerisi,
            'pdsa_total'  => 0,
            'pdsa_terisi' => 0,
            'has_pdsa'    => false,
        ];

        $totalIndikator += $spmTotal;
        $totalTerisi += $spmTerisi;

        return [
            'total_indikator'    => $totalIndikator,
            'total_terisi'       => $totalTerisi,
            'total_belum'        => max(0, $totalIndikator - $totalTerisi),
            'total_pdsa_terisi'  => $totalPdsaTerisi,
            'total_pdsa_total'   => $totalPdsaAssigned,
            'categories'         => $categories,
        ];
    }

    private function getIndikators()
    {
        return DB::table('tbl_indikator')
            ->leftJoin('tbl_kamus_indikator', 'tbl_kamus_indikator.id', '=', 'tbl_indikator.kamus_indikator_id')
            ->select(
                'tbl_indikator.id',
                'tbl_indikator.nama_indikator',
                'tbl_indikator.target_indikator',
                'tbl_indikator.unit_id',
                'tbl_kamus_indikator.periode_pengumpulan_data_id as periode_id'
            )
            ->orderBy('tbl_indikator.id')
            ->get();
    }

    // deleted getUnitIndikatorMap

    private function getYears()
    {
        return DB::table('tbl_laporan_dan_analis')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM tanggal_laporan) as tahun')
            ->orderByDesc('tahun')
            ->pluck('tahun');
    }

    private function getStatistikUnit(): array
    {
        return Cache::remember('dashboard_statistik_unit', 1800, function () { // 30 mins
            $now = now();
            $bulanWajib = $now->copy()->subMonth()->month;
            $tahunWajib = $now->copy()->subMonth()->year;

            // Optimized: Fetch all stats in 2 queries and use collection mapping
            $totalTerisi = DB::table('tbl_laporan_dan_analis')
                ->whereMonth('tanggal_laporan', $bulanWajib)
                ->whereYear('tanggal_laporan', $tahunWajib)
                ->select('unit_id', 'indikator_id')
                ->get()
                ->groupBy('unit_id')
                ->map(fn($items) => $items->pluck('indikator_id')->unique()->flip());

            $units = DB::table('tbl_unit')->get();
            $indikatorsByUnit = DB::table('tbl_indikator')
                ->select('id', 'nama_indikator', 'unit_id')
                ->orderBy('id')
                ->get()
                ->groupBy('unit_id');

            $unitsSudah = [];
            $unitsBelum = [];
            $totalIndikatorSudah = 0;
            $totalIndikatorBelum = 0;

            foreach ($units as $unit) {
                $inds = $indikatorsByUnit->get($unit->id);
                if (!$inds) continue;

                $sudah = [];
                $belum = [];
                $terisiIds = $totalTerisi->get($unit->id, collect());

                foreach ($inds as $ind) {
                    if ($terisiIds->has($ind->id)) {
                        $sudah[] = $ind->nama_indikator;
                        $totalIndikatorSudah++;
                    } else {
                        $belum[] = $ind->nama_indikator;
                        $totalIndikatorBelum++;
                    }
                }

                if (count($sudah) > 0) {
                    $unit->list_sudah = $sudah;
                    $unit->total_indikator = count($inds);
                    $unitsSudah[] = $unit;
                }

                if (count($belum) > 0) {
                    $uBelum = clone $unit;
                    $uBelum->list_belum = $belum;
                    $uBelum->list_sudah = $sudah;
                    $uBelum->total_indikator = count($inds);
                    $unitsBelum[] = $uBelum;
                }
            }

            return [
                'totalUnit' => count($units),
                'totalIndikatorSudah' => $totalIndikatorSudah,
                'totalIndikatorBelum' => $totalIndikatorBelum,
                'unitsSudah' => $unitsSudah,
                'unitsBelum' => $unitsBelum,
            ];
        });
    }

    // deleted getDivisionData and its heavy builder

    private function unitCacheKey($unitId): string
    {
        if (is_array($unitId)) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $unitId))));
            sort($ids);
            return !empty($ids) ? 'u_' . implode('_', $ids) : 'all';
        }
        return $unitId ? (string) $unitId : 'all';
    }

    private function getTotalPdsaAktif($unitId = null)
    {
        $key = 'dashboard_total_pdsa_aktif_' . $this->unitCacheKey($unitId);
        return Cache::remember($key, 3600, function () use ($unitId) { // 1 hour
            $query = DB::table('tbl_pdsa_assignments as p')
                ->whereIn('p.status_pdsa', ['assigned', 'submitted', 'revised', 'approved']);

            $this->applyUnitFilter($query, 'p.unit_id', $unitId);

            return $query->count();
        });
    }

    private function getTotalPdsa($unitId = null)
    {
        $key = 'dashboard_total_pdsa_' . $this->unitCacheKey($unitId);
        return Cache::remember($key, 3600, function () use ($unitId) { // 1 hour
            // Optimized: Remove redundant join and simplify aggregate calculation
            $query = DB::table('tbl_laporan_dan_analis as l')
                ->join('tbl_indikator as i', 'l.indikator_id', '=', 'i.id')
                ->select(
                    'l.indikator_id',
                    'l.unit_id',
                    DB::raw('EXTRACT(YEAR FROM l.tanggal_laporan) as tahun'),
                    DB::raw("FLOOR((EXTRACT(MONTH FROM l.tanggal_laporan) - 1) / 3) + 1 as quarter_num")
                )
                ->groupBy(
                    'l.indikator_id',
                    'l.unit_id',
                    'i.arah_target',
                    'i.target_min',
                    'i.target_max',
                    'i.target_indikator',
                    DB::raw('EXTRACT(YEAR FROM l.tanggal_laporan)'),
                    DB::raw("FLOOR((EXTRACT(MONTH FROM l.tanggal_laporan) - 1) / 3) + 1")
                )
                ->havingRaw("
                    COUNT(DISTINCT EXTRACT(MONTH FROM l.tanggal_laporan)) = 3
                    AND
                    (
                        (i.arah_target = 'lebih_besar' AND AVG(l.nilai) < i.target_indikator)
                        OR
                        (i.arah_target = 'lebih_kecil' AND AVG(l.nilai) > i.target_indikator)
                        OR
                        (i.arah_target = 'range' AND 
                            (AVG(l.nilai) < i.target_min OR AVG(l.nilai) > i.target_max)
                        )
                    )
                ");

            $this->applyUnitFilter($query, 'l.unit_id', $unitId);

            return $query->get()->count();
        });
    }

    private function getPdsaList($unitId = null)
    {
        $key = 'dashboard_pdsa_list_' . $this->unitCacheKey($unitId);
        return Cache::remember($key, 600, function () use ($unitId) { // 10 mins
            $query = DB::table('tbl_pdsa_assignments as p')
                ->join('tbl_unit', 'tbl_unit.id', '=', 'p.unit_id')
                ->join('tbl_indikator as i', 'i.id', '=', 'p.indikator_id')
                ->whereIn('p.status_pdsa', ['assigned', 'submitted', 'revised', 'approved']);

            $this->applyUnitFilter($query, 'p.unit_id', $unitId);

            return $query->select(
                'p.id',
                'p.status_pdsa',
                'i.nama_indikator',
                'p.unit_id',
                'p.created_at',
                'tbl_unit.nama_unit',
                'p.quarter',
                'p.tahun',
            )
                ->orderByDesc('p.created_at')
                ->limit(10)
                ->get();
        });
    }

    /**
     * Get detailed indicator data including monthly values, N/D, and PDSA status
     */
    public function getIndikatorDetail(Request $request, $id)
    {
        $tahun = (int) $request->input('tahun', $this->getTahunPeriodeAktif());
        $type  = $request->input('type', 'imn');

        $spmUnitsList = [];
        if ($type === 'spm') {
            // 1. Get SPM Meta
            $indicator = DB::table('tbl_spm as s')
                ->leftJoin('tbl_unit as u', 'u.id', '=', 's.unit_id')
                ->select(
                    's.id',
                    's.unit_id',
                    's.nama_spm as nama_indikator',
                    's.target_spm as target_indikator',
                    's.target_spm',
                    's.target_min',
                    's.target_max',
                    's.arah_target',
                    's.mode_analisa',
                    'u.nama_unit'
                )
                ->where('s.id', $id)
                ->first();

            if ($indicator) {
                $spmUnitsList = \App\Models\Spm::unitsMapBySpmIds([(int) $indicator->id])[(int) $indicator->id] ?? [];
                if (!empty($spmUnitsList)) {
                    $indicator->nama_unit = implode(', ', array_column($spmUnitsList, 'nama_unit'));
                }
                $indicator->is_multi_unit = count($spmUnitsList) > 1;
                $indicator->units_list = $spmUnitsList;
                $indicator->kategori_indikator = 'Standar Pelayanan Minimal';
                $indicator->label_numerator = 'Numerator';
                $indicator->label_denominator = 'Denominator';
            }
        } else {
            // 1. Get Indicator Meta
            $indicator = DB::table('tbl_indikator as i')
                ->leftJoin('tbl_unit as u', 'u.id', '=', 'i.unit_id')
                ->leftJoin('tbl_kamus_indikator as ki', 'ki.id', '=', 'i.kamus_indikator_id')
                ->select('i.*', 'u.nama_unit', 'ki.kategori_indikator', 'ki.numerator as label_numerator', 'ki.denominator as label_denominator')
                ->where('i.id', $id)
                ->first();
        }

        if (!$indicator) {
            return response()->json(['error' => 'Indicator not found'], 404);
        }

        // Anti-IDOR: kunci akses ke unit milik user bila tidak memiliki capability lintas unit
        $user = Auth::user();
        if (!$user || !$user->hasPermission('cap_indikator_semua_unit')) {
            if ($type === 'spm') {
                $allowedSpmUnitIds = !empty($spmUnitsList)
                    ? array_column($spmUnitsList, 'id')
                    : \App\Models\Spm::unitIdsForSpm((int) $indicator->id, (int) ($indicator->unit_id ?? 0));
                if (!$user || empty(array_intersect($user->unitIds(), $allowedSpmUnitIds))) {
                    abort(403, 'Anda tidak memiliki akses ke indikator unit lain.');
                }
            } else {
                $indUnitId = (int) ($indicator->unit_id ?? 0);
                if (!$user || $indUnitId <= 0 || !$user->hasUnit($indUnitId)) {
                    abort(403, 'Anda tidak memiliki akses ke indikator unit lain.');
                }
            }
        }

        // 2. Get Monthly Reports
        $isAbsolut = ($type !== 'spm') && \App\Models\tbl_indikator::isAbsolutRow($indicator);
        $indicator->tipe_pengukuran = $isAbsolut ? 'absolut' : ($indicator->tipe_pengukuran ?? 'persentase');
        $indicator->is_absolut = $isAbsolut;
        $indicator->target_label = ($type === 'spm')
            ? \App\Models\Spm::formatTargetRow($indicator)
            : \App\Models\tbl_indikator::formatTargetRow($indicator);

        if ($type === 'spm') {
            $reports = DB::table('tbl_spm_laporan_dan_analis')
                ->where('spm_id', $id)
                ->whereYear('tanggal_laporan', $tahun)
                ->selectRaw('
                    EXTRACT(MONTH FROM tanggal_laporan) as bulan,
                    COUNT(id) as jml_row,
                    SUM(numerator) as total_numerator,
                    SUM(denominator) as total_denominator,
                    CASE 
                        WHEN SUM(denominator) > 0 THEN ROUND(SUM(numerator) * 100.0 / SUM(denominator), 2)
                        WHEN SUM(numerator) = 0 AND SUM(denominator) = 0 THEN NULL
                        ELSE 0
                    END as rekap_nilai
                ')
                ->groupBy(DB::raw('EXTRACT(MONTH FROM tanggal_laporan)'))
                ->get()
                ->keyBy('bulan');
        } else {
            $rekapSql = $isAbsolut
                ? 'CASE WHEN COUNT(id) > 0 THEN SUM(numerator) ELSE NULL END as rekap_nilai'
                : 'CASE WHEN SUM(denominator) > 0 THEN ROUND(SUM(numerator) * 100.0 / SUM(denominator), 2) WHEN SUM(numerator) = 0 AND SUM(denominator) = 0 THEN NULL ELSE 0 END as rekap_nilai';

            $reports = DB::table('tbl_laporan_dan_analis')
                ->where('indikator_id', $id)
                ->whereYear('tanggal_laporan', $tahun)
                ->selectRaw("
                    EXTRACT(MONTH FROM tanggal_laporan) as bulan,
                    COUNT(id) as jml_row,
                    SUM(numerator) as total_numerator,
                    SUM(denominator) as total_denominator,
                    {$rekapSql}
                ")
                ->groupBy(DB::raw('EXTRACT(MONTH FROM tanggal_laporan)'))
                ->get()
                ->keyBy('bulan');
        }

        $monthlyData = [];
        $hasil = array_fill(0, 12, null);
        
        foreach (range(1, 12) as $m) {
            $rep = $reports->get($m);
            $pencapaian = ($rep && $rep->rekap_nilai !== null) ? round((float) $rep->rekap_nilai, 2) : null;
            
            $monthlyData[] = [
                'bulan' => $m,
                'numerator' => $rep ? (int) $rep->total_numerator : 0,
                'denominator' => $rep ? (int) $rep->total_denominator : 0,
                'pencapaian' => $pencapaian,
            ];

            if ($pencapaian !== null) {
                $hasil[$m - 1] = $pencapaian;
            }
        }

        // 3. Get PDSA per Quarter (TW1 = Q1, TW2 = Q2, etc.)
        $isMutu = $user && $user->hasPermission('cap_indikator_semua_unit');
        $canAccessPdsa = ($type !== 'spm') && $user && $user->hasPermission('pdsa');

        $pdsaAssignments = ($type === 'spm')
            ? collect()
            : DB::table('tbl_pdsa_assignments as a')
                ->leftJoin('tbl_pdsa as p', 'a.id', '=', 'p.assignment_id')
                ->where('a.indikator_id', $id)
                ->where('a.tahun', $tahun)
                ->select('a.id as assignment_id', 'a.unit_id', 'a.quarter', 'a.status_pdsa', 'p.plan', 'p.do', 'p.study', 'p.action')
                ->get()
                ->keyBy('quarter');

        $pdsaData = [];
        foreach (['Q1', 'Q2', 'Q3', 'Q4'] as $idx => $q) {
            $assignment = $pdsaAssignments->get($q);
            $twName = $q;

            if (!$assignment) {
                $pdsaData[$twName] = [
                    'assignment_id' => null,
                    'raw_status' => null,
                    'status' => 'Belum Ada',
                    'plan' => '-',
                    'do' => '-',
                    'study' => '-',
                    'action' => '-',
                    'color' => 'secondary',
                    'can_edit' => false,
                    'edit_url' => null,
                    'action_label' => null,
                ];
            } else {
                $statusMap = [
                    'assigned' => ['label' => 'Perlu Diisi', 'color' => 'warning', 'action' => 'Isi PDSA'],
                    'proses' => ['label' => 'Draf / Proses', 'color' => 'primary', 'action' => 'Lanjutkan Draf'],
                    'submitted' => ['label' => 'Menunggu Review', 'color' => 'info', 'action' => 'Edit PDSA'],
                    'revised' => ['label' => 'Perlu Revisi', 'color' => 'danger', 'action' => 'Perbaiki Revisi'],
                    'approved' => ['label' => 'Disetujui', 'color' => 'success', 'action' => 'Edit PDSA'],
                ];

                $rawStatus = (string) ($assignment->status_pdsa ?? '');
                $sd = $statusMap[$rawStatus] ?? ['label' => 'Unknown', 'color' => 'dark', 'action' => 'Edit PDSA'];

                $ownsUnit = $user && $user->hasUnit((int) ($assignment->unit_id ?? 0));
                $canEdit = $canAccessPdsa && (
                    $isMutu
                    || ($ownsUnit && $rawStatus !== 'approved')
                );

                $editUrl = null;
                if ($canEdit) {
                    if (in_array($rawStatus, ['assigned', 'proses'], true) && $ownsUnit) {
                        $editUrl = route('pdsa.submit.form', $assignment->assignment_id);
                    } else {
                        $editUrl = route('pdsa.edit', $assignment->assignment_id);
                    }
                }

                $pdsaData[$twName] = [
                    'assignment_id' => (int) $assignment->assignment_id,
                    'raw_status' => $rawStatus,
                    'status' => $sd['label'],
                    'plan' => $assignment->plan ?? '',
                    'do' => $assignment->do ?? '',
                    'study' => $assignment->study ?? '',
                    'action' => $assignment->action ?? '',
                    'color' => $sd['color'],
                    'can_edit' => $canEdit,
                    'edit_url' => $editUrl,
                    'action_label' => $sd['action'],
                ];
            }
        }

        $breakdownPerUnit = null;
        if ($type === 'spm' && count($spmUnitsList) > 1) {
            $unitRepRows = DB::table('tbl_spm_laporan_dan_analis')
                ->where('spm_id', $id)
                ->whereYear('tanggal_laporan', $tahun)
                ->selectRaw('
                    unit_id,
                    EXTRACT(MONTH FROM tanggal_laporan)::int as bulan,
                    SUM(numerator) as total_numerator,
                    SUM(denominator) as total_denominator
                ')
                ->groupBy('unit_id', DB::raw('EXTRACT(MONTH FROM tanggal_laporan)::int'))
                ->get();

            $byUnitMonth = [];
            foreach ($unitRepRows as $ur) {
                $byUnitMonth[(int) $ur->unit_id][(int) $ur->bulan] = [
                    'num' => (float) $ur->total_numerator,
                    'den' => (float) $ur->total_denominator,
                ];
            }

            $breakdownPerUnit = [];
            foreach ($spmUnitsList as $uInfo) {
                $uid = (int) $uInfo['id'];
                $uMonths = [];
                $totN = 0.0;
                $totD = 0.0;
                foreach (range(1, 12) as $m) {
                    $cell = $byUnitMonth[$uid][$m] ?? null;
                    if ($cell) {
                        $totN += $cell['num'];
                        $totD += $cell['den'];
                    }
                    $uMonths[] = [
                        'bulan' => $m,
                        'sudah_isi' => $cell !== null,
                        'numerator' => $cell ? $cell['num'] : 0,
                        'denominator' => $cell ? $cell['den'] : 0,
                        'pencapaian' => ($cell && $cell['den'] > 0) ? round(($cell['num'] / $cell['den']) * 100, 2) : null,
                    ];
                }
                $breakdownPerUnit[] = [
                    'unit_id' => $uid,
                    'nama_unit' => $uInfo['nama_unit'],
                    'total_numerator' => $totN,
                    'total_denominator' => $totD,
                    'pencapaian_tahunan' => $totD > 0 ? round(($totN / $totD) * 100, 2) : null,
                    'monthly' => $uMonths,
                ];
            }
        }

        return response()->json([
            'meta' => $indicator,
            'monthly' => $monthlyData,
            'hasil' => $hasil, // For re-rendering chart if needed
            'pdsa' => $pdsaData,
            'can_access_pdsa' => $canAccessPdsa,
            'breakdown_per_unit' => $breakdownPerUnit,
        ]);
    }
}