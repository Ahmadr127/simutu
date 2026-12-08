<?php

namespace Database\Seeders;

use App\Models\ManajemenRisiko\PelaporanEksternalLog;
use App\Models\ManajemenRisiko\PelaporanEksternalMaster;
use App\Models\ManajemenRisiko\RiskAttachment;
use App\Models\ManajemenRisiko\RiskMonitoring;
use App\Models\ManajemenRisiko\RiskProposal;
use App\Models\ManajemenRisiko\RiskRegister;
use App\Models\ManajemenRisiko\SpiAttachment;
use App\Models\ManajemenRisiko\SpiAudit;
use App\Models\ManajemenRisiko\SpiReport;
use App\Models\tbl_unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Seeder data uji coba (demo) khusus modul Manajemen Risiko, Audit SPI,
 * dan Pelaporan Eksternal — fokus Tahun 2026 (termasuk Desember 2026).
 *
 * Idempoten dan aman: tidak menyentuh Indikator Mutu, IKP, Budaya Keselamatan,
 * maupun data User yang sudah ada.
 */
class ManajemenRisikoDemoSeeder extends Seeder
{
    public const DEMO_RISK_PREFIX = '[DEMO] ';

    public function run(): void
    {
        $adminUser = User::where('role_id', 1)->first()
            ?? User::where('role_id', 2)->first()
            ?? User::orderBy('id')->first();
        $adminId = $adminUser?->id;

        $unitUser = User::whereNotIn('role_id', [1, 2])->orderBy('id')->first() ?? $adminUser;
        $unitUserId = $unitUser?->id ?? $adminId;

        $unitIgd = $this->findUnit(['igd', 'gawat darurat', 'ugd']);
        $unitRanap = $this->findUnit(['rawat inap', 'ranap', 'keperawatan'], [$unitIgd?->id]);
        $unitFarmasi = $this->findUnit(['farmasi', 'apotek'], [$unitIgd?->id, $unitRanap?->id]);
        $unitIt = $this->findUnit(['it', 'simrs', 'informasi'], [$unitIgd?->id, $unitRanap?->id, $unitFarmasi?->id]);
        $unitSdm = $this->findUnit(['sdm', 'kepegawaian', 'hrd'], [$unitIt?->id, $unitFarmasi?->id]);

        $this->seedRiskRegistersAndMonitorings($adminId, $unitIgd, $unitRanap, $unitFarmasi);
        $this->seedRiskProposals($adminId, $unitUserId, $unitIgd, $unitRanap, $unitFarmasi);

        if (Schema::hasTable('tbl_spi_audits') && Schema::hasTable('tbl_spi_attachments')) {
            $this->seedAuditSpi($adminId, $unitUserId, $unitIt, $unitFarmasi, $unitSdm);
        }

        if (Schema::hasTable('tbl_spi_reports')) {
            $this->seedSpiReports($adminId);
        }

        if (Schema::hasTable('tbl_pelaporan_eksternal_master') && Schema::hasTable('tbl_pelaporan_eksternal_logs')) {
            $this->seedPelaporanEksternal($adminId);
        }
    }

