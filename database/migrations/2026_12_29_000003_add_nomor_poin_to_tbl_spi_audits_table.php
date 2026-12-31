<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_spi_audits')) {
            return;
        }

        Schema::table('tbl_spi_audits', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_spi_audits', 'nomor_poin')) {
                $table->unsignedSmallInteger('nomor_poin')->nullable()->after('temuan_group_id');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('tbl_spi_audits')) {
            return;
        }

        Schema::table('tbl_spi_audits', function (Blueprint $table) {
            if (Schema::hasColumn('tbl_spi_audits', 'nomor_poin')) {
                $table->dropColumn('nomor_poin');
            }
        });
    }
};
