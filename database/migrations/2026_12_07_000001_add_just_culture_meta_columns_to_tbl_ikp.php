<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_ikp', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_ikp', 'just_culture_kategori')) {
                $table->string('just_culture_kategori', 30)->nullable()->after('just_culture_data');
            }
            if (!Schema::hasColumn('tbl_ikp', 'just_culture_updated_by')) {
                $table->unsignedBigInteger('just_culture_updated_by')->nullable()->after('just_culture_kesimpulan');
            }
            if (!Schema::hasColumn('tbl_ikp', 'just_culture_updated_at')) {
                $table->timestamp('just_culture_updated_at')->nullable()->after('just_culture_updated_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tbl_ikp', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('tbl_ikp', 'just_culture_kategori') ? 'just_culture_kategori' : null,
                Schema::hasColumn('tbl_ikp', 'just_culture_updated_by') ? 'just_culture_updated_by' : null,
                Schema::hasColumn('tbl_ikp', 'just_culture_updated_at') ? 'just_culture_updated_at' : null,
            ]));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
