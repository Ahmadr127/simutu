<?php

namespace App\Services;

use App\Models\Ikp\IkpGradeRisiko;
use App\Models\Ikp\IkpMatriksRisiko;
use App\Models\Ikp\IkpOpsi;
use App\Models\ManajemenRisiko\MasterJenisRisiko;
use App\Models\ManajemenRisiko\PelaporanEksternalMaster;
use App\Models\ManajemenRisiko\RiskProposal;
use App\Models\ManajemenRisiko\SpiReport;
use App\Models\tbl_role;
use App\Models\tbl_unit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Cache terpusat 2-lapis (in-memory per-request + Cache::remember 60 menit)
 * untuk data referensi statis/semi-statis guna memangkas query berulang
 * — termasuk ketika aplikasi menggunakan CACHE_STORE=database.
 */
class MasterCacheService
{
    public const TTL_MASTER_SECONDS = 3600; // 60 menit
    public const TTL_COUNT_SECONDS = 900;   // 15 menit

    /**
     * Memoization per-request agar key yang sama tidak dibaca ulang dari cache store dalam 1 HTTP request.
     *
     * @var array<string, mixed>
     */
    private static array $memo = [];

    /**
     * Daftar seluruh unit kerja (urut nama_unit).
     *
     * @return Collection<int, tbl_unit>
     */
    public static function units(): Collection
    {
        if (array_key_exists('master_units_all', self::$memo)) {
            return self::$memo['master_units_all'];
        }

        return self::$memo['master_units_all'] = Cache::remember('master_units_all', self::TTL_MASTER_SECONDS, function (): Collection {
            return tbl_unit::query()
                ->select(['id', 'kode_unit', 'nama_unit', 'status_unit'])
                ->orderBy('nama_unit')
                ->get();
        });
    }

    /**
     * Daftar unit kerja berstatus aktif (urut nama_unit).
     *
     * @return Collection<int, tbl_unit>
     */
    public static function activeUnits(): Collection
    {
        return self::units()
            ->filter(fn (tbl_unit $u) => strtolower((string) $u->status_unit) === 'aktif')
            ->values();
    }

    /**
     * Peta cepat unit_id => ['kode_unit' => ..., 'nama_unit' => ..., 'status_unit' => ...].
     *
     * @return array<int, array{kode_unit: string, nama_unit: string, status_unit: string}>
     */
    public static function unitsById(): array
    {
        if (array_key_exists('master_units_by_id', self::$memo)) {
            return self::$memo['master_units_by_id'];
        }

        $map = [];
        foreach (self::units() as $u) {
            $map[(int) $u->id] = [
                'kode_unit' => (string) ($u->kode_unit ?? ''),
                'nama_unit' => (string) ($u->nama_unit ?? ''),
                'status_unit' => (string) ($u->status_unit ?? ''),
            ];
        }

        return self::$memo['master_units_by_id'] = $map;
    }

    /**
     * Peta cepat role_id => nama_role.
     *
     * @return array<int, string>
     */
    public static function rolesById(): array
    {
        if (array_key_exists('master_roles_by_id', self::$memo)) {
            return self::$memo['master_roles_by_id'];
        }

        return self::$memo['master_roles_by_id'] = Cache::remember('master_roles_by_id', self::TTL_MASTER_SECONDS, function (): array {
            return tbl_role::query()
                ->pluck('nama_role', 'id')
                ->mapWithKeys(fn ($nama, $id) => [(int) $id => (string) $nama])
                ->all();
        });
    }

