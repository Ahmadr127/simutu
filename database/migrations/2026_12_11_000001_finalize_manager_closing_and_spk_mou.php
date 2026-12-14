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
        // 1. Tabel Closing Bulanan Periode (tbl_periode_closing)
        if (!Schema::hasTable('tbl_periode_closing')) {
            Schema::create('tbl_periode_closing', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('periode_id');
                $table->smallInteger('bulan');
                $table->boolean('is_closed')->default(false);
                $table->timestamp('closed_at')->nullable();
                $table->unsignedBigInteger('closed_by')->nullable();
                $table->timestamp('reopened_at')->nullable();
                $table->unsignedBigInteger('reopened_by')->nullable();
                $table->text('catatan')->nullable();
                $table->timestamps();

                $table->foreign('periode_id')
                    ->references('id')
                    ->on('tbl_periode')
                    ->onDelete('cascade');

                $table->unique(['periode_id', 'bulan'], 'tbl_periode_closing_periode_bulan_unique');
                $table->index(['periode_id', 'is_closed'], 'tbl_periode_closing_periode_closed_idx');
            });
        }

        // 2. Kolom khusus Nama SPK / MoU / Mitra Vendor pada tbl_indikator
        if (Schema::hasTable('tbl_indikator') && !Schema::hasColumn('tbl_indikator', 'nama_spk_mou')) {
            Schema::table('tbl_indikator', function (Blueprint $table) {
                $table->string('nama_spk_mou', 255)->nullable();
            });
        }

        // 3. Seed idempoten Role 'Manager' (SOTK Baru) & hak akses default pada tbl_hak_akses
        if (Schema::hasTable('tbl_role')) {
            $now = now();
            $existing = DB::table('tbl_role')
                ->whereRaw('LOWER(TRIM(nama_role)) = ?', ['manager'])
                ->first();

            if ($existing) {
                $managerRoleId = (int) $existing->id;
            } else {
                $managerRoleId = (int) DB::table('tbl_role')->insertGetId([
                    'nama_role' => 'Manager',
                    'deskripsi_role' => 'Manajer bidang / unit kerja dengan akses pemantauan dashboard serta modul mutu, IKP, manajemen risiko, pelaporan eksternal, audit SPI, dan budaya keselamatan',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if (Schema::hasTable('tbl_hak_akses') && $managerRoleId > 0) {
                $defaultMenuKeys = [
                    'dashboard',
                    'master_indikator',
                    'kamus_indikator',
                    'laporan_analis',
                    'laporan_validator',
                    'analisa_data',
                    'pdsa',
                    'ikp',
                    'manajemen_risiko',
                    'pelaporan_eksternal',
                    'audit_spi',
                    'budaya_keselamatan',
                ];

                $existingKeys = DB::table('tbl_hak_akses')
                    ->where('role_id', $managerRoleId)
                    ->pluck('menu_key')
                    ->all();

                $toInsert = [];
                foreach ($defaultMenuKeys as $key) {
                    if (!in_array($key, $existingKeys, true)) {
                        $toInsert[] = [
                            'role_id' => $managerRoleId,
                            'menu_key' => $key,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                if (!empty($toInsert)) {
                    DB::table('tbl_hak_akses')->insert($toInsert);
                }

                Cache::forget("role_permissions_{$managerRoleId}");
            }

            Cache::forget('master_roles_by_id');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tbl_indikator') && Schema::hasColumn('tbl_indikator', 'nama_spk_mou')) {
            Schema::table('tbl_indikator', function (Blueprint $table) {
                $table->dropColumn('nama_spk_mou');
            });
        }

        Schema::dropIfExists('tbl_periode_closing');
    }
};
