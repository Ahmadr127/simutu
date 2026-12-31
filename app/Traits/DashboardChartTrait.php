<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

trait DashboardChartTrait
{
    /**
     * Ambil tahun dari periode aktif. Jika tidak ada, fallback ke tahun ini.
     */
    private function getTahunPeriodeAktif(): int
    {
        $periode = DB::table('tbl_periode')->where('status', 'aktif')->first();
        return $periode
            ? (int) Carbon::parse($periode->tanggal_mulai)->year
            : (int) date('Y');
    }

    /**
     * Cari ID periode yang sesuai dengan tahun terpilih (fallback ke periode aktif bila tahun belum ada di tbl_periode).
     */
    protected function resolvePeriodeIdForTahun(?int $tahun = null): ?int
    {
        if ($tahun) {
            $id = DB::table('tbl_periode')
                ->where('tahun', $tahun)
                ->orderByDesc('id')
                ->value('id');
            if ($id) {
                return (int) $id;
            }
        }

        $activeId = DB::table('tbl_periode')
            ->where('status', 'aktif')
            ->value('id');

        return $activeId ? (int) $activeId : null;
    }

    /**
     * Base query untuk mengambil indikator aktif pada tahun/periode tertentu
     * agar histori tahun sebelumnya (misal 2026) tetap utuh meski periode 2027 aktif.
     */
    private function baseIndikatorQuery(string $kategoriLike, ?int $tahun = null): \Illuminate\Database\Query\Builder
    {
        $periodeId = $this->resolvePeriodeIdForTahun($tahun);

        $query = DB::table('tbl_indikator as i')
            ->join('tbl_kamus_indikator as ki', 'ki.id', '=', 'i.kamus_indikator_id')
            ->join('tbl_indikator_periode as ip', 'ip.indikator_id', '=', 'i.id')
            ->where('ip.status', 'aktif')
            ->where('ki.kategori_indikator', 'LIKE', $kategoriLike);

        if ($periodeId) {
            $query->where('ip.periode_id', $periodeId);
        } else {
            $query->where('i.status_indikator', 'aktif');
        }

        return $query;
    }

    /**
     * Ambil semua laporan setahun untuk sekumpulan indikator (batch).
     */
    protected function applyUnitFilter($query, string $column, $unitId): void
    {
        if (is_array($unitId)) {
            $ids = array_values(array_filter(array_map('intval', $unitId)));
            if (!empty($ids)) {
                $query->whereIn($column, $ids);
            }
        } elseif ($unitId) {
            $query->where($column, $unitId);
        }
    }

