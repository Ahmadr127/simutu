<?php

namespace Database\Seeders;

use App\Models\Ikp\Ikp;
use App\Services\Ikp\RisikoIkpService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class IkpDummy2026Seeder extends Seeder
{
    public function run(): void
    {
        $risikoService = app(RisikoIkpService::class);
        $now = now();

        $records = [
            // 1. Januari — Biru (KPC, selesai)
            [
                'unit_id' => 10, // NS 1
                'created_by' => 2,
                'status_laporan' => Ikp::STATUS_SELESAI,
                'umur_tahun' => 54, 'umur_bulan' => 2, 'umur_hari' => 0,
                'penanggung_biaya_kode' => 'PB-01',
                'jenis_kelamin_kode' => 'JK-01',
                'tgl_pelayanan' => '2026-01-12',
                'tgl_waktu_insiden' => '2026-01-14 09:15:00',
                'insiden' => 'Lantai koridor ruang rawat inap NS 1 licin tanpa rambu peringatan setelah pengepelan',
                'kronologis' => 'Pada pukul 09.15 WIB petugas kebersihan selesai mengepel koridor depan kamar 104 namun belum memasang papan peringatan lantai basah. Perawat jaga segera melihat kondisi tersebut sebelum pasien melintas menuju ruang tindakan.',
                'jenis_insiden_kode' => 'JI-05', // KPC
                'spesialisasi_kode' => 'SP01',
                'dampak_kode' => 'DMP1',
                'probabilitas_kode' => 'PRB2',
                'pelapor_pertama_kode' => 'PL-01',
                'kategori_pasien_kode' => 'KP-01',
                'tempat_insiden_kode' => 'TP-01',
                'tempat_insiden_detail' => 'Koridor Rawat Inap NS 1',
                'tindak_lanjut_segera' => 'Perawat langsung memasang rambu peringatan lantai basah dan mengeringkan area koridor bersama petugas kebersihan.',
                'tindak_lanjut_oleh_kode' => 'TL-03',
                'insiden_sama_pelayanan_lain_kode' => 'YT-02',
                'unit_terkait' => ['UN-03'],
                'tipe_insiden_kode' => 'TI11',
                'sub_tipe_insiden_kode' => 'TI11.01',
                'tipe_harm' => ['TH-03'],
                'derajat_harm_kode' => 'DH-01',
                'masalah' => 'Prosedur pemasangan rambu keselamatan saat pembersihan lantai belum dijalankan secara konsisten.',
                'penyebab_langsung' => 'Petugas kebersihan lupa membawa papan peringatan lantai basah saat bertugas.',
                'akar_masalah' => 'Jumlah papan peringatan lantai basah di lantai 1 terbatas dan belum ada checklist serah terima shift kebersihan.',
                'root_cause_kategori_kode' => 'RC02',
                'root_cause_sub_kode' => 'RC02.01',
                'orang_terlibat_kode' => 'OT03',
                'proses_level1_kode' => 'PR02',
                'proses_level2_kode' => 'PR02.01',
                'proses_level3_kode' => 'PR02.01.01',
                'cara_deteksi_kode' => 'CD-05',
                'dampak_fasyankes_kode' => 'DF-01',
                'rekomendasi' => 'Penambahan papan peringatan lantai basah di setiap pos ruangan dan briefing rutin petugas kebersihan.',
                'tindakan_akan_dilakukan' => 'Koordinasi dengan bagian rumah tangga untuk pengadaan 6 unit papan peringatan baru.',
                'pembelajaran' => 'Deteksi dini kondisi potensial cedera mencegah terjadinya pasien jatuh.',
                'faktor' => ['FK01', 'FK01.01', 'FK01.01.01'],
                'checklists' => [
                    'mitigasi_fasyankes' => ['CK01.02.01'],
                    'risiko_petugas' => ['CK03.02.01'],
                ],
            ],

            // 2. Februari — Hijau (KNC, selesai)
            [
                'unit_id' => 7, // Rawat jalan
                'created_by' => 2,
                'status_laporan' => Ikp::STATUS_SELESAI,
                'umur_tahun' => 38, 'umur_bulan' => 6, 'umur_hari' => 0,
                'penanggung_biaya_kode' => 'PB-01',
                'jenis_kelamin_kode' => 'JK-02',
                'tgl_pelayanan' => '2026-02-09',
                'tgl_waktu_insiden' => '2026-02-09 11:40:00',
                'insiden' => 'Kekeliruan penempelan etiket nama pasien pada obat LASA sebelum diserahkan di loket farmasi rawat jalan',
                'kronologis' => 'Saat penyiapan obat poli penyakit dalam, dua pasien memiliki nama depan serupa. Etiket sempat tertukar di meja racik, namun berhasil terdeteksi oleh apoteker saat verifikasi ganda 2 identitas sebelum penyerahan obat.',
                'jenis_insiden_kode' => 'JI-03', // KNC
                'spesialisasi_kode' => 'SP01',
                'dampak_kode' => 'DMP2',
                'probabilitas_kode' => 'PRB3',
                'pelapor_pertama_kode' => 'PL-01',
                'kategori_pasien_kode' => 'KP-02',
                'tempat_insiden_kode' => 'TP-01',
                'tempat_insiden_detail' => 'Loket Penyerahan Farmasi Rawat Jalan',
                'tindak_lanjut_segera' => 'Apoteker mencetak ulang etiket yang benar, memverifikasi ulang resep dan identitas pasien, lalu menyerahkan obat dengan konseling.',
                'tindak_lanjut_oleh_kode' => 'TL-05',
                'insiden_sama_pelayanan_lain_kode' => 'YT-01',
                'unit_terkait' => ['UN-02'],
                'tipe_insiden_kode' => 'TI05',
                'sub_tipe_insiden_kode' => 'TI05.01',
                'tipe_harm' => ['TH-03'],
                'derajat_harm_kode' => 'DH-01',
                'masalah' => 'Kemiripan nama pasien saat jam sibuk rawat jalan memicu tertukarnya penempelan etiket obat.',
                'penyebab_langsung' => 'Petugas penyiapan obat hanya melihat nama depan tanpa mencocokkan tanggal lahir dan nomor rekam medis.',
                'akar_masalah' => 'Beban antrean resep tinggi pada pukul 11.00–12.00 WIB tanpa pemisahan keranjang per pasien.',
                'root_cause_kategori_kode' => 'RC04',
                'root_cause_sub_kode' => 'RC04.01',
                'orang_terlibat_kode' => 'OT02',
                'orang_terlibat_jenis_kode' => 'OT02.01',
                'proses_level1_kode' => 'PR02',
                'proses_level2_kode' => 'PR02.01',
                'proses_level3_kode' => 'PR02.01.01',
                'cara_deteksi_kode' => 'CD-04',
                'dampak_fasyankes_kode' => 'DF-02',
                'rekomendasi' => 'Wajib menggunakan 1 keranjang terpisah untuk setiap resep dan penekanan verifikasi 2 identitas.',
                'tindakan_akan_dilakukan' => 'Audit kepatuhan double-check penyerahan obat setiap pekan di Farmasi Rawat Jalan.',
                'pembelajaran' => 'Verifikasi ganda sebelum penyerahan obat terbukti efektif mencegah medication error mencapai pasien.',
                'faktor' => ['FK01', 'FK01.02', 'FK01.02.02'],
                'checklists' => [
                    'mitigasi_fasyankes' => ['CK01.02.01'],
                    'perbaikan_fasyankes' => ['CK02.02.02'],
                    'risiko_petugas' => ['CK03.02.02'],
                ],
            ],

            // 3. Februari — Biru (KTC, selesai)
            [
                'unit_id' => 11, // NS 2
                'created_by' => 2,
                'status_laporan' => Ikp::STATUS_SELESAI,
                'umur_tahun' => 6, 'umur_bulan' => 4, 'umur_hari' => 0,
                'penanggung_biaya_kode' => 'PB-03',
                'jenis_kelamin_kode' => 'JK-01',
                'tgl_pelayanan' => '2026-02-20',
                'tgl_waktu_insiden' => '2026-02-21 15:10:00',
                'insiden' => 'Keterlambatan pengambilan sampel darah ulang karena label tabung laboratorium kurang jelas',
                'kronologis' => 'Sampel darah pasien anak dikirim ke laboratorium dengan tulisan tangan pada label tabung yang sedikit luntur sehingga petugas laboratorium meminta pengambilan ulang demi keselamatan identifikasi. Pasien tidak mengalami cedera.',
                'jenis_insiden_kode' => 'JI-04', // KTC
                'spesialisasi_kode' => 'SP02',
                'dampak_kode' => 'DMP1',
                'probabilitas_kode' => 'PRB3',
                'pelapor_pertama_kode' => 'PL-01',
                'kategori_pasien_kode' => 'KP-01',
                'tempat_insiden_kode' => 'TP-01',
                'tempat_insiden_detail' => 'Ruang Rawat Inap Anak NS 2',
                'tindak_lanjut_segera' => 'Dilakukan edukasi kepada orang tua pasien dan pengambilan sampel ulang menggunakan stiker barcode tercetak.',
                'tindak_lanjut_oleh_kode' => 'TL-03',
                'insiden_sama_pelayanan_lain_kode' => 'YT-02',
                'unit_terkait' => ['UN-03', 'UN-04'],
                'tipe_insiden_kode' => 'TI03',
                'sub_tipe_insiden_kode' => 'TI03.01',
                'tipe_harm' => ['TH-04'],
                'derajat_harm_kode' => 'DH-01',
                'masalah' => 'Penggunaan tulisan tangan pada label spesimen meningkatkan risiko salah identifikasi.',
                'penyebab_langsung' => 'Printer barcode ruangan sempat kehabisan kertas label sehingga perawat menulis manual.',
                'akar_masalah' => 'Stok cadangan kertas label barcode di nurse station belum dipantau harian.',
                'root_cause_kategori_kode' => 'RC03',
                'root_cause_sub_kode' => 'RC03.01',
                'orang_terlibat_kode' => 'OT02',
                'proses_level1_kode' => 'PR02',
                'proses_level2_kode' => 'PR02.01',
                'proses_level3_kode' => 'PR02.01.01',
                'cara_deteksi_kode' => 'CD-01',
                'dampak_fasyankes_kode' => 'DF-04',
                'rekomendasi' => 'Wajib menggunakan stiker barcode tercetak dan menjaga stok minimal 3 roll di setiap nurse station.',
                'tindakan_akan_dilakukan' => 'Penambahan item stok kertas barcode pada checklist logistik mingguan ruangan.',
                'faktor' => ['FK01', 'FK01.02', 'FK01.02.01'],
                'checklists' => [
                    'mitigasi_pasien' => ['CK01.01.01'],
                    'mitigasi_fasyankes' => ['CK01.02.02'],
                ],
            ],

            // 4. April — Kuning (KTD, selesai)
            [
                'unit_id' => 12, // NS 3
                'created_by' => 2,
                'status_laporan' => Ikp::STATUS_SELESAI,
                'umur_tahun' => 69, 'umur_bulan' => 1, 'umur_hari' => 0,
                'penanggung_biaya_kode' => 'PB-01',
                'jenis_kelamin_kode' => 'JK-02',
                'tgl_pelayanan' => '2026-04-05',
                'tgl_waktu_insiden' => '2026-04-07 05:25:00',
                'insiden' => 'Pasien geriatri risiko jatuh tinggi terpeleset di kamar mandi ruang rawat inap NS 3',
                'kronologis' => 'Pasien bangun pukul 05.20 WIB hendak ke kamar mandi tanpa memencet bel perawat maupun membangunkan keluarga. Saat melangkah keluar kamar mandi pasien terpeleset dan mengalami memar ringan di lutut kanan.',
                'jenis_insiden_kode' => 'JI-01', // KTD
                'spesialisasi_kode' => 'SP01',
                'dampak_kode' => 'DMP3',
                'probabilitas_kode' => 'PRB3',
                'pelapor_pertama_kode' => 'PL-03',
                'kategori_pasien_kode' => 'KP-01',
                'tempat_insiden_kode' => 'TP-01',
                'tempat_insiden_detail' => 'Kamar 308 Rawat Inap NS 3',
                'tindak_lanjut_segera' => 'Perawat dan dokter jaga segera memeriksa tanda vital serta ekstremitas pasien, dilakukan kompres dingin, rontgen genu kanan (hasil tidak ada fraktur), dan observasi ketat.',
                'tindak_lanjut_oleh_kode' => 'TL-01',
                'insiden_sama_pelayanan_lain_kode' => 'YT-01',
                'unit_terkait' => ['UN-03', 'UN-05'],
                'tipe_insiden_kode' => 'TI11',
                'sub_tipe_insiden_kode' => 'TI11.01',
                'tipe_harm' => ['TH-02', 'TH-04'],
                'cedera_icd10_kode' => 'S80.0',
                'cedera_icd10_deskripsi' => 'Memar pada lutut',
                'derajat_harm_kode' => 'DH-02',
                'masalah' => 'Pasien risiko jatuh tinggi beraktivitas ke kamar mandi tanpa pendampingan.',
                'penyebab_langsung' => 'Pasien tidak memencet bel panggil dan keset anti-slip kamar mandi bergeser.',
                'akar_masalah' => 'Edukasi ulang pencegahan jatuh kepada keluarga jaga malam belum terdokumentasi di setiap pergantian shift.',
                'root_cause_kategori_kode' => 'RC01',
                'root_cause_sub_kode' => 'RC01.01',
                'orang_terlibat_kode' => 'OT02',
                'proses_level1_kode' => 'PR02',
                'proses_level2_kode' => 'PR02.01',
                'proses_level3_kode' => 'PR02.01.01',
                'cara_deteksi_kode' => 'CD-02',
                'dampak_fasyankes_kode' => 'DF-02',
                'rekomendasi' => 'Re-edukasi pencegahan jatuh tiap pergantian shift malam dan pemasangan matras anti-slip permanen di kamar mandi.',
                'tindakan_akan_dilakukan' => 'Audit kepatuhan pemasangan gelang kuning, segitiga risiko jatuh, dan pengecekan fungsi bel pasien.',
                'pembelajaran' => 'Pelibatan aktif keluarga pendamping pasien geriatri pada jam rawan dini hari sangat krusial.',
                'faktor' => ['FK01', 'FK01.01', 'FK01.01.01'],
                'checklists' => [
                    'mitigasi_pasien' => ['CK01.01.01', 'CK01.01.02'],
                    'perbaikan_pasien' => ['CK02.01.02'],
                    'risiko_pasien' => ['CK03.01.02'],
                ],
            ],

            // 5. April — Hijau (KTC, selesai)
            [
                'unit_id' => 13, // NS 4
                'created_by' => 2,
                'status_laporan' => Ikp::STATUS_SELESAI,
                'umur_tahun' => 45, 'umur_bulan' => 0, 'umur_hari' => 0,
                'penanggung_biaya_kode' => 'PB-02',
                'jenis_kelamin_kode' => 'JK-01',
                'tgl_pelayanan' => '2026-04-18',
                'tgl_waktu_insiden' => '2026-04-19 14:05:00',
                'insiden' => 'Pemberian antibiotik intravena terlambat 45 menit dari jadwal karena akses infus macet',
                'kronologis' => 'Saat jadwal pemberian antibiotik pukul 13.20 WIB, jalur infus pasien mengalami oklusi sehingga perlu pemasangan ulang akses vena perifer. Obat baru masuk pukul 14.05 WIB tanpa efek samping klinis pada pasien.',
                'jenis_insiden_kode' => 'JI-04', // KTC
                'spesialisasi_kode' => 'SP03',
                'dampak_kode' => 'DMP2',
                'probabilitas_kode' => 'PRB2',
                'pelapor_pertama_kode' => 'PL-01',
                'kategori_pasien_kode' => 'KP-01',
                'tempat_insiden_kode' => 'TP-01',
                'tempat_insiden_detail' => 'Ruang Rawat Inap Bedah NS 4',
                'tindak_lanjut_segera' => 'Dilakukan pemasangan ulang IV line dengan teknik aseptik dan obat diberikan sesuai instruksi DPJP.',
                'tindak_lanjut_oleh_kode' => 'TL-03',
                'insiden_sama_pelayanan_lain_kode' => 'YT-02',
                'unit_terkait' => ['UN-03'],
                'tipe_insiden_kode' => 'TI05',
                'sub_tipe_insiden_kode' => 'TI05.01',
                'tipe_harm' => ['TH-03'],
                'derajat_harm_kode' => 'DH-01',
                'masalah' => 'Keterlambatan pemberian obat terjadwal akibat oklusi jalur infus.',
                'penyebab_langsung' => 'Patensi akses infus belum dievaluasi sebelum jam pemberian obat.',
                'akar_masalah' => 'Flushing rutin pasca pemberian obat sebelumnya belum tercatat konsisten.',
                'root_cause_kategori_kode' => 'RC04',
                'root_cause_sub_kode' => 'RC04.01',
                'orang_terlibat_kode' => 'OT02',
                'proses_level1_kode' => 'PR02',
                'proses_level2_kode' => 'PR02.01',
                'proses_level3_kode' => 'PR02.01.01',
                'cara_deteksi_kode' => 'CD-02',
                'dampak_fasyankes_kode' => 'DF-02',
                'rekomendasi' => 'Cek patensi jalur IV 15 menit sebelum jadwal pemberian antibiotik.',
                'tindakan_akan_dilakukan' => 'Sosialisasi ulang SPO perawatan akses vena perifer di NS 4.',
                'faktor' => ['FK01', 'FK01.02', 'FK01.02.02'],
                'checklists' => [
                    'mitigasi_pasien' => ['CK01.01.02'],
                    'risiko_petugas' => ['CK03.02.02'],
                ],
            ],

            // 6. Juni — Kuning (KTD HAIs, investigasi)
            [
                'unit_id' => 14, // NS 6
                'created_by' => 2,
                'status_laporan' => Ikp::STATUS_INVESTIGASI,
                'umur_tahun' => 57, 'umur_bulan' => 8, 'umur_hari' => 0,
                'penanggung_biaya_kode' => 'PB-01',
                'jenis_kelamin_kode' => 'JK-01',
                'tgl_pelayanan' => '2026-06-02',
                'tgl_waktu_insiden' => '2026-06-10 08:30:00',
                'insiden' => 'Kejadian flebitis derajat 2 pada area insersi infus hari ke-4 perawatan di NS 6',
                'kronologis' => 'Pada hari rawat ke-4, area insersi IV line pasien tampak kemerahan disertai nyeri tekan ringan dan bengkak lokal. Infus segera dilepas dan dilaporkan ke IPCN untuk evaluasi HAIs.',
                'jenis_insiden_kode' => 'JI-01', // KTD
                'spesialisasi_kode' => 'SP01',
                'dampak_kode' => 'DMP3',
                'probabilitas_kode' => 'PRB4',
                'pelapor_pertama_kode' => 'PL-01',
                'kategori_pasien_kode' => 'KP-01',
                'tempat_insiden_kode' => 'TP-01',
                'tempat_insiden_detail' => 'Ruang Rawat Inap NS 6',
                'tindak_lanjut_segera' => 'Pelepasan kateter IV, kompres hangat steril, pemasangan akses baru di lengan kontralateral, serta pelaporan ke komite PPI.',
                'tindak_lanjut_oleh_kode' => 'TL-03',
                'insiden_sama_pelayanan_lain_kode' => 'YT-01',
                'unit_terkait' => ['UN-03'],
                'tipe_insiden_kode' => 'TI04',
                'sub_tipe_insiden_kode' => 'TI04.01',
                'tipe_harm' => ['TH-01', 'TH-04'],
                'derajat_harm_kode' => 'DH-02',
                'masalah' => 'Terjadi flebitis lokal pada pemasangan infus melewati 72 jam tanpa dokumentasi skor VIP harian.',
                'penyebab_langsung' => 'Evaluasi berkala lokasi insersi dan penggantian dressing transparan terlewat pada hari ke-3.',
                'akar_masalah' => 'Audit bundle pencegahan flebitis dan kepatuhan kebersihan tangan belum berjalan optimal di shift sore.',
                'root_cause_kategori_kode' => 'RC05',
                'root_cause_sub_kode' => 'RC05.01',
                'orang_terlibat_kode' => 'OT02',
                'proses_level1_kode' => 'PR02',
                'proses_level2_kode' => 'PR02.01',
                'proses_level3_kode' => 'PR02.01.01',
                'cara_deteksi_kode' => 'CD-02',
                'dampak_fasyankes_kode' => 'DF-02',
                'rekomendasi' => 'Wajib dokumentasi skor VIP setiap shift dan penggantian akses vena sesuai indikasi klinis/SPO PPI.',
                'tindakan_akan_dilakukan' => 'Supervisi langsung oleh IPCN dan refresh pelatihan bundle PPI bagi perawat NS 6.',
                'faktor' => ['FK01', 'FK01.02', 'FK01.02.02'],
                'checklists' => [
                    'mitigasi_pasien' => ['CK01.01.01', 'CK01.01.02'],
                    'perbaikan_pasien' => ['CK02.01.01'],
                    'risiko_petugas' => ['CK03.02.02'],
                ],
            ],

            // 7. Agustus — Merah (Sentinel/Mayor, selesai)
            [
                'unit_id' => 15, // NS 7
                'created_by' => 2,
                'status_laporan' => Ikp::STATUS_SELESAI,
                'umur_tahun' => 62, 'umur_bulan' => 3, 'umur_hari' => 0,
                'penanggung_biaya_kode' => 'PB-01',
                'jenis_kelamin_kode' => 'JK-02',
                'tgl_pelayanan' => '2026-08-11',
                'tgl_waktu_insiden' => '2026-08-12 21:15:00',
                'insiden' => 'Kesalahan dosis pemberian obat high-alert insulin kerja cepat yang menyebabkan hipoglikemia berat',
                'kronologis' => 'Saat jadwal injeksi malam, terjadi salah baca instruksi dosis insulin antara 4 unit dan 14 unit pada catatan transfer dari IGD. Sekitar 45 menit kemudian pasien berkeringat dingin dengan GDS 42 mg/dL, segera ditangani dengan bolus D40% dan pemantauan intensif.',
                'jenis_insiden_kode' => 'JI-02', // Sentinel
                'spesialisasi_kode' => 'SP01',
                'dampak_kode' => 'DMP4',
                'probabilitas_kode' => 'PRB4',
                'pelapor_pertama_kode' => 'PL-01',
                'kategori_pasien_kode' => 'KP-01',
                'tempat_insiden_kode' => 'TP-01',
                'tempat_insiden_detail' => 'Ruang Rawat Inap NS 7',
                'tindak_lanjut_segera' => 'Pemberian terapi D40% IV sesuai protokol hipoglikemia, pemantauan GDS serial per 30 menit hingga stabil, laporan segera ke DPJP dan Komite Keselamatan Pasien untuk RCA 1x24 jam.',
                'tindak_lanjut_oleh_kode' => 'TL-01',
                'insiden_sama_pelayanan_lain_kode' => 'YT-01',
                'unit_terkait' => ['UN-01', 'UN-03'],
                'tipe_insiden_kode' => 'TI05',
                'sub_tipe_insiden_kode' => 'TI05.01',
                'tipe_harm' => ['TH-01', 'TH-04'],
                'diagnosa_patofisiologi_kode' => 'E16.2',
                'diagnosa_patofisiologi_deskripsi' => 'Hipoglikemia tidak spesifik',
                'derajat_harm_kode' => 'DH-03',
                'masalah' => 'Kesalahan pembacaan dosis obat high-alert (insulin) saat transisi perawatan IGD ke rawat inap.',
                'penyebab_langsung' => 'Penulisan singkatan dosis kurang jelas pada lembar transfer dan tidak dilakukan independent double-check dua perawat sebelum penyuntikan.',
                'akar_masalah' => 'Belum seluruh instruksi obat high-alert terintegrasi penuh pada e-prescribing dan verifikasi independen belum wajib tanda tangan ganda di EMR.',
                'root_cause_kategori_kode' => 'RC01',
                'root_cause_sub_kode' => 'RC01.01',
                'orang_terlibat_kode' => 'OT01',
                'orang_terlibat_jenis_kode' => 'OT01.01',
                'proses_level1_kode' => 'PR02',
                'proses_level2_kode' => 'PR02.01',
                'proses_level3_kode' => 'PR02.01.01',
                'cara_deteksi_kode' => 'CD-02',
                'dampak_fasyankes_kode' => 'DF-02',
                'rekomendasi' => 'Wajib independent double-check 2 petugas dengan tanda tangan ganda untuk seluruh obat high-alert dan larangan singkatan "U" pada penulisan unit insulin.',
                'tindakan_akan_dilakukan' => 'Pelaksanaan RCA komprehensif, penerbitan Safety Alert ke seluruh unit klinis, dan penambahan validasi dosis insulin di sistem resep elektronik.',
                'pembelajaran' => 'Obat high-alert wajib melalui verifikasi independen sebelum diberikan kepada pasien tanpa pengecualian.',
                'safety_alert' => 'PERHATIAN SELURUH UNIT KLINIS: Dilarang menyingkat kata "unit" menjadi "U" pada peresepan insulin. Wajib lakukan independent double-check oleh 2 petugas sebelum penyuntikan.',
                'faktor' => ['FK01', 'FK01.01', 'FK01.01.02'],
                'checklists' => [
                    'mitigasi_pasien' => ['CK01.01.01', 'CK01.01.02'],
                    'mitigasi_fasyankes' => ['CK01.02.01'],
                    'perbaikan_pasien' => ['CK02.01.01'],
                    'risiko_pasien' => ['CK03.01.01'],
                    'risiko_petugas' => ['CK03.02.01', 'CK03.02.02'],
                ],
            ],

            // 8. Oktober — Kuning (KTD, investigasi)
            [
                'unit_id' => 16, // NS 8
                'created_by' => 2,
                'status_laporan' => Ikp::STATUS_INVESTIGASI,
                'umur_tahun' => 31, 'umur_bulan' => 5, 'umur_hari' => 0,
                'penanggung_biaya_kode' => 'PB-03',
                'jenis_kelamin_kode' => 'JK-02',
                'tgl_pelayanan' => '2026-10-03',
                'tgl_waktu_insiden' => '2026-10-04 10:20:00',
                'insiden' => 'Tertukarnya berkas hasil radiologi antar dua pasien poli kebidanan saat serah terima',
                'kronologis' => 'Saat pengambilan hasil USG dan foto toraks di ruang radiologi, dua amplop hasil tertukar ketika diserahkan ke petugas pengantar rawat jalan. Ditemukan oleh dokter poli sebelum tindakan dilakukan.',
                'jenis_insiden_kode' => 'JI-03', // KNC
                'spesialisasi_kode' => 'SP04',
                'dampak_kode' => 'DMP3',
                'probabilitas_kode' => 'PRB3',
                'pelapor_pertama_kode' => 'PL-01',
                'kategori_pasien_kode' => 'KP-02',
                'tempat_insiden_kode' => 'TP-01',
                'tempat_insiden_detail' => 'Poliklinik Obgyn & Instalasi Radiologi',
                'tindak_lanjut_segera' => 'Dokter menghentikan pembacaan hasil, mengembalikan berkas ke Radiologi untuk pencocokan ulang identitas pasien, dan memastikan hasil yang benar diterima.',
                'tindak_lanjut_oleh_kode' => 'TL-02',
                'insiden_sama_pelayanan_lain_kode' => 'YT-02',
                'unit_terkait' => ['UN-02', 'UN-05'],
                'tipe_insiden_kode' => 'TI01',
                'sub_tipe_insiden_kode' => 'TI01.01',
                'tipe_harm' => ['TH-03'],
                'derajat_harm_kode' => 'DH-01',
                'masalah' => 'Serah terima hasil penunjang tanpa verifikasi dua identitas pasien.',
                'penyebab_langsung' => 'Amplop hasil hanya dicocokkan berdasarkan nama singkat di bagian luar.',
                'akar_masalah' => 'Belum tersedia buku/sistem serah terima elektronik dengan pemindaian nomor RM.',
                'root_cause_kategori_kode' => 'RC04',
                'root_cause_sub_kode' => 'RC04.01',
                'orang_terlibat_kode' => 'OT03',
                'proses_level1_kode' => 'PR02',
                'proses_level2_kode' => 'PR02.01',
                'proses_level3_kode' => 'PR02.01.01',
                'cara_deteksi_kode' => 'CD-04',
                'dampak_fasyankes_kode' => 'DF-04',
                'rekomendasi' => 'Wajib pencocokan nama lengkap dan tanggal lahir saat serah terima hasil radiologi.',
                'tindakan_akan_dilakukan' => 'Penerapan checklist serah terima hasil penunjang antara Radiologi dan Rawat Jalan.',
                'faktor' => ['FK01', 'FK01.02', 'FK01.02.03'],
                'checklists' => [
                    'mitigasi_fasyankes' => ['CK01.02.01'],
                    'risiko_petugas' => ['CK03.02.01'],
                ],
            ],

            // 9. November — Hijau (KNC, dilaporkan)
            [
                'unit_id' => 7, // Rawat jalan
                'created_by' => 2,
                'status_laporan' => Ikp::STATUS_DILAPORKAN,
                'umur_tahun' => 49, 'umur_bulan' => 11, 'umur_hari' => 0,
                'penanggung_biaya_kode' => 'PB-01',
                'jenis_kelamin_kode' => 'JK-01',
                'tgl_pelayanan' => '2026-11-11',
                'tgl_waktu_insiden' => '2026-11-11 09:50:00',
                'insiden' => 'Alergi obat antibiotik pasien tidak tertulis di ringkasan pengkajian awal rawat jalan',
                'kronologis' => 'Pasien menyampaikan riwayat alergi penisilin saat konsultasi dengan dokter, namun pada lembar pengkajian awal perawat kolom alergi masih tertulis tidak ada. Dokter langsung mengganti pilihan antibiotik sebelum resep dicetak.',
                'jenis_insiden_kode' => 'JI-03', // KNC
                'spesialisasi_kode' => 'SP01',
                'dampak_kode' => 'DMP2',
                'probabilitas_kode' => 'PRB3',
                'pelapor_pertama_kode' => 'PL-01',
                'kategori_pasien_kode' => 'KP-02',
                'tempat_insiden_kode' => 'TP-01',
                'tempat_insiden_detail' => 'Poliklinik Penyakit Dalam',
                'tindak_lanjut_segera' => 'Dokter memperbarui status alergi pada rekam medis elektronik pasien dan meresepkan alternatif antibiotik yang aman.',
                'tindak_lanjut_oleh_kode' => 'TL-02',
                'insiden_sama_pelayanan_lain_kode' => 'YT-02',
                'unit_terkait' => ['UN-02'],
            ],

            // 10. November — Biru (KPC, dilaporkan)
            [
                'unit_id' => 6, // IPSRS
                'created_by' => 2,
                'status_laporan' => Ikp::STATUS_DILAPORKAN,
                'umur_tahun' => 0, 'umur_bulan' => 0, 'umur_hari' => 0,
                'penanggung_biaya_kode' => 'PB-02',
                'jenis_kelamin_kode' => 'JK-01',
                'tgl_pelayanan' => '2026-11-22',
                'tgl_waktu_insiden' => '2026-11-22 13:10:00',
                'insiden' => 'Kunci pengaman roda tempat tidur pasien di ruang observasi IGD longgar',
                'kronologis' => 'Saat pengecekan rutin pergantian shift siang di ruang observasi IGD, perawat menemukan rem roda kanan tempat tidur nomor 4 tidak mengunci sempurna. Tempat tidur segera ditandai rusak dan dipindahkan sebelum digunakan pasien.',
                'jenis_insiden_kode' => 'JI-05', // KPC
                'spesialisasi_kode' => 'SP01',
                'dampak_kode' => 'DMP1',
                'probabilitas_kode' => 'PRB1',
                'pelapor_pertama_kode' => 'PL-01',
                'kategori_pasien_kode' => 'KP-03',
                'tempat_insiden_kode' => 'TP-01',
                'tempat_insiden_detail' => 'Ruang Observasi IGD',
                'tindak_lanjut_segera' => 'Tempat tidur diberi label "Jangan Digunakan" dan dilaporkan ke IPSRS untuk perbaikan roda segera.',
                'tindak_lanjut_oleh_kode' => 'TL-05',
                'insiden_sama_pelayanan_lain_kode' => 'YT-02',
                'unit_terkait' => ['UN-01'],
            ],
        ];

        DB::transaction(function () use ($records, $risikoService, $now) {
            foreach ($records as $item) {
                // Idempotent: jangan duplikasi jika insiden + tgl_waktu_insiden sudah ada
                $exists = Ikp::where('insiden', $item['insiden'])
                    ->where('tgl_waktu_insiden', $item['tgl_waktu_insiden'])
                    ->exists();
                if ($exists) {
                    continue;
                }

                $unitTerkait = $item['unit_terkait'] ?? [];
                $tipeHarm = $item['tipe_harm'] ?? [];
                $faktor = $item['faktor'] ?? [];
                $checklists = $item['checklists'] ?? [];

                unset($item['unit_terkait'], $item['tipe_harm'], $item['faktor'], $item['checklists']);

                $risiko = $risikoService->hitungDariKode($item['dampak_kode'], $item['probabilitas_kode']);
                $item['skor_risiko'] = $risiko['skor_risiko'] ?? null;
                $item['grade_risiko'] = $risiko['grade_risiko'] ?? null;

                $ikp = Ikp::create($item);

                if (!empty($unitTerkait)) {
                    DB::table('tbl_ikp_opsi_pilihan')->insert(array_map(fn ($kode) => [
                        'ikp_id' => $ikp->id,
                        'field' => Ikp::FIELD_UNIT_TERKAIT,
                        'opsi_kode' => $kode,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $unitTerkait));
                }

                if (!empty($tipeHarm)) {
                    DB::table('tbl_ikp_opsi_pilihan')->insert(array_map(fn ($kode) => [
                        'ikp_id' => $ikp->id,
                        'field' => Ikp::FIELD_TIPE_HARM,
                        'opsi_kode' => $kode,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $tipeHarm));
                }

                if (!empty($faktor)) {
                    $ikp->faktorKontributor()->sync($faktor);
                }

                foreach ($checklists as $field => $codes) {
                    if (!empty($codes)) {
                        DB::table('tbl_ikp_checklist_pilihan')->insert(array_map(fn ($kode) => [
                            'ikp_id' => $ikp->id,
                            'field' => $field,
                            'checklist_kode' => $kode,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ], $codes));
                    }
                }
            }
        });
    }
}
