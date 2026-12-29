<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use App\Services\PeriodeLockService;

class PDSAController extends Controller
{
    /**
     * Parsing timeline filter (identik dengan Dashboard Indikator Mutu: Tahun/All, S1, S2, Q1..Q4, custom bulan).
     *
     * @return array{timeline:string, months:array<int>, quarters:array<string>}
     */
    private function resolveTimelineFilter(string $defaultQuarter): array
    {
        $presetMonths = [
            'Tahun' => range(1, 12),
            'S1'    => [1, 2, 3, 4, 5, 6],
            'S2'    => [7, 8, 9, 10, 11, 12],
            'Q1'    => [1, 2, 3],
            'Q2'    => [4, 5, 6],
            'Q3'    => [7, 8, 9],
            'Q4'    => [10, 11, 12],
        ];

        $rawTimeline = request('timeline');
        $rawMonths = request('months');

        if ($rawTimeline === null && $rawMonths === null) {
            $timeline = $defaultQuarter;
            $months = $presetMonths[$timeline] ?? range(1, 12);
        } elseif ($rawTimeline === 'custom' || ($rawMonths !== null && $rawMonths !== '')) {
            $parts = is_array($rawMonths) ? $rawMonths : explode(',', (string) $rawMonths);
            $months = array_values(array_unique(array_filter(
                array_map('intval', $parts),
                fn (int $m) => $m >= 1 && $m <= 12
            )));
            sort($months);
            if (empty($months) || count($months) === 12) {
                $timeline = 'Tahun';
                $months = range(1, 12);
            } else {
                $timeline = 'custom';
            }
        } elseif (isset($presetMonths[$rawTimeline])) {
            $timeline = $rawTimeline;
            $months = $presetMonths[$timeline];
        } else {
            $timeline = $defaultQuarter;
            $months = $presetMonths[$timeline] ?? range(1, 12);
        }

        $quarters = array_values(array_unique(array_map(
            fn (int $m) => 'Q' . (int) ceil($m / 3),
            $months
        )));

        return [
            'timeline' => $timeline,
            'months'   => $months,
            'quarters' => $quarters,
        ];
    }

    /**
     * LIST INDIKATOR (MUTU)
     */
    public function index()
    {
        $user = Auth::user();
        $currentYear = PeriodeLockService::getActiveYear();
        $currentQuarter = 'Q' . (int) ceil(now()->month / 3);

        $tahunList = DB::table('tbl_laporan_dan_analis')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM tanggal_laporan)::int as tahun')
            ->orderBy('tahun', 'desc')
            ->pluck('tahun')
            ->toArray();
        $tahunList = array_values(array_unique(array_merge($tahunList, PeriodeLockService::getPeriodeYears())));
        rsort($tahunList);

        $tl = $this->resolveTimelineFilter($currentQuarter);
        $filterTimeline = $tl['timeline'];
        $selectedMonths = $tl['months'];
        $selectedQuarters = $tl['quarters'];

