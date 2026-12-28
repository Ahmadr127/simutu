<?php

namespace App\Services\Ikp;

use App\Models\Ikp\Ikp;
use App\Models\Ikp\IkpNotification;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class IkpNotificationService
{
    public const CACHE_TTL_SECONDS = 900; // 15 menit
    public const CACHE_KEY_PREFIX = 'ikp_notif_unit_v2_';
    public const CACHE_KEY_TIM_MUTU = 'ikp_notif_tim_mutu_v2';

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
                    ->with('unit:id,nama_unit')
                    ->where('unit_id', $unitId)
                    ->where('is_resolved', false)
                    ->orderByRaw('tenggat_tanggal ASC NULLS LAST')
                    ->orderBy('assigned_at')
                    ->orderBy('id')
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
            ->sort(function (IkpNotification $a, IkpNotification $b): int {
                $aDue = $a->tenggat_tanggal ? $a->tenggat_tanggal->format('Y-m-d') : '9999-12-31';
                $bDue = $b->tenggat_tanggal ? $b->tenggat_tanggal->format('Y-m-d') : '9999-12-31';
                if ($aDue !== $bDue) {
                    return $aDue <=> $bDue;
                }

                $aAssigned = $a->assigned_at?->getTimestamp() ?? PHP_INT_MAX;
                $bAssigned = $b->assigned_at?->getTimestamp() ?? PHP_INT_MAX;
                if ($aAssigned !== $bAssigned) {
                    return $aAssigned <=> $bAssigned;
                }

                return (int) $a->id <=> (int) $b->id;
            })
            ->values();
    }

    /**
     * Ambil daftar notifikasi aktif bagi Tim Mutu (cached 15 menit, otomatis di-invalidate saat mutasi IKP):
     * 1. Laporan IKP baru berstatus 'dilaporkan' (diurutkan FIFO: terlama diinput di atas).
     * 2. Laporan berstatus 'ditugaskan' yang sudah diunggah bukti oleh Unit (menunggu verifikasi Selesai).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function getActiveForTimMutu(): Collection
    {
        return Cache::remember(
            self::CACHE_KEY_TIM_MUTU,
            self::CACHE_TTL_SECONDS,
            function (): Collection {
                if (!Schema::hasTable('tbl_ikp')) {
                    return collect();
                }

                $items = collect();

                // 1. Laporan baru berstatus 'dilaporkan' (FIFO: paling lama diinput muncul nomor 1)
                $dilaporkan = Ikp::query()
                    ->select(['id', 'unit_id', 'insiden', 'tgl_waktu_insiden', 'waktu_submit', 'created_at', 'grade_risiko', 'grade_label_snapshot'])
                    ->with('unit:id,nama_unit')
                    ->where('status_laporan', Ikp::STATUS_DILAPORKAN)
                    ->orderByRaw('COALESCE(waktu_submit, created_at) ASC')
                    ->orderBy('id')
                    ->limit(30)
                    ->get();

                foreach ($dilaporkan as $ikp) {
                    $submittedAt = $ikp->waktu_submit ?? $ikp->created_at;
                    $items->push([
                        'type' => 'dilaporkan',
                        'ikp_id' => (int) $ikp->id,
                        'nomor_ikp' => $ikp->nomorLaporan(),
                        'unit_nama' => $ikp->unit?->nama_unit ?? 'Unit',
                        'insiden' => (string) ($ikp->insiden ?: 'Laporan insiden baru'),
                        'waktu_label' => $submittedAt
                            ? $submittedAt->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB'
                            : '-',
                        'badge' => 'Laporan Baru',
                        'badge_bg' => '#dbeafe',
                        'badge_color' => '#1d4ed8',
                        'url' => route('ikp.show', $ikp->id),
                        'cta' => 'Klik untuk tinjau & investigasi',
                    ]);
                }

                // 2. Laporan 'ditugaskan' yang sudah memiliki bukti dari Unit (menunggu verifikasi Selesai)
                if (Schema::hasTable('tbl_ikp_attachments')) {
                    $buktiUnit = Ikp::query()
                        ->select(['id', 'unit_id', 'insiden', 'tgl_waktu_insiden', 'ditugaskan_at', 'updated_at'])
                        ->with('unit:id,nama_unit')
                        ->withCount(['attachments as unit_bukti_count' => fn ($q) => $q->where('uploader_role', 'unit')])
                        ->where('status_laporan', Ikp::STATUS_DITUGASKAN)
                        ->whereHas('attachments', fn ($q) => $q->where('uploader_role', 'unit'))
                        ->orderBy('updated_at')
                        ->orderBy('id')
                        ->limit(20)
                        ->get();

                    foreach ($buktiUnit as $ikp) {
                        $items->push([
                            'type' => 'bukti_unit',
                            'ikp_id' => (int) $ikp->id,
                            'nomor_ikp' => $ikp->nomorLaporan(),
                            'unit_nama' => $ikp->unit?->nama_unit ?? 'Unit',
                            'insiden' => (string) ($ikp->insiden ?: 'Bukti tindak lanjut diunggah'),
                            'waktu_label' => ($ikp->unit_bukti_count ?? 1) . ' file bukti',
                            'badge' => 'Bukti Unit',
                            'badge_bg' => '#dcfce7',
                            'badge_color' => '#166534',
                            'url' => route('ikp.show', $ikp->id) . '#bagian-f',
                            'cta' => 'Klik untuk verifikasi & tandai Selesai',
                        ]);
                    }
                }

                return $items->values();
            }
        );
    }

    /**
     * Invalidasi cache notifikasi Tim Mutu.
     */
    public static function clearTimMutuCache(): void
    {
        Cache::forget(self::CACHE_KEY_TIM_MUTU);
    }

    /**
     * Invalidasi cache notifikasi untuk satu unit_id.
     */
    public static function clearUnitCache(?int $unitId): void
    {
        if ($unitId && $unitId > 0) {
            Cache::forget(self::cacheKey($unitId));
        }
        self::clearTimMutuCache();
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
        self::clearTimMutuCache();
    }
}
