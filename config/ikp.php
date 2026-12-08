<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Hak akses khusus modul IKP
    |--------------------------------------------------------------------------
    | Tim Mutu dapat melihat seluruh laporan, melakukan investigasi (Bagian C),
    | dan mengelola semua data. Unit lain hanya melihat/mengubah laporan unitnya
    | sendiri dan tidak mengisi Bagian C.
    */
    'tim_mutu_role_ids' => [1, 2],
    'tim_mutu_unit_ids' => [1, 2],

    'status' => [
        'draft' => 'Draf',
        'dilaporkan' => 'Dilaporkan',
        'investigasi' => 'Investigasi',
        'ditugaskan' => 'Ditugaskan',
        'selesai' => 'Selesai',
    ],

    'jenis_insiden_singkat' => [
        'JI-01' => 'KTD',
        'JI-02' => 'Sentinel',
        'JI-03' => 'KNC',
        'JI-04' => 'KTC',
        'JI-05' => 'KPC',
    ],

    /*
    |--------------------------------------------------------------------------
    | Sasaran Keselamatan Pasien (SKP)
    |--------------------------------------------------------------------------
    */
    'skp' => [
        1 => 'Ketepatan identifikasi pasien',
        2 => 'Peningkatan komunikasi yang efektif',
        3 => 'Peningkatan keamanan obat yang perlu diwaspadai',
        4 => 'Kepastian tepat lokasi, tepat prosedur, tepat pasien',
        5 => 'Pengurangan risiko infeksi terkait pelayanan kesehatan',
        6 => 'Pengurangan risiko pasien jatuh',
    ],

    /*
    | Pemetaan tipe/sub tipe insiden ke SKP untuk kartu dashboard.
    | Master data Excel tidak memuat SKP, sehingga pemetaan ini adalah usulan
    | dan perlu divalidasi Tim PMKP. Cukup ubah array ini bila kebijakan berbeda.
    */
    'skp_tipe' => [
        'TI04' => [5],   // Healthcare Associated Infection
        'TI05' => [3],   // Medikasi / Cairan Infus
        'TI11' => [6],   // Jatuh
    ],

    'skp_sub_tipe' => [
        'TI01.02' => [2], // Serah terima
        'TI01.08' => [2], // Pindah perawatan (transfer of care)
        'TI01.09' => [1], // Identifikasi pasien
        'TI01.16' => [1], // Salah pasien
        'TI02.11' => [1], // Salah pasien
        'TI02.13' => [4], // Salah bagian tubuh / sisi
        'TI05.11' => [1], // Salah pasien (medikasi)
        'TI06.14' => [1], // Salah pasien (transfusi)
        'TI07.10' => [1], // Salah pasien (nutrisi)
        'TI08.08' => [1], // Salah pasien (oksigen / gas)
    ],
];