    /**
     * Master Pelaporan Eksternal (aktif secara default, atau seluruh data bila $onlyActive = false).
     *
     * @return Collection<int, PelaporanEksternalMaster>
     */
    public static function pelaporanEksternalMasters(bool $onlyActive = true): Collection
    {
        if (!array_key_exists('master_pelaporan_eksternal_all', self::$memo)) {
            self::$memo['master_pelaporan_eksternal_all'] = Cache::remember('master_pelaporan_eksternal_all', self::TTL_MASTER_SECONDS, function (): Collection {
                return PelaporanEksternalMaster::query()
                    ->orderBy('urutan')
                    ->orderBy('id')
                    ->get();
            });
        }

        $all = self::$memo['master_pelaporan_eksternal_all'];

        return $onlyActive ? $all->filter(fn (PelaporanEksternalMaster $m) => (bool) $m->is_aktif)->values() : $all;
    }

    /**
     * Master opsi IKP aktif berdasarkan kelompok (1 key cache untuk semua kelompok agar hemat query).
     *
     * @return Collection<int, IkpOpsi>
     */
    public static function ikpOpsiByKelompok(string $kelompok): Collection
    {
        if (!array_key_exists('master_ikp_opsi_grouped', self::$memo)) {
            self::$memo['master_ikp_opsi_grouped'] = Cache::remember('master_ikp_opsi_grouped', self::TTL_MASTER_SECONDS, function (): Collection {
                return IkpOpsi::query()
                    ->where('is_aktif', true)
                    ->orderBy('urutan')
                    ->orderBy('kode')
                    ->get()
                    ->groupBy('kelompok');
            });
        }

        return self::$memo['master_ikp_opsi_grouped']->get($kelompok, collect());
    }

    /**
     * Master grade / pita risiko IKP (urut urutan, skor_min, id).
     * Default mengembalikan semua pita aktif bila $onlyActive = true;
     * gunakan $onlyActive = false saat perlu merender data historis / layar master.
     *
     * @return Collection<int, IkpGradeRisiko>
     */
    public static function ikpGrades(bool $onlyActive = true): Collection
    {
        if (!array_key_exists('master_ikp_grades_all', self::$memo)) {
            self::$memo['master_ikp_grades_all'] = Cache::remember('master_ikp_grades_all', self::TTL_MASTER_SECONDS, function (): Collection {
                $q = IkpGradeRisiko::query();
                if (Schema::hasColumn('tbl_ikp_grade_risiko', 'urutan')) {
                    $q->orderBy('urutan');
                }

                return $q->orderBy('skor_min')->orderBy('id')->get();
            });
        }

        $all = self::$memo['master_ikp_grades_all'];

        if (!$onlyActive) {
            return $all;
        }

        return $all->filter(fn (IkpGradeRisiko $g) => $g->is_aktif !== false)->values();
    }

    /**
     * Peta cepat grade_key => IkpGradeRisiko (mencakup non-aktif untuk konsistensi data historis).
     *
     * @return Collection<string, IkpGradeRisiko>
     */
    public static function ikpGradesByKey(): Collection
    {
        if (array_key_exists('master_ikp_grades_by_key', self::$memo)) {
            return self::$memo['master_ikp_grades_by_key'];
        }

        return self::$memo['master_ikp_grades_by_key'] = self::ikpGrades(false)->keyBy('grade');
    }

    /**
     * Matriks Grading 5x5 IKP dari database: [dampak_skor (1..5)][probabilitas_skor (1..5)] => grade_key.
     *
     * @return array<int, array<int, string>>
     */
    public static function ikpMatrix(): array
    {
        if (array_key_exists('master_ikp_matrix', self::$memo)) {
            return self::$memo['master_ikp_matrix'];
        }

        return self::$memo['master_ikp_matrix'] = Cache::remember('master_ikp_matrix', self::TTL_MASTER_SECONDS, function (): array {
            if (!Schema::hasTable('tbl_ikp_matriks_risiko')) {
                return [];
            }

            $map = [];
            foreach (IkpMatriksRisiko::query()->orderBy('dampak_skor')->orderBy('probabilitas_skor')->get() as $cell) {
                $map[(int) $cell->dampak_skor][(int) $cell->probabilitas_skor] = (string) $cell->grade;
            }

            return $map;
        });
    }

