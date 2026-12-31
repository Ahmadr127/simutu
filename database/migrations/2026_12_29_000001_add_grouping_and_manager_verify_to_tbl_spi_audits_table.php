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
            if (!Schema::hasColumn('tbl_spi_audits', 'temuan_group_id')) {
                $table->string('temuan_group_id', 36)->nullable()->after('id')->index('idx_spi_audits_temuan_group_id');
            }
            if (!Schema::hasColumn('tbl_spi_audits', 'manager_verified_by')) {
                $table->unsignedBigInteger('manager_verified_by')->nullable()->after('catatan_revisi');
                $table->foreign('manager_verified_by', 'fk_spi_audits_manager_verified_by')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('tbl_spi_audits', 'manager_verified_at')) {
                $table->timestamp('manager_verified_at')->nullable()->after('manager_verified_by');
            }
            if (!Schema::hasColumn('tbl_spi_audits', 'manager_catatan')) {
                $table->text('manager_catatan')->nullable()->after('manager_verified_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('tbl_spi_audits')) {
            return;
        }

        Schema::table('tbl_spi_audits', function (Blueprint $table) {
            if (Schema::hasColumn('tbl_spi_audits', 'manager_verified_by')) {
                $table->dropForeign('fk_spi_audits_manager_verified_by');
                $table->dropColumn('manager_verified_by');
            }
            if (Schema::hasColumn('tbl_spi_audits', 'manager_verified_at')) {
                $table->dropColumn('manager_verified_at');
            }
            if (Schema::hasColumn('tbl_spi_audits', 'manager_catatan')) {
                $table->dropColumn('manager_catatan');
            }
            if (Schema::hasColumn('tbl_spi_audits', 'temuan_group_id')) {
                $table->dropIndex('idx_spi_audits_temuan_group_id');
                $table->dropColumn('temuan_group_id');
            }
        });
    }
};
