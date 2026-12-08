<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_spi_audits', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_spi_audits', 'tanggal_audit')) {
                $table->date('tanggal_audit')->nullable()->after('quarter');
            }
        });

        // Backfill data historis (jika ada) menggunakan tanggal pembuatan record
        DB::statement('UPDATE tbl_spi_audits SET tanggal_audit = CAST(created_at AS DATE) WHERE tanggal_audit IS NULL AND created_at IS NOT NULL');
    }

    public function down(): void
    {
        Schema::table('tbl_spi_audits', function (Blueprint $table) {
            if (Schema::hasColumn('tbl_spi_audits', 'tanggal_audit')) {
                $table->dropColumn('tanggal_audit');
            }
        });
    }
};
