<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            !Schema::hasTable('tbl_budaya_dimensi')
            || !Schema::hasTable('tbl_budaya_sub_indikator')
            || !Schema::hasTable('tbl_budaya_survei')
            || !Schema::hasTable('tbl_budaya_survei_dimensi')
            || !Schema::hasTable('tbl_budaya_survei_sub')
        ) {
            return;
        }

        $now = now();

        // 1. Pastikan 5 Dimensi Utama tersedia dan terurut BK-01..BK-05
        $dimDefs = [
            'BK-01' => [
                'nama' => 'Budaya Keterbukaan',
                'nama_singkat' => 'Keterbukaan',
                'deskripsi' => 'Keterbukaan komunikasi, kerja sama dalam dan antar unit, persepsi keselamatan pasien, serta dukungan manajemen.',
                'urutan' => 1,
            ],
            'BK-02' => [
                'nama' => 'Budaya Keadilan',
                'nama_singkat' => 'Keadilan',
                'deskripsi' => 'Kecukupan ketenagaan (staffing) dan respon non-punitive terhadap kesalahan.',
                'urutan' => 2,
            ],
            'BK-03' => [
                'nama' => 'Budaya Pelaporan',
                'nama_singkat' => 'Pelaporan',
                'deskripsi' => 'Frekuensi dan konsistensi pelaporan insiden keselamatan pasien di seluruh unit.',
                'urutan' => 3,
            ],
            'BK-04' => [
                'nama' => 'Budaya Belajar',
                'nama_singkat' => 'Belajar',
                'deskripsi' => 'Pembelajaran organisasi berkelanjutan dan harapan staf terhadap sikap serta tindakan supervisor/manajer.',
                'urutan' => 4,
            ],
            'BK-05' => [
                'nama' => 'Budaya Informasi',
                'nama_singkat' => 'Informasi',
                'deskripsi' => 'Umpan balik dan komunikasi keselamatan pasien serta efektivitas serah terima & transisi pasien.',
                'urutan' => 5,
            ],
        ];

        $dimIdsByKode = [];
        foreach ($dimDefs as $kode => $meta) {
            DB::table('tbl_budaya_dimensi')->updateOrInsert(
                ['kode' => $kode],
                array_merge($meta, [
                    'is_aktif' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ])
            );
            $dimIdsByKode[$kode] = (int) DB::table('tbl_budaya_dimensi')->where('kode', $kode)->value('id');
        }

        // 2. Pastikan survei tahun 2024, 2025, 2026 tersedia
        $surveiIds = [];
        foreach ([2024, 2025, 2026] as $tahun) {
            $id = DB::table('tbl_budaya_survei')->where('tahun', $tahun)->value('id');
            if (!$id) {
                $id = DB::table('tbl_budaya_survei')->insertGetId([
                    'tahun' => $tahun,
                    'bulan_pelaksanaan' => 'Juli – Agustus ' . $tahun,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $surveiIds[$tahun] = (int) $id;
        }

        // 3. Sinkronkan 12 Sub-Indikator Resmi Survei RS Azra 2026 (nonaktifkan sub lama non-resmi tanpa hapus historis)
        $officialSubs = [
            // 1. Budaya Keterbukaan (5 sub-indikator -> rata-rata 2026 = 74.14%)
            ['kode' => 'BK-01.01', 'dim' => 'BK-01', 'urutan' => 1, 'nama' => 'Keterbukaan Komunikasi', 'scores' => [2026 => 78.10]],
            ['kode' => 'BK-01.02', 'dim' => 'BK-01', 'urutan' => 2, 'nama' => 'Kerjasama dalam Unit', 'scores' => [2026 => 90.10]],
            ['kode' => 'BK-01.03', 'dim' => 'BK-01', 'urutan' => 3, 'nama' => 'Kerjasama Antar Unit', 'scores' => [2026 => 72.00]],
            ['kode' => 'BK-01.04', 'dim' => 'BK-01', 'urutan' => 4, 'nama' => 'Persepsi Keseluruhan Keselamatan Pasien', 'scores' => [2026 => 49.80]],
            ['kode' => 'BK-01.05', 'dim' => 'BK-01', 'urutan' => 5, 'nama' => 'Dukungan Manajemen thd Upaya Keselamatan', 'scores' => [2026 => 80.70]],

            // 2. Budaya Keadilan (2 sub-indikator -> rata-rata 2026 = 54.85%)
            ['kode' => 'BK-02.01', 'dim' => 'BK-02', 'urutan' => 1, 'nama' => 'Staffing', 'scores' => [2026 => 45.90]],
            ['kode' => 'BK-02.02', 'dim' => 'BK-02', 'urutan' => 2, 'nama' => 'Respon Non-punitive thd Kesalahan', 'scores' => [2025 => 44.15, 2026 => 63.80]],

            // 3. Budaya Pelaporan (1 sub-indikator -> rata-rata 2026 = 68.80%)
            ['kode' => 'BK-03.01', 'dim' => 'BK-03', 'urutan' => 1, 'nama' => 'Frekuensi Pelaporan Kejadian', 'scores' => [2025 => 73.70, 2026 => 68.80]],

            // 4. Budaya Belajar (2 sub-indikator -> rata-rata 2026 = 82.15%)
            ['kode' => 'BK-04.01', 'dim' => 'BK-04', 'urutan' => 1, 'nama' => 'Pembelajaran Organisasi & Perbaikan Berkelanjutan', 'scores' => [2026 => 85.80]],
            ['kode' => 'BK-04.02', 'dim' => 'BK-04', 'urutan' => 2, 'nama' => 'Harapan Staf thd Sikap/Tindakan Supervisor-Manajer', 'scores' => [2025 => 67.40, 2026 => 78.50]],

            // 5. Budaya Informasi (2 sub-indikator -> rata-rata 2026 = 85.00%)
            ['kode' => 'BK-05.01', 'dim' => 'BK-05', 'urutan' => 1, 'nama' => 'Umpan Balik & Komunikasi Keselamatan Pasien', 'scores' => [2025 => 60.20, 2026 => 92.50]],
            ['kode' => 'BK-05.02', 'dim' => 'BK-05', 'urutan' => 2, 'nama' => 'Serah Terima & Transisi', 'scores' => [2026 => 77.50]],
        ];

        $officialCodes = array_column($officialSubs, 'kode');

        // Nonaktifkan sub-indikator lama di luar 12 daftar resmi (Zero Breaking Changes)
        DB::table('tbl_budaya_sub_indikator')
            ->whereNotIn('kode', $officialCodes)
            ->update(['is_aktif' => false, 'updated_at' => $now]);

        foreach ($officialSubs as $subDef) {
            $dimId = $dimIdsByKode[$subDef['dim']];
            DB::table('tbl_budaya_sub_indikator')->updateOrInsert(
                ['kode' => $subDef['kode']],
                [
                    'dimensi_id' => $dimId,
                    'nama' => $subDef['nama'],
                    'urutan' => $subDef['urutan'],
                    'is_aktif' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
            $subId = (int) DB::table('tbl_budaya_sub_indikator')->where('kode', $subDef['kode'])->value('id');

            // Hapus nilai lama/dummy pada tahun 2024..2026 agar kolom tanpa rincian tetap null (tampil —)
            DB::table('tbl_budaya_survei_sub')
                ->where('sub_indikator_id', $subId)
                ->whereIn('survei_id', array_values($surveiIds))
                ->delete();

            foreach ($subDef['scores'] as $yr => $skorVal) {
                DB::table('tbl_budaya_survei_sub')->insert([
                    'survei_id' => $surveiIds[$yr],
                    'sub_indikator_id' => $subId,
                    'skor' => $skorVal,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 4. Sinkronkan Skor 5 Dimensi (2024–2026) & Catatan Analisis Resmi 2026 pada tbl_budaya_survei_dimensi
        $dimScoresMatrix = [
            'BK-01' => [2024 => 60.44, 2025 => 73.00, 2026 => 74.14],
            'BK-02' => [2024 => 32.60, 2025 => 41.17, 2026 => 54.85],
            'BK-03' => [2024 => 53.70, 2025 => 73.70, 2026 => 68.80],
            'BK-04' => [2024 => 70.70, 2025 => 74.40, 2026 => 82.15],
            'BK-05' => [2024 => 53.30, 2025 => 67.40, 2026 => 85.00],
        ];

        $insights2026 = [
            'BK-01' => implode("\n", [
                'Persepsi keseluruhan tentang keselamatan pasien menjadi dimensi terlemah (49,8%), khususnya terkait tekanan kecepatan kerja yang dirasakan staf.',
                'Staf sudah nyaman menyampaikan pendapat dan bekerja sama efektif dalam unit (90,1%).',
                'Kerjasama antar unit (72,0%) masih perlu diperkuat, khususnya serah terima informasi antar unit.',
            ]),
            'BK-02' => implode("\n", [
                'Staffing tetap menjadi dimensi dengan skor terendah di seluruh survei — hanya 34,4% staf merasa jumlah SDM cukup menangani beban kerja.',
                'Respon non-punitif meningkat besar dari 44,15% menjadi 63,8% (72% staf merasa kesalahan difokuskan pada pembelajaran, bukan menyalahkan individu).',
                'Rata-rata budaya keadilan naik menjadi 54,85%, namun masih jauh di bawah standar ≥ 75%.',
            ]),
            'BK-03' => implode("\n", [
                'Lebih dari separuh responden (53,2%) tidak melaporkan satu pun insiden dalam 12 bulan terakhir.',
                'Frekuensi pelaporan sedikit menurun dibanding 2025 (73,7% → 68,8%), meski proporsi staf yang tidak pernah melapor membaik.',
                'Diperlukan penguatan sosialisasi dan kemudahan mekanisme pelaporan insiden, termasuk near-miss.',
            ]),
            'BK-04' => implode("\n", [
                'Unit secara rutin meninjau proses kerja (85,3%) dan mengevaluasi efektivitas perubahan keselamatan pasien (86,2%).',
                'Harapan staf terhadap dukungan supervisor/manajer melonjak dari 67,4% menjadi 78,5% (84,9% staf merasa masukan benar-benar dipertimbangkan).',
                'Tren 2025 → 2026 naik dari 74,4% menjadi 82,15% (kategori Tinggi).',
            ]),
            'BK-05' => implode("\n", [
                'Umpan balik & komunikasi melonjak drastis dari 60,2% menjadi 92,5% — peningkatan tertinggi di seluruh survei (95% staf mendiskusikan pencegahan kesalahan berulang; 92,7% diberi tahu perubahan pasca laporan).',
                'Serah terima shift membaik menjadi 77,5%.',
                'Skor tertinggi di antara seluruh kelompok budaya tahun 2026 (naik dari 67,4% di 2025 menjadi 85,0%).',
            ]),
        ];

        foreach ($dimScoresMatrix as $dimKode => $yearScores) {
            $dimId = $dimIdsByKode[$dimKode];
            foreach ($yearScores as $yr => $skorVal) {
                $existingRow = DB::table('tbl_budaya_survei_dimensi')
                    ->where('survei_id', $surveiIds[$yr])
                    ->where('dimensi_id', $dimId)
                    ->first();

                $updatePayload = [
                    'skor' => $skorVal,
                    'updated_at' => $now,
                ];
                if ($yr === 2026 && isset($insights2026[$dimKode])) {
                    $updatePayload['catatan'] = $insights2026[$dimKode];
                }

                if ($existingRow) {
                    DB::table('tbl_budaya_survei_dimensi')
                        ->where('id', $existingRow->id)
                        ->update($updatePayload);
                } else {
                    DB::table('tbl_budaya_survei_dimensi')->insert(array_merge([
                        'survei_id' => $surveiIds[$yr],
                        'dimensi_id' => $dimId,
                        'catatan' => null,
                        'created_at' => $now,
                    ], $updatePayload));
                }
            }
        }
    }

    public function down(): void
    {
        // Data synchronization migration — no destructive rollback.
    }
};
