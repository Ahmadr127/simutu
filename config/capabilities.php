<?php

/**
 * Daftar 17 Capability Dinamis (izin fitur / ruang lingkup akses) yang disimpan
 * pada tbl_hak_akses bersama menu_key dan dikelola dari /hak-akses.
 *
 * Sengaja dipisahkan dari config/menu.php agar sidebar.blade.php hanya merender
 * menu navigasi sementara seluruh wewenang fitur tetap ter-cache via User::hasPermission().
 */
return [
    'cap_dashboard_overview' => [
        'label'       => 'Dashboard Overview & IKP Global',
        'deskripsi'   => 'Melihat ringkasan 4 kuadran RS dan overview IKP seluruh unit',
        'grup'        => 'Dashboard & Periode',
        'lintas_unit' => false,
        'sensitif'    => false,
    ],
    'cap_periode_bypass_closing' => [
        'label'       => 'Bypass Kunci Periode & Closing Bulanan',
        'deskripsi'   => 'Tetap dapat mengubah/revisi data saat periode Non-Aktif atau bulan di-closing',
        'grup'        => 'Dashboard & Periode',
        'lintas_unit' => false,
        'sensitif'    => true,
    ],
    'cap_indikator_semua_unit' => [
        'label'       => 'Akses Indikator Mutu, SPM, PDSA, & Periode Lintas Unit',
        'deskripsi'   => 'Melihat dan mengelola Indikator Mutu, Profil INM, SPM, Assign/Approve PDSA, Manajemen Periode, serta filter semua unit di Dashboard',
        'grup'        => 'Indikator Mutu, SPM, & PDSA',
        'lintas_unit' => true,
        'sensitif'    => true,
    ],
    'cap_profil_edit' => [
        'label'       => 'Edit Profil Indikator Unit',
        'deskripsi'   => 'Mengisi dan menyunting Profil/Kamus Indikator pada unit binaan sendiri (non-INM).',
        'grup'        => 'Indikator Mutu, SPM, & PDSA',
        'scope'       => 'unit_binaan',
        'lintas_unit' => false,
        'sensitif'    => false,
    ],
    'cap_ikp_investigasi' => [
        'label'       => 'Investigasi & Analisa Sederhana IKP (Tab 3)',
        'deskripsi'   => 'Mengisi dan melengkapi Bagian C (Hasil Investigasi & Analisa Sederhana) pada laporan IKP unit kerja; role tanpa izin ini cukup melakukan Lapor Awal (Bagian A & B)',
        'grup'        => 'Insiden Keselamatan Pasien (IKP)',
        'scope'       => 'unit_binaan',
        'lintas_unit' => false,
        'sensitif'    => false,
    ],
    'cap_ikp_just_culture' => [
        'label'       => 'Evaluasi & Cetak Formulir Just Culture IKP',
        'deskripsi'   => 'Mengisi, menyimpan, dan mencetak PDF Formulir Just Culture (Tab 5) untuk laporan IKP pada unit binaannya',
        'grup'        => 'Insiden Keselamatan Pasien (IKP)',
        'scope'       => 'unit_binaan',
        'lintas_unit' => false,
        'sensitif'    => false,
    ],
    'cap_ikp_semua_unit' => [
        'label'       => 'Akses Seluruh IKP Lintas Unit RS & Master Risiko IKP',
        'deskripsi'   => 'Membuka SEMUA laporan IKP dari seluruh unit RS, Tab 4 Rekomendasi, Tugas/Selesai, Master Pita/Matriks Risiko, dan Master Referensi. JANGAN aktifkan untuk Manager/Koordinator unit — gunakan izin Just Culture per unit binaan di atas.',
        'grup'        => 'Insiden Keselamatan Pasien (IKP)',
        'lintas_unit' => true,
        'sensitif'    => true,
    ],
    'cap_mr_kelola_semua_unit' => [
        'label'       => 'Kelola Manajemen Risiko & Pelaporan Eksternal Lintas Unit',
        'deskripsi'   => 'Mengelola Risk Register, persetujuan usulan, pemantauan semua unit, dan master Pelaporan Eksternal',
        'grup'        => 'Manajemen Risiko & Pelaporan Eksternal',
        'lintas_unit' => true,
        'sensitif'    => true,
    ],
    'cap_mr_ppi' => [
        'label'       => 'Akses Risiko Kategori Khusus PPI',
        'deskripsi'   => 'Mengakses & mengelola ruang lingkup risiko kategori PPI di Master Risk Register',
        'grup'        => 'Manajemen Risiko & Pelaporan Eksternal',
        'lintas_unit' => false,
        'sensitif'    => false,
    ],
    'cap_mr_k3' => [
        'label'       => 'Akses Risiko Kategori Khusus K3',
        'deskripsi'   => 'Mengakses & mengelola ruang lingkup risiko kategori K3 di Master Risk Register',
        'grup'        => 'Manajemen Risiko & Pelaporan Eksternal',
        'lintas_unit' => false,
        'sensitif'    => false,
    ],
    'cap_spi_oversight' => [
        'label'       => 'Pantau & Input Temuan Audit SPI Lintas Unit',
        'deskripsi'   => 'Melihat seluruh temuan Audit SPI lintas unit dan menambah temuan baru',
        'grup'        => 'Audit SPI',
        'lintas_unit' => true,
        'sensitif'    => true,
    ],
    'cap_spi_upload' => [
        'label'       => 'Unggah & Kelola Bukti Tindak Lanjut Audit SPI',
        'deskripsi'   => 'Mengunggah, mengganti, dan menghapus dokumen bukti tindak lanjut Audit SPI untuk unit kerja sendiri',
        'grup'        => 'Audit SPI',
        'scope'       => 'unit_binaan',
        'lintas_unit' => false,
        'sensitif'    => false,
    ],
    'cap_spi_verifikasi' => [
        'label'       => 'Verifikasi Tindak Lanjut Audit SPI',
        'deskripsi'   => 'Memverifikasi status tindak lanjut temuan Audit SPI dan mengelola file temuan',
        'grup'        => 'Audit SPI',
        'lintas_unit' => false,
        'sensitif'    => false,
    ],
    'cap_spi_laporan_lengkap' => [
        'label'       => 'Lihat Laporan Lengkap Audit SPI (Rahasia)',
        'deskripsi'   => 'Akses baca dan unduh dokumen Laporan Lengkap Audit SPI',
        'grup'        => 'Audit SPI',
        'lintas_unit' => false,
        'sensitif'    => true,
    ],
    'cap_spi_laporan_kelola' => [
        'label'       => 'Kelola Laporan Lengkap Audit SPI',
        'deskripsi'   => 'Mengunggah dan menghapus dokumen Laporan Lengkap Audit SPI',
        'grup'        => 'Audit SPI',
        'lintas_unit' => false,
        'sensitif'    => true,
    ],
    'cap_budaya_kelola' => [
        'label'       => 'Kelola Budaya Keselamatan',
        'deskripsi'   => 'Input/edit survei tahunan, CRUD dimensi/sub-indikator, dan pengaturan ambang batas',
        'grup'        => 'Budaya Keselamatan & STARKES',
        'lintas_unit' => false,
        'sensitif'    => false,
    ],
    'cap_starkes_kelola' => [
        'label'       => 'Kelola & Nilai Standar Akreditasi (STARKES)',
        'deskripsi'   => 'Input skor penilaian EP, update Status TL, import Excel, dan kelola master Bab/EP/ambang',
        'grup'        => 'Budaya Keselamatan & STARKES',
        'lintas_unit' => false,
        'sensitif'    => false,
    ],
];
