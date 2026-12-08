<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul IKP (Insiden Keselamatan Pasien) - tabel master.
 * Sumber: Master_Data_Laporan_IKP.xlsx (sheet M_* dan Ref_ICD10).
 */
return new class extends Migration
{
    /**
     * Master hierarkis (Kode + Kode_Induk + Level), satu tabel per sheet.
     */
    private array $hierarkis = [
        'tbl_ikp_spesialisasi',
        'tbl_ikp_tipe_insiden',
        'tbl_ikp_root_cause',
        'tbl_ikp_orang_terlibat',
        'tbl_ikp_proses',
        'tbl_ikp_faktor_kontributor',
        'tbl_ikp_checklist_tindakan',
    ];

    public function up(): void
    {
        // M_Opsi: opsi satu tingkat per kelompok
        Schema::create('tbl_ikp_opsi', function (Blueprint $table) {
            $table->id();
            $table->string('kelompok', 50)->index();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->text('keterangan')->nullable();
            $table->string('status_data', 20)->nullable();
            $table->string('sumber', 150)->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        // M_Spesialisasi, M_Tipe_Sub_Insiden, M_Root_Cause, M_Orang_Terlibat,
        // M_Proses, M_Faktor_Kontributor, M_Checklist_Tindakan
        foreach ($this->hierarkis as $nama) {
            Schema::create($nama, function (Blueprint $table) use ($nama) {
                $table->id();
                $table->string('kode', 30);
                $table->string('kode_induk', 30)->nullable()->index();
                $table->unsignedTinyInteger('level')->default(1)->index();
                $table->string('nama', 500);
                $table->text('keterangan')->nullable();
                $table->string('status_data', 20)->nullable();
                $table->string('sumber', 150)->nullable();
                $table->unsignedInteger('urutan')->default(0);
                $table->boolean('is_aktif')->default(true);
                $table->timestamps();

                // Unique harus didefinisikan sebelum foreign key self-reference agar urutan DDL benar
                $table->unique('kode');

                $table->foreign('kode_induk')
                    ->references('kode')
                    ->on($nama)
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
            });
        }

        // M_Dampak_Prob (A. Skala Dampak)
        Schema::create('tbl_ikp_dampak', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->unsignedTinyInteger('skor')->unique();
            $table->string('kategori', 100);
            $table->text('definisi')->nullable();
            $table->string('padanan_aplikasi_lama')->nullable();
            $table->string('status_data', 20)->nullable();
            $table->string('sumber', 150)->nullable();
            $table->timestamps();
        });

        // M_Dampak_Prob (B. Skala Probabilitas)
        Schema::create('tbl_ikp_probabilitas', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->unsignedTinyInteger('skor')->unique();
            $table->string('kategori', 150);
            $table->text('keterangan_frekuensi')->nullable();
            $table->string('status_data', 20)->nullable();
            $table->string('sumber', 150)->nullable();
            $table->timestamps();
        });

        // Matriks_Risiko (B. Tabel Grading): batas skor per grade
        Schema::create('tbl_ikp_grade_risiko', function (Blueprint $table) {
            $table->id();
            $table->string('grade', 10)->unique();
            $table->string('label', 20);
            $table->unsignedTinyInteger('skor_min');
            $table->unsignedTinyInteger('skor_max');
            $table->text('tindak_lanjut')->nullable();
            $table->string('warna_hex', 10)->nullable();
            $table->timestamps();
        });

        // Ref_ICD10: ringkasan blok ICD-10
        Schema::create('tbl_ikp_ref_icd10', function (Blueprint $table) {
            $table->id();
            $table->string('kelompok', 50);
            $table->string('kode_rentang', 30);
            $table->text('deskripsi');
            $table->string('dipakai_pada', 150)->nullable();
            $table->timestamps();

            $table->unique(['kelompok', 'kode_rentang']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_ikp_ref_icd10');
        Schema::dropIfExists('tbl_ikp_grade_risiko');
        Schema::dropIfExists('tbl_ikp_probabilitas');
        Schema::dropIfExists('tbl_ikp_dampak');

        foreach (array_reverse($this->hierarkis) as $nama) {
            Schema::dropIfExists($nama);
        }

        Schema::dropIfExists('tbl_ikp_opsi');
    }
};
