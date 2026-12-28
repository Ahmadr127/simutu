<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_ikp') && !Schema::hasColumn('tbl_ikp', 'tindak_lanjut_oleh_detail')) {
            Schema::table('tbl_ikp', function (Blueprint $table) {
                $table->text('tindak_lanjut_oleh_detail')->nullable()->after('tindak_lanjut_oleh_kode');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tbl_ikp') && Schema::hasColumn('tbl_ikp', 'tindak_lanjut_oleh_detail')) {
            Schema::table('tbl_ikp', function (Blueprint $table) {
                $table->dropColumn('tindak_lanjut_oleh_detail');
            });
        }
    }
};
