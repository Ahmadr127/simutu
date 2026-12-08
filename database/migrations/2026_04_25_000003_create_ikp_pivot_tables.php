<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul IKP - tabel pivot untuk field multi-pilihan (checkbox / multi-select).
 *
 * Dipilih tabel relasional (bukan JSON) agar pilihan tetap terikat foreign key ke master
 * dan mudah dihitung/difilter untuk dashboard serta laporan (mis. jumlah insiden per faktor).
 */
return new class extends Migration
{
    public function up(): void
    {
        // unit_terkait (UNIT_TERKAIT) dan tipe_harm (TIPE_HARM), keduanya dari tbl_ikp_opsi
        Schema::create('tbl_ikp_opsi_pilihan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ikp_id');
            $table->string('field', 50);
            $table->string('opsi_kode', 20);
            $table->timestamps();

            $table->unique(['ikp_id', 'field', 'opsi_kode']);
            $table->index(['field', 'opsi_kode']);

            $table->foreign('ikp_id')->references('id')->on('tbl_ikp')->cascadeOnDelete();
            $table->foreign('opsi_kode')->references('kode')->on('tbl_ikp_opsi')
                ->cascadeOnUpdate()->restrictOnDelete();
        });

        // faktor_kontributor, faktor_sub, faktor_subsub (level 1 sampai 3 dari master yang sama)
        Schema::create('tbl_ikp_faktor_pilihan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ikp_id');
            $table->string('faktor_kode', 30);
            $table->timestamps();

            $table->unique(['ikp_id', 'faktor_kode']);
            $table->index('faktor_kode');

            $table->foreign('ikp_id')->references('id')->on('tbl_ikp')->cascadeOnDelete();
            $table->foreign('faktor_kode')->references('kode')->on('tbl_ikp_faktor_kontributor')
                ->cascadeOnUpdate()->restrictOnDelete();
        });

        // mitigasi_pasien/fasyankes/penyebab, perbaikan_pasien/fasyankes, risiko_pasien/petugas/fasyankes/faktor
        Schema::create('tbl_ikp_checklist_pilihan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ikp_id');
            $table->string('field', 50);
            $table->string('checklist_kode', 30);
            $table->timestamps();

            $table->unique(['ikp_id', 'field', 'checklist_kode']);
            $table->index(['field', 'checklist_kode']);

            $table->foreign('ikp_id')->references('id')->on('tbl_ikp')->cascadeOnDelete();
            $table->foreign('checklist_kode')->references('kode')->on('tbl_ikp_checklist_tindakan')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_ikp_checklist_pilihan');
        Schema::dropIfExists('tbl_ikp_faktor_pilihan');
        Schema::dropIfExists('tbl_ikp_opsi_pilihan');
    }
};
