<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Pastikan nama kategori memakai awalan "Mutu Kontrak Klinis" dan "Mutu Kontrak Manajemen"
        DB::table('tbl_kamus_indikator')
            ->where('kategori_indikator', 'ILIKE', '%Kontrak Klinis%')
            ->where('kategori_indikator', 'NOT ILIKE', '%Mutu Kontrak Klinis%')
            ->update([
                'kategori_indikator' => DB::raw("REPLACE(kategori_indikator, 'Kontrak Klinis', 'Mutu Kontrak Klinis')")
            ]);

        DB::table('tbl_kamus_indikator')
            ->where('kategori_indikator', 'ILIKE', '%Kontrak Manajemen%')
            ->where('kategori_indikator', 'NOT ILIKE', '%Mutu Kontrak Manajemen%')
            ->update([
                'kategori_indikator' => DB::raw("REPLACE(kategori_indikator, 'Kontrak Manajemen', 'Mutu Kontrak Manajemen')")
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('tbl_kamus_indikator')
            ->where('kategori_indikator', 'ILIKE', '%Mutu Kontrak Klinis%')
            ->update([
                'kategori_indikator' => DB::raw("REPLACE(kategori_indikator, 'Mutu Kontrak Klinis', 'Kontrak Klinis')")
            ]);

        DB::table('tbl_kamus_indikator')
            ->where('kategori_indikator', 'ILIKE', '%Mutu Kontrak Manajemen%')
            ->update([
                'kategori_indikator' => DB::raw("REPLACE(kategori_indikator, 'Mutu Kontrak Manajemen', 'Kontrak Manajemen')")
            ]);
    }
};
