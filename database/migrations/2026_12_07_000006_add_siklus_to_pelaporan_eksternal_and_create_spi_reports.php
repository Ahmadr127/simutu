<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Additive columns on tbl_pelaporan_eksternal_master
        if (Schema::hasTable('tbl_pelaporan_eksternal_master')) {
            Schema::table('tbl_pelaporan_eksternal_master', function (Blueprint $table) {
                if (!Schema::hasColumn('tbl_pelaporan_eksternal_master', 'siklus')) {
                    $table->string('siklus', 20)->default('bulanan')->after('nama');
                }
                if (!Schema::hasColumn('tbl_pelaporan_eksternal_master', 'deadline_tanggal')) {
                    $table->smallInteger('deadline_tanggal')->default(10)->after('penanggung_jawab');
                }
            });

            // Perbarui jadwal & batas waktu master secara idempoten sesuai ketentuan Batch 2
            $now = now();
            $masters = [
                ['kode' => 'INM',    'nama' => 'INM — Indikator Nasional Mutu (Kemenkes)',               'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 1],
                ['kode' => 'HAIs',   'nama' => 'HAIs — Surveilans Infeksi Terkait Layanan Kesehatan',    'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 2],
                ['kode' => 'MPDN',   'nama' => 'MPDN — Maternal Perinatal Death Notification',           'siklus' => 'bulanan',  'deadline_tanggal' => 4,  'urutan' => 3],
                ['kode' => 'SITB',   'nama' => 'SITB — Sistem Informasi Tuberkulosis',                   'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 4],
                ['kode' => 'SIHA',   'nama' => 'SIHA — Sistem Informasi HIV/AIDS & IMS',                 'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 5],
                ['kode' => 'SIGIZI', 'nama' => 'SIGIZI — Sistem Informasi Gizi Terpadu',                 'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 6],
                ['kode' => 'SIGA',   'nama' => 'SIGA — Sistem Informasi Keluarga (BKKBN)',               'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 7],
                ['kode' => 'PPRA',   'nama' => 'PPRA — Program Pengendalian Resistensi Antimikroba',     'siklus' => 'triwulan', 'deadline_tanggal' => 10, 'urutan' => 8],
                ['kode' => 'ASIK',   'nama' => 'ASIK — Aplikasi Sehat IndonesiaKu',                      'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 9],
                ['kode' => 'SIMONA', 'nama' => 'SIMONA — Sistem Informasi Monitoring & Evaluasi Obat',   'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 10],
                ['kode' => 'IRR',    'nama' => 'IRR — Indonesian Renal Registry',                        'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 11],
                ['kode' => 'IKP',    'nama' => 'IKP — Pelaporan Insiden Keselamatan Pasien (KNKP)',      'siklus' => 'bulanan',  'deadline_tanggal' => 30, 'urutan' => 12],
            ];

            foreach ($masters as $m) {
                $exists = DB::table('tbl_pelaporan_eksternal_master')
                    ->where('kode', $m['kode'])
                    ->exists();

                if ($exists) {
                    DB::table('tbl_pelaporan_eksternal_master')
                        ->where('kode', $m['kode'])
                        ->update([
                            'siklus' => $m['siklus'],
                            'deadline_tanggal' => $m['deadline_tanggal'],
                            'urutan' => $m['urutan'],
                            'updated_at' => $now,
                        ]);
                } else {
                    DB::table('tbl_pelaporan_eksternal_master')->insert([
                        'kode' => $m['kode'],
                        'nama' => $m['nama'],
                        'siklus' => $m['siklus'],
                        'deadline_tanggal' => $m['deadline_tanggal'],
                        'urutan' => $m['urutan'],
                        'is_aktif' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // 2. Tabel baru tbl_spi_reports (Laporan Lengkap Audit SPI — Rahasia SPI & Direktur)
        if (!Schema::hasTable('tbl_spi_reports')) {
            Schema::create('tbl_spi_reports', function (Blueprint $table) {
                $table->id();
                $table->smallInteger('tahun');
                $table->string('quarter', 10);
                $table->string('judul_laporan', 255);
                $table->text('ringkasan')->nullable();
                $table->string('file_name', 255);
                $table->string('file_path', 255);
                $table->bigInteger('file_size')->default(0);
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tahun', 'quarter'], 'idx_spi_reports_tahun_quarter');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_spi_reports');

        if (Schema::hasTable('tbl_pelaporan_eksternal_master') && Schema::hasColumn('tbl_pelaporan_eksternal_master', 'siklus')) {
            Schema::table('tbl_pelaporan_eksternal_master', function (Blueprint $table) {
                $table->dropColumn('siklus');
            });
        }
    }
};
