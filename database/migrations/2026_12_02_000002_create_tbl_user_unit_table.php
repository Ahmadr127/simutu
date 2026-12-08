<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_user_unit')) {
            Schema::create('tbl_user_unit', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('unit_id');
                $table->timestamps();

                $table->unique(['user_id', 'unit_id'], 'tbl_user_unit_user_unit_unique');
                $table->index('unit_id');

                $table->foreign('user_id')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete();

                $table->foreign('unit_id')
                    ->references('id')
                    ->on('tbl_unit')
                    ->cascadeOnDelete();
            });
        }

        // Backfill otomatis seluruh users.unit_id eksisting ke tbl_user_unit
        $now = now();
        $validUnitIds = DB::table('tbl_unit')->pluck('id')->flip()->all();
        $users = DB::table('users')
            ->whereNotNull('unit_id')
            ->select('id', 'unit_id')
            ->get();

        $rows = [];
        foreach ($users as $u) {
            if (isset($validUnitIds[(int) $u->unit_id])) {
                $rows[] = [
                    'user_id' => (int) $u->id,
                    'unit_id' => (int) $u->unit_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (!empty($rows)) {
            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('tbl_user_unit')->insertOrIgnore($chunk);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_user_unit');
    }
};
