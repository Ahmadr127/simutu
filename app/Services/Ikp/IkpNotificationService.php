<?php

namespace App\Services\Ikp;

use App\Models\Ikp\IkpNotification;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class IkpNotificationService
{
    public const CACHE_TTL_SECONDS = 900; // 15 menit
    public const CACHE_KEY_PREFIX = 'ikp_notif_unit_';

    public static function cacheKey(int $unitId): string
    {
        return self::CACHE_KEY_PREFIX . $unitId;
    }

    /**
     * Ambil daftar notifikasi aktif (is_resolved = false) untuk satu unit_id dengan caching 15 menit.
     *
     * @return Collection<int, IkpNotification>
     */
    public static function getActiveForUnit(int $unitId): Collection
    {
        if ($unitId <= 0) {
            return collect();
        }

        return Cache::remember(
            self::cacheKey($unitId),
            self::CACHE_TTL_SECONDS,
            function () use ($unitId): Collection {
                if (!Schema::hasTable('tbl_ikp_notifications')) {
                    return collect();
                }

                return IkpNotification::query()
                    ->select([
                        'id',
                        'ikp_id',
                        'unit_id',
                        'nomor_ikp',
                        'catatan',
                        'tenggat_tanggal',
                        'assigned_at',
                        'is_resolved',
                    ])
                    ->where('unit_id', $unitId)
                    ->where('is_resolved', false)
                    ->orderByDesc('assigned_at')
                    ->get();
            }
        );
    }

    /**
     * Ambil seluruh notifikasi IKP aktif bagi user yang sedang login (mendukung multi-unit).
     * Mengembalikan koleksi kosong untuk guest maupun Tim Mutu tanpa menyentuh DB/Cache.
     *
     * @return Collection<int, IkpNotification>
     */
    public static function getActiveForUser(?User $user): Collection
    {
        if (!$user || IkpAksesService::isTimMutu($user)) {
            return collect();
        }

        $unitIds = array_values(array_unique(array_filter(
            array_map('intval', $user->unitIds()),
            fn (int $id) => $id > 0
        )));

        if (empty($unitIds)) {
            return collect();
        }

        if (count($unitIds) === 1) {
            return self::getActiveForUnit($unitIds[0]);
        }

        $merged = collect();
        foreach ($unitIds as $unitId) {
            $merged = $merged->merge(self::getActiveForUnit($unitId));
        }

        return $merged
            ->unique('id')
            ->sortByDesc(fn (IkpNotification $n) => $n->assigned_at?->getTimestamp() ?? 0)
            ->values();
    }

    /**
     * Invalidasi cache notifikasi untuk satu unit_id.
     */
    public static function clearUnitCache(?int $unitId): void
    {
        if ($unitId && $unitId > 0) {
            Cache::forget(self::cacheKey($unitId));
        }
    }

    /**
     * Invalidasi cache notifikasi untuk beberapa unit_id sekaligus.
     *
     * @param  iterable<int|string|null>  $unitIds
     */
    public static function clearUnitsCache(iterable $unitIds): void
    {
        $unique = [];
        foreach ($unitIds as $id) {
            $intId = (int) $id;
            if ($intId > 0) {
                $unique[$intId] = true;
            }
        }

        foreach (array_keys($unique) as $uid) {
            Cache::forget(self::cacheKey($uid));
        }
    }
}
