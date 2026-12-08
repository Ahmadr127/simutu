<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pastikan tidak ada CHECK constraint lama yang menolak status 'ditugaskan' di PostgreSQL
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE tbl_ikp DROP CONSTRAINT IF EXISTS tbl_ikp_status_laporan_check');
        }

        Schema::table('tbl_ikp', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_ikp', 'catatan_tugas')) {
                $table->text('catatan_tugas')->nullable()->after('just_culture_updated_at');
            }
            if (!Schema::hasColumn('tbl_ikp', 'tenggat_tugas')) {
                $table->date('tenggat_tugas')->nullable()->after('catatan_tugas');
            }
            if (!Schema::hasColumn('tbl_ikp', 'ditugaskan_by')) {
                $table->unsignedBigInteger('ditugaskan_by')->nullable()->after('tenggat_tugas');
            }
            if (!Schema::hasColumn('tbl_ikp', 'ditugaskan_at')) {
                $table->timestamp('ditugaskan_at')->nullable()->after('ditugaskan_by');
            }
            if (!Schema::hasColumn('tbl_ikp', 'selesai_by')) {
                $table->unsignedBigInteger('selesai_by')->nullable()->after('ditugaskan_at');
            }
            if (!Schema::hasColumn('tbl_ikp', 'selesai_at')) {
                $table->timestamp('selesai_at')->nullable()->after('selesai_by');
            }
        });

        if (!Schema::hasTable('tbl_ikp_notifications')) {
            Schema::create('tbl_ikp_notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ikp_id')->index();
                $table->unsignedBigInteger('unit_id')->index();
                $table->unsignedBigInteger('assigned_by')->nullable();
                $table->string('nomor_ikp', 40);
                $table->text('catatan')->nullable();
                $table->date('tenggat_tanggal')->nullable();
                $table->timestamp('assigned_at');
                $table->boolean('is_resolved')->default(false)->index();
                $table->timestamp('resolved_at')->nullable();
                $table->unsignedBigInteger('resolved_by')->nullable();
                $table->string('resolved_reason', 40)->nullable(); // unit_upload | ikp_selesai
                $table->timestamps();

                $table->foreign('ikp_id')->references('id')->on('tbl_ikp')->cascadeOnDelete();
                $table->foreign('unit_id')->references('id')->on('tbl_unit')->cascadeOnDelete();
                $table->foreign('assigned_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('resolved_by')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_ikp_notifications');

        Schema::table('tbl_ikp', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('tbl_ikp', 'catatan_tugas') ? 'catatan_tugas' : null,
                Schema::hasColumn('tbl_ikp', 'tenggat_tugas') ? 'tenggat_tugas' : null,
                Schema::hasColumn('tbl_ikp', 'ditugaskan_by') ? 'ditugaskan_by' : null,
                Schema::hasColumn('tbl_ikp', 'ditugaskan_at') ? 'ditugaskan_at' : null,
                Schema::hasColumn('tbl_ikp', 'selesai_by') ? 'selesai_by' : null,
                Schema::hasColumn('tbl_ikp', 'selesai_at') ? 'selesai_at' : null,
            ]));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
