<?php

return [
    'menu_utama' => [
        'title' => 'Menu Utama',
        'icon' => 'ri-dashboard-line',
        'menus' => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'route' => 'dashboard'],
            ['key' => 'grafik_indikator', 'label' => 'Grafik Indikator', 'route' => 'dashboard.indikator-mutu'],
            ['key' => 'master_indikator', 'label' => 'Master Indikator', 'route' => 'master-indikator.index'],
            ['key' => 'kamus_indikator', 'label' => 'Profil Indikator', 'route' => 'kamus-indikator.index', 'deskripsi' => 'Akses baca Master Indikator & halaman Profil Indikator unit sendiri.'],
            ['key' => 'laporan_analis', 'label' => 'Pengisian Indikator', 'route' => 'laporan-analis.index'],
            ['key' => 'laporan_validator', 'label' => 'Validasi Indikator', 'route' => 'laporan-validator.index', 'deskripsi' => 'Validasi Indikator Mutu, Verifikasi Profil Indikator, & Verifikasi Tahap 1 Audit SPI (Manager).'],
            ['key' => 'analisa_data', 'label' => 'Analisa Indikator', 'route' => 'analisa-data.index'],
            ['key' => 'pdsa', 'label' => 'PDSA', 'route' => 'pdsa.index'],
            ['key' => 'master_spm', 'label' => 'Master SPM', 'route' => 'master-spm.index'],
            ['key' => 'laporan_spm', 'label' => 'Pengisian SPM', 'route' => 'laporan-spm.index'],
            ['key' => 'analisa_spm', 'label' => 'Analisa SPM', 'route' => 'analisa-spm.index'],
            ['key' => 'starkes_dashboard', 'label' => 'Dashboard STARKES', 'route' => 'starkes.dashboard'],
            ['key' => 'starkes_master', 'label' => 'Master STARKES', 'route' => 'starkes.master'],
            ['key' => 'starkes_capaian', 'label' => 'Capaian Standar STARKES', 'route' => 'starkes.capaian'],
            ['key' => 'ikp', 'label' => 'Insiden Keselamatan Pasien', 'route' => 'ikp.index'],
            ['key' => 'master_risk_register', 'label' => 'Master Risk Register', 'route' => 'manajemen-risiko.master.index'],
            ['key' => 'manajemen_risiko', 'label' => 'Manajemen Risiko', 'route' => 'manajemen-risiko.index'],
            ['key' => 'audit_spi', 'label' => 'Audit SPI', 'route' => 'audit-spi.index'],
            ['key' => 'pelaporan_eksternal', 'label' => 'Pelaporan Eksternal', 'route' => 'pelaporan-eksternal.index'],
            ['key' => 'budaya_keselamatan', 'label' => 'Budaya Keselamatan', 'route' => 'budaya-keselamatan.index'],

        ]
    ],
    'manajemen_data_mutu' => [
        'title' => 'Manajemen Data',
        'icon' => 'ri-list-check-2',
        'menus' => [
            ['key' => 'kategori_imprs', 'label' => 'Kategori IMPRS', 'route' => 'kategori-imprs.index'],
            ['key' => 'jenis_indikator', 'label' => 'Jenis Indikator', 'route' => 'jenis-indikator.index'],
            ['key' => 'dimensi_mutu', 'label' => 'Dimensi Mutu', 'route' => 'dimensi-mutu.index'],
            ['key' => 'periode_analisis_data', 'label' => 'Periode Analisis Data', 'route' => 'periode-analisis-data.index'],
            ['key' => 'periode_pengumpulan_data', 'label' => 'Periode Pengumpulan Data', 'route' => 'periode-pengumpulan-data.index'],
            ['key' => 'penyajian_data', 'label' => 'Penyajian Data', 'route' => 'penyajian-data.index'],
            ['key' => 'metode_pengumpulan_data', 'label' => 'Metode Pengumpulan Data', 'route' => 'metode-pengumpulan-data.index'],
        ]
    ],
    'pengaturan' => [
        'title' => 'Pengaturan',
        'icon' => 'ri-database-2-line',
        'menus' => [
            ['key' => 'hak_akses', 'label' => 'Hak Akses', 'route' => 'hak-akses.index', 'admin_only' => true],
            ['key' => 'manajemen_user', 'label' => 'Manajemen User', 'route' => 'manajemen-user.index', 'admin_only' => true],
            ['key' => 'manage_role', 'label' => 'Manajemen Role', 'route' => 'manajemen-role.index', 'admin_only' => true],
            ['key' => 'manajemen_unit', 'label' => 'Manajemen Unit', 'route' => 'manajemen-unit.index'],
            ['key' => 'periode_mutu', 'label' => 'Manajemen Periode', 'route' => 'periode-mutu.index'],
        ]
    ]
];
