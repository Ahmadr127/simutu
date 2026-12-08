<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_ikp', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_ikp', 'skp_kode')) {
                $table->string('skp_kode', 20)->nullable()->index();
            }
            if (!Schema::hasColumn('tbl_ikp', 'rekomendasi_mutu')) {
                $table->text('rekomendasi_mutu')->nullable();
            }
            if (!Schema::hasColumn('tbl_ikp', 'tindak_lanjut_mutu')) {
                $table->text('tindak_lanjut_mutu')->nullable();
            }
            if (!Schema::hasColumn('tbl_ikp', 'rekomendasi_updated_by')) {
                $table->unsignedBigInteger('rekomendasi_updated_by')->nullable();
                $table->foreign('rekomendasi_updated_by')->references('id')->on('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('tbl_ikp', 'rekomendasi_updated_at')) {
                $table->timestamp('rekomendasi_updated_at')->nullable();
            }
            if (!Schema::hasColumn('tbl_ikp', 'just_culture_data')) {
                $table->jsonb('just_culture_data')->nullable();
            }
            if (!Schema::hasColumn('tbl_ikp', 'just_culture_kesimpulan')) {
                $table->text('just_culture_kesimpulan')->nullable();
            }
        });

        if (!Schema::hasTable('tbl_ikp_attachments')) {
            Schema::create('tbl_ikp_attachments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ikp_id')->index();
                $table->string('file_name');
                $table->string('file_path');
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('mime_type', 100)->nullable();
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->string('uploader_role', 20)->default('unit');
                $table->timestamps();

                $table->foreign('ikp_id')
                    ->references('id')
                    ->on('tbl_ikp')
                    ->cascadeOnDelete();
                $table->foreign('uploaded_by')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_ikp_attachments');

        Schema::table('tbl_ikp', function (Blueprint $table) {
            if (Schema::hasColumn('tbl_ikp', 'rekomendasi_updated_by')) {
                $table->dropForeign(['rekomendasi_updated_by']);
            }
            $dropCols = array_values(array_filter([
                'skp_kode',
                'rekomendasi_mutu',
                'tindak_lanjut_mutu',
                'rekomendasi_updated_by',
                'rekomendasi_updated_at',
                'just_culture_data',
                'just_culture_kesimpulan',
            ], fn ($col) => Schema::hasColumn('tbl_ikp', $col)));

            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