    private function seedRiskRegistersAndMonitorings(?int $adminId, ?tbl_unit $unitIgd, ?tbl_unit $unitRanap, ?tbl_unit $unitFarmasi): void
    {
        $definitions = [
            // 3 Risk Register Tingkat RS
            [
                'kategori' => RiskRegister::KATEGORI_TINGKAT_RS,
                'unit_id' => null,
                'pernyataan_risiko' => 'Gangguan/Down Server SIMRS & Jaringan Utama Rumah Sakit',
                'upaya_mitigasi' => 'Monitoring uptime server 24/7, backup database harian otomatis, failover koneksi ISP cadangan, dan aktivasi formulir manual darurat (downtime protocol).',
                'keterangan_kendala' => 'Pengadaan server redundant & UPS cadangan terkendala alokasi anggaran TA 2026.',
                'monitorings' => [
                    10 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Uptime server SIMRS Oktober 2026 mencapai 99,94% tanpa gangguan layanan klinis.',
                        'rtl' => 'Pertahankan jadwal patch pemeliharaan di luar jam sibuk poli.',
                    ],
                    11 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Simulasi failover jaringan berjalan lancar (< 2 menit).',
                        'rtl' => 'Audit kapasitas storage database menjelang tutup tahun.',
                    ],
                    12 => [
                        'status' => RiskMonitoring::STATUS_ADA,
                        'evaluasi' => 'Terjadi gangguan switch inti selama 22 menit pada 03/12/2026 pukul 10.15 WIB saat jam pendaftaran rawat jalan; layanan beralih sementara ke formulir manual.',
                        'rtl' => 'Penggantian port switch yang panas, penjadwalan ulang beban query laporan, dan pengusulan peremajaan core switch di anggaran Q1 2027.',
                    ],
                ],
                'attachment' => [
                    'bulan' => 12,
                    'jenis' => RiskAttachment::JENIS_KEJADIAN_RCA,
                    'file_name' => 'RCA_Gangguan_Jaringan_SIMRS_Des2026.pdf',
                    'file_path' => 'risk_attachments/demo_rca_simrs_des2026.pdf',
                    'pdf_title' => 'Laporan RCA Gangguan Jaringan SIMRS (Desember 2026)',
                ],
            ],
            [
                'kategori' => RiskRegister::KATEGORI_TINGKAT_RS,
                'unit_id' => null,
                'pernyataan_risiko' => 'Pasien Gawat Darurat Pulang Paksa (APS) / Risiko Piutang Tidak Tertagih',
                'upaya_mitigasi' => 'Verifikasi kepesertaan BPJS/asuransi sejak awal admisi, edukasi estimasi biaya tertulis oleh petugas admission, serta koordinasi tim casemix dan keuangan.',
                'keterangan_kendala' => null,
                'monitorings' => [
                    10 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Seluruh kasus APS di Oktober telah menandatangani informed refusal dan penyelesaian administrasi.',
                        'rtl' => 'Evaluasi berkala kelengkapan formulir edukasi pembiayaan di IGD.',
                    ],
                    11 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Tidak ada pasien pulang tanpa penyelesaian administrasi; koordinasi petugas jaga kasir 24 jam berjalan baik.',
                        'rtl' => 'Sosialisasi ulang alur penjaminan pasien tanpa identitas.',
                    ],
                    12 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Hingga minggu pertama Desember 2026 tidak ditemukan kejadian piutang macet akibat pasien APS.',
                        'rtl' => 'Pertahankan verifikasi SEP dan general consent 100% sebelum transfer rawat inap.',
                    ],
                ],
                'attachment' => [
                    'bulan' => 12,
                    'jenis' => RiskAttachment::JENIS_MITIGASI,
                    'file_name' => 'Bukti_Mitigasi_Edukasi_Admisi_Des2026.pdf',
                    'file_path' => 'risk_attachments/demo_mitigasi_admisi_des2026.pdf',
                    'pdf_title' => 'Bukti Mitigasi Edukasi Pembiayaan & Admisi IGD (Desember 2026)',
                ],
            ],
            [
                'kategori' => RiskRegister::KATEGORI_TINGKAT_RS,
                'unit_id' => null,
                'pernyataan_risiko' => 'Kekosongan Obat Esensial dan Emergency di Instalasi Farmasi',
                'upaya_mitigasi' => 'Penerapan buffer stock minimal 14 hari, sistem peringatan reorder point di SIMRS, dan perjanjian kerja sama distributor cadangan (multi-vendor).',
                'keterangan_kendala' => 'Keterlambatan pengiriman dari distributor utama untuk beberapa item obat high-alert impor.',
                'monitorings' => [
                    10 => [
                        'status' => RiskMonitoring::STATUS_ADA,
                        'evaluasi' => 'Stok 1 item injeksi emergency sempat di bawah buffer stock selama 2 hari; segera diatasi lewat pembelian cito rekanan.',
                        'rtl' => 'Tambah distributor alternatif pada daftar rekanan tersertifikasi.',
                    ],
                    11 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Ketersediaan obat esensial dan troli emergency terjaga 100% sepanjang November.',
                        'rtl' => 'Monitoring harian kartu stok elektronik untuk 25 obat fast-moving.',
                    ],
                    12 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Buffer stock obat emergency aman untuk menghadapi libur Natal dan Tahun Baru 2026/2027.',
                        'rtl' => 'Lakukan pemesanan pengamanan stok akhir tahun sebelum 15 Desember 2026.',
                    ],
                ],
            ],

            // 3 Risk Register Tingkat Unit (3 unit berbeda)
            [
                'kategori' => RiskRegister::KATEGORI_TINGKAT_UNIT,
                'unit_id' => $unitIgd?->id,
                'pernyataan_risiko' => 'Keterlambatan Waktu Tanggap (Response Time) Triase Pasien Gawat Darurat',
                'upaya_mitigasi' => 'Penempatan perawat triase terdedikasi per shift, aktivasi kode lonjakan pasien (surge capacity), dan pemantauan papan waktu tunggu IGD.',
                'keterangan_kendala' => null,
                'monitorings' => [
                    10 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Rata-rata response time triase Oktober 2026 tercatat 3,2 menit (target <= 5 menit).',
                        'rtl' => 'Pertahankan pengaturan jadwal dokter jaga pada jam puncak sore.',
                    ],
                    11 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Tidak ada keterlambatan triase > 5 menit sepanjang November 2026.',
                        'rtl' => 'Refresher simulasi triase massal untuk perawat baru.',
                    ],
                    12 => [
                        'status' => RiskMonitoring::STATUS_ADA,
                        'evaluasi' => 'Terdapat 2 pasien prioritas kuning menunggu triase 8 menit pada 02/12/2026 malam karena kedatangan bersamaan 4 pasien kecelakaan lalu lintas.',
                        'rtl' => 'Aktivasi prosedur perawat on-call dari ruangan terdekat saat kunjungan IGD melampaui 8 pasien bersamaan.',
                    ],
                ],
                'attachment' => [
                    'bulan' => 12,
                    'jenis' => RiskAttachment::JENIS_KEJADIAN_RCA,
                    'file_name' => 'Analisa_Lonjakan_Triase_IGD_Des2026.pdf',
                    'file_path' => 'risk_attachments/demo_rca_triase_igd_des2026.pdf',
                    'pdf_title' => 'Evaluasi & Analisa Kejadian Keterlambatan Triase IGD (Desember 2026)',
                ],
            ],
            [
                'kategori' => RiskRegister::KATEGORI_TINGKAT_UNIT,
                'unit_id' => $unitRanap?->id,
                'pernyataan_risiko' => 'Risiko Pasien Jatuh di Ruang Rawat Inap dan Kamar Mandi Pasien',
                'upaya_mitigasi' => 'Skrining risiko jatuh Morse/Humpty Dumpty saat admisi & re-asesmen berkala, pemasangan gelang kuning, pengunci tempat tidur, dan lantai anti-slip.',
                'keterangan_kendala' => null,
                'monitorings' => [
                    10 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Nihil kejadian pasien jatuh di Oktober; kepatuhan pemasangan gelang risiko jatuh 98%.',
                        'rtl' => 'Supervisi keliling pemasangan side-rail pada shift malam.',
                    ],
                    11 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Nihil kejadian pasien jatuh; seluruh bel panggil pasien berfungsi normal.',
                        'rtl' => 'Edukasi ulang keluarga penunggu pasien geriatri.',
                    ],
                    12 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Tidak ada kejadian pasien jatuh; audit acak 20 rekam medis menunjukkan re-asesmen risiko jatuh lengkap 100%.',
                        'rtl' => 'Lanjutkan audit kepatuhan asesmen jatuh setiap minggu.',
                    ],
                ],
            ],
            [
                'kategori' => RiskRegister::KATEGORI_TINGKAT_UNIT,
                'unit_id' => $unitFarmasi?->id,
                'pernyataan_risiko' => 'Kesalahan Pengambilan Obat Look-Alike Sound-Alike (LASA)',
                'upaya_mitigasi' => 'Penataan rak terpisah dengan jarak minimal 1 kotak, pemasangan stiker LASA & metode Tall Man Lettering, serta double check oleh apoteker sebelum penyerahan.',
                'keterangan_kendala' => null,
                'monitorings' => [
                    10 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Nihil insiden kesalahan dispensing obat LASA; label Tall Man Lettering terpasang lengkap.',
                        'rtl' => 'Pembaruan daftar obat LASA mengikuti formularium terbaru.',
                    ],
                    11 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Audit double-check penyerahan resep mencapai 97,5% tanpa kejadian nyaris cedera.',
                        'rtl' => 'Pertahankan supervisi apoteker pada jam puncak poli pagi.',
                    ],
                    // Desember sengaja belum diisi agar rasio Terpantau (8/10) realistis
                ],
            ],

            // 2 Risk Register PPI
            [
                'kategori' => RiskRegister::KATEGORI_PPI,
                'unit_id' => $unitRanap?->id,
                'pernyataan_risiko' => 'Ketidakpatuhan Penggunaan APD & Hand Hygiene di Ruang Isolasi',
                'upaya_mitigasi' => 'Audit kepatuhan 5 moment hand hygiene dan kepatuhan APD mingguan oleh IPCN, pemenuhan handrub di setiap bed, serta sosialisasi berkala.',
                'keterangan_kendala' => null,
                'monitorings' => [
                    10 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Kepatuhan hand hygiene Oktober mencapai 89,4% dan kepatuhan APD ruang isolasi 96%.',
                        'rtl' => 'Feedback langsung kepada kepala ruangan untuk momen sebelum tindakan aseptik.',
                    ],
                    11 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Kepatuhan hand hygiene meningkat menjadi 91,2% dan tidak ada laporan pajanan infeksi silang.',
                        'rtl' => 'Refresh pelatihan donning & doffing APD untuk tenaga kontrak baru.',
                    ],
                    12 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Hasil observasi IPCN awal Desember menunjukkan kepatuhan APD 97% dan ketersediaan handrub 100%.',
                        'rtl' => 'Pertahankan audit rutin mingguan dan publikasi capaian di papan mutu unit.',
                    ],
                ],
                'attachment' => [
                    'bulan' => 12,
                    'jenis' => RiskAttachment::JENIS_MITIGASI,
                    'file_name' => 'Rekap_Audit_APD_HandHygiene_PPI_Des2026.pdf',
                    'file_path' => 'risk_attachments/demo_mitigasi_ppi_des2026.pdf',
                    'pdf_title' => 'Rekap Audit Kepatuhan APD & Hand Hygiene PPI (Desember 2026)',
                ],
            ],
            [
                'kategori' => RiskRegister::KATEGORI_PPI,
                'unit_id' => $unitRanap?->id,
                'pernyataan_risiko' => 'Risiko Kejadian HAIs / Infeksi Daerah Operasi (IDO) Pasca Tindakan',
                'upaya_mitigasi' => 'Penerapan bundle pencegahan IDO (antibiotik profilaksis tepat waktu, pencukuran dengan clipper, sterilitas kamar operasi, dan surveilans pasca pulang).',
                'keterangan_kendala' => null,
                'monitorings' => [
                    10 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Angka IDO Oktober 2026 sebesar 0% dari 68 kasus operasi bersih.',
                        'rtl' => 'Pertahankan kepatuhan checklist keselamatan bedah.',
                    ],
                    11 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Angka IDO November 2026 sebesar 0% dengan kepatuhan bundle 95%.',
                        'rtl' => 'Audit suhu dan kelembaban ruang operasi secara harian.',
                    ],
                    12 => [
                        'status' => RiskMonitoring::STATUS_ADA,
                        'evaluasi' => 'Ditemukan 1 kasus suspek IDO superfisial pada kontrol poli bedah 04/12/2026; pasien telah mendapat perawatan luka dan kultur pus.',
                        'rtl' => 'Investigasi kepatuhan edukasi perawatan luka pasca pulang dan review sterilisasi instrumen bersama CSSD.',
                    ],
                ],
            ],

            // 2 Risk Register K3
            [
                'kategori' => RiskRegister::KATEGORI_K3,
                'unit_id' => $unitIgd?->id,
                'pernyataan_risiko' => 'Pengelolaan Limbah Medis B3 & Risiko Tertusuk Benda Tajam (Needlestick Injury)',
                'upaya_mitigasi' => 'Penggantian safety box saat terisi 3/4 penuh, larangan recapping jarum, pelabelan limbah B3 sesuai kode warna, dan pengangkutan pihak ketiga berizin.',
                'keterangan_kendala' => null,
                'monitorings' => [
                    10 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Nihil kejadian tertusuk jarum; manifest pengangkutan limbah B3 Oktober lengkap.',
                        'rtl' => 'Inspeksi penempatan safety box di troli tindakan.',
                    ],
                    11 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'TPS B3 terkelola sesuai standar suhu & masa simpan < 48 jam.',
                        'rtl' => 'Kalibrasi timbangan limbah B3 terjadwal.',
                    ],
                    12 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Tidak ada kejadian pajanan benda tajam; kepatuhan pemilahan limbah infeksius 96%.',
                        'rtl' => 'Edukasi berkala petugas kebersihan mengenai APD pengangkutan limbah.',
                    ],
                ],
            ],
            [
                'kategori' => RiskRegister::KATEGORI_K3,
                'unit_id' => null,
                'pernyataan_risiko' => 'Kesiapan APAR, Hydrant, dan Akses Jalur Evakuasi Kebakaran',
                'upaya_mitigasi' => 'Inspeksi bulanan tekanan & masa berlaku APAR, uji fungsi pompa hydrant setiap triwulan, dan sterilisasi koridor jalur evakuasi dari barang penghalang.',
                'keterangan_kendala' => 'Penggantian 4 tabung APAR mendekati kedaluwarsa di lantai 3 menunggu realisasi anggaran pengadaan Q1 2027.',
                'monitorings' => [
                    10 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Seluruh 42 titik APAR diperiksa; jalur evakuasi bebas hambatan.',
                        'rtl' => 'Simulasi kode merah (Code Red) untuk petugas shift sore.',
                    ],
                    11 => [
                        'status' => RiskMonitoring::STATUS_TIDAK_ADA,
                        'evaluasi' => 'Uji tekanan hydrant normal; 4 APAR lantai 3 dicatat untuk jadwal isi ulang.',
                        'rtl' => 'Ajukan RAB pengisian ulang APAR pada awal Desember.',
                    ],
                    // Desember sengaja belum diisi agar rasio Terpantau (8/10) realistis
                ],
            ],
        ];

        foreach ($definitions as $def) {
            $risk = RiskRegister::updateOrCreate(
                [
                    'tahun' => 2026,
                    'kategori' => $def['kategori'],
                    'pernyataan_risiko' => $def['pernyataan_risiko'],
                ],
                [
                    'unit_id' => $def['unit_id'],
                    'upaya_mitigasi' => $def['upaya_mitigasi'],
                    'keterangan_kendala' => $def['keterangan_kendala'],
                    'status_aktif' => true,
                    'created_by' => $adminId,
                    'updated_by' => $adminId,
                ]
            );

            $monitoringIds = [];
            foreach ($def['monitorings'] as $bulan => $monData) {
                $mon = RiskMonitoring::updateOrCreate(
                    [
                        'risk_register_id' => $risk->id,
                        'tahun' => 2026,
                        'bulan' => $bulan,
                    ],
                    [
                        'status_kejadian' => $monData['status'],
                        'evaluasi' => $monData['evaluasi'],
                        'rencana_tindak_lanjut' => $monData['rtl'],
                        'updated_by' => $adminId,
                    ]
                );
                $monitoringIds[$bulan] = $mon->id;
            }

            if (!empty($def['attachment'])) {
                $att = $def['attachment'];
                $size = $this->ensureDemoPdf($att['file_path'], $att['pdf_title'], [
                    'Dokumen Bukti Demo Modul Manajemen Risiko - SIMUTU RS Azra',
                    'Kategori: ' . $risk->kategoriLabel(),
                    'Risiko: ' . $def['pernyataan_risiko'],
                    'Periode: Desember 2026',
                ]);

                RiskAttachment::updateOrCreate(
                    [
                        'risk_register_id' => $risk->id,
                        'file_path' => $att['file_path'],
                    ],
                    [
                        'monitoring_id' => $monitoringIds[$att['bulan']] ?? null,
                        'jenis_dokumen' => $att['jenis'],
                        'file_name' => $att['file_name'],
                        'file_size' => $size,
                        'uploaded_by' => $adminId,
                    ]
                );
            }
        }
    }

    private function seedRiskProposals(?int $adminId, ?int $unitUserId, ?tbl_unit $unitIgd, ?tbl_unit $unitRanap, ?tbl_unit $unitFarmasi): void
    {
        $proposalPdfPath = 'risk_proposals/demo_usulan_rme_2027.pdf';
        $this->ensureDemoPdf($proposalPdfPath, 'Usulan Risk Register 2027 - Kelengkapan RME', [
            'Lampiran Kajian Awal Usulan Risk Register Tahun 2027',
            'Unit Pengusul: Rawat Inap',
            'Judul: Risiko Ketidaklengkapan Pengisian Resume Medis Elektronik (RME)',
        ]);

        $proposals = [
            [
                'tahun_usulan' => 2027,
                'unit_id' => $unitRanap?->id,
                'judul_risiko' => 'Risiko Ketidaklengkapan Pengisian Resume Medis Elektronik (RME) <= 24 Jam',
                'uraian_usulan' => 'Masih ditemukan keterlambatan pengisian resume medis pulang oleh DPJP yang berpotensi menghambat klaim BPJS dan kesinambungan asuhan pasien.',
                'file_name' => 'Kajian_Usulan_RME_2027.pdf',
                'file_path' => $proposalPdfPath,
                'status_usulan' => RiskProposal::STATUS_DIAJUKAN,
                'catatan_mutu' => 'Menunggu jadwal rapat verifikasi profil risiko tahun 2027 bersama Komite PMKP.',
                'created_by' => $unitUserId,
            ],
            [
                'tahun_usulan' => 2027,
                'unit_id' => $unitFarmasi?->id,
                'judul_risiko' => 'Risiko Kegagalan Cold Chain Penyimpanan Vaksin dan Obat Termolabil',
                'uraian_usulan' => 'Fluktuasi suhu lemari pendingin vaksin saat pemadaman listrik mendadak dapat menurunkan potensi obat termolabil bila sensor alarm tidak terhubung ke monitoring pusat.',
                'file_name' => null,
                'file_path' => null,
                'status_usulan' => RiskProposal::STATUS_DITERIMA,
                'catatan_mutu' => 'Disetujui masuk dalam daftar prioritas Risk Register Tingkat Unit Farmasi tahun 2027.',
                'created_by' => $unitUserId,
            ],
            [
                'tahun_usulan' => 2027,
                'unit_id' => $unitIgd?->id,
                'judul_risiko' => 'Risiko Kepadatan Area Parkir Pengunjung pada Jam Besuk Sore',
                'uraian_usulan' => 'Kepadatan kendaraan pengunjung di jam besuk sore berpotensi memperlambat manuver kendaraan pengantar pasien.',
                'file_name' => null,
                'file_path' => null,
                'status_usulan' => RiskProposal::STATUS_DITOLAK,
                'catatan_mutu' => 'Ditolak sebagai risiko klinis unit; tindak lanjut dialihkan ke program operasional Bagian Umum & Keamanan.',
                'created_by' => $adminId,
            ],
        ];

        foreach ($proposals as $p) {
            RiskProposal::updateOrCreate(
                [
                    'tahun_usulan' => $p['tahun_usulan'],
                    'judul_risiko' => $p['judul_risiko'],
                ],
                $p
            );
        }
    }

    private function seedAuditSpi(?int $adminId, ?int $unitUserId, ?tbl_unit $unitIt, ?tbl_unit $unitFarmasi, ?tbl_unit $unitSdm): void
    {
        $hasTanggalAudit = Schema::hasColumn('tbl_spi_audits', 'tanggal_audit');

        $audits = [
            [
                'unit_id' => $unitIt?->id,
                'tanggal_audit' => '2026-10-15',
                'judul_temuan' => 'Kepatuhan Backup Database SIMRS dan Uji Restore Berkala',
                'rekomendasi' => 'Lampirkan log backup otomatis 30 hari terakhir beserta berita acara uji restore bulanan yang ditandatangani Kepala Unit IT.',
                'status_verifikasi' => SpiAudit::STATUS_TERPENUHI,
                'catatan_revisi' => null,
                'verified_by' => $adminId,
                'verified_at' => '2026-11-12 10:30:00',
                'attachment' => [
                    'file_name' => 'Bukti_Log_Backup_Restore_IT_Q4_2026.pdf',
                    'file_path' => 'spi_attachments/demo_spi_backup_it_q4_2026.pdf',
                    'title' => 'Bukti Log Backup & Uji Restore SIMRS (Q4 2026)',
                ],
            ],
            [
                'unit_id' => $unitIt?->id,
                'tanggal_audit' => '2026-10-22',
                'judul_temuan' => 'Penonaktifan Hak Akses Akun SIMRS Pegawai Resign/Mutasi',
                'rekomendasi' => 'Lakukan rekonsiliasi daftar akun aktif SIMRS dengan data pegawai keluar dari SDM serta unggah berita acara penonaktifan akun.',
                'status_verifikasi' => SpiAudit::STATUS_REVISI,
                'catatan_revisi' => 'Lampiran baru mencakup data Oktober 2026, mohon lengkapi rekonsiliasi akun mutasi bulan November 2026.',
                'verified_by' => $adminId,
                'verified_at' => '2026-11-28 14:15:00',
                'attachment' => [
                    'file_name' => 'Rekonsiliasi_Akun_SIMRS_Okt2026.pdf',
                    'file_path' => 'spi_attachments/demo_spi_akses_it_q4_2026.pdf',
                    'title' => 'Rekonsiliasi Hak Akses SIMRS Unit IT (Q4 2026)',
                ],
            ],
            [
                'unit_id' => $unitFarmasi?->id,
                'tanggal_audit' => '2026-11-05',
                'judul_temuan' => 'Kesesuaian Stok Opname Obat Narkotika dan Psikotropika',
                'rekomendasi' => 'Unggah berita acara stok opname bulanan yang telah diverifikasi Kepala Instalasi Farmasi dan mencocokkan kartu stok fisik vs SIMRS.',
                'status_verifikasi' => SpiAudit::STATUS_TERPENUHI,
                'catatan_revisi' => null,
                'verified_by' => $adminId,
                'verified_at' => '2026-11-25 09:45:00',
                'attachment' => [
                    'file_name' => 'BA_Stok_Opname_Narkotika_Nov2026.pdf',
                    'file_path' => 'spi_attachments/demo_spi_stok_farmasi_q4_2026.pdf',
                    'title' => 'Berita Acara Stok Opname Narkotika & Psikotropika (Q4 2026)',
                ],
            ],
            [
                'unit_id' => $unitFarmasi?->id,
                'tanggal_audit' => '2026-11-18',
                'judul_temuan' => 'Kelengkapan Pencatatan Suhu Lemari Pendingin Obat Termolabil',
                'rekomendasi' => 'Lampirkan lembar pemantauan suhu pagi & sore bulan November 2026 beserta bukti kalibrasi termometer digital.',
                'status_verifikasi' => SpiAudit::STATUS_MENUNGGU,
                'catatan_revisi' => null,
                'verified_by' => null,
                'verified_at' => null,
                'attachment' => [
                    'file_name' => 'Log_Suhu_Chiller_Farmasi_Nov2026.pdf',
                    'file_path' => 'spi_attachments/demo_spi_suhu_farmasi_q4_2026.pdf',
                    'title' => 'Lembar Pencatatan Suhu Lemari Pendingin Farmasi (Q4 2026)',
                ],
            ],
            [
                'unit_id' => $unitSdm?->id,
                'tanggal_audit' => '2026-12-01',
                'judul_temuan' => 'Kelengkapan Pembaruan STR dan SIP Tenaga Kesehatan Aktif',
                'rekomendasi' => 'Unggah daftar rekap masa berlaku STR/SIP seluruh tenaga medis dan keperawatan beserta bukti pengajuan perpanjangan yang < 90 hari.',
                'status_verifikasi' => SpiAudit::STATUS_BELUM_UPLOAD,
                'catatan_revisi' => null,
                'verified_by' => null,
                'verified_at' => null,
            ],
            [
                'unit_id' => $unitSdm?->id,
                'tanggal_audit' => '2026-11-10',
                'judul_temuan' => 'Ketepatan Dokumentasi Evaluasi Kinerja Masa Percobaan Pegawai Baru',
                'rekomendasi' => 'Lengkapi berkas penilaian masa percobaan 3 bulan untuk seluruh pegawai baru yang direkrut semester 2 tahun 2026.',
                'status_verifikasi' => SpiAudit::STATUS_TIDAK_TERPENUHI,
                'catatan_revisi' => 'Hingga batas waktu verifikasi triwulan, masih terdapat 2 berkas evaluasi yang belum ditandatangani atasan langsung.',
                'verified_by' => $adminId,
                'verified_at' => '2026-12-03 16:00:00',
            ],
        ];

        foreach ($audits as $row) {
            if (!$row['unit_id']) {
                continue;
            }

            $values = [
                'unit_id' => $row['unit_id'],
                'rekomendasi' => $row['rekomendasi'],
                'status_verifikasi' => $row['status_verifikasi'],
                'catatan_revisi' => $row['catatan_revisi'],
                'verified_by' => $row['verified_by'],
                'verified_at' => $row['verified_at'],
                'created_by' => $adminId,
            ];
            if ($hasTanggalAudit) {
                $values['tanggal_audit'] = $row['tanggal_audit'];
            }

            $audit = SpiAudit::updateOrCreate(
                [
                    'tahun' => 2026,
                    'quarter' => 'Q4',
                    'judul_temuan' => $row['judul_temuan'],
                ],
                $values
            );

            if (!empty($row['attachment'])) {
                $att = $row['attachment'];
                $size = $this->ensureDemoPdf($att['file_path'], $att['title'], [
                    'Dokumen Bukti Tindak Lanjut Audit SPI (Demo) - SIMUTU RS Azra',
                    'Periode: Q4 2026',
                    'Temuan: ' . $row['judul_temuan'],
                ]);

                SpiAttachment::updateOrCreate(
                    [
                        'spi_audit_id' => $audit->id,
                        'file_path' => $att['file_path'],
                    ],
                    [
                        'file_name' => $att['file_name'],
                        'file_size' => $size,
                        'uploaded_by' => $unitUserId,
                    ]
                );
            }
        }
    }

    private function seedSpiReports(?int $adminId): void
    {
        $reports = [
            [
                'tahun' => 2026,
                'quarter' => 'Q3',
                'judul_laporan' => 'Laporan Lengkap Hasil Audit Internal Operasional & Kepatuhan SOP Triwulan III 2026',
                'ringkasan' => 'Mencakup evaluasi audit kepatuhan rekam medis elektronik, pengendalian persediaan farmasi, serta efisiensi pengelolaan layanan penunjang.',
                'file_name' => 'Laporan_Lengkap_Audit_SPI_Q3_2026.pdf',
                'file_path' => 'spi_reports/demo_laporan_lengkap_spi_q3_2026.pdf',
                'pdf_title' => 'Laporan Lengkap Hasil Audit SPI Triwulan III 2026 (Rahasia)',
            ],
            [
                'tahun' => 2026,
                'quarter' => 'Q4',
                'judul_laporan' => 'Laporan Lengkap Hasil Audit Internal SIMRS, Farmasi & SDM Triwulan IV 2026',
                'ringkasan' => 'Ringkasan eksekutif untuk Direktur terkait tindak lanjut backup database SIMRS, stok opname narkotika/psikotropika, dan kepatuhan STR/SIP nakes.',
                'file_name' => 'Laporan_Lengkap_Audit_SPI_Q4_2026.pdf',
                'file_path' => 'spi_reports/demo_laporan_lengkap_spi_q4_2026.pdf',
                'pdf_title' => 'Laporan Lengkap Hasil Audit SPI Triwulan IV 2026 (Rahasia)',
            ],
        ];

        foreach ($reports as $rep) {
            $size = $this->ensureDemoPdf($rep['file_path'], $rep['pdf_title'], [
                'DOKUMEN RAHASIA - SATUAN PENGAWASAN INTERNAL (SPI) RS AZRA BOGOR',
                'Periode: ' . $rep['quarter'] . ' Tahun ' . $rep['tahun'],
                'Judul: ' . $rep['judul_laporan'],
                'Akses Terbatas: SPI, Direktur, dan Administrator.',
            ]);

            SpiReport::updateOrCreate(
                [
                    'tahun' => $rep['tahun'],
                    'quarter' => $rep['quarter'],
                    'judul_laporan' => $rep['judul_laporan'],
                ],
                [
                    'ringkasan' => $rep['ringkasan'],
                    'file_name' => $rep['file_name'],
                    'file_path' => $rep['file_path'],
                    'file_size' => $size,
                    'uploaded_by' => $adminId,
                ]
            );
        }
    }

    private function seedPelaporanEksternal(?int $adminId): void
    {
        if (PelaporanEksternalMaster::count() < 12) {
            $this->call(ManajemenRisikoFase3Seeder::class);
        }

        $masters = PelaporanEksternalMaster::where('is_aktif', true)->orderBy('urutan')->get();
        if ($masters->isEmpty()) {
            return;
        }

        // Bersihkan log demo PPRA pada bulan di luar jadwal Triwulan (1, 4, 7, 10) agar sinkron dengan Batch 2
        $ppraMaster = $masters->firstWhere('kode', 'PPRA');
        if ($ppraMaster) {
            $oldNonTwLogs = PelaporanEksternalLog::where('master_id', $ppraMaster->id)
                ->where('tahun', 2026)
                ->whereNotIn('bulan', PelaporanEksternalMaster::TRIWULAN_MONTHS)
                ->where('file_path', 'LIKE', 'pelaporan_eksternal/demo_%')
                ->get();
            foreach ($oldNonTwLogs as $oldLog) {
                if ($oldLog->file_path && Storage::disk('local')->exists($oldLog->file_path)) {
                    Storage::disk('local')->delete($oldLog->file_path);
                }
                $oldLog->delete();
            }
        }

        // Desember 2026 (11 wajib bulanan; PPRA tidak wajib di Desember):
        // 7 terlapor (5 Tepat Waktu, 2 Terlambat) + 4 Belum Lapor (SIGA, ASIK, SIMONA, IRR)
        $desemberSchedule = [
            'INM'    => ['day' => 5,  'catatan' => 'Laporan INM Kemenkes bulan Desember 2026 terkirim tepat waktu (batas tgl 10).'],
            'HAIs'   => ['day' => 6,  'catatan' => 'Surveilans HAIs diunggah ke portal RS Online Kemenkes tepat waktu.'],
            'MPDN'   => ['day' => 3,  'catatan' => 'Laporan nihil kematian maternal perinatal telah divalidasi (batas tgl 4).'],
            'SITB'   => ['day' => 9,  'catatan' => 'Update kasus & pengobatan TB tercatat di SITB tepat waktu.'],
            'SIHA'   => ['day' => 13, 'catatan' => 'Rekap layanan VCT & IMS terlambat 3 hari karena sinkronisasi laboratorium.'],
            'SIGIZI' => ['day' => 12, 'catatan' => 'Pengiriman terlambat 2 hari karena sinkronisasi data poli gizi.'],
            'IKP'    => ['day' => 24, 'catatan' => 'Laporan bulanan KNKP telah disubmit tepat waktu (batas tgl 30).'],
        ];

        // Bulan 1 s.d. 11 Tahun 2026 — ikuti siklus (bulanan vs triwulan PPRA) dan aturan deadline masing-masing
        foreach ($masters as $idx => $master) {
            $scheduledMonths = $master->scheduledMonths();

            foreach ($scheduledMonths as $bulan) {
                if ($bulan === 12) {
                    continue;
                }

                // Sisakan beberapa sel kosong secara natural agar matriks tidak 100% seragam
                if (($bulan === 11 && in_array($master->kode, ['IRR', 'SIGA'], true))
                    || ($bulan === 8 && $master->kode === 'SIMONA')) {
                    continue;
                }

                $effDeadline = $master->effectiveDeadlineDay(2026, $bulan) ?? 10;
                $daysInMon = \Illuminate\Support\Carbon::create(2026, $bulan, 1)->daysInMonth;
                $isLate = (($idx + $bulan) % 6 === 0) && ($effDeadline < $daysInMon);

                if ($master->kode === 'MPDN') {
                    $day = $isLate ? 6 : min($effDeadline, 2 + ($bulan % 3));
                } elseif ($master->kode === 'IKP') {
                    $day = $isLate ? $daysInMon : min($effDeadline, 18 + ($bulan % 10));
                } else {
                    $day = $isLate ? min($daysInMon, $effDeadline + 2 + (($idx + $bulan) % 3)) : max(2, min($effDeadline, 4 + (($idx + $bulan) % 6)));
                }

                $tglLapor = sprintf('2026-%02d-%02d', $bulan, $day);
                $kodeSlug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $master->kode));
                $filePath = "pelaporan_eksternal/demo_{$kodeSlug}_2026_" . str_pad((string) $bulan, 2, '0', STR_PAD_LEFT) . '.pdf';
                $fileName = "Bukti_{$master->kode}_2026_" . str_pad((string) $bulan, 2, '0', STR_PAD_LEFT) . '.pdf';

                $this->ensureDemoPdf($filePath, "Bukti Pelaporan Eksternal {$master->kode} - {$bulan}/2026", [
                    'Arsip Bukti Pelaporan Eksternal (Demo) - SIMUTU RS Azra',
                    'Laporan: ' . $master->nama,
                    'Periode: Bulan ' . $bulan . ' Tahun 2026',
                    'Tanggal Lapor: ' . $tglLapor . ' (Batas: Tgl ' . $effDeadline . ')',
                ]);

                PelaporanEksternalLog::updateOrCreate(
                    [
                        'master_id' => $master->id,
                        'tahun' => 2026,
                        'bulan' => $bulan,
                    ],
                    [
                        'tanggal_lapor' => $tglLapor,
                        'file_path' => $filePath,
                        'file_name' => $fileName,
                        'catatan' => $day > $effDeadline
                            ? "Laporan {$master->kode} bulan {$bulan}/2026 terkirim melewati batas tanggal {$effDeadline}."
                            : "Laporan {$master->kode} bulan {$bulan}/2026 terkirim tepat waktu.",
                        'uploaded_by' => $adminId,
                    ]
                );
            }

            // Bulan Desember 2026 (khusus yang terjadwal di bulan 12)
            if ($master->isScheduledForMonth(12) && isset($desemberSchedule[$master->kode])) {
                $sc = $desemberSchedule[$master->kode];
                $tglLapor = sprintf('2026-12-%02d', $sc['day']);
                $kodeSlug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $master->kode));
                $filePath = "pelaporan_eksternal/demo_{$kodeSlug}_2026_12.pdf";
                $fileName = "Bukti_{$master->kode}_Des2026.pdf";

                $this->ensureDemoPdf($filePath, "Bukti Pelaporan Eksternal {$master->kode} - Desember 2026", [
                    'Arsip Bukti Pelaporan Eksternal (Demo) - SIMUTU RS Azra',
                    'Laporan: ' . $master->nama,
                    'Periode: Desember 2026',
                    'Tanggal Lapor: ' . $tglLapor,
                ]);

                PelaporanEksternalLog::updateOrCreate(
                    [
                        'master_id' => $master->id,
                        'tahun' => 2026,
                        'bulan' => 12,
                    ],
                    [
                        'tanggal_lapor' => $tglLapor,
                        'file_path' => $filePath,
                        'file_name' => $fileName,
                        'catatan' => $sc['catatan'],
                        'uploaded_by' => $adminId,
                    ]
                );
            }
        }
    }

    /**
     * Cari unit valid secara dinamis dari tbl_unit berdasarkan kata kunci nama/kode,
     * dengan fallback ke unit aktif lain yang belum dipakai.
     *
     * @param  array<int, string>  $keywords
     * @param  array<int, ?int>  $excludeIds
     */
    private function findUnit(array $keywords, array $excludeIds = []): ?tbl_unit
    {
        $exclude = array_values(array_filter($excludeIds));

        foreach ($keywords as $kw) {
            $match = tbl_unit::query()
                ->when(!empty($exclude), fn ($q) => $q->whereNotIn('id', $exclude))
                ->where(function ($q) use ($kw) {
                    $q->whereRaw('LOWER(nama_unit) LIKE ?', ['%' . strtolower($kw) . '%'])
                        ->orWhereRaw('LOWER(kode_unit) LIKE ?', ['%' . strtolower($kw) . '%']);
                })
                ->orderBy('id')
                ->first();

            if ($match) {
                return $match;
            }
        }

        return tbl_unit::query()
            ->where('id', '>', 2)
            ->when(!empty($exclude), fn ($q) => $q->whereNotIn('id', $exclude))
            ->orderBy('id')
            ->first()
            ?? tbl_unit::orderBy('id')->first();
    }

    /**
     * Generate file PDF 1.4 valid dan ringan di Storage::disk('local').
     *
     * @param  array<int, string>  $lines
     */
    private function ensureDemoPdf(string $relativePath, string $title, array $lines): int
    {
        $bytes = $this->buildSimplePdfBytes($title, $lines);
        Storage::disk('local')->put($relativePath, $bytes);

        return strlen($bytes);
    }

    /**
     * Susun byte PDF 1.4 standar dengan offset xref yang akurat agar bisa dipreview di browser.
     *
     * @param  array<int, string>  $lines
     */
    private function buildSimplePdfBytes(string $title, array $lines): string
    {
        $escape = function (string $text): string {
            $ascii = preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? $text;

            return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
        };

        $stream = "BT\n/F1 14 Tf\n50 760 Td\n(" . $escape($title) . ") Tj\n/F1 10 Tf\n0 -24 Td\n";
        foreach ($lines as $line) {
            $stream .= '(' . $escape($line) . ") Tj\n0 -16 Td\n";
        }
        $stream .= "ET\n";

        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>",
            4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
            5 => "<< /Length " . strlen($stream) . " >>\nstream\n{$stream}endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    /**
     * Hapus seluruh data demo yang dibuat oleh seeder ini beserta file PDF dummy-nya.
     * Aman untuk dijalankan sebelum masuk tahap produksi.
     */
    public static function purge(): void
    {
        $demoRiskTitles = [
            'Gangguan/Down Server SIMRS & Jaringan Utama Rumah Sakit',
            'Pasien Gawat Darurat Pulang Paksa (APS) / Risiko Piutang Tidak Tertagih',
            'Kekosongan Obat Esensial dan Emergency di Instalasi Farmasi',
            'Keterlambatan Waktu Tanggap (Response Time) Triase Pasien Gawat Darurat',
            'Risiko Pasien Jatuh di Ruang Rawat Inap dan Kamar Mandi Pasien',
            'Kesalahan Pengambilan Obat Look-Alike Sound-Alike (LASA)',
            'Ketidakpatuhan Penggunaan APD & Hand Hygiene di Ruang Isolasi',
            'Risiko Kejadian HAIs / Infeksi Daerah Operasi (IDO) Pasca Tindakan',
            'Pengelolaan Limbah Medis B3 & Risiko Tertusuk Benda Tajam (Needlestick Injury)',
            'Kesiapan APAR, Hydrant, dan Akses Jalur Evakuasi Kebakaran',
        ];

        $demoProposalTitles = [
            'Risiko Ketidaklengkapan Pengisian Resume Medis Elektronik (RME) <= 24 Jam',
            'Risiko Kegagalan Cold Chain Penyimpanan Vaksin dan Obat Termolabil',
            'Risiko Kepadatan Area Parkir Pengunjung pada Jam Besuk Sore',
        ];

        $demoSpiTitles = [
            'Kepatuhan Backup Database SIMRS dan Uji Restore Berkala',
            'Penonaktifan Hak Akses Akun SIMRS Pegawai Resign/Mutasi',
            'Kesesuaian Stok Opname Obat Narkotika dan Psikotropika',
            'Kelengkapan Pencatatan Suhu Lemari Pendingin Obat Termolabil',
            'Kelengkapan Pembaruan STR dan SIP Tenaga Kesehatan Aktif',
            'Ketepatan Dokumentasi Evaluasi Kinerja Masa Percobaan Pegawai Baru',
        ];

        DB::transaction(function () use ($demoRiskTitles, $demoProposalTitles, $demoSpiTitles) {
            // 1. Hapus Risk Register demo (cascade hapus monitoring & attachment) + file fisik
            $risks = RiskRegister::where('tahun', 2026)->whereIn('pernyataan_risiko', $demoRiskTitles)->with('attachments')->get();
            foreach ($risks as $r) {
                foreach ($r->attachments as $att) {
                    if ($att->file_path && str_contains($att->file_path, '/demo_') && Storage::disk('local')->exists($att->file_path)) {
                        Storage::disk('local')->delete($att->file_path);
                    }
                }
                $r->delete();
            }

            // 2. Hapus Usulan Risk Register demo + file fisik
            $proposals = RiskProposal::where('tahun_usulan', 2027)->whereIn('judul_risiko', $demoProposalTitles)->get();
            foreach ($proposals as $p) {
                if ($p->file_path && str_contains($p->file_path, '/demo_') && Storage::disk('local')->exists($p->file_path)) {
                    Storage::disk('local')->delete($p->file_path);
                }
                $p->delete();
            }

            // 3. Hapus Audit SPI demo + file fisik
            if (Schema::hasTable('tbl_spi_audits')) {
                $audits = SpiAudit::where('tahun', 2026)->where('quarter', 'Q4')->whereIn('judul_temuan', $demoSpiTitles)->with('attachments')->get();
                foreach ($audits as $a) {
                    foreach ($a->attachments as $att) {
                        if ($att->file_path && str_contains($att->file_path, '/demo_') && Storage::disk('local')->exists($att->file_path)) {
                            Storage::disk('local')->delete($att->file_path);
                        }
                    }
                    $a->delete();
                }
            }

            // 4. Hapus Laporan Lengkap Audit SPI demo + file fisik
            if (Schema::hasTable('tbl_spi_reports')) {
                $reports = SpiReport::where('tahun', 2026)->where('file_path', 'LIKE', 'spi_reports/demo_%')->get();
                foreach ($reports as $rep) {
                    if ($rep->file_path && Storage::disk('local')->exists($rep->file_path)) {
                        Storage::disk('local')->delete($rep->file_path);
                    }
                    $rep->delete();
                }
            }

            // 5. Hapus Log Pelaporan Eksternal demo (file_path diawali pelaporan_eksternal/demo_) + file fisik
            if (Schema::hasTable('tbl_pelaporan_eksternal_logs')) {
                $logs = PelaporanEksternalLog::where('tahun', 2026)->where('file_path', 'LIKE', 'pelaporan_eksternal/demo_%')->get();
                foreach ($logs as $log) {
                    if ($log->file_path && Storage::disk('local')->exists($log->file_path)) {
                        Storage::disk('local')->delete($log->file_path);
                    }
                    $log->delete();
                }
            }
        });
    }
}
