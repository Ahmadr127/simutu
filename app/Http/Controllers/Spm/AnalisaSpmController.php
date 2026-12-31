<?php

namespace App\Http\Controllers\Spm;

use App\Http\Controllers\Controller;
use App\Models\Spm;
use App\Models\SpmHasilAnalisa;
use App\Services\PeriodeLockService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AnalisaSpmController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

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
        $userUnitIds = $user->unitIds();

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

        $filters = [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'unit_id' => $unitIdFilter,
            'kategori' => $kategori,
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
            $spmsQuery->whereExists(function ($sub) use ($unitIdFilter) {
                $sub->select(DB::raw(1))
                    ->from('tbl_spm_unit as su')
                    ->whereColumn('su.spm_id', 'tbl_spm.id')
                    ->where('su.unit_id', (int) $unitIdFilter);
            });
        } elseif (!$isAdminMutu) {
            $spmsQuery->whereExists(function ($sub) use ($userUnitIds) {
                $sub->select(DB::raw(1))
                    ->from('tbl_spm_unit as su')
                    ->whereColumn('su.spm_id', 'tbl_spm.id')
                    ->whereIn('su.unit_id', !empty($userUnitIds) ? $userUnitIds : [-1]);
            });
        }

        $spms = $spmsQuery
            ->orderByRaw('COALESCE(tbl_spm.urutan, 999999) ASC')
            ->orderBy('tbl_spm.id', 'ASC')
            ->get();
        $spmIds = $spms->pluck('id')->map(fn ($v) => (int) $v)->all();

        // Enrich units_list per SPM (1 batch query)
        $unitsMap = Spm::unitsMapBySpmIds($spmIds);
        foreach ($spms as $spm) {
            $uList = $unitsMap[(int) $spm->id] ?? [];
            if (empty($uList) && $spm->unit_id) {
                $uList = [[
                    'id' => (int) $spm->unit_id,
                    'nama_unit' => (string) ($spm->nama_unit ?? '-'),
                    'urutan' => 0,
                ]];
            }
            $spm->units_list = $uList;
            $spm->unit_ids = array_column($uList, 'id');
            $spm->is_multi_unit = count($uList) > 1;
            $spm->unit_label = !empty($uList) ? implode(', ', array_column($uList, 'nama_unit')) : ($spm->nama_unit ?? '-');
            $spm->uses_analisa_per_unit = $spm->is_multi_unit
                && (($spm->mode_analisa ?? Spm::MODE_ANALISA_GABUNGAN) === Spm::MODE_ANALISA_PER_UNIT);
        }

        // Ambil agregat bulanan laporan SPM (untuk menampilkan capaian gabungan + breakdown per unit)
        $startOfMonth = Carbon::create($tahun, $bulan, 1)->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();

        $lapBySpmUnit = [];
        if (!empty($spmIds)) {
            $lapRows = DB::table('tbl_spm_laporan_dan_analis')
                ->whereIn('spm_id', $spmIds)
                ->whereBetween('tanggal_laporan', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                ->select(
                    'spm_id',
                    'unit_id',
                    DB::raw('SUM(numerator) as total_num'),
                    DB::raw('SUM(denominator) as total_den'),
                    DB::raw('COUNT(id) as jml_row')
                )
                ->groupBy('spm_id', 'unit_id')
                ->get();

            foreach ($lapRows as $lr) {
                $lapBySpmUnit[(int) $lr->spm_id][(int) $lr->unit_id] = [
                    'total_num' => (float) $lr->total_num,
                    'total_den' => (float) $lr->total_den,
                    'jml_row' => (int) $lr->jml_row,
                ];
            }
        }

        // Ambil seluruh analisa bulan terpilih dan petakan berdasarkan (spm_id, unit_id)
        $analisaByKey = [];
        $analisaFirstBySpm = [];
        if (!empty($spmIds)) {
            $analisaRows = DB::table('tbl_spm_hasil_analisa')
                ->whereYear('tanggal_analisa', $tahun)
                ->whereMonth('tanggal_analisa', $bulan)
                ->whereIn('spm_id', $spmIds)
                ->orderBy('id', 'ASC')
                ->get();

            foreach ($analisaRows as $ar) {
                $key = ((int) $ar->spm_id) . '-' . ((int) $ar->unit_id);
                $analisaByKey[$key] = $ar;
                if (!isset($analisaFirstBySpm[(int) $ar->spm_id])) {
                    $analisaFirstBySpm[(int) $ar->spm_id] = $ar;
                }
            }
        }

        $analisaData = [];
        foreach ($spms as $spm) {
            $sid = (int) $spm->id;
            $uList = $spm->units_list;
            $totalNumAll = 0.0;
            $totalDenAll = 0.0;
            $filledUnitsCount = 0;
            $missingNames = [];
            $unitCapMap = [];

            foreach ($uList as $u) {
                $uid = (int) $u['id'];
                $agg = $lapBySpmUnit[$sid][$uid] ?? null;
                $sudahIsi = $agg !== null && $agg['jml_row'] > 0;
                $uNum = $sudahIsi ? $agg['total_num'] : 0.0;
                $uDen = $sudahIsi ? $agg['total_den'] : 0.0;
                $uNilai = ($sudahIsi && $uDen > 0) ? round(($uNum / $uDen) * 100, 2) : null;
                $uTercapai = $sudahIsi ? Spm::isNilaiTercapai($uNilai, $spm) : null;

                if ($sudahIsi) {
                    $filledUnitsCount++;
                    $totalNumAll += $uNum;
                    $totalDenAll += $uDen;
                } else {
                    $missingNames[] = $u['nama_unit'];
                }

                $unitCapMap[$uid] = [
                    'unit_id' => $uid,
                    'nama_unit' => $u['nama_unit'],
                    'sudah_isi' => $sudahIsi,
                    'total_num' => $uNum,
                    'total_den' => $uDen,
                    'nilai' => $uNilai,
                    'tercapai' => $uTercapai,
                ];
            }

            $totalUnitsCount = count($uList);
            $hasAnyData = $filledUnitsCount > 0;
            $nilaiGabungan = ($hasAnyData && $totalDenAll > 0)
                ? round(($totalNumAll / $totalDenAll) * 100, 2)
                : null;
            $tercapaiGabungan = $hasAnyData ? Spm::isNilaiTercapai($nilaiGabungan, $spm) : null;
            $kelengkapanStatus = $totalUnitsCount > 0 && $filledUnitsCount >= $totalUnitsCount
                ? 'lengkap'
                : ($filledUnitsCount > 0 ? 'parsial' : 'kosong');

            $rekapMeta = [
                'has_any_data' => $hasAnyData,
                'total_num' => $totalNumAll,
                'total_den' => $totalDenAll,
                'nilai_gabungan' => $nilaiGabungan,
                'tercapai' => $tercapaiGabungan,
                'filled_units_count' => $filledUnitsCount,
                'total_units_count' => $totalUnitsCount,
                'kelengkapan_status' => $kelengkapanStatus,
                'missing_unit_names' => $missingNames,
                'breakdown' => array_values($unitCapMap),
            ];

            if ($spm->uses_analisa_per_unit) {
                $perUnitItems = [];
                foreach ($uList as $u) {
                    $uid = (int) $u['id'];
                    $row = $analisaByKey[$sid . '-' . $uid] ?? null;
                    $canEditUnit = !$isPeriodeLocked && ($isAdminMutu || in_array($uid, $userUnitIds, true));
                    $perUnitItems[] = [
                        'unit_id' => $uid,
                        'nama_unit' => $u['nama_unit'],
                        'analisa' => optional($row)->analisa ?? '-',
                        'tindak_lanjut' => optional($row)->tindak_lanjut ?? '-',
                        'can_edit' => $canEditUnit,
                        'capaian' => $unitCapMap[$uid],
                    ];
                }

                $analisaData[$sid] = [
                    'mode' => Spm::MODE_ANALISA_PER_UNIT,
                    'rekap' => $rekapMeta,
                    'per_unit_items' => $perUnitItems,
                ];
            } else {
                $primaryUnitId = (int) $spm->unit_id;
                $row = $analisaByKey[$sid . '-' . $primaryUnitId] ?? ($analisaFirstBySpm[$sid] ?? null);
                $canEditShared = !$isPeriodeLocked && ($isAdminMutu || !empty(array_intersect($userUnitIds, $spm->unit_ids)));

                $analisaData[$sid] = [
                    'mode' => Spm::MODE_ANALISA_GABUNGAN,
                    'target_unit_id' => $primaryUnitId,
                    'can_edit' => $canEditShared,
                    'analisa' => optional($row)->analisa ?? '-',
                    'tindak_lanjut' => optional($row)->tindak_lanjut ?? '-',
                    'rekap' => $rekapMeta,
                ];
            }
        }

        $units = [];
        if ($isAdminMutu) {
            $units = DB::table('tbl_unit')->where('status_unit', 'aktif')->orderBy('nama_unit')->get();
        } elseif ($user->hasMultipleUnits()) {
            $units = DB::table('tbl_unit')
                ->where('status_unit', 'aktif')
                ->whereIn('id', $userUnitIds)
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
            'selectedUnitId' => (int) $unitIdFilter,
            'isPeriodeLocked' => $isPeriodeLocked,
            'lockBanner' => $lockBanner,
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'spm_id' => 'required|integer|exists:tbl_spm,id',
            'tahun' => 'required|integer|min:2000|max:2100',
            'bulan' => 'required|integer|min:1|max:12',
            'unit_id' => 'nullable|integer|exists:tbl_unit,id',
            'analisa' => 'nullable|string',
            'tindak_lanjut' => 'nullable|string',
        ]);

        $tahun = (int) $request->tahun;
        $bulan = (int) $request->bulan;

        PeriodeLockService::abortIfLocked($tahun, $bulan, $user);

        $spm = DB::table('tbl_spm')->where('id', (int) $request->spm_id)->first();
        if (!$spm) {
            return response()->json(['success' => false, 'message' => 'SPM tidak ditemukan.'], 404);
        }

        $spmUnitIds = Spm::unitIdsForSpm((int) $spm->id, (int) $spm->unit_id);
        $isMultiUnit = count($spmUnitIds) > 1;
        $usesPerUnit = $isMultiUnit && (($spm->mode_analisa ?? Spm::MODE_ANALISA_GABUNGAN) === Spm::MODE_ANALISA_PER_UNIT);
        $isAdminMutu = $user->hasPermission('cap_indikator_semua_unit');

        if ($usesPerUnit) {
            $targetUnitId = (int) ($request->unit_id ?: 0);
            if ($targetUnitId <= 0 || !in_array($targetUnitId, $spmUnitIds, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unit target analisa tidak valid untuk SPM ini.',
                ], 422);
            }

            if (!$isAdminMutu && !$user->hasUnit($targetUnitId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak: Anda hanya dapat menyimpan analisa untuk unit Anda sendiri.',
                ], 403);
            }

            $unitId = $targetUnitId;
        } else {
            // Mode analisa gabungan (atau 1 unit): izinkan jika user adalah anggota salah satu unit SPM
            if (!$isAdminMutu && empty(array_intersect($user->unitIds(), $spmUnitIds))) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak: Anda tidak memiliki akses ke SPM ini.',
                ], 403);
            }

            // Simpan di unit primer agar seluruh unit anggota membaca/memperbarui narasi gabungan yang sama
            $unitId = (int) ($spm->unit_id ?: ($spmUnitIds[0] ?? $user->unit_id));
        }

        $tanggalAnalisa = Carbon::createFromDate($tahun, $bulan, 1);

        SpmHasilAnalisa::updateOrCreate(
            [
                'spm_id' => (int) $spm->id,
                'unit_id' => $unitId,
                'tanggal_analisa' => $tanggalAnalisa->format('Y-m-d'),
            ],
            [
                'analisa' => $request->analisa,
                'tindak_lanjut' => $request->tindak_lanjut,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Analisa berhasil disimpan',
        ]);
    }

    public function chartData(Request $request, $spmId)
    {
        $tahun = (int) ($request->tahun ?? date('Y'));

        $spm = DB::table('tbl_spm')->where('id', $spmId)->first();

        if (!$spm) {
            return response()->json([
                'target' => array_fill(0, 12, null),
                'realisasi' => array_fill(0, 12, null),
            ]);
        }

        $user = Auth::user();
        $spmUnitIds = Spm::unitIdsForSpm((int) $spm->id, (int) $spm->unit_id);
        if (!$user || (!$user->hasPermission('cap_indikator_semua_unit') && empty(array_intersect($user->unitIds(), $spmUnitIds)))) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses ke grafik analisa SPM unit lain.',
                'error_code' => 'ERR-ACC-403',
            ], 403);
        }

        // Seri bulanan gabungan tertimbang (Weighted Pooled Ratio)
        $rows = DB::table('tbl_spm_laporan_dan_analis')
            ->where('spm_id', $spmId)
            ->whereBetween('tanggal_laporan', ["$tahun-01-01", "$tahun-12-31"])
            ->selectRaw('
                EXTRACT(MONTH FROM tanggal_laporan)::int as bulan,
                SUM(numerator) as total_num,
                SUM(denominator) as total_den,
                CASE
                    WHEN SUM(denominator) > 0 THEN ROUND(SUM(numerator) * 100.0 / SUM(denominator), 2)
                    ELSE NULL
                END as nilai
            ')
            ->groupByRaw('EXTRACT(MONTH FROM tanggal_laporan)::int')
            ->orderBy('bulan')
            ->get();

        $target = array_fill(0, 12, (float) $spm->target_spm);
        $realisasi = array_fill(0, 12, null);

        foreach ($rows as $row) {
            $realisasi[(int) $row->bulan - 1] = $row->nilai !== null ? (float) $row->nilai : null;
        }

        // Opsional breakdown per unit untuk tooltip grafik (khusus multi-unit)
        $breakdownPerUnit = null;
        $isMultiUnit = count($spmUnitIds) > 1;
        if ($isMultiUnit) {
            $unitsMap = Spm::unitsMapBySpmIds([(int) $spm->id])[(int) $spm->id] ?? [];
            $unitRows = DB::table('tbl_spm_laporan_dan_analis')
                ->where('spm_id', $spmId)
                ->whereBetween('tanggal_laporan', ["$tahun-01-01", "$tahun-12-31"])
                ->selectRaw('
                    unit_id,
                    EXTRACT(MONTH FROM tanggal_laporan)::int as bulan,
                    SUM(numerator) as total_num,
                    SUM(denominator) as total_den,
                    CASE
                        WHEN SUM(denominator) > 0 THEN ROUND(SUM(numerator) * 100.0 / SUM(denominator), 2)
                        ELSE NULL
                    END as nilai
                ')
                ->groupBy('unit_id', DB::raw('EXTRACT(MONTH FROM tanggal_laporan)::int'))
                ->get();

            $byMonthUnit = [];
            foreach ($unitRows as $ur) {
                $byMonthUnit[(int) $ur->bulan][(int) $ur->unit_id] = [
                    'num' => (float) $ur->total_num,
                    'den' => (float) $ur->total_den,
                    'nilai' => $ur->nilai !== null ? (float) $ur->nilai : null,
                ];
            }

            $breakdownPerUnit = [];
            for ($m = 1; $m <= 12; $m++) {
                $items = [];
                foreach ($unitsMap as $u) {
                    $uid = (int) $u['id'];
                    $entry = $byMonthUnit[$m][$uid] ?? null;
                    $items[] = [
                        'unit_id' => $uid,
                        'nama_unit' => $u['nama_unit'],
                        'sudah_isi' => $entry !== null,
                        'numerator' => $entry ? $entry['num'] : 0,
                        'denominator' => $entry ? $entry['den'] : 0,
                        'nilai' => $entry ? $entry['nilai'] : null,
                    ];
                }
                $breakdownPerUnit[$m - 1] = $items;
            }
        }

        return response()->json([
            'target' => $target,
            'realisasi' => $realisasi,
            'is_multi_unit' => $isMultiUnit,
            'target_label' => Spm::formatTargetRow($spm),
            'breakdown_per_unit' => $breakdownPerUnit,
        ]);
    }
}
