<?php

namespace Database\Seeders;

use App\Models\tbl_role;
use App\Models\tbl_unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ManajemenRisikoFase3Seeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // 1. Role tambahan (idempoten)
        $roles = [
            ['nama_role' => 'Direktur', 'deskripsi_role' => 'Direktur / Pimpinan Rumah Sakit'],
            ['nama_role' => 'SPI', 'deskripsi_role' => 'Satuan Pengawasan Internal'],
            ['nama_role' => 'PPI', 'deskripsi_role' => 'Komite Pencegahan dan Pengendalian Infeksi'],
            ['nama_role' => 'K3', 'deskripsi_role' => 'Komite Keselamatan dan Kesehatan Kerja Rumah Sakit'],
        ];

        foreach ($roles as $r) {
            $exists = tbl_role::whereRaw('LOWER(TRIM(nama_role)) = ?', [strtolower($r['nama_role'])])->exists();
            if (!$exists) {
                tbl_role::firstOrCreate(
                    ['nama_role' => $r['nama_role']],
                    ['deskripsi_role' => $r['deskripsi_role']]
                );
            }
        }

        // 2. Unit tambahan (idempoten)
        $units = [
            [
                'kode_unit' => 'DIR',
                'nama_unit' => 'Direktur',
                'deskripsi_unit' => 'Direksi / Pimpinan Rumah Sakit',
                'status_unit' => 'aktif',
            ],
            [
                'kode_unit' => 'SPI',
                'nama_unit' => 'SPI',
                'deskripsi_unit' => 'Satuan Pengawasan Internal',
                'status_unit' => 'aktif',
            ],
        ];

        foreach ($units as $u) {
            $exists = tbl_unit::where('kode_unit', $u['kode_unit'])
                ->orWhereRaw('LOWER(TRIM(nama_unit)) = ?', [strtolower($u['nama_unit'])])
                ->exists();
            if (!$exists) {
                tbl_unit::firstOrCreate(
                    ['kode_unit' => $u['kode_unit']],
                    [
                        'nama_unit' => $u['nama_unit'],
                        'deskripsi_unit' => $u['deskripsi_unit'],
                        'status_unit' => $u['status_unit'],
                    ]
                );
            }
        }

        // 3. Master 12 Pelaporan Eksternal Wajib (11 Bulanan + 1 Triwulan PPRA, idempoten)
        $masters = [
            ['kode' => 'INM',    'nama' => 'INM — Indikator Nasional Mutu (Kemenkes)',               'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 1],
            ['kode' => 'HAIs',   'nama' => 'HAIs — Surveilans Infeksi Terkait Layanan Kesehatan',    'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 2],
            ['kode' => 'MPDN',   'nama' => 'MPDN — Maternal Perinatal Death Notification',           'siklus' => 'bulanan',  'deadline_tanggal' => 4,  'urutan' => 3],
            ['kode' => 'SITB',   'nama' => 'SITB — Sistem Informasi Tuberkulosis',                   'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 4],
            ['kode' => 'SIHA',   'nama' => 'SIHA — Sistem Informasi HIV/AIDS & IMS',                 'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 5],
            ['kode' => 'SIGIZI', 'nama' => 'SIGIZI — Sistem Informasi Gizi Terpadu',                 'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 6],
            ['kode' => 'SIGA',   'nama' => 'SIGA — Sistem Informasi Keluarga (BKKBN)',               'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 7],
            ['kode' => 'PPRA',   'nama' => 'PPRA — Program Pengendalian Resistensi Antimikroba',     'siklus' => 'triwulan', 'deadline_tanggal' => 10, 'urutan' => 8],
            ['kode' => 'ASIK',   'nama' => 'ASIK — Aplikasi Sehat IndonesiaKu',                      'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 9],
            ['kode' => 'SIMONA', 'nama' => 'SIMONA — Sistem Informasi Monitoring & Evaluasi Obat',   'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 10],
            ['kode' => 'IRR',    'nama' => 'IRR — Indonesian Renal Registry',                        'siklus' => 'bulanan',  'deadline_tanggal' => 10, 'urutan' => 11],
            ['kode' => 'IKP',    'nama' => 'IKP — Pelaporan Insiden Keselamatan Pasien (KNKP)',      'siklus' => 'bulanan',  'deadline_tanggal' => 30, 'urutan' => 12],
        ];

        $hasSiklus = \Illuminate\Support\Facades\Schema::hasColumn('tbl_pelaporan_eksternal_master', 'siklus');

        foreach ($masters as $m) {
            $payload = [
                'nama' => $m['nama'],
                'deadline_tanggal' => $m['deadline_tanggal'],
                'urutan' => $m['urutan'],
                'is_aktif' => true,
                'updated_at' => $now,
                'created_at' => $now,
            ];
            if ($hasSiklus) {
                $payload['siklus'] = $m['siklus'];
            }

            DB::table('tbl_pelaporan_eksternal_master')->updateOrInsert(
                ['kode' => $m['kode']],
                $payload
            );
        }

        // 4. Hak akses default untuk menu manajemen_risiko, audit_spi, dan pelaporan_eksternal
        $allNonAdminRoles = DB::table('tbl_role')->where('id', '!=', 1)->get(['id', 'nama_role']);
        foreach ($allNonAdminRoles as $roleRow) {
            $roleName = strtolower(trim((string) $roleRow->nama_role));
            $menusToGrant = ['manajemen_risiko', 'audit_spi'];

            if (in_array($roleName, ['tim mutu', 'direktur', 'spi', 'ppi', 'k3'], true) || (int) $roleRow->id === 2) {
                $menusToGrant[] = 'pelaporan_eksternal';
                $menusToGrant[] = 'dashboard';
            }

            foreach ($menusToGrant as $menuKey) {
                $has = DB::table('tbl_hak_akses')
                    ->where('role_id', $roleRow->id)
                    ->where('menu_key', $menuKey)
                    ->exists();
                if (!$has) {
                    DB::table('tbl_hak_akses')->insert([
                        'role_id' => $roleRow->id,
                        'menu_key' => $menuKey,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }
}
