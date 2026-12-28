<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengubah 5 Foreign Key transaksi yang mengacu ke tbl_unit(id) dari ON DELETE CASCADE
 * menjadi ON DELETE RESTRICT agar data transaksi tidak pernah ikut terhapus berantai.
 *
 * Pivot tbl_user_unit (unit_id & user_id) sengaja tetap ON DELETE CASCADE.
 */
return new class extends Migration
{
    /** @var array<int, array{table:string, column:string, constraint:string}> */
    private array $targets = [
        ['table' => 'tbl_spi_audits',             'column' => 'unit_id', 'constraint' => 'tbl_spi_audits_unit_id_foreign'],
        ['table' => 'tbl_spm',                    'column' => 'unit_id', 'constraint' => 'tbl_spm_unit_id_foreign'],
        ['table' => 'tbl_spm_laporan_dan_analis', 'column' => 'unit_id', 'constraint' => 'tbl_spm_laporan_unit_id_foreign'],
        ['table' => 'tbl_spm_hasil_analisa',      'column' => 'unit_id', 'constraint' => 'tbl_spm_analisa_unit_id_foreign'],
        ['table' => 'tbl_ikp_notifications',      'column' => 'unit_id', 'constraint' => 'tbl_ikp_notifications_unit_id_foreign'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->targets as $t) {
            $this->rebuildUnitFk($t['table'], $t['column'], $t['constraint'], 'RESTRICT');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->targets as $t) {
            $this->rebuildUnitFk($t['table'], $t['column'], $t['constraint'], 'CASCADE');
        }
    }

    private function rebuildUnitFk(string $table, string $column, string $constraintName, string $onDelete): void
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
            return;
        }

        // Cari seluruh FK eksisting pada (table, column) yang merujuk ke tbl_unit
        $existingFks = DB::select("
            SELECT con.conname
            FROM pg_constraint con
            JOIN pg_class src ON src.oid = con.conrelid
            JOIN pg_class tgt ON tgt.oid = con.confrelid
            JOIN pg_namespace ns ON ns.oid = src.relnamespace
            JOIN pg_attribute att ON att.attrelid = src.oid AND att.attnum = ANY(con.conkey)
            WHERE con.contype = 'f'
              AND ns.nspname = 'public'
              AND src.relname = ?
              AND tgt.relname = 'tbl_unit'
              AND att.attname = ?
        ", [$table, $column]);

        foreach ($existingFks as $fk) {
            $name = str_replace('"', '""', (string) $fk->conname);
            DB::statement("ALTER TABLE \"{$table}\" DROP CONSTRAINT IF EXISTS \"{$name}\"");
        }

        $safeCon = str_replace('"', '""', $constraintName);
        DB::statement(
            "ALTER TABLE \"{$table}\" ADD CONSTRAINT \"{$safeCon}\" "
            . "FOREIGN KEY (\"{$column}\") REFERENCES \"tbl_unit\"(\"id\") ON DELETE {$onDelete}"
        );
    }
};
