<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResetPostgresSequences extends Command
{
    protected $signature = 'db:reset-sequences {--schema=public : Nama schema PostgreSQL}';

    protected $description = 'Menyelaraskan seluruh sequence PostgreSQL agar >= MAX(id) pada masing-masing tabel';

    public function handle(): int
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->warn('Perintah db:reset-sequences hanya berlaku untuk koneksi PostgreSQL.');
            return self::SUCCESS;
        }

        $schema = trim((string) $this->option('schema')) ?: 'public';
        $dbName = DB::selectOne('SELECT current_database() AS db')->db ?? '?';

        // Temukan seluruh pasangan (table, column, sequence) dari pg_depend DAN column_default nextval(...)
        $rows = DB::select("
            SELECT DISTINCT
                c.relname AS table_name,
                a.attname AS column_name,
                seq_ns.nspname || '.' || seq.relname AS seq_fqn,
                seq.relname AS seq_name
            FROM pg_class seq
            JOIN pg_namespace seq_ns ON seq_ns.oid = seq.relnamespace
            JOIN pg_depend d ON d.objid = seq.oid AND d.deptype IN ('a', 'i')
            JOIN pg_class c ON c.oid = d.refobjid
            JOIN pg_namespace c_ns ON c_ns.oid = c.relnamespace
            JOIN pg_attribute a ON a.attrelid = c.oid AND a.attnum = d.refobjsubid
            WHERE seq.relkind = 'S'
              AND c.relkind = 'r'
              AND c_ns.nspname = ?
            UNION
            SELECT DISTINCT
                cols.table_name,
                cols.column_name,
                pg_get_serial_sequence(quote_ident(cols.table_schema) || '.' || quote_ident(cols.table_name), cols.column_name) AS seq_fqn,
                regexp_replace(
                    COALESCE(pg_get_serial_sequence(quote_ident(cols.table_schema) || '.' || quote_ident(cols.table_name), cols.column_name), ''),
                    '^[^.]+\\.',
                    ''
                ) AS seq_name
            FROM information_schema.columns cols
            WHERE cols.table_schema = ?
              AND cols.column_default LIKE 'nextval(%'
              AND pg_get_serial_sequence(quote_ident(cols.table_schema) || '.' || quote_ident(cols.table_name), cols.column_name) IS NOT NULL
            ORDER BY 1, 2
        ", [$schema, $schema]);

        if (empty($rows)) {
            $this->info("Tidak ada sequence yang ditemukan di schema {$schema} ({$dbName}).");
            return self::SUCCESS;
        }

        $synced = 0;
        $fixedBehind = 0;

        foreach ($rows as $r) {
            $tbl = str_replace('"', '""', (string) $r->table_name);
            $col = str_replace('"', '""', (string) $r->column_name);
            $sch = str_replace('"', '""', $schema);
            $seqFqn = (string) $r->seq_fqn;

            $beforeRow = DB::selectOne(
                "SELECT last_value FROM pg_sequences WHERE schemaname = ? AND sequencename = ?",
                [$schema, $r->seq_name]
            );
            $beforeVal = $beforeRow?->last_value !== null ? (int) $beforeRow->last_value : null;

            $maxVal = DB::selectOne("SELECT MAX(\"{$col}\") AS m FROM \"{$sch}\".\"{$tbl}\"")->m;

            if ($maxVal === null || (int) $maxVal <= 0) {
                // Tabel kosong: set ke 1 dengan is_called = false agar insert berikutnya mendapat ID 1
                DB::selectOne('SELECT setval(?, 1, false)', [$seqFqn]);
            } else {
                $target = (int) $maxVal;
                if ($beforeVal !== null && $beforeVal < $target) {
                    $fixedBehind++;
                    $this->warn("  [FIX] {$r->table_name}.{$r->column_name} ({$r->seq_name}): {$beforeVal} -> {$target}");
                }
                DB::selectOne('SELECT setval(?, ?, true)', [$seqFqn, $target]);
            }

            $synced++;
        }

        $this->info("Selesai menyelaraskan {$synced} sequence di database '{$dbName}' (diperbaiki dari tertinggal: {$fixedBehind}).");

        return self::SUCCESS;
    }
}