    /**
     * Master Jenis Risiko (Usulan Risk Register) dengan fallback aman.
     *
     * @return Collection<int, MasterJenisRisiko>
     */
    public static function jenisRisiko(bool $onlyActive = true): Collection
    {
        if (!array_key_exists('master_jenis_risiko_all', self::$memo)) {
            self::$memo['master_jenis_risiko_all'] = Cache::remember('master_jenis_risiko_all', self::TTL_MASTER_SECONDS, function (): Collection {
                if (!Schema::hasTable('tbl_master_jenis_risiko')) {
                    return collect();
                }

                return MasterJenisRisiko::query()
                    ->orderBy('urutan')
                    ->orderBy('nama')
                    ->get();
            });
        }

        $all = self::$memo['master_jenis_risiko_all'];

        return $onlyActive ? $all->filter(fn (MasterJenisRisiko $j) => (bool) $j->is_aktif)->values() : $all;
    }

    /**
     * Peta nama => keterangan Jenis Risiko aktif untuk dropdown Usulan Risk Register (fallback ke konstanta bila kosong).
     *
     * @return array<string, string>
     */
    public static function jenisRisikoDescriptions(): array
    {
        $items = self::jenisRisiko(true);
        if ($items->isEmpty()) {
            return RiskProposal::JENIS_RISIKO_DESCRIPTIONS;
        }

        $map = [];
        foreach ($items as $item) {
            $map[(string) $item->nama] = (string) ($item->keterangan ?? '');
        }

        return $map;
    }

    /**
     * Jumlah dokumen Laporan Lengkap Audit SPI per tahun (untuk badge tab Oversight).
     */
    public static function spiReportsCount(int $tahun): int
    {
        $key = "spi_reports_count_{$tahun}";
        if (array_key_exists($key, self::$memo)) {
            return self::$memo[$key];
        }

        return self::$memo[$key] = (int) Cache::remember($key, self::TTL_COUNT_SECONDS, function () use ($tahun): int {
            if (!Schema::hasTable('tbl_spi_reports')) {
                return 0;
            }

            return SpiReport::query()->where('tahun', $tahun)->count();
        });
    }

    public static function clearUnits(): void
    {
        unset(self::$memo['master_units_all'], self::$memo['master_units_by_id']);
        Cache::forget('master_units_all');
        Cache::forget('master_units_by_id');
    }

    public static function clearRoles(): void
    {
        unset(self::$memo['master_roles_by_id']);
        Cache::forget('master_roles_by_id');
    }

    public static function clearPelaporanEksternal(): void
    {
        unset(self::$memo['master_pelaporan_eksternal_all'], self::$memo['master_pelaporan_eksternal_aktif']);
        Cache::forget('master_pelaporan_eksternal_all');
        Cache::forget('master_pelaporan_eksternal_aktif');
    }

    public static function clearIkpRiskMaster(): void
    {
        unset(
            self::$memo['master_ikp_grades_all'],
            self::$memo['master_ikp_grades_by_key'],
            self::$memo['master_ikp_matrix'],
            self::$memo['master_ikp_grades']
        );
        Cache::forget('master_ikp_grades_all');
        Cache::forget('master_ikp_matrix');
        Cache::forget('master_ikp_grades');
    }

    public static function clearIkpOpsi(): void
    {
        unset(self::$memo['master_ikp_opsi_grouped']);
        Cache::forget('master_ikp_opsi_grouped');
    }

    public static function clearJenisRisiko(): void
    {
        unset(self::$memo['master_jenis_risiko_all']);
        Cache::forget('master_jenis_risiko_all');
    }

    public static function clearSpiReportsCount(int $tahun): void
    {
        $key = "spi_reports_count_{$tahun}";
        unset(self::$memo[$key]);
        Cache::forget($key);
    }

    /**
     * Reset memoization per-request (berguna saat beberapa request dijalankan dalam 1 proses PHP).
     */
    public static function flushMemory(): void
    {
        self::$memo = [];
    }
}
