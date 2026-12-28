<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Longgarkan kolom detail/narasi pada tbl_kamus_indikator menjadi NULLABLE
     * agar Master Indikator dapat langsung disimpan & aktif tanpa wajib mengisi dummy 'test',
     * sambil mempertahankan indikator_id dan kategori_indikator tetap NOT NULL.
     * Sekaligus bersihkan anomali duplikat kamus per indikator_id secara aman.
     */
    public function up(): void
    {
        if (!Schema::hasTable('tbl_kamus_indikator')) {
            return;
        }

        $nullableCols = [
            'kategori_id',
            'dimensi_mutu_id',
            'jenis_indikator_id',
            'dasar_pemikiran',
            'tujuan',
            'definisi_operasional',
            'numerator',
            'denominator',
            'satuan_pengukuran',
            'target_pencapaian',
            'kriteria_inklusi',
            'kriteria_eksklusi',
            'formula',
            'metode_pengumpulan_data',
            'sumber_data',
            'instrumen_pengambilan_data',
            'populasi',
            'sampel',
            'periode_pengumpulan_data_id',
            'periode_analisis_data_id',
            'penyajian_data_id',
            'penanggung_jawab',
        ];

        $driver = DB::getDriverName();

        foreach ($nullableCols as $col) {
            if (!Schema::hasColumn('tbl_kamus_indikator', $col)) {
                continue;
            }
            if ($driver === 'pgsql') {
                DB::statement("ALTER TABLE tbl_kamus_indikator ALTER COLUMN \"{$col}\" DROP NOT NULL");
            }
        }

        // Bersihkan anomali duplikat baris di tbl_kamus_indikator per indikator_id tanpa menghapus data substansial
        if (Schema::hasTable('tbl_indikator')) {
            $dupes = DB::table('tbl_kamus_indikator')
                ->selectRaw('indikator_id, COUNT(*) as cnt')
                ->groupBy('indikator_id')
                ->havingRaw('COUNT(*) > 1')
                ->pluck('indikator_id');

            foreach ($dupes as $indId) {
                $ind = DB::table('tbl_indikator')->where('id', $indId)->first(['id', 'kamus_indikator_id']);
                $rows = DB::table('tbl_kamus_indikator')
                    ->where('indikator_id', $indId)
                    ->orderByDesc('id')
                    ->get();

                $keepId = null;
                if ($ind && !empty($ind->kamus_indikator_id) && $rows->contains('id', $ind->kamus_indikator_id)) {
                    $keepId = (int) $ind->kamus_indikator_id;
                } else {
                    // Pilih baris yang paling substansial (bukan 'test'), fallback baris terbaru
                    $substantial = $rows->first(function ($r) {
                        $dp = strtolower(trim((string) ($r->dasar_pemikiran ?? '')));
                        return $dp !== '' && $dp !== 'test' && $dp !== '-';
                    });
                    $keepId = (int) ($substantial ? $substantial->id : $rows->first()->id);
                }

                if ($keepId > 0) {
                    DB::table('tbl_indikator')
                        ->where('id', $indId)
                        ->update(['kamus_indikator_id' => $keepId]);

                    DB::table('tbl_kamus_indikator')
                        ->where('indikator_id', $indId)
                        ->where('id', '!=', $keepId)
                        ->delete();
                }
            }
        }
    }

    public function down(): void
    {
        // Tidak mengembalikan constraint NOT NULL karena baris kamus baru dapat memiliki kolom detail NULL.
    }
};
