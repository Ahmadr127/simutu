<?php

/**
 * Daftar 14 Capability Dinamis (izin fitur / ruang lingkup akses) yang disimpan
 * pada tbl_hak_akses bersama menu_key dan dikelola dari /hak-akses.
 *
 * Sengaja dipisahkan dari config/menu.php agar sidebar.blade.php hanya merender
 * menu navigasi sementara seluruh wewenang fitur tetap ter-cache via User::hasPermission().
 */
return [
    'cap_dashboard_overview' => [
        'label'     => 'Dashboard Overview & IKP Global',
        'deskripsi' => 'Melihat ringkasan 4 kuadran RS dan overview IKP seluruh unit',
        'grup'      => 'Dashboard & Periode',
        'sensitif'  => false,
    ],
    'cap_periode_bypass_closing' => [
        'label'     => 'Bypass Kunci Periode & Closing Bulanan',
        'deskripsi' => 'Tetap dapat mengubah/revisi data saat periode Non-Aktif atau bulan di-closing',
        'grup'      => 'Dashboard & Periode',
        'sensitif'  => true,
    ],
    'cap_indikator_semua_unit' => [
        'label'     => 'Akses Indikator Mutu, SPM, PDSA, & Periode Lintas Unit',
        'deskripsi' => 'Melihat dan mengelola Indikator Mutu, SPM, PDSA, Manajemen Periode, serta filter semua unit di Dashboard',
        'grup'      => 'Indikator Mutu, SPM, & PDSA',
        'sensitif'  => false,
    ],
    'cap_ikp_semua_unit' => [
        'label'     => 'Kelola IKP Lintas Unit, Just Culture, & Master Risiko IKP',
        'deskripsi' => 'Melihat seluruh insiden lintas unit, tab Just Culture, Master Pita/Matriks Risiko, dan Master Referensi',
        'grup'      => 'IKP & Manajemen Risiko',
        'sensitif'  => false,
    ],
    'cap_ikp_just_culture' => [
        'label'     => 'Evaluasi & Cetak Formulir Just Culture IKP',
        'deskripsi' => 'Mengisi, menyimpan, dan mencetak PDF Formulir Just Culture (Tab 5) untuk laporan IKP pada unit binaannya',
        'grup'      => 'IKP & Manajemen Risiko',
        'sensitif'  => true,
    ],
    'cap_mr_kelola_semua_unit' => [
        'label'     => 'Kelola Manajemen Risiko & Pelaporan Eksternal Lintas Unit',
        'deskripsi' => 'Mengelola Risk Register, persetujuan usulan, pemantauan semua unit, dan master Pelaporan Eksternal',
        'grup'      => 'IKP & Manajemen Risiko',
        'sensitif'  => false,
    ],
    'cap_mr_ppi' => [
        'label'     => 'Akses Risiko Kategori Khusus PPI',
        'deskripsi' => 'Mengakses & mengelola ruang lingkup risiko kategori PPI di Master Risk Register',
        'grup'      => 'IKP & Manajemen Risiko',
        'sensitif'  => false,
    ],
    'cap_mr_k3' => [
        'label'     => 'Akses Risiko Kategori Khusus K3',
        'deskripsi' => 'Mengakses & mengelola ruang lingkup risiko kategori K3 di Master Risk Register',
        'grup'      => 'IKP & Manajemen Risiko',
        'sensitif'  => false,
    ],
    'cap_spi_oversight' => [
        'label'     => 'Pantau & Input Temuan Audit SPI Lintas Unit',
        'deskripsi' => 'Melihat seluruh temuan Audit SPI lintas unit dan menambah temuan baru',
        'grup'      => 'Audit SPI',
        'sensitif'  => false,
    ],
    'cap_spi_verifikasi' => [
        'label'     => 'Verifikasi Tindak Lanjut Audit SPI',
        'deskripsi' => 'Memverifikasi status tindak lanjut temuan Audit SPI dan mengelola file temuan',
        'grup'      => 'Audit SPI',
        'sensitif'  => false,
    ],
    'cap_spi_laporan_lengkap' => [
        'label'     => 'Lihat Laporan Lengkap Audit SPI (Rahasia)',
        'deskripsi' => 'Akses baca dan unduh dokumen Laporan Lengkap Audit SPI',
        'grup'      => 'Audit SPI',
        'sensitif'  => true,
    ],
    'cap_spi_laporan_kelola' => [
        'label'     => 'Kelola Laporan Lengkap Audit SPI',
        'deskripsi' => 'Mengunggah dan menghapus dokumen Laporan Lengkap Audit SPI',
        'grup'      => 'Audit SPI',
        'sensitif'  => true,
    ],
    'cap_budaya_kelola' => [
        'label'     => 'Kelola Budaya Keselamatan',
        'deskripsi' => 'Input/edit survei tahunan, CRUD dimensi/sub-indikator, dan pengaturan ambang batas',
        'grup'      => 'Budaya Keselamatan & STARKES',
        'sensitif'  => false,
    ],
    'cap_starkes_kelola' => [
        'label'     => 'Kelola & Nilai Standar Akreditasi (STARKES)',
        'deskripsi' => 'Input skor penilaian EP, update Status TL, import Excel, dan kelola master Bab/EP/ambang',
        'grup'      => 'Budaya Keselamatan & STARKES',
        'sensitif'  => false,
    ],
];
