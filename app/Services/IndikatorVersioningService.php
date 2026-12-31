<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class IndikatorVersioningService
{
    /**
     * Tentukan periode target saat user mengedit indikator/profil:
     * 1. Jika periode_id eksplisit dikirim (dari filter halaman daftar) & valid -> pakai itu.
     * 2. Jika tidak dikirim, tetapi indikator hanya terdaftar di 1 periode -> pakai periode itu
     *    (mencegah edit indikator khusus periode 2027 keliru masuk ke periode aktif 2026).
     * 3. Fallback ke periode aktif.
     */
    public function resolveTargetPeriode(int $indikatorId, ?int $requestedPeriodeId, ?object $periodeAktif): ?object
    {
        if ($requestedPeriodeId) {
            $requested = DB::table('tbl_periode')->where('id', $requestedPeriodeId)->first();
            if ($requested) {
                return $requested;
            }
        }

        $mappedPeriodeIds = DB::table('tbl_indikator_periode')
            ->where('indikator_id', $indikatorId)
            ->distinct()
            ->pluck('periode_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if (count($mappedPeriodeIds) === 1) {
            $singlePeriode = DB::table('tbl_periode')->where('id', $mappedPeriodeIds[0])->first();
            if ($singlePeriode) {
                return $singlePeriode;
            }
        }

        return $periodeAktif;
    }

    /**
     * Cek apakah indikator sudah pernah berjalan di periode/tahun selain periode target.
     */
    public function hasHistoryInOtherPeriod(int $indikatorId, ?object $targetPeriode): bool
    {
        if (!$targetPeriode) {
            return false;
        }

        $existsOtherPeriode = DB::table('tbl_indikator_periode')
            ->where('indikator_id', $indikatorId)
            ->where('periode_id', '!=', $targetPeriode->id)
            ->exists();

        if ($existsOtherPeriode) {
            return true;
        }

        return DB::table('tbl_laporan_dan_analis')
            ->where('indikator_id', $indikatorId)
            ->whereRaw('EXTRACT(YEAR FROM tanggal_laporan) != ?', [(int) $targetPeriode->tahun])
            ->exists();
    }

    /**
     * Cek apakah atribut inti Master Indikator (nama, target, arah, unit) berubah.
     */
    public function masterFieldsChanged(object $old, array $newData): bool
    {
        $normNum = fn ($v) => $v === null || $v === '' ? null : round((float) $v, 4);

        if (trim((string) $old->nama_indikator) !== trim((string) ($newData['nama_indikator'] ?? ''))) {
            return true;
        }
        if (trim((string) ($old->nama_spk_mou ?? '')) !== trim((string) ($newData['nama_spk_mou'] ?? ''))) {
            return true;
        }
        if ((int) $old->unit_id !== (int) ($newData['unit_id'] ?? $old->unit_id)) {
            return true;
        }
        if ((string) $old->arah_target !== (string) ($newData['arah_target'] ?? $old->arah_target)) {
            return true;
        }
        $oldTipe = (string) ($old->tipe_pengukuran ?? 'persentase');
        $newTipe = (string) ($newData['tipe_pengukuran'] ?? $oldTipe);
        if ($oldTipe !== $newTipe) {
            return true;
        }
        if ($normNum($old->target_indikator) !== $normNum($newData['target_indikator'] ?? null)) {
            return true;
        }
        if ($normNum($old->target_min) !== $normNum($newData['target_min'] ?? null)) {
            return true;
        }
        if ($normNum($old->target_max) !== $normNum($newData['target_max'] ?? null)) {
            return true;
        }

        return false;
    }

    /**
     * Cek apakah atribut inti Kamus Indikator berubah.
     */
    public function kamusFieldsChanged(object $old, array $newData): bool
    {
        $keys = [
            'kategori_indikator',
            'kategori_id',
            'dimensi_mutu_id',
            'jenis_indikator_id',
            'dasar_pemikiran',
            'tujuan',
            'definisi_operasional',
            'numerator',
            'denominator',
            'satuan_pengukuran',
            'target_pencapaian',
            'kriteria_inklusi',
            'kriteria_eksklusi',
            'formula',
            'metode_pengumpulan_data',
            'sumber_data',
            'instrumen_pengambilan_data',
            'populasi',
            'sampel',
            'periode_pengumpulan_data_id',
            'periode_analisis_data_id',
            'penyajian_data_id',
            'penanggung_jawab',
        ];

        foreach ($keys as $key) {
            $oldVal = trim((string) ($old->{$key} ?? ''));
            $newVal = trim((string) ($newData[$key] ?? ''));
            if ($oldVal !== $newVal) {
                return true;
            }
        }

        return false;
    }

    /**
     * Clone indikator (+ kamusnya) ke ID baru untuk periode target tanpa menimpa record periode lain.
     *
     * @param  object      $oldIndikator    Row dari tbl_indikator
     * @param  object      $targetPeriode   Row dari tbl_periode (periode target yang sedang diedit)
     * @param  array       $masterOverrides Field baru untuk tbl_indikator
     * @param  array|null  $kamusOverrides  Field baru untuk tbl_kamus_indikator (opsional)
     * @return array{new_indikator_id:int, new_kamus_id:?int, root_indikator_id:int}
     */
    public function cloneForNewPeriod(
        object $oldIndikator,
        object $targetPeriode,
        array $masterOverrides = [],
        ?array $kamusOverrides = null
    ): array {
        return DB::transaction(function () use ($oldIndikator, $targetPeriode, $masterOverrides, $kamusOverrides) {
            $rootId = (int) ($oldIndikator->root_indikator_id ?? $oldIndikator->id);
            $now = now();
            $isTargetActivePeriod = strtolower((string) ($targetPeriode->status ?? '')) === 'aktif';
            $desiredPeriodeStatus = ($masterOverrides['status_indikator'] ?? 'aktif') === 'non-aktif'
                ? 'non-aktif'
                : 'aktif';

            $newIndikatorId = DB::table('tbl_indikator')->insertGetId([
                'root_indikator_id' => $rootId,
                'nama_indikator' => $masterOverrides['nama_indikator'] ?? $oldIndikator->nama_indikator,
                'nama_spk_mou' => array_key_exists('nama_spk_mou', $masterOverrides)
                    ? $masterOverrides['nama_spk_mou']
                    : ($oldIndikator->nama_spk_mou ?? null),
                'unit_id' => $masterOverrides['unit_id'] ?? $oldIndikator->unit_id,
                'tipe_pengukuran' => $masterOverrides['tipe_pengukuran'] ?? ($oldIndikator->tipe_pengukuran ?? 'persentase'),
                'arah_target' => $masterOverrides['arah_target'] ?? $oldIndikator->arah_target,
                'target_indikator' => array_key_exists('target_indikator', $masterOverrides)
                    ? $masterOverrides['target_indikator']
                    : $oldIndikator->target_indikator,
                'target_min' => array_key_exists('target_min', $masterOverrides)
                    ? $masterOverrides['target_min']
                    : $oldIndikator->target_min,
                'target_max' => array_key_exists('target_max', $masterOverrides)
                    ? $masterOverrides['target_max']
                    : $oldIndikator->target_max,
                // Jika clone dilakukan untuk periode mendatang (non-aktif, mis. 2027 saat 2026 masih aktif),
                // pertahankan status global row baru = 'non-aktif' agar tidak mengganggu query legacy periode aktif.
                'status_indikator' => $isTargetActivePeriod ? $desiredPeriodeStatus : 'non-aktif',
                'kamus_indikator_id' => null,
                'keterangan' => array_key_exists('keterangan', $masterOverrides)
                    ? $masterOverrides['keterangan']
                    : $oldIndikator->keterangan,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $oldKamus = null;
            if (!empty($oldIndikator->kamus_indikator_id)) {
                $oldKamus = DB::table('tbl_kamus_indikator')
                    ->where('id', $oldIndikator->kamus_indikator_id)
                    ->first();
            }
            if (!$oldKamus) {
                $oldKamus = DB::table('tbl_kamus_indikator')
                    ->where('indikator_id', $oldIndikator->id)
                    ->orderByDesc('id')
                    ->first();
            }

            $newKamusId = null;
            if ($oldKamus || $kamusOverrides !== null) {
                $base = $oldKamus ? (array) $oldKamus : [];
                unset(
                    $base['id'],
                    $base['created_at'],
                    $base['updated_at'],
                    $base['profil_verified_by'],
                    $base['profil_verified_at'],
                    $base['profil_verified_note']
                );

                $mergedKamus = array_merge($base, [
                    'profil_verified_by' => null,
                    'profil_verified_at' => null,
                    'profil_verified_note' => null,
                ], $kamusOverrides ?? [], [
                    'indikator_id' => $newIndikatorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                // Pastikan kategori_indikator (NOT NULL) selalu terisi bila clone dari indikator lama
                if (empty($mergedKamus['kategori_indikator'])) {
                    $mergedKamus['kategori_indikator'] = 'Prioritas Unit';
                }

                $newKamusId = DB::table('tbl_kamus_indikator')->insertGetId($mergedKamus);

                DB::table('tbl_indikator')
                    ->where('id', $newIndikatorId)
                    ->update(['kamus_indikator_id' => $newKamusId]);
            }

            // Ambil seluruh ID dalam lineage yang sama (root + versi-versi sebelumnya)
            $lineageIds = DB::table('tbl_indikator')
                ->where('id', $rootId)
                ->orWhere('root_indikator_id', $rootId)
                ->pluck('id')
                ->reject(fn ($id) => (int) $id === (int) $newIndikatorId)
                ->values()
                ->all();

            // Hapus pemetaan lineage lama HANYA pada periode target (periode lain seperti 2026 tidak disentuh!)
            // sehingga di periode target hanya ada 1 versi bersih tanpa duplikat / baris Non-Aktif hantu.
            if (!empty($lineageIds)) {
                DB::table('tbl_indikator_periode')
                    ->whereIn('indikator_id', $lineageIds)
                    ->where('periode_id', $targetPeriode->id)
                    ->delete();

                // Hanya nonaktifkan status_indikator global lineage lama bila mengedit periode yang sedang aktif.
                if ($isTargetActivePeriod) {
                    DB::table('tbl_indikator')
                        ->whereIn('id', $lineageIds)
                        ->update([
                            'status_indikator' => 'non-aktif',
                            'updated_at' => $now,
                        ]);
                }
            }

            // Daftarkan ID baru pada periode target
            DB::table('tbl_indikator_periode')->insert([
                'indikator_id' => $newIndikatorId,
                'periode_id' => $targetPeriode->id,
                'status' => $desiredPeriodeStatus,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return [
                'new_indikator_id' => $newIndikatorId,
                'new_kamus_id' => $newKamusId,
                'root_indikator_id' => $rootId,
            ];
        });
    }
}
