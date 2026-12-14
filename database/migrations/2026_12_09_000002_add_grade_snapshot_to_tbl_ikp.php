<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_ikp')) {
            return;
        }

        Schema::table('tbl_ikp', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_ikp', 'grade_label_snapshot')) {
                $table->string('grade_label_snapshot', 50)->nullable()->after('grade_risiko');
            }
            if (!Schema::hasColumn('tbl_ikp', 'grade_warna_snapshot')) {
                $table->string('grade_warna_snapshot', 10)->nullable()->after('grade_label_snapshot');
            }
        });

        // Backfill seluruh laporan IKP yang sudah ada dari master tbl_ikp_grade_risiko saat ini
        if (Schema::hasTable('tbl_ikp_grade_risiko')) {
            $grades = DB::table('tbl_ikp_grade_risiko')->get(['grade', 'label', 'warna_hex']);
            foreach ($grades as $g) {
                DB::table('tbl_ikp')
                    ->where('grade_risiko', $g->grade)
                    ->whereNull('grade_label_snapshot')
                    ->update([
                        'grade_label_snapshot' => $g->label,
                        'grade_warna_snapshot' => $g->warna_hex,
                    ]);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('tbl_ikp')) {
            return;
        }

        Schema::table('tbl_ikp', function (Blueprint $table) {
            $drop = [];
            foreach (['grade_label_snapshot', 'grade_warna_snapshot'] as $col) {
                if (Schema::hasColumn('tbl_ikp', $col)) {
                    $drop[] = $col;
                }
            }
            if (!empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
