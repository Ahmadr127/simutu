<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class IndikatorMutuService
{
    /**
     * Ambil periode aktif dengan caching
     */
    public function getPeriodeAktif()
    {
        return Cache::remember('periode_aktif', 60, function () {
            return DB::table('tbl_periode')
                ->where('status', 'aktif')
                ->first();
        });
    }

    /**
     * Ambil daftar indikator berdasarkan user, kategori, opsional filter unit, dan opsional tahun arsip.
     */
    public function getIndikator($user, $kategori = null, ?int $filterUnitId = null, ?int $tahun = null)
    {
        $isAdmin = method_exists($user, 'isKomiteMutu')
            ? ($user->isKomiteMutu() || (method_exists($user, 'isTimMutuOrAdmin') && $user->isTimMutuOrAdmin()))
            : in_array($user->unit_id, [1, 2]);
        $userUnitIds = method_exists($user, 'unitIds')
            ? $user->unitIds()
            : ($user->unit_id ? [(int) $user->unit_id] : []);

        $targetPeriode = null;
        if ($tahun !== null) {
            $targetPeriode = DB::table('tbl_periode')
                ->where('tahun', $tahun)
                ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
                ->orderByDesc('id')
                ->first();
        }

        $query = DB::table('tbl_indikator as i')
            ->join('tbl_kamus_indikator as k', 'k.id', '=', 'i.kamus_indikator_id')
            ->leftJoin('tbl_periode_pengumpulan_data as f', 'f.id', '=', 'k.periode_pengumpulan_data_id')
            ->leftJoin('tbl_unit as u', 'u.id', '=', 'i.unit_id')
            ->join('tbl_indikator_periode as ip', 'ip.indikator_id', '=', 'i.id')
            ->join('tbl_periode as p', 'p.id', '=', 'ip.periode_id')
            ->where('ip.status', 'aktif');

        if ($targetPeriode) {
            $query->where('p.id', $targetPeriode->id);
            if (strtolower((string) $targetPeriode->status) === 'aktif') {
                $query->where('i.status_indikator', 'aktif');
            }
        } else {
            $query->where('p.status', 'aktif')
                ->where('i.status_indikator', 'aktif');
        }

        return $query
            ->select(
                'i.id',
                'i.nama_indikator',
                'i.nama_spk_mou',
                'i.unit_id',
                'i.target_indikator',
                'p.tanggal_mulai',
                'p.tanggal_selesai',
                'f.nama_periode_pengumpulan_data',
                'u.nama_unit',
                'k.kategori_indikator',
                'i.target_min',
                'i.target_max',
                'i.arah_target',
                'ip.created_at as entry_date'
            )
            ->when($kategori, function ($q) use ($kategori) {
                $q->whereRaw(
                    "LOWER(k.kategori_indikator) LIKE ?",
                    ['%' . strtolower($kategori) . '%']
                );
            })
            ->when($filterUnitId !== null, function ($q) use ($isAdmin, $userUnitIds, $filterUnitId) {
                if ($isAdmin || in_array($filterUnitId, $userUnitIds, true)) {
                    $q->where('i.unit_id', $filterUnitId);
                } else {
                    $q->whereIn('i.unit_id', !empty($userUnitIds) ? $userUnitIds : [0]);
                }
            }, function ($q) use ($isAdmin, $userUnitIds) {
                if (!$isAdmin) {
                    $q->whereIn('i.unit_id', !empty($userUnitIds) ? $userUnitIds : [0]);
                }
            })
            ->orderByRaw("CASE WHEN i.unit_id = ? THEN 0 ELSE 1 END", [$user->unit_id ?? 0])
            ->orderByRaw("
                CASE
                    WHEN k.kategori_indikator ILIKE '%Nasional%' THEN 1
                    WHEN k.kategori_indikator ILIKE '%Prioritas RS%' THEN 2
                    WHEN k.kategori_indikator ILIKE '%Prioritas Unit%' THEN 3
                    WHEN k.kategori_indikator ILIKE '%Mutu Kontrak Klinis%' THEN 4
                    WHEN k.kategori_indikator ILIKE '%Mutu Kontrak Manajemen%' THEN 5
                    WHEN k.kategori_indikator ILIKE '%Mutu Unit%' THEN 6
                    ELSE 7
                END
            ")
            ->orderBy('i.id')
            ->get();
    }

    /**
     * Hitung pencapaian (tercapai/tidak)
     */
    public function hitungPencapaian($nilai, $arah, $target, $min, $max)
    {
        if ($nilai === null) return false;

        switch ($arah) {
            case 'lebih_besar':
                return $nilai >= $target;
            case 'lebih_kecil':
                return $nilai <= $target;
            case 'range':
                return $nilai >= $min && $nilai <= $max;
            default:
                return false;
        }
    }

    /**
     * Hitung status validasi (Valid/Tidak Valid)
     */
    public function hitungStatusValidasi($rataAnalis, $rataValidator)
    {
        if ($rataValidator === null || $rataAnalis === null) {
            return null;
        }

        $toleransi = abs($rataValidator) * 0.10;
        $selisih = abs($rataValidator - $rataAnalis);

        return ($selisih <= $toleransi) ? 'valid' : 'tidak-valid';
    }

    /**
     * Ambil bulan validasi untuk suatu indikator
     */
    public function getBulanValidasi($indikatorId, $unitId, $periodeAktif)
    {
        if (!$periodeAktif) return now()->startOfMonth();

        $periodeStart = Carbon::parse($periodeAktif->tanggal_mulai)->startOfMonth();
        $periodeEnd = Carbon::parse($periodeAktif->tanggal_selesai)->endOfMonth();

        $firstReportDate = DB::table('tbl_laporan_dan_analis')
            ->where('indikator_id', $indikatorId)
            ->where('unit_id', $unitId)
            ->whereBetween('tanggal_laporan', [$periodeStart, $periodeEnd])
            ->orderBy('tanggal_laporan', 'asc')
            ->value('tanggal_laporan');

        if ($firstReportDate) {
            return Carbon::parse($firstReportDate)->startOfMonth();
        }

        $now = now()->startOfMonth();
        return $now->max($periodeStart)->min($periodeEnd);
    }
}
