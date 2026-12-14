<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        // 1. Perluas & tambah kolom additive pada tbl_ikp_grade_risiko
        if (Schema::hasTable('tbl_ikp_grade_risiko')) {
            if ($driver === 'pgsql') {
                DB::statement('ALTER TABLE tbl_ikp_grade_risiko ALTER COLUMN grade TYPE VARCHAR(30)');
                DB::statement('ALTER TABLE tbl_ikp_grade_risiko ALTER COLUMN label TYPE VARCHAR(50)');
                if (Schema::hasTable('tbl_ikp') && Schema::hasColumn('tbl_ikp', 'grade_risiko')) {
                    DB::statement('ALTER TABLE tbl_ikp ALTER COLUMN grade_risiko TYPE VARCHAR(30)');
                }
            }

            Schema::table('tbl_ikp_grade_risiko', function (Blueprint $table) {
                if (!Schema::hasColumn('tbl_ikp_grade_risiko', 'singkatan')) {
                    $table->string('singkatan', 15)->nullable()->after('label');
                }
                if (!Schema::hasColumn('tbl_ikp_grade_risiko', 'urutan')) {
                    $table->smallInteger('urutan')->default(0)->after('warna_hex');
                }
                if (!Schema::hasColumn('tbl_ikp_grade_risiko', 'is_aktif')) {
                    $table->boolean('is_aktif')->default(true)->after('urutan');
                }
            });

            $defaults = [
                'biru' => ['singkatan' => 'B', 'urutan' => 1, 'warna_hex' => '#2563eb'],
                'hijau' => ['singkatan' => 'H', 'urutan' => 2, 'warna_hex' => '#16a34a'],
                'kuning' => ['singkatan' => 'K', 'urutan' => 3, 'warna_hex' => '#eab308'],
                'merah' => ['singkatan' => 'M', 'urutan' => 4, 'warna_hex' => '#dc2626'],
            ];

            foreach ($defaults as $grade => $meta) {
                DB::table('tbl_ikp_grade_risiko')
                    ->where('grade', $grade)
                    ->whereNull('singkatan')
                    ->update([
                        'singkatan' => $meta['singkatan'],
                        'urutan' => $meta['urutan'],
                    ]);

                DB::table('tbl_ikp_grade_risiko')
                    ->where('grade', $grade)
                    ->where(function ($q) {
                        $q->whereNull('warna_hex')->orWhere('warna_hex', '');
                    })
                    ->update(['warna_hex' => $meta['warna_hex']]);
            }
        }

        // 2. Tabel Matriks Grading 5x5 IKP (Dampak 1..5 x Probabilitas 1..5)
        if (!Schema::hasTable('tbl_ikp_matriks_risiko')) {
            Schema::create('tbl_ikp_matriks_risiko', function (Blueprint $table) {
                $table->id();
                $table->smallInteger('dampak_skor');
                $table->smallInteger('probabilitas_skor');
                $table->string('grade', 30)->index();
                $table->timestamps();

                $table->unique(['dampak_skor', 'probabilitas_skor'], 'uq_ikp_matriks_dampak_prob');
            });

            // Seed awal 25 sel dari rentang skor tbl_ikp_grade_risiko yang ada (Zero Breaking Changes)
            $grades = Schema::hasTable('tbl_ikp_grade_risiko')
                ? DB::table('tbl_ikp_grade_risiko')->orderBy('skor_min')->get()
                : collect();

            $now = now();
            $rows = [];
            for ($d = 1; $d <= 5; $d++) {
                for ($p = 1; $p <= 5; $p++) {
                    $skor = $d * $p;
                    $matched = $grades->first(fn ($g) => $skor >= (int) $g->skor_min && $skor <= (int) $g->skor_max);
                    $gradeKey = $matched?->grade ?? ($skor <= 3 ? 'biru' : ($skor <= 6 ? 'hijau' : ($skor <= 12 ? 'kuning' : 'merah')));
                    $rows[] = [
                        'dampak_skor' => $d,
                        'probabilitas_skor' => $p,
                        'grade' => $gradeKey,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            DB::table('tbl_ikp_matriks_risiko')->insert($rows);
        }

        // 3. Kolom additive bulan_jadwal pada tbl_pelaporan_eksternal_master (untuk jadwal kustom triwulan)
        if (Schema::hasTable('tbl_pelaporan_eksternal_master') && !Schema::hasColumn('tbl_pelaporan_eksternal_master', 'bulan_jadwal')) {
            Schema::table('tbl_pelaporan_eksternal_master', function (Blueprint $table) use ($driver) {
                if ($driver === 'pgsql') {
                    $table->jsonb('bulan_jadwal')->nullable()->after('siklus');
                } else {
                    $table->json('bulan_jadwal')->nullable()->after('siklus');
                }
            });

            DB::table('tbl_pelaporan_eksternal_master')
                ->where('siklus', 'triwulan')
                ->whereNull('bulan_jadwal')
                ->update(['bulan_jadwal' => json_encode([1, 4, 7, 10])]);
        }

        // 4. Tabel Master Jenis Risiko untuk Usulan Risk Register
        if (!Schema::hasTable('tbl_master_jenis_risiko')) {
            Schema::create('tbl_master_jenis_risiko', function (Blueprint $table) {
                $table->id();
                $table->string('nama', 60)->unique();
                $table->text('keterangan')->nullable();
                $table->smallInteger('urutan')->default(0);
                $table->boolean('is_aktif')->default(true)->index();
                $table->timestamps();
            });

            $now = now();
            $seedJenis = [
                ['nama' => 'Strategis', 'urutan' => 1, 'keterangan' => 'Implementasi rencana strategis, rencana bisnis, terkait tujuan organisasi, penetapan strategi internal/eksternal berdampak langsung.'],
                ['nama' => 'Keuangan', 'urutan' => 2, 'keterangan' => 'Tekanan terhadap pendapatan & belanja organisasi, perubahan nilai uang, sistem simpan pinjam, klaim, dll.'],
                ['nama' => 'Kebijakan', 'urutan' => 3, 'keterangan' => 'Penetapan kebijakan organisasi baik internal maupun eksternal yang berdampak langsung.'],
                ['nama' => 'Kepatuhan', 'urutan' => 4, 'keterangan' => 'Kepatuhan terhadap hukum, peraturan perundang-undangan, dan ketentuan lain yang berlaku.'],
                ['nama' => 'Legal', 'urutan' => 5, 'keterangan' => 'Tuntutan hukum dari konsumen, pemasok, dll. terhadap organisasi.'],
                ['nama' => 'Fraud', 'urutan' => 6, 'keterangan' => 'Kecurangan yang disengaja oleh pihak internal yang merugikan keuangan negara atau organisasi.'],
                ['nama' => 'Reputasi', 'urutan' => 7, 'keterangan' => 'Penurunan nilai, citra (image) masyarakat, dan tingkat kepercayaan publik/pemangku kepentingan eksternal.'],
                ['nama' => 'Operasional', 'urutan' => 8, 'keterangan' => 'Penyediaan layanan, credentialing & staffing, klinis, parkir, laboratorium, radiologi, kegagalan proses internal/manusia/sistem, atau kejadian eksternal operasional.'],
            ];

            foreach ($seedJenis as &$row) {
                $row['is_aktif'] = true;
                $row['created_at'] = $now;
                $row['updated_at'] = $now;
            }
            unset($row);

            DB::table('tbl_master_jenis_risiko')->insert($seedJenis);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_master_jenis_risiko');
        Schema::dropIfExists('tbl_ikp_matriks_risiko');

        if (Schema::hasTable('tbl_pelaporan_eksternal_master') && Schema::hasColumn('tbl_pelaporan_eksternal_master', 'bulan_jadwal')) {
            Schema::table('tbl_pelaporan_eksternal_master', function (Blueprint $table) {
                $table->dropColumn('bulan_jadwal');
            });
        }

        if (Schema::hasTable('tbl_ikp_grade_risiko')) {
            Schema::table('tbl_ikp_grade_risiko', function (Blueprint $table) {
                $drop = [];
                foreach (['singkatan', 'urutan', 'is_aktif'] as $col) {
                    if (Schema::hasColumn('tbl_ikp_grade_risiko', $col)) {
                        $drop[] = $col;
                    }
                }
                if (!empty($drop)) {
                    $table->dropColumn($drop);
                }
            });
        }
    }
};
