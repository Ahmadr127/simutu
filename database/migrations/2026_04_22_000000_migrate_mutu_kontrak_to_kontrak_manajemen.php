<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('tbl_kamus_indikator')
            ->where('kategori_indikator', 'ILIKE', '%Mutu Kontrak%')
            ->update([
                'kategori_indikator' => DB::raw("REPLACE(kategori_indikator, 'Mutu Kontrak', 'Kontrak Manajemen')")
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('tbl_kamus_indikator')
            ->where('kategori_indikator', 'ILIKE', '%Kontrak Manajemen%')
            ->update([
                'kategori_indikator' => DB::raw("REPLACE(kategori_indikator, 'Kontrak Manajemen', 'Mutu Kontrak')")
            ]);
    }
};
