<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_starkes_aturan')) {
            return;
        }

        Schema::table('tbl_starkes_aturan', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_starkes_aturan', 'warna_hijau')) {
                $table->string('warna_hijau', 16)->default('#059669');
            }
            if (!Schema::hasColumn('tbl_starkes_aturan', 'warna_kuning')) {
                $table->string('warna_kuning', 16)->default('#d97706');
            }
            if (!Schema::hasColumn('tbl_starkes_aturan', 'warna_merah')) {
                $table->string('warna_merah', 16)->default('#dc2626');
            }
        });

        DB::table('tbl_starkes_aturan')
            ->whereNull('warna_hijau')
            ->update(['warna_hijau' => '#059669']);
        DB::table('tbl_starkes_aturan')
            ->whereNull('warna_kuning')
            ->update(['warna_kuning' => '#d97706']);
        DB::table('tbl_starkes_aturan')
            ->whereNull('warna_merah')
            ->update(['warna_merah' => '#dc2626']);

        Cache::forget('starkes_aturan_config');
    }

    public function down(): void
    {
        if (!Schema::hasTable('tbl_starkes_aturan')) {
            return;
        }

        Schema::table('tbl_starkes_aturan', function (Blueprint $table) {
            foreach (['warna_hijau', 'warna_kuning', 'warna_merah'] as $col) {
                if (Schema::hasColumn('tbl_starkes_aturan', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Cache::forget('starkes_aturan_config');
    }
};
