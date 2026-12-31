<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder master modul IKP (Insiden Keselamatan Pasien).
 *
 * Sumber: Master_Data_Laporan_IKP.xlsx (sheet M_Opsi, M_Spesialisasi, M_Dampak_Prob, Matriks_Risiko,
 * M_Tipe_Sub_Insiden, M_Root_Cause, M_Orang_Terlibat, M_Proses, M_Faktor_Kontributor,
 * M_Checklist_Tindakan, dan Ref_ICD10).
 *
 * Idempotent: aman dijalankan berulang (upsert berdasarkan kode). Kolom is_aktif tidak ditimpa
 * saat seeding ulang agar status aktif/nonaktif yang diatur admin tetap terjaga.
 *
 * Jalankan: php artisan db:seed --class=IkpMasterSeeder
 *
 * Catatan: data berstatus "Ditambahkan" pada sumber Excel adalah usulan yang wajib divalidasi
 * Tim KP-RS/PMKP sebelum dipakai di produksi (kolom status_data dan sumber disimpan untuk telusur).
 */
class IkpMasterSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->seedOpsi();
            $this->seedHierarkis('tbl_ikp_spesialisasi', $this->spesialisasi());
            $this->seedHierarkis('tbl_ikp_tipe_insiden', $this->tipeInsiden());
            $this->seedHierarkis('tbl_ikp_root_cause', $this->rootCause());
            $this->seedHierarkis('tbl_ikp_orang_terlibat', $this->orangTerlibat());
            $this->seedHierarkis('tbl_ikp_proses', $this->proses());
            $this->seedHierarkis('tbl_ikp_faktor_kontributor', $this->faktorKontributor());
            $this->seedHierarkis('tbl_ikp_checklist_tindakan', $this->checklistTindakan());
            $this->seedDampak();
            $this->seedProbabilitas();
            $this->seedGradeRisiko();
            $this->seedRefIcd10();
        });
    }

    private function upsertChunks(string $table, array $rows, array $uniqueBy, array $updateCols): void
    {
        $now = now();

        foreach (array_chunk($rows, 100) as $chunk) {
            $chunk = array_map(fn ($row) => $row + ['created_at' => $now, 'updated_at' => $now], $chunk);
            DB::table($table)->upsert($chunk, $uniqueBy, array_merge($updateCols, ['updated_at']));
        }
    }

    private function seedOpsi(): void
    {
        $rows = [];
        foreach ($this->opsi() as [$kelompok, $kode, $nama, $urutan, $keterangan, $status, $sumber]) {
            $rows[] = [
                'kelompok' => $kelompok,
                'kode' => $kode,
                'nama' => $nama,
                'urutan' => $urutan,
                'keterangan' => $keterangan,
                'status_data' => $status,
                'sumber' => $sumber,
                'is_aktif' => true,
            ];
        }

        $this->upsertChunks('tbl_ikp_opsi', $rows, ['kode'], ['kelompok', 'nama', 'urutan', 'keterangan', 'status_data', 'sumber']);
    }

    /**
     * Baris hierarkis diurutkan per level agar induk selalu masuk lebih dulu dari anaknya.
     */
    private function seedHierarkis(string $table, array $data): void
    {
        $rows = [];
        foreach ($data as $i => [$kode, $induk, $level, $nama, $keterangan, $status, $sumber]) {
            $rows[] = [
                'kode' => $kode,
                'kode_induk' => $induk,
                'level' => $level,
                'nama' => $nama,
                'keterangan' => $keterangan,
                'status_data' => $status,
                'sumber' => $sumber,
                'urutan' => $i + 1,
                'is_aktif' => true,
            ];
        }

        usort($rows, fn ($a, $b) => [$a['level'], $a['urutan']] <=> [$b['level'], $b['urutan']]);

        $this->upsertChunks($table, $rows, ['kode'], ['kode_induk', 'level', 'nama', 'keterangan', 'status_data', 'sumber', 'urutan']);
    }

    private function seedDampak(): void
    {
        $rows = [];
        foreach ($this->dampak() as [$kode, $skor, $kategori, $definisi, $padanan, $status, $sumber]) {
            $rows[] = [
                'kode' => $kode,
                'skor' => $skor,
                'kategori' => $kategori,
                'definisi' => $definisi,
                'padanan_aplikasi_lama' => $padanan,
                'status_data' => $status,
                'sumber' => $sumber,
            ];
        }

        $this->upsertChunks('tbl_ikp_dampak', $rows, ['kode'], ['skor', 'kategori', 'definisi', 'padanan_aplikasi_lama', 'status_data', 'sumber']);
    }

    private function seedProbabilitas(): void
    {
        $rows = [];
        foreach ($this->probabilitas() as [$kode, $skor, $kategori, $frekuensi, $status, $sumber]) {
            $rows[] = [
                'kode' => $kode,
                'skor' => $skor,
                'kategori' => $kategori,
                'keterangan_frekuensi' => $frekuensi,
                'status_data' => $status,
                'sumber' => $sumber,
            ];
        }

        $this->upsertChunks('tbl_ikp_probabilitas', $rows, ['kode'], ['skor', 'kategori', 'keterangan_frekuensi', 'status_data', 'sumber']);
    }

    private function seedGradeRisiko(): void
    {
        $rows = [];
        foreach ($this->gradeRisiko() as [$grade, $label, $min, $max, $tindakLanjut, $warna]) {
            $rows[] = [
                'grade' => $grade,
                'label' => $label,
                'skor_min' => $min,
                'skor_max' => $max,
                'tindak_lanjut' => $tindakLanjut,
                'warna_hex' => $warna,
            ];
        }

        $this->upsertChunks('tbl_ikp_grade_risiko', $rows, ['grade'], ['label', 'skor_min', 'skor_max', 'tindak_lanjut', 'warna_hex']);
    }

    private function seedRefIcd10(): void
    {
        $rows = [];
        foreach ($this->refIcd10() as [$kelompok, $kode, $deskripsi, $dipakaiPada]) {
            $rows[] = [
                'kelompok' => $kelompok,
                'kode_rentang' => $kode,
                'deskripsi' => $deskripsi,
                'dipakai_pada' => $dipakaiPada,
            ];
        }

        $this->upsertChunks('tbl_ikp_ref_icd10', $rows, ['kelompok', 'kode_rentang'], ['deskripsi', 'dipakai_pada']);
    }

    // ------------------------------------------------------------------
    // Data sumber (hasil konversi Master_Data_Laporan_IKP.xlsx)
    // ------------------------------------------------------------------

    /** [kelompok, kode, nama, urutan, keterangan, status_data, sumber] */
    private function opsi(): array
    {
        return [
            ['PENANGGUNG_BIAYA', 'PB-01', 'BPJS', 1, null, 'Asli', 'Screenshot'],
            ['PENANGGUNG_BIAYA', 'PB-02', 'Pribadi / Umum', 2, null, 'Diselaraskan', 'Formulir IKP RS Azra'],
            ['PENANGGUNG_BIAYA', 'PB-03', 'Asuransi swasta', 3, null, 'Ditambahkan', 'Formulir IKP RS Azra'],
            ['PENANGGUNG_BIAYA', 'PB-04', 'Perusahaan', 4, null, 'Diselaraskan', 'Formulir IKP RS Azra'],
            ['PENANGGUNG_BIAYA', 'PB-05', 'JAMKESMAS / Jamkesda', 5, null, 'Diselaraskan', 'Formulir IKP RS Azra'],
            ['PENANGGUNG_BIAYA', 'PB-06', 'Lain-lain', 6, null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['PENANGGUNG_BIAYA', 'PB-07', 'ASKES Pemerintah', 7, null, 'Ditambahkan', 'Formulir IKP RS Azra'],
            ['JENIS_KELAMIN', 'JK-01', 'Laki-laki', 1, null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['JENIS_KELAMIN', 'JK-02', 'Perempuan', 2, null, 'Asli', 'Screenshot'],
            ['JENIS_INSIDEN', 'JI-01', 'Kejadian Tidak Diharapkan / KTD (Adverse Event)', 1, 'Asli: Kejadian Tidak diharapkan / KTD (Adverse Event) | Insiden yang mengakibatkan cedera pada pasien', 'Dikoreksi', 'Screenshot'],
            ['JENIS_INSIDEN', 'JI-02', 'Kejadian Sentinel (Sentinel Event)', 2, 'KTD yang mengakibatkan kematian atau cedera serius', 'Asli', 'Screenshot'],
            ['JENIS_INSIDEN', 'JI-03', 'Kejadian Nyaris Cedera / KNC (Near Miss)', 3, 'Insiden belum sampai terpapar ke pasien', 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['JENIS_INSIDEN', 'JI-04', 'Kejadian Tidak Cedera / KTC (No Harm Incident)', 4, 'Insiden sudah terpapar ke pasien tetapi tidak timbul cedera', 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['JENIS_INSIDEN', 'JI-05', 'Kondisi Potensial Cedera / KPC (Reportable Circumstance)', 5, 'Kondisi yang sangat berpotensi menimbulkan cedera, tetapi belum terjadi insiden', 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PELAPOR_PERTAMA', 'PL-01', 'Karyawan', 1, null, 'Asli', 'Screenshot'],
            ['PELAPOR_PERTAMA', 'PL-02', 'Pasien', 2, null, 'Asli', 'Screenshot'],
            ['PELAPOR_PERTAMA', 'PL-03', 'Keluarga / Pendamping Pasien', 3, null, 'Asli', 'Screenshot'],
            ['PELAPOR_PERTAMA', 'PL-04', 'Pengunjung', 4, null, 'Asli', 'Screenshot'],
            ['PELAPOR_PERTAMA', 'PL-05', 'Lain-lain', 5, null, 'Asli', 'Screenshot'],
            ['KATEGORI_PASIEN', 'KP-01', 'Pasien Rawat Inap', 1, null, 'Asli', 'Screenshot'],
            ['KATEGORI_PASIEN', 'KP-02', 'Pasien Rawat Jalan', 2, null, 'Asli', 'Screenshot'],
            ['KATEGORI_PASIEN', 'KP-03', 'Pasien IGD', 3, 'Asli: Pasien UGD | Istilah disamakan dengan "IGD" di daftar lain', 'Dikoreksi', 'Screenshot'],
            ['KATEGORI_PASIEN', 'KP-04', 'Lain-lain', 4, null, 'Asli', 'Screenshot'],
            ['TEMPAT_INSIDEN', 'TP-01', 'Dalam Gedung Fasyankes', 1, null, 'Asli', 'Screenshot'],
            ['TEMPAT_INSIDEN', 'TP-02', 'Luar Gedung Fasyankes', 2, null, 'Asli', 'Screenshot'],
            ['UNIT_TERKAIT', 'UN-01', 'IGD', 1, null, 'Asli', 'Screenshot'],
            ['UNIT_TERKAIT', 'UN-02', 'Rawat Jalan', 2, null, 'Asli', 'Screenshot'],
            ['UNIT_TERKAIT', 'UN-03', 'Rawat Inap termasuk Intensive Care', 3, null, 'Asli', 'Screenshot'],
            ['UNIT_TERKAIT', 'UN-04', 'Laboratorium', 4, null, 'Asli', 'Screenshot'],
            ['UNIT_TERKAIT', 'UN-05', 'Radiologi', 5, null, 'Asli', 'Screenshot'],
            ['UNIT_TERKAIT', 'UN-06', 'Fisioterapi', 6, null, 'Asli', 'Screenshot'],
            ['UNIT_TERKAIT', 'UN-07', 'Kamar Operasi', 7, null, 'Asli', 'Screenshot'],
            ['UNIT_TERKAIT', 'UN-08', 'Farmasi', 8, null, 'Asli', 'Screenshot'],
            ['UNIT_TERKAIT', 'UN-09', 'Gizi', 9, null, 'Asli', 'Screenshot'],
            ['UNIT_TERKAIT', 'UN-10', 'IPSRS', 10, null, 'Asli', 'Screenshot'],
            ['UNIT_TERKAIT', 'UN-11', 'Pendaftaran / Admisi', 11, null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['UNIT_TERKAIT', 'UN-12', 'CSSD / Sterilisasi', 12, null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['UNIT_TERKAIT', 'UN-13', 'Laundry', 13, null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['UNIT_TERKAIT', 'UN-14', 'Kebersihan (Cleaning Service)', 14, null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['UNIT_TERKAIT', 'UN-15', 'Keamanan (Security)', 15, null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['UNIT_TERKAIT', 'UN-16', 'Lain-lain', 16, null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['TINDAK_LANJUT_OLEH', 'TL-01', 'Tim', 1, null, 'Asli', 'Screenshot'],
            ['TINDAK_LANJUT_OLEH', 'TL-02', 'Dokter', 2, null, 'Asli', 'Screenshot'],
            ['TINDAK_LANJUT_OLEH', 'TL-03', 'Perawat', 3, null, 'Asli', 'Screenshot'],
            ['TINDAK_LANJUT_OLEH', 'TL-04', 'Bidan', 4, null, 'Asli', 'Screenshot'],
            ['TINDAK_LANJUT_OLEH', 'TL-05', 'Petugas lainnya', 5, null, 'Asli', 'Screenshot'],
            ['TIPE_HARM', 'TH-01', 'Patofisiologi (diagnosa penyakit)', 1, null, 'Asli', 'Screenshot'],
            ['TIPE_HARM', 'TH-02', 'Cedera (injury)', 2, null, 'Asli', 'Screenshot'],
            ['TIPE_HARM', 'TH-03', 'Lain-lain', 3, null, 'Asli', 'Screenshot'],
            ['TIPE_HARM', 'TH-04', 'Penderitaan (suffering) - nyeri, rasa takut, dll', 4, 'Opsional, tipe harm ICPS', 'Ditambahkan', 'WHO ICPS'],
            ['TIPE_HARM', 'TH-05', 'Kecacatan (disability)', 5, 'Opsional, tipe harm ICPS', 'Ditambahkan', 'WHO ICPS'],
            ['TIPE_HARM', 'TH-06', 'Perubahan bentuk tubuh (disfigurement)', 6, 'Opsional, tipe harm ICPS', 'Ditambahkan', 'WHO ICPS'],
            ['DERAJAT_HARM', 'DH-01', 'Tidak ada (None)', 1, null, 'Ditambahkan', 'WHO ICPS'],
            ['DERAJAT_HARM', 'DH-02', 'Ringan (Mild)', 2, null, 'Ditambahkan', 'WHO ICPS'],
            ['DERAJAT_HARM', 'DH-03', 'Sedang (Moderate)', 3, null, 'Ditambahkan', 'WHO ICPS'],
            ['DERAJAT_HARM', 'DH-04', 'Berat (Severe)', 4, null, 'Ditambahkan', 'WHO ICPS'],
            ['DERAJAT_HARM', 'DH-05', 'Kematian (Death)', 5, null, 'Ditambahkan', 'WHO ICPS'],
            ['CARA_DETEKSI', 'CD-01', 'Berasal dari laporan insiden', 1, null, 'Asli', 'Screenshot'],
            ['CARA_DETEKSI', 'CD-02', 'Mengetahui dari perubahan kondisi pasien', 2, null, 'Asli', 'Screenshot'],
            ['CARA_DETEKSI', 'CD-03', 'Dengan mesin / sistem / perubahan lingkungan / alarm', 3, null, 'Asli', 'Screenshot'],
            ['CARA_DETEKSI', 'CD-04', 'Saat perhitungan / audit / review', 4, null, 'Asli', 'Screenshot'],
            ['CARA_DETEKSI', 'CD-05', 'Saat penilaian risiko secara proaktif', 5, null, 'Asli', 'Screenshot'],
            ['CARA_DETEKSI', 'CD-06', 'Lain-lain', 6, null, 'Asli', 'Screenshot'],
            ['DAMPAK_FASYANKES', 'DF-01', 'Kerusakan fasyankes (property damages)', 1, null, 'Asli', 'Screenshot'],
            ['DAMPAK_FASYANKES', 'DF-02', 'Peningkatan alokasi sumber daya yang dibutuhkan', 2, null, 'Asli', 'Screenshot'],
            ['DAMPAK_FASYANKES', 'DF-03', 'Publikasi media', 3, null, 'Asli', 'Screenshot'],
            ['DAMPAK_FASYANKES', 'DF-04', 'Keluhan', 4, null, 'Asli', 'Screenshot'],
            ['DAMPAK_FASYANKES', 'DF-05', 'Reputasi fasyankes menjadi jelek', 5, null, 'Asli', 'Screenshot'],
            ['DAMPAK_FASYANKES', 'DF-06', 'Konsekuensi hukum', 6, null, 'Asli', 'Screenshot'],
            ['DAMPAK_FASYANKES', 'DF-07', 'Lain-lain', 7, null, 'Asli', 'Screenshot'],
            ['YA_TIDAK', 'YT-01', 'Ya', 1, null, 'Asli', 'Screenshot'],
            ['YA_TIDAK', 'YT-02', 'Tidak', 2, null, 'Asli', 'Screenshot'],
        ];
    }

    /** [kode, kode_induk, level, nama, keterangan, status_data, sumber] */
    private function spesialisasi(): array
    {
        return [
            ['SP01', null, 1, 'Penyakit Dalam dan Subspesialisasinya', null, 'Asli', 'Screenshot'],
            ['SP02', null, 1, 'Anak dan Subspesialisasinya', null, 'Asli', 'Screenshot'],
            ['SP03', null, 1, 'Bedah dan Subspesialisasinya', null, 'Asli', 'Screenshot'],
            ['SP04', null, 1, 'Obstetri Ginekologi dan Subspesialisasinya', null, 'Asli', 'Screenshot'],
            ['SP05', null, 1, 'THT dan Subspesialisasinya', null, 'Asli', 'Screenshot'],
            ['SP06', null, 1, 'Mata dan Subspesialisasinya', null, 'Asli', 'Screenshot'],
            ['SP07', null, 1, 'Saraf dan Subspesialisasinya', null, 'Asli', 'Screenshot'],
            ['SP08', null, 1, 'Anestesi dan Subspesialisasinya', 'Asli: Anastesi dan Subspesialisasinya', 'Dikoreksi', 'Screenshot'],
            ['SP09', null, 1, 'Kulit & Kelamin dan Subspesialisasinya', null, 'Asli', 'Screenshot'],
            ['SP10', null, 1, 'Jantung dan Subspesialisasinya', null, 'Asli', 'Screenshot'],
            ['SP11', null, 1, 'Paru dan Subspesialisasinya', null, 'Asli', 'Screenshot'],
            ['SP12', null, 1, 'Jiwa dan Subspesialisasinya', null, 'Asli', 'Screenshot'],
            ['SP13', null, 1, 'Urologi dan Subspesialisasinya', null, 'Asli', 'Screenshot'],
            ['SP14', null, 1, 'Ortopedi dan Subspesialisasinya', 'Asli: Orthopedi dan Subspesialisasinya', 'Dikoreksi', 'Screenshot'],
            ['SP15', null, 1, 'Gigi dan Mulut dan Subspesialisasinya', 'Kemungkinan ada pada bagian daftar yang terpotong', 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['SP16', null, 1, 'Radiologi dan Subspesialisasinya', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['SP17', null, 1, 'Patologi Klinik dan Patologi Anatomi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['SP18', null, 1, 'Kedokteran Fisik dan Rehabilitasi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['SP19', null, 1, 'Gizi Klinik', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['SP20', null, 1, 'Kedokteran Forensik', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['SP21', null, 1, 'Lain-lain', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
        ];
    }

    /** [kode, kode_induk, level, nama, keterangan, status_data, sumber] */
    private function tipeInsiden(): array
    {
        return [
            ['TI01', null, 1, 'Administrasi', null, 'Asli', 'Screenshot'],
            ['TI01.01', 'TI01', 2, 'Daftar administrasi klinis', 'Pola "Daftar ..." seperti tipe lain; kemungkinan item pada bagian daftar yang terpotong', 'Ditambahkan', 'WHO ICPS'],
            ['TI01.02', 'TI01', 2, 'Serah terima', null, 'Asli', 'Screenshot'],
            ['TI01.03', 'TI01', 2, 'Janji temu / Penjadwalan (Appointment/Booking)', 'Asli: Perjanjian | Padanan ICPS: Booking/Appointments', 'Dikoreksi', 'Screenshot'],
            ['TI01.04', 'TI01', 2, 'Daftar tunggu / Antrian', null, 'Asli', 'Screenshot'],
            ['TI01.05', 'TI01', 2, 'Rujukan / Konsultasi', null, 'Asli', 'Screenshot'],
            ['TI01.06', 'TI01', 2, 'Admisi', null, 'Asli', 'Screenshot'],
            ['TI01.07', 'TI01', 2, 'Keluar / Pulang dari rawat inap', null, 'Asli', 'Screenshot'],
            ['TI01.08', 'TI01', 2, 'Pindah perawatan (Transfer of care)', 'Asli: Pindah Perawatan (Tranfer of care)', 'Dikoreksi', 'Screenshot'],
            ['TI01.09', 'TI01', 2, 'Identifikasi pasien', null, 'Asli', 'Screenshot'],
            ['TI01.10', 'TI01', 2, 'Consent', null, 'Asli', 'Screenshot'],
            ['TI01.11', 'TI01', 2, 'Pembagian tugas', null, 'Asli', 'Screenshot'],
            ['TI01.12', 'TI01', 2, 'Respon terhadap kegawatdaruratan', null, 'Asli', 'Screenshot'],
            ['TI01.13', 'TI01', 2, 'Tidak performed ketika dibutuhkan / Medical check up', null, 'Asli', 'Screenshot'],
            ['TI01.14', 'TI01', 2, 'Tidak lengkap / inadekuat', null, 'Asli', 'Screenshot'],
            ['TI01.15', 'TI01', 2, 'Tidak tersedia', null, 'Asli', 'Screenshot'],
            ['TI01.16', 'TI01', 2, 'Salah pasien', null, 'Asli', 'Screenshot'],
            ['TI01.17', 'TI01', 2, 'Salah proses / pelayanan', null, 'Asli', 'Screenshot'],
            ['TI02', null, 1, 'Proses / Prosedur Pelayanan', null, 'Asli', 'Screenshot'],
            ['TI02.01', 'TI02', 2, 'Skrining / Pencegahan / Medical check up', null, 'Asli', 'Screenshot'],
            ['TI02.02', 'TI02', 2, 'Diagnosis / Assessment', null, 'Asli', 'Screenshot'],
            ['TI02.03', 'TI02', 2, 'Prosedur / Pengobatan / Intervensi', null, 'Asli', 'Screenshot'],
            ['TI02.04', 'TI02', 2, 'General care / Management', null, 'Asli', 'Screenshot'],
            ['TI02.05', 'TI02', 2, 'Test / Investigasi', null, 'Asli', 'Screenshot'],
            ['TI02.06', 'TI02', 2, 'Spesimen / Hasil', null, 'Asli', 'Screenshot'],
            ['TI02.07', 'TI02', 2, 'Belum dipulangkan (Detention / Restraint)', null, 'Asli', 'Screenshot'],
            ['TI02.08', 'TI02', 2, 'Tidak performed ketika dibutuhkan / indikasi', null, 'Asli', 'Screenshot'],
            ['TI02.09', 'TI02', 2, 'Tidak lengkap / inadekuat', null, 'Asli', 'Screenshot'],
            ['TI02.10', 'TI02', 2, 'Tidak tersedia', null, 'Asli', 'Screenshot'],
            ['TI02.11', 'TI02', 2, 'Salah pasien', null, 'Asli', 'Screenshot'],
            ['TI02.12', 'TI02', 2, 'Salah proses / pengobatan / prosedur', null, 'Asli', 'Screenshot'],
            ['TI02.13', 'TI02', 2, 'Salah bagian tubuh / sisi', null, 'Asli', 'Screenshot'],
            ['TI02.14', 'TI02', 2, 'Phlebitis', null, 'Asli', 'Screenshot'],
            ['TI02.15', 'TI02', 2, 'Decubitus', null, 'Asli', 'Screenshot'],
            ['TI02.16', 'TI02', 2, 'Lain-lain (sebutkan)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['TI03', null, 1, 'Dokumentasi', null, 'Asli', 'Screenshot'],
            ['TI03.01', 'TI03', 2, 'Order / Permintaan', null, 'Asli', 'Screenshot'],
            ['TI03.02', 'TI03', 2, 'Chart / Rekam medik / Assessment / Konsultasi', null, 'Asli', 'Screenshot'],
            ['TI03.03', 'TI03', 2, 'Check list', null, 'Asli', 'Screenshot'],
            ['TI03.04', 'TI03', 2, 'Form / Sertifikat', null, 'Asli', 'Screenshot'],
            ['TI03.05', 'TI03', 2, 'Instruksi / Informasi / Kebijakan / SPO / Guideline', null, 'Asli', 'Screenshot'],
            ['TI03.06', 'TI03', 2, 'Label / Stiker / Identifikasi bands / Kartu', null, 'Asli', 'Screenshot'],
            ['TI03.07', 'TI03', 2, 'Surat / E-mail / Rekaman komunikasi', null, 'Asli', 'Screenshot'],
            ['TI03.08', 'TI03', 2, 'Laporan / Hasil / Images', null, 'Asli', 'Screenshot'],
            ['TI03.09', 'TI03', 2, 'Dokumen hilang / tidak tersedia', null, 'Asli', 'Screenshot'],
            ['TI03.10', 'TI03', 2, 'Terlambat mengakses dokumen', null, 'Asli', 'Screenshot'],
            ['TI03.11', 'TI03', 2, 'Salah dokumen / Salah orang', null, 'Asli', 'Screenshot'],
            ['TI03.12', 'TI03', 2, 'Tidak jelas / Membingungkan / Illegible', null, 'Asli', 'Screenshot'],
            ['TI04', null, 1, 'Healthcare Associated Infection (HAIs)', 'Asli: Healthcare Assosiated Infection (HAIs)', 'Dikoreksi', 'Screenshot'],
            ['TI04.01', 'TI04', 2, 'Bakteri', null, 'Asli', 'Screenshot'],
            ['TI04.02', 'TI04', 2, 'Virus', null, 'Asli', 'Screenshot'],
            ['TI04.03', 'TI04', 2, 'Jamur', null, 'Asli', 'Screenshot'],
            ['TI04.04', 'TI04', 2, 'Parasit', null, 'Asli', 'Screenshot'],
            ['TI04.05', 'TI04', 2, 'Protozoa', null, 'Asli', 'Screenshot'],
            ['TI04.06', 'TI04', 2, 'Rickettsia', null, 'Asli', 'Screenshot'],
            ['TI04.07', 'TI04', 2, 'Prion (partikel protein yang infeksius)', 'Asli: Prion (Partikel protein yang nfeksius)', 'Dikoreksi', 'Screenshot'],
            ['TI04.08', 'TI04', 2, 'Organisme tidak teridentifikasi', null, 'Asli', 'Screenshot'],
            ['TI04.09', 'TI04', 2, 'Bloodstream', null, 'Asli', 'Screenshot'],
            ['TI04.10', 'TI04', 2, 'Bagian yang dioperasi', null, 'Asli', 'Screenshot'],
            ['TI04.11', 'TI04', 2, 'Abses', null, 'Asli', 'Screenshot'],
            ['TI04.12', 'TI04', 2, 'Pneumonia', null, 'Asli', 'Screenshot'],
            ['TI04.13', 'TI04', 2, 'Kanul IV', null, 'Asli', 'Screenshot'],
            ['TI04.14', 'TI04', 2, 'Protesis infeksi', null, 'Asli', 'Screenshot'],
            ['TI04.15', 'TI04', 2, 'Drain / tube urin', null, 'Asli', 'Screenshot'],
            ['TI04.16', 'TI04', 2, 'Jaringan lunak', null, 'Asli', 'Screenshot'],
            ['TI04.17', 'TI04', 2, 'Lain-lain (sebutkan)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['TI05', null, 1, 'Medikasi / Cairan Infus', null, 'Asli', 'Screenshot'],
            ['TI05.01', 'TI05', 2, 'Daftar medikasi', null, 'Asli', 'Screenshot'],
            ['TI05.02', 'TI05', 2, 'Daftar cairan infus', null, 'Asli', 'Screenshot'],
            ['TI05.03', 'TI05', 2, 'Peresepan', null, 'Asli', 'Screenshot'],
            ['TI05.04', 'TI05', 2, 'Persiapan / Dispensing', null, 'Asli', 'Screenshot'],
            ['TI05.05', 'TI05', 2, 'Pemaketan', null, 'Asli', 'Screenshot'],
            ['TI05.06', 'TI05', 2, 'Pengantaran', null, 'Asli', 'Screenshot'],
            ['TI05.07', 'TI05', 2, 'Pemberian', null, 'Asli', 'Screenshot'],
            ['TI05.08', 'TI05', 2, 'Supply / pesan', null, 'Asli', 'Screenshot'],
            ['TI05.09', 'TI05', 2, 'Penyimpanan', null, 'Asli', 'Screenshot'],
            ['TI05.10', 'TI05', 2, 'Monitoring', null, 'Asli', 'Screenshot'],
            ['TI05.11', 'TI05', 2, 'Salah pasien', null, 'Asli', 'Screenshot'],
            ['TI05.12', 'TI05', 2, 'Salah obat', null, 'Asli', 'Screenshot'],
            ['TI05.13', 'TI05', 2, 'Salah dosis / kekuatan / frekuensi', null, 'Asli', 'Screenshot'],
            ['TI05.14', 'TI05', 2, 'Salah formulasi / presentasi', null, 'Asli', 'Screenshot'],
            ['TI05.15', 'TI05', 2, 'Salah rute pemberian', null, 'Asli', 'Screenshot'],
            ['TI05.16', 'TI05', 2, 'Salah jumlah', null, 'Asli', 'Screenshot'],
            ['TI05.17', 'TI05', 2, 'Salah dispensing label / instruksi', null, 'Asli', 'Screenshot'],
            ['TI05.18', 'TI05', 2, 'Kontraindikasi', 'Asli: Kontaraindikasi', 'Dikoreksi', 'Screenshot'],
            ['TI05.19', 'TI05', 2, 'Salah penyimpanan', null, 'Asli', 'Screenshot'],
            ['TI05.20', 'TI05', 2, 'Omitted medicine or dose (obat atau dosis terlewat)', 'Asli: Viii. Ommitted medicine or dose', 'Dikoreksi', 'Screenshot'],
            ['TI05.21', 'TI05', 2, 'Obat kedaluwarsa', 'Asli: Obat kadaluarsa | Ejaan baku KBBI', 'Dikoreksi', 'Screenshot'],
            ['TI05.22', 'TI05', 2, 'Adverse drug reaction (reaksi efek samping obat)', null, 'Asli', 'Screenshot'],
            ['TI06', null, 1, 'Transfusi Darah / Produk Darah', 'Asli: Tranfusi darah/ Produl darah', 'Dikoreksi', 'Screenshot'],
            ['TI06.01', 'TI06', 2, 'Produk selular', null, 'Asli', 'Screenshot'],
            ['TI06.02', 'TI06', 2, 'Faktor pembekuan (Clotting factors)', 'Asli: Faktor pembekuan ? Clothing', 'Dikoreksi', 'Screenshot'],
            ['TI06.03', 'TI06', 2, 'Albumin / Protein plasma', 'Asli: Album / Plasma Protein', 'Dikoreksi', 'Screenshot'],
            ['TI06.04', 'TI06', 2, 'Imunoglobulin', null, 'Asli', 'Screenshot'],
            ['TI06.05', 'TI06', 2, 'Produk darah lainnya', 'Asli: Produc selular | Entri ke-5 terbaca duplikat "Produk selular"; diganti "Produk darah lainnya" (ICPS: Other blood products), mohon validasi', 'Dikoreksi', 'Screenshot'],
            ['TI06.06', 'TI06', 2, 'Peresepan', null, 'Asli', 'Screenshot'],
            ['TI06.07', 'TI06', 2, 'Persiapan / Dispensing', null, 'Asli', 'Screenshot'],
            ['TI06.08', 'TI06', 2, 'Pengantaran', null, 'Asli', 'Screenshot'],
            ['TI06.09', 'TI06', 2, 'Pemberian', null, 'Asli', 'Screenshot'],
            ['TI06.10', 'TI06', 2, 'Penyimpanan', null, 'Asli', 'Screenshot'],
            ['TI06.11', 'TI06', 2, 'Monitoring', null, 'Asli', 'Screenshot'],
            ['TI06.12', 'TI06', 2, 'Presentasi / pemaketan', null, 'Asli', 'Screenshot'],
            ['TI06.13', 'TI06', 2, 'Supply / pesan', 'Asli: Suply / pesan', 'Dikoreksi', 'Screenshot'],
            ['TI06.14', 'TI06', 2, 'Salah pasien', null, 'Asli', 'Screenshot'],
            ['TI06.15', 'TI06', 2, 'Salah darah / produk lainnya', null, 'Asli', 'Screenshot'],
            ['TI06.16', 'TI06', 2, 'Salah dosis / kekuatan / frekuensi', null, 'Asli', 'Screenshot'],
            ['TI06.17', 'TI06', 2, 'Salah jumlah', null, 'Asli', 'Screenshot'],
            ['TI06.18', 'TI06', 2, 'Salah label dispensing / instruksi', 'Asli: Salah label dispensing / Intruksi', 'Dikoreksi', 'Screenshot'],
            ['TI06.19', 'TI06', 2, 'Kontraindikasi', 'Asli: Kontraindikasi', 'Dikoreksi', 'Screenshot'],
            ['TI06.20', 'TI06', 2, 'Salah penyimpanan', null, 'Asli', 'Screenshot'],
            ['TI06.21', 'TI06', 2, 'Produk darah atau dosis yang terlewat (omitted)', 'Asli: Obat atau Dosis yang diabaikan', 'Dikoreksi', 'Screenshot'],
            ['TI06.22', 'TI06', 2, 'Darah kedaluwarsa', 'Asli: Darah Kadaluarsa | Ejaan baku KBBI', 'Dikoreksi', 'Screenshot'],
            ['TI06.23', 'TI06', 2, 'Efek samping (Adverse effect)', null, 'Asli', 'Screenshot'],
            ['TI07', null, 1, 'Nutrisi', null, 'Asli', 'Screenshot'],
            ['TI07.01', 'TI07', 2, 'Nutrisi umum', null, 'Asli', 'Screenshot'],
            ['TI07.02', 'TI07', 2, 'Nutrisi khusus', null, 'Asli', 'Screenshot'],
            ['TI07.03', 'TI07', 2, 'Peresepan / Permintaan', null, 'Asli', 'Screenshot'],
            ['TI07.04', 'TI07', 2, 'Persiapan / Manufaktur / memasak', null, 'Asli', 'Screenshot'],
            ['TI07.05', 'TI07', 2, 'Supply / order', null, 'Asli', 'Screenshot'],
            ['TI07.06', 'TI07', 2, 'Penyajian', null, 'Asli', 'Screenshot'],
            ['TI07.07', 'TI07', 2, 'Dispensing / Alokasi / Pengantaran', 'Asli: Dispensing / Alokasi vi. Pengantaran', 'Dikoreksi', 'Screenshot'],
            ['TI07.08', 'TI07', 2, 'Pemberian', null, 'Asli', 'Screenshot'],
            ['TI07.09', 'TI07', 2, 'Penyimpanan', null, 'Asli', 'Screenshot'],
            ['TI07.10', 'TI07', 2, 'Salah pasien', null, 'Asli', 'Screenshot'],
            ['TI07.11', 'TI07', 2, 'Salah diet', null, 'Asli', 'Screenshot'],
            ['TI07.12', 'TI07', 2, 'Salah jumlah', null, 'Asli', 'Screenshot'],
            ['TI07.13', 'TI07', 2, 'Salah frekuensi', null, 'Asli', 'Screenshot'],
            ['TI07.14', 'TI07', 2, 'Salah konsistensi', null, 'Asli', 'Screenshot'],
            ['TI08', null, 1, 'Oksigen / Gas', null, 'Asli', 'Screenshot'],
            ['TI08.01', 'TI08', 2, 'Daftar oksigen / gas terkait', null, 'Asli', 'Screenshot'],
            ['TI08.02', 'TI08', 2, 'Label silinder / warna kode / index pin', null, 'Asli', 'Screenshot'],
            ['TI08.03', 'TI08', 2, 'Peresepan', null, 'Asli', 'Screenshot'],
            ['TI08.04', 'TI08', 2, 'Pemberian', null, 'Asli', 'Screenshot'],
            ['TI08.05', 'TI08', 2, 'Pengantaran', null, 'Asli', 'Screenshot'],
            ['TI08.06', 'TI08', 2, 'Supply / order', null, 'Asli', 'Screenshot'],
            ['TI08.07', 'TI08', 2, 'Penyimpanan', null, 'Asli', 'Screenshot'],
            ['TI08.08', 'TI08', 2, 'Salah pasien', null, 'Asli', 'Screenshot'],
            ['TI08.09', 'TI08', 2, 'Salah gas', null, 'Asli', 'Screenshot'],
            ['TI08.10', 'TI08', 2, 'Salah rate / flow / konsentrasi', null, 'Asli', 'Screenshot'],
            ['TI08.11', 'TI08', 2, 'Salah model pengantaran', null, 'Asli', 'Screenshot'],
            ['TI08.12', 'TI08', 2, 'Kontraindikasi', null, 'Asli', 'Screenshot'],
            ['TI08.13', 'TI08', 2, 'Salah penyimpanan', null, 'Asli', 'Screenshot'],
            ['TI08.14', 'TI08', 2, 'Gagal pemberian', null, 'Asli', 'Screenshot'],
            ['TI08.15', 'TI08', 2, 'Kontaminasi', null, 'Asli', 'Screenshot'],
            ['TI09', null, 1, 'Alat Medis / Alat Kesehatan / Equipment Property', null, 'Asli', 'Screenshot'],
            ['TI09.01', 'TI09', 2, 'Daftar alat medis / alat kesehatan / equipment property', null, 'Asli', 'Screenshot'],
            ['TI09.02', 'TI09', 2, 'Presentasi / pemaketan tidak baik', null, 'Asli', 'Screenshot'],
            ['TI09.03', 'TI09', 2, 'Ketidaktersediaan', null, 'Asli', 'Screenshot'],
            ['TI09.04', 'TI09', 2, 'Inappropriate for task', 'Asli: Inapropiate for task', 'Dikoreksi', 'Screenshot'],
            ['TI09.05', 'TI09', 2, 'Tidak bersih / Tidak steril', null, 'Asli', 'Screenshot'],
            ['TI09.06', 'TI09', 2, 'Kegagalan / Malfungsi', null, 'Asli', 'Screenshot'],
            ['TI09.07', 'TI09', 2, 'Dislodgement / Miskoneksi / Removal', 'Asli: Dislodgement / Miskoneksi / Removel', 'Dikoreksi', 'Screenshot'],
            ['TI09.08', 'TI09', 2, 'User error', null, 'Asli', 'Screenshot'],
            ['TI10', null, 1, 'Perilaku Pasien', null, 'Asli', 'Screenshot'],
            ['TI10.01', 'TI10', 2, 'Tidak kooperatif', null, 'Asli', 'Screenshot'],
            ['TI10.02', 'TI10', 2, 'Tidak pantas / Sikap bermusuhan / Kasar', null, 'Asli', 'Screenshot'],
            ['TI10.03', 'TI10', 2, 'Berisiko / Sembrono / Berbahaya', null, 'Asli', 'Screenshot'],
            ['TI10.04', 'TI10', 2, 'Masalah dengan penggunaan substansi / Abuse', null, 'Asli', 'Screenshot'],
            ['TI10.05', 'TI10', 2, 'Mengganggu (Harassment)', 'Asli: Mengganggu (Harrassment)', 'Dikoreksi', 'Screenshot'],
            ['TI10.06', 'TI10', 2, 'Diskriminatif / Berprasangka', null, 'Asli', 'Screenshot'],
            ['TI10.07', 'TI10', 2, 'Berkeliaran / Melarikan diri', null, 'Asli', 'Screenshot'],
            ['TI10.08', 'TI10', 2, 'Sengaja mencederai diri / Bunuh diri', null, 'Asli', 'Screenshot'],
            ['TI10.09', 'TI10', 2, 'Agresi verbal', null, 'Asli', 'Screenshot'],
            ['TI10.10', 'TI10', 2, 'Kekerasan fisik', null, 'Asli', 'Screenshot'],
            ['TI10.11', 'TI10', 2, 'Kekerasan seksual', null, 'Asli', 'Screenshot'],
            ['TI10.12', 'TI10', 2, 'Kekerasan terhadap mayat', null, 'Asli', 'Screenshot'],
            ['TI10.13', 'TI10', 2, 'Ancaman nyawa', null, 'Asli', 'Screenshot'],
            ['TI11', null, 1, 'Jatuh', null, 'Asli', 'Screenshot'],
            ['TI11.01', 'TI11', 2, 'Tersandung', 'Saran ICD-10 kausa: W01', 'Asli', 'Screenshot'],
            ['TI11.02', 'TI11', 2, 'Slip', 'Saran ICD-10 kausa: W01', 'Asli', 'Screenshot'],
            ['TI11.03', 'TI11', 2, 'Kolaps', 'Saran ICD-10 kausa: W18', 'Asli', 'Screenshot'],
            ['TI11.04', 'TI11', 2, 'Hilang keseimbangan', 'Saran ICD-10 kausa: W18', 'Asli', 'Screenshot'],
            ['TI11.05', 'TI11', 2, 'Velbed', 'Saran ICD-10 kausa: W06', 'Asli', 'Screenshot'],
            ['TI11.06', 'TI11', 2, 'Tempat tidur', 'Saran ICD-10 kausa: W06', 'Asli', 'Screenshot'],
            ['TI11.07', 'TI11', 2, 'Kursi', 'Saran ICD-10 kausa: W07', 'Asli', 'Screenshot'],
            ['TI11.08', 'TI11', 2, 'Stretcher', 'Asli: Strecher | Saran ICD-10 kausa: W08', 'Dikoreksi', 'Screenshot'],
            ['TI11.09', 'TI11', 2, 'Toilet', 'Saran ICD-10 kausa: W18', 'Asli', 'Screenshot'],
            ['TI11.10', 'TI11', 2, 'Peralatan terapi', 'Saran ICD-10 kausa: W18/W19', 'Asli', 'Screenshot'],
            ['TI11.11', 'TI11', 2, 'Tangga', 'Saran ICD-10 kausa: W10', 'Asli', 'Screenshot'],
            ['TI11.12', 'TI11', 2, 'Dibawa / dibantu oleh orang lain', 'Saran ICD-10 kausa: W04', 'Asli', 'Screenshot'],
            ['TI12', null, 1, 'Kecelakaan', null, 'Asli', 'Screenshot'],
            ['TI12.01', 'TI12', 2, 'Terbentur / Tertabrak benda atau orang', 'Pada aplikasi asal, tipe ini tidak memiliki sub tipe', 'Ditambahkan', 'WHO ICPS'],
            ['TI12.02', 'TI12', 2, 'Terjepit', null, 'Ditambahkan', 'WHO ICPS'],
            ['TI12.03', 'TI12', 2, 'Tertusuk / Tersayat benda tajam', null, 'Ditambahkan', 'WHO ICPS'],
            ['TI12.04', 'TI12', 2, 'Terbakar / Melepuh (luka bakar)', null, 'Ditambahkan', 'WHO ICPS'],
            ['TI12.05', 'TI12', 2, 'Tersengat listrik', null, 'Ditambahkan', 'WHO ICPS'],
            ['TI12.06', 'TI12', 2, 'Terpapar bahan berbahaya / Tersiram cairan', null, 'Ditambahkan', 'WHO ICPS'],
            ['TI12.07', 'TI12', 2, 'Lain-lain (sebutkan)', null, 'Ditambahkan', 'WHO ICPS'],
            ['TI13', null, 1, 'Infrastruktur / Bangunan / Benda Lain yang Terpasang Tetap', null, 'Asli', 'Screenshot'],
            ['TI13.01', 'TI13', 2, 'Daftar struktur', null, 'Asli', 'Screenshot'],
            ['TI13.02', 'TI13', 2, 'Daftar bangunan', null, 'Asli', 'Screenshot'],
            ['TI13.03', 'TI13', 2, 'Daftar furniture', null, 'Asli', 'Screenshot'],
            ['TI13.04', 'TI13', 2, 'Inadekuat', null, 'Asli', 'Screenshot'],
            ['TI13.05', 'TI13', 2, 'Damaged / Faulty / Worn', null, 'Asli', 'Screenshot'],
            ['TI13.06', 'TI13', 2, 'Tidak tersedia', null, 'Ditambahkan', 'WHO ICPS'],
            ['TI14', null, 1, 'Resource / Manajemen', null, 'Asli', 'Screenshot'],
            ['TI14.01', 'TI14', 2, 'Ketersediaan / kecukupan fasilitas atau layanan', 'Pada aplikasi asal, tipe ini tidak memiliki sub tipe', 'Ditambahkan', 'WHO ICPS'],
            ['TI14.02', 'TI14', 2, 'Ketersediaan / kecukupan tempat tidur', null, 'Ditambahkan', 'WHO ICPS'],
            ['TI14.03', 'TI14', 2, 'Ketersediaan / kecukupan SDM (jumlah dan kompetensi)', null, 'Ditambahkan', 'WHO ICPS'],
            ['TI14.04', 'TI14', 2, 'Beban kerja / jadwal jaga (shift)', null, 'Ditambahkan', 'WHO ICPS'],
            ['TI14.05', 'TI14', 2, 'Protokol / kebijakan / prosedur / pedoman (tidak tersedia, tidak jelas, tidak terkini)', null, 'Ditambahkan', 'WHO ICPS'],
            ['TI14.06', 'TI14', 2, 'Organisasi tim / pengaturan struktur dan koordinasi', null, 'Ditambahkan', 'WHO ICPS'],
            ['TI14.07', 'TI14', 2, 'Lain-lain (sebutkan)', null, 'Ditambahkan', 'WHO ICPS'],
            ['TI15', null, 1, 'Laboratorium / Patologi', null, 'Asli', 'Screenshot'],
            ['TI15.01', 'TI15', 2, 'Pra-analitik: salah identifikasi pasien / label spesimen', 'Pada aplikasi asal, tipe ini tidak memiliki sub tipe', 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['TI15.02', 'TI15', 2, 'Pra-analitik: salah pengambilan / volume / tabung spesimen', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['TI15.03', 'TI15', 2, 'Pra-analitik: spesimen hilang / rusak / hemolisis', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['TI15.04', 'TI15', 2, 'Pra-analitik: keterlambatan transport spesimen', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['TI15.05', 'TI15', 2, 'Analitik: kesalahan pemeriksaan / kalibrasi / reagen', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['TI15.06', 'TI15', 2, 'Pasca-analitik: hasil salah / terlambat dilaporkan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['TI15.07', 'TI15', 2, 'Pasca-analitik: nilai kritis tidak dilaporkan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['TI15.08', 'TI15', 2, 'Pasca-analitik: salah interpretasi / salah input hasil', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['TI15.09', 'TI15', 2, 'Lain-lain (sebutkan)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
        ];
    }

    /** [kode, kode_induk, level, nama, keterangan, status_data, sumber] */
    private function rootCause(): array
    {
        return [
            ['RC01', null, 1, 'Faktor komunikasi', null, 'Asli', 'Screenshot'],
            ['RC01.01', 'RC01', 2, 'Gangguan komunikasi antara dan di antara tim, staf, dan PPA', null, 'Asli', 'Screenshot'],
            ['RC01.02', 'RC01', 2, 'Gangguan komunikasi saat serah terima atau transisi perawatan', 'Asli: Ganggunan komunikasi saat serah terima atau transisi perawatan', 'Dikoreksi', 'Screenshot'],
            ['RC01.03', 'RC01', 2, 'Gangguan bahasa atau literasi', null, 'Asli', 'Screenshot'],
            ['RC01.04', 'RC01', 2, 'Ketidaktersediaan informasi', null, 'Asli', 'Screenshot'],
            ['RC01.05', 'RC01', 2, 'Salah tafsir informasi', null, 'Asli', 'Screenshot'],
            ['RC01.06', 'RC01', 2, 'Salah menyajikan informasi', null, 'Asli', 'Screenshot'],
            ['RC01.07', 'RC01', 2, 'Lain-lain (sebutkan)', null, 'Asli', 'Screenshot'],
            ['RC02', null, 1, 'Faktor lingkungan', null, 'Asli', 'Screenshot'],
            ['RC02.01', 'RC02', 2, 'Pencahayaan tidak memadai', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC02.02', 'RC02', 2, 'Kebisingan / gangguan (distraksi) di area kerja', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC02.03', 'RC02', 2, 'Lantai licin / permukaan tidak rata', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC02.04', 'RC02', 2, 'Tata letak ruangan / area kerja tidak sesuai', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC02.05', 'RC02', 2, 'Suhu / ventilasi tidak sesuai', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC02.06', 'RC02', 2, 'Ruang kerja sempit / berantakan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC02.07', 'RC02', 2, 'Lain-lain (sebutkan)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC03', null, 1, 'Faktor teknologi informasi peralatan / perangkat / persediaan (suplai) / pelayanan kesehatan', null, 'Asli', 'Screenshot'],
            ['RC03.01', 'RC03', 2, 'Peralatan / perangkat tidak tersedia', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC03.02', 'RC03', 2, 'Peralatan rusak / tidak berfungsi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC03.03', 'RC03', 2, 'Peralatan tidak dikalibrasi / tidak dipelihara', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC03.04', 'RC03', 2, 'Desain peralatan / sistem tidak sesuai', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC03.05', 'RC03', 2, 'Persediaan (suplai) tidak mencukupi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC03.06', 'RC03', 2, 'Sistem informasi (SIMRS) gagal / tidak terintegrasi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC03.07', 'RC03', 2, 'Alarm tidak berfungsi / diabaikan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC03.08', 'RC03', 2, 'Lain-lain (sebutkan)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC04', null, 1, 'Faktor tugas / proses', null, 'Asli', 'Screenshot'],
            ['RC04.01', 'RC04', 2, 'SPO / panduan tidak tersedia', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC04.02', 'RC04', 2, 'SPO / panduan tidak jelas atau tidak terkini', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC04.03', 'RC04', 2, 'SPO tidak dipatuhi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC04.04', 'RC04', 2, 'Tidak ada checklist / alat bantu keputusan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC04.05', 'RC04', 2, 'Asesmen / reasesmen tidak tepat atau tidak dilakukan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC04.06', 'RC04', 2, 'Hasil pemeriksaan tidak tersedia tepat waktu', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC04.07', 'RC04', 2, 'Proses terlalu kompleks / tidak terstandar', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC04.08', 'RC04', 2, 'Lain-lain (sebutkan)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC05', null, 1, 'Faktor kinerja / performance staf', null, 'Asli', 'Screenshot'],
            ['RC05.01', 'RC05', 2, 'Pengetahuan / kompetensi kurang', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC05.02', 'RC05', 2, 'Orientasi / pelatihan kurang', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC05.03', 'RC05', 2, 'Pengalaman kurang', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC05.04', 'RC05', 2, 'Kelelahan / beban kerja tinggi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC05.05', 'RC05', 2, 'Ketidakpatuhan terhadap prosedur', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC05.06', 'RC05', 2, 'Kurang konsentrasi / terdistraksi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC05.07', 'RC05', 2, 'Lain-lain (sebutkan)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC06', null, 1, 'Faktor tim', null, 'Asli', 'Screenshot'],
            ['RC06.01', 'RC06', 2, 'Peran dan tanggung jawab tidak jelas', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC06.02', 'RC06', 2, 'Supervisi / bimbingan kurang', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC06.03', 'RC06', 2, 'Kerja sama tim kurang', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC06.04', 'RC06', 2, 'Koordinasi antar-unit / antar-profesi kurang', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC06.05', 'RC06', 2, 'Tidak ada budaya saling mengingatkan (speak up)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC06.06', 'RC06', 2, 'Lain-lain (sebutkan)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC07', null, 1, 'Faktor manajemen / pengawasan / tenaga kerja', null, 'Asli', 'Screenshot'],
            ['RC07.01', 'RC07', 2, 'Jumlah staf tidak mencukupi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC07.02', 'RC07', 2, 'Komposisi / skill mix staf tidak sesuai', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC07.03', 'RC07', 2, 'Pengawasan tidak memadai', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC07.04', 'RC07', 2, 'Pengaturan jadwal jaga (shift) tidak sesuai', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC07.05', 'RC07', 2, 'Pelatihan / orientasi tidak terjadwal', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC07.06', 'RC07', 2, 'Penempatan tidak sesuai kewenangan klinis / kompetensi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC07.07', 'RC07', 2, 'Lain-lain (sebutkan)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC08', null, 1, 'Budaya organisasi / kepemimpinan', null, 'Asli', 'Screenshot'],
            ['RC08.01', 'RC08', 2, 'Prioritas keselamatan pasien rendah', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC08.02', 'RC08', 2, 'Komitmen pimpinan kurang', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC08.03', 'RC08', 2, 'Budaya menyalahkan (blame culture)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC08.04', 'RC08', 2, 'Pelaporan insiden rendah', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC08.05', 'RC08', 2, 'Kebijakan tidak ditegakkan / tidak diaudit', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC08.06', 'RC08', 2, 'Tidak ada tindak lanjut / umpan balik hasil laporan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['RC08.07', 'RC08', 2, 'Lain-lain (sebutkan)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
        ];
    }

    /** [kode, kode_induk, level, nama, keterangan, status_data, sumber] */
    private function orangTerlibat(): array
    {
        return [
            ['OT01', null, 1, 'Tenaga Medis', null, 'Asli', 'Screenshot'],
            ['OT01.01', 'OT01', 2, 'Dokter umum', null, 'Ditambahkan', 'UU Kesehatan (tenaga kesehatan)'],
            ['OT01.02', 'OT01', 2, 'Dokter spesialis / subspesialis', null, 'Ditambahkan', 'UU Kesehatan (tenaga kesehatan)'],
            ['OT01.03', 'OT01', 2, 'Dokter gigi', null, 'Ditambahkan', 'UU Kesehatan (tenaga kesehatan)'],
            ['OT01.04', 'OT01', 2, 'Dokter gigi spesialis', null, 'Ditambahkan', 'UU Kesehatan (tenaga kesehatan)'],
            ['OT02', null, 1, 'Tenaga Kesehatan', null, 'Asli', 'Screenshot'],
            ['OT02.01', 'OT02', 2, 'Tenaga Psikologi Klinis', 'Asli: Tenaga Psikologis Klinis', 'Dikoreksi', 'UU Kesehatan (tenaga kesehatan)'],
            ['OT02.02', 'OT02', 2, 'Tenaga Keperawatan', null, 'Asli', 'Screenshot'],
            ['OT02.03', 'OT02', 2, 'Tenaga Kebidanan', null, 'Asli', 'Screenshot'],
            ['OT02.04', 'OT02', 2, 'Tenaga Kefarmasian', null, 'Asli', 'Screenshot'],
            ['OT02.05', 'OT02', 2, 'Tenaga Kesehatan Masyarakat', null, 'Asli', 'Screenshot'],
            ['OT02.06', 'OT02', 2, 'Tenaga Kesehatan Lingkungan', null, 'Asli', 'Screenshot'],
            ['OT02.07', 'OT02', 2, 'Tenaga Gizi', null, 'Asli', 'Screenshot'],
            ['OT02.08', 'OT02', 2, 'Tenaga Keterapian Fisik', 'Asli: Tenaga Keterampilan Fisik', 'Dikoreksi', 'UU Kesehatan (tenaga kesehatan)'],
            ['OT02.09', 'OT02', 2, 'Tenaga Keteknisian Medis', 'Asli: Tenaga Ketehnisan Medis', 'Dikoreksi', 'UU Kesehatan (tenaga kesehatan)'],
            ['OT02.10', 'OT02', 2, 'Tenaga Teknik Biomedika', 'Kemungkinan ada pada bagian daftar yang terpotong', 'Ditambahkan', 'UU Kesehatan (tenaga kesehatan)'],
            ['OT02.11', 'OT02', 2, 'Tenaga Kesehatan Tradisional', null, 'Ditambahkan', 'UU Kesehatan (tenaga kesehatan)'],
            ['OT03', null, 1, 'Tenaga Kesehatan Lain', null, 'Asli', 'Screenshot'],
            ['OT04', null, 1, 'Pasien Lain', null, 'Asli', 'Screenshot'],
            ['OT05', null, 1, 'Pengunjung', null, 'Asli', 'Screenshot'],
            ['OT06', null, 1, 'Keluarga / Penunggu Pasien', null, 'Asli', 'Screenshot'],
            ['OT07', null, 1, 'Pasien Sendiri', null, 'Asli', 'Screenshot'],
            ['OT08', null, 1, 'Peserta Didik / Mahasiswa', null, 'Asli', 'Screenshot'],
            ['OT09', null, 1, 'Lain-lain', null, 'Asli', 'Screenshot'],
        ];
    }

    /** [kode, kode_induk, level, nama, keterangan, status_data, sumber] */
    private function proses(): array
    {
        return [
            ['PR01', null, 1, 'Pelayanan di luar gedung / fasyankes', null, 'Asli', 'Screenshot'],
            ['PR01.01', 'PR01', 2, 'Transportasi / ambulans dan rujukan eksternal', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR01.02', 'PR01', 2, 'Layanan kunjungan rumah (home care)', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR01.03', 'PR01', 2, 'Kegiatan pelayanan di komunitas / lapangan', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR01.04', 'PR01', 2, 'Lain-lain', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02', null, 1, 'Pelayanan di dalam gedung fasyankes', null, 'Asli', 'Screenshot'],
            ['PR02.01', 'PR02', 2, 'Rawat Inap', null, 'Asli', 'Screenshot'],
            ['PR02.01.01', 'PR02.01', 3, 'Pre admission', null, 'Asli', 'Screenshot'],
            ['PR02.01.02', 'PR02.01', 3, 'Saat admission (termasuk persiapan operasi)', null, 'Asli', 'Screenshot'],
            ['PR02.01.03', 'PR02.01', 3, 'Saat pengkajian', null, 'Asli', 'Screenshot'],
            ['PR02.01.04', 'PR02.01', 3, 'Saat prosedur / tindakan (termasuk operasi)', null, 'Asli', 'Screenshot'],
            ['PR02.01.05', 'PR02.01', 3, 'Saat perawatan di ruang intensif (ICU/ICCU/HCU/NICU/PICU dll)', null, 'Asli', 'Screenshot'],
            ['PR02.01.06', 'PR02.01', 3, 'Saat perawatan di ruang perawatan', null, 'Asli', 'Screenshot'],
            ['PR02.01.07', 'PR02.01', 3, 'Saat pemulangan pasien / discharge', null, 'Asli', 'Screenshot'],
            ['PR02.01.08', 'PR02.01', 3, 'Saat transfer / rujukan internal', null, 'Asli', 'Screenshot'],
            ['PR02.01.09', 'PR02.01', 3, 'Saat dirujuk eksternal / dikonsul termasuk di ambulans', null, 'Asli', 'Screenshot'],
            ['PR02.02', 'PR02', 2, 'Rawat Jalan', null, 'Asli', 'Screenshot'],
            ['PR02.02.01', 'PR02.02', 3, 'Saat pendaftaran', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02.02.02', 'PR02.02', 3, 'Saat pengkajian / asesmen awal', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02.02.03', 'PR02.02', 3, 'Saat pemeriksaan / konsultasi dokter', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02.02.04', 'PR02.02', 3, 'Saat prosedur / tindakan', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02.02.05', 'PR02.02', 3, 'Saat pemberian obat / edukasi', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02.02.06', 'PR02.02', 3, 'Saat transfer / rujukan internal', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02.02.07', 'PR02.02', 3, 'Saat dirujuk eksternal / dikonsul termasuk di ambulans', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02.02.08', 'PR02.02', 3, 'Saat pemulangan', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02.03', 'PR02', 2, 'Instalasi Gawat Darurat (IGD)', null, 'Asli', 'Screenshot'],
            ['PR02.03.01', 'PR02.03', 3, 'Saat triase', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02.03.02', 'PR02.03', 3, 'Saat pengkajian / asesmen', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02.03.03', 'PR02.03', 3, 'Saat resusitasi / tindakan gawat darurat', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02.03.04', 'PR02.03', 3, 'Saat observasi / perawatan di IGD', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02.03.05', 'PR02.03', 3, 'Saat transfer / rujukan internal (termasuk ke rawat inap)', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02.03.06', 'PR02.03', 3, 'Saat dirujuk eksternal / dikonsul termasuk di ambulans', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02.03.07', 'PR02.03', 3, 'Saat pemulangan', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02.04', 'PR02', 2, 'Penunjang medis (Laboratorium, Radiologi, Farmasi, Rehabilitasi Medik)', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['PR02.05', 'PR02', 2, 'Lain-lain', null, 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
        ];
    }

    /** [kode, kode_induk, level, nama, keterangan, status_data, sumber] */
    private function faktorKontributor(): array
    {
        return [
            ['FK01', null, 1, 'Faktor Staf', 'Asli: FAKTOR STAF / "Staff"', 'Dikoreksi', 'Screenshot'],
            ['FK01.01', 'FK01', 2, '1. Faktor Kognitif', null, 'Asli', 'Screenshot'],
            ['FK01.01.01', 'FK01.01', 3, 'a. Persepsi / Pemahaman', null, 'Asli', 'Screenshot'],
            ['FK01.01.02', 'FK01.01', 3, 'b. Berdasarkan pengetahuan / pemecahan masalah', null, 'Asli', 'Screenshot'],
            ['FK01.02', 'FK01', 2, '2. Faktor Kinerja / Performance', 'Asli: 2. Faktor Kinerja / PerformanceKesalahan Tehnis dalam Penatalaksanaan (Berdasarkan Fisik dan Keterampilan', 'Dikoreksi', 'Screenshot'],
            ['FK01.02.01', 'FK01.02', 3, 'a. Kesalahan teknis dalam penatalaksanaan (berdasarkan fisik-keterampilan)', 'Asli: a. Kesalahan Tehnis dalam Penatalaksanaan (Berdasarkan fisik-keterampilan)', 'Dikoreksi', 'Screenshot'],
            ['FK01.02.02', 'FK01.02', 3, 'b. Kesalahan teknis dalam penatalaksanaan (berdasarkan aturan / prosedur)', 'Asli: b. Kesalahan Tehnis ... (Berdasarkan aturan/ prosudure)', 'Dikoreksi', 'Screenshot'],
            ['FK01.02.03', 'FK01.02', 3, 'c. Melakukan pemilihan / seleksi', null, 'Asli', 'Screenshot'],
            ['FK01.02.04', 'FK01.02', 3, 'd. Bias (cenderung berasumsi / opini tanpa data / fakta)', null, 'Asli', 'Screenshot'],
            ['FK01.03', 'FK01', 2, '3. Tingkah Laku', null, 'Asli', 'Screenshot'],
            ['FK01.03.01', 'FK01.03', 3, 'a. Masalah perhatian', null, 'Asli', 'Screenshot'],
            ['FK01.03.02', 'FK01.03', 3, 'b. Kelelahan / Keletihan', null, 'Asli', 'Screenshot'],
            ['FK01.03.03', 'FK01.03', 3, 'c. Terlalu percaya diri', null, 'Asli', 'Screenshot'],
            ['FK01.03.04', 'FK01.03', 3, 'd. Ketidakpatuhan', null, 'Asli', 'Screenshot'],
            ['FK01.03.05', 'FK01.03', 3, 'e. Pelanggaran dilakukan secara rutin', null, 'Asli', 'Screenshot'],
            ['FK01.03.06', 'FK01.03', 3, 'f. Perilaku berisiko', 'Asli: f. Perilaku beresiko', 'Dikoreksi', 'Screenshot'],
            ['FK01.03.07', 'FK01.03', 3, 'g. Lain-lain', 'Daftar pada tangkapan layar tampak masih dapat di-scroll', 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK01.04', 'FK01', 2, '4. Faktor Komunikasi', null, 'Asli', 'Screenshot'],
            ['FK01.04.01', 'FK01.04', 3, 'a. Metode komunikasi', null, 'Asli', 'Screenshot'],
            ['FK01.04.02', 'FK01.04', 3, 'b. Perbedaan bahasa', null, 'Asli', 'Screenshot'],
            ['FK01.04.03', 'FK01.04', 3, 'c. Awam tentang kesehatan (health literacy)', null, 'Asli', 'Screenshot'],
            ['FK01.04.04', 'FK01.04', 3, 'd. Dengan siapa', null, 'Asli', 'Screenshot'],
            ['FK01.05', 'FK01', 2, '5. Faktor Terkait: Faktor Patologis / Penyakit Pasien', 'Asli: 5. Faktor Faktor terkait : Faktor Patologis /PenyakitPasien', 'Dikoreksi', 'Screenshot'],
            ['FK01.05.01', 'FK01.05', 3, 'a. Klasifikasi penyakit (ICD-9 / ICD-10)', null, 'Asli', 'Screenshot'],
            ['FK01.05.02', 'FK01.05', 3, 'b. Masalah penyalahgunaan', 'Asli: b. Masalah Penyalah gunaan', 'Dikoreksi', 'Screenshot'],
            ['FK02', null, 1, 'Faktor Pasien', null, 'Asli', 'Screenshot'],
            ['FK02.01', 'FK02', 2, '1. Faktor Kognitif', null, 'Asli', 'Screenshot'],
            ['FK02.01.01', 'FK02.01', 3, 'a. Persepsi / Pemahaman', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK02.01.02', 'FK02.01', 3, 'b. Berdasarkan pengetahuan / pemecahan masalah', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK02.02', 'FK02', 2, '2. Tingkah Laku', null, 'Asli', 'Screenshot'],
            ['FK02.02.01', 'FK02.02', 3, 'a. Masalah perhatian', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK02.02.02', 'FK02.02', 3, 'b. Kelelahan / Keletihan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK02.02.03', 'FK02.02', 3, 'c. Terlalu percaya diri', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK02.02.04', 'FK02.02', 3, 'd. Ketidakpatuhan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK02.02.05', 'FK02.02', 3, 'e. Pelanggaran dilakukan secara rutin', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK02.02.06', 'FK02.02', 3, 'f. Perilaku berisiko', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK02.03', 'FK02', 2, '3. Faktor Komunikasi', null, 'Asli', 'Screenshot'],
            ['FK02.03.01', 'FK02.03', 3, 'a. Metode komunikasi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK02.03.02', 'FK02.03', 3, 'b. Perbedaan bahasa', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK02.03.03', 'FK02.03', 3, 'c. Awam tentang kesehatan (health literacy)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK02.03.04', 'FK02.03', 3, 'd. Dengan siapa', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK02.04', 'FK02', 2, '4. Faktor Terkait: Faktor Patologis / Penyakit Pasien', 'Asli: 4. Faktor Faktor terkait : Faktor Patologis /PenyakitPasien', 'Dikoreksi', 'Screenshot'],
            ['FK02.04.01', 'FK02.04', 3, 'a. Klasifikasi penyakit (ICD-9 / ICD-10)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK02.04.02', 'FK02.04', 3, 'b. Masalah penyalahgunaan (zat)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK02.05', 'FK02', 2, '5. Faktor Emosi', null, 'Asli', 'Screenshot'],
            ['FK02.05.01', 'FK02.05', 3, 'a. Cemas / takut', null, 'Ditambahkan', 'WHO ICPS'],
            ['FK02.05.02', 'FK02.05', 3, 'b. Depresi / perubahan suasana hati', null, 'Ditambahkan', 'WHO ICPS'],
            ['FK02.05.03', 'FK02.05', 3, 'c. Marah / frustrasi', null, 'Ditambahkan', 'WHO ICPS'],
            ['FK02.05.04', 'FK02.05', 3, 'd. Lain-lain', null, 'Ditambahkan', 'WHO ICPS'],
            ['FK02.06', 'FK02', 2, '6. Faktor Sosial', null, 'Asli', 'Screenshot'],
            ['FK02.06.01', 'FK02.06', 3, 'a. Dukungan keluarga / sosial kurang', null, 'Ditambahkan', 'WHO ICPS'],
            ['FK02.06.02', 'FK02.06', 3, 'b. Kondisi sosial ekonomi', null, 'Ditambahkan', 'WHO ICPS'],
            ['FK02.06.03', 'FK02.06', 3, 'c. Latar belakang budaya / kepercayaan', null, 'Ditambahkan', 'WHO ICPS'],
            ['FK02.06.04', 'FK02.06', 3, 'd. Lain-lain', null, 'Ditambahkan', 'WHO ICPS'],
            ['FK03', null, 1, 'Faktor Eksternal', 'Asli: FAKTOR EKTERNAL', 'Dikoreksi', 'Screenshot'],
            ['FK03.01', 'FK03', 2, '1. Lingkungan Alam', null, 'Asli', 'Screenshot'],
            ['FK03.01.01', 'FK03.01', 3, 'a. Cuaca / bencana alam', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK03.01.02', 'FK03.01', 3, 'b. Banjir / gempa / kebakaran', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK03.01.03', 'FK03.01', 3, 'c. Kondisi geografis / akses', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK03.02', 'FK03', 2, '2. Produk, Teknologi, Infrastruktur', 'Asli: 2. Produk Teknologi insfrastruktur', 'Dikoreksi', 'Screenshot'],
            ['FK03.02.01', 'FK03.02', 3, 'a. Peralatan / alat kesehatan dari pemasok', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK03.02.02', 'FK03.02', 3, 'b. Obat / bahan medis habis pakai (produk)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK03.02.03', 'FK03.02', 3, 'c. Teknologi informasi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK03.02.04', 'FK03.02', 3, 'd. Utilitas (listrik, air, gas medis)', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK03.03', 'FK03', 2, '3. Pelayanan, Sistem, Kebijakan', 'Asli: 3. Pelayanan, Sistem , Kebijakan', 'Dikoreksi', 'Screenshot'],
            ['FK03.03.01', 'FK03.03', 3, 'a. Regulasi / kebijakan pemerintah', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK03.03.02', 'FK03.03', 3, 'b. Sistem pembiayaan / jaminan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK03.03.03', 'FK03.03', 3, 'c. Sistem rujukan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK03.03.04', 'FK03.03', 3, 'd. Layanan pihak ketiga / vendor', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04', null, 1, 'Faktor Fasyankes', null, 'Asli', 'Screenshot'],
            ['FK04.01', 'FK04', 2, '1. Kebijakan, Prosedur, Protokol, Proses', null, 'Asli', 'Screenshot'],
            ['FK04.01.01', 'FK04.01', 3, 'a. Tidak tersedia', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04.01.02', 'FK04.01', 3, 'b. Tidak jelas / tidak terkini', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04.01.03', 'FK04.01', 3, 'c. Tidak disosialisasikan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04.01.04', 'FK04.01', 3, 'd. Tidak dipatuhi / tidak diaudit', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04.02', 'FK04', 2, '2. Keputusan Organisasi, Budaya Organisasi', null, 'Asli', 'Screenshot'],
            ['FK04.02.01', 'FK04.02', 3, 'a. Prioritas keselamatan pasien', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04.02.02', 'FK04.02', 3, 'b. Struktur dan kewenangan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04.02.03', 'FK04.02', 3, 'c. Budaya menyalahkan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04.02.04', 'FK04.02', 3, 'd. Kepemimpinan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04.03', 'FK04', 2, '3. Kerja Sama Tim', 'Asli: 3. Kerjasama Tims', 'Dikoreksi', 'Screenshot'],
            ['FK04.03.01', 'FK04.03', 3, 'a. Koordinasi antar-disiplin', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04.03.02', 'FK04.03', 3, 'b. Supervisi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04.03.03', 'FK04.03', 3, 'c. Komunikasi tim', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04.03.04', 'FK04.03', 3, 'd. Peran dan tanggung jawab', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04.04', 'FK04', 2, '4. Sumber Daya / Beban Kerja', null, 'Asli', 'Screenshot'],
            ['FK04.04.01', 'FK04.04', 3, 'a. Jumlah staf', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04.04.02', 'FK04.04', 3, 'b. Kompetensi / skill mix', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04.04.03', 'FK04.04', 3, 'c. Sarana dan peralatan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04.04.04', 'FK04.04', 3, 'd. Beban kerja / shift', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK04.04.05', 'FK04.04', 3, 'e. Anggaran', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK05', null, 1, 'Faktor Lingkungan', null, 'Asli', 'Screenshot'],
            ['FK05.01', 'FK05', 2, '1. Lingkungan fisik / Infrastruktur', null, 'Asli', 'Screenshot'],
            ['FK05.01.01', 'FK05.01', 3, 'a. Pencahayaan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK05.01.02', 'FK05.01', 3, 'b. Lantai / permukaan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK05.01.03', 'FK05.01', 3, 'c. Tata ruang / desain', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK05.01.04', 'FK05.01', 3, 'd. Kebisingan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK05.01.05', 'FK05.01', 3, 'e. Suhu / ventilasi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK05.02', 'FK05', 2, '2. Lokasi yang jauh dari fasilitas pelayanan (Remote area)', null, 'Asli', 'Screenshot'],
            ['FK05.02.01', 'FK05.02', 3, 'a. Jarak / akses transportasi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK05.02.02', 'FK05.02', 3, 'b. Keterbatasan SDM / alat', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK05.02.03', 'FK05.02', 3, 'c. Keterbatasan komunikasi / jaringan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK05.03', 'FK05', 2, '3. Asesmen risiko lingkungan / Evaluasi keselamatan lingkungan', 'Asli: 3. Asesmen resiko lingkungan/ Evaluasi keselamatan lingkungan', 'Dikoreksi', 'Screenshot'],
            ['FK05.03.01', 'FK05.03', 3, 'a. Asesmen belum dilakukan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK05.03.02', 'FK05.03', 3, 'b. Hasil asesmen tidak ditindaklanjuti', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK05.03.03', 'FK05.03', 3, 'c. Evaluasi berkala tidak dilakukan', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK05.04', 'FK05', 2, '4. Regulasi / Kode yang digunakan saat ini', null, 'Asli', 'Screenshot'],
            ['FK05.04.01', 'FK05.04', 3, 'a. Tidak sesuai standar bangunan / akreditasi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
            ['FK05.04.02', 'FK05.04', 3, 'b. Perubahan regulasi belum diadopsi', null, 'Ditambahkan', 'Usulan (validasi PMKP)'],
        ];
    }

    /** [kode, kode_induk, level, nama, keterangan, status_data, sumber] */
    private function checklistTindakan(): array
    {
        return [
            ['CK01', null, 1, '8. Faktor Mitigasi', null, 'Asli', 'Screenshot'],
            ['CK01.01', 'CK01', 2, 'a. Untuk Pasien', null, 'Asli', 'Screenshot'],
            ['CK01.01.01', 'CK01.01', 3, 'Langsung ditangani / direspon', null, 'Asli', 'Screenshot'],
            ['CK01.01.02', 'CK01.01', 3, 'Dilakukan penatalaksanaan / tindakan / prosedur', null, 'Asli', 'Screenshot'],
            ['CK01.01.03', 'CK01.01', 3, 'Pasien dirujuk', null, 'Asli', 'Screenshot'],
            ['CK01.01.04', 'CK01.01', 3, 'Pemberian edukasi / penjelasan kepada pasien dan keluarga', 'Asli: PemberianEdukasi / Penjelasan kepada Pasien dan keluarga', 'Dikoreksi', 'Screenshot'],
            ['CK01.01.05', 'CK01.01', 3, 'Menyatakan empati', null, 'Asli', 'Screenshot'],
            ['CK01.02', 'CK01', 2, 'b. Untuk Fasyankes', null, 'Asli', 'Screenshot'],
            ['CK01.02.01', 'CK01.02', 3, 'Kepatuhan terhadap SOP', null, 'Asli', 'Screenshot'],
            ['CK01.02.02', 'CK01.02', 3, 'Ketersediaan, kecukupan dan siap pakai sarana prasarana, alat kesehatan / alat pendukung manajemen (ATK)', null, 'Asli', 'Screenshot'],
            ['CK01.02.03', 'CK01.02', 3, 'Perbaikan dokumen', null, 'Asli', 'Screenshot'],
            ['CK01.03', 'CK01', 2, 'c. Untuk Faktor Penyebab Terkait', null, 'Asli', 'Screenshot'],
            ['CK01.03.01', 'CK01.03', 3, 'Faktor keamanan / lingkungan fisik', null, 'Asli', 'Screenshot'],
            ['CK01.03.02', 'CK01.03', 3, 'Faktor pengendalian infeksi', null, 'Asli', 'Screenshot'],
            ['CK01.03.03', 'CK01.03', 3, 'Faktor pemberian terapi', null, 'Asli', 'Screenshot'],
            ['CK01.03.04', 'CK01.03', 3, 'Faktor alat kesehatan', null, 'Asli', 'Screenshot'],
            ['CK02', null, 1, '13. Tindakan Perbaikan', null, 'Asli', 'Screenshot'],
            ['CK02.01', 'CK02', 2, 'a. Kepada Pasien', null, 'Asli', 'Screenshot'],
            ['CK02.01.01', 'CK02.01', 3, 'Penatalaksanaan penyakit', 'Asli: Penata laksanaan penyakit', 'Dikoreksi', 'Screenshot'],
            ['CK02.01.02', 'CK02.01', 3, 'Penatalaksanaan cedera', 'Asli: Penata laksanaan cedera', 'Dikoreksi', 'Screenshot'],
            ['CK02.01.03', 'CK02.01', 3, 'Penatalaksanaan disabilitas', 'Asli: Penata laksanaan disabilitas', 'Dikoreksi', 'Screenshot'],
            ['CK02.01.04', 'CK02.01', 3, 'Pemberian kompensasi', null, 'Asli', 'Screenshot'],
            ['CK02.01.05', 'CK02.01', 3, 'Pernyataan empati', null, 'Asli', 'Screenshot'],
            ['CK02.02', 'CK02', 2, 'b. Kepada Fasyankes', null, 'Asli', 'Screenshot'],
            ['CK02.02.01', 'CK02.02', 3, 'Pengelolaan media / hubungan masyarakat', null, 'Asli', 'Screenshot'],
            ['CK02.02.02', 'CK02.02', 3, 'Penatalaksanaan keluhan / complain', 'Asli: Penatalaksanaan Keluhan / complain', 'Dikoreksi', 'Screenshot'],
            ['CK02.02.03', 'CK02.02', 3, 'Penatalaksanaan klaim / manajemen risiko', null, 'Asli', 'Screenshot'],
            ['CK02.02.04', 'CK02.02', 3, 'Debriefing / konseling petugas', null, 'Asli', 'Screenshot'],
            ['CK02.02.05', 'CK02.02', 3, 'Pemberitahuan internal (memorandum / surat edaran dll)', null, 'Asli', 'Screenshot'],
            ['CK02.02.06', 'CK02.02', 3, 'Rekonsiliasi obat', null, 'Asli', 'Screenshot'],
            ['CK02.02.07', 'CK02.02', 3, 'Perubahan budaya', null, 'Asli', 'Screenshot'],
            ['CK02.02.08', 'CK02.02', 3, 'Edukasi dan pelatihan petugas', null, 'Asli', 'Screenshot'],
            ['CK03', null, 1, '14. Tindakan untuk Mengurangi Risiko', null, 'Asli', 'Screenshot'],
            ['CK03.01', 'CK03', 2, 'a. Kepada Pasien', null, 'Asli', 'Screenshot'],
            ['CK03.01.01', 'CK03.01', 3, 'Pemberian pelayanan optimal', null, 'Asli', 'Screenshot'],
            ['CK03.01.02', 'CK03.01', 3, 'Pemberian edukasi / pelatihan', null, 'Asli', 'Screenshot'],
            ['CK03.01.03', 'CK03.01', 3, 'Membuat SOP untuk mendukung pasien', 'Asli: membuat SOP untuk mendukun gpasien', 'Dikoreksi', 'Screenshot'],
            ['CK03.01.04', 'CK03.01', 3, 'Membuat pemantauan alat kesehatan', null, 'Asli', 'Screenshot'],
            ['CK03.01.05', 'CK03.01', 3, 'Menyediakan sarana prasarana dalam penyediaan obat di farmasi', null, 'Asli', 'Screenshot'],
            ['CK03.02', 'CK03', 2, 'b. Kepada Petugas', null, 'Asli', 'Screenshot'],
            ['CK03.02.01', 'CK03.02', 3, 'Orientasi', null, 'Asli', 'Screenshot'],
            ['CK03.02.02', 'CK03.02', 3, 'Pelatihan', null, 'Asli', 'Screenshot'],
            ['CK03.02.03', 'CK03.02', 3, 'Supervisi', null, 'Asli', 'Screenshot'],
            ['CK03.02.04', 'CK03.02', 3, 'Pengaturan beban kerja', null, 'Asli', 'Screenshot'],
            ['CK03.02.05', 'CK03.02', 3, 'Ketersediaan regulasi: kebijakan, SOP dan daftar periksa', null, 'Asli', 'Screenshot'],
            ['CK03.02.06', 'CK03.02', 3, 'Jumlah petugas yang berkualitas memadai', null, 'Asli', 'Screenshot'],
            ['CK03.03', 'CK03', 2, 'c. Untuk Fasyankes / Lingkungan', null, 'Asli', 'Screenshot'],
            ['CK03.03.01', 'CK03.03', 3, 'Menyesuaikan lingkungan fisik dengan kebutuhan fasyankes', null, 'Asli', 'Screenshot'],
            ['CK03.03.02', 'CK03.03', 3, 'Pengaturan akses ke pelayanan', null, 'Asli', 'Screenshot'],
            ['CK03.03.03', 'CK03.03', 3, 'Melakukan RCA (root cause analysis)', null, 'Asli', 'Screenshot'],
            ['CK03.03.04', 'CK03.03', 3, 'Pemenuhan kode / spesifikasi / peraturan saat ini', null, 'Asli', 'Screenshot'],
            ['CK03.03.05', 'CK03.03', 3, 'Pengaturan akses kepada regulasi: kebijakan, SPO', null, 'Asli', 'Screenshot'],
            ['CK03.03.06', 'CK03.03', 3, 'Meningkatkan kepemimpinan / petunjuk', null, 'Asli', 'Screenshot'],
            ['CK03.03.07', 'CK03.03', 3, 'Kesesuaian petugas dengan tugas dan kompetensinya', null, 'Asli', 'Screenshot'],
            ['CK03.03.08', 'CK03.03', 3, 'Meningkatkan budaya keselamatan', null, 'Asli', 'Screenshot'],
            ['CK03.04', 'CK03', 2, 'd. Faktor yang Mempengaruhi', null, 'Asli', 'Screenshot'],
            ['CK03.04.01', 'CK03.04', 3, 'Ketersediaan sarana prasarana', null, 'Asli', 'Screenshot'],
            ['CK03.04.02', 'CK03.04', 3, 'Pemantauan', null, 'Asli', 'Screenshot'],
        ];
    }

    /** [kode, skor, kategori, definisi, padanan_aplikasi_lama, status_data, sumber] */
    private function dampak(): array
    {
        return [
            ['DMP1', 1, 'Tidak signifikan', 'Tidak ada cedera', '(tidak ada padanan; belum tersedia di aplikasi lama)', 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
            ['DMP2', 2, 'Minor', 'Cedera ringan, mis. luka lecet; dapat diatasi dengan P3K', 'Cedera Ringan', 'Dikoreksi', 'KKP-RS / Permenkes 11/2017'],
            ['DMP3', 3, 'Moderat', 'Cedera sedang: berkurangnya fungsi motorik/sensorik/psikologis/intelektual (reversibel) tidak berhubungan dengan penyakit; atau memperpanjang perawatan', 'Cedera Reversibel / Cedera Sedang', 'Dikoreksi', 'KKP-RS / Permenkes 11/2017'],
            ['DMP4', 4, 'Mayor', 'Cedera luas/berat: kehilangan fungsi motorik/sensorik/psikologis/intelektual (irreversibel) tidak berhubungan dengan penyakit', 'Cedera Irreversibel / Cedera Berat', 'Dikoreksi', 'KKP-RS / Permenkes 11/2017'],
            ['DMP5', 5, 'Katastropik', 'Kematian yang tidak berhubungan dengan perjalanan penyakit', '(tidak ada padanan; belum tersedia di aplikasi lama)', 'Ditambahkan', 'KKP-RS / Permenkes 11/2017'],
        ];
    }

    /** [kode, skor, kategori, keterangan_frekuensi, status_data, sumber] */
    private function probabilitas(): array
    {
        return [
            ['PRB1', 1, 'Sangat jarang (>5 tahun/kali)', 'Dapat terjadi lebih dari 5 tahun sekali', 'Asli', 'Screenshot'],
            ['PRB2', 2, 'Jarang (>2-5 tahun/kali)', 'Dapat terjadi setiap lebih dari 2 sampai 5 tahun', 'Asli', 'Screenshot'],
            ['PRB3', 3, 'Mungkin (1-2 tahun/kali)', 'Dapat terjadi setiap 1 sampai 2 tahun', 'Asli', 'Screenshot'],
            ['PRB4', 4, 'Sering (beberapa kali/tahun)', 'Dapat terjadi beberapa kali dalam setahun', 'Asli', 'Screenshot'],
            ['PRB5', 5, 'Sangat sering (tiap minggu/bulan)', 'Dapat terjadi setiap minggu atau setiap bulan', 'Asli', 'Screenshot'],
        ];
    }

    /** [grade, label, skor_min, skor_max, tindak_lanjut, warna_hex] */
    private function gradeRisiko(): array
    {
        return [
            ['biru', 'Biru', 1, 3, 'Risiko rendah: investigasi sederhana oleh atasan langsung unit; target selesai sekitar 1 minggu', '#3B82F6'],
            ['hijau', 'Hijau', 4, 7, 'Risiko moderat: investigasi sederhana oleh atasan langsung unit; target selesai sekitar 2 minggu', '#22C55E'],
            ['kuning', 'Kuning', 8, 14, 'Risiko tinggi: investigasi komprehensif / RCA oleh Tim KP di fasyankes; target selesai sekitar 45 hari', '#EAB308'],
            ['merah', 'Merah', 15, 25, 'Risiko ekstrem: investigasi komprehensif / RCA oleh Tim KP di fasyankes; target selesai sekitar 45 hari', '#EF4444'],
        ];
    }

    /** [kelompok, kode_rentang, deskripsi, dipakai_pada] */
    private function refIcd10(): array
    {
        return [
            ['Cedera (Bab XIX)', 'S00-S09', 'Cedera kepala', 'Field Cedera'],
            ['Cedera (Bab XIX)', 'S10-S19', 'Cedera leher', 'Field Cedera'],
            ['Cedera (Bab XIX)', 'S20-S29', 'Cedera toraks', 'Field Cedera'],
            ['Cedera (Bab XIX)', 'S30-S39', 'Cedera perut, punggung bawah, tulang belakang lumbosakral, dan panggul', 'Field Cedera'],
            ['Cedera (Bab XIX)', 'S40-S49', 'Cedera bahu dan lengan atas', 'Field Cedera'],
            ['Cedera (Bab XIX)', 'S50-S59', 'Cedera siku dan lengan bawah', 'Field Cedera'],
            ['Cedera (Bab XIX)', 'S60-S69', 'Cedera pergelangan tangan dan tangan', 'Field Cedera'],
            ['Cedera (Bab XIX)', 'S70-S79', 'Cedera pinggul dan paha', 'Field Cedera'],
            ['Cedera (Bab XIX)', 'S80-S89', 'Cedera lutut dan tungkai bawah', 'Field Cedera'],
            ['Cedera (Bab XIX)', 'S90-S99', 'Cedera pergelangan kaki dan kaki', 'Field Cedera'],
            ['Cedera (Bab XIX)', 'T00-T07', 'Cedera multipel / regio tubuh tidak spesifik', 'Field Cedera'],
            ['Cedera (Bab XIX)', 'T08-T14', 'Cedera bagian tubuh yang tidak ditentukan', 'Field Cedera'],
            ['Cedera (Bab XIX)', 'T20-T32', 'Luka bakar dan korosi', 'Field Cedera'],
            ['Cedera (Bab XIX)', 'T36-T50', 'Keracunan oleh obat dan zat biologis', 'Field Cedera'],
            ['Cedera (Bab XIX)', 'T80-T88', 'Komplikasi perawatan medis dan bedah', 'Field Cedera'],
            ['Kausa cedera (Bab XX)', 'W01', 'Jatuh pada level yang sama karena terpeleset, tersandung, atau terhuyung', 'Field Kausa Cedera (Jatuh)'],
            ['Kausa cedera (Bab XX)', 'W03', 'Jatuh lain pada level yang sama akibat tabrakan/didorong orang lain', 'Field Kausa Cedera (Jatuh)'],
            ['Kausa cedera (Bab XX)', 'W04', 'Jatuh saat dibawa atau dibantu orang lain', 'Field Kausa Cedera (Jatuh)'],
            ['Kausa cedera (Bab XX)', 'W05', 'Jatuh yang melibatkan kursi roda', 'Field Kausa Cedera (Jatuh)'],
            ['Kausa cedera (Bab XX)', 'W06', 'Jatuh yang melibatkan tempat tidur', 'Field Kausa Cedera (Jatuh)'],
            ['Kausa cedera (Bab XX)', 'W07', 'Jatuh yang melibatkan kursi', 'Field Kausa Cedera (Jatuh)'],
            ['Kausa cedera (Bab XX)', 'W08', 'Jatuh yang melibatkan furnitur lain', 'Field Kausa Cedera (Jatuh)'],
            ['Kausa cedera (Bab XX)', 'W10', 'Jatuh pada dan dari tangga/anak tangga', 'Field Kausa Cedera (Jatuh)'],
            ['Kausa cedera (Bab XX)', 'W18', 'Jatuh lain pada level yang sama', 'Field Kausa Cedera (Jatuh)'],
            ['Kausa cedera (Bab XX)', 'W19', 'Jatuh yang tidak ditentukan', 'Field Kausa Cedera (Jatuh)'],
            ['Kausa cedera (Bab XX)', 'W20-W49', 'Paparan kekuatan mekanik tak bernyawa (terbentur, terjepit, tertusuk, dll)', 'Field Kausa Cedera (Kecelakaan)'],
            ['Kausa cedera (Bab XX)', 'X00-X19', 'Paparan asap, api, panas dan zat panas', 'Field Kausa Cedera (Kecelakaan)'],
            ['Kausa cedera (Bab XX)', 'X40-X49', 'Keracunan akibat paparan zat beracun yang tidak disengaja', 'Field Kausa Cedera'],
            ['Kausa cedera (Bab XX)', 'Y40-Y59', 'Obat, medikamen, dan zat biologis yang menyebabkan efek samping pada penggunaan terapeutik', 'Field Kausa Cedera (Medikasi)'],
            ['Kausa cedera (Bab XX)', 'Y60-Y69', 'Kejadian tidak diinginkan saat tindakan bedah dan perawatan medis (misadventure)', 'Field Kausa Cedera (Prosedur)'],
            ['Kausa cedera (Bab XX)', 'Y70-Y82', 'Alat medis terkait insiden dalam penggunaan diagnostik dan terapeutik', 'Field Kausa Cedera (Alat)'],
            ['Kausa cedera (Bab XX)', 'Y83-Y84', 'Prosedur bedah dan tindakan medis lain sebagai penyebab reaksi abnormal/komplikasi', 'Field Kausa Cedera (Prosedur)'],
            ['Patofisiologi', 'A00-R99', 'Bab I-XVIII: penyakit dan gejala/tanda; dipakai pada field diagnosa jika tipe harm "Patofisiologi"', 'Field Diagnosa Patofisiologi'],
        ];
    }
}
