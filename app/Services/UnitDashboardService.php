<?php

namespace App\Services;

use App\Models\Ikp\Ikp;
use App\Models\ManajemenRisiko\RiskMonitoring;
use App\Models\ManajemenRisiko\RiskProposal;
use App\Models\ManajemenRisiko\RiskRegister;
use App\Models\User;
use App\Services\Ikp\IkpDashboardService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Layanan ringkas dan ringan (agregasi COUNT tanpa N+1) untuk membangun
 * ringkasan progres bulanan, status closing, tanggungan lintas modul, dan
 * auto-detect kategori grafik bagi Dashboard User Level Unit.
 */
class UnitDashboardService
{
    public const CATEGORY_PRIORITY = [
        'imn',
        'imprs',
        'unit',
        'kontrak_klinis',
        'kontrak_manajemen',
        'mutu_unit',
        'spm',
    ];

    public const CATEGORY_LABELS = [
        'imn'               => 'Nasional (INM)',
        'imprs'             => 'Prioritas RS',
        'unit'              => 'Prioritas Unit',
        'kontrak_klinis'    => 'Mutu Kontrak Klinis',
        'kontrak_manajemen' => 'Mutu Kontrak Manajemen',
        'mutu_unit'         => 'Mutu Unit',
        'spm'               => 'SPM',
    ];

