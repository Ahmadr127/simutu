<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ZERO_EVENT_IDS_2027 = [
        131, 132, 133, 135, 136, 139,
        150, 152, 153, 154, 157, 160,
        164, 167, 168, 177, 181, 192,
        196, 197, 201,
    ];

    public function up(): void
    {
        // 1. Tambah kolom tipe_pengukuran di tbl_indikator secara idempoten
        if (!Schema::hasColumn('tbl_indikator', 'tipe_pengukuran')) {
            DB::statement("ALTER TABLE tbl_indikator ADD COLUMN tipe_pengukuran VARCHAR(20) NOT NULL DEFAULT 'persentase'");
        }

        // Tambah CHECK constraint idempoten untuk menjaga nilai valid
        $constraintExists = DB::selectOne("
            SELECT 1 FROM pg_constraint
            WHERE conname = 'tbl_indikator_tipe_pengukuran_check'
              AND conrelid = 'tbl_indikator'::regclass
        ");
        if (!$constraintExists) {
            DB::statement("
                ALTER TABLE tbl_indikator
                ADD CONSTRAINT tbl_indikator_tipe_pengukuran_check
                CHECK (tipe_pengukuran IN ('persentase', 'absolut'))
            ");
        }

        // 2. Pastikan denominator aman menerima default 0 untuk indikator absolut
        if (Schema::hasColumn('tbl_laporan_dan_analis', 'denominator')) {
            DB::statement('ALTER TABLE tbl_laporan_dan_analis ALTER COLUMN denominator SET DEFAULT 0');
        }
        if (Schema::hasColumn('tbl_laporan_validator', 'denominator')) {
            DB::statement('ALTER TABLE tbl_laporan_validator ALTER COLUMN denominator SET DEFAULT 0');
        }

        // 3. Perbarui 22 indikator zero-event aktif pada periode 2027 (periode_id = 2)
        //    dengan proteksi penuh agar histori 2026 (periode_id = 1) tidak disentuh.
        DB::transaction(function () {
            $now = now();

            // Sinkronisasi sequence PostgreSQL agar insert aman
            foreach (['tbl_indikator', 'tbl_kamus_indikator', 'tbl_indikator_periode'] as $tbl) {
                DB::statement("
                    SELECT setval(
                        pg_get_serial_sequence('{$tbl}', 'id'),
                        COALESCE((SELECT MAX(id) FROM {$tbl}), 1),
                        true
                    )
                ");
            }

            $periode2027 = DB::table('tbl_periode')->where('id', 2)->first();
            if (!$periode2027) {
                return;
            }

            // 3a. Proteksi khusus #71 (Kejadian Luka Bakar Akibat Tindakan Elektroterapi)
            $ind71 = DB::table('tbl_indikator')->where('id', 71)->first();
            if ($ind71) {
                $existingClone = DB::table('tbl_indikator as i')
                    ->join('tbl_indikator_periode as ip', 'ip.indikator_id', '=', 'i.id')
                    ->where('i.root_indikator_id', 71)
                    ->where('ip.periode_id', 2)
                    ->select('i.*')
                    ->first();

                if ($existingClone) {
                    DB::table('tbl_indikator')
                        ->where('id', $existingClone->id)
                        ->update([
                            'tipe_pengukuran' => 'absolut',
                            'arah_target' => 'lebih_kecil',
                            'target_indikator' => 0,
                            'target_min' => null,
                            'target_max' => null,
                            'updated_at' => $now,
                        ]);

                    if (!empty($existingClone->kamus_indikator_id)) {
                        DB::table('tbl_kamus_indikator')
                            ->where('id', $existingClone->kamus_indikator_id)
                            ->update([
                                'satuan_pengukuran' => 'Absolut',
                                'target_pencapaian' => '0',
                                'updated_at' => $now,
                            ]);
                    }
                } else {
                    $mapped2027 = DB::table('tbl_indikator_periode')
                        ->where('indikator_id', 71)
                        ->where('periode_id', 2)
                        ->exists();

                    $usedIn2026 = DB::table('tbl_indikator_periode')
                        ->where('indikator_id', 71)
                        ->where('periode_id', 1)
                        ->exists()
                        || DB::table('tbl_laporan_dan_analis')
                            ->where('indikator_id', 71)
                            ->whereRaw('EXTRACT(YEAR FROM tanggal_laporan) = 2026')
                            ->exists();

                    if ($mapped2027 && $usedIn2026) {
                        $kamus71 = !empty($ind71->kamus_indikator_id)
                            ? DB::table('tbl_kamus_indikator')->where('id', $ind71->kamus_indikator_id)->first()
                            : DB::table('tbl_kamus_indikator')->where('indikator_id', 71)->orderByDesc('id')->first();

                        $newId = DB::table('tbl_indikator')->insertGetId([
                            'root_indikator_id' => 71,
                            'nama_indikator' => $ind71->nama_indikator,
                            'nama_spk_mou' => $ind71->nama_spk_mou ?? null,
                            'unit_id' => $ind71->unit_id,
                            'arah_target' => 'lebih_kecil',
                            'target_indikator' => 0,
                            'target_min' => null,
                            'target_max' => null,
                            'tipe_pengukuran' => 'absolut',
                            'status_indikator' => 'aktif',
                            'kamus_indikator_id' => null,
                            'keterangan' => $ind71->keterangan,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);

                        $newKamusId = DB::table('tbl_kamus_indikator')->insertGetId([
                            'indikator_id' => $newId,
                            'kategori_indikator' => $kamus71->kategori_indikator ?? 'Prioritas Unit',
                            'kategori_id' => $kamus71->kategori_id ?? null,
                            'satuan_pengukuran' => 'Absolut',
                            'target_pencapaian' => '0',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);

                        DB::table('tbl_indikator')
                            ->where('id', $newId)
                            ->update(['kamus_indikator_id' => $newKamusId, 'updated_at' => $now]);

                        // Lepas #71 HANYA dari periode 2027; histori periode 2026 & baris #71 tidak disentuh
                        DB::table('tbl_indikator_periode')
                            ->where('indikator_id', 71)
                            ->where('periode_id', 2)
                            ->delete();

                        DB::table('tbl_indikator_periode')->insert([
                            'indikator_id' => $newId,
                            'periode_id' => 2,
                            'status' => 'aktif',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    } elseif ($mapped2027) {
                        DB::table('tbl_indikator')
                            ->where('id', 71)
                            ->update([
                                'tipe_pengukuran' => 'absolut',
                                'arah_target' => 'lebih_kecil',
                                'target_indikator' => 0,
                                'target_min' => null,
                                'target_max' => null,
                                'updated_at' => $now,
                            ]);
                        if (!empty($ind71->kamus_indikator_id)) {
                            DB::table('tbl_kamus_indikator')
                                ->where('id', $ind71->kamus_indikator_id)
                                ->update([
                                    'satuan_pengukuran' => 'Absolut',
                                    'target_pencapaian' => '0',
                                    'updated_at' => $now,
                                ]);
                        }
                    }
                }
            }

            // 3b. Perbarui 21 indikator baru 2027 zero-event lainnya
            $targetRows = DB::table('tbl_indikator')
                ->whereIn('id', self::ZERO_EVENT_IDS_2027)
                ->get(['id', 'kamus_indikator_id']);

            if ($targetRows->isNotEmpty()) {
                DB::table('tbl_indikator')
                    ->whereIn('id', $targetRows->pluck('id')->all())
                    ->update([
                        'tipe_pengukuran' => 'absolut',
                        'arah_target' => 'lebih_kecil',
                        'target_indikator' => 0,
                        'target_min' => null,
                        'target_max' => null,
                        'updated_at' => $now,
                    ]);

                foreach ($targetRows as $row) {
                    $kamus = !empty($row->kamus_indikator_id)
                        ? DB::table('tbl_kamus_indikator')->where('id', $row->kamus_indikator_id)->first()
                        : DB::table('tbl_kamus_indikator')->where('indikator_id', $row->id)->orderByDesc('id')->first();

                    if ($kamus) {
                        $currentTargetText = trim((string) ($kamus->target_pencapaian ?? ''));
                        $needsTargetClean = $currentTargetText === ''
                            || str_contains($currentTargetText, '%')
                            || str_contains($currentTargetText, '≤')
                            || str_contains($currentTargetText, '<=');

                        DB::table('tbl_kamus_indikator')
                            ->where('id', $kamus->id)
                            ->update([
                                'satuan_pengukuran' => 'Absolut',
                                'target_pencapaian' => $needsTargetClean ? '0' : $currentTargetText,
                                'updated_at' => $now,
                            ]);
                    }
                }
            }

            // 3c. Isi otomatis satuan_pengukuran = 'Persentase (%)' untuk indikator persentase 2027 yang masih NULL/kosong
            $persentaseKamusIds = DB::table('tbl_indikator as i')
                ->join('tbl_indikator_periode as ip', 'ip.indikator_id', '=', 'i.id')
                ->join('tbl_kamus_indikator as k', 'k.id', '=', 'i.kamus_indikator_id')
                ->where('ip.periode_id', 2)
                ->where('i.tipe_pengukuran', 'persentase')
                ->where(function ($q) {
                    $q->whereNull('k.satuan_pengukuran')
                        ->orWhereRaw("TRIM(k.satuan_pengukuran) = ''");
                })
                ->pluck('k.id')
                ->all();

            if (!empty($persentaseKamusIds)) {
                DB::table('tbl_kamus_indikator')
                    ->whereIn('id', $persentaseKamusIds)
                    ->update([
                        'satuan_pengukuran' => 'Persentase (%)',
                        'updated_at' => $now,
                    ]);
            }
        });
    }

    public function down(): void
    {
        // Rollback aman hanya menghapus kolom baru jika diperlukan
        if (Schema::hasColumn('tbl_indikator', 'tipe_pengukuran')) {
            DB::statement('ALTER TABLE tbl_indikator DROP CONSTRAINT IF EXISTS tbl_indikator_tipe_pengukuran_check');
            DB::statement('ALTER TABLE tbl_indikator DROP COLUMN tipe_pengukuran');
        }
    }
};
