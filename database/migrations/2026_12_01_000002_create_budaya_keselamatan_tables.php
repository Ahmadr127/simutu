<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_budaya_dimensi')) {
            Schema::create('tbl_budaya_dimensi', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 30)->unique();
                $table->string('nama', 150);
                $table->string('nama_singkat', 80);
                $table->text('deskripsi')->nullable();
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->boolean('is_aktif')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tbl_budaya_sub_indikator')) {
            Schema::create('tbl_budaya_sub_indikator', function (Blueprint $table) {
                $table->id();
                $table->foreignId('dimensi_id')
                    ->constrained('tbl_budaya_dimensi')
                    ->cascadeOnDelete();
                $table->string('kode', 40)->unique();
                $table->string('nama', 200);
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->boolean('is_aktif')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tbl_budaya_survei')) {
            Schema::create('tbl_budaya_survei', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('tahun')->unique();
                $table->string('bulan_pelaksanaan', 60)->nullable();
                $table->unsignedInteger('jumlah_responden')->nullable();
                $table->text('catatan_tindak_lanjut')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tbl_budaya_survei_dimensi')) {
            Schema::create('tbl_budaya_survei_dimensi', function (Blueprint $table) {
                $table->id();
                $table->foreignId('survei_id')
                    ->constrained('tbl_budaya_survei')
                    ->cascadeOnDelete();
                $table->foreignId('dimensi_id')
                    ->constrained('tbl_budaya_dimensi')
                    ->cascadeOnDelete();
                $table->decimal('skor', 5, 2)->default(0);
                $table->text('catatan')->nullable();
                $table->timestamps();

                $table->unique(['survei_id', 'dimensi_id'], 'uq_budaya_survei_dimensi');
            });
        }

        if (!Schema::hasTable('tbl_budaya_survei_sub')) {
            Schema::create('tbl_budaya_survei_sub', function (Blueprint $table) {
                $table->id();
                $table->foreignId('survei_id')
                    ->constrained('tbl_budaya_survei')
                    ->cascadeOnDelete();
                $table->foreignId('sub_indikator_id')
                    ->constrained('tbl_budaya_sub_indikator')
                    ->cascadeOnDelete();
                $table->decimal('skor', 5, 2)->default(0);
                $table->timestamps();

                $table->unique(['survei_id', 'sub_indikator_id'], 'uq_budaya_survei_sub');
            });
        }

        // Hak akses default menu budaya_keselamatan untuk role non-superadmin
        $now = now();
        $roleIds = DB::table('tbl_role')->where('id', '!=', 1)->pluck('id');
        foreach ($roleIds as $roleId) {
            $exists = DB::table('tbl_hak_akses')
                ->where('role_id', $roleId)
                ->where('menu_key', 'budaya_keselamatan')
                ->exists();
            if (!$exists) {
                DB::table('tbl_hak_akses')->insert([
                    'role_id' => $roleId,
                    'menu_key' => 'budaya_keselamatan',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('tbl_hak_akses')->where('menu_key', 'budaya_keselamatan')->delete();
        Schema::dropIfExists('tbl_budaya_survei_sub');
        Schema::dropIfExists('tbl_budaya_survei_dimensi');
        Schema::dropIfExists('tbl_budaya_survei');
        Schema::dropIfExists('tbl_budaya_sub_indikator');
        Schema::dropIfExists('tbl_budaya_dimensi');
    }
};
