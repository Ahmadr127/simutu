<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Memberikan hak akses default menu `ikp` pada role yang sudah ada (kecuali role 1 yang selalu punya akses penuh).
 * Dapat diubah sewaktu-waktu melalui halaman Hak Akses.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $roleIds = DB::table('tbl_role')->where('id', '!=', 1)->pluck('id');

        foreach ($roleIds as $roleId) {
            $exists = DB::table('tbl_hak_akses')
                ->where('role_id', $roleId)
                ->where('menu_key', 'ikp')
                ->exists();

            if (!$exists) {
                DB::table('tbl_hak_akses')->insert([
                    'role_id' => $roleId,
                    'menu_key' => 'ikp',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('tbl_hak_akses')->where('menu_key', 'ikp')->delete();
    }
};
