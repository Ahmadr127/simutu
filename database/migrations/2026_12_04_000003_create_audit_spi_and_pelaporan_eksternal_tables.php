<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_spi_audits')) {
            Schema::create('tbl_spi_audits', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('tahun')->index();
                $table->string('quarter', 4)->index(); // Q1, Q2, Q3, Q4
                $table->unsignedBigInteger('unit_id')->index();
                $table->string('judul_temuan', 255);
                $table->text('rekomendasi');
                $table->string('status_verifikasi', 30)->default('belum_upload')->index();
                // belum_upload, menunggu_verifikasi, revisi, terpenuhi, tidak_terpenuhi
                $table->text('catatan_revisi')->nullable();
                $table->unsignedBigInteger('verified_by')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->foreign('unit_id')->references('id')->on('tbl_unit')->cascadeOnDelete();
                $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('tbl_spi_attachments')) {
            Schema::create('tbl_spi_attachments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('spi_audit_id')->index();
                $table->string('file_name');
                $table->string('file_path');
                $table->unsignedBigInteger('file_size')->nullable();
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamps();

                $table->foreign('spi_audit_id')->references('id')->on('tbl_spi_audits')->cascadeOnDelete();
                $table->foreign('uploaded_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('tbl_pelaporan_eksternal_master')) {
            Schema::create('tbl_pelaporan_eksternal_master', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 30)->unique();
                $table->string('nama', 180);
                $table->unsignedSmallInteger('deadline_tanggal')->nullable();
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->boolean('is_aktif')->default(true)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tbl_pelaporan_eksternal_logs')) {
            Schema::create('tbl_pelaporan_eksternal_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('master_id')->index();
                $table->unsignedSmallInteger('tahun');
                $table->unsignedTinyInteger('bulan'); // 1..12
                $table->date('tanggal_lapor');
                $table->string('file_path');
                $table->string('file_name');
                $table->text('catatan')->nullable();
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamps();

                $table->unique(['master_id', 'tahun', 'bulan'], 'uq_pelaporan_eksternal_period');
                $table->foreign('master_id')->references('id')->on('tbl_pelaporan_eksternal_master')->cascadeOnDelete();
                $table->foreign('uploaded_by')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_pelaporan_eksternal_logs');
        Schema::dropIfExists('tbl_pelaporan_eksternal_master');
        Schema::dropIfExists('tbl_spi_attachments');
        Schema::dropIfExists('tbl_spi_audits');
    }
};
