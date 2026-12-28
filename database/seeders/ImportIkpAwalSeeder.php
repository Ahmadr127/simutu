<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Seeder idempoten untuk menyalin data IKP asli RS Azra (kasus terapi TENS)
 * dari database/seeders/data/ikp_awal.json tanpa memaksa ID lama.
 *
 * Catatan penomoran:
 * - tbl_ikp tidak memiliki kolom fisik nomor_laporan; nomor laporan dihasilkan
 *   dinamis oleh Ikp::nomorLaporan() dari primary key (id) + tahun tgl_waktu_insiden.
 * - Menggunakan auto-increment memastikan tidak pernah terjadi bentrok nomor laporan
 *   saat user menginput laporan IKP baru di tahun 2026 maupun 2027.
 */
class ImportIkpAwalSeeder extends Seeder
{
    public function run(): void
    {
        $jsonPath = database_path('seeders/data/ikp_awal.json');
        if (!file_exists($jsonPath)) {
            throw new RuntimeException("File data tidak ditemukan: {$jsonPath}");
        }

        $payload = json_decode((string) file_get_contents($jsonPath), true);
        if (!is_array($payload) || !isset($payload['records']) || !is_array($payload['records'])) {
            throw new RuntimeException("Format JSON tidak valid pada {$jsonPath}");
        }

        $inserted = 0;
        $skipped = 0;
        $details = [];

        DB::transaction(function () use ($payload, &$inserted, &$skipped, &$details) {
            $validColumns = array_flip(Schema::getColumnListing('tbl_ikp'));
            $fallbackUserId = $this->resolveFallbackUserId();

            foreach ($payload['records'] as $rec) {
                $attrs = $rec['attributes'] ?? [];
                $insiden = (string) ($attrs['insiden'] ?? '');
                $tglInsiden = (string) ($attrs['tgl_waktu_insiden'] ?? '');
                $sourceNomor = (string) ($rec['source_nomor_laporan'] ?? '');

                if ($insiden === '' || $tglInsiden === '') {
                    throw new RuntimeException('Data IKP pada ikp_awal.json tidak memiliki insiden atau tgl_waktu_insiden.');
                }

                // Kunci idempotensi: cocokkan insiden + tgl_waktu_insiden (atau metadata nomor laporan sumber di just_culture_data)
                $existing = DB::table('tbl_ikp')
                    ->where(function ($q) use ($insiden, $tglInsiden, $sourceNomor) {
                        $q->where(function ($sub) use ($insiden, $tglInsiden) {
                            $sub->where('insiden', $insiden)
                                ->where('tgl_waktu_insiden', $tglInsiden);
                        });
                        if ($sourceNomor !== '') {
                            $q->orWhereRaw("just_culture_data->>'nomor_laporan' = ?", [$sourceNomor]);
                        }
                    })
                    ->first(['id', 'tgl_waktu_insiden']);

                if ($existing) {
                    $skipped++;
                    $year = substr((string) ($existing->tgl_waktu_insiden ?? '2026'), 0, 4);
                    $existingNomor = 'IKP-' . str_pad((string) $existing->id, 4, '0', STR_PAD_LEFT) . '/' . $year;
                    $details[] = "SKIP (sudah ada sebagai id={$existing->id} / {$existingNomor}): {$insiden}";
                    continue;
                }

                // Resolve unit_id secara aman (kode_unit -> nama_unit)
                $unitId = $this->resolveUnitId($rec['unit_lookup'] ?? null);
                if (!$unitId) {
                    throw new RuntimeException('Gagal resolve unit_id untuk IKP: ' . json_encode($rec['unit_lookup'] ?? null));
                }

                // Resolve seluruh kolom user berdasarkan username (tanpa hardcode ID)
                $userLookups = $rec['user_lookups'] ?? [];
                $resolvedUsers = [];
                foreach (['created_by', 'updated_by', 'rekomendasi_updated_by', 'just_culture_updated_by', 'ditugaskan_by', 'selesai_by'] as $col) {
                    $uname = $userLookups[$col] ?? null;
                    if ($uname !== null && $uname !== '') {
                        $resolvedUsers[$col] = $this->resolveUserIdByUsername((string) $uname, $fallbackUserId);
                    } else {
                        $resolvedUsers[$col] = null;
                    }
                }

                // Siapkan payload insert (hanya kolom yang ada di tbl_ikp, TANPA memaksa id)
                $insertRow = [];
                foreach ($attrs as $col => $val) {
                    if ($col === 'id' || !isset($validColumns[$col])) {
                        continue;
                    }
                    if ($col === 'just_culture_data' && is_array($val)) {
                        $insertRow[$col] = json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    } else {
                        $insertRow[$col] = $val;
                    }
                }

                $insertRow['unit_id'] = $unitId;
                foreach ($resolvedUsers as $col => $uid) {
                    if (isset($validColumns[$col])) {
                        $insertRow[$col] = $uid;
                    }
                }

                $newIkpId = (int) DB::table('tbl_ikp')->insertGetId($insertRow);
                $year = substr($tglInsiden, 0, 4) ?: date('Y');
                $newNomor = 'IKP-' . str_pad((string) $newIkpId, 4, '0', STR_PAD_LEFT) . '/' . $year;

                // Sinkronkan nomor_laporan di dalam just_culture_data agar seragam dengan nomor laporan baru
                if (isset($attrs['just_culture_data']) && is_array($attrs['just_culture_data'])) {
                    $jc = $attrs['just_culture_data'];
                    $jc['nomor_laporan'] = $newNomor;
                    DB::table('tbl_ikp')
                        ->where('id', $newIkpId)
                        ->update([
                            'just_culture_data' => json_encode($jc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        ]);
                }

                // Insert anak-anak relasi (tautkan ke $newIkpId)
                $opsiCount = 0;
                foreach ($rec['opsi_pilihan'] ?? [] as $op) {
                    DB::table('tbl_ikp_opsi_pilihan')->insert([
                        'ikp_id' => $newIkpId,
                        'field' => $op['field'],
                        'opsi_kode' => $op['opsi_kode'],
                        'created_at' => $op['created_at'] ?? now(),
                        'updated_at' => $op['updated_at'] ?? now(),
                    ]);
                    $opsiCount++;
                }

                $faktorCount = 0;
                foreach ($rec['faktor_pilihan'] ?? [] as $fp) {
                    DB::table('tbl_ikp_faktor_pilihan')->insert([
                        'ikp_id' => $newIkpId,
                        'faktor_kode' => $fp['faktor_kode'],
                        'created_at' => $fp['created_at'] ?? now(),
                        'updated_at' => $fp['updated_at'] ?? now(),
                    ]);
                    $faktorCount++;
                }

                $checklistCount = 0;
                foreach ($rec['checklist_pilihan'] ?? [] as $cp) {
                    DB::table('tbl_ikp_checklist_pilihan')->insert([
                        'ikp_id' => $newIkpId,
                        'field' => $cp['field'],
                        'checklist_kode' => $cp['checklist_kode'],
                        'created_at' => $cp['created_at'] ?? now(),
                        'updated_at' => $cp['updated_at'] ?? now(),
                    ]);
                    $checklistCount++;
                }

                $inserted++;
                $details[] = "INSERT id={$newIkpId} ({$newNomor}, asal {$sourceNomor}) | opsi={$opsiCount}, faktor={$faktorCount}, checklist={$checklistCount}: {$insiden}";
            }
        });

        if ($this->command) {
            $this->command->info("ImportIkpAwalSeeder selesai: inserted={$inserted}, skipped={$skipped}");
            foreach ($details as $line) {
                $this->command->line("  - {$line}");
            }
        }
    }

    private function resolveUnitId(?array $lookup): ?int
    {
        if (!$lookup) {
            return null;
        }

        if (!empty($lookup['kode_unit'])) {
            $id = DB::table('tbl_unit')->where('kode_unit', $lookup['kode_unit'])->value('id');
            if ($id) {
                return (int) $id;
            }
        }

        if (!empty($lookup['nama_unit'])) {
            $id = DB::table('tbl_unit')
                ->whereRaw('LOWER(TRIM(nama_unit)) = ?', [strtolower(trim((string) $lookup['nama_unit']))])
                ->value('id');
            if ($id) {
                return (int) $id;
            }
        }

        return null;
    }

    private function resolveUserIdByUsername(string $username, ?int $fallbackId): ?int
    {
        $id = DB::table('users')
            ->whereRaw('LOWER(TRIM(username)) = ?', [strtolower(trim($username))])
            ->value('id');

        return $id ? (int) $id : $fallbackId;
    }

    private function resolveFallbackUserId(): ?int
    {
        $id = DB::table('users')->where('role_id', 2)->orderBy('id')->value('id')
            ?? DB::table('users')->where('role_id', 1)->orderBy('id')->value('id')
            ?? DB::table('users')->orderBy('id')->value('id');

        return $id ? (int) $id : null;
    }
}
