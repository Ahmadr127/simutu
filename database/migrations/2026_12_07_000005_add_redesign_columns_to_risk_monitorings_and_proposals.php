<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_risk_monitorings', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_risk_monitorings', 'kronologis')) {
                $table->text('kronologis')->nullable()->after('evaluasi');
            }
            if (!Schema::hasColumn('tbl_risk_monitorings', 'redesign_mitigasi')) {
                $table->text('redesign_mitigasi')->nullable()->after('kronologis');
            }
            if (!Schema::hasColumn('tbl_risk_monitorings', 'kendala_bulan')) {
                $table->text('kendala_bulan')->nullable()->after('redesign_mitigasi');
            }
        });

        Schema::table('tbl_risk_proposals', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_risk_proposals', 'bulan')) {
                $table->unsignedSmallInteger('bulan')->nullable()->after('tahun_usulan')->index();
            }
            if (!Schema::hasColumn('tbl_risk_proposals', 'jenis_risiko')) {
                $table->string('jenis_risiko', 50)->nullable()->after('judul_risiko')->index();
            }
        });

        // Backfill bulan usulan historis dari created_at agar filter multi-bulan tetap menangkap data lama
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('UPDATE tbl_risk_proposals SET bulan = EXTRACT(MONTH FROM created_at)::smallint WHERE bulan IS NULL AND created_at IS NOT NULL');
        }
    }

    public function down(): void
    {
        Schema::table('tbl_risk_monitorings', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('tbl_risk_monitorings', 'kronologis') ? 'kronologis' : null,
                Schema::hasColumn('tbl_risk_monitorings', 'redesign_mitigasi') ? 'redesign_mitigasi' : null,
                Schema::hasColumn('tbl_risk_monitorings', 'kendala_bulan') ? 'kendala_bulan' : null,
            ]));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('tbl_risk_proposals', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('tbl_risk_proposals', 'bulan') ? 'bulan' : null,
                Schema::hasColumn('tbl_risk_proposals', 'jenis_risiko') ? 'jenis_risiko' : null,
            ]));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
