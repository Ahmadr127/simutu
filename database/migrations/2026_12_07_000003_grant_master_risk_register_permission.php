<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // Berikan hak akses default master_risk_register untuk Tim Mutu, PPI, dan K3
        // (Administrator role_id=1 otomatis lolos melalui CheckRoleAccess & User::hasPermission)
        $targetRoles = DB::table('tbl_role')
            ->where(function ($q) {
                $q->where('id', 2)
                    ->orWhereRaw("LOWER(TRIM(nama_role)) IN ('tim mutu', 'ppi', 'k3')");
            })
            ->pluck('id');

        foreach ($targetRoles as $roleId) {
            $exists = DB::table('tbl_hak_akses')
                ->where('role_id', $roleId)
                ->where('menu_key', 'master_risk_register')
                ->exists();

            if (!$exists) {
                DB::table('tbl_hak_akses')->insert([
                    'role_id' => $roleId,
                    'menu_key' => 'master_risk_register',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('tbl_hak_akses')->where('menu_key', 'master_risk_register')->delete();
    }
};
