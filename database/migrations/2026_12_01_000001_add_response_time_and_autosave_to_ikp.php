<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_ikp', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_ikp', 'waktu_submit')) {
                $table->timestamp('waktu_submit')->nullable()->after('tgl_waktu_insiden');
            }
            if (!Schema::hasColumn('tbl_ikp', 'response_time_hours')) {
                $table->decimal('response_time_hours', 8, 2)->nullable()->after('waktu_submit');
            }
            if (!Schema::hasColumn('tbl_ikp', 'response_time_category')) {
                $table->string('response_time_category', 32)->nullable()->after('response_time_hours');
                $table->index('response_time_category', 'idx_tbl_ikp_rt_category');
            }
        });

        if (!Schema::hasTable('tbl_ikp_autosaves')) {
            Schema::create('tbl_ikp_autosaves', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->json('payload');
                $table->timestamp('saved_at')->nullable();
                $table->timestamps();

                $table->index('user_id', 'idx_tbl_ikp_autosaves_user');
            });
        }

        // Backfill waktu_submit & response_time untuk data IKP yang sudah ada
        $existing = DB::table('tbl_ikp')
            ->whereNull('response_time_hours')
            ->get(['id', 'tgl_waktu_insiden', 'created_at', 'waktu_submit']);

        foreach ($existing as $row) {
            if (!$row->tgl_waktu_insiden) {
                continue;
            }
            $submitAt = $row->waktu_submit
                ? Carbon::parse($row->waktu_submit)
                : ($row->created_at ? Carbon::parse($row->created_at) : now());
            $insidenAt = Carbon::parse($row->tgl_waktu_insiden);

            $diffMinutes = $insidenAt->diffInMinutes($submitAt, false);
            $hours = round(max(0, $diffMinutes) / 60, 2);
            $cat = $hours <= 24.0
                ? 'lt_24h'
                : ($hours <= 48.0 ? '24_48h' : 'gt_48h');

            DB::table('tbl_ikp')->where('id', $row->id)->update([
                'waktu_submit' => $submitAt,
                'response_time_hours' => $hours,
                'response_time_category' => $cat,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_ikp_autosaves');

        Schema::table('tbl_ikp', function (Blueprint $table) {
            if (Schema::hasColumn('tbl_ikp', 'response_time_category')) {
                $table->dropIndex('idx_tbl_ikp_rt_category');
                $table->dropColumn('response_time_category');
            }
            if (Schema::hasColumn('tbl_ikp', 'response_time_hours')) {
                $table->dropColumn('response_time_hours');
            }
            if (Schema::hasColumn('tbl_ikp', 'waktu_submit')) {
                $table->dropColumn('waktu_submit');
            }
        });
    }
};
