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
        Schema::table('tbl_pdsa_assignments', function (Blueprint $table) {
            $table->text('catatan_revisi')->nullable()->after('catatan_mutu');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tbl_pdsa_assignments', function (Blueprint $table) {
            $table->dropColumn('catatan_revisi');
        });
    }
};
