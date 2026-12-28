<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan izin default menu 'grafik_indikator' secara idempoten ke tbl_hak_akses
     * untuk role struktural/manajerial (TIDAK termasuk role Staff secara default).
     */
    public function up(): void
    {
        if (!Schema::hasTable('tbl_role') || !Schema::hasTable('tbl_hak_akses')) {
            return;
        }

        $targetRoleNames = [
            'administrator',
            'tim mutu',
            'direktur',
            'manager',
            'spi',
            'kepala unit',
            'kepala',
            'supervisor',
        ];

        $roles = DB::table('tbl_role')->get(['id', 'nama_role']);
        $now = now();

        foreach ($roles as $role) {
            $normalized = strtolower(trim((string) $role->nama_role));
            if (!in_array($normalized, $targetRoleNames, true)) {
                continue;
            }

            $exists = DB::table('tbl_hak_akses')
                ->where('role_id', $role->id)
                ->where('menu_key', 'grafik_indikator')
                ->exists();

            if (!$exists) {
                DB::table('tbl_hak_akses')->insert([
                    'role_id'    => $role->id,
                    'menu_key'   => 'grafik_indikator',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            User::clearRolePermissionsCache((int) $role->id);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('tbl_hak_akses')) {
            return;
        }

        $affectedRoleIds = DB::table('tbl_hak_akses')
            ->where('menu_key', 'grafik_indikator')
            ->pluck('role_id')
            ->unique()
            ->all();

        DB::table('tbl_hak_akses')
            ->where('menu_key', 'grafik_indikator')
            ->delete();

        foreach ($affectedRoleIds as $rid) {
            User::clearRolePermissionsCache((int) $rid);
        }
    }
};