    private function getLaporanBatch(array $indIds, int $tahun, $unitId = null): \Illuminate\Support\Collection
    {
        $query = DB::table('tbl_laporan_dan_analis as l')
            ->whereIn('l.indikator_id', $indIds)
            ->whereBetween('l.tanggal_laporan', ["$tahun-01-01", "$tahun-12-31"]);

        $this->applyUnitFilter($query, 'l.unit_id', $unitId);

        return $query->selectRaw('
                l.indikator_id,
                l.unit_id,
                EXTRACT(MONTH FROM l.tanggal_laporan) AS bulan,
                COUNT(l.id) AS jml_row,
                SUM(l.numerator) AS total_numerator,
                SUM(l.denominator) AS total_denominator
            ')
            ->groupBy('l.indikator_id', 'l.unit_id', DB::raw('EXTRACT(MONTH FROM l.tanggal_laporan)'))
            ->get()
            ->groupBy('indikator_id');
    }

    /**
     * Hitung array capaian 12 bulan sesuai tipe_pengukuran (absolut vs persentase).
     * Untuk absolut: mengembalikan 0 bila ada laporan bernilai 0, dan null hanya bila belum ada laporan bulan tersebut.
     */
    private function buildMonthlyHasilArray(object $ind, \Illuminate\Support\Collection $rows): array
    {
        $isAbsolut = \App\Models\tbl_indikator::isAbsolutRow($ind);
        $hasil = array_fill(0, 12, null);
        $monthlyNum = array_fill(0, 12, 0.0);
        $monthlyDen = array_fill(0, 12, 0.0);
        $hasData = array_fill(0, 12, false);

        foreach ($rows as $row) {
            $b = (int) $row->bulan - 1;
            if ($b < 0 || $b > 11) {
                continue;
            }
            $monthlyNum[$b] += (float) $row->total_numerator;
            $monthlyDen[$b] += (float) $row->total_denominator;
            $hasData[$b] = true;
        }

        foreach (range(0, 11) as $b) {
            if (!$hasData[$b]) {
                continue;
            }

            if ($isAbsolut) {
                $hasil[$b] = round($monthlyNum[$b], 2);
            } elseif ($monthlyNum[$b] == 0.0 && $monthlyDen[$b] == 0.0) {
                $hasil[$b] = null;
            } else {
                $hasil[$b] = $monthlyDen[$b] > 0
                    ? round(($monthlyNum[$b] / $monthlyDen[$b]) * 100, 2)
                    : 0;
            }
        }

        return $hasil;
    }

    public function allImnChartData(int $tahun, $unitId = null): \Illuminate\Http\JsonResponse
    {
        $query = $this->baseIndikatorQuery('%Nasional%', $tahun)
            ->leftJoin('tbl_unit as u', 'u.id', '=', 'i.unit_id');

        $this->applyUnitFilter($query, 'i.unit_id', $unitId);

        $indikators = $query->select(
                'i.id',
                'i.nama_indikator',
                'i.target_indikator',
                'i.target_min',
                'i.target_max',
                'i.arah_target',
                'i.tipe_pengukuran',
                'u.nama_unit'
            )
            ->orderBy('i.id')
            ->get();

        if ($indikators->isEmpty()) {
            return response()->json(['type' => 'imn', 'indikators' => [], 'tahun' => $tahun]);
        }

        $indIds  = $indikators->pluck('id')->toArray();
        $laporan = $this->getLaporanBatch($indIds, $tahun, $unitId);

        $result = $indikators->map(function ($ind) use ($laporan) {
            $target = array_fill(0, 12, (float) $ind->target_indikator);
            $hasil  = $this->buildMonthlyHasilArray($ind, $laporan->get($ind->id, collect()));
            $isAbsolut = \App\Models\tbl_indikator::isAbsolutRow($ind);

            return [
                'id'              => $ind->id,
                'nama'            => $ind->nama_indikator,
                'unit'            => $ind->nama_unit ?? 'Semua Unit',
                'target'          => $target,
                'hasil'           => $hasil,
                'target_value'    => (float) $ind->target_indikator,
                'arah_target'     => $ind->arah_target,
                'tipe_pengukuran' => $ind->tipe_pengukuran ?? 'persentase',
                'is_absolut'      => $isAbsolut,
                'target_label'    => \App\Models\tbl_indikator::formatTargetRow($ind),
            ];
        })->values();

        return response()->json(['type' => 'imn', 'indikators' => $result, 'tahun' => $tahun]);
    }

    public function allImprsChartData(int $tahun, $unitId = null): \Illuminate\Http\JsonResponse
    {
        $query = $this->baseIndikatorQuery('%Prioritas RS%', $tahun)
            ->leftJoin('tbl_kategori_imprs as k', 'k.id', '=', 'ki.kategori_id')
            ->leftJoin('tbl_unit as u', 'u.id', '=', 'i.unit_id');

        $this->applyUnitFilter($query, 'i.unit_id', $unitId);

        $indikators = $query->select(
                'i.id',
                'i.nama_indikator',
                'i.target_indikator',
                'i.target_min',
                'i.target_max',
                'i.arah_target',
                'i.tipe_pengukuran',
                'k.nama_kategori_imprs',
                'u.nama_unit'
            )
            ->orderBy('k.nama_kategori_imprs')
            ->orderBy('i.id')
            ->get();

        if ($indikators->isEmpty()) {
            return response()->json(['type' => 'imprs', 'indikators' => [], 'tahun' => $tahun]);
        }

        $indIds  = $indikators->pluck('id')->toArray();
        $laporan = $this->getLaporanBatch($indIds, $tahun, $unitId);

        $result = $indikators->map(function ($ind) use ($laporan) {
            $target = array_fill(0, 12, (float) $ind->target_indikator);
            $hasil  = $this->buildMonthlyHasilArray($ind, $laporan->get($ind->id, collect()));
            $isAbsolut = \App\Models\tbl_indikator::isAbsolutRow($ind);

            return [
                'id'              => $ind->id,
                'nama'            => $ind->nama_indikator,
                'unit'            => $ind->nama_unit ?? 'Semua Unit',
                'kategori'        => $ind->nama_kategori_imprs ?? 'Tanpa Kategori',
                'target'          => $target,
                'hasil'           => $hasil,
                'target_value'    => (float) $ind->target_indikator,
                'arah_target'     => $ind->arah_target,
                'tipe_pengukuran' => $ind->tipe_pengukuran ?? 'persentase',
                'is_absolut'      => $isAbsolut,
                'target_label'    => \App\Models\tbl_indikator::formatTargetRow($ind),
            ];
        })->values();

        return response()->json(['type' => 'imprs', 'indikators' => $result, 'tahun' => $tahun]);
    }

    public function allUnitChartData(int $tahun, $unitId = null): \Illuminate\Http\JsonResponse
    {
        $query = $this->baseIndikatorQuery('%Prioritas Unit%', $tahun)
            ->join('tbl_unit as u', 'u.id', '=', 'i.unit_id');

        $this->applyUnitFilter($query, 'i.unit_id', $unitId);

        $indikators = $query->select(
                'i.id',
                'i.nama_indikator',
                'i.target_indikator',
                'i.target_min',
                'i.target_max',
                'i.arah_target',
                'i.tipe_pengukuran',
                'i.unit_id',
                'u.nama_unit'
            )
            ->orderBy('u.nama_unit')
            ->orderBy('i.id')
            ->get();

        if ($indikators->isEmpty()) {
            return response()->json(['type' => 'unit', 'indikators' => [], 'tahun' => $tahun]);
        }

        $indIds  = $indikators->pluck('id')->toArray();
        $laporan = $this->getLaporanBatch($indIds, $tahun, $unitId);

        $result = $indikators->map(function ($ind) use ($laporan) {
            $target = array_fill(0, 12, (float) $ind->target_indikator);
            $rows = $laporan->get($ind->id, collect())->where('unit_id', $ind->unit_id);
            $hasil = $this->buildMonthlyHasilArray($ind, $rows);
            $isAbsolut = \App\Models\tbl_indikator::isAbsolutRow($ind);

            return [
                'id'              => $ind->id,
                'nama'            => $ind->nama_indikator,
                'unit'            => $ind->nama_unit,
                'target'          => $target,
                'hasil'           => $hasil,
                'target_value'    => (float) $ind->target_indikator,
                'arah_target'     => $ind->arah_target,
                'tipe_pengukuran' => $ind->tipe_pengukuran ?? 'persentase',
                'is_absolut'      => $isAbsolut,
                'target_label'    => \App\Models\tbl_indikator::formatTargetRow($ind),
            ];
        })->values();

        return response()->json(['type' => 'unit', 'indikators' => $result, 'tahun' => $tahun]);
    }

    public function allSpmChartData(int $tahun, $unitId = null): \Illuminate\Http\JsonResponse
    {
        $periodeId = $this->resolvePeriodeIdForTahun($tahun);

        $unitAggSub = DB::table('tbl_spm_unit as su')
            ->join('tbl_unit as u', 'u.id', '=', 'su.unit_id')
            ->selectRaw("su.spm_id, STRING_AGG(u.nama_unit, ', ' ORDER BY su.urutan, u.nama_unit) AS nama_units, COUNT(*) AS unit_count")
            ->groupBy('su.spm_id');

        $query = DB::table('tbl_spm as s')
            ->leftJoin('tbl_unit as u_prim', 'u_prim.id', '=', 's.unit_id')
            ->leftJoinSub($unitAggSub, 'su_agg', function ($join) {
                $join->on('su_agg.spm_id', '=', 's.id');
            });

        if ($periodeId) {
            $query->join('tbl_spm_periode as sp', 'sp.spm_id', '=', 's.id')
                ->where('sp.periode_id', $periodeId)
                ->where('sp.status', 'aktif');
        } else {
            $query->where('s.status_spm', 'aktif');
        }

        // Filter unit via EXISTS di tbl_spm_unit agar kartu grafik SPM tidak pernah terduplikasi
        $filterUnitIds = is_array($unitId)
            ? array_values(array_filter(array_map('intval', $unitId)))
            : ($unitId ? [(int) $unitId] : []);

        if (!empty($filterUnitIds)) {
            $query->whereExists(function ($sub) use ($filterUnitIds) {
                $sub->select(DB::raw(1))
                    ->from('tbl_spm_unit as su_f')
                    ->whereColumn('su_f.spm_id', 's.id')
                    ->whereIn('su_f.unit_id', $filterUnitIds);
            });
        }

        $spms = $query->select(
                's.id',
                's.nama_spm',
                's.target_spm',
                's.target_min',
                's.target_max',
                's.arah_target',
                's.unit_id',
                DB::raw("COALESCE(su_agg.nama_units, u_prim.nama_unit, '-') AS nama_unit"),
                DB::raw('COALESCE(su_agg.unit_count, 1) AS unit_count')
            )
            ->orderByRaw("COALESCE(su_agg.nama_units, u_prim.nama_unit, '') ASC")
            ->orderBy('s.urutan')
            ->orderBy('s.id')
            ->get();

        if ($spms->isEmpty()) {
            return response()->json(['type' => 'spm', 'indikators' => [], 'tahun' => $tahun]);
        }

        $spmIds = $spms->pluck('id')->toArray();

        // Ambil laporan SPM batch (Weighted Pooled Ratio lintas seluruh unit anggota SPM)
        $laporan = DB::table('tbl_spm_laporan_dan_analis as l')
            ->whereIn('l.spm_id', $spmIds)
            ->whereBetween('l.tanggal_laporan', ["$tahun-01-01", "$tahun-12-31"])
            ->selectRaw('
                l.spm_id,
                EXTRACT(MONTH FROM l.tanggal_laporan)::int AS bulan,
                SUM(l.numerator) AS total_numerator,
                SUM(l.denominator) AS total_denominator
            ')
            ->groupBy('l.spm_id', DB::raw('EXTRACT(MONTH FROM l.tanggal_laporan)::int'))
            ->get()
            ->groupBy('spm_id');

        $result = $spms->map(function ($spm) use ($laporan) {
            $target = array_fill(0, 12, (float) $spm->target_spm);
            $hasil  = array_fill(0, 12, null);

            foreach ($laporan->get($spm->id, collect()) as $row) {
                $b = (int) $row->bulan - 1;
                if ($row->total_numerator == 0 && $row->total_denominator == 0) {
                    $hasil[$b] = null;
                } else {
                    $hasil[$b] = $row->total_denominator > 0
                        ? round(($row->total_numerator / $row->total_denominator) * 100, 2)
                        : 0;
                }
            }

            return [
                'id'            => $spm->id,
                'nama'          => $spm->nama_spm,
                'unit'          => $spm->nama_unit,
                'is_multi_unit' => ((int) ($spm->unit_count ?? 1)) > 1,
                'target'        => $target,
                'hasil'         => $hasil,
                'target_value'  => (float) $spm->target_spm,
                'arah_target'   => $spm->arah_target,
                'target_label'  => \App\Models\Spm::formatTargetRow($spm),
            ];
        })->values();

        return response()->json(['type' => 'spm', 'indikators' => $result, 'tahun' => $tahun]);
    }

    public function allKontrakKlinisChartData(int $tahun, $unitId = null): \Illuminate\Http\JsonResponse
    {
        return $this->buildUnitCategoryChartData('%Mutu Kontrak Klinis%', 'kontrak_klinis', $tahun, $unitId);
    }

    public function allKontrakManajemenChartData(int $tahun, $unitId = null): \Illuminate\Http\JsonResponse
    {
        return $this->buildUnitCategoryChartData('%Mutu Kontrak Manajemen%', 'kontrak_manajemen', $tahun, $unitId);
    }

    private function buildUnitCategoryChartData(string $kategoriLike, string $type, int $tahun, $unitId = null): \Illuminate\Http\JsonResponse
    {
        $query = $this->baseIndikatorQuery($kategoriLike, $tahun)
            ->join('tbl_unit as u', 'u.id', '=', 'i.unit_id');

        $this->applyUnitFilter($query, 'i.unit_id', $unitId);

        $indikators = $query->select(
                'i.id',
                'i.nama_indikator',
                'i.target_indikator',
                'i.target_min',
                'i.target_max',
                'i.arah_target',
                'i.tipe_pengukuran',
                'i.unit_id',
                'u.nama_unit'
            )
            ->orderBy('u.nama_unit')
            ->orderBy('i.id')
            ->get();

        if ($indikators->isEmpty()) {
            return response()->json(['type' => $type, 'indikators' => [], 'tahun' => $tahun]);
        }

        $indIds  = $indikators->pluck('id')->toArray();
        $laporan = $this->getLaporanBatch($indIds, $tahun, $unitId);

        $result = $indikators->map(function ($ind) use ($laporan) {
            $target = array_fill(0, 12, (float) $ind->target_indikator);
            $rows = $laporan->get($ind->id, collect())->where('unit_id', $ind->unit_id);
            $hasil = $this->buildMonthlyHasilArray($ind, $rows);
            $isAbsolut = \App\Models\tbl_indikator::isAbsolutRow($ind);

            return [
                'id'              => $ind->id,
                'nama'            => $ind->nama_indikator,
                'unit'            => $ind->nama_unit,
                'target'          => $target,
                'hasil'           => $hasil,
                'target_value'    => (float) $ind->target_indikator,
                'arah_target'     => $ind->arah_target,
                'tipe_pengukuran' => $ind->tipe_pengukuran ?? 'persentase',
                'is_absolut'      => $isAbsolut,
                'target_label'    => \App\Models\tbl_indikator::formatTargetRow($ind),
            ];
        })->values();

        return response()->json(['type' => $type, 'indikators' => $result, 'tahun' => $tahun]);
    }

    public function allMutuUnitChartData(int $tahun, $unitId = null): \Illuminate\Http\JsonResponse
    {
        $query = $this->baseIndikatorQuery('%Mutu Unit%', $tahun)
            ->join('tbl_unit as u', 'u.id', '=', 'i.unit_id');

        $this->applyUnitFilter($query, 'i.unit_id', $unitId);

        $indikators = $query->select(
                'i.id',
                'i.nama_indikator',
                'i.target_indikator',
                'i.target_min',
                'i.target_max',
                'i.arah_target',
                'i.tipe_pengukuran',
                'i.unit_id',
                'u.nama_unit'
            )
            ->orderBy('u.nama_unit')
            ->orderBy('i.id')
            ->get();

        if ($indikators->isEmpty()) {
            return response()->json(['type' => 'mutu_unit', 'indikators' => [], 'tahun' => $tahun]);
        }

        $indIds  = $indikators->pluck('id')->toArray();
        $laporan = $this->getLaporanBatch($indIds, $tahun, $unitId);

        $result = $indikators->map(function ($ind) use ($laporan) {
            $target = array_fill(0, 12, (float) $ind->target_indikator);
            $rows = $laporan->get($ind->id, collect())->where('unit_id', $ind->unit_id);
            $hasil = $this->buildMonthlyHasilArray($ind, $rows);
            $isAbsolut = \App\Models\tbl_indikator::isAbsolutRow($ind);

            return [
                'id'              => $ind->id,
                'nama'            => $ind->nama_indikator,
                'unit'            => $ind->nama_unit,
                'target'          => $target,
                'hasil'           => $hasil,
                'target_value'    => (float) $ind->target_indikator,
                'arah_target'     => $ind->arah_target,
                'tipe_pengukuran' => $ind->tipe_pengukuran ?? 'persentase',
                'is_absolut'      => $isAbsolut,
                'target_label'    => \App\Models\tbl_indikator::formatTargetRow($ind),
            ];
        })->values();

        return response()->json(['type' => 'mutu_unit', 'indikators' => $result, 'tahun' => $tahun]);
    }
}
