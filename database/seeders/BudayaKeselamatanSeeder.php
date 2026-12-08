<?php

namespace Database\Seeders;

use App\Models\Budaya\BudayaDimensi;
use App\Models\Budaya\BudayaSubIndikator;
use App\Models\Budaya\BudayaSurvei;
use App\Models\Budaya\BudayaSurveiDimensi;
use App\Models\Budaya\BudayaSurveiSub;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BudayaKeselamatanSeeder extends Seeder
{
    public function run(): void
    {
        $dimensiDefs = [
            [
                'kode' => 'BK-01',
                'nama' => 'Budaya Keterbukaan',
                'nama_singkat' => 'Keterbukaan',
                'deskripsi' => 'Keterbukaan komunikasi, kebebasan menyampaikan isu keselamatan, dan kolaborasi antar staf maupun antar unit.',
                'urutan' => 1,
                'subs' => [
                    ['kode' => 'BK-01.01', 'nama' => 'Keterbukaan Komunikasi'],
                    ['kode' => 'BK-01.02', 'nama' => 'Kerja Sama dalam Unit'],
                    ['kode' => 'BK-01.03', 'nama' => 'Kerja Sama Antar Unit'],
                ],
            ],
            [
                'kode' => 'BK-02',
                'nama' => 'Budaya Keadilan',
                'nama_singkat' => 'Keadilan',
                'deskripsi' => 'Respon non-punitif terhadap kesalahan, kecukupan ketenagaan (staffing), dan perlakuan adil atas insiden.',
                'urutan' => 2,
                'subs' => [
                    ['kode' => 'BK-02.01', 'nama' => 'Respon Non-Punitif terhadap Kesalahan'],
                    ['kode' => 'BK-02.02', 'nama' => 'Kecukupan Staf (Staffing)'],
                    ['kode' => 'BK-02.03', 'nama' => 'Keadilan Evaluasi & Pembinaan'],
                ],
            ],
            [
                'kode' => 'BK-03',
                'nama' => 'Budaya Pelaporan',
                'nama_singkat' => 'Pelaporan',
                'deskripsi' => 'Kesadaran dan kemudahan pelaporan insiden keselamatan pasien (KTD, KNC, KTC, KPC, Sentinel).',
                'urutan' => 3,
                'subs' => [
                    ['kode' => 'BK-03.01', 'nama' => 'Frekuensi Pelaporan Insiden'],
                    ['kode' => 'BK-03.02', 'nama' => 'Kemudahan Akses Sistem Pelaporan'],
                    ['kode' => 'BK-03.03', 'nama' => 'Kepercayaan terhadap Kerahasiaan Laporan'],
                ],
            ],
            [
                'kode' => 'BK-04',
                'nama' => 'Budaya Belajar',
                'nama_singkat' => 'Belajar',
                'deskripsi' => 'Pembelajaran organisasi, umpan balik perbaikan dari insiden, dan dukungan manajemen terhadap keselamatan pasien.',
                'urutan' => 4,
                'subs' => [
                    ['kode' => 'BK-04.01', 'nama' => 'Pembelajaran Organisasi & Perbaikan Berkelanjutan'],
                    ['kode' => 'BK-04.02', 'nama' => 'Umpan Balik & Komunikasi tentang Kesalahan'],
                    ['kode' => 'BK-04.03', 'nama' => 'Dukungan Manajemen terhadap Keselamatan'],
                ],
            ],
            [
                'kode' => 'BK-05',
                'nama' => 'Budaya Informasi',
                'nama_singkat' => 'Informasi',
                'deskripsi' => 'Kejelasan serah terima pasien (handoffs), persepsi keselamatan menyeluruh, dan ekspektasi pimpinan unit.',
                'urutan' => 5,
                'subs' => [
                    ['kode' => 'BK-05.01', 'nama' => 'Serah Terima & Transisi Pasien (Handoffs)'],
                    ['kode' => 'BK-05.02', 'nama' => 'Persepsi Keselamatan Pasien Keseluruhan'],
                    ['kode' => 'BK-05.03', 'nama' => 'Ekspektasi & Tindakan Atasan'],
                ],
            ],
        ];

        $surveiDefs = [
            2024 => [
                'bulan_pelaksanaan' => 'Juli – Agustus 2024',
                'jumlah_responden' => 268,
                'catatan_tindak_lanjut' => 'Fokus perbaikan pada Budaya Keadilan (khususnya respon non-punitif dan staffing) serta peningkatan sosialisasi serah terima pasien antar shift.',
                'dimensi' => [
                    'BK-01' => 60.44,
                    'BK-02' => 32.60,
                    'BK-03' => 53.70,
                    'BK-04' => 70.70,
                    'BK-05' => 53.30,
                ],
                'subs' => [
                    'BK-01.01' => 56.20, 'BK-01.02' => 68.40, 'BK-01.03' => 56.72,
                    'BK-02.01' => 28.50, 'BK-02.02' => 31.80, 'BK-02.03' => 37.50,
                    'BK-03.01' => 48.60, 'BK-03.02' => 58.10, 'BK-03.03' => 54.40,
                    'BK-04.01' => 72.50, 'BK-04.02' => 66.80, 'BK-04.03' => 72.80,
                    'BK-05.01' => 49.40, 'BK-05.02' => 55.20, 'BK-05.03' => 55.30,
                ],
            ],
            2025 => [
                'bulan_pelaksanaan' => 'Juli – Agustus 2025',
                'jumlah_responden' => 294,
                'catatan_tindak_lanjut' => 'Peningkatan signifikan di seluruh dimensi setelah penerapan program Just Culture dan pelatihan SBAR. Perlu penguatan berkelanjutan pada staffing dan konsistensi pelaporan.',
                'dimensi' => [
                    'BK-01' => 73.00,
                    'BK-02' => 41.17,
                    'BK-03' => 73.70,
                    'BK-04' => 74.40,
                    'BK-05' => 67.40,
                ],
                'subs' => [
                    'BK-01.01' => 70.50, 'BK-01.02' => 78.60, 'BK-01.03' => 69.90,
                    'BK-02.01' => 38.40, 'BK-02.02' => 39.20, 'BK-02.03' => 45.90,
                    'BK-03.01' => 71.20, 'BK-03.02' => 77.50, 'BK-03.03' => 72.40,
                    'BK-04.01' => 76.20, 'BK-04.02' => 71.80, 'BK-04.03' => 75.20,
                    'BK-05.01' => 64.80, 'BK-05.02' => 68.10, 'BK-05.03' => 69.30,
                ],
            ],
            2026 => [
                'bulan_pelaksanaan' => 'Juli – Agustus 2026',
                'jumlah_responden' => 318,
                'catatan_tindak_lanjut' => 'Rata-rata keseluruhan mencapai 72,99% (naik dari 65,93%). Prioritas tahun berikutnya: menaikkan kembali Budaya Pelaporan (68,80%) melalui digitalisasi form IKP auto-save serta pembenahan beban kerja pada Budaya Keadilan (54,85%).',
                'dimensi' => [
                    'BK-01' => 74.14,
                    'BK-02' => 54.85,
                    'BK-03' => 68.80,
                    'BK-04' => 82.15,
                    'BK-05' => 85.00,
                ],
                'subs' => [
                    'BK-01.01' => 72.80, 'BK-01.02' => 80.12, 'BK-01.03' => 69.50,
                    'BK-02.01' => 52.40, 'BK-02.02' => 50.15, 'BK-02.03' => 62.00,
                    'BK-03.01' => 63.50, 'BK-03.02' => 74.20, 'BK-03.03' => 68.70,
                    'BK-04.01' => 84.50, 'BK-04.02' => 79.15, 'BK-04.03' => 82.80,
                    'BK-05.01' => 83.40, 'BK-05.02' => 86.20, 'BK-05.03' => 85.40,
                ],
            ],
        ];

        DB::transaction(function () use ($dimensiDefs, $surveiDefs) {
            $dimensiByKode = [];
            $subByKode = [];

            foreach ($dimensiDefs as $def) {
                $subs = $def['subs'];
                unset($def['subs']);

                $dim = BudayaDimensi::updateOrCreate(
                    ['kode' => $def['kode']],
                    array_merge($def, ['is_aktif' => true])
                );
                $dimensiByKode[$dim->kode] = $dim;

                foreach ($subs as $idx => $s) {
                    $sub = BudayaSubIndikator::updateOrCreate(
                        ['kode' => $s['kode']],
                        [
                            'dimensi_id' => $dim->id,
                            'nama' => $s['nama'],
                            'urutan' => $idx + 1,
                            'is_aktif' => true,
                        ]
                    );
                    $subByKode[$sub->kode] = $sub;
                }
            }

            foreach ($surveiDefs as $tahun => $cfg) {
                $survei = BudayaSurvei::updateOrCreate(
                    ['tahun' => $tahun],
                    [
                        'bulan_pelaksanaan' => $cfg['bulan_pelaksanaan'],
                        'jumlah_responden' => $cfg['jumlah_responden'],
                        'catatan_tindak_lanjut' => $cfg['catatan_tindak_lanjut'],
                    ]
                );

                foreach ($cfg['dimensi'] as $kode => $skor) {
                    if (!isset($dimensiByKode[$kode])) continue;
                    BudayaSurveiDimensi::updateOrCreate(
                        ['survei_id' => $survei->id, 'dimensi_id' => $dimensiByKode[$kode]->id],
                        ['skor' => $skor]
                    );
                }

                foreach ($cfg['subs'] as $kode => $skor) {
                    if (!isset($subByKode[$kode])) continue;
                    BudayaSurveiSub::updateOrCreate(
                        ['survei_id' => $survei->id, 'sub_indikator_id' => $subByKode[$kode]->id],
                        ['skor' => $skor]
                    );
                }
            }
        });
    }
}
