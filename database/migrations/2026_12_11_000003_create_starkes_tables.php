<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Master 16 Bab STARKES
        if (!Schema::hasTable('tbl_starkes_bab')) {
            Schema::create('tbl_starkes_bab', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 20)->unique();
                $table->string('nama', 150);
                $table->string('kelompok', 100);
                $table->smallInteger('urutan')->default(0);
                $table->boolean('is_aktif')->default(true);
                $table->timestamps();

                $table->index(['is_aktif', 'urutan'], 'tbl_starkes_bab_aktif_urutan_idx');
            });
        }

        // 2. Master Elemen Penilaian (EP)
        if (!Schema::hasTable('tbl_starkes_ep')) {
            Schema::create('tbl_starkes_ep', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('bab_id');
                $table->string('kode_ep', 100);
                $table->text('elemen_penilaian');
                $table->string('kode_metode', 40)->nullable();
                $table->text('bukti_regulasi')->nullable();
                $table->text('metode_audit')->nullable();
                $table->string('opsi_skor', 20)->default('10-5-0');
                $table->integer('urutan')->default(0);
                $table->boolean('is_aktif')->default(true);
                $table->timestamps();

                $table->foreign('bab_id')
                    ->references('id')
                    ->on('tbl_starkes_bab')
                    ->onDelete('cascade');

                $table->unique(['bab_id', 'kode_ep'], 'tbl_starkes_ep_bab_kode_unique');
                $table->index(['bab_id', 'is_aktif', 'urutan'], 'tbl_starkes_ep_bab_aktif_urutan_idx');
            });
        }

        // 3. Hasil Penilaian & Tindak Lanjut per Periode
        if (!Schema::hasTable('tbl_starkes_penilaian')) {
            Schema::create('tbl_starkes_penilaian', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('periode_id');
                $table->unsignedBigInteger('ep_id');
                $table->unsignedBigInteger('unit_id')->nullable();
                $table->string('skor', 10)->nullable();
                $table->text('temuan')->nullable();
                $table->text('rekomendasi_rtl')->nullable();
                $table->string('pic', 150)->nullable();
                $table->date('target_selesai')->nullable();
                $table->string('status_tl', 20)->nullable();
                $table->unsignedBigInteger('dinilai_oleh')->nullable();
                $table->timestamp('dinilai_at')->nullable();
                $table->timestamps();

                $table->foreign('periode_id')
                    ->references('id')
                    ->on('tbl_periode')
                    ->onDelete('cascade');

                $table->foreign('ep_id')
                    ->references('id')
                    ->on('tbl_starkes_ep')
                    ->onDelete('cascade');

                $table->unique(['periode_id', 'ep_id'], 'tbl_starkes_penilaian_periode_ep_unique');
                $table->index(['periode_id', 'skor'], 'tbl_starkes_penilaian_periode_skor_idx');
                $table->index(['periode_id', 'status_tl'], 'tbl_starkes_penilaian_periode_status_idx');
            });
        }

        // 4. Konfigurasi Dinamis Ambang Warna Rapor STARKES (1 baris aktif)
        if (!Schema::hasTable('tbl_starkes_aturan')) {
            Schema::create('tbl_starkes_aturan', function (Blueprint $table) {
                $table->id();
                $table->decimal('batas_hijau', 5, 2)->default(90.00);
                $table->decimal('batas_kuning', 5, 2)->default(80.00);
                $table->string('label_hijau', 60)->default('Baik');
                $table->string('label_kuning', 60)->default('Perlu Pembinaan');
                $table->string('label_merah', 60)->default('Prioritas TL');
                $table->timestamps();
            });
        }

        $now = now();

        // Seed 16 Bab resmi STARKES Kemenkes (idempoten)
        $babs = [
            // Manajemen Rumah Sakit (MRS)
            ['kode' => 'TKRS',    'nama' => 'Tata Kelola Rumah Sakit',                      'kelompok' => 'MRS',     'urutan' => 1],
            ['kode' => 'KPS',     'nama' => 'Kualifikasi dan Pendidikan Staf',              'kelompok' => 'MRS',     'urutan' => 2],
            ['kode' => 'MFK',     'nama' => 'Manajemen Fasilitas dan Keselamatan',          'kelompok' => 'MRS',     'urutan' => 3],
            ['kode' => 'PMKP',    'nama' => 'Peningkatan Mutu dan Keselamatan Pasien',      'kelompok' => 'MRS',     'urutan' => 4],
            ['kode' => 'MRMIK',   'nama' => 'Manajemen Rekam Medik & Informasi Kesehatan',  'kelompok' => 'MRS',     'urutan' => 5],
            ['kode' => 'PPI',     'nama' => 'Pencegahan & Pengendalian Infeksi',            'kelompok' => 'MRS',     'urutan' => 6],
            ['kode' => 'PPK',     'nama' => 'Pendidikan Klinis',                            'kelompok' => 'MRS',     'urutan' => 7],
            // Pelayanan Berfokus pada Pasien (PBP)
            ['kode' => 'AKP',     'nama' => 'Akses dan Kontinuitas Pelayanan',              'kelompok' => 'PBP',     'urutan' => 8],
            ['kode' => 'HPK',     'nama' => 'Hak Pasien dan Keluarga',                      'kelompok' => 'PBP',     'urutan' => 9],
            ['kode' => 'PP',      'nama' => 'Pengkajian Pasien',                            'kelompok' => 'PBP',     'urutan' => 10],
            ['kode' => 'PAP',     'nama' => 'Pelayanan dan Asuhan Pasien',                  'kelompok' => 'PBP',     'urutan' => 11],
            ['kode' => 'PAB',     'nama' => 'Pelayanan Anestesi dan Bedah',                 'kelompok' => 'PBP',     'urutan' => 12],
            ['kode' => 'PKPO',    'nama' => 'Pelayanan Kefarmasian dan Penggunaan Obat',    'kelompok' => 'PBP',     'urutan' => 13],
            ['kode' => 'KE',      'nama' => 'Komunikasi dan Edukasi',                       'kelompok' => 'PBP',     'urutan' => 14],
            // Sasaran Keselamatan Pasien (SKP)
            ['kode' => 'SKP',     'nama' => 'Sasaran Keselamatan Pasien',                   'kelompok' => 'SKP',     'urutan' => 15],
            // Program Nasional (PROGNAS)
            ['kode' => 'PROGNAS', 'nama' => 'Program Nasional',                             'kelompok' => 'PROGNAS', 'urutan' => 16],
        ];

        foreach ($babs as $bab) {
            $exists = DB::table('tbl_starkes_bab')->where('kode', $bab['kode'])->exists();
            if (!$exists) {
                DB::table('tbl_starkes_bab')->insert([
                    'kode'       => $bab['kode'],
                    'nama'       => $bab['nama'],
                    'kelompok'   => $bab['kelompok'],
                    'urutan'     => $bab['urutan'],
                    'is_aktif'   => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Seed 1 baris default ambang batas rapor STARKES (idempoten)
        if (DB::table('tbl_starkes_aturan')->count() === 0) {
            DB::table('tbl_starkes_aturan')->insert([
                'batas_hijau'  => 90.00,
                'batas_kuning' => 80.00,
                'label_hijau'  => 'Baik',
                'label_kuning' => 'Perlu Pembinaan',
                'label_merah'  => 'Prioritas TL',
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
        }

        // Seed hak akses menu_key = 'starkes' untuk Administrator, Tim Mutu, Direktur, Manager, dan SPI (idempoten)
        if (Schema::hasTable('tbl_role') && Schema::hasTable('tbl_hak_akses')) {
            $roles = DB::table('tbl_role')->get(['id', 'nama_role']);
            foreach ($roles as $role) {
                $name = strtolower(trim((string) $role->nama_role));
                $isTargetRole = in_array($name, [
                    'administrator',
                    'admin',
                    'tim mutu',
                    'komite mutu',
                    'direktur',
                    'manager',
                    'manajer',
                    'spi',
                ], true)
                    || str_contains($name, 'tim mutu')
                    || str_contains($name, 'komite mutu')
                    || str_contains($name, 'direktur')
                    || str_contains($name, 'spi');

                if (!$isTargetRole) {
                    continue;
                }

                $roleId = (int) $role->id;
                $alreadyHas = DB::table('tbl_hak_akses')
                    ->where('role_id', $roleId)
                    ->where('menu_key', 'starkes')
                    ->exists();

                if (!$alreadyHas) {
                    DB::table('tbl_hak_akses')->insert([
                        'role_id'    => $roleId,
                        'menu_key'   => 'starkes',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                Cache::forget("role_permissions_{$roleId}");
            }
        }

        Cache::forget('starkes_aturan_config');
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_starkes_penilaian');
        Schema::dropIfExists('tbl_starkes_ep');
        Schema::dropIfExists('tbl_starkes_bab');
        Schema::dropIfExists('tbl_starkes_aturan');

        if (Schema::hasTable('tbl_hak_akses')) {
            $roleIds = DB::table('tbl_hak_akses')
                ->where('menu_key', 'starkes')
                ->pluck('role_id')
                ->unique()
                ->all();

            DB::table('tbl_hak_akses')->where('menu_key', 'starkes')->delete();

            foreach ($roleIds as $rid) {
                Cache::forget('role_permissions_' . (int) $rid);
            }
        }

        Cache::forget('starkes_aturan_config');
    }
};
