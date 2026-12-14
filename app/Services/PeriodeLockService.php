<?php

namespace App\Services;

use App\Models\User;
use App\Services\Ikp\IkpAksesService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Layanan terpusat untuk menentukan Tahun Periode Aktif dan penguncian data (Read-Only)
 * berdasarkan status Periode (aktif / non-aktif) serta Closing Bulanan (tbl_periode_closing).
 */
class PeriodeLockService
{
    public const CACHE_KEY = 'periode_lock_snapshot';
    public const CACHE_TTL = 1800; // 30 menit

    public const NAMA_BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /** @var array<string, mixed>|null */
    private static ?array $memo = null;

    /**
     * Ambil snapshot tbl_periode + tbl_periode_closing (ter-cache 2 lapis: in-memory + Cache store).
     *
     * @return array{active_year:int, by_year:array<int, array<string, mixed>>}
     */
    private static function snapshot(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        return self::$memo = Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function (): array {
            $activeYear = (int) now()->year;
            $byYear = [];

            if (!Schema::hasTable('tbl_periode')) {
                return ['active_year' => $activeYear, 'by_year' => $byYear];
            }

            $periodes = DB::table('tbl_periode')
                ->orderByDesc('tahun')
                ->orderByDesc('id')
                ->get(['id', 'nama_periode', 'tahun', 'status']);

            $closingsByPeriode = [];
            if (Schema::hasTable('tbl_periode_closing')) {
                $rows = DB::table('tbl_periode_closing')
                    ->where('is_closed', true)
                    ->get(['periode_id', 'bulan', 'closed_at', 'catatan']);
                foreach ($rows as $r) {
                    $closingsByPeriode[(int) $r->periode_id][(int) $r->bulan] = [
                        'closed_at' => $r->closed_at,
                        'catatan' => $r->catatan,
                    ];
                }
            }

            foreach ($periodes as $p) {
                $yr = (int) $p->tahun;
                $isAktif = strtolower(trim((string) $p->status)) === 'aktif';
                if ($isAktif) {
                    $activeYear = $yr;
                }

                // Jika ada lebih dari 1 record untuk tahun yang sama, prioritaskan yang aktif
                if (!isset($byYear[$yr]) || $isAktif) {
                    $byYear[$yr] = [
                        'id' => (int) $p->id,
                        'nama_periode' => (string) $p->nama_periode,
                        'tahun' => $yr,
                        'status' => $isAktif ? 'aktif' : 'non-aktif',
                        'closed_months' => $closingsByPeriode[(int) $p->id] ?? [],
                    ];
                }
            }

            return [
                'active_year' => $activeYear,
                'by_year' => $byYear,
            ];
        });
    }

    /**
     * Invalidate seluruh cache periode & closing saat periode/closing diubah.
     */
    public static function clearCache(): void
    {
        self::$memo = null;
        Cache::forget(self::CACHE_KEY);
        Cache::forget('periode_aktif');
    }

    /**
     * Administrator dan Tim Mutu memiliki hak bypass penguncian periode / closing untuk revisi resmi.
     */
    public static function isPrivileged(?User $user = null): bool
    {
        $u = $user ?? Auth::user();
        if (!$u) {
            return false;
        }

        return $u->isTimMutuOrAdmin() || $u->isKomiteMutu() || IkpAksesService::isTimMutu($u);
    }

    /**
     * Tahun dari periode yang saat ini berstatus 'aktif' di tbl_periode (fallback now()->year).
     */
    public static function getActiveYear(): int
    {
        return (int) (self::snapshot()['active_year'] ?? now()->year);
    }

    /**
     * Seluruh tahun yang terdaftar di tbl_periode (urut terbaru), selalu mencakup tahun aktif.
     *
     * @return array<int, int>
     */
    public static function getPeriodeYears(): array
    {
        $snap = self::snapshot();
        $years = array_keys($snap['by_year']);
        $years[] = (int) $snap['active_year'];
        $years = array_values(array_unique(array_map('intval', $years)));
        rsort($years);

        return $years;
    }

    /**
     * Apakah tahun tersebut terdaftar di tbl_periode dan berstatus non-aktif (tanpa cek role).
     */
    public static function isYearNonAktif(int $tahun): bool
    {
        $info = self::snapshot()['by_year'][$tahun] ?? null;

        return $info !== null && $info['status'] !== 'aktif';
    }

    /**
     * Apakah bulan pada tahun tersebut terkunci karena periode non-aktif ATAU closing bulanan (tanpa cek role).
     */
    public static function isMonthClosedRaw(int $tahun, int $bulan): bool
    {
        $info = self::snapshot()['by_year'][$tahun] ?? null;
        if ($info === null) {
            return false;
        }
        if ($info['status'] !== 'aktif') {
            return true;
        }

        return isset($info['closed_months'][$bulan]);
    }

    /**
     * True jika tahun tersebut non-aktif DAN user bukan Administrator/Tim Mutu.
     */
    public static function isYearLocked(int $tahun, ?User $user = null): bool
    {
        if (self::isPrivileged($user)) {
            return false;
        }

        return self::isYearNonAktif($tahun);
    }

    /**
     * True jika tahun non-aktif ATAU bulan di-closing DAN user bukan Administrator/Tim Mutu.
     */
    public static function isMonthClosed(int $tahun, int $bulan, ?User $user = null): bool
    {
        if (self::isPrivileged($user)) {
            return false;
        }

        return self::isMonthClosedRaw($tahun, $bulan);
    }

    /**
     * Daftar nomor bulan (1..12) yang sudah di-closing untuk suatu tahun.
     *
     * @return array<int, int>
     */
    public static function closedMonthsForYear(int $tahun): array
    {
        $info = self::snapshot()['by_year'][$tahun] ?? null;
        if ($info === null) {
            return [];
        }

        $months = array_map('intval', array_keys($info['closed_months'] ?? []));
        sort($months);

        return $months;
    }

    /**
     * Pesan banner informatif untuk UI jika periode non-aktif atau bulan di-closing.
     */
    public static function lockBannerMessage(int $tahun, ?int $bulan = null): ?string
    {
        if (self::isYearNonAktif($tahun)) {
            return "Periode Tahun {$tahun} berstatus Non-Aktif — Mode Baca Saja. Hubungi Tim Mutu untuk perubahan data.";
        }

        if ($bulan !== null && self::isMonthClosedRaw($tahun, $bulan)) {
            $bName = self::NAMA_BULAN[$bulan] ?? "Bulan {$bulan}";

            return "Bulan {$bName} {$tahun} Terkunci (Closing) — Hubungi Tim Mutu untuk Revisi.";
        }

        return null;
    }

    /**
     * Helper paksa abort 403 di backend bila user non-privileged mencoba menulis pada periode non-aktif / bulan closed.
     */
    public static function abortIfLocked(int $tahun, ?int $bulan = null, ?User $user = null): void
    {
        $locked = $bulan !== null
            ? self::isMonthClosed($tahun, $bulan, $user)
            : self::isYearLocked($tahun, $user);

        if ($locked) {
            $msg = self::lockBannerMessage($tahun, $bulan)
                ?? 'Periode atau bulan ini telah dikunci (Closing). Hubungi Tim Mutu untuk revisi.';
            abort(403, $msg);
        }
    }
}
