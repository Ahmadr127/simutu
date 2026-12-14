<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // 1. Sinkronkan Master Probabilitas (Level 1..5) sesuai standar Permenkes
        if (Schema::hasTable('tbl_ikp_probabilitas')) {
            $probabilitas = [
                1 => ['kategori' => 'Sangat Jarang', 'keterangan_frekuensi' => 'Dapat terjadi dalam lebih dari 5 tahun'],
                2 => ['kategori' => 'Jarang', 'keterangan_frekuensi' => 'Dapat terjadi dalam 2 – 5 tahun'],
                3 => ['kategori' => 'Mungkin', 'keterangan_frekuensi' => 'Dapat terjadi tiap 1 – 2 tahun'],
                4 => ['kategori' => 'Sering', 'keterangan_frekuensi' => 'Dapat terjadi beberapa kali dalam setahun'],
                5 => ['kategori' => 'Sangat Sering', 'keterangan_frekuensi' => 'Terjadi dalam minggu / bulan'],
            ];

            foreach ($probabilitas as $skor => $meta) {
                DB::table('tbl_ikp_probabilitas')
                    ->where('skor', $skor)
                    ->update([
                        'kategori' => $meta['kategori'],
                        'keterangan_frekuensi' => $meta['keterangan_frekuensi'],
                        'updated_at' => $now,
                    ]);
            }
        }

        // 2. Sinkronkan Master Dampak Klinis (Level 1..5) sesuai standar Permenkes
        if (Schema::hasTable('tbl_ikp_dampak')) {
            $dampak = [
                1 => ['kategori' => 'Insignificant', 'definisi' => 'Tidak ada cedera'],
                2 => ['kategori' => 'Minor', 'definisi' => 'Cedera ringan; dapat diatasi dengan pertolongan pertama'],
                3 => ['kategori' => 'Moderate', 'definisi' => 'Cedera sedang; berkurangnya fungsi motorik/sensorik/psikologis/intelektual secara reversibel tidak berhubungan dengan penyakit mendasari; memperpanjang perawatan'],
                4 => ['kategori' => 'Major', 'definisi' => 'Cedera luas/berat; kehilangan fungsi utama permanen/irreversibel tidak berhubungan dengan penyakit mendasari'],
                5 => ['kategori' => 'Catastrophic', 'definisi' => 'Kematian yang tidak berhubungan dengan perjalanan penyakit yang mendasarinya'],
            ];

            foreach ($dampak as $skor => $meta) {
                DB::table('tbl_ikp_dampak')
                    ->where('skor', $skor)
                    ->update([
                        'kategori' => $meta['kategori'],
                        'definisi' => $meta['definisi'],
                        'updated_at' => $now,
                    ]);
            }
        }

        // 3. Sinkronkan 4 Pita Risiko Resmi & Keterangan Tindakan Permenkes
        if (Schema::hasTable('tbl_ikp_grade_risiko')) {
            $grades = [
                'biru' => [
                    'label' => 'Biru (Low)',
                    'singkatan' => 'L',
                    'warna_hex' => '#2563eb',
                    'urutan' => 1,
                    'tindak_lanjut' => 'Risiko rendah: investigasi sederhana oleh atasan langsung unit; target selesai sekitar 1 minggu',
                ],
                'hijau' => [
                    'label' => 'Hijau (Moderate)',
                    'singkatan' => 'M',
                    'warna_hex' => '#16a34a',
                    'urutan' => 2,
                    'tindak_lanjut' => 'Risiko moderat: investigasi sederhana oleh atasan langsung unit; target selesai sekitar 2 minggu',
                ],
                'kuning' => [
                    'label' => 'Kuning (High)',
                    'singkatan' => 'H',
                    'warna_hex' => '#eab308',
                    'urutan' => 3,
                    'tindak_lanjut' => 'Risiko tinggi: investigasi komprehensif / RCA oleh Tim KP di fasyankes; target selesai sekitar 45 hari',
                ],
                'merah' => [
                    'label' => 'Merah (Extreme)',
                    'singkatan' => 'E',
                    'warna_hex' => '#dc2626',
                    'urutan' => 4,
                    'tindak_lanjut' => 'Risiko ekstrem: investigasi komprehensif / RCA oleh Tim KP di fasyankes; target selesai sekitar 45 hari',
                ],
            ];

            foreach ($grades as $gradeKey => $meta) {
                $exists = DB::table('tbl_ikp_grade_risiko')->where('grade', $gradeKey)->exists();
                if ($exists) {
                    DB::table('tbl_ikp_grade_risiko')
                        ->where('grade', $gradeKey)
                        ->update([
                            'label' => $meta['label'],
                            'singkatan' => $meta['singkatan'],
                            'warna_hex' => $meta['warna_hex'],
                            'urutan' => $meta['urutan'],
                            'tindak_lanjut' => $meta['tindak_lanjut'],
                            'is_aktif' => true,
                            'updated_at' => $now,
                        ]);
                } else {
                    DB::table('tbl_ikp_grade_risiko')->insert([
                        'grade' => $gradeKey,
                        'label' => $meta['label'],
                        'singkatan' => $meta['singkatan'],
                        'skor_min' => 1,
                        'skor_max' => 25,
                        'warna_hex' => $meta['warna_hex'],
                        'urutan' => $meta['urutan'],
                        'tindak_lanjut' => $meta['tindak_lanjut'],
                        'is_aktif' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // 4. Seed 25 Sel Matriks Grading 5x5 Resmi Permenkes: [probabilitas][dampak] => grade
        if (Schema::hasTable('tbl_ikp_matriks_risiko')) {
            $permenkesMatrix = [
                5 => [1 => 'hijau', 2 => 'hijau', 3 => 'kuning', 4 => 'merah',  5 => 'merah'],
                4 => [1 => 'hijau', 2 => 'hijau', 3 => 'kuning', 4 => 'merah',  5 => 'merah'],
                3 => [1 => 'biru',  2 => 'hijau', 3 => 'kuning', 4 => 'merah',  5 => 'merah'],
                2 => [1 => 'biru',  2 => 'biru',  3 => 'hijau',  4 => 'kuning', 5 => 'merah'],
                1 => [1 => 'biru',  2 => 'biru',  3 => 'hijau',  4 => 'kuning', 5 => 'merah'],
            ];

            foreach ($permenkesMatrix as $prob => $dampakMap) {
                foreach ($dampakMap as $dampak => $gradeKey) {
                    DB::table('tbl_ikp_matriks_risiko')->updateOrInsert(
                        [
                            'dampak_skor' => $dampak,
                            'probabilitas_skor' => $prob,
                        ],
                        [
                            'grade' => $gradeKey,
                            'updated_at' => $now,
                            'created_at' => $now,
                        ]
                    );
                }
            }
        }

        // 5. Sinkronisasi Deadline Master Pelaporan Eksternal: 10 untuk laporan rutin, 30 khusus IKP
        if (Schema::hasTable('tbl_pelaporan_eksternal_master')) {
            DB::table('tbl_pelaporan_eksternal_master')
                ->whereRaw("UPPER(kode) != 'IKP'")
                ->update([
                    'deadline_tanggal' => 10,
                    'updated_at' => $now,
                ]);

            DB::table('tbl_pelaporan_eksternal_master')
                ->whereRaw("UPPER(kode) = 'IKP'")
                ->update([
                    'deadline_tanggal' => 30,
                    'updated_at' => $now,
                ]);
        }
    }

    public function down(): void
    {
        // Data synchronization migration — no destructive rollback.
    }
};
