<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_budaya_survei_dimensi') && Schema::hasColumn('tbl_budaya_survei_dimensi', 'skor')) {
            DB::statement('ALTER TABLE tbl_budaya_survei_dimensi ALTER COLUMN skor DROP NOT NULL');
            DB::statement('ALTER TABLE tbl_budaya_survei_dimensi ALTER COLUMN skor DROP DEFAULT');
        }

        if (Schema::hasTable('tbl_budaya_survei_sub') && Schema::hasColumn('tbl_budaya_survei_sub', 'skor')) {
            DB::statement('ALTER TABLE tbl_budaya_survei_sub ALTER COLUMN skor DROP NOT NULL');
            DB::statement('ALTER TABLE tbl_budaya_survei_sub ALTER COLUMN skor DROP DEFAULT');
        }

        Schema::table('tbl_budaya_survei', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_budaya_survei', 'versi_kuesioner')) {
                $table->string('versi_kuesioner', 40)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('tbl_budaya_survei', function (Blueprint $table) {
            if (Schema::hasColumn('tbl_budaya_survei', 'versi_kuesioner')) {
                $table->dropColumn('versi_kuesioner');
            }
        });
    }
};
