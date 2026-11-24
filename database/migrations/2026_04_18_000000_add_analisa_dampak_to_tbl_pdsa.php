<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tbl_pdsa', function (Blueprint $table) {
            $table->longText('dampak_primer')->nullable();
            $table->longText('dampak_sekunder')->nullable();
            $table->longText('rencana_tindak_lanjut')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tbl_pdsa', function (Blueprint $table) {
            $table->dropColumn(['dampak_primer', 'dampak_sekunder', 'rencana_tindak_lanjut']);
        });
    }
};