    /**
     * Bangun seluruh ringkasan dashboard unit untuk periode/tahun & bulan berjalan.
     *
     * @return array<string, mixed>
     */
    public function build(User $user, int $tahun, int $bulan): array
    {
        $unitIds = $user->unitIds();
        $unitsMap = MasterCacheService::unitsById();

        $unitNames = [];
        foreach ($unitIds as $uid) {
            if (!empty($unitsMap[$uid]['nama_unit'])) {
                $unitNames[] = (string) $unitsMap[$uid]['nama_unit'];
            }
        }

        if (count($unitNames) === 1) {
            $first = $unitNames[0];
            $unitLabel = preg_match('/^unit\b/i', $first) ? $first : "Unit {$first}";
            $subtitle = "Ringkasan capaian mutu & tugas {$unitLabel}";
            $subtitleFull = $subtitle;
        } elseif (count($unitNames) > 3) {
            $head = implode(', ', array_slice($unitNames, 0, 2));
            $rest = count($unitNames) - 2;
            $subtitle = "Ringkasan capaian mutu & tugas {$head} +{$rest} unit lainnya";
            $subtitleFull = 'Ringkasan capaian mutu & tugas ' . implode(', ', $unitNames);
        } elseif (count($unitNames) > 1) {
            $subtitle = 'Ringkasan capaian mutu & tugas ' . implode(', ', $unitNames);
            $subtitleFull = $subtitle;
        } else {
            $subtitle = 'Ringkasan capaian mutu & tugas unit kerja';
            $subtitleFull = $subtitle;
        }

        // Info periode & status closing bulan berjalan
        $periode = DB::table('tbl_periode')
            ->where('tahun', $tahun)
            ->orderByRaw("CASE WHEN LOWER(TRIM(status)) = 'aktif' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->first(['id', 'nama_periode', 'tahun', 'status']);

        $periodeId = $periode ? (int) $periode->id : null;
        $periodeNama = $periode ? (string) $periode->nama_periode : "Periode Mutu {$tahun}";
        $isPeriodeNonAktif = $periode ? strtolower(trim((string) $periode->status)) !== 'aktif' : false;
        $isMonthClosed = PeriodeLockService::isMonthClosed($tahun, $bulan, $user);
        $bulanLabel = PeriodeLockService::NAMA_BULAN[$bulan] ?? (string) $bulan;
        $quarterNum = (int) ceil(max(1, min(12, $bulan)) / 3);
        $triwulanRomawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'][$quarterNum] ?? 'I';
        $triwulanLabel = "Triwulan {$triwulanRomawi}";

        // 1. Indikator Mutu aktif milik unit di periode terpilih + hitung per 6 kategori
        $categoryCounts = [
            'imn'               => 0,
            'imprs'             => 0,
            'unit'              => 0,
            'kontrak_klinis'    => 0,
            'kontrak_manajemen' => 0,
            'mutu_unit'         => 0,
            'spm'               => 0,
        ];

        $activeIndikatorIds = [];
        $activeIndikatorRows = [];
        $indUnitMap = [];
        $unitIndikatorTotal = array_fill_keys($unitIds, 0);
        if (!empty($unitIds)) {
            $indQuery = DB::table('tbl_indikator as i')
                ->join('tbl_kamus_indikator as k', 'k.id', '=', 'i.kamus_indikator_id')
                ->whereIn('i.unit_id', $unitIds)
                ->select(['i.id', 'i.nama_indikator', 'i.unit_id', 'k.kategori_indikator'])
                ->orderBy('i.id');

            if ($periodeId) {
                $indQuery->join('tbl_indikator_periode as ip', function ($join) use ($periodeId) {
                    $join->on('ip.indikator_id', '=', 'i.id')
                        ->where('ip.periode_id', '=', $periodeId)
                        ->where('ip.status', '=', 'aktif');
                });
            } else {
                $indQuery->where('i.status_indikator', 'aktif');
            }

            $indRows = $indQuery->get();
            foreach ($indRows as $row) {
                $indId = (int) $row->id;
                $indUid = (int) $row->unit_id;
                $activeIndikatorIds[] = $indId;
                $indUnitMap[$indId] = $indUid;
                $unitIndikatorTotal[$indUid] = ($unitIndikatorTotal[$indUid] ?? 0) + 1;
                $kat = (string) ($row->kategori_indikator ?? '');
                $catKey = null;

                if (stripos($kat, 'Nasional') !== false) {
                    $catKey = 'imn';
                } elseif (stripos($kat, 'Prioritas RS') !== false) {
                    $catKey = 'imprs';
                } elseif (stripos($kat, 'Prioritas Unit') !== false) {
                    $catKey = 'unit';
                } elseif (stripos($kat, 'Kontrak Klinis') !== false) {
                    $catKey = 'kontrak_klinis';
                } elseif (stripos($kat, 'Kontrak Manajemen') !== false) {
                    $catKey = 'kontrak_manajemen';
                } elseif (stripos($kat, 'Mutu Unit') !== false) {
                    $catKey = 'mutu_unit';
                }

                if ($catKey !== null) {
                    $categoryCounts[$catKey]++;
                }

                $activeIndikatorRows[] = [
                    'id'           => $indId,
                    'nama'         => (string) $row->nama_indikator,
                    'unit_id'      => $indUid,
                    'nama_unit'    => (string) ($unitsMap[$indUid]['nama_unit'] ?? ''),
                    'kategori_key' => $catKey,
                ];
            }
        }

        // SPM aktif milik unit (via pivot tbl_spm_unit, melacak pasangan (spm_id, unit_id) agar multi-unit akurat)
        $activeSpmIds = [];
        $unitSpmPairs = [];
        $unitSpmTotal = array_fill_keys($unitIds, 0);
        if (!empty($unitIds) && Schema::hasTable('tbl_spm') && Schema::hasTable('tbl_spm_unit')) {
            $spmQuery = DB::table('tbl_spm_unit as su')
                ->join('tbl_spm as s', 's.id', '=', 'su.spm_id')
                ->whereIn('su.unit_id', $unitIds);

            if ($periodeId) {
                $spmQuery->join('tbl_spm_periode as sp', function ($join) use ($periodeId) {
                    $join->on('sp.spm_id', '=', 's.id')
                        ->where('sp.periode_id', '=', $periodeId)
                        ->where('sp.status', '=', 'aktif');
                });
            } else {
                $spmQuery->where('s.status_spm', 'aktif');
            }

            $spmRows = $spmQuery->get(['s.id as spm_id', 'su.unit_id']);
            $activeSpmSet = [];
            foreach ($spmRows as $sr) {
                $sid = (int) $sr->spm_id;
                $suid = (int) $sr->unit_id;
                if (!isset($unitSpmPairs[$suid][$sid])) {
                    $unitSpmPairs[$suid][$sid] = true;
                    $unitSpmTotal[$suid] = ($unitSpmTotal[$suid] ?? 0) + 1;
                }
                $activeSpmSet[$sid] = true;
            }
            $activeSpmIds = array_keys($activeSpmSet);
            $categoryCounts['spm'] = array_sum($unitSpmTotal);
        }

        $totalIndikator = count($activeIndikatorIds);
        $totalSpm = array_sum($unitSpmTotal);
        $totalAllCategories = array_sum($categoryCounts);

        // Auto-select kategori pertama yang punya > 0 indikator
        $autoDefaultType = 'imn';
        foreach (self::CATEGORY_PRIORITY as $catKey) {
            if (($categoryCounts[$catKey] ?? 0) > 0) {
                $autoDefaultType = $catKey;
                break;
            }
        }

        // Ringkasan kategori yang dimiliki unit (untuk Strip Ringkasan Indikator Unit)
        $ringkasParts = [];
        foreach (['imn' => 'INM', 'imprs' => 'Prioritas RS', 'unit' => 'Prioritas Unit', 'kontrak_klinis' => 'Kontrak Klinis', 'kontrak_manajemen' => 'Kontrak Manajemen', 'mutu_unit' => 'Mutu Unit'] as $k => $lbl) {
            if ($categoryCounts[$k] > 0) {
                $ringkasParts[] = "{$categoryCounts[$k]} {$lbl}";
            }
        }
        $kategoriRingkas = !empty($ringkasParts)
            ? implode(' · ', $ringkasParts)
            : 'Belum ada indikator aktif';

        // 2. Progres Kewajiban Bulanan (hanya query sesuai permission user, sekaligus petakan per unit_id)
        $filledIndikatorIds = [];
        $pengisianDone = 0;
        $unitPengisianDone = array_fill_keys($unitIds, 0);
        if (!empty($activeIndikatorIds) && ($user->hasPermission('laporan_analis') || $user->hasPermission('laporan_validator') || $user->hasPermission('analisa_data'))) {
            $filledIndikatorIds = DB::table('tbl_laporan_dan_analis')
                ->whereIn('indikator_id', $activeIndikatorIds)
                ->whereRaw('EXTRACT(YEAR FROM tanggal_laporan) = ?', [$tahun])
                ->whereRaw('EXTRACT(MONTH FROM tanggal_laporan) = ?', [$bulan])
                ->distinct()
                ->pluck('indikator_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            foreach ($filledIndikatorIds as $fid) {
                if (isset($indUnitMap[$fid])) {
                    $u = $indUnitMap[$fid];
                    $unitPengisianDone[$u] = ($unitPengisianDone[$u] ?? 0) + 1;
                }
            }
            if ($user->hasPermission('laporan_analis') || $user->hasPermission('laporan_validator')) {
                $pengisianDone = count($filledIndikatorIds);
            }
        }
        $filledLookup = array_fill_keys($filledIndikatorIds, true);

        // Pratinjau maks. 6 indikator aktif (prioritaskan yang belum diisi di atas)
        $indikatorWithStatus = array_map(static function (array $item) use ($filledLookup): array {
            $item['terisi'] = isset($filledLookup[$item['id']]);
            return $item;
        }, $activeIndikatorRows);
        usort($indikatorWithStatus, static function (array $a, array $b): int {
            if ($a['terisi'] !== $b['terisi']) {
                return $a['terisi'] ? 1 : -1;
            }
            return $a['id'] <=> $b['id'];
        });
        $indikatorPreview = array_slice($indikatorWithStatus, 0, 6);
        $indikatorPreviewTotal = count($indikatorWithStatus);

        $canValidasi = $user->hasPermission('laporan_validator');
        $validasiDone = 0;
        $unitValidasiDone = array_fill_keys($unitIds, 0);
        if ($canValidasi && !empty($activeIndikatorIds)) {
            $validatedIndikatorIds = DB::table('tbl_laporan_validator')
                ->whereIn('indikator_id', $activeIndikatorIds)
                ->whereRaw('EXTRACT(YEAR FROM tanggal_laporan) = ?', [$tahun])
                ->whereRaw('EXTRACT(MONTH FROM tanggal_laporan) = ?', [$bulan])
                ->distinct()
                ->pluck('indikator_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $validasiDone = count($validatedIndikatorIds);
            foreach ($validatedIndikatorIds as $vid) {
                if (isset($indUnitMap[$vid])) {
                    $u = $indUnitMap[$vid];
                    $unitValidasiDone[$u] = ($unitValidasiDone[$u] ?? 0) + 1;
                }
            }
        }

        $canAnalisa = $user->hasPermission('analisa_data');
        $analisaDone = 0;
        $unitAnalisaDone = array_fill_keys($unitIds, 0);
        if ($canAnalisa && !empty($activeIndikatorIds)) {
            $analisedIndikatorIds = DB::table('tbl_hasil_analisa')
                ->whereIn('indikator_id', $activeIndikatorIds)
                ->whereRaw('EXTRACT(YEAR FROM tanggal_analisa) = ?', [$tahun])
                ->whereRaw('EXTRACT(MONTH FROM tanggal_analisa) = ?', [$bulan])
                ->distinct()
                ->pluck('indikator_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $analisaDone = count($analisedIndikatorIds);
            foreach ($analisedIndikatorIds as $aid) {
                if (isset($indUnitMap[$aid])) {
                    $u = $indUnitMap[$aid];
                    $unitAnalisaDone[$u] = ($unitAnalisaDone[$u] ?? 0) + 1;
                }
            }
        }

        $spmTerisi = 0;
        $unitSpmDone = array_fill_keys($unitIds, 0);
        $canSpm = $user->hasPermission('laporan_spm') || $user->hasPermission('analisa_spm');
        if ($canSpm && !empty($activeSpmIds) && Schema::hasTable('tbl_spm_laporan_dan_analis')) {
            // Cek pasangan ketat (spm_id, unit_id) agar Unit A tidak salah ditandai Sudah Isi ketika baru Unit B yang mengisi
            $filledSpmPairs = DB::table('tbl_spm_laporan_dan_analis')
                ->whereIn('spm_id', $activeSpmIds)
                ->whereIn('unit_id', $unitIds)
                ->whereRaw('EXTRACT(YEAR FROM tanggal_laporan) = ?', [$tahun])
                ->whereRaw('EXTRACT(MONTH FROM tanggal_laporan) = ?', [$bulan])
                ->select('spm_id', 'unit_id')
                ->distinct()
                ->get();

            $countedPairs = [];
            foreach ($filledSpmPairs as $fp) {
                $sid = (int) $fp->spm_id;
                $fuid = (int) $fp->unit_id;
                if (isset($unitSpmPairs[$fuid][$sid]) && !isset($countedPairs[$fuid . '-' . $sid])) {
                    $countedPairs[$fuid . '-' . $sid] = true;
                    $unitSpmDone[$fuid] = ($unitSpmDone[$fuid] ?? 0) + 1;
                }
            }
            $spmTerisi = array_sum($unitSpmDone);
        }

        // 3. Tanggungan Lintas Modul ("Perlu Ditindaklanjuti") — hanya modul yang diizinkan di hasPermission()
        $tanggungan = [];
        $unitPdsaPending = array_fill_keys($unitIds, 0);
        $unitIkpPending = array_fill_keys($unitIds, 0);
        $unitRisikoTotal = array_fill_keys($unitIds, 0);
        $unitRisikoPending = array_fill_keys($unitIds, 0);
        $unitSpiPending = array_fill_keys($unitIds, 0);

        $sortQuarters = static function (array $qs): array {
            $order = ['Q1' => 1, 'Q2' => 2, 'Q3' => 3, 'Q4' => 4];
            $clean = array_values(array_unique(array_filter(array_map(fn ($q) => strtoupper(trim((string) $q)), $qs))));
            usort($clean, fn ($a, $b) => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));
            return $clean;
        };

        if ($user->hasPermission('pdsa')) {
            $pdsaRows = !empty($unitIds) && Schema::hasTable('tbl_pdsa_assignments')
                ? DB::table('tbl_pdsa_assignments')
                    ->whereIn('unit_id', $unitIds)
                    ->where('tahun', $tahun)
                    ->whereIn('status_pdsa', ['assigned', 'proses', 'submitted', 'revised', 'approved'])
                    ->select('unit_id')
                    ->selectRaw('COUNT(*) AS total')
                    ->selectRaw("COALESCE(SUM(CASE WHEN status_pdsa IN ('assigned', 'proses', 'revised') THEN 1 ELSE 0 END), 0) AS perlu_tl")
                    ->groupBy('unit_id')
                    ->get()
                : collect();

            $pdsaTotal = 0;
            $pdsaPending = 0;
            foreach ($pdsaRows as $pr) {
                $pUid = (int) $pr->unit_id;
                $pTot = (int) ($pr->total ?? 0);
                $pPen = (int) ($pr->perlu_tl ?? 0);
                $pdsaTotal += $pTot;
                $pdsaPending += $pPen;
                $unitPdsaPending[$pUid] = $pPen;
            }

            $pdsaQuarters = ($pdsaPending > 0 && !empty($unitIds) && Schema::hasTable('tbl_pdsa_assignments'))
                ? $sortQuarters(
                    DB::table('tbl_pdsa_assignments')
                        ->whereIn('unit_id', $unitIds)
                        ->where('tahun', $tahun)
                        ->whereIn('status_pdsa', ['assigned', 'proses', 'revised'])
                        ->distinct()
                        ->pluck('quarter')
                        ->all()
                )
                : [];

            $tanggungan['pdsa'] = [
                'label'         => 'PDSA Unit',
                'icon'          => 'bi-clipboard2-pulse',
                'cadence'       => !empty($pdsaQuarters) ? ('Triwulanan • ' . implode(', ', $pdsaQuarters)) : 'Triwulanan',
                'quarters'      => $pdsaQuarters,
                'url'           => $pdsaPending > 0
                    ? route('pdsa.index', ['tahun' => $tahun, 'timeline' => 'Tahun', 'status_pdsa' => 'belum_selesai'])
                    : route('pdsa.index', ['tahun' => $tahun]),
                'pending'       => $pdsaPending,
                'total'         => $pdsaTotal,
                'is_empty'      => false,
                'sub_ok'        => 'Tidak ada PDSA tertunda',
                'sub_warn'      => 'Perlu diisi / direvisi',
            ];
        }

        if ($user->hasPermission('ikp')) {
            $ikpRows = !empty($unitIds) && Schema::hasTable('tbl_ikp')
                ? DB::table('tbl_ikp')
                    ->whereIn('unit_id', $unitIds)
                    ->select('unit_id')
                    ->selectRaw("COALESCE(SUM(CASE WHEN status_laporan = 'ditugaskan' THEN 1 ELSE 0 END), 0) AS ditugaskan")
                    ->selectRaw('COALESCE(SUM(CASE WHEN EXTRACT(YEAR FROM tgl_waktu_insiden) = ? THEN 1 ELSE 0 END), 0) AS total_tahun', [$tahun])
                    ->groupBy('unit_id')
                    ->get()
                : collect();

            $ikpPending = 0;
            $ikpTotalTahun = 0;
            foreach ($ikpRows as $ir) {
                $iUid = (int) $ir->unit_id;
                $iPen = (int) ($ir->ditugaskan ?? 0);
                $iTot = (int) ($ir->total_tahun ?? 0);
                $ikpPending += $iPen;
                $ikpTotalTahun += $iTot;
                $unitIkpPending[$iUid] = $iPen;
            }

            $tanggungan['ikp'] = [
                'label'         => 'Insiden (IKP)',
                'icon'          => 'bi-shield-exclamation',
                'cadence'       => 'Insidental',
                'quarters'      => [],
                'url'           => $ikpPending > 0
                    ? route('ikp.index', ['status_laporan' => 'ditugaskan', 'tahun' => 'all'])
                    : route('ikp.index', ['tahun' => $tahun]),
                'pending'       => $ikpPending,
                'total'         => $ikpTotalTahun,
                'is_empty'      => false,
                'sub_ok'        => 'Tidak ada tugas IKP aktif',
                'sub_warn'      => 'Ditugaskan menunggu bukti / selesai',
            ];
        }

        $totalRisiko = 0;
        $sudahPantau = 0;
        $belumPantau = 0;
        $adaKejadianCount = 0;
        if ($user->hasPermission('manajemen_risiko')) {
            if (!empty($unitIds) && Schema::hasTable('tbl_risk_registers')) {
                $riskRows = DB::table('tbl_risk_registers')
                    ->whereIn('unit_id', $unitIds)
                    ->where('tahun', $tahun)
                    ->where('status_aktif', true)
                    ->get(['id', 'unit_id']);

                $riskIds = [];
                $riskUnitMap = [];
                foreach ($riskRows as $rr) {
                    $rid = (int) $rr->id;
                    $ruid = (int) $rr->unit_id;
                    $riskIds[] = $rid;
                    $riskUnitMap[$rid] = $ruid;
                    $unitRisikoTotal[$ruid] = ($unitRisikoTotal[$ruid] ?? 0) + 1;
                }
                $totalRisiko = count($riskIds);

                $unitRisikoPantau = array_fill_keys($unitIds, 0);
                if ($totalRisiko > 0 && Schema::hasTable('tbl_risk_monitorings')) {
                    $monitorRows = DB::table('tbl_risk_monitorings')
                        ->whereIn('risk_register_id', $riskIds)
                        ->where('tahun', $tahun)
                        ->where('bulan', $bulan)
                        ->whereNotNull('status_kejadian')
                        ->get(['risk_register_id', 'status_kejadian']);

                    $monitoredLookup = [];
                    $kejadianLookup = [];
                    foreach ($monitorRows as $mr) {
                        $mrid = (int) $mr->risk_register_id;
                        $monitoredLookup[$mrid] = true;
                        if ((string) $mr->status_kejadian === RiskMonitoring::STATUS_ADA) {
                            $kejadianLookup[$mrid] = true;
                        }
                    }

                    $sudahPantau = count($monitoredLookup);
                    $adaKejadianCount = count($kejadianLookup);
                    $belumPantau = max(0, $totalRisiko - $sudahPantau);
                    foreach (array_keys($monitoredLookup) as $mrid) {
                        if (isset($riskUnitMap[$mrid])) {
                            $u = $riskUnitMap[$mrid];
                            $unitRisikoPantau[$u] = ($unitRisikoPantau[$u] ?? 0) + 1;
                        }
                    }
                }
                foreach ($unitIds as $uid) {
                    $unitRisikoPending[$uid] = max(0, ($unitRisikoTotal[$uid] ?? 0) - ($unitRisikoPantau[$uid] ?? 0));
                }
            }

            $tanggungan['manajemen_risiko'] = [
                'label'         => 'Manajemen Risiko',
                'icon'          => 'bi-activity',
                'cadence'       => "Bulanan • {$bulanLabel}",
                'quarters'      => [],
                'url'           => $belumPantau > 0
                    ? route('manajemen-risiko.index', ['tab' => 'pemantauan', 'tahun' => $tahun, 'bulan' => $bulan, 'status_pantau' => 'belum'])
                    : route('manajemen-risiko.index', ['tab' => 'pemantauan', 'tahun' => $tahun, 'bulan' => $bulan]),
                'pending'       => $belumPantau,
                'total'         => $totalRisiko,
                'is_empty'      => ($totalRisiko === 0),
                'sub_ok'        => $totalRisiko > 0 ? "Pemantauan {$bulanLabel} lengkap" : 'Belum ada risk register aktif',
                'sub_warn'      => "Belum dipantau ({$bulanLabel})",
            ];
        }

        $spiTotalTahun = 0;
        $spiTerpenuhi = 0;
        $spiMenungguManager = 0;
        $spiMenunggu = 0;
        $spiRevisi = 0;
        $spiBelumUpload = 0;
        $spiPending = 0;
        $isSpiManagerValidator = $user->hasPermission('laporan_validator');
        if ($user->hasPermission('audit_spi')) {
            $pendingSql = $isSpiManagerValidator
                ? "COALESCE(SUM(CASE WHEN status_verifikasi IN ('belum_upload', 'revisi', 'menunggu_verifikasi_manager') THEN 1 ELSE 0 END), 0) AS belum_selesai"
                : "COALESCE(SUM(CASE WHEN status_verifikasi IN ('belum_upload', 'revisi') THEN 1 ELSE 0 END), 0) AS belum_selesai";

            $spiRows = !empty($unitIds) && Schema::hasTable('tbl_spi_audits')
                ? DB::table('tbl_spi_audits')
                    ->whereIn('unit_id', $unitIds)
                    ->where('tahun', $tahun)
                    ->select('unit_id')
                    ->selectRaw('COUNT(*) AS total_tahun')
                    ->selectRaw("COALESCE(SUM(CASE WHEN status_verifikasi = 'terpenuhi' THEN 1 ELSE 0 END), 0) AS terpenuhi_cnt")
                    ->selectRaw("COALESCE(SUM(CASE WHEN status_verifikasi = 'menunggu_verifikasi_manager' THEN 1 ELSE 0 END), 0) AS menunggu_manager_cnt")
                    ->selectRaw("COALESCE(SUM(CASE WHEN status_verifikasi = 'menunggu_verifikasi' THEN 1 ELSE 0 END), 0) AS menunggu_cnt")
                    ->selectRaw("COALESCE(SUM(CASE WHEN status_verifikasi = 'revisi' THEN 1 ELSE 0 END), 0) AS revisi_cnt")
                    ->selectRaw("COALESCE(SUM(CASE WHEN status_verifikasi = 'belum_upload' THEN 1 ELSE 0 END), 0) AS belum_upload_cnt")
                    ->selectRaw($pendingSql)
                    ->groupBy('unit_id')
                    ->get()
                : collect();

            foreach ($spiRows as $sr) {
                $sUid = (int) $sr->unit_id;
                $sTot = (int) ($sr->total_tahun ?? 0);
                $sTer = (int) ($sr->terpenuhi_cnt ?? 0);
                $sMenMgr = (int) ($sr->menunggu_manager_cnt ?? 0);
                $sMen = (int) ($sr->menunggu_cnt ?? 0);
                $sRev = (int) ($sr->revisi_cnt ?? 0);
                $sBel = (int) ($sr->belum_upload_cnt ?? 0);
                $sPen = (int) ($sr->belum_selesai ?? 0);
                $spiTotalTahun += $sTot;
                $spiTerpenuhi += $sTer;
                $spiMenungguManager += $sMenMgr;
                $spiMenunggu += $sMen;
                $spiRevisi += $sRev;
                $spiBelumUpload += $sBel;
                $spiPending += $sPen;
                $unitSpiPending[$sUid] = $sPen;
            }

            $spiWarnParts = [];
            if ($isSpiManagerValidator && $spiMenungguManager > 0) {
                $spiWarnParts[] = "{$spiMenungguManager} menunggu verifikasi Manager";
            }
            if ($spiRevisi > 0) {
                $spiWarnParts[] = "{$spiRevisi} perlu revisi";
            }
            if ($spiBelumUpload > 0) {
                $spiWarnParts[] = "{$spiBelumUpload} belum upload";
            }
            $spiSubWarn = !empty($spiWarnParts)
                ? implode(' • ', $spiWarnParts)
                : 'Belum upload / perlu revisi';

            $pendingStatusesForQ = $isSpiManagerValidator
                ? ['belum_upload', 'revisi', 'menunggu_verifikasi_manager']
                : ['belum_upload', 'revisi'];

            $spiQuarters = ($spiPending > 0 && !empty($unitIds) && Schema::hasTable('tbl_spi_audits'))
                ? $sortQuarters(
                    DB::table('tbl_spi_audits')
                        ->whereIn('unit_id', $unitIds)
                        ->where('tahun', $tahun)
                        ->whereIn('status_verifikasi', $pendingStatusesForQ)
                        ->distinct()
                        ->pluck('quarter')
                        ->all()
                )
                : [];

            $tanggungan['audit_spi'] = [
                'label'            => 'Audit SPI',
                'icon'             => 'bi-clipboard-check',
                'cadence'          => !empty($spiQuarters) ? ('Triwulanan • ' . implode(', ', $spiQuarters)) : 'Triwulanan',
                'quarters'         => $spiQuarters,
                'url'              => $spiPending > 0
                    ? route('audit-spi.index', ['tahun' => $tahun, 'quarter' => 'all', 'status_verifikasi' => 'perlu_tl'])
                    : route('audit-spi.index', ['tahun' => $tahun]),
                'pending'          => $spiPending,
                'menunggu_manager' => $spiMenungguManager,
                'revisi_count'     => $spiRevisi,
                'belum_upload'     => $spiBelumUpload,
                'total'            => $spiTotalTahun,
                'is_empty'         => false,
                'sub_ok'           => 'Tidak ada temuan tertunda',
                'sub_warn'      => $spiSubWarn,
            ];
        }

        // 4. Breakdown per Unit Binaan (0 query tambahan — dibangun dari hasil query di atas)
        $isMultiUnit = $user->hasMultipleUnits();
        $byUnit = [];
        $unitDenganIndikator = 0;
        $unitLengkapIsi = 0;
        $unitBelumLengkap = 0;
        $totalSiapValidasi = 0;
        $totalTanggunganAll = 0;

        foreach ($unitIds as $uid) {
            $uidInt = (int) $uid;
            $uName = (string) ($unitsMap[$uidInt]['nama_unit'] ?? ('Unit #' . $uidInt));
            $uIndTotal = (int) ($unitIndikatorTotal[$uidInt] ?? 0);
            $uPengDone = (int) ($unitPengisianDone[$uidInt] ?? 0);
            $uPengPct = $uIndTotal > 0 ? (int) round(($uPengDone / $uIndTotal) * 100) : null;

            if ($uIndTotal === 0) {
                $uPengStatus = 'kosong';
            } elseif ($uPengDone >= $uIndTotal) {
                $uPengStatus = 'lengkap';
                $unitDenganIndikator++;
                $unitLengkapIsi++;
            } elseif ($uPengDone > 0) {
                $uPengStatus = 'sebagian';
                $unitDenganIndikator++;
                $unitBelumLengkap++;
            } else {
                $uPengStatus = 'belum';
                $unitDenganIndikator++;
                $unitBelumLengkap++;
            }

            $uValDone = (int) ($unitValidasiDone[$uidInt] ?? 0);
            $uSiapVal = $canValidasi ? max(0, $uPengDone - $uValDone) : 0;
            $uAnaDone = (int) ($unitAnalisaDone[$uidInt] ?? 0);
            $uSpmTotal = (int) ($unitSpmTotal[$uidInt] ?? 0);
            $uSpmDone = (int) ($unitSpmDone[$uidInt] ?? 0);

            $uPdsaPen = (int) ($unitPdsaPending[$uidInt] ?? 0);
            $uIkpPen = (int) ($unitIkpPending[$uidInt] ?? 0);
            $uRisTot = (int) ($unitRisikoTotal[$uidInt] ?? 0);
            $uRisPen = (int) ($unitRisikoPending[$uidInt] ?? 0);
            $uSpiPen = (int) ($unitSpiPending[$uidInt] ?? 0);
            $uTotTang = $uPdsaPen + $uIkpPen + $uRisPen + $uSpiPen;

            $totalSiapValidasi += $uSiapVal;
            $totalTanggunganAll += $uTotTang;

            $byUnit[] = [
                'unit_id'          => $uidInt,
                'nama_unit'        => $uName,
                'indikator_total'  => $uIndTotal,
                'pengisian_done'   => $uPengDone,
                'pengisian_pct'    => $uPengPct,
                'pengisian_status' => $uPengStatus,
                'validasi_done'    => $uValDone,
                'siap_validasi'    => $uSiapVal,
                'analisa_done'     => $uAnaDone,
                'spm_total'        => $uSpmTotal,
                'spm_done'         => $uSpmDone,
                'pdsa_pending'     => $uPdsaPen,
                'ikp_pending'      => $uIkpPen,
                'risiko_total'     => $uRisTot,
                'risiko_pending'   => $uRisPen,
                'spi_pending'      => $uSpiPen,
                'total_tanggungan' => $uTotTang,
                'urls'             => [
                    'pengisian' => route('laporan-analis.index', ['tahun' => $tahun, 'bulan' => $bulan, 'unit_id' => $uidInt]),
                    'validasi'  => route('laporan-validator.index', ['tahun' => $tahun, 'bulan' => $bulan, 'unit_id' => $uidInt]),
                    'analisa'   => route('analisa-data.index', ['tahun' => $tahun, 'bulan' => $bulan, 'unit_id' => $uidInt]),
                    'spm'       => $user->hasPermission('laporan_spm')
                        ? route('laporan-spm.index', ['tahun' => $tahun, 'bulan' => $bulan, 'unit_id' => $uidInt])
                        : route('analisa-spm.index', ['tahun' => $tahun, 'bulan' => $bulan, 'unit_id' => $uidInt]),
                    'grafik'    => route('dashboard.indikator-mutu', ['tahun' => $tahun, 'unit_id' => $uidInt]),
                ],
            ];
        }

        // Urutkan prioritas himbauan:
        // 1. Unit dengan indikator_total > 0 di atas (pengisian_pct ASC), unit 0 indikator di bawah
        // 2. total_tanggungan DESC
        // 3. nama_unit ASC
        usort($byUnit, static function (array $a, array $b): int {
            $aHasInd = $a['indikator_total'] > 0 ? 0 : 1;
            $bHasInd = $b['indikator_total'] > 0 ? 0 : 1;
            if ($aHasInd !== $bHasInd) {
                return $aHasInd <=> $bHasInd;
            }
            if ($aHasInd === 0 && $a['pengisian_pct'] !== $b['pengisian_pct']) {
                return (int) $a['pengisian_pct'] <=> (int) $b['pengisian_pct'];
            }
            if ($a['total_tanggungan'] !== $b['total_tanggungan']) {
                return $b['total_tanggungan'] <=> $a['total_tanggungan'];
            }
            return strcasecmp($a['nama_unit'], $b['nama_unit']);
        });

        $multiUnitKpi = [
            'unit_total'            => count($byUnit),
            'unit_dengan_indikator' => $unitDenganIndikator,
            'unit_lengkap_isi'      => $unitLengkapIsi,
            'unit_belum_lengkap'    => $unitBelumLengkap,
            'total_siap_validasi'   => $totalSiapValidasi,
            'total_tanggungan'      => $totalTanggunganAll,
            'has_any_spm'           => $totalSpm > 0,
        ];

        // 5. Data tambahan khusus Dashboard 4 Kuadran Manager/Validator (0 overhead bagi Koordinator/Staff)
        $isManagerQuadrant = $canValidasi;
        $ikpOverview = null;
        $ikpRecentList = [];
        $pdsaActionList = [];
        $indikatorByCategory = [];
        $risikoOverview = null;

        if ($isManagerQuadrant) {
            // 5a. IKP Overview + Daftar Ringkas maks. 5 IKP terbaru unit binaan (1 batch query, bebas N+1)
            if ($user->hasPermission('ikp')) {
                $ikpOverview = app(IkpDashboardService::class)->ringkasan($tahun, $bulan, $unitIds);

                if (!empty($unitIds) && Schema::hasTable('tbl_ikp')) {
                    $ikpStatusLabels = [
                        Ikp::STATUS_DRAFT => 'Draf',
                        Ikp::STATUS_DILAPORKAN => 'Dilaporkan',
                        Ikp::STATUS_INVESTIGASI => 'Investigasi',
                        Ikp::STATUS_DITUGASKAN => 'Ditugaskan',
                        Ikp::STATUS_SELESAI => 'Selesai',
                    ];

                    $recentIkpRows = Ikp::query()
                        ->select([
                            'id',
                            'unit_id',
                            'tgl_waktu_insiden',
                            'insiden',
                            'jenis_insiden_kode',
                            'grade_risiko',
                            'grade_label_snapshot',
                            'grade_warna_snapshot',
                            'status_laporan',
                        ])
                        ->with([
                            'unit:id,nama_unit',
                            'jenisInsiden:kode,nama',
                            'gradeRisiko:grade,label,warna_hex',
                        ])
                        ->whereIn('unit_id', $unitIds)
                        ->whereRaw('EXTRACT(YEAR FROM tgl_waktu_insiden) = ?', [$tahun])
                        ->orderByDesc('tgl_waktu_insiden')
                        ->orderByDesc('id')
                        ->limit(5)
                        ->get();

                    foreach ($recentIkpRows as $rIkp) {
                        $gradeCode = strtoupper((string) ($rIkp->grade_risiko ?? ''));
                        $gradeLabel = $rIkp->resolvedGradeLabel('Belum Grade');
                        $gradeHex = $rIkp->resolvedGradeHex('#64748b');
                        $stKey = (string) ($rIkp->status_laporan ?? 'dilaporkan');
                        $ikpRecentList[] = [
                            'id'            => (int) $rIkp->id,
                            'nomor'         => $rIkp->nomorLaporan(),
                            'tanggal'       => $rIkp->tgl_waktu_insiden ? $rIkp->tgl_waktu_insiden->format('d/m/Y') : '-',
                            'unit'          => (string) ($rIkp->unit->nama_unit ?? '-'),
                            'jenis'         => (string) ($rIkp->jenis_insiden_kode ?? '-'),
                            'ringkas'       => (string) ($rIkp->insiden ?? '-'),
                            'grade_code'    => $gradeCode,
                            'grade_label'   => $gradeLabel,
                            'grade_hex'     => $gradeHex,
                            'status_key'    => $stKey,
                            'status_label'  => $ikpStatusLabels[$stKey] ?? ucfirst($stKey),
                            'show_url'      => route('ikp.show', $rIkp->id),
                            'pdf_url'       => route('ikp.pdf', $rIkp->id),
                        ];
                    }
                }
            }

            // 5a2. Daftar Ringkas maks. 5 PDSA aktif non-approved unit binaan (1 batch query, bebas N+1)
            if ($user->hasPermission('pdsa') && !empty($unitIds) && Schema::hasTable('tbl_pdsa_assignments')) {
                $pdsaStatusMeta = [
                    'revised'   => ['label' => 'Perlu Revisi', 'color' => 'danger', 'action' => 'Perbaiki'],
                    'assigned'  => ['label' => 'Perlu Diisi', 'color' => 'warning', 'action' => 'Isi PDSA'],
                    'proses'    => ['label' => 'Draf', 'color' => 'primary', 'action' => 'Edit PDSA'],
                    'submitted' => ['label' => 'Menunggu Review', 'color' => 'info', 'action' => 'Edit PDSA'],
                ];

                $recentPdsaRows = DB::table('tbl_pdsa_assignments as a')
                    ->leftJoin('tbl_indikator as i', 'i.id', '=', 'a.indikator_id')
                    ->leftJoin('tbl_unit as u', 'u.id', '=', 'a.unit_id')
                    ->whereIn('a.unit_id', $unitIds)
                    ->where('a.tahun', $tahun)
                    ->whereIn('a.status_pdsa', ['revised', 'assigned', 'proses', 'submitted'])
                    ->select([
                        'a.id',
                        'a.unit_id',
                        'a.quarter',
                        'a.tahun',
                        'a.status_pdsa',
                        'a.deadline',
                        'i.nama_indikator',
                        'u.nama_unit',
                    ])
                    ->orderByRaw("
                        CASE
                            WHEN a.status_pdsa = 'revised' THEN 1
                            WHEN a.status_pdsa = 'assigned' THEN 2
                            WHEN a.status_pdsa = 'proses' THEN 3
                            WHEN a.status_pdsa = 'submitted' THEN 4
                            ELSE 5
                        END ASC
                    ")
                    ->orderByRaw('a.deadline ASC NULLS LAST')
                    ->orderByDesc('a.id')
                    ->limit(5)
                    ->get();

                foreach ($recentPdsaRows as $rp) {
                    $st = (string) $rp->status_pdsa;
                    $meta = $pdsaStatusMeta[$st] ?? ['label' => ucfirst($st), 'color' => 'secondary', 'action' => 'Edit PDSA'];
                    $actionUrl = ($st === 'assigned')
                        ? route('pdsa.submit.form', $rp->id)
                        : route('pdsa.edit', $rp->id);
                    $pdsaActionList[] = [
                        'id'           => (int) $rp->id,
                        'indikator'    => (string) ($rp->nama_indikator ?? 'Indikator Mutu'),
                        'unit'         => (string) ($rp->nama_unit ?? '-'),
                        'quarter'      => (string) ($rp->quarter ?? '-'),
                        'tahun'        => (int) $rp->tahun,
                        'status_key'   => $st,
                        'status_label' => $meta['label'],
                        'status_color' => $meta['color'],
                        'action_label' => $meta['action'],
                        'action_url'   => $actionUrl,
                    ];
                }
            }

            // 5b. Ringkasan Indikator per Kategori (0 query baru — hitung di PHP)
            $catFilledCounts = array_fill_keys(self::CATEGORY_PRIORITY, 0);
            foreach ($activeIndikatorRows as $indRow) {
                $ck = $indRow['kategori_key'] ?? null;
                if ($ck !== null && isset($catFilledCounts[$ck]) && isset($filledLookup[$indRow['id']])) {
                    $catFilledCounts[$ck]++;
                }
            }
            $catFilledCounts['spm'] = $spmTerisi;

            $catStyleMeta = [
                'imn'               => ['label' => 'INM', 'class' => 'cat-tone-imn', 'bg' => '#fff1f3', 'border' => '#fecdd6', 'track' => '#fbd0d9', 'bar' => '#e63757', 'text' => '#be123c'],
                'imprs'             => ['label' => 'IMP-RS', 'class' => 'cat-tone-imprs', 'bg' => '#f0fdf4', 'border' => '#bbf7d0', 'track' => '#d1fae5', 'bar' => '#198754', 'text' => '#15803d'],
                'unit'              => ['label' => 'IMP-Unit', 'class' => 'cat-tone-unit', 'bg' => '#f8fafc', 'border' => '#e2e8f0', 'track' => '#e2e8f0', 'bar' => '#6c757d', 'text' => '#475569'],
                'kontrak_klinis'    => ['label' => 'Mutu Kontrak Klinis', 'class' => 'cat-tone-mkk', 'bg' => '#ecfeff', 'border' => '#a5f3fc', 'track' => '#cffafe', 'bar' => '#0dcaf0', 'text' => '#0e7490'],
                'kontrak_manajemen' => ['label' => 'Mutu Kontrak Manajemen', 'class' => 'cat-tone-mkm', 'bg' => '#f5f3ff', 'border' => '#ddd6fe', 'track' => '#e9d5ff', 'bar' => '#6f42c1', 'text' => '#5b21b6'],
                'mutu_unit'         => ['label' => 'Mutu Unit', 'class' => 'cat-tone-mutu-unit', 'bg' => '#eff6ff', 'border' => '#bfdbfe', 'track' => '#dbeafe', 'bar' => '#0d6efd', 'text' => '#1d4ed8'],
                'spm'               => ['label' => 'SPM', 'class' => 'cat-tone-spm', 'bg' => '#fff7ed', 'border' => '#fed7aa', 'track' => '#ffedd5', 'bar' => '#fd7e14', 'text' => '#c2410c'],
            ];

            foreach (self::CATEGORY_PRIORITY as $ck) {
                $cTotal = (int) ($categoryCounts[$ck] ?? 0);
                if ($cTotal <= 0) {
                    continue;
                }
                $cTerisi = (int) ($catFilledCounts[$ck] ?? 0);
                $meta = $catStyleMeta[$ck];
                $indikatorByCategory[] = [
                    'key'         => $ck,
                    'label'       => $meta['label'],
                    'terisi'      => $cTerisi,
                    'total'       => $cTotal,
                    'pct'         => (int) round(($cTerisi / $cTotal) * 100),
                    'color_class' => $meta['class'],
                    'bg'          => $meta['bg'],
                    'border'      => $meta['border'],
                    'track'       => $meta['track'],
                    'bar'         => $meta['bar'],
                    'text'        => $meta['text'],
                ];
            }

            // 5c. Risiko & Audit SPI Overview untuk unit binaan (+ hitungan terpisah Risiko Tingkat RS Read-Only)
            $usulanPending = 0;
            $risikoTingkatRsTotal = 0;
            if ($user->hasPermission('manajemen_risiko') && !empty($unitIds) && Schema::hasTable('tbl_risk_proposals')) {
                $usulanPending = (int) DB::table('tbl_risk_proposals')
                    ->whereIn('unit_id', $unitIds)
                    ->where('status_usulan', RiskProposal::STATUS_DIAJUKAN)
                    ->count();
            }
            if ($user->hasPermission('manajemen_risiko') && Schema::hasTable('tbl_risk_registers')) {
                $risikoTingkatRsTotal = (int) DB::table('tbl_risk_registers')
                    ->where('tahun', $tahun)
                    ->where('status_aktif', true)
                    ->where('kategori', RiskRegister::KATEGORI_TINGKAT_RS)
                    ->count();
            }

            $canRisikoPerm = $user->hasPermission('manajemen_risiko');
            $canSpiPerm = $user->hasPermission('audit_spi');
            $unitTanggunganRisikoSpi = [];
            foreach ($byUnit as $uItem) {
                $rPen = $canRisikoPerm ? (int) ($uItem['risiko_pending'] ?? 0) : 0;
                $sPen = $canSpiPerm ? (int) ($uItem['spi_pending'] ?? 0) : 0;
                if ($rPen > 0 || $sPen > 0) {
                    $uidInt = (int) $uItem['unit_id'];
                    $risikoUrl = route('manajemen-risiko.index', [
                        'tab'           => 'pemantauan',
                        'tahun'         => $tahun,
                        'bulan'         => $bulan,
                        'status_pantau' => 'belum',
                        'unit_id'       => $uidInt,
                    ]);
                    $spiUrl = route('audit-spi.index', [
                        'tahun'             => $tahun,
                        'quarter'           => 'all',
                        'status_verifikasi' => 'perlu_tl',
                        'unit_id'           => $uidInt,
                    ]);
                    $unitTanggunganRisikoSpi[] = [
                        'unit_id'        => $uidInt,
                        'nama_unit'      => $uItem['nama_unit'],
                        'risiko_pending' => $rPen,
                        'spi_pending'    => $sPen,
                        'risiko_url'     => $risikoUrl,
                        'spi_url'        => $spiUrl,
                        'primary_url'    => $rPen > 0 ? $risikoUrl : $spiUrl,
                    ];
                }
            }

            $risikoOverview = [
                'risiko_aktif'          => $totalRisiko,
                'risiko_tingkat_rs'     => $risikoTingkatRsTotal,
                'terpantau'             => $sudahPantau,
                'belum_pantau'          => $belumPantau,
                'persen_pantau'         => $totalRisiko > 0 ? (int) round(($sudahPantau / $totalRisiko) * 100) : 0,
                'ada_kejadian'          => $adaKejadianCount,
                'usulan_pending'        => $usulanPending,
                'quarter'               => 'Q' . $quarterNum,
                'spi_total'             => $spiTotalTahun,
                'spi_terpenuhi'         => $spiTerpenuhi,
                'spi_menunggu_manager'  => $spiMenungguManager,
                'spi_menunggu'          => $spiMenunggu,
                'spi_revisi'            => $spiRevisi,
                'spi_belum_upload'      => $spiBelumUpload,
                'spi_pending'           => $spiPending,
                'spi_persen'            => $spiTotalTahun > 0 ? (int) round(($spiTerpenuhi / $spiTotalTahun) * 100) : 0,
                'unit_tanggungan'       => $unitTanggunganRisikoSpi,
            ];
        }

        return [
            'is_manager_quadrant'   => $isManagerQuadrant,
            'ikp_overview'          => $ikpOverview,
            'ikp_recent_list'       => $ikpRecentList,
            'pdsa_action_list'      => $pdsaActionList,
            'indikator_by_category' => $indikatorByCategory,
            'risiko_overview'       => $risikoOverview,
            'is_multi_unit'         => $isMultiUnit,
            'by_unit'              => $byUnit,
            'multi_unit_kpi'       => $multiUnitKpi,
            'unit_names'           => $unitNames,
            'subtitle'             => $subtitle,
            'subtitle_full'        => $subtitleFull,
            'periode'              => [
                'id'             => $periodeId,
                'nama_periode'   => $periodeNama,
                'tahun'          => $tahun,
                'bulan'          => $bulan,
                'bulan_label'    => $bulanLabel,
                'triwulan_label' => $triwulanLabel,
                'is_non_aktif'   => $isPeriodeNonAktif,
                'is_closed'      => $isMonthClosed,
            ],
            'category_counts'      => $categoryCounts,
            'total_all_categories' => $totalAllCategories,
            'auto_default_type'    => $autoDefaultType,
            'mutu'                 => [
                'total_indikator'         => $totalIndikator,
                'kategori_ringkas'        => $kategoriRingkas,
                'pengisian_done'          => $pengisianDone,
                'pengisian_pct'           => $totalIndikator > 0 ? (int) round(($pengisianDone / $totalIndikator) * 100) : 0,
                'validasi_done'           => $validasiDone,
                'validasi_pct'            => $totalIndikator > 0 ? (int) round(($validasiDone / $totalIndikator) * 100) : 0,
                'analisa_done'            => $analisaDone,
                'analisa_pct'             => $totalIndikator > 0 ? (int) round(($analisaDone / $totalIndikator) * 100) : 0,
                'spm_total'               => $totalSpm,
                'spm_terisi'              => $spmTerisi,
                'spm_pct'                 => $totalSpm > 0 ? (int) round(($spmTerisi / $totalSpm) * 100) : 0,
                'spm_url'                 => $user->hasPermission('laporan_spm')
                    ? route('laporan-spm.index', ['tahun' => $tahun, 'bulan' => $bulan])
                    : route('analisa-spm.index', ['tahun' => $tahun, 'bulan' => $bulan]),
                'indikator_preview'       => $indikatorPreview,
                'indikator_preview_total' => $indikatorPreviewTotal,
            ],
            'tanggungan'           => $tanggungan,
        ];
    }
}
