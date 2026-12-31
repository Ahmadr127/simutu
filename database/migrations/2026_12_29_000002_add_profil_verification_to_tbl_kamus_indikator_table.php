<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_kamus_indikator')) {
            return;
        }

        Schema::table('tbl_kamus_indikator', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_kamus_indikator', 'profil_verified_by')) {
                $table->unsignedBigInteger('profil_verified_by')->nullable()->after('penanggung_jawab');
                $table->foreign('profil_verified_by', 'fk_kamus_profil_verified_by')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('tbl_kamus_indikator', 'profil_verified_at')) {
                $table->timestamp('profil_verified_at')->nullable()->after('profil_verified_by');
            }

            if (!Schema::hasColumn('tbl_kamus_indikator', 'profil_verified_note')) {
                $table->text('profil_verified_note')->nullable()->after('profil_verified_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('tbl_kamus_indikator')) {
            return;
        }

        Schema::table('tbl_kamus_indikator', function (Blueprint $table) {
            if (Schema::hasColumn('tbl_kamus_indikator', 'profil_verified_by')) {
                $table->dropForeign('fk_kamus_profil_verified_by');
                $table->dropColumn('profil_verified_by');
            }
            if (Schema::hasColumn('tbl_kamus_indikator', 'profil_verified_at')) {
                $table->dropColumn('profil_verified_at');
            }
            if (Schema::hasColumn('tbl_kamus_indikator', 'profil_verified_note')) {
                $table->dropColumn('profil_verified_note');
            }
        });
    }
};
