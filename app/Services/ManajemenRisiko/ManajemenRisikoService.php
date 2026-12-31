<?php

namespace App\Services\ManajemenRisiko;

use App\Models\ManajemenRisiko\PelaporanEksternalLog;
use App\Models\ManajemenRisiko\PelaporanEksternalMaster;
use App\Models\ManajemenRisiko\RiskMonitoring;
use App\Models\ManajemenRisiko\RiskProposal;
use App\Models\ManajemenRisiko\RiskRegister;
use App\Models\ManajemenRisiko\SpiAudit;
use App\Services\MasterCacheService;
use Illuminate\Support\Facades\DB;

class ManajemenRisikoService
{
    /**
     * Ringkasan live untuk 6 kotak berwarna Kuadran 3 (Manajemen Risiko) pada Dashboard Utama.
     *
     * @return array<string, mixed>
     */
    public function ringkasanDashboard(int $tahun, int $bulan): array
    {
        $quarter = 'Q' . (int) ceil($bulan / 3);
        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $kategoris = [
            RiskRegister::KATEGORI_TINGKAT_RS => 'Risk Register Tingkat RS',
            RiskRegister::KATEGORI_TINGKAT_UNIT => 'Risk Register Tingkat Unit',
            RiskRegister::KATEGORI_PPI => 'Risk Register PPI',
            RiskRegister::KATEGORI_K3 => 'Risk Register K3',
        ];

        // Hitung jumlah risiko aktif per kategori pada tahun berjalan
        $aktifPerKategori = RiskRegister::query()
            ->where('tahun', $tahun)
            ->where('status_aktif', true)
            ->selectRaw('kategori, COUNT(*) AS total')
            ->groupBy('kategori')
            ->pluck('total', 'kategori')
            ->all();

        // Hitung pemantauan & kejadian pada bulan berjalan per kategori
        $monitorRows = DB::table('tbl_risk_monitorings as m')
            ->join('tbl_risk_registers as r', 'r.id', '=', 'm.risk_register_id')
            ->where('r.tahun', $tahun)
            ->where('r.status_aktif', true)
            ->where('m.tahun', $tahun)
            ->where('m.bulan', $bulan)
            ->selectRaw("
                r.kategori,
                COUNT(*) AS terpantau,
                SUM(CASE WHEN m.status_kejadian = ? THEN 1 ELSE 0 END) AS ada_kejadian
            ", [RiskMonitoring::STATUS_ADA])
            ->groupBy('r.kategori')
            ->get()
            ->keyBy('kategori');

        $riskCards = [];
        $totalAktif = 0;
        $totalTerpantau = 0;
        $totalKejadian = 0;

        foreach ($kategoris as $key => $label) {
            $aktif = (int) ($aktifPerKategori[$key] ?? 0);
            $mRow = $monitorRows->get($key);
            $terpantau = $mRow ? (int) $mRow->terpantau : 0;
            $kejadian = $mRow ? (int) $mRow->ada_kejadian : 0;
            $pct = $aktif > 0 ? (int) round(($terpantau / $aktif) * 100) : 0;

            $totalAktif += $aktif;
            $totalTerpantau += $terpantau;
            $totalKejadian += $kejadian;

            $riskCards[$key] = [
                'key' => $key,
                'label' => $label,
                'risiko_aktif' => $aktif,
                'terpantau' => $terpantau,
                'ada_kejadian' => $kejadian,
                'persen_pantau' => $pct,
            ];
        }

        $usulanPending = RiskProposal::query()
            ->where('status_usulan', RiskProposal::STATUS_DIAJUKAN)
            ->count();

        // Kotak 5: Audit SPI (Triwulan berjalan — live DB)
        $spiRow = SpiAudit::query()
            ->where('tahun', $tahun)
            ->where('quarter', $quarter)
            ->selectRaw("
                COUNT(*) AS total,
                SUM(CASE WHEN status_verifikasi = ? THEN 1 ELSE 0 END) AS terpenuhi,
                SUM(CASE WHEN status_verifikasi IN (?, ?) THEN 1 ELSE 0 END) AS menunggu
            ", [SpiAudit::STATUS_TERPENUHI, SpiAudit::STATUS_MENUNGGU, SpiAudit::STATUS_MENUNGGU_MANAGER])
            ->first();
        $spiTotal = $spiRow ? (int) $spiRow->total : 0;
        $spiTerpenuhi = $spiRow ? (int) $spiRow->terpenuhi : 0;
        $spiMenunggu = $spiRow ? (int) $spiRow->menunggu : 0;
        $spiPersen = $spiTotal > 0 ? (int) round(($spiTerpenuhi / $spiTotal) * 100) : 0;

        // Kotak 6: Pelaporan Eksternal (hanya hitung laporan yang terjadwal pada bulan berjalan; PPRA khusus bulan 1, 4, 7, 10)
        $activeMasters = MasterCacheService::pelaporanEksternalMasters();
        $scheduledMasterIds = $activeMasters
            ->filter(fn (PelaporanEksternalMaster $m) => $m->isScheduledForMonth($bulan))
            ->pluck('id')
            ->all();

        $eksTarget = count($scheduledMasterIds);
        if ($eksTarget === 0 && $activeMasters->isEmpty()) {
            $eksTarget = 12;
        }
        $eksTerlapor = !empty($scheduledMasterIds)
            ? (int) PelaporanEksternalLog::query()
                ->whereIn('master_id', $scheduledMasterIds)
                ->where('tahun', $tahun)
                ->where('bulan', $bulan)
                ->distinct('master_id')
                ->count('master_id')
            : 0;
        $eksPersen = $eksTarget > 0 ? (int) round(($eksTerlapor / $eksTarget) * 100) : 0;

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'bulan_label' => $namaBulan[$bulan] ?? (string) $bulan,
            'quarter' => $quarter,
            'total_aktif' => $totalAktif,
            'total_terpantau' => $totalTerpantau,
            'total_kejadian' => $totalKejadian,
            'usulan_pending' => $usulanPending,
            'cards' => $riskCards,
            'audit_spi' => [
                'quarter' => $quarter,
                'terpenuhi' => $spiTerpenuhi,
                'menunggu' => $spiMenunggu,
                'total' => $spiTotal,
                'persen' => $spiPersen,
            ],
            'pelaporan_eksternal' => [
                'terlapor' => $eksTerlapor,
                'target' => $eksTarget,
                'belum' => max(0, $eksTarget - $eksTerlapor),
                'persen' => $eksPersen,
            ],
        ];
    }
}
