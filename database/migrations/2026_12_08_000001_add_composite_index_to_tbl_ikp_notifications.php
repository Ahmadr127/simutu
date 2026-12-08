<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_ikp_notifications')) {
            return;
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX IF NOT EXISTS idx_ikp_notif_unit_resolved ON tbl_ikp_notifications (unit_id, is_resolved)');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_ikp_notif_unit_active_partial ON tbl_ikp_notifications (unit_id, assigned_at DESC) WHERE is_resolved = false');
        } else {
            Schema::table('tbl_ikp_notifications', function (Blueprint $table) {
                $table->index(['unit_id', 'is_resolved'], 'idx_ikp_notif_unit_resolved');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('tbl_ikp_notifications')) {
            return;
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS idx_ikp_notif_unit_active_partial');
            DB::statement('DROP INDEX IF EXISTS idx_ikp_notif_unit_resolved');
        } else {
            Schema::table('tbl_ikp_notifications', function (Blueprint $table) {
                $table->dropIndex('idx_ikp_notif_unit_resolved');
            });
        }
    }
};
