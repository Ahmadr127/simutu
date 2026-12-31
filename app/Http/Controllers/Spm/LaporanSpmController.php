<?php

namespace App\Http\Controllers\Spm;

use App\Http\Controllers\Controller;
use App\Models\Spm;
use App\Models\SpmLaporanAnalis;
use App\Services\PeriodeLockService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LaporanSpmController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $periodeAktif = DB::table('tbl_periode')->where('status', 'aktif')->first();

        if (!$periodeAktif) {
            return back()->with('error', 'Periode mutu aktif belum disetting');
        }

        $periodStart = Carbon::parse($periodeAktif->tanggal_mulai);
        $periodEnd = Carbon::parse($periodeAktif->tanggal_selesai);
        $now = now();

        $effectiveStart = $periodStart->copy();

        // Reset filters if coming from a different page
        $prevPath = parse_url(url()->previous(), PHP_URL_PATH);
        $currPath = $request->getPathInfo();
        if ($prevPath !== $currPath && !$request->ajax() && !$request->hasAny(['bulan', 'tahun', 'unit_id', 'calendar_unit_id', 'spm_id', 'kategori_spm', 'page'])) {
            session()->forget('simmutu_filters');
        }

        $tahunAktif = PeriodeLockService::getPeriodeYears();
        $defaultActiveYear = PeriodeLockService::getActiveYear();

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
            $bulan = $filters['bulan'] ?? null;

            if (!$bulan) {
                if ($now->between($periodStart, $periodEnd)) {
                    $bulan = $now->month;
                } elseif ($now->lt($periodStart)) {
                    $bulan = $periodStart->month;
                } else {
                    $bulan = $periodEnd->month;
                }
            }
        } else {
            $bulan = max(1, min(12, (int) $request->bulan));
        }

        $periodeDipilih = DB::table('tbl_periode')
            ->where('tahun', $tahun)
            ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->first() ?? $periodeAktif;

        $isPeriodeLocked = PeriodeLockService::isMonthClosed($tahun, (int) $bulan, $user);
        $lockBanner = PeriodeLockService::lockBannerMessage($tahun, (int) $bulan);

        $isAdminMutu = $user->hasPermission('cap_indikator_semua_unit');
        $userUnitIds = $user->unitIds();
        $canSelectUnit = $isAdminMutu || $user->hasMultipleUnits();

        $unitIdFilter = $filters['unit_id'] ?? null;
        if (!$request->ajax() && $request->has('unit_id')) {
            $unitIdFilter = $request->unit_id;
        }

        if ($isAdminMutu) {
            $unitIdFilter = $unitIdFilter ? (int) $unitIdFilter : null;
        } elseif ($user->hasMultipleUnits()) {
            $unitIdFilter = ($unitIdFilter && $user->hasUnit((int) $unitIdFilter))
                ? (int) $unitIdFilter
                : null;
        } else {
            $unitIdFilter = (int) $user->unit_id;
        }

        $selectedSpmId = $request->has('spm_id')
            ? $request->spm_id
            : ($filters['spm_id'] ?? null);

        // Update session with new structured data
        $filters = [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'unit_id' => $unitIdFilter,
            'spm_id' => $selectedSpmId,
        ];
        session(['simmutu_filters' => $filters]);

        $kategoriSpm = null;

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

        // Enrich multi-unit metadata dalam 1 batch query
        $spmIds = $spms->pluck('id')->map(fn ($v) => (int) $v)->all();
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
            $uIds = array_column($uList, 'id');
            $spm->units_list = $uList;
            $spm->unit_ids = $uIds;
            $spm->is_multi_unit = count($uList) > 1;
            $spm->unit_label = !empty($uList) ? implode(', ', array_column($uList, 'nama_unit')) : ($spm->nama_unit ?? '-');
            $spm->editable_unit_ids = $isAdminMutu
                ? $uIds
                : array_values(array_intersect($uIds, $userUnitIds));
            $spm->default_calendar_unit_id = $spm->editable_unit_ids[0] ?? ($uIds[0] ?? (int) $spm->unit_id);
        }

        // Rekap bulanan gabungan (Weighted Pooled Ratio) + breakdown per unit
        $rekapGabungan = $this->buildRekapGabungan($spms, (int) $bulan, (int) $tahun, $isAdminMutu, $userUnitIds);

        $kategoriSpmList = collect([]);
        $selectedSpmId = $filters['spm_id'];
        $selectedUnitId = $filters['unit_id'];

        if ($spms->isNotEmpty()) {
            if (!$selectedSpmId || !$spms->contains('id', (int) $selectedSpmId)) {
                $selectedSpmId = $spms->first()->id;
                $filters['spm_id'] = $selectedSpmId;
                session(['simmutu_filters' => $filters]);
            }
        }

        $selectedSpm = $spms->firstWhere('id', (int) $selectedSpmId);

        if (!$selectedSpm && $spms->isEmpty()) {
            $selectedSpmId = -1;
            $selectedSpm = (object) [
                'id' => -1,
                'nama_spm' => 'Belum ada SPM',
                'nama_unit' => '-',
                'unit_label' => '-',
                'units_list' => [],
                'unit_ids' => [],
                'editable_unit_ids' => [],
                'is_multi_unit' => false,
                'default_calendar_unit_id' => 0,
            ];
        }

        $startOfMonth = Carbon::create($tahun, $bulan, 1);
        $kalenderData = [
            'daysInMonth' => $startOfMonth->daysInMonth,
            'skip' => $startOfMonth->dayOfWeekIso - 1,
            'dataPengisian' => collect(),
            'bulanNama' => $startOfMonth->translatedFormat('F'),
        ];

        // Tentukan unit aktif kalender (dukung ?calendar_unit_id= atau ?unit_id= opsional)
        $selectedSpmUnits = $selectedSpm->units_list ?? [];
        $selectedSpmUnitIds = $selectedSpm->unit_ids ?? [];
        $editableUnitIds = $selectedSpm->editable_unit_ids ?? [];

        $requestedCalUnitId = null;
        if ($request->filled('calendar_unit_id') && is_numeric($request->calendar_unit_id)) {
            $requestedCalUnitId = (int) $request->calendar_unit_id;
        } elseif ($request->ajax() && $request->filled('unit_id') && is_numeric($request->unit_id)) {
            $requestedCalUnitId = (int) $request->unit_id;
        } elseif ($request->filled('unit_id') && is_numeric($request->unit_id)) {
            $requestedCalUnitId = (int) $request->unit_id;
        }

        if ($requestedCalUnitId && in_array($requestedCalUnitId, $selectedSpmUnitIds, true)) {
            $calendarUnitId = $requestedCalUnitId;
        } elseif (!empty($editableUnitIds)) {
            $calendarUnitId = (int) $editableUnitIds[0];
        } elseif (!empty($selectedSpmUnitIds)) {
            $calendarUnitId = (int) $selectedSpmUnitIds[0];
        } else {
            $calendarUnitId = (int) ($selectedSpm->unit_id ?? ($selectedUnitId ?: $user->unit_id));
        }

        $calendarUnitName = '-';
        foreach ($selectedSpmUnits as $su) {
            if ((int) $su['id'] === (int) $calendarUnitId) {
                $calendarUnitName = $su['nama_unit'];
                break;
            }
        }
        if ($calendarUnitName === '-' && isset($selectedSpm->nama_unit)) {
            $calendarUnitName = $selectedSpm->nama_unit;
        }

        $isPartnerUnitReadOnly = !$isAdminMutu && $calendarUnitId > 0 && !$user->hasUnit((int) $calendarUnitId);
        $isCalendarReadOnly = $isPeriodeLocked || $isPartnerUnitReadOnly;

        if ($selectedSpmId && $selectedSpmId != -1 && $calendarUnitId > 0) {
            $kalenderData['dataPengisian'] = DB::table('tbl_spm_laporan_dan_analis')
                ->where('spm_id', $selectedSpmId)
                ->where('unit_id', $calendarUnitId)
                ->whereYear('tanggal_laporan', $tahun)
                ->whereMonth('tanggal_laporan', $bulan)
                ->get()
                ->keyBy(fn ($item) => Carbon::parse($item->tanggal_laporan)->format('Y-m-d'));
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

        $viewData = [
            'spms' => $spms,
            'rekapGabungan' => $rekapGabungan,
            'periodeAktif' => $periodeAktif,
            'periode' => $periodeDipilih,
            'kategoriSpmList' => $kategoriSpmList,
            'kategoriSpm' => $kategoriSpm,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'tahunAktif' => $tahunAktif,
            'isPeriodeLocked' => $isPeriodeLocked,
            'lockBanner' => $lockBanner,
            'kalenderData' => $kalenderData,
            'laporanData' => $kalenderData,
            'selectedSpm' => $selectedSpm,
            'selectedSpmId' => (int) $selectedSpmId,
            'selectedUnitId' => (int) $selectedUnitId,
            'calendarUnitId' => (int) $calendarUnitId,
            'calendarUnitName' => $calendarUnitName,
            'selectedSpmUnits' => $selectedSpmUnits,
            'editableUnitIds' => $editableUnitIds,
            'isPartnerUnitReadOnly' => $isPartnerUnitReadOnly,
            'isCalendarReadOnly' => $isCalendarReadOnly,
            'effectiveStart' => $effectiveStart,
            'units' => $units,
            'isAdminMutu' => $canSelectUnit,
        ];

        if ($request->ajax()) {
            $viewData['noWrapper'] = true;

            return view('menu.spm.partials._kalender', $viewData);
        }

        return view('menu.spm.laporan-spm.index', $viewData);
    }

    /**
     * Hitung rekap bulanan gabungan (Weighted Pooled Ratio) dan rincian per unit untuk daftar SPM.
     */
    private function buildRekapGabungan($spms, int $bulan, int $tahun, bool $isAdminMutu, array $userUnitIds): array
    {
        $spmIds = $spms->pluck('id')->map(fn ($v) => (int) $v)->all();
        if (empty($spmIds)) {
            return [];
        }

        $start = Carbon::create($tahun, $bulan, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        // Ambil agregat per (spm_id, unit_id) lintas seluruh unit anggota SPM (tidak dibatasi unit user agar nilai gabungan akurat)
        $rows = DB::table('tbl_spm_laporan_dan_analis as l')
            ->whereIn('l.spm_id', $spmIds)
            ->whereBetween('l.tanggal_laporan', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->select(
                'l.spm_id',
                'l.unit_id',
                DB::raw('SUM(l.numerator) as total_num'),
                DB::raw('SUM(l.denominator) as total_den'),
                DB::raw('COUNT(l.id) as jml_row')
            )
            ->groupBy('l.spm_id', 'l.unit_id')
            ->get();

        $bySpmUnit = [];
        foreach ($rows as $r) {
            $bySpmUnit[(int) $r->spm_id][(int) $r->unit_id] = [
                'total_num' => (float) $r->total_num,
                'total_den' => (float) $r->total_den,
                'jml_row' => (int) $r->jml_row,
            ];
        }

        $rekap = [];
        foreach ($spms as $spm) {
            $sid = (int) $spm->id;
            $uList = $spm->units_list ?? [];
            $totalNumAll = 0.0;
            $totalDenAll = 0.0;
            $filledUnitsCount = 0;
            $missingUnitNames = [];
            $breakdown = [];

            foreach ($uList as $u) {
                $uid = (int) $u['id'];
                $agg = $bySpmUnit[$sid][$uid] ?? null;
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
                    $missingUnitNames[] = $u['nama_unit'];
                }

                $breakdown[] = [
                    'unit_id' => $uid,
                    'nama_unit' => $u['nama_unit'],
                    'sudah_isi' => $sudahIsi,
                    'total_num' => $uNum,
                    'total_den' => $uDen,
                    'nilai' => $uNilai,
                    'tercapai' => $uTercapai,
                    'can_edit' => $isAdminMutu || in_array($uid, $userUnitIds, true),
                ];
            }

            $totalUnitsCount = count($uList);
            $hasAnyData = $filledUnitsCount > 0;
            $nilaiGabungan = ($hasAnyData && $totalDenAll > 0)
                ? round(($totalNumAll / $totalDenAll) * 100, 2)
                : null;
            $tercapaiGabungan = $hasAnyData ? Spm::isNilaiTercapai($nilaiGabungan, $spm) : null;

            $kelengkapanStatus = 'kosong';
            if ($totalUnitsCount > 0 && $filledUnitsCount >= $totalUnitsCount) {
                $kelengkapanStatus = 'lengkap';
            } elseif ($filledUnitsCount > 0) {
                $kelengkapanStatus = 'parsial';
            }

            $rekap[$sid] = [
                'spm_id' => $sid,
                'has_any_data' => $hasAnyData,
                'total_num' => $totalNumAll,
                'total_den' => $totalDenAll,
                'nilai_gabungan' => $nilaiGabungan,
                'tercapai' => $tercapaiGabungan,
                'filled_units_count' => $filledUnitsCount,
                'total_units_count' => $totalUnitsCount,
                'kelengkapan_status' => $kelengkapanStatus,
                'missing_unit_names' => $missingUnitNames,
                'breakdown' => $breakdown,
            ];
        }

        return $rekap;
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $spm = DB::table('tbl_spm')->where('id', $request->spm_id)->first();
        if (!$spm) {
            return back()->with('error', 'SPM tidak ditemukan');
        }

        $spmUnitIds = Spm::unitIdsForSpm((int) $spm->id, (int) $spm->unit_id);
        $unitId = (int) ($request->unit_id ?: ($spmUnitIds[0] ?? $user->unit_id));

        if (!in_array($unitId, $spmUnitIds, true)) {
            abort(422, 'Unit yang dipilih bukan bagian dari SPM ini.');
        }

        if (!$user->hasPermission('cap_indikator_semua_unit') && !$user->hasUnit($unitId)) {
            abort(403, 'Anda tidak memiliki akses untuk menginput laporan SPM unit ini.');
        }

        $request->merge(['unit_id' => $unitId]);

        $request->validate([
            'spm_id' => 'required|integer|exists:tbl_spm,id',
            'unit_id' => 'required|integer|exists:tbl_unit,id',
            'tanggal_laporan' => 'required|date',
            'numerator' => 'required|numeric',
            'denominator' => 'required|numeric',
        ]);

        $tanggal = Carbon::parse($request->tanggal_laporan);
        PeriodeLockService::abortIfLocked((int) $tanggal->year, (int) $tanggal->month, $user);

        $nilai = ($request->denominator > 0) ? ($request->numerator / $request->denominator) * 100 : null;

        $pencapaian = 'N/A';
        if ($nilai !== null) {
            $pencapaian = Spm::isNilaiTercapai($nilai, $spm) ? 'tercapai' : 'tidak-tercapai';
        }

        $laporanPath = null;
        if ($request->hasFile('file_laporan')) {
            $file = $request->file('file_laporan');
            $filename = time() . '_' . $file->getClientOriginalName();
            $laporanPath = $file->storeAs('laporan_spm', $filename, 'public');
        }

        $updatePayload = [
            'numerator' => $request->numerator,
            'denominator' => $request->denominator,
            'nilai' => $nilai !== null ? round($nilai, 2) : null,
            'pencapaian' => $pencapaian,
            'target_saat_input' => $spm->target_spm,
            'target_min_saat_input' => $spm->target_min,
            'target_max_saat_input' => $spm->target_max,
            'arah_target_saat_input' => $spm->arah_target,
        ];
        if ($laporanPath !== null) {
            $updatePayload['file_laporan'] = $laporanPath;
        }

        SpmLaporanAnalis::updateOrCreate(
            [
                'spm_id' => (int) $request->spm_id,
                'unit_id' => $unitId,
                'tanggal_laporan' => $tanggal->format('Y-m-d'),
            ],
            $updatePayload
        );

        return redirect()->back()->with('success', 'Data SPM berhasil disimpan');
    }

    public function detail($id)
    {
        $data = DB::table('tbl_spm_laporan_dan_analis as l')
            ->leftJoin('tbl_spm as s', 's.id', '=', 'l.spm_id')
            ->leftJoin('tbl_unit as u', 'u.id', '=', 'l.unit_id')
            ->where('l.id', $id)
            ->select('l.*', 's.unit_id as spm_unit_id', 'u.nama_unit')
            ->first();
        if (!$data) {
            return response()->json(['error' => 'Data tidak ditemukan'], 404);
        }

        $user = auth()->user();
        $isAdminMutu = $user && $user->hasPermission('cap_indikator_semua_unit');
        $spmUnitIds = Spm::unitIdsForSpm((int) $data->spm_id, (int) ($data->spm_unit_id ?? $data->unit_id));

        // User unit boleh membaca detail unit mitra pada SPM multi-unit yang sama (read-only)
        $canView = $isAdminMutu || ($user && !empty(array_intersect($user->unitIds(), $spmUnitIds)));
        if (!$canView) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses untuk melihat detail laporan SPM unit lain.',
                'error_code' => 'ERR-ACC-403',
            ], 403);
        }

        $ownerUnitId = (int) ($data->unit_id ?: ($data->spm_unit_id ?? 0));
        $tglLaporan = Carbon::parse($data->tanggal_laporan);
        $isLocked = PeriodeLockService::isMonthClosed((int) $tglLaporan->year, (int) $tglLaporan->month, $user);
        $canEdit = !$isLocked && ($isAdminMutu || ($ownerUnitId > 0 && $user->hasUnit($ownerUnitId)));

        return response()->json([
            'id' => $data->id,
            'spm_id' => (int) $data->spm_id,
            'unit_id' => $ownerUnitId,
            'nama_unit' => $data->nama_unit ?? '-',
            'tanggal_pengisian' => $data->updated_at,
            'tanggal_laporan' => $data->tanggal_laporan,
            'numerator' => (float) $data->numerator,
            'denominator' => (float) $data->denominator,
            'nilai' => $data->nilai,
            'pencapaian' => $data->pencapaian,
            'file_laporan' => $data->file_laporan,
            'read_only' => !$canEdit,
            'can_edit' => $canEdit,
        ]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'numerator' => 'required|numeric',
            'denominator' => 'required|numeric',
        ]);

        $laporan = SpmLaporanAnalis::findOrFail($id);
        $user = auth()->user();
        if (!$user->hasPermission('cap_indikator_semua_unit') && !$user->hasUnit((int) $laporan->unit_id)) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah laporan SPM unit ini.');
        }

        $tanggalLaporan = Carbon::parse($laporan->tanggal_laporan);
        PeriodeLockService::abortIfLocked((int) $tanggalLaporan->year, (int) $tanggalLaporan->month, $user);

        $spm = DB::table('tbl_spm')->where('id', $laporan->spm_id)->first();
        if (!$spm) {
            abort(404, 'Master SPM tidak ditemukan.');
        }

        $spmUnitIds = Spm::unitIdsForSpm((int) $spm->id, (int) $spm->unit_id);
        if (!in_array((int) $laporan->unit_id, $spmUnitIds, true)) {
            abort(422, 'Unit laporan bukan anggota dari SPM ini.');
        }

        $nilai = ($request->denominator > 0) ? ($request->numerator / $request->denominator) * 100 : null;

        $pencapaian = 'N/A';
        if ($nilai !== null) {
            $pencapaian = Spm::isNilaiTercapai($nilai, $spm) ? 'tercapai' : 'tidak-tercapai';
        }

        if ($request->hasFile('file_laporan')) {
            if ($laporan->file_laporan) {
                Storage::disk('public')->delete($laporan->file_laporan);
            }
            $file = $request->file('file_laporan');
            $filename = time() . '_' . $file->getClientOriginalName();
            $laporan->file_laporan = $file->storeAs('laporan_spm', $filename, 'public');
        }

        $laporan->numerator = $request->numerator;
        $laporan->denominator = $request->denominator;
        $laporan->nilai = $nilai !== null ? round($nilai, 2) : null;
        $laporan->pencapaian = $pencapaian;
        $laporan->save();

        return redirect()->back()->with('success', 'Data SPM berhasil diupdate');
    }
}
