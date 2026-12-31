<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Seeder idempoten untuk mengimpor indikator aktif Periode 2027 (+ kamus & mapping SPM 2027):
 * - Lookup periode_id 2027 secara dinamis via WHERE tahun = 2027 (tidak hardcode id=2).
 * - Mempertahankan Periode 2026 tetap 'aktif' dan Periode 2027 'non-aktif'.
 * - Untuk 14 indikator carry-over (#1–#13 INM & #105 Akuntansi): cocokkan by judul + unit_id,
 *   lalu tautkan ke tbl_indikator_periode 2027 tanpa mengubah record 2026.
 * - Untuk indikator baru 2027: insert dengan auto-ID baru (tidak bentrok dengan #130/#131/#132 prod)
 *   dan remap root_indikator_id ke ID indikator 2026 aktual di database target.
 * - Menyinkronkan tbl_spm_periode 2027 untuk seluruh SPM aktif eksisting.
 */
class ImportIndikator2027Seeder extends Seeder
{
    public function run(): void
    {
        $jsonPath = database_path('seeders/data/indikator_2027.json');
        if (!file_exists($jsonPath)) {
            throw new RuntimeException("File data tidak ditemukan: {$jsonPath}");
        }

        $items = json_decode((string) file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($items) || empty($items)) {
            throw new RuntimeException('Data indikator_2027.json kosong atau tidak valid.');
        }

        $now = now();
        $stats = [
            'linked_existing' => 0,
            'created_new'     => 0,
            'skipped_exists'  => 0,
            'root_remapped'   => 0,
            'spm_2027_linked' => 0,
        ];

        DB::transaction(function () use ($items, $now, &$stats): void {
            // 1. Lookup periode 2027 secara dinamis (di prod id=3, di lokal id=2)
            $periode2027 = DB::table('tbl_periode')
                ->where('tahun', 2027)
                ->orderBy('id')
                ->first();

            if (!$periode2027) {
                $p2027Id = (int) DB::table('tbl_periode')->insertGetId([
                    'nama_periode'    => 'Periode Mutu 2027',
                    'tahun'           => 2027,
                    'tanggal_mulai'   => '2027-01-01',
                    'tanggal_selesai' => '2027-12-31',
                    'deadline'        => null,
                    'status_deadline' => false,
                    'status'          => 'non-aktif',
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
            } else {
                $p2027Id = (int) $periode2027->id;
            }

            $periode2026 = DB::table('tbl_periode')
                ->where('tahun', 2026)
                ->orderBy('id')
                ->first();
            $p2026Id = $periode2026 ? (int) $periode2026->id : null;

            // Map nama_unit (lowercase) -> id
            $unitIdByName = [];
            foreach (DB::table('tbl_unit')->get(['id', 'nama_unit']) as $u) {
                $unitIdByName[strtolower(trim((string) $u->nama_unit))] = (int) $u->id;
            }

            foreach ($items as $item) {
                $nama = trim((string) ($item['nama_indikator'] ?? ''));
                $uName = trim((string) ($item['unit_name'] ?? ''));
                $unitId = $unitIdByName[strtolower($uName)] ?? null;
                if ($nama === '' || !$unitId) {
                    throw new RuntimeException("Unit '{$uName}' tidak ditemukan untuk indikator '{$nama}'.");
                }

                $mode = (string) ($item['mode'] ?? 'create_new');

                // Cek apakah sudah terpetakan aktif di Periode 2027 (kunci idempotensi)
                $alreadyIn2027 = DB::table('tbl_indikator_periode as ip')
                    ->join('tbl_indikator as i', 'i.id', '=', 'ip.indikator_id')
                    ->where('ip.periode_id', $p2027Id)
                    ->where('i.unit_id', $unitId)
                    ->whereRaw('LOWER(TRIM(i.nama_indikator)) = ?', [strtolower($nama)])
                    ->first(['ip.id as ip_id', 'ip.status', 'i.id as indikator_id']);

                if ($alreadyIn2027) {
                    if ($alreadyIn2027->status !== 'aktif') {
                        DB::table('tbl_indikator_periode')
                            ->where('id', $alreadyIn2027->ip_id)
                            ->update(['status' => 'aktif', 'updated_at' => $now]);
                    }
                    $stats['skipped_exists']++;
                    continue;
                }

                if ($mode === 'link_existing') {
                    $existingInd = $this->findIndicatorByNameAndUnit($nama, $unitId, $p2026Id);
                    if ($existingInd) {
                        $this->upsertIndikatorPeriode((int) $existingInd->id, $p2027Id, 'aktif', $now);
                        $stats['linked_existing']++;
                        continue;
                    }
                }

                // Resolve root_indikator_id ke ID indikator 2026 aktual di DB target
                $rootId = null;
                if (!empty($item['root_ref']) && is_array($item['root_ref'])) {
                    $rNama = trim((string) ($item['root_ref']['nama_indikator'] ?? ''));
                    $rUName = trim((string) ($item['root_ref']['unit_name'] ?? ''));
                    $rUid = $unitIdByName[strtolower($rUName)] ?? null;
                    if ($rNama !== '' && $rUid) {
                        $rootRow = $this->findIndicatorByNameAndUnit($rNama, $rUid, $p2026Id);
                        if ($rootRow) {
                            $rootId = (int) $rootRow->id;
                            $stats['root_remapped']++;
                        }
                    }
                }

                // Insert indikator baru 2027 dengan auto-ID baru (status_indikator='non-aktif' selama 2026 masih aktif)
                $newIndId = (int) DB::table('tbl_indikator')->insertGetId([
                    'root_indikator_id'  => $rootId,
                    'nama_indikator'     => $nama,
                    'nama_spk_mou'       => $item['nama_spk_mou'] ?? null,
                    'unit_id'            => $unitId,
                    'tipe_pengukuran'    => $item['tipe_pengukuran'] ?? 'persentase',
                    'arah_target'        => $item['arah_target'] ?? 'lebih_besar',
                    'target_indikator'   => $item['target_indikator'] ?? 0,
                    'target_min'         => $item['target_min'] ?? null,
                    'target_max'         => $item['target_max'] ?? null,
                    'status_indikator'   => 'non-aktif',
                    'kamus_indikator_id' => null,
                    'keterangan'         => $item['keterangan'] ?? null,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);

                // Insert kamus indikator terkait
                $kamus = $item['kamus'] ?? [];
                $newKamusId = (int) DB::table('tbl_kamus_indikator')->insertGetId([
                    'indikator_id'                => $newIndId,
                    'kategori_indikator'          => $kamus['kategori_indikator'] ?? 'Prioritas Unit',
                    'kategori_id'                 => $kamus['kategori_id'] ?? null,
                    'dimensi_mutu_id'             => $kamus['dimensi_mutu_id'] ?? null,
                    'dasar_pemikiran'             => $kamus['dasar_pemikiran'] ?? null,
                    'tujuan'                      => $kamus['tujuan'] ?? null,
                    'definisi_operasional'        => $kamus['definisi_operasional'] ?? null,
                    'jenis_indikator_id'          => $kamus['jenis_indikator_id'] ?? null,
                    'satuan_pengukuran'           => $kamus['satuan_pengukuran'] ?? null,
                    'numerator'                   => $kamus['numerator'] ?? null,
                    'denominator'                 => $kamus['denominator'] ?? null,
                    'target_pencapaian'           => $kamus['target_pencapaian'] ?? null,
                    'kriteria_inklusi'            => $kamus['kriteria_inklusi'] ?? null,
                    'kriteria_eksklusi'           => $kamus['kriteria_eksklusi'] ?? null,
                    'formula'                     => $kamus['formula'] ?? null,
                    'metode_pengumpulan_data'     => $kamus['metode_pengumpulan_data'] ?? null,
                    'sumber_data'                 => $kamus['sumber_data'] ?? null,
                    'instrumen_pengambilan_data'  => $kamus['instrumen_pengambilan_data'] ?? null,
                    'populasi'                    => $kamus['populasi'] ?? null,
                    'sampel'                      => $kamus['sampel'] ?? null,
                    'periode_pengumpulan_data_id' => $kamus['periode_pengumpulan_data_id'] ?? null,
                    'periode_analisis_data_id'    => $kamus['periode_analisis_data_id'] ?? null,
                    'penyajian_data_id'           => $kamus['penyajian_data_id'] ?? null,
                    'penanggung_jawab'            => $kamus['penanggung_jawab'] ?? null,
                    'created_at'                  => $now,
                    'updated_at'                  => $now,
                ]);

                DB::table('tbl_indikator')
                    ->where('id', $newIndId)
                    ->update(['kamus_indikator_id' => $newKamusId, 'updated_at' => $now]);

                $this->upsertIndikatorPeriode($newIndId, $p2027Id, 'aktif', $now);
                $stats['created_new']++;
            }

            // 2. Sinkronkan tbl_spm_periode 2027 untuk seluruh SPM aktif eksisting (idempoten)
            // Kecualikan induk CoW yang sudah memiliki versi anak (root_spm_id) aktif di Periode 2027 (mis. #45 BBLR & #94 Jenazah)
            $cowParentIdsIn2027 = DB::table('tbl_spm as child')
                ->join('tbl_spm_periode as sp', function ($j) use ($p2027Id) {
                    $j->on('sp.spm_id', '=', 'child.id')
                        ->where('sp.periode_id', '=', $p2027Id)
                        ->where('sp.status', '=', 'aktif');
                })
                ->whereNotNull('child.root_spm_id')
                ->pluck('child.root_spm_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $allSpmQuery = DB::table('tbl_spm')
                ->where('status_spm', 'aktif')
                ->orderBy('id');

            if (!empty($cowParentIdsIn2027)) {
                $allSpmQuery->whereNotIn('id', $cowParentIdsIn2027);
            }

            $allSpmIds = $allSpmQuery
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            foreach ($allSpmIds as $spmId) {
                $existingSp = DB::table('tbl_spm_periode')
                    ->where('spm_id', $spmId)
                    ->where('periode_id', $p2027Id)
                    ->first(['id', 'status']);

                if (!$existingSp) {
                    DB::table('tbl_spm_periode')->insert([
                        'spm_id'     => $spmId,
                        'periode_id' => $p2027Id,
                        'status'     => 'aktif',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $stats['spm_2027_linked']++;
                } elseif ($existingSp->status !== 'aktif') {
                    DB::table('tbl_spm_periode')
                        ->where('id', $existingSp->id)
                        ->update(['status' => 'aktif', 'updated_at' => $now]);
                }
            }
        });

        $this->command?->info(
            'ImportIndikator2027Seeder selesai: '
            . collect($stats)->map(fn ($v, $k) => "{$k}={$v}")->implode(', ')
        );
    }

    private function findIndicatorByNameAndUnit(string $nama, int $unitId, ?int $preferPeriodeId): ?object
    {
        if ($preferPeriodeId !== null) {
            $inPeriode = DB::table('tbl_indikator as i')
                ->join('tbl_indikator_periode as ip', function ($j) use ($preferPeriodeId) {
                    $j->on('ip.indikator_id', '=', 'i.id')
                        ->where('ip.periode_id', '=', $preferPeriodeId);
                })
                ->where('i.unit_id', $unitId)
                ->whereRaw('LOWER(TRIM(i.nama_indikator)) = ?', [strtolower(trim($nama))])
                ->orderBy('i.id')
                ->first(['i.id', 'i.nama_indikator', 'i.unit_id']);
            if ($inPeriode) {
                return $inPeriode;
            }
        }

        return DB::table('tbl_indikator')
            ->where('unit_id', $unitId)
            ->whereRaw('LOWER(TRIM(nama_indikator)) = ?', [strtolower(trim($nama))])
            ->orderBy('id')
            ->first(['id', 'nama_indikator', 'unit_id']);
    }

    private function upsertIndikatorPeriode(int $indikatorId, int $periodeId, string $status, $now): void
    {
        $existing = DB::table('tbl_indikator_periode')
            ->where('indikator_id', $indikatorId)
            ->where('periode_id', $periodeId)
            ->first(['id']);

        if ($existing) {
            DB::table('tbl_indikator_periode')
                ->where('id', $existing->id)
                ->update(['status' => $status, 'updated_at' => $now]);
        } else {
            DB::table('tbl_indikator_periode')->insert([
                'indikator_id' => $indikatorId,
                'periode_id'   => $periodeId,
                'status'       => $status,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
        }
    }
}