        if ($user->hasPermission('cap_indikator_semua_unit')) {

            $units = DB::table('tbl_unit')
                ->orderBy('nama_unit')
                ->get();

            $filterUnit = request('unit_id');
            // Default: Tahun berjalan & Belum Ditugaskan (kecuali user secara eksplisit memilih 'all')
            $rawTahun = request('tahun');
            $filterTahun = ($rawTahun === null) ? (string) $currentYear : ($rawTahun === 'all' ? '' : (string) $rawTahun);

            $filterStatusCapaian = request('status_capaian');
            $rawStatusPdsa = request('status_pdsa');
            $filterStatusPdsa = ($rawStatusPdsa === null)
                ? 'belum_ditugaskan'
                : ($rawStatusPdsa === 'all' ? '' : (string) $rawStatusPdsa);

            $filterStatusBukti = request('status_bukti');

            $attachmentCounts = DB::table('tbl_pdsa_attachments')
                ->select('assignment_id', DB::raw('COUNT(*) as attachment_count'))
                ->groupBy('assignment_id');

            $havingConditions = ['COUNT(DISTINCT EXTRACT(MONTH FROM l.tanggal_laporan)) >= 1'];

            if ($filterStatusCapaian === 'tercapai') {
                $havingConditions[] = "(
                    (i.arah_target = 'lebih_besar' AND AVG(l.nilai) >= i.target_indikator)
                    OR
                    (i.arah_target = 'lebih_kecil' AND AVG(l.nilai) <= i.target_indikator)
                    OR
                    (i.arah_target = 'range' AND (AVG(l.nilai) >= i.target_min AND AVG(l.nilai) <= i.target_max))
                )";
            } elseif ($filterStatusCapaian === 'tidak_tercapai') {
                $havingConditions[] = "(
                    (i.arah_target = 'lebih_besar' AND AVG(l.nilai) < i.target_indikator)
                    OR
                    (i.arah_target = 'lebih_kecil' AND AVG(l.nilai) > i.target_indikator)
                    OR
                    (i.arah_target = 'range' AND (AVG(l.nilai) < i.target_min OR AVG(l.nilai) > i.target_max))
                )";
            }

            $data = DB::table('tbl_laporan_dan_analis as l')
                ->leftJoin('tbl_indikator as i', 'l.indikator_id', '=', 'i.id')
                ->leftJoin('tbl_unit as u', 'l.unit_id', '=', 'u.id')
                ->leftJoin('tbl_pdsa_assignments as p', function ($join) {
                    $join->on('l.indikator_id', '=', 'p.indikator_id')
                        ->on('l.unit_id', '=', 'p.unit_id')
                        ->on(DB::raw('EXTRACT(YEAR FROM l.tanggal_laporan)'), '=', 'p.tahun')
                        ->on(DB::raw("
                        CASE
                            WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 1 AND 3 THEN 'Q1'
                            WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 4 AND 6 THEN 'Q2'
                            WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 7 AND 9 THEN 'Q3'
                            ELSE 'Q4'
                        END
                    "), '=', 'p.quarter');
                })
                ->leftJoinSub($attachmentCounts, 'att', function ($join) {
                    $join->on('p.id', '=', 'att.assignment_id');
                })
                ->when($filterUnit, function ($query) use ($filterUnit) {
                    $query->where('l.unit_id', $filterUnit);
                })
                ->when($filterTahun !== '', function ($query) use ($filterTahun) {
                    $query->whereRaw('EXTRACT(YEAR FROM l.tanggal_laporan) = ?', [(int) $filterTahun]);
                })
                ->when($filterTimeline !== 'Tahun' && !empty($selectedMonths), function ($query) use ($selectedMonths) {
                    $query->whereIn(DB::raw('EXTRACT(MONTH FROM l.tanggal_laporan)::int'), $selectedMonths);
                })
                ->when($filterStatusPdsa, function ($query) use ($filterStatusPdsa) {
                    if ($filterStatusPdsa === 'belum_ditugaskan') {
                        $query->whereNull('p.id');
                    } elseif ($filterStatusPdsa === 'belum_selesai') {
                        $query->whereIn('p.status_pdsa', ['assigned', 'proses', 'revised']);
                    } elseif (in_array($filterStatusPdsa, ['assigned', 'proses', 'revised', 'submitted', 'approved'])) {
                        $query->where('p.status_pdsa', $filterStatusPdsa);
                    }
                })
                ->when($filterStatusBukti, function ($query) use ($filterStatusBukti) {
                    if ($filterStatusBukti === 'sudah') {
                        $query->whereNotNull('p.id')
                            ->whereRaw('COALESCE(att.attachment_count, 0) > 0');
                    } elseif ($filterStatusBukti === 'belum') {
                        $query->whereNotNull('p.id')
                            ->whereRaw('COALESCE(att.attachment_count, 0) = 0');
                    }
                })
                ->select(
                    'l.indikator_id',
                    'l.unit_id',
                    'i.nama_indikator',
                    'i.arah_target',
                    'i.target_min',
                    'i.target_max',
                    'i.target_indikator',
                    'u.nama_unit',
                    DB::raw('EXTRACT(YEAR FROM l.tanggal_laporan) as tahun'),
                    DB::raw("
                    CASE
                        WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 1 AND 3 THEN 'Q1'
                        WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 4 AND 6 THEN 'Q2'
                        WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 7 AND 9 THEN 'Q3'
                        ELSE 'Q4'
                    END as quarter
                "),
                    DB::raw('ROUND(AVG(l.nilai), 2) as nilai_quarter'),
                    'p.id as pdsa_id',
                    'p.status_pdsa',
                    'p.deadline',
                    'p.catatan_mutu',
                    'p.catatan_revisi',
                    DB::raw('COALESCE(att.attachment_count, 0) as attachment_count')
                )
                ->groupBy(
                    'l.indikator_id',
                    'l.unit_id',
                    'i.arah_target',
                    'i.target_min',
                    'i.target_max',
                    'i.nama_indikator',
                    'i.target_indikator',
                    'u.nama_unit',
                    DB::raw('EXTRACT(YEAR FROM l.tanggal_laporan)'),
                    DB::raw("
                    CASE
                        WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 1 AND 3 THEN 'Q1'
                        WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 4 AND 6 THEN 'Q2'
                        WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 7 AND 9 THEN 'Q3'
                        ELSE 'Q4'
                    END
                "),
                    'p.id',
                    'p.status_pdsa',
                    'p.deadline',
                    'p.catatan_mutu',
                    'p.catatan_revisi',
                    'att.attachment_count'
                )
                ->havingRaw(implode(' AND ', $havingConditions))
                ->orderByRaw("
                    CASE
                        WHEN EXTRACT(YEAR FROM l.tanggal_laporan) = ? AND (
                            CASE
                                WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 1 AND 3 THEN 'Q1'
                                WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 4 AND 6 THEN 'Q2'
                                WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 7 AND 9 THEN 'Q3'
                                ELSE 'Q4'
                            END
                        ) = ? THEN 0
                        ELSE 1
                    END ASC
                ", [$currentYear, $currentQuarter])
                ->orderBy('tahun', 'desc')
                ->orderBy('quarter', 'desc')
                ->orderByRaw("
                    CASE
                        WHEN p.id IS NULL AND (
                            (i.arah_target = 'lebih_besar' AND AVG(l.nilai) < i.target_indikator)
                            OR (i.arah_target = 'lebih_kecil' AND AVG(l.nilai) > i.target_indikator)
                            OR (i.arah_target = 'range' AND (AVG(l.nilai) < i.target_min OR AVG(l.nilai) > i.target_max))
                        ) THEN 1
                        WHEN p.status_pdsa = 'submitted' THEN 2
                        WHEN p.status_pdsa = 'revised' THEN 3
                        WHEN p.status_pdsa IN ('assigned', 'proses') THEN 4
                        WHEN p.status_pdsa = 'approved' THEN 5
                        ELSE 6
                    END ASC
                ")
                ->orderByRaw('p.deadline ASC NULLS LAST')
                ->orderBy('u.nama_unit', 'asc')
                ->orderBy('i.nama_indikator', 'asc')
                ->get();

            // Siapkan daftar item belum ditugaskan untuk fitur "Tugaskan Semua"
            $unassignedItems = $data->filter(fn ($row) => $row->pdsa_id === null)->map(function ($row) {
                $isTercapai = false;
                if ($row->arah_target === 'lebih_besar') {
                    $isTercapai = $row->nilai_quarter >= $row->target_indikator;
                } elseif ($row->arah_target === 'lebih_kecil') {
                    $isTercapai = $row->nilai_quarter <= $row->target_indikator;
                } elseif ($row->arah_target === 'range') {
                    $isTercapai = $row->nilai_quarter >= $row->target_min && $row->nilai_quarter <= $row->target_max;
                }
                return [
                    'indikator_id' => (int) $row->indikator_id,
                    'unit_id' => (int) $row->unit_id,
                    'tahun' => (int) $row->tahun,
                    'quarter' => (string) $row->quarter,
                    'tercapai' => $isTercapai,
                ];
            })->values();

            return view('menu.IndikatorMutu.pdsa.index', [
                'data' => $data,
                'pdsaList' => collect(),
                'pdsaTotal' => 0,
                'tahunList' => $tahunList,
                'filterUnit' => $filterUnit,
                'filterTahun' => $filterTahun,
                'filterStatusCapaian' => $filterStatusCapaian,
                'filterStatusPdsa' => $filterStatusPdsa,
                'filterStatusBukti' => $filterStatusBukti,
                'filterTimeline' => $filterTimeline,
                'selectedMonths' => $selectedMonths,
                'unassignedItems' => $unassignedItems,
                'units' => $units,
                'canSelectUnit' => true,
            ]);
        }

        $rawTahun = request('tahun');
        $filterTahun = ($rawTahun === null) ? (string) $currentYear : ($rawTahun === 'all' ? '' : (string) $rawTahun);
        $filterStatusBukti = request('status_bukti');
        $rawUnitStatusPdsa = (string) request('status_pdsa', '');
        $filterStatusPdsa = in_array($rawUnitStatusPdsa, ['belum_selesai', 'submitted', 'approved'], true)
            ? $rawUnitStatusPdsa
            : '';

        $userUnitIds = $user->unitIds();
        $canSelectUnit = $user->hasMultipleUnits();
        $rawUnit = request('unit_id');
        $filterUnit = ($rawUnit && is_numeric($rawUnit) && $user->hasUnit((int) $rawUnit))
            ? (int) $rawUnit
            : null;
        $units = $canSelectUnit
            ? DB::table('tbl_unit')->whereIn('id', $userUnitIds)->orderBy('nama_unit', 'asc')->get()
            : collect();

        $attachmentCounts = DB::table('tbl_pdsa_attachments')
            ->select('assignment_id', DB::raw('COUNT(*) as attachment_count'))
            ->groupBy('assignment_id');

        $pdsaList = DB::table('tbl_pdsa_assignments as a')
            ->leftJoin('tbl_indikator as i', 'a.indikator_id', '=', 'i.id')
            ->leftJoin('tbl_unit as u', 'a.unit_id', '=', 'u.id')
            ->leftJoinSub($attachmentCounts, 'att', function ($join) {
                $join->on('a.id', '=', 'att.assignment_id');
            })
            ->select(
                'a.id',
                'a.unit_id',
                'a.status_pdsa',
                'a.quarter',
                'a.tahun',
                'a.deadline',
                'a.catatan_mutu',
                'a.catatan_revisi',
                'i.nama_indikator',
                'u.nama_unit',
                DB::raw('COALESCE(att.attachment_count, 0) as attachment_count')
            )
            ->whereIn('a.unit_id', $userUnitIds)
            ->when($filterUnit, function ($query) use ($filterUnit) {
                $query->where('a.unit_id', $filterUnit);
            })
            ->when($filterTahun !== '', function($query) use ($filterTahun) {
                $query->where('a.tahun', (int) $filterTahun);
            })
            ->when($filterTimeline !== 'Tahun' && !empty($selectedQuarters), function ($query) use ($selectedQuarters) {
                $query->whereIn('a.quarter', $selectedQuarters);
            })
            ->when($filterStatusBukti, function($query) use ($filterStatusBukti) {
                if ($filterStatusBukti === 'sudah') {
                    $query->whereRaw('COALESCE(att.attachment_count, 0) > 0');
                } elseif ($filterStatusBukti === 'belum') {
                    $query->whereRaw('COALESCE(att.attachment_count, 0) = 0');
                }
            })
            ->whereIn('a.status_pdsa', ['assigned', 'proses', 'revised', 'submitted', 'approved'])
            ->when($filterStatusPdsa !== '', function ($query) use ($filterStatusPdsa) {
                if ($filterStatusPdsa === 'belum_selesai') {
                    $query->whereIn('a.status_pdsa', ['assigned', 'proses', 'revised']);
                } else {
                    $query->where('a.status_pdsa', $filterStatusPdsa);
                }
            })
            ->orderByRaw('CASE WHEN a.tahun = ? AND a.quarter = ? THEN 0 ELSE 1 END ASC', [$currentYear, $currentQuarter])
            ->orderBy('a.tahun', 'desc')
            ->orderBy('a.quarter', 'desc')
            ->orderByRaw("
                CASE
                    WHEN a.status_pdsa = 'revised' THEN 1
                    WHEN a.status_pdsa IN ('assigned', 'proses') THEN 2
                    WHEN a.status_pdsa = 'submitted' THEN 3
                    WHEN a.status_pdsa = 'approved' THEN 4
                    ELSE 5
                END ASC
            ")
            ->orderByRaw('a.deadline ASC NULLS LAST')
            ->orderBy('i.nama_indikator', 'asc')
            ->get();

        return view('menu.IndikatorMutu.pdsa.index', [
            'data' => collect(),
            'pdsaList' => $pdsaList,
            'pdsaTotal' => $pdsaList->count(),
            'tahunList' => $tahunList,
            'filterTahun' => $filterTahun,
            'filterUnit' => $filterUnit,
            'filterStatusPdsa' => $filterStatusPdsa,
            'filterStatusBukti' => $filterStatusBukti,
            'filterTimeline' => $filterTimeline,
            'selectedMonths' => $selectedMonths,
            'unassignedItems' => collect(),
            'units' => $units,
            'canSelectUnit' => $canSelectUnit,
        ]);
    }

    /**
     * MUTU - TUGASKAN SEMUA PDSA SEKALIGUS (BULK ASSIGN)
     */
    public function assignAll(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->hasPermission('cap_indikator_semua_unit')) {
            abort(403, 'Hanya Komite Mutu / Admin yang dapat menugaskan PDSA.');
        }

        $validated = $request->validate([
            'items_json' => 'required|string',
            'assign_scope' => 'nullable|in:all,tidak_tercapai',
            'deadline' => 'nullable|date',
            'catatan_mutu' => 'nullable|string',
        ]);

        $items = json_decode($validated['items_json'], true);
        if (!is_array($items) || empty($items)) {
            return back()->with('error', 'Tidak ada indikator yang dipilih untuk ditugaskan.');
        }

        $scope = $validated['assign_scope'] ?? 'all';
        $deadline = $validated['deadline'] ?? null;
        $catatan = $validated['catatan_mutu'] ?? null;
        $now = now();
        $inserted = 0;
        $affectedUnitIds = [];

        DB::transaction(function () use ($items, $scope, $deadline, $catatan, $now, &$inserted, &$affectedUnitIds) {
            foreach ($items as $item) {
                if (!is_array($item)) continue;
                if ($scope === 'tidak_tercapai' && !empty($item['tercapai'])) continue;

                $indikatorId = (int) ($item['indikator_id'] ?? 0);
                $unitId = (int) ($item['unit_id'] ?? 0);
                $tahun = (int) ($item['tahun'] ?? 0);
                $quarter = (string) ($item['quarter'] ?? '');

                if ($indikatorId <= 0 || $unitId <= 0 || $tahun < 2000 || !in_array($quarter, ['Q1', 'Q2', 'Q3', 'Q4'], true)) {
                    continue;
                }

                $exists = DB::table('tbl_pdsa_assignments')
                    ->where('indikator_id', $indikatorId)
                    ->where('unit_id', $unitId)
                    ->where('tahun', $tahun)
                    ->where('quarter', $quarter)
                    ->exists();

                if ($exists) {
                    continue;
                }

                DB::table('tbl_pdsa_assignments')->insert([
                    'indikator_id' => $indikatorId,
                    'unit_id' => $unitId,
                    'tahun' => $tahun,
                    'quarter' => $quarter,
                    'deadline' => $deadline,
                    'catatan_mutu' => $catatan,
                    'status_pdsa' => 'assigned',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $inserted++;
                $affectedUnitIds[$unitId] = true;
            }
        });

        foreach (array_keys($affectedUnitIds) as $uid) {
            $this->clearPdsaCache($uid);
        }

        if ($inserted === 0) {
            return back()->with('warning', 'Tidak ada PDSA baru yang ditugaskan (seluruh indikator pada filter ini sudah ditugaskan).');
        }

        return back()->with('success', "Berhasil menugaskan {$inserted} indikator PDSA sekaligus.");
    }

    /**
     * MUTU - TUGASKAN PDSA
     */
    public function assign(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->hasPermission('cap_indikator_semua_unit')) {
            abort(403, 'Hanya Komite Mutu / Admin yang dapat menugaskan PDSA.');
        }

        $validated = $request->validate([
            'indikator_id' => 'required|integer',
            'unit_id' => 'required|integer',
            'tahun' => 'required|integer',
            'quarter' => 'required|in:Q1,Q2,Q3,Q4',
            'deadline' => 'nullable|date',
            'catatan_mutu' => 'nullable|string',
        ]);

        $exists = DB::table('tbl_pdsa_assignments')
            ->where('indikator_id', $validated['indikator_id'])
            ->where('unit_id', $validated['unit_id'])
            ->where('tahun', $validated['tahun'])
            ->where('quarter', $validated['quarter'])
            ->exists();

        if ($exists) {
            return back()->with('error', 'PDSA untuk periode ini sudah ditugaskan');
        }

        DB::table('tbl_pdsa_assignments')->insert([
            'indikator_id' => $validated['indikator_id'],
            'unit_id' => $validated['unit_id'],
            'tahun' => $validated['tahun'],
            'quarter' => $validated['quarter'],
            'deadline' => $validated['deadline'] ?? null,
            'catatan_mutu' => $validated['catatan_mutu'] ?? null,
            'status_pdsa' => 'assigned',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->clearPdsaCache($validated['unit_id']);

        return back()->with('success', 'PDSA berhasil ditugaskan');
    }



    /**
     * DETAIL PDSA (MUTU & ADMIN - READ ONLY)
     */
    public function show($id)
    {
        $user = Auth::user();
        $isKomiteMutu = $user && $user->isKomiteMutu();

        $pdsa = DB::table('tbl_pdsa_assignments as a')
            ->leftJoin('tbl_pdsa as p', 'a.id', '=', 'p.assignment_id')
            ->leftJoin('tbl_indikator as i', 'a.indikator_id', '=', 'i.id')
            ->leftJoin('tbl_unit as u', 'a.unit_id', '=', 'u.id')
            ->select(
                'a.*',
                'i.nama_indikator',
                'u.nama_unit',
                'p.plan',
                'p.do',
                'p.study',
                'p.action',
                'p.dampak_primer',
                'p.dampak_sekunder',
                'p.rencana_tindak_lanjut'
            )
            ->where('a.id', $id)
            ->first();

        if (!$pdsa) {
            abort(404, 'Data PDSA tidak ditemukan.');
        }

        if (!$isKomiteMutu && (!$user || !$user->hasUnit((int) $pdsa->unit_id))) {
            abort(403, 'Anda tidak memiliki akses untuk melihat PDSA unit lain.');
        }

        $attachments = DB::table('tbl_pdsa_attachments')
            ->where('assignment_id', $id)
            ->orderBy('id', 'asc')
            ->get();

        return view('menu.IndikatorMutu.pdsa.show', compact('pdsa', 'attachments', 'isKomiteMutu'));
    }

    /**
     * FORM SUBMIT (UNIT)
     */
    public function formSubmit($id)
    {
        $user = Auth::user();

        $assignment = DB::table('tbl_pdsa_assignments as a')
            ->leftJoin('tbl_indikator as i', 'a.indikator_id', '=', 'i.id')
            ->leftJoin('tbl_pdsa as p', 'a.id', '=', 'p.assignment_id')
            ->select(
                'a.*',
                'i.nama_indikator',
                'p.plan',
                'p.do',
                'p.study',
                'p.action',
                'p.dampak_primer',
                'p.dampak_sekunder',
                'p.rencana_tindak_lanjut'
            )
            ->where('a.id', $id)
            ->first();

        if (
            !$assignment ||
            !$user->hasUnit((int) $assignment->unit_id) ||
            !in_array($assignment->status_pdsa, ['assigned', 'proses'])
        ) {
            abort(403);
        }

        $attachments = DB::table('tbl_pdsa_attachments')
            ->where('assignment_id', $id)
            ->orderBy('id', 'asc')
            ->get();

        return view('menu.IndikatorMutu.pdsa.submit', compact('assignment', 'attachments'));
    }

    /**
     * SUBMIT PDSA (UNIT)
     */
    public function submit(Request $request, $id)
    {
        $user = Auth::user();
        $isDraft = $request->input('action_type') === 'draft';

        $assignment = DB::table('tbl_pdsa_assignments')->where('id', $id)->first();
        if (!$assignment) {
            abort(404);
        }

        if (!$user->hasUnit((int) $assignment->unit_id) || !in_array($assignment->status_pdsa, ['assigned', 'proses'])) {
            abort(403);
        }
        PeriodeLockService::abortIfLocked((int) $assignment->tahun, null, $user);

        $rules = [
            'plan' => $isDraft ? 'nullable|string' : 'required|string',
            'do' => $isDraft ? 'nullable|string' : 'required|string',
            'study' => $isDraft ? 'nullable|string' : 'required|string',
            'action' => $isDraft ? 'nullable|string' : 'required|string',
            'dampak_primer' => 'nullable|string',
            'dampak_sekunder' => 'nullable|string',
            'rencana_tindak_lanjut' => 'nullable|string',
            'lampiran_pdf' => 'nullable|array|max:10',
            'lampiran_pdf.*' => 'file|mimes:pdf|max:5120',
            'delete_attachments' => 'nullable|array',
            'delete_attachments.*' => 'integer',
        ];

        $validated = $request->validate($rules, [
            'lampiran_pdf.max' => 'Maksimal 10 file PDF dalam sekali unggah.',
            'lampiran_pdf.*.mimes' => 'Semua lampiran harus berformat PDF (.pdf).',
            'lampiran_pdf.*.max' => 'Ukuran setiap file PDF maksimal 5 MB.',
        ]);

        if (!$isDraft && !$this->hasAtLeastOneAttachmentAfterSync($request, (int) $id)) {
            return back()
                ->withErrors(['lampiran_pdf' => 'Mohon lampirkan minimal 1 dokumen bukti perbaikan (PDF) sebelum mengirim. Jika belum siap, simpan sebagai draf terlebih dahulu.'])
                ->withInput();
        }

        $pdsaFields = collect($validated)->only([
            'plan', 'do', 'study', 'action',
            'dampak_primer', 'dampak_sekunder', 'rencana_tindak_lanjut'
        ])->toArray();

        DB::table('tbl_pdsa')->updateOrInsert(
            ['assignment_id' => $id],
            array_merge($pdsaFields, [
                'created_by' => Auth::id(),
                'updated_at' => now()
            ])
        );

        $this->syncAttachments($request, (int) $id);

        if ($isDraft) {
            $newStatus = ($assignment->status_pdsa === 'revised') ? 'revised' : 'proses';
        } else {
            $newStatus = 'submitted';
        }

        $updateData = [
            'status_pdsa' => $newStatus,
            'updated_at' => now()
        ];
        if (!$isDraft) {
            $updateData['catatan_revisi'] = null;
        }

        DB::table('tbl_pdsa_assignments')
            ->where('id', $id)
            ->update($updateData);

        $this->clearPdsaCache($assignment->unit_id ?? null);

        if ($isDraft) {
            $pesan = ($assignment->status_pdsa === 'revised')
                ? 'Draf perbaikan revisi berhasil disimpan. Anda dapat melanjutkannya kembali nanti.'
                : 'Draf PDSA berhasil disimpan. Anda dapat melanjutkannya kapan saja.';
            return back()->with('success', $pesan);
        }

        return redirect()->route('pdsa.index')->with('success', 'PDSA berhasil dikirim untuk diverifikasi.');
    }

    /**
     * FORM EDIT (UNIT & MUTU)
     */
    public function edit($id)
    {
        $user = Auth::user();

        $pdsa = DB::table('tbl_pdsa_assignments as a')
            ->leftJoin('tbl_pdsa as p', 'a.id', '=', 'p.assignment_id')
            ->select(
                'a.*',
                'p.plan',
                'p.do',
                'p.study',
                'p.action',
                'p.dampak_primer',
                'p.dampak_sekunder',
                'p.rencana_tindak_lanjut'
            )
            ->where('a.id', $id)
            ->first();

        if (!$pdsa)
            abort(404);

        $isMutu = $user->hasPermission('cap_indikator_semua_unit');

        if (!$isMutu) {
            if (!$user->hasUnit((int) $pdsa->unit_id))
                abort(403);
            if ($pdsa->status_pdsa === 'approved')
                abort(403);
        }

        $attachments = DB::table('tbl_pdsa_attachments')
            ->where('assignment_id', $id)
            ->orderBy('id', 'asc')
            ->get();

        return view('menu.IndikatorMutu.pdsa.edit', compact('pdsa', 'isMutu', 'attachments'));
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $isMutu = $user->hasPermission('cap_indikator_semua_unit');
        $isDraft = !$isMutu && $request->input('action_type') === 'draft';

        $assignment = DB::table('tbl_pdsa_assignments')->where('id', $id)->first();
        if (!$assignment) {
            abort(404);
        }

        if (!$isMutu && (!$user->hasUnit((int) $assignment->unit_id) || $assignment->status_pdsa === 'approved')) {
            abort(403);
        }
        PeriodeLockService::abortIfLocked((int) $assignment->tahun, null, $user);

        $rules = [
            'plan' => $isDraft ? 'nullable|string' : 'required|string',
            'do' => $isDraft ? 'nullable|string' : 'required|string',
            'study' => $isDraft ? 'nullable|string' : 'required|string',
            'action' => $isDraft ? 'nullable|string' : 'required|string',
            'dampak_primer' => 'nullable|string',
            'dampak_sekunder' => 'nullable|string',
            'rencana_tindak_lanjut' => 'nullable|string',
            'lampiran_pdf' => 'nullable|array|max:10',
            'lampiran_pdf.*' => 'file|mimes:pdf|max:5120',
            'delete_attachments' => 'nullable|array',
            'delete_attachments.*' => 'integer',
        ];

        $validated = $request->validate($rules, [
            'lampiran_pdf.max' => 'Maksimal 10 file PDF dalam sekali unggah.',
            'lampiran_pdf.*.mimes' => 'Semua lampiran harus berformat PDF (.pdf).',
            'lampiran_pdf.*.max' => 'Ukuran setiap file PDF maksimal 5 MB.',
        ]);

        if (!$isMutu && !$isDraft && !$this->hasAtLeastOneAttachmentAfterSync($request, (int) $id)) {
            return back()
                ->withErrors(['lampiran_pdf' => 'Mohon lampirkan minimal 1 dokumen bukti perbaikan (PDF) sebelum mengirim. Jika belum siap, simpan sebagai draf terlebih dahulu.'])
                ->withInput();
        }

        $pdsaFields = collect($validated)->only([
            'plan', 'do', 'study', 'action',
            'dampak_primer', 'dampak_sekunder', 'rencana_tindak_lanjut'
        ])->toArray();

        DB::table('tbl_pdsa')->updateOrInsert(
            ['assignment_id' => $id],
            array_merge($pdsaFields, [
                'created_by' => Auth::id(),
                'updated_at' => now()
            ])
        );

        $this->syncAttachments($request, (int) $id);

        if (!$isMutu) {
            if ($isDraft) {
                if ($assignment->status_pdsa === 'submitted') {
                    // Cegah simpan draf menurunkan status 'submitted' keluar dari antrean review Tim Mutu
                    $newStatus = 'submitted';
                } elseif ($assignment->status_pdsa === 'revised') {
                    $newStatus = 'revised';
                } else {
                    $newStatus = 'proses';
                }
            } else {
                $newStatus = 'submitted';
            }

            $updateData = [
                'status_pdsa' => $newStatus,
                'updated_at' => now(),
            ];
            if (!$isDraft) {
                $updateData['catatan_revisi'] = null;
            }

            DB::table('tbl_pdsa_assignments')
                ->where('id', $id)
                ->update($updateData);

            $this->clearPdsaCache($assignment->unit_id ?? null);

            if ($isDraft) {
                if ($assignment->status_pdsa === 'submitted') {
                    $pesan = 'Perubahan PDSA berhasil disimpan (status tetap Menunggu Review Tim Mutu).';
                } elseif ($assignment->status_pdsa === 'revised') {
                    $pesan = 'Draf perbaikan revisi berhasil disimpan. Anda dapat melanjutkannya kembali nanti.';
                } else {
                    $pesan = 'Draf PDSA berhasil disimpan.';
                }
                return back()->with('success', $pesan);
            }

            return redirect()
                ->route('pdsa.index')
                ->with('success', 'PDSA berhasil dikirim untuk diverifikasi.');
        }

        $this->clearPdsaCache($assignment->unit_id ?? null);

        return redirect()
            ->route('pdsa.show', $id)
            ->with('success', 'PDSA berhasil diperbarui.');
    }

    public function approve($id)
    {
        $user = Auth::user();

        if (!$user->hasPermission('cap_indikator_semua_unit')) {
            abort(403, 'Anda tidak berhak melakukan approve');
        }

        $assignment = DB::table('tbl_pdsa_assignments')
            ->where('id', $id)
            ->first();

        if (!$assignment) {
            abort(404);
        }

        // Update status PDSA
        DB::table('tbl_pdsa_assignments')
            ->where('id', $id)
            ->update([
                'status_pdsa' => 'approved',
                'catatan_revisi' => null,
                'updated_at' => now(),
            ]);

        $this->clearPdsaCache($assignment->unit_id);

        return redirect()
            ->route('pdsa.show', $id)
            ->with('success', 'PDSA berhasil di-approve');
    }

    public function revise(Request $request, $id)
    {
        $user = Auth::user();

        if (!$user->hasPermission('cap_indikator_semua_unit')) {
            abort(403, 'Anda tidak berhak melakukan revisi');
        }

        $request->validate([
            'catatan_revisi' => 'nullable|string',
            'catatan_mutu' => 'nullable|string'
        ]);

        $catatanRevisi = $request->input('catatan_revisi') ?: $request->input('catatan_mutu');

        if (empty($catatanRevisi)) {
            return back()->with('error', 'Catatan revisi wajib diisi');
        }

        $assignment = DB::table('tbl_pdsa_assignments')
            ->where('id', $id)
            ->first();

        if (!$assignment) {
            abort(404);
        }

        DB::table('tbl_pdsa_assignments')
            ->where('id', $id)
            ->update([
                'status_pdsa' => 'revised',
                'catatan_revisi' => $catatanRevisi,
                'updated_at' => now(),
            ]);

        $this->clearPdsaCache($assignment->unit_id);

        return redirect()
            ->route('pdsa.show', $id)
            ->with('success', 'PDSA dikembalikan untuk revisi');
    }

    /**
     * UPDATE CATATAN MUTU & DEADLINE (MUTU)
     */
    public function updateCatatan(Request $request, $id)
    {
        $user = Auth::user();

        if (!$user->hasPermission('cap_indikator_semua_unit')) {
            abort(403, 'Anda tidak berhak mengubah catatan penugasan');
        }

        $validated = $request->validate([
            'catatan_mutu' => 'nullable|string',
            'catatan_revisi' => 'nullable|string',
            'deadline' => 'nullable|date',
        ]);

        $assignment = DB::table('tbl_pdsa_assignments')
            ->where('id', $id)
            ->first();

        if (!$assignment) {
            abort(404);
        }

        $updateData = [
            'catatan_mutu' => $validated['catatan_mutu'] ?? null,
            'deadline' => $validated['deadline'] ?? null,
            'updated_at' => now(),
        ];

        if ($request->has('catatan_revisi')) {
            $updateData['catatan_revisi'] = $validated['catatan_revisi'] ?? null;
        }

        DB::table('tbl_pdsa_assignments')
            ->where('id', $id)
            ->update($updateData);

        $this->clearPdsaCache($assignment->unit_id);

        return back()->with('success', 'Penugasan dan catatan berhasil diperbarui');
    }

    /**
     * LIHAT / UNDUH LAMPIRAN PDF PDSA (TERAUTENTIKASI)
     */
    public function viewAttachment($id)
    {
        $user = Auth::user();

        $attachment = DB::table('tbl_pdsa_attachments as att')
            ->join('tbl_pdsa_assignments as a', 'a.id', '=', 'att.assignment_id')
            ->select('att.*', 'a.unit_id')
            ->where('att.id', $id)
            ->first();

        if (!$attachment) {
            abort(404, 'Lampiran tidak ditemukan');
        }

        $isMutu = $user->hasPermission('cap_indikator_semua_unit');
        if (!$isMutu && !$user->hasUnit((int) $attachment->unit_id)) {
            abort(403, 'Anda tidak berhak mengakses lampiran ini');
        }

        if (!Storage::disk('local')->exists($attachment->file_path)) {
            abort(404, 'File PDF tidak ditemukan di server');
        }

        $safeName = str_replace(['"', "\r", "\n"], '', $attachment->file_name);

        if (request()->query('download') == '1') {
            return Storage::disk('local')->download($attachment->file_path, $safeName);
        }

        return response()->file(
            Storage::disk('local')->path($attachment->file_path),
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $safeName . '"',
            ]
        );
    }

    /**
     * CEK APAKAH PENUGASAN MEMILIKI MINIMAL 1 FILE PDF SETELAH SYNC
     */
    private function hasAtLeastOneAttachmentAfterSync(Request $request, int $assignmentId): bool
    {
        $deleteIds = $request->input('delete_attachments', []);
        $deleteIds = is_array($deleteIds) ? array_values(array_filter(array_map('intval', $deleteIds))) : [];

        $remainingExisting = DB::table('tbl_pdsa_attachments')
            ->where('assignment_id', $assignmentId)
            ->when(count($deleteIds) > 0, function ($query) use ($deleteIds) {
                $query->whereNotIn('id', $deleteIds);
            })
            ->count();

        $newValidCount = 0;
        if ($request->hasFile('lampiran_pdf')) {
            $files = $request->file('lampiran_pdf');
            if (!is_array($files)) {
                $files = [$files];
            }
            foreach ($files as $file) {
                if ($file && $file->isValid()) {
                    $newValidCount++;
                }
            }
        }

        return ($remainingExisting + $newValidCount) >= 1;
    }

    /**
     * SIMPAN & HAPUS LAMPIRAN PDF UNTUK PENUGASAN PDSA
     */
    private function syncAttachments(Request $request, int $assignmentId): void
    {
        $deleteIds = $request->input('delete_attachments', []);
        if (is_array($deleteIds) && count($deleteIds) > 0) {
            $ids = array_values(array_filter(array_map('intval', $deleteIds)));
            if (count($ids) > 0) {
                $toDelete = DB::table('tbl_pdsa_attachments')
                    ->where('assignment_id', $assignmentId)
                    ->whereIn('id', $ids)
                    ->get();

                foreach ($toDelete as $row) {
                    if ($row->file_path && Storage::disk('local')->exists($row->file_path)) {
                        Storage::disk('local')->delete($row->file_path);
                    }
                }

                DB::table('tbl_pdsa_attachments')
                    ->where('assignment_id', $assignmentId)
                    ->whereIn('id', $ids)
                    ->delete();
            }
        }

        if ($request->hasFile('lampiran_pdf')) {
            $files = $request->file('lampiran_pdf');
            if (!is_array($files)) {
                $files = [$files];
            }

            foreach ($files as $file) {
                if (!$file || !$file->isValid()) {
                    continue;
                }

                $storedPath = $file->store('pdsa_attachments', 'local');

                DB::table('tbl_pdsa_attachments')->insert([
                    'assignment_id' => $assignmentId,
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $storedPath,
                    'file_size' => $file->getSize(),
                    'uploaded_by' => Auth::id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function clearPdsaCache($unitId = null)
    {
        Cache::forget('dashboard_total_pdsa_aktif_all');
        Cache::forget('dashboard_total_pdsa_all');
        Cache::forget('dashboard_pdsa_list_all');
        if ($unitId) {
            Cache::forget('dashboard_total_pdsa_aktif_' . $unitId);
            Cache::forget('dashboard_total_pdsa_' . $unitId);
            Cache::forget('dashboard_pdsa_list_' . $unitId);
        }
    }
}
