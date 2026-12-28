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

        $defaultsByRoleName = [
            'tim mutu' => [
                'cap_dashboard_overview',
                'cap_periode_bypass_closing',
                'cap_indikator_semua_unit',
                'cap_ikp_semua_unit',
                'cap_mr_kelola_semua_unit',
                'cap_budaya_kelola',
                'cap_starkes_kelola',
            ],
            'komite mutu' => [
                'cap_dashboard_overview',
                'cap_periode_bypass_closing',
                'cap_indikator_semua_unit',
                'cap_ikp_semua_unit',
                'cap_mr_kelola_semua_unit',
                'cap_budaya_kelola',
                'cap_starkes_kelola',
            ],
            'direktur' => [
                'cap_dashboard_overview',
                'cap_spi_oversight',
                'cap_spi_laporan_lengkap',
            ],
            'manager' => [
                'cap_dashboard_overview',
            ],
            'spi' => [
                'cap_dashboard_overview',
                'cap_spi_oversight',
                'cap_spi_verifikasi',
                'cap_spi_laporan_lengkap',
                'cap_spi_laporan_kelola',
                'cap_starkes_kelola',
            ],
            'ppi' => [
                'cap_mr_ppi',
            ],
            'k3' => [
                'cap_mr_k3',
            ],
        ];

        // 1. Suntikkan default cap_* secara idempoten per role eksisting
        foreach ($roles as $role) {
            $roleId = (int) $role->id;
            $name = strtolower(trim((string) $role->nama_role));

            $caps = $defaultsByRoleName[$name] ?? [];
            if (!empty($caps)) {
                $existing = DB::table('tbl_hak_akses')
                    ->where('role_id', $roleId)
                    ->whereIn('menu_key', $caps)
                    ->pluck('menu_key')
                    ->all();

                foreach ($caps as $capKey) {
                    if (!in_array($capKey, $existing, true)) {
                        DB::table('tbl_hak_akses')->insert([
                            'role_id'    => $roleId,
                            'menu_key'   => $capKey,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        }

        // 2. Bersihkan menu_key usang / yatim di tbl_hak_akses di luar config/menu.php + config/capabilities.php
        $validKeys = [];
        foreach (config('menu', []) as $group) {
            foreach ($group['menus'] ?? [] as $m) {
                if (!empty($m['key'])) {
                    $validKeys[] = (string) $m['key'];
                }
            }
        }
        foreach (array_keys(config('capabilities', [])) as $capKey) {
            $validKeys[] = (string) $capKey;
        }
        $validKeys = array_values(array_unique($validKeys));

        if (!empty($validKeys)) {
            DB::table('tbl_hak_akses')
                ->whereNotIn('menu_key', $validKeys)
                ->delete();
        }

        // 3. Invalidasi cache role_permissions_* untuk seluruh role
        foreach ($roles as $role) {
            Cache::forget('role_permissions_' . (int) $role->id);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('tbl_hak_akses')) {
            return;
        }

        $capKeys = array_keys(config('capabilities', []));
        if (!empty($capKeys)) {
            $roleIds = DB::table('tbl_hak_akses')
                ->whereIn('menu_key', $capKeys)
                ->pluck('role_id')
                ->unique()
                ->all();

            DB::table('tbl_hak_akses')->whereIn('menu_key', $capKeys)->delete();

            foreach ($roleIds as $rid) {
                Cache::forget('role_permissions_' . (int) $rid);
            }
        }
    }
};
