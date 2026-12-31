<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_ikp')) {
            return;
        }

        Schema::table('tbl_ikp', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_ikp', 'nama_pasien')) {
                $table->string('nama_pasien', 150)->nullable()->after('updated_by');
            }
            if (!Schema::hasColumn('tbl_ikp', 'no_rm')) {
                $table->string('no_rm', 50)->nullable()->after('nama_pasien');
            }
            if (!Schema::hasColumn('tbl_ikp', 'ruang')) {
                $table->string('ruang', 150)->nullable()->after('no_rm');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('tbl_ikp')) {
            return;
        }

        Schema::table('tbl_ikp', function (Blueprint $table) {
            foreach (['ruang', 'no_rm', 'nama_pasien'] as $col) {
                if (Schema::hasColumn('tbl_ikp', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
