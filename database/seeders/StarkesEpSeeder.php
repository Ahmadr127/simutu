<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Seeder idempoten untuk 400 Elemen Penilaian (EP) Standar Akreditasi STARKES Kemenkes.
 * Lookup bab_id dilakukan berdasarkan kode bab (bukan hardcode ID) dan upsert per (bab_id, kode_ep).
 */
class StarkesEpSeeder extends Seeder
{
    public function run(): void
    {
        $jsonPath = database_path('seeders/data/starkes_ep.json');
        if (!file_exists($jsonPath)) {
            throw new RuntimeException("File data tidak ditemukan: {$jsonPath}");
        }

        $rows = json_decode((string) file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($rows) || empty($rows)) {
            throw new RuntimeException('Data starkes_ep.json kosong atau tidak valid.');
        }

        $babByKode = DB::table('tbl_starkes_bab')
            ->pluck('id', 'kode')
            ->mapWithKeys(fn ($id, $kode) => [strtoupper(trim((string) $kode)) => (int) $id])
            ->all();

        $now = now();
        $inserted = 0;
        $updated = 0;
        $skippedMissingBab = 0;

        DB::transaction(function () use ($rows, $babByKode, $now, &$inserted, &$updated, &$skippedMissingBab): void {
            foreach ($rows as $row) {
                $babKode = strtoupper(trim((string) ($row['bab_kode'] ?? '')));
                $babId = $babByKode[$babKode] ?? null;
                if (!$babId) {
                    $skippedMissingBab++;
                    continue;
                }

                $kodeEp = trim((string) ($row['kode_ep'] ?? ''));
                if ($kodeEp === '') {
                    continue;
                }

                $existing = DB::table('tbl_starkes_ep')
                    ->where('bab_id', $babId)
                    ->where('kode_ep', $kodeEp)
                    ->first(['id']);

                $payload = [
                    'elemen_penilaian' => (string) ($row['elemen_penilaian'] ?? ''),
                    'kode_metode'      => $row['kode_metode'] ?? null,
                    'bukti_regulasi'   => $row['bukti_regulasi'] ?? null,
                    'metode_audit'     => $row['metode_audit'] ?? null,
                    'opsi_skor'        => $row['opsi_skor'] ?? null,
                    'urutan'           => (int) ($row['urutan'] ?? 0),
                    'is_aktif'         => (bool) ($row['is_aktif'] ?? true),
                    'updated_at'       => $now,
                ];

                if ($existing) {
                    DB::table('tbl_starkes_ep')
                        ->where('id', $existing->id)
                        ->update($payload);
                    $updated++;
                } else {
                    DB::table('tbl_starkes_ep')->insert(array_merge($payload, [
                        'bab_id'     => $babId,
                        'kode_ep'    => $kodeEp,
                        'created_at' => $now,
                    ]));
                    $inserted++;
                }
            }
        });

        $this->command?->info("StarkesEpSeeder selesai: inserted={$inserted}, updated={$updated}, skipped_missing_bab={$skippedMissingBab}.");
    }
}
