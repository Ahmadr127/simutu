<?php

namespace App\Services\Ikp;

use App\Models\Ikp\Ikp;
use App\Models\Ikp\IkpNotification;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class IkpNotificationService
{
    public const CACHE_TTL_SECONDS = 900; // 15 menit
    public const CACHE_KEY_PREFIX = 'ikp_notif_unit_v4_';
    public const CACHE_KEY_UNIT_NEW_PREFIX = 'ikp_notif_unit_new_v4_';
    public const CACHE_KEY_TIM_MUTU = 'ikp_notif_tim_mutu_v5';

    public static function cacheKey(int $unitId): string
    {
        return self::CACHE_KEY_PREFIX . $unitId;
    }

    public static function unitNewCacheKey(int $unitId): string
    {
        return self::CACHE_KEY_UNIT_NEW_PREFIX . $unitId;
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
                    ->with(['unit:id,nama_unit', 'ikp:id,insiden,waktu_submit,created_at'])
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
     * Ambil daftar notifikasi status IKP untuk satu unit_id (selain draft & selesai):
     * 1. lapor_awal      : status 'dilaporkan' & Bagian C belum dilengkapi -> target investigasi_or_jc (#bagian-c)
     * 2. ikp_baru        : status 'dilaporkan' & Bagian C sudah lengkap & belum Just Culture -> target jc_only (#bagian-e)
     * 3. rekomendasi_mutu: status 'investigasi' & Tab 4 rekomendasi Tim Mutu terisi & belum ada bukti unit -> target investigasi_or_jc (#bagian-d)
     *
     * WAJIB: tidak pernah men-select nama_pasien atau no_rm.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function getNewDilaporkanForUnit(int $unitId): Collection
    {
        if ($unitId <= 0) {
            return collect();
        }

        return Cache::remember(
            self::unitNewCacheKey($unitId),
            self::CACHE_TTL_SECONDS,
            function () use ($unitId): Collection {
                if (!Schema::hasTable('tbl_ikp')) {
                    return collect();
                }

                $query = Ikp::query()
                    ->select([
                        'id',
                        'unit_id',
                        'insiden',
                        'status_laporan',
                        'tipe_insiden_kode',
                        'masalah',
                        'waktu_submit',
                        'created_at',
                        'just_culture_updated_at',
                        'rekomendasi_mutu',
                        'tindak_lanjut_mutu',
                        'rekomendasi_updated_at',
                    ])
                    ->with('unit:id,nama_unit')
                    ->where('unit_id', $unitId)
                    ->whereIn('status_laporan', [Ikp::STATUS_DILAPORKAN, Ikp::STATUS_INVESTIGASI])
                    ->orderByRaw('COALESCE(waktu_submit, created_at) ASC')
                    ->orderBy('id')
                    ->limit(30);

                $hasAttachmentTable = Schema::hasTable('tbl_ikp_attachments');
                if ($hasAttachmentTable) {
                    $query->withExists([
                        'attachments as has_unit_bukti' => fn ($q) => $q->where('uploader_role', 'unit'),
                    ]);
                }

                $items = collect();

                foreach ($query->get() as $ikp) {
                    $submittedAt = $ikp->waktu_submit ?? $ikp->created_at;
                    $tglLaporLabel = $submittedAt
                        ? $submittedAt->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB'
                        : '-';
                    $unitNama = $ikp->unit?->nama_unit ?? 'Unit';
                    $insiden = (string) ($ikp->insiden ?: 'Laporan insiden IKP');

                    // 1. Lapor Awal (status dilaporkan & Bagian C masih kosong)
                    if ($ikp->status_laporan === Ikp::STATUS_DILAPORKAN && $ikp->isLaporAwalBelumInvestigasi()) {
                        $items->push([
                            'type' => 'lapor_awal',
                            'target' => 'investigasi_or_jc',
                            'ikp_id' => (int) $ikp->id,
                            'unit_id' => (int) $ikp->unit_id,
                            'nomor_ikp' => $ikp->nomorLaporan(),
                            'unit_nama' => $unitNama,
                            'insiden' => $insiden,
                            'tgl_lapor_label' => $tglLaporLabel,
                            'waktu_label' => $tglLaporLabel,
                            'catatan' => 'Lapor awal unit — perlu lengkapi Hasil Investigasi & Analisa',
                            'badge' => 'Perlu Investigasi',
                            'badge_icon' => 'bi-clipboard2-check',
                            'badge_bg' => '#fef3c7',
                            'badge_color' => '#92400e',
                            'url' => route('ikp.show', $ikp->id, false) . '#bagian-c',
                            'cta' => 'Lengkapi Bagian C',
                        ]);
                        continue;
                    }

                    // 2. Dilaporkan & Bagian C sudah lengkap & Just Culture belum diisi -> khusus Manager (jc_only)
                    if ($ikp->status_laporan === Ikp::STATUS_DILAPORKAN && $ikp->just_culture_updated_at === null) {
                        $items->push([
                            'type' => 'ikp_baru',
                            'target' => 'jc_only',
                            'ikp_id' => (int) $ikp->id,
                            'unit_id' => (int) $ikp->unit_id,
                            'nomor_ikp' => $ikp->nomorLaporan(),
                            'unit_nama' => $unitNama,
                            'insiden' => $insiden,
                            'tgl_lapor_label' => $tglLaporLabel,
                            'waktu_label' => $tglLaporLabel,
                            'catatan' => 'Hasil investigasi siap — perlu Evaluasi Just Culture',
                            'badge' => 'Perlu Just Culture',
                            'badge_icon' => 'bi-diagram-3',
                            'badge_bg' => '#dbeafe',
                            'badge_color' => '#1d4ed8',
                            'url' => route('ikp.show', $ikp->id, false) . '#bagian-e',
                            'cta' => 'Isi Just Culture',
                        ]);
                        continue;
                    }

                    // 3. Investigasi dengan Rekomendasi Tim Mutu (Tab 4) terisi & unit belum unggah bukti
                    $hasRekomendasiMutu = filled($ikp->rekomendasi_mutu)
                        || filled($ikp->tindak_lanjut_mutu)
                        || $ikp->rekomendasi_updated_at !== null;
                    $hasUnitBukti = $hasAttachmentTable && (bool) ($ikp->has_unit_bukti ?? false);

                    if ($ikp->status_laporan === Ikp::STATUS_INVESTIGASI && $hasRekomendasiMutu && !$hasUnitBukti) {
                        $items->push([
                            'type' => 'rekomendasi_mutu',
                            'target' => 'investigasi_or_jc',
                            'ikp_id' => (int) $ikp->id,
                            'unit_id' => (int) $ikp->unit_id,
                            'nomor_ikp' => $ikp->nomorLaporan(),
                            'unit_nama' => $unitNama,
                            'insiden' => $insiden,
                            'tgl_lapor_label' => $tglLaporLabel,
                            'waktu_label' => $tglLaporLabel,
                            'catatan' => 'Tim Mutu telah menambahkan Rekomendasi & Tindak Lanjut',
                            'badge' => 'Rekomendasi Tim Mutu',
                            'badge_icon' => 'bi-journal-check',
                            'badge_bg' => '#ede9fe',
                            'badge_color' => '#6d28d9',
                            'url' => route('ikp.show', $ikp->id, false) . '#bagian-d',
                            'cta' => 'Lihat Rekomendasi',
                        ]);
                    }
                }

                return $items->values();
            }
        );
    }

    /**
     * Ambil seluruh notifikasi IKP aktif bagi user yang sedang login (mendukung multi-unit):
     * 1. Tugas tindak lanjut aktif dari Tim Mutu (tbl_ikp_notifications) pada seluruh $user->unitIds().
     * 2. Notifikasi status unit berdasarkan capability (tanpa duplikasi per ikp_id):
     *    - cap_ikp_investigasi || cap_ikp_just_culture (Koordinator, Supervisor, Manager):
     *      lapor_awal (#bagian-c) & rekomendasi_mutu (#bagian-d).
     *    - cap_ikp_just_culture (Manager):
     *      ikp_baru / Perlu Just Culture (#bagian-e).
     *    - Staff & SPI (tanpa kedua capability): hanya menerima $tasks bila ada.
     * Mengembalikan koleksi kosong untuk guest maupun Tim Mutu (yang memakai getActiveForTimMutu).
     *
     * @return Collection<int, IkpNotification|array<string, mixed>>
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

        $tasks = collect();
        foreach ($unitIds as $unitId) {
            $tasks = $tasks->merge(self::getActiveForUnit($unitId));
        }

        $tasks = $tasks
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

        $canInvestigasi = $user->hasPermission('cap_ikp_investigasi');
        $canJustCulture = $user->hasPermission('cap_ikp_just_culture');

        if (!$canInvestigasi && !$canJustCulture) {
            return $tasks;
        }

        $existingIkpIds = $tasks
            ->pluck('ikp_id')
            ->map(fn ($id) => (int) $id)
            ->flip()
            ->all();

        $newItems = collect();
        foreach ($unitIds as $unitId) {
            foreach (self::getNewDilaporkanForUnit($unitId) as $item) {
                $ikpId = (int) ($item['ikp_id'] ?? 0);
                if ($ikpId <= 0 || isset($existingIkpIds[$ikpId])) {
                    continue;
                }

                $target = (string) ($item['target'] ?? 'jc_only');
                $allowed = match ($target) {
                    'investigasi_or_jc' => $canInvestigasi || $canJustCulture,
                    'jc_only' => $canJustCulture,
                    default => false,
                };

                if (!$allowed) {
                    continue;
                }

                $existingIkpIds[$ikpId] = true;
                $newItems->push($item);
            }
        }

        return $tasks->concat($newItems)->values();
    }

    /**
     * Ambil daftar role_id yang memiliki cap_ikp_semua_unit (+ Administrator #1).
     *
     * @return array<int>
     */
    private static function timMutuRoleIds(): array
    {
        $ids = DB::table('tbl_hak_akses')
            ->where('menu_key', 'cap_ikp_semua_unit')
            ->pluck('role_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $ids[] = 1; // Administrator superadmin

        return array_values(array_unique($ids));
    }

    /**
     * Ambil daftar notifikasi aktif bagi Tim Mutu (cached 15 menit, otomatis di-invalidate saat mutasi IKP):
     * 1. Laporan IKP baru berstatus 'dilaporkan' (FIFO; jika Just Culture sudah diisi Manager, tandai khusus).
     * 2. Laporan berstatus 'ditugaskan' yang sudah diunggah bukti oleh Unit (menunggu verifikasi Selesai).
     * 3. Laporan non-draft/non-selesai yang Just Culture-nya diisi oleh Manager (non-cap_ikp_semua_unit),
     *    terdeduplikasi per ikp_id.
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
                $seenIkpIds = [];
                $timMutuRoleIds = self::timMutuRoleIds();

                // 1. Laporan baru berstatus 'dilaporkan' (FIFO: paling lama diinput muncul nomor 1)
                $dilaporkan = Ikp::query()
                    ->select([
                        'id',
                        'unit_id',
                        'insiden',
                        'tgl_waktu_insiden',
                        'waktu_submit',
                        'created_at',
                        'grade_risiko',
                        'grade_label_snapshot',
                        'just_culture_updated_by',
                        'just_culture_updated_at',
                    ])
                    ->with(['unit:id,nama_unit', 'justCulturePengubah:id,role_id,nama_lengkap,username'])
                    ->where('status_laporan', Ikp::STATUS_DILAPORKAN)
                    ->orderByRaw('COALESCE(waktu_submit, created_at) ASC')
                    ->orderBy('id')
                    ->limit(30)
                    ->get();

                foreach ($dilaporkan as $ikp) {
                    $jcUser = $ikp->justCulturePengubah;
                    $isManagerJc = $ikp->just_culture_updated_at !== null
                        && $jcUser !== null
                        && !in_array((int) $jcUser->role_id, $timMutuRoleIds, true);

                    $submittedAt = $ikp->waktu_submit ?? $ikp->created_at;
                    $tglLaporLabel = $submittedAt
                        ? $submittedAt->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB'
                        : '-';

                    if ($isManagerJc) {
                        $items->push([
                            'type' => 'just_culture_manager',
                            'ikp_id' => (int) $ikp->id,
                            'nomor_ikp' => $ikp->nomorLaporan(),
                            'unit_nama' => $ikp->unit?->nama_unit ?? 'Unit',
                            'insiden' => (string) ($ikp->insiden ?: 'Evaluasi Just Culture diisi Manager'),
                            'tgl_lapor_label' => $tglLaporLabel,
                            'waktu_label' => $ikp->just_culture_updated_at
                                ? $ikp->just_culture_updated_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB'
                                : '-',
                            'badge' => 'Just Culture Manager',
                            'badge_bg' => '#fef3c7',
                            'badge_color' => '#92400e',
                            'url' => route('ikp.show', $ikp->id, false) . '#bagian-e',
                            'cta' => 'Klik untuk tinjau',
                        ]);
                    } else {
                        $items->push([
                            'type' => 'dilaporkan',
                            'ikp_id' => (int) $ikp->id,
                            'nomor_ikp' => $ikp->nomorLaporan(),
                            'unit_nama' => $ikp->unit?->nama_unit ?? 'Unit',
                            'insiden' => (string) ($ikp->insiden ?: 'Laporan insiden baru'),
                            'tgl_lapor_label' => $tglLaporLabel,
                            'waktu_label' => $tglLaporLabel,
                            'badge' => 'Laporan Baru',
                            'badge_bg' => '#dbeafe',
                            'badge_color' => '#1d4ed8',
                            'url' => route('ikp.show', $ikp->id, false),
                            'cta' => 'Klik untuk tinjau',
                        ]);
                    }
                    $seenIkpIds[(int) $ikp->id] = true;
                }

                // 2. Laporan 'ditugaskan' yang sudah memiliki bukti dari Unit (menunggu verifikasi Selesai)
                if (Schema::hasTable('tbl_ikp_attachments')) {
                    $buktiUnit = Ikp::query()
                        ->select(['id', 'unit_id', 'insiden', 'waktu_submit', 'created_at', 'ditugaskan_at', 'updated_at'])
                        ->with('unit:id,nama_unit')
                        ->withCount(['attachments as unit_bukti_count' => fn ($q) => $q->where('uploader_role', 'unit')])
                        ->where('status_laporan', Ikp::STATUS_DITUGASKAN)
                        ->whereHas('attachments', fn ($q) => $q->where('uploader_role', 'unit'))
                        ->orderBy('updated_at')
                        ->orderBy('id')
                        ->limit(20)
                        ->get();

                    foreach ($buktiUnit as $ikp) {
                        if (isset($seenIkpIds[(int) $ikp->id])) {
                            continue;
                        }
                        $submittedAt = $ikp->waktu_submit ?? $ikp->created_at;
                        $items->push([
                            'type' => 'bukti_unit',
                            'ikp_id' => (int) $ikp->id,
                            'nomor_ikp' => $ikp->nomorLaporan(),
                            'unit_nama' => $ikp->unit?->nama_unit ?? 'Unit',
                            'insiden' => (string) ($ikp->insiden ?: 'Bukti tindak lanjut diunggah'),
                            'tgl_lapor_label' => $submittedAt
                                ? $submittedAt->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB'
                                : '-',
                            'waktu_label' => ($ikp->unit_bukti_count ?? 1) . ' file bukti',
                            'badge' => 'Bukti Unit',
                            'badge_bg' => '#dcfce7',
                            'badge_color' => '#166534',
                            'url' => route('ikp.show', $ikp->id, false) . '#bagian-f',
                            'cta' => 'Klik untuk verifikasi',
                        ]);
                        $seenIkpIds[(int) $ikp->id] = true;
                    }
                }

                // 3. Laporan non-draft/non-selesai yang Just Culture-nya diisi oleh Manager (non-Tim Mutu)
                $jcByManager = Ikp::query()
                    ->select([
                        'id',
                        'unit_id',
                        'insiden',
                        'waktu_submit',
                        'created_at',
                        'status_laporan',
                        'just_culture_updated_by',
                        'just_culture_updated_at',
                    ])
                    ->with(['unit:id,nama_unit', 'justCulturePengubah:id,role_id,nama_lengkap,username'])
                    ->whereNotIn('status_laporan', [Ikp::STATUS_DRAFT, Ikp::STATUS_SELESAI])
                    ->whereNotNull('just_culture_updated_at')
                    ->whereNotNull('just_culture_updated_by')
                    ->whereHas('justCulturePengubah', fn ($q) => $q->whereNotIn('role_id', $timMutuRoleIds))
                    ->when(!empty($seenIkpIds), fn ($q) => $q->whereNotIn('id', array_keys($seenIkpIds)))
                    ->orderByDesc('just_culture_updated_at')
                    ->orderByDesc('id')
                    ->limit(20)
                    ->get();

                foreach ($jcByManager as $ikp) {
                    $submittedAt = $ikp->waktu_submit ?? $ikp->created_at;
                    $items->push([
                        'type' => 'just_culture_manager',
                        'ikp_id' => (int) $ikp->id,
                        'nomor_ikp' => $ikp->nomorLaporan(),
                        'unit_nama' => $ikp->unit?->nama_unit ?? 'Unit',
                        'insiden' => (string) ($ikp->insiden ?: 'Evaluasi Just Culture diisi Manager'),
                        'tgl_lapor_label' => $submittedAt
                            ? $submittedAt->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB'
                            : '-',
                        'waktu_label' => $ikp->just_culture_updated_at
                            ? $ikp->just_culture_updated_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB'
                            : '-',
                        'badge' => 'Just Culture Manager',
                        'badge_bg' => '#fef3c7',
                        'badge_color' => '#92400e',
                        'url' => route('ikp.show', $ikp->id, false) . '#bagian-e',
                        'cta' => 'Klik untuk tinjau',
                    ]);
                    $seenIkpIds[(int) $ikp->id] = true;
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
     * Invalidasi cache notifikasi untuk satu unit_id (tugas + IKP baru unit binaan + Tim Mutu).
     */
    public static function clearUnitCache(?int $unitId): void
    {
        if ($unitId && $unitId > 0) {
            Cache::forget(self::cacheKey($unitId));
            Cache::forget(self::unitNewCacheKey($unitId));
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
            Cache::forget(self::unitNewCacheKey($uid));
        }
        self::clearTimMutuCache();
    }
}
