<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul IKP - tabel transaksi laporan (sheet Form_IKP).
 *
 * Catatan desain:
 * - Bagian A dan B (data pasien dan rincian kejadian) bersifat NOT NULL sesuai kolom "Wajib = Ya".
 * - Bagian C (hasil investigasi) nullable di level database karena baru diisi pada tahap
 *   investigasi, setelah laporan awal dibuat. Kewajiban isi ditegakkan lewat validasi aplikasi.
 * - Field pilihan tunggal menyimpan KODE master (kolom *_kode) dengan foreign key ke master.
 * - Field multi-pilihan disimpan di tabel pivot (lihat migration berikutnya).
 */
return new class extends Migration
{
    private function refKode(Blueprint $table, string $kolom, string $master): void
    {
        $table->foreign($kolom)
            ->references('kode')
            ->on($master)
            ->cascadeOnUpdate()
            ->restrictOnDelete();
    }

    public function up(): void
    {
        Schema::create('tbl_ikp', function (Blueprint $table) {
            $table->id();

            // Audit dan status alur
            $table->string('status_laporan', 20)->default('draft')->index();
            $table->unsignedBigInteger('unit_id')->nullable()->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            // A. Data Pasien
            $table->unsignedSmallInteger('umur_hari');
            $table->unsignedSmallInteger('umur_bulan');
            $table->unsignedSmallInteger('umur_tahun');
            $table->string('penanggung_biaya_kode', 20);
            $table->string('jenis_kelamin_kode', 20);
            $table->date('tgl_pelayanan');

            // B. Rincian Kejadian
            $table->dateTime('tgl_waktu_insiden')->index();
            $table->string('insiden');
            $table->text('kronologis');
            $table->string('jenis_insiden_kode', 20)->index();
            $table->string('spesialisasi_kode', 30);
            $table->string('dampak_kode', 10);
            $table->string('probabilitas_kode', 10);
            $table->unsignedTinyInteger('skor_risiko')->nullable();
            $table->string('grade_risiko', 10)->nullable()->index();
            $table->string('pelapor_pertama_kode', 20);
            $table->string('kategori_pasien_kode', 20);
            $table->string('tempat_insiden_kode', 20);
            $table->string('tempat_insiden_detail');
            // unit_terkait (multi) -> tbl_ikp_opsi_pilihan
            $table->text('tindak_lanjut_segera');
            $table->string('tindak_lanjut_oleh_kode', 20);
            $table->string('insiden_sama_pelayanan_lain_kode', 20);

            // C. Hasil Investigasi dan Analisa
            $table->string('tipe_insiden_kode', 30)->nullable()->index();
            $table->string('sub_tipe_insiden_kode', 30)->nullable();
            // tipe_harm (multi) -> tbl_ikp_opsi_pilihan
            $table->string('cedera_icd10_kode', 30)->nullable();
            $table->string('cedera_icd10_deskripsi')->nullable();
            $table->string('kausa_cedera_icd10_kode', 30)->nullable();
            $table->string('kausa_cedera_icd10_deskripsi')->nullable();
            $table->string('diagnosa_patofisiologi_kode', 30)->nullable();
            $table->string('diagnosa_patofisiologi_deskripsi')->nullable();
            $table->string('derajat_harm_kode', 20)->nullable();
            $table->text('masalah')->nullable();
            $table->text('penyebab_langsung')->nullable();
            $table->text('akar_masalah')->nullable();
            $table->string('root_cause_kategori_kode', 30)->nullable();
            $table->string('root_cause_sub_kode', 30)->nullable();
            $table->string('orang_terlibat_kode', 30)->nullable();
            $table->string('orang_terlibat_jenis_kode', 30)->nullable();
            $table->string('proses_level1_kode', 30)->nullable();
            $table->string('proses_level2_kode', 30)->nullable();
            $table->string('proses_level3_kode', 30)->nullable();
            // faktor_kontributor, faktor_sub, faktor_subsub (multi) -> tbl_ikp_faktor_pilihan
            // mitigasi_*, perbaikan_*, risiko_* (multi) -> tbl_ikp_checklist_pilihan
            $table->string('cara_deteksi_kode', 20)->nullable();
            $table->string('dampak_fasyankes_kode', 20)->nullable();
            $table->text('rekomendasi')->nullable();
            $table->text('tindakan_akan_dilakukan')->nullable();
            $table->text('pembelajaran')->nullable();
            $table->text('safety_alert')->nullable();

            $table->timestamps();

            // Relasi ke tabel yang sudah ada
            $table->foreign('unit_id')->references('id')->on('tbl_unit')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();

            // Relasi ke master IKP (opsi)
            $this->refKode($table, 'penanggung_biaya_kode', 'tbl_ikp_opsi');
            $this->refKode($table, 'jenis_kelamin_kode', 'tbl_ikp_opsi');
            $this->refKode($table, 'jenis_insiden_kode', 'tbl_ikp_opsi');
            $this->refKode($table, 'pelapor_pertama_kode', 'tbl_ikp_opsi');
            $this->refKode($table, 'kategori_pasien_kode', 'tbl_ikp_opsi');
            $this->refKode($table, 'tempat_insiden_kode', 'tbl_ikp_opsi');
            $this->refKode($table, 'tindak_lanjut_oleh_kode', 'tbl_ikp_opsi');
            $this->refKode($table, 'insiden_sama_pelayanan_lain_kode', 'tbl_ikp_opsi');
            $this->refKode($table, 'derajat_harm_kode', 'tbl_ikp_opsi');
            $this->refKode($table, 'cara_deteksi_kode', 'tbl_ikp_opsi');
            $this->refKode($table, 'dampak_fasyankes_kode', 'tbl_ikp_opsi');

            // Relasi ke master IKP (skala risiko dan hierarkis)
            $this->refKode($table, 'spesialisasi_kode', 'tbl_ikp_spesialisasi');
            $this->refKode($table, 'dampak_kode', 'tbl_ikp_dampak');
            $this->refKode($table, 'probabilitas_kode', 'tbl_ikp_probabilitas');
            $this->refKode($table, 'tipe_insiden_kode', 'tbl_ikp_tipe_insiden');
            $this->refKode($table, 'sub_tipe_insiden_kode', 'tbl_ikp_tipe_insiden');
            $this->refKode($table, 'root_cause_kategori_kode', 'tbl_ikp_root_cause');
            $this->refKode($table, 'root_cause_sub_kode', 'tbl_ikp_root_cause');
            $this->refKode($table, 'orang_terlibat_kode', 'tbl_ikp_orang_terlibat');
            $this->refKode($table, 'orang_terlibat_jenis_kode', 'tbl_ikp_orang_terlibat');
            $this->refKode($table, 'proses_level1_kode', 'tbl_ikp_proses');
            $this->refKode($table, 'proses_level2_kode', 'tbl_ikp_proses');
            $this->refKode($table, 'proses_level3_kode', 'tbl_ikp_proses');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_ikp');
    }
};
