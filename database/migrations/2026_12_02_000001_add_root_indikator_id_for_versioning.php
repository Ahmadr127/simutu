<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('tbl_indikator', 'root_indikator_id')) {
            Schema::table('tbl_indikator', function (Blueprint $table) {
                $table->unsignedBigInteger('root_indikator_id')->nullable()->after('id')->index();
                $table->foreign('root_indikator_id')
                    ->references('id')
                    ->on('tbl_indikator')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('tbl_spm', 'root_spm_id')) {
            Schema::table('tbl_spm', function (Blueprint $table) {
                $table->unsignedBigInteger('root_spm_id')->nullable()->after('id')->index();
                $table->foreign('root_spm_id')
                    ->references('id')
                    ->on('tbl_spm')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tbl_indikator', 'root_indikator_id')) {
            Schema::table('tbl_indikator', function (Blueprint $table) {
                $table->dropForeign(['root_indikator_id']);
                $table->dropColumn('root_indikator_id');
            });
        }

        if (Schema::hasColumn('tbl_spm', 'root_spm_id')) {
            Schema::table('tbl_spm', function (Blueprint $table) {
                $table->dropForeign(['root_spm_id']);
                $table->dropColumn('root_spm_id');
            });
        }
    }
};
