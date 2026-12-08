<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_risk_registers')) {
            Schema::create('tbl_risk_registers', function (Blueprint $table) {
                $table->id();
                $table->string('kategori', 30)->index(); // tingkat_rs, tingkat_unit, ppi, k3
                $table->unsignedSmallInteger('tahun')->index();
                $table->unsignedBigInteger('unit_id')->nullable()->index();
                $table->text('pernyataan_risiko');
                $table->text('upaya_mitigasi');
                $table->text('keterangan_kendala')->nullable();
                $table->boolean('status_aktif')->default(true)->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->foreign('unit_id')->references('id')->on('tbl_unit')->nullOnDelete();
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('tbl_risk_monitorings')) {
            Schema::create('tbl_risk_monitorings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('risk_register_id')->index();
                $table->unsignedSmallInteger('tahun');
                $table->unsignedTinyInteger('bulan'); // 1..12
                $table->string('status_kejadian', 30)->default('tidak_ada_kejadian'); // tidak_ada_kejadian, ada_kejadian
                $table->text('evaluasi')->nullable();
                $table->text('rencana_tindak_lanjut')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['risk_register_id', 'tahun', 'bulan'], 'uq_risk_monitoring_period');
                $table->foreign('risk_register_id')->references('id')->on('tbl_risk_registers')->cascadeOnDelete();
                $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('tbl_risk_attachments')) {
            Schema::create('tbl_risk_attachments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('risk_register_id')->index();
                $table->unsignedBigInteger('monitoring_id')->nullable()->index();
                $table->string('jenis_dokumen', 30)->default('mitigasi'); // mitigasi, kejadian_rca, lainnya
                $table->string('file_name');
                $table->string('file_path');
                $table->unsignedBigInteger('file_size')->nullable();
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamps();

                $table->foreign('risk_register_id')->references('id')->on('tbl_risk_registers')->cascadeOnDelete();
                $table->foreign('monitoring_id')->references('id')->on('tbl_risk_monitorings')->nullOnDelete();
                $table->foreign('uploaded_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('tbl_risk_proposals')) {
            Schema::create('tbl_risk_proposals', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('tahun_usulan')->index();
                $table->unsignedBigInteger('unit_id')->nullable()->index();
                $table->string('judul_risiko', 255);
                $table->text('uraian_usulan');
                $table->string('file_name')->nullable();
                $table->string('file_path')->nullable();
                $table->string('status_usulan', 20)->default('diajukan')->index(); // diajukan, diterima, ditolak
                $table->text('catatan_mutu')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->foreign('unit_id')->references('id')->on('tbl_unit')->nullOnDelete();
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        // Berikan hak akses default menu manajemen_risiko (Admin role_id=1 otomatis lolos via CheckRoleAccess)
        $now = now();
        $roleIds = DB::table('tbl_role')->where('id', '!=', 1)->pluck('id');
        foreach ($roleIds as $roleId) {
            $exists = DB::table('tbl_hak_akses')
                ->where('role_id', $roleId)
                ->where('menu_key', 'manajemen_risiko')
                ->exists();
            if (!$exists) {
                DB::table('tbl_hak_akses')->insert([
                    'role_id' => $roleId,
                    'menu_key' => 'manajemen_risiko',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('tbl_hak_akses')->where('menu_key', 'manajemen_risiko')->delete();
        Schema::dropIfExists('tbl_risk_proposals');
        Schema::dropIfExists('tbl_risk_attachments');
        Schema::dropIfExists('tbl_risk_monitorings');
        Schema::dropIfExists('tbl_risk_registers');
    }
};
