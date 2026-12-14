<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_budaya_threshold')) {
            Schema::create('tbl_budaya_threshold', function (Blueprint $table) {
                $table->id();
                $table->decimal('batas_tinggi', 5, 2)->default(75.00);
                $table->decimal('batas_rendah', 5, 2)->default(60.00);
                $table->string('label_tinggi', 60)->default('Budaya Tinggi');
                $table->string('label_rendah', 60)->default('Budaya Rendah');
                $table->string('label_fokus', 60)->default('Fokus Perbaikan');
                $table->string('warna_tinggi', 15)->default('#007774');
                $table->string('warna_rendah', 15)->default('#eab308');
                $table->string('warna_fokus', 15)->default('#ef4444');
                $table->timestamps();
            });
        }

        if (Schema::hasTable('tbl_budaya_threshold') && DB::table('tbl_budaya_threshold')->count() === 0) {
            DB::table('tbl_budaya_threshold')->insert([
                'batas_tinggi' => 75.00,
                'batas_rendah' => 60.00,
                'label_tinggi' => 'Budaya Tinggi',
                'label_rendah' => 'Budaya Rendah',
                'label_fokus' => 'Fokus Perbaikan',
                'warna_tinggi' => '#007774',
                'warna_rendah' => '#eab308',
                'warna_fokus' => '#ef4444',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_budaya_threshold');
    }
};
