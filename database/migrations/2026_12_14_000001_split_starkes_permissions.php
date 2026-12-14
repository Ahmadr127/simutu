<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_role') || !Schema::hasTable('tbl_hak_akses')) {
            return;
        }

        $now = now();
        $roles = DB::table('tbl_role')->get(['id', 'nama_role']);

        $legacyRoleIds = DB::table('tbl_hak_akses')
            ->where('menu_key', 'starkes')
            ->pluck('role_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();

        foreach ($roles as $role) {
            $roleId = (int) $role->id;
            $name = strtolower(trim((string) $role->nama_role));

            $isWriterRole = $roleId === 1
                || in_array($name, ['administrator', 'admin', 'tim mutu', 'komite mutu', 'spi'], true)
                || str_contains($name, 'tim mutu')
                || str_contains($name, 'komite mutu')
                || str_contains($name, 'spi');

            $isReaderRole = in_array($name, ['direktur', 'manager', 'manajer'], true)
                || str_contains($name, 'direktur');

            $hadLegacy = in_array($roleId, $legacyRoleIds, true);

            $keysToGrant = [];
            if ($isWriterRole) {
                $keysToGrant = ['starkes_dashboard', 'starkes_capaian', 'starkes_master'];
            } elseif ($isReaderRole || $hadLegacy) {
                $keysToGrant = ['starkes_dashboard', 'starkes_capaian'];
            }

            if (!empty($keysToGrant)) {
                $existing = DB::table('tbl_hak_akses')
                    ->where('role_id', $roleId)
                    ->whereIn('menu_key', $keysToGrant)
                    ->pluck('menu_key')
                    ->all();

                foreach ($keysToGrant as $menuKey) {
                    if (!in_array($menuKey, $existing, true)) {
                        DB::table('tbl_hak_akses')->insert([
                            'role_id'    => $roleId,
                            'menu_key'   => $menuKey,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            }

            // Pastikan Direktur / Manager tidak memiliki starkes_master dari seed sebelumnya
            if ($isReaderRole && !$isWriterRole) {
                DB::table('tbl_hak_akses')
                    ->where('role_id', $roleId)
                    ->where('menu_key', 'starkes_master')
                    ->delete();
            }

            Cache::forget("role_permissions_{$roleId}");
        }

        // Bersihkan key lama 'starkes' agar tidak tampil ganda di Manajemen Hak Akses
        DB::table('tbl_hak_akses')->where('menu_key', 'starkes')->delete();
    }

    public function down(): void
    {
        if (!Schema::hasTable('tbl_role') || !Schema::hasTable('tbl_hak_akses')) {
            return;
        }

        $now = now();
        $roleIds = DB::table('tbl_hak_akses')
            ->whereIn('menu_key', ['starkes_dashboard', 'starkes_capaian', 'starkes_master'])
            ->pluck('role_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();

        foreach ($roleIds as $roleId) {
            $exists = DB::table('tbl_hak_akses')
                ->where('role_id', $roleId)
                ->where('menu_key', 'starkes')
                ->exists();

            if (!$exists) {
                DB::table('tbl_hak_akses')->insert([
                    'role_id'    => $roleId,
                    'menu_key'   => 'starkes',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            Cache::forget("role_permissions_{$roleId}");
        }

        DB::table('tbl_hak_akses')
            ->whereIn('menu_key', ['starkes_dashboard', 'starkes_capaian', 'starkes_master'])
            ->delete();
    }
};
