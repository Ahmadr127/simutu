<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // 1. tbl_ikp: optimasi filter tahun + status_laporan, unit_id + status_laporan, dan join unit_terkait
        if (Schema::hasTable('tbl_ikp')) {
            DB::statement('CREATE INDEX IF NOT EXISTS idx_ikp_year_status ON tbl_ikp ((EXTRACT(YEAR FROM tgl_waktu_insiden)::int), status_laporan)');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_ikp_tgl_status ON tbl_ikp (tgl_waktu_insiden, status_laporan)');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_ikp_unit_status ON tbl_ikp (unit_id, status_laporan)');
        }
        if (Schema::hasTable('tbl_ikp_opsi_pilihan')) {
            DB::statement('CREATE INDEX IF NOT EXISTS idx_ikp_opsi_pilihan_field_ikp ON tbl_ikp_opsi_pilihan (field, ikp_id, opsi_kode)');
        }

        // 2. tbl_risk_registers: (tahun, kategori, status_aktif) & (unit_id, tahun)
        if (Schema::hasTable('tbl_risk_registers')) {
            DB::statement('CREATE INDEX IF NOT EXISTS idx_risk_reg_tahun_kat_aktif ON tbl_risk_registers (tahun, kategori, status_aktif)');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_risk_reg_unit_tahun ON tbl_risk_registers (unit_id, tahun)');
        }

        // 3. tbl_risk_monitorings: (tahun, bulan, status_kejadian)
        if (Schema::hasTable('tbl_risk_monitorings')) {
            DB::statement('CREATE INDEX IF NOT EXISTS idx_risk_mon_tahun_bulan_status ON tbl_risk_monitorings (tahun, bulan, status_kejadian)');
        }

        // 4. tbl_spi_audits: (tahun, quarter, status_verifikasi) & (unit_id, status_verifikasi)
        if (Schema::hasTable('tbl_spi_audits')) {
            DB::statement('CREATE INDEX IF NOT EXISTS idx_spi_tahun_q_status ON tbl_spi_audits (tahun, quarter, status_verifikasi)');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_spi_unit_status ON tbl_spi_audits (unit_id, status_verifikasi)');
        }

        // 5. tbl_pelaporan_eksternal_logs: (tahun, bulan)
        if (Schema::hasTable('tbl_pelaporan_eksternal_logs')) {
            DB::statement('CREATE INDEX IF NOT EXISTS idx_pe_logs_tahun_bulan ON tbl_pelaporan_eksternal_logs (tahun, bulan)');
        }

        // 6. tbl_hak_akses: (role_id, menu_key) untuk percepat lookup hak akses saat cache miss
        if (Schema::hasTable('tbl_hak_akses')) {
            DB::statement('CREATE INDEX IF NOT EXISTS idx_hak_akses_role_menu ON tbl_hak_akses (role_id, menu_key)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $indexes = [
            'idx_ikp_year_status',
            'idx_ikp_tgl_status',
            'idx_ikp_unit_status',
            'idx_ikp_opsi_pilihan_field_ikp',
            'idx_risk_reg_tahun_kat_aktif',
            'idx_risk_reg_unit_tahun',
            'idx_risk_mon_tahun_bulan_status',
            'idx_spi_tahun_q_status',
            'idx_spi_unit_status',
            'idx_pe_logs_tahun_bulan',
            'idx_hak_akses_role_menu',
        ];

        foreach ($indexes as $idx) {
            DB::statement("DROP INDEX IF EXISTS {$idx}");
        }
    }
};
