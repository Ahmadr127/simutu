<?php

namespace App\Http\Controllers\Spm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use App\Models\SpmLaporanAnalis;
use App\Services\PeriodeLockService;
use Carbon\Carbon;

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
        if ($prevPath !== $currPath && !$request->ajax() && !$request->hasAny(['bulan', 'tahun', 'unit_id', 'spm_id', 'kategori_spm', 'page'])) {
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
        $canSelectUnit = $isAdminMutu || $user->hasMultipleUnits();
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

        $selectedSpmId = $request->spm_id ?? ($filters['spm_id'] ?? null);
        if ($request->has('spm_id')) {
            $selectedSpmId = $request->spm_id;
        }

        // Update session with new structured data
        $filters = [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'unit_id' => $unitIdFilter,
            'spm_id' => $selectedSpmId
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
            $spmsQuery->where('tbl_spm.unit_id', $unitIdFilter);
        } elseif (!$isAdminMutu) {
            $spmsQuery->whereIn('tbl_spm.unit_id', $user->unitIds());
        }
        $spms = $spmsQuery->get();

        $rekapBulanan = $this->getRekapBulanan($user, $bulan, $tahun)->keyBy(function($item) {
            return $item->spm_id . '-' . $item->unit_id;
        });

        $kategoriSpmList = collect([]);

        $selectedSpmId = $filters['spm_id'];
        $selectedUnitId = $filters['unit_id'];

        if ($spms->isNotEmpty()) {
            // Keep current if still available, otherwise use first
            if (!$selectedSpmId || !$spms->contains('id', $selectedSpmId)) {
                $selectedSpmId = $spms->first()->id;
                $filters['spm_id'] = $selectedSpmId;
                session(['simmutu_filters' => $filters]);
            }
        }

        $selectedSpm = $spms->firstWhere('id', $selectedSpmId);

        if (!$selectedSpm && $spms->isEmpty()) {
            $selectedSpmId = -1;
            $selectedSpm = (object)[
                'nama_spm' => 'Belum ada SPM',
                'nama_unit' => '-'
            ];
        }

        $startOfMonth = Carbon::create($tahun, $bulan, 1);
        $kalenderData = [
            'daysInMonth' => $startOfMonth->daysInMonth,
            'skip' => $startOfMonth->dayOfWeekIso - 1,
            'dataPengisian' => collect(),
            'bulanNama' => $startOfMonth->translatedFormat('F'),
        ];

        $calendarUnitId = $selectedSpm && isset($selectedSpm->id) && $selectedSpm->id != -1 
            ? ($selectedSpm->unit_id ?? $user->unit_id) 
            : $selectedUnitId;

        if ($selectedSpmId && $selectedSpmId != -1) {
            $kalenderData['dataPengisian'] = DB::table('tbl_spm_laporan_dan_analis')
                ->where('spm_id', $selectedSpmId)
                ->where('unit_id', $calendarUnitId)
                ->whereYear('tanggal_laporan', $tahun)
                ->whereMonth('tanggal_laporan', $bulan)
                ->get()
                ->keyBy(fn($item) => Carbon::parse($item->tanggal_laporan)->format('Y-m-d'));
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

        $viewData = [
            'spms' => $spms,
            'rekapBulanan' => $rekapBulanan,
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
            'selectedSpmId' => (int)$selectedSpmId,
            'selectedUnitId' => (int)$selectedUnitId,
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

    private function getRekapBulanan($user, $bulan, $tahun)
    {
        $start = Carbon::create($tahun, $bulan, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $query = DB::table('tbl_spm_laporan_dan_analis as l')
            ->join('tbl_spm as i', 'i.id', '=', 'l.spm_id')
            ->whereBetween('l.tanggal_laporan', [$start, $end])
            ->where('i.status_spm', 'aktif');

        if (!$user->hasPermission('cap_indikator_semua_unit')) {
            $query->whereIn('l.unit_id', $user->unitIds());
        }

        $results = $query
            ->select(
                'l.spm_id',
                'l.unit_id',
                DB::raw('ROUND(SUM(l.numerator) * 100.0 / NULLIF(SUM(l.denominator), 0), 2) as nilai_rekap'),
                DB::raw('SUM(l.denominator) as denominator')
            )
            ->groupBy('l.spm_id', 'l.unit_id')
            ->get();

        $defaultStart = $start;

        return $results->map(function ($r) use ($defaultStart) {
                $r->denominator = (int) $r->denominator;
                $r->validation_month_name = $defaultStart->translatedFormat('F Y');
                $r->validation_month = $defaultStart->month;
                $r->validation_year = $defaultStart->year;
                return $r;
            })
            ->keyBy(fn($r) => $r->spm_id . '-' . $r->unit_id);
    }

    public function store(Request $request)
    {
        $spm = DB::table('tbl_spm')->where('id', $request->spm_id)->first();
        if (!$spm) return back()->with('error', 'SPM tidak ditemukan');

        $unitId = $request->unit_id ?: ($spm->unit_id ?? auth()->user()->unit_id);
        if (!auth()->user()->hasPermission('cap_indikator_semua_unit') && !auth()->user()->hasUnit((int) $unitId)) {
            return back()->with('error', 'Anda tidak memiliki akses untuk menginput laporan SPM unit ini.');
        }
        $request->merge(['unit_id' => $unitId]);

        $request->validate([
            'spm_id' => 'required',
            'unit_id' => 'nullable|exists:tbl_unit,id',
            'tanggal_laporan' => 'required|date',
            'numerator' => 'required|numeric',
            'denominator' => 'required|numeric',
        ]);

        $tanggal = Carbon::parse($request->tanggal_laporan);
        PeriodeLockService::abortIfLocked((int) $tanggal->year, (int) $tanggal->month, auth()->user());
        
        $spm = DB::table('tbl_spm')->where('id', $request->spm_id)->first();
        if (!$spm) return back()->with('error', 'SPM tidak ditemukan');

        $nilai = ($request->denominator > 0) ? ($request->numerator / $request->denominator) * 100 : null;
        
        $pencapaian = 'N/A';
        if ($nilai !== null) {
            $pencapaian = 'tidak-tercapai';
            if ($spm->arah_target == 'lebih_besar' && $nilai >= $spm->target_spm) $pencapaian = 'tercapai';
            elseif ($spm->arah_target == 'lebih_kecil' && $nilai <= $spm->target_spm) $pencapaian = 'tercapai';
            elseif ($spm->arah_target == 'range' && $nilai >= $spm->target_min && $nilai <= $spm->target_max) $pencapaian = 'tercapai';
        }

        $laporanPath = null;
        if ($request->hasFile('file_laporan')) {
            $file = $request->file('file_laporan');
            $filename = time() . '_' . $file->getClientOriginalName();
            $laporanPath = $file->storeAs('laporan_spm', $filename, 'public');
        }

        SpmLaporanAnalis::updateOrCreate(
            [
                'spm_id' => $request->spm_id,
                'unit_id' => $unitId,
                'tanggal_laporan' => $tanggal->format('Y-m-d')
            ],
            [
                'numerator' => $request->numerator,
                'denominator' => $request->denominator,
                'nilai' => $nilai !== null ? round($nilai, 2) : null,
                'pencapaian' => $pencapaian,
                'file_laporan' => $laporanPath,
                'target_saat_input' => $spm->target_spm,
                'target_min_saat_input' => $spm->target_min,
                'target_max_saat_input' => $spm->target_max,
                'arah_target_saat_input' => $spm->arah_target,
            ]
        );

        return redirect()->back()->with('success', 'Data SPM berhasil disimpan');
    }

    public function detail($id)
    {
        $data = DB::table('tbl_spm_laporan_dan_analis as l')
            ->leftJoin('tbl_spm as s', 's.id', '=', 'l.spm_id')
            ->where('l.id', $id)
            ->select('l.*', 's.unit_id as spm_unit_id')
            ->first();
        if (!$data) {
            return response()->json(['error' => 'Data tidak ditemukan'], 404);
        }

        $user = auth()->user();
        $ownerUnitId = (int) ($data->unit_id ?: ($data->spm_unit_id ?? 0));
        if (!$user || (!$user->hasPermission('cap_indikator_semua_unit') && ($ownerUnitId <= 0 || !$user->hasUnit($ownerUnitId)))) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses untuk melihat detail laporan SPM unit lain.',
                'error_code' => 'ERR-ACC-403',
            ], 403);
        }
        return response()->json([
            'id' => $data->id,
            'tanggal_pengisian' => $data->updated_at,
            'tanggal_laporan' => $data->tanggal_laporan,
            'numerator' => (float)$data->numerator,
            'denominator' => (float)$data->denominator,
            'nilai' => $data->nilai,
            'pencapaian' => $data->pencapaian,
            'file_laporan' => $data->file_laporan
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

        $nilai = ($request->denominator > 0) ? ($request->numerator / $request->denominator) * 100 : null;
        
        $pencapaian = 'N/A';
        if ($nilai !== null) {
            $pencapaian = 'tidak-tercapai';
            if ($spm->arah_target == 'lebih_besar' && $nilai >= $spm->target_spm) $pencapaian = 'tercapai';
            elseif ($spm->arah_target == 'lebih_kecil' && $nilai <= $spm->target_spm) $pencapaian = 'tercapai';
            elseif ($spm->arah_target == 'range' && $nilai >= $spm->target_min && $nilai <= $spm->target_max) $pencapaian = 'tercapai';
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
