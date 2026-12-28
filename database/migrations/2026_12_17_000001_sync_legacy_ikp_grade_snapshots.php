<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Seragamkan snapshot pita risiko lama ('Biru', 'Hijau', 'Kuning', 'Merah' pra-Permenkes)
     * pada tbl_ikp agar selaras dengan label & warna aktif di tbl_ikp_grade_risiko.
     * Idempoten & aman dijalankan ulang di PostgreSQL.
     */
    public function up(): void
    {
        if (!Schema::hasTable('tbl_ikp') || !Schema::hasTable('tbl_ikp_grade_risiko')) {
            return;
        }
        if (!Schema::hasColumn('tbl_ikp', 'grade_label_snapshot') || !Schema::hasColumn('tbl_ikp', 'grade_warna_snapshot')) {
            return;
        }

        $legacyLabels = [
            'biru' => 'Biru',
            'hijau' => 'Hijau',
            'kuning' => 'Kuning',
            'merah' => 'Merah',
        ];

        $masters = DB::table('tbl_ikp_grade_risiko')
            ->whereIn('grade', array_keys($legacyLabels))
            ->get(['grade', 'label', 'warna_hex'])
            ->keyBy('grade');

        foreach ($legacyLabels as $gradeKey => $oldLabel) {
            $m = $masters->get($gradeKey);
            if (!$m) {
                continue;
            }

            DB::table('tbl_ikp')
                ->where('grade_risiko', $gradeKey)
                ->where(function ($q) use ($oldLabel) {
                    $q->whereNull('grade_label_snapshot')
                        ->orWhere('grade_label_snapshot', '')
                        ->orWhere('grade_label_snapshot', $oldLabel);
                })
                ->update([
                    'grade_label_snapshot' => $m->label,
                    'grade_warna_snapshot' => strtolower((string) $m->warna_hex),
                ]);
        }
    }

    public function down(): void
    {
        // Tidak mengembalikan ke label usang agar integritas label Permenkes tetap terjaga.
    }
};
