<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_spm')) {
            return;
        }

        // 1. Tambah kolom mode_analisa di tbl_spm
        if (!Schema::hasColumn('tbl_spm', 'mode_analisa')) {
            Schema::table('tbl_spm', function (Blueprint $table) {
                $table->string('mode_analisa', 20)->default('gabungan')->after('sub_unit');
            });
        }

        // Pastikan nilai eksisting valid dan pasang CHECK constraint PostgreSQL
        DB::table('tbl_spm')
            ->whereNull('mode_analisa')
            ->orWhereNotIn('mode_analisa', ['gabungan', 'per_unit'])
            ->update(['mode_analisa' => 'gabungan']);

        if (DB::getDriverName() === 'pgsql') {
            $hasCheck = DB::selectOne("
                SELECT 1 AS ok
                FROM pg_constraint
                WHERE conname = 'tbl_spm_mode_analisa_check'
                  AND conrelid = 'tbl_spm'::regclass
            ");
            if (!$hasCheck) {
                DB::statement("ALTER TABLE tbl_spm ADD CONSTRAINT tbl_spm_mode_analisa_check CHECK (mode_analisa IN ('gabungan', 'per_unit'))");
            }
        }

        // 2. Buat tabel pivot tbl_spm_unit
        if (!Schema::hasTable('tbl_spm_unit')) {
            Schema::create('tbl_spm_unit', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('spm_id');
                $table->unsignedBigInteger('unit_id');
                $table->smallInteger('urutan')->default(0);
                $table->timestamps();

                $table->foreign('spm_id', 'tbl_spm_unit_spm_id_foreign')
                    ->references('id')->on('tbl_spm')
                    ->onDelete('cascade');
                $table->foreign('unit_id', 'tbl_spm_unit_unit_id_foreign')
                    ->references('id')->on('tbl_unit')
                    ->onDelete('restrict');

                $table->unique(['spm_id', 'unit_id'], 'tbl_spm_unit_spm_id_unit_id_unique');
                $table->index(['unit_id', 'spm_id'], 'tbl_spm_unit_unit_id_spm_id_index');
            });
        }

        // 3. Backfill idempoten seluruh tbl_spm eksisting ke tbl_spm_unit
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                INSERT INTO tbl_spm_unit (spm_id, unit_id, urutan, created_at, updated_at)
                SELECT id, unit_id, 0, COALESCE(created_at, NOW()), COALESCE(updated_at, NOW())
                FROM tbl_spm
                WHERE unit_id IS NOT NULL
                ON CONFLICT (spm_id, unit_id) DO NOTHING
            ");
        } else {
            $existingSpms = DB::table('tbl_spm')->whereNotNull('unit_id')->get(['id', 'unit_id', 'created_at', 'updated_at']);
            foreach ($existingSpms as $row) {
                DB::table('tbl_spm_unit')->insertOrIgnore([
                    'spm_id' => $row->id,
                    'unit_id' => $row->unit_id,
                    'urutan' => 0,
                    'created_at' => $row->created_at ?? now(),
                    'updated_at' => $row->updated_at ?? now(),
                ]);
            }
        }

        // 4. Cek duplikat sebelum memasang UNIQUE constraint pada 3 tabel SPM
        if (Schema::hasTable('tbl_spm_periode')) {
            $dupPeriode = DB::select("
                SELECT spm_id, periode_id, COUNT(*) AS jml
                FROM tbl_spm_periode
                GROUP BY spm_id, periode_id
                HAVING COUNT(*) > 1
                LIMIT 5
            ");
            if (!empty($dupPeriode)) {
                throw new RuntimeException(
                    'Migrasi dihentikan: ditemukan duplikat (spm_id, periode_id) di tbl_spm_periode. '
                    . 'Contoh: spm_id=' . $dupPeriode[0]->spm_id . ', periode_id=' . $dupPeriode[0]->periode_id
                );
            }

            if (!$this->constraintOrIndexExists('tbl_spm_periode', 'tbl_spm_periode_spm_id_periode_id_unique')) {
                Schema::table('tbl_spm_periode', function (Blueprint $table) {
                    $table->unique(['spm_id', 'periode_id'], 'tbl_spm_periode_spm_id_periode_id_unique');
                });
            }
        }

        if (Schema::hasTable('tbl_spm_laporan_dan_analis')) {
            $dupLaporan = DB::select("
                SELECT spm_id, unit_id, tanggal_laporan, COUNT(*) AS jml
                FROM tbl_spm_laporan_dan_analis
                GROUP BY spm_id, unit_id, tanggal_laporan
                HAVING COUNT(*) > 1
                LIMIT 5
            ");
            if (!empty($dupLaporan)) {
                throw new RuntimeException(
                    'Migrasi dihentikan: ditemukan duplikat (spm_id, unit_id, tanggal_laporan) di tbl_spm_laporan_dan_analis. '
                    . 'Contoh: spm_id=' . $dupLaporan[0]->spm_id
                    . ', unit_id=' . $dupLaporan[0]->unit_id
                    . ', tanggal=' . $dupLaporan[0]->tanggal_laporan
                );
            }

            if (!$this->constraintOrIndexExists('tbl_spm_laporan_dan_analis', 'tbl_spm_laporan_spm_unit_tanggal_unique')) {
                Schema::table('tbl_spm_laporan_dan_analis', function (Blueprint $table) {
                    $table->unique(['spm_id', 'unit_id', 'tanggal_laporan'], 'tbl_spm_laporan_spm_unit_tanggal_unique');
                });
            }

            if (!$this->constraintOrIndexExists('tbl_spm_laporan_dan_analis', 'tbl_spm_laporan_spm_tanggal_index')) {
                Schema::table('tbl_spm_laporan_dan_analis', function (Blueprint $table) {
                    $table->index(['spm_id', 'tanggal_laporan'], 'tbl_spm_laporan_spm_tanggal_index');
                });
            }
        }

        if (Schema::hasTable('tbl_spm_hasil_analisa')) {
            $dupAnalisa = DB::select("
                SELECT spm_id, unit_id, tanggal_analisa, COUNT(*) AS jml
                FROM tbl_spm_hasil_analisa
                GROUP BY spm_id, unit_id, tanggal_analisa
                HAVING COUNT(*) > 1
                LIMIT 5
            ");
            if (!empty($dupAnalisa)) {
                throw new RuntimeException(
                    'Migrasi dihentikan: ditemukan duplikat (spm_id, unit_id, tanggal_analisa) di tbl_spm_hasil_analisa. '
                    . 'Contoh: spm_id=' . $dupAnalisa[0]->spm_id
                    . ', unit_id=' . $dupAnalisa[0]->unit_id
                    . ', tanggal=' . $dupAnalisa[0]->tanggal_analisa
                );
            }

            if (!$this->constraintOrIndexExists('tbl_spm_hasil_analisa', 'tbl_spm_analisa_spm_unit_tanggal_unique')) {
                Schema::table('tbl_spm_hasil_analisa', function (Blueprint $table) {
                    $table->unique(['spm_id', 'unit_id', 'tanggal_analisa'], 'tbl_spm_analisa_spm_unit_tanggal_unique');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tbl_spm_hasil_analisa')
            && $this->constraintOrIndexExists('tbl_spm_hasil_analisa', 'tbl_spm_analisa_spm_unit_tanggal_unique')) {
            Schema::table('tbl_spm_hasil_analisa', function (Blueprint $table) {
                $table->dropUnique('tbl_spm_analisa_spm_unit_tanggal_unique');
            });
        }

        if (Schema::hasTable('tbl_spm_laporan_dan_analis')) {
            if ($this->constraintOrIndexExists('tbl_spm_laporan_dan_analis', 'tbl_spm_laporan_spm_tanggal_index')) {
                Schema::table('tbl_spm_laporan_dan_analis', function (Blueprint $table) {
                    $table->dropIndex('tbl_spm_laporan_spm_tanggal_index');
                });
            }
            if ($this->constraintOrIndexExists('tbl_spm_laporan_dan_analis', 'tbl_spm_laporan_spm_unit_tanggal_unique')) {
                Schema::table('tbl_spm_laporan_dan_analis', function (Blueprint $table) {
                    $table->dropUnique('tbl_spm_laporan_spm_unit_tanggal_unique');
                });
            }
        }

        if (Schema::hasTable('tbl_spm_periode')
            && $this->constraintOrIndexExists('tbl_spm_periode', 'tbl_spm_periode_spm_id_periode_id_unique')) {
            Schema::table('tbl_spm_periode', function (Blueprint $table) {
                $table->dropUnique('tbl_spm_periode_spm_id_periode_id_unique');
            });
        }

        Schema::dropIfExists('tbl_spm_unit');

        if (Schema::hasTable('tbl_spm')) {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('ALTER TABLE tbl_spm DROP CONSTRAINT IF EXISTS tbl_spm_mode_analisa_check');
            }
            if (Schema::hasColumn('tbl_spm', 'mode_analisa')) {
                Schema::table('tbl_spm', function (Blueprint $table) {
                    $table->dropColumn('mode_analisa');
                });
            }
        }
    }

    private function constraintOrIndexExists(string $table, string $name): bool
    {
        if (DB::getDriverName() === 'pgsql') {
            $con = DB::selectOne("
                SELECT 1 AS ok
                FROM pg_constraint
                WHERE conname = ? AND conrelid = ?::regclass
            ", [$name, $table]);
            if ($con) {
                return true;
            }
            $idx = DB::selectOne("
                SELECT 1 AS ok
                FROM pg_indexes
                WHERE schemaname = current_schema() AND tablename = ? AND indexname = ?
            ", [$table, $name]);
            return (bool) $idx;
        }

        return false;
    }
};
