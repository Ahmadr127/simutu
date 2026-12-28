<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_spm') && !Schema::hasColumn('tbl_spm', 'sub_unit')) {
            Schema::table('tbl_spm', function (Blueprint $table) {
                $table->string('sub_unit', 150)->nullable()->after('unit_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tbl_spm') && Schema::hasColumn('tbl_spm', 'sub_unit')) {
            Schema::table('tbl_spm', function (Blueprint $table) {
                $table->dropColumn('sub_unit');
            });
        }
    }
};
