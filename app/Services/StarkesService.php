<?php

namespace App\Services;

use App\Models\Starkes\StarkesAturan;
use App\Models\Starkes\StarkesBab;
use App\Models\Starkes\StarkesEp;
use App\Models\Starkes\StarkesPenilaian;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StarkesService
{
    public const ATURAN_CACHE_KEY = 'starkes_aturan_config';
    public const ATURAN_CACHE_TTL = 3600;

    /**
     * Ambil konfigurasi ambang batas rapor STARKES (ter-cache).
     *
     * @return array{
     *     id:?int,
     *     batas_hijau:float,
     *     batas_kuning:float,
     *     label_hijau:string,
     *     label_kuning:string,
     *     label_merah:string,
     *     warna_hijau:string,
     *     warna_kuning:string,
     *     warna_merah:string
     * }
     */
    public function getAturan(): array
    {
        return Cache::remember(self::ATURAN_CACHE_KEY, self::ATURAN_CACHE_TTL, function (): array {
            $default = [
                'id'           => null,
                'batas_hijau'  => 90.00,
                'batas_kuning' => 80.00,
                'label_hijau'  => 'Baik',
                'label_kuning' => 'Perlu Pembinaan',
                'label_merah'  => 'Prioritas TL',
                'warna_hijau'  => '#059669',
                'warna_kuning' => '#d97706',
                'warna_merah'  => '#dc2626',
            ];

            if (!Schema::hasTable('tbl_starkes_aturan')) {
                return $default;
            }

            $row = StarkesAturan::query()->orderBy('id')->first();
            if (!$row) {
                return $default;
            }

            return [
                'id'           => (int) $row->id,
                'batas_hijau'  => (float) $row->batas_hijau,
                'batas_kuning' => (float) $row->batas_kuning,
                'label_hijau'  => (string) $row->label_hijau,
                'label_kuning' => (string) $row->label_kuning,
                'label_merah'  => (string) $row->label_merah,
                'warna_hijau'  => $this->normalizeHex($row->warna_hijau ?? null, '#059669'),
                'warna_kuning' => $this->normalizeHex($row->warna_kuning ?? null, '#d97706'),
                'warna_merah'  => $this->normalizeHex($row->warna_merah ?? null, '#dc2626'),
            ];
        });
    }

    public function clearAturanCache(): void
    {
        Cache::forget(self::ATURAN_CACHE_KEY);
    }

    /**
     * Tentukan status warna dan label rapor secara dinamis dari tbl_starkes_aturan.
     *
     * @param  array<string, mixed>|null  $aturan
     * @return array{key:string, label:string, color:string, bg:string, text:string, border:string}
     */
    public function resolveStatus(?float $capaian, int $epTerisi, ?array $aturan = null): array
    {
        $aturan = $aturan ?? $this->getAturan();

        if ($epTerisi <= 0 || $capaian === null) {
            return [
                'key'    => 'belum',
                'label'  => 'Belum Diaudit',
                'color'  => '#94a3b8',
                'bg'     => '#f1f5f9',
                'text'   => '#475569',
                'border' => '#cbd5e1',
            ];
        }

        if ($capaian >= (float) $aturan['batas_hijau']) {
            $hex = $this->normalizeHex($aturan['warna_hijau'] ?? null, '#059669');
            return array_merge(
                ['key' => 'hijau', 'label' => (string) $aturan['label_hijau']],
                $this->buildPaletteFromHex($hex)
            );
        }

        if ($capaian >= (float) $aturan['batas_kuning']) {
            $hex = $this->normalizeHex($aturan['warna_kuning'] ?? null, '#d97706');
            return array_merge(
                ['key' => 'kuning', 'label' => (string) $aturan['label_kuning']],
                $this->buildPaletteFromHex($hex)
            );
        }

        $hex = $this->normalizeHex($aturan['warna_merah'] ?? null, '#dc2626');
        return array_merge(
            ['key' => 'merah', 'label' => (string) $aturan['label_merah']],
            $this->buildPaletteFromHex($hex)
        );
    }

    private function normalizeHex(?string $hex, string $fallback): string
    {
        $val = trim((string) $hex);
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $val)) {
            return strtolower($val);
        }

        return strtolower($fallback);
    }

    /**
     * Turunkan warna background lembut, border, dan teks kontras dari warna utama hex.
     *
     * @return array{color:string, bg:string, text:string, border:string}
     */
    private function buildPaletteFromHex(string $hex): array
    {
        $r = hexdec(substr($hex, 1, 2));
        $g = hexdec(substr($hex, 3, 2));
        $b = hexdec(substr($hex, 5, 2));

        // Pastel background (88% putih + 12% warna utama)
        $bgR = (int) round(255 * 0.88 + $r * 0.12);
        $bgG = (int) round(255 * 0.88 + $g * 0.12);
        $bgB = (int) round(255 * 0.88 + $b * 0.12);

        // Border lembut (62% putih + 38% warna utama)
        $bdR = (int) round(255 * 0.62 + $r * 0.38);
        $bdG = (int) round(255 * 0.62 + $g * 0.38);
        $bdB = (int) round(255 * 0.62 + $b * 0.38);

        // Teks kontras (gelapkan 22% agar warna cerah seperti kuning/lime tetap tajam terbaca)
        $txR = (int) round($r * 0.78);
        $txG = (int) round($g * 0.78);
        $txB = (int) round($b * 0.78);

        return [
            'color'  => $hex,
            'bg'     => sprintf('#%02x%02x%02x', $bgR, $bgG, $bgB),
            'text'   => sprintf('#%02x%02x%02x', $txR, $txG, $txB),
            'border' => sprintf('#%02x%02x%02x', $bdR, $bdG, $bdB),
        ];
    }

    /**
     * Daftar seluruh periode dari tbl_periode (urutan terbaru ke lama).
     *
     * @return Collection<int, object>
     */
    public function getPeriodes(): Collection
    {
        if (!Schema::hasTable('tbl_periode')) {
            return collect();
        }

        return DB::table('tbl_periode')
            ->select(['id', 'nama_periode', 'tahun', 'status'])
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Tentukan periode terpilih (default: periode aktif sesuai PeriodeLockService::getActiveYear()).
     */
    public function resolvePeriode(?int $requestedPeriodeId = null): ?object
    {
        $periodes = $this->getPeriodes();
        if ($periodes->isEmpty()) {
            return null;
        }

        if ($requestedPeriodeId) {
            $found = $periodes->firstWhere('id', $requestedPeriodeId);
            if ($found) {
                return $found;
            }
        }

        $activeYear = PeriodeLockService::getActiveYear();

        $activeByStatus = $periodes->first(function ($p) use ($activeYear) {
            return (int) $p->tahun === $activeYear
                && strtolower(trim((string) $p->status)) === 'aktif';
        });
        if ($activeByStatus) {
            return $activeByStatus;
        }

        $anyActive = $periodes->first(fn ($p) => strtolower(trim((string) $p->status)) === 'aktif');
        if ($anyActive) {
            return $anyActive;
        }

        return $periodes->first();
    }

    /**
     * Hitung agregasi rekap per 16 Bab dalam 1 query SQL (zero N+1).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getBabRecap(int $periodeId, ?array $aturan = null): array
    {
        $aturan = $aturan ?? $this->getAturan();

        $rows = DB::table('tbl_starkes_bab as b')
            ->leftJoin('tbl_starkes_ep as e', function ($join) {
                $join->on('e.bab_id', '=', 'b.id')
                    ->where('e.is_aktif', '=', true);
            })
            ->leftJoin('tbl_starkes_penilaian as p', function ($join) use ($periodeId) {
                $join->on('p.ep_id', '=', 'e.id')
                    ->where('p.periode_id', '=', $periodeId);
            })
            ->select([
                'b.id',
                'b.kode',
                'b.nama',
                'b.kelompok',
                'b.urutan',
                'b.is_aktif',
                DB::raw('COUNT(e.id) AS ep_total'),
                DB::raw("COALESCE(SUM(CASE WHEN p.skor = 'TDD' THEN 1 ELSE 0 END), 0) AS ep_tdd"),
                DB::raw("COALESCE(SUM(CASE WHEN p.skor IN ('10', '5', '0') THEN 1 ELSE 0 END), 0) AS ep_terisi"),
                DB::raw("COALESCE(SUM(CASE WHEN p.skor IN ('10', '5', '0') THEN CAST(p.skor AS INTEGER) ELSE 0 END), 0) AS skor_didapat"),
                DB::raw("COALESCE(SUM(CASE WHEN p.skor IN ('5', '0') THEN 1 ELSE 0 END), 0) AS temuan_total"),
                DB::raw("COALESCE(SUM(CASE WHEN p.skor IN ('5', '0') AND p.status_tl = 'selesai' THEN 1 ELSE 0 END), 0) AS temuan_selesai"),
            ])
            ->groupBy('b.id', 'b.kode', 'b.nama', 'b.kelompok', 'b.urutan', 'b.is_aktif')
            ->orderBy('b.urutan')
            ->orderBy('b.id')
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $epTotal = (int) $row->ep_total;
            $epTdd = (int) $row->ep_tdd;
            $epTerisi = (int) $row->ep_terisi;

            // Pertahankan Bab non-aktif jika memiliki penilaian historis di periode terpilih
            if (!$row->is_aktif && $epTerisi === 0 && $epTdd === 0) {
                continue;
            }

            $epAktif = max(0, $epTotal - $epTdd);
            $skorDidapat = (int) $row->skor_didapat;
            $skorMaksimal = $epTerisi * 10;
            $progresPersen = $epAktif > 0 ? round(($epTerisi / $epAktif) * 100, 2) : 0.0;
            $capaianPersen = $epTerisi > 0 ? round(($skorDidapat / $skorMaksimal) * 100, 2) : null;
            $temuanTotal = (int) $row->temuan_total;
            $temuanSelesai = (int) $row->temuan_selesai;
            $temuanOpen = max(0, $temuanTotal - $temuanSelesai);

            $status = $this->resolveStatus($capaianPersen, $epTerisi, $aturan);
            $kelompokStyle = StarkesBab::KELOMPOK_COLORS[$row->kelompok] ?? [
                'bg' => '#f1f5f9', 'text' => '#475569', 'border' => '#cbd5e1',
            ];

            $result[] = [
                'id'              => (int) $row->id,
                'kode'            => (string) $row->kode,
                'nama'            => (string) $row->nama,
                'kelompok'        => (string) $row->kelompok,
                'kelompok_label'  => StarkesBab::KELOMPOK_LABELS[$row->kelompok] ?? (string) $row->kelompok,
                'kelompok_style'  => $kelompokStyle,
                'urutan'          => (int) $row->urutan,
                'is_aktif'        => (bool) $row->is_aktif,
                'ep_total'        => $epTotal,
                'ep_tdd'          => $epTdd,
                'ep_aktif'        => $epAktif,
                'ep_terisi'       => $epTerisi,
                'progres_persen'  => $progresPersen,
                'skor_didapat'    => $skorDidapat,
                'skor_maksimal'   => $skorMaksimal,
                'capaian_persen'  => $capaianPersen,
                'status'          => $status,
                'temuan_total'    => $temuanTotal,
                'temuan_selesai'  => $temuanSelesai,
                'temuan_open'     => $temuanOpen,
            ];
        }

        return $result;
    }

    /**
     * Hitung ringkasan KPI RS dari array rekap per Bab.
     *
     * @param  array<int, array<string, mixed>>  $babRecap
     * @return array<string, mixed>
     */
    public function computeKpiFromRecap(array $babRecap, ?array $aturan = null): array
    {
        $aturan = $aturan ?? $this->getAturan();

        $totalEpTotal = 0;
        $totalEpTdd = 0;
        $totalEpAktif = 0;
        $totalEpTerisi = 0;
        $totalSkorDidapat = 0;
        $totalSkorMaksimal = 0;
        $totalTemuan = 0;
        $totalTemuanSelesai = 0;
        $babSudahDiaudit = 0;

        foreach ($babRecap as $b) {
            $totalEpTotal += $b['ep_total'];
            $totalEpTdd += $b['ep_tdd'];
            $totalEpAktif += $b['ep_aktif'];
            $totalEpTerisi += $b['ep_terisi'];
            $totalSkorDidapat += $b['skor_didapat'];
            $totalSkorMaksimal += $b['skor_maksimal'];
            $totalTemuan += $b['temuan_total'];
            $totalTemuanSelesai += $b['temuan_selesai'];
            if ($b['ep_terisi'] > 0) {
                $babSudahDiaudit++;
            }
        }

        $progresPersen = $totalEpAktif > 0 ? round(($totalEpTerisi / $totalEpAktif) * 100, 2) : 0.0;
        $capaianPersen = $totalEpTerisi > 0 ? round(($totalSkorDidapat / $totalSkorMaksimal) * 100, 2) : null;
        $temuanOpen = max(0, $totalTemuan - $totalTemuanSelesai);
        $tlPersen = $totalTemuan > 0 ? round(($totalTemuanSelesai / $totalTemuan) * 100, 1) : 0.0;

        return [
            'total_bab'           => count($babRecap),
            'bab_sudah_diaudit'   => $babSudahDiaudit,
            'total_ep_total'      => $totalEpTotal,
            'total_ep_tdd'        => $totalEpTdd,
            'total_ep_aktif'      => $totalEpAktif,
            'total_ep_terisi'     => $totalEpTerisi,
            'progres_persen'      => $progresPersen,
            'skor_didapat'        => $totalSkorDidapat,
            'skor_maksimal'       => $totalSkorMaksimal,
            'capaian_persen'      => $capaianPersen,
            'status'              => $this->resolveStatus($capaianPersen, $totalEpTerisi, $aturan),
            'temuan_total'        => $totalTemuan,
            'temuan_selesai'      => $totalTemuanSelesai,
            'temuan_open'         => $temuanOpen,
            'tl_persen'           => $tlPersen,
        ];
    }

    /**
     * Ambil data lengkap untuk Tab 1 Dashboard & Export PDF.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(int $periodeId, ?int $filterBabId = null, ?string $filterStatusTl = null): array
    {
        $aturan = $this->getAturan();
        $babRecap = $this->getBabRecap($periodeId, $aturan);
        $kpi = $this->computeKpiFromRecap($babRecap, $aturan);

        $temuanQuery = StarkesPenilaian::query()
            ->join('tbl_starkes_ep as e', 'e.id', '=', 'tbl_starkes_penilaian.ep_id')
            ->join('tbl_starkes_bab as b', 'b.id', '=', 'e.bab_id')
            ->where('tbl_starkes_penilaian.periode_id', $periodeId)
            ->where('e.is_aktif', true)
            ->whereIn('tbl_starkes_penilaian.skor', ['5', '0'])
            ->select([
                'tbl_starkes_penilaian.*',
                'e.kode_ep',
                'e.elemen_penilaian',
                'e.kode_metode',
                'b.id as bab_id',
                'b.kode as bab_kode',
                'b.nama as bab_nama',
                'b.kelompok as bab_kelompok',
            ])
            ->orderBy('b.urutan')
            ->orderBy('e.urutan')
            ->orderBy('e.id');

        if ($filterBabId) {
            $temuanQuery->where('b.id', $filterBabId);
        }

        if ($filterStatusTl && in_array($filterStatusTl, ['belum', 'proses', 'selesai'], true)) {
            if ($filterStatusTl === 'belum') {
                $temuanQuery->where(function ($q) {
                    $q->where('tbl_starkes_penilaian.status_tl', 'belum')
                        ->orWhereNull('tbl_starkes_penilaian.status_tl')
                        ->orWhere('tbl_starkes_penilaian.status_tl', '');
                });
            } else {
                $temuanQuery->where('tbl_starkes_penilaian.status_tl', $filterStatusTl);
            }
        }

        $temuanList = $temuanQuery->get();

        return [
            'aturan'      => $aturan,
            'kpi'         => $kpi,
            'bab_recap'   => $babRecap,
            'temuan_list' => $temuanList,
        ];
    }

    /**
     * Ambil daftar checklist EP untuk 1 Bab pada Tab 2 (Capaian Standar) tanpa N+1 query.
     *
     * @return Collection<int, object>
     */
    public function getChecklistByBab(
        int $periodeId,
        int $babId,
        ?string $statusFilter = null,
        ?string $search = null
    ): Collection {
        $query = DB::table('tbl_starkes_ep as e')
            ->leftJoin('tbl_starkes_penilaian as p', function ($join) use ($periodeId) {
                $join->on('p.ep_id', '=', 'e.id')
                    ->where('p.periode_id', '=', $periodeId);
            })
            ->leftJoin('users as u', 'u.id', '=', 'p.dinilai_oleh')
            ->where('e.bab_id', $babId)
            ->where('e.is_aktif', true)
            ->select([
                'e.id as ep_id',
                'e.bab_id',
                'e.kode_ep',
                'e.elemen_penilaian',
                'e.kode_metode',
                'e.bukti_regulasi',
                'e.metode_audit',
                'e.opsi_skor',
                'e.urutan',
                'p.id as penilaian_id',
                'p.skor',
                'p.temuan',
                'p.rekomendasi_rtl',
                'p.pic',
                'p.target_selesai',
                'p.status_tl',
                'p.dinilai_at',
                'u.nama_lengkap as penilai_nama',
            ])
            ->orderBy('e.urutan')
            ->orderBy('e.id');

        if ($search !== null && trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('e.kode_ep', 'ILIKE', $term)
                    ->orWhere('e.elemen_penilaian', 'ILIKE', $term)
                    ->orWhere('e.bukti_regulasi', 'ILIKE', $term)
                    ->orWhere('e.metode_audit', 'ILIKE', $term);
            });
        }

        if ($statusFilter === 'belum') {
            $query->where(function ($q) {
                $q->whereNull('p.skor')->orWhere('p.skor', '');
            });
        } elseif ($statusFilter === 'terpenuhi') {
            $query->where('p.skor', '10');
        } elseif ($statusFilter === 'temuan') {
            $query->whereIn('p.skor', ['5', '0']);
        } elseif ($statusFilter === 'tdd') {
            $query->where('p.skor', 'TDD');
        }

        return $query->get();
    }

    /**
     * Ambil ringkasan 1 Bab (untuk pembaruan header secara real-time saat AJAX save).
     *
     * @return array<string, mixed>|null
     */
    public function getBabSummary(int $periodeId, int $babId): ?array
    {
        $recap = $this->getBabRecap($periodeId);
        foreach ($recap as $item) {
            if ((int) $item['id'] === $babId) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Ringkasan ringkas untuk kartu Standar Akreditasi (STARKES) pada Dashboard Overview (/).
     *
     * @return array<string, mixed>
     */
    public function getOverviewSummary(?int $tahun = null): array
    {
        $aturan = $this->getAturan();

        $empty = [
            'periode_id'     => null,
            'periode_tahun'  => $tahun ?? PeriodeLockService::getActiveYear(),
            'ep_aktif'       => 0,
            'ep_terisi'      => 0,
            'progres_persen' => 0.0,
            'capaian_persen' => null,
            'temuan_open'    => 0,
            'temuan_total'   => 0,
            'status'         => $this->resolveStatus(null, 0, $aturan),
        ];

        if (!Schema::hasTable('tbl_starkes_bab') || !Schema::hasTable('tbl_starkes_ep')) {
            return $empty;
        }

        $targetYear = $tahun ?? PeriodeLockService::getActiveYear();
        $periode = DB::table('tbl_periode')
            ->where('tahun', $targetYear)
            ->orderByRaw("CASE WHEN LOWER(TRIM(status)) = 'aktif' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->first(['id', 'tahun', 'nama_periode', 'status']);

        if (!$periode) {
            $periode = $this->resolvePeriode(null);
        }

        if (!$periode) {
            return $empty;
        }

        $row = DB::table('tbl_starkes_ep as e')
            ->join('tbl_starkes_bab as b', 'b.id', '=', 'e.bab_id')
            ->leftJoin('tbl_starkes_penilaian as p', function ($join) use ($periode) {
                $join->on('p.ep_id', '=', 'e.id')
                    ->where('p.periode_id', '=', (int) $periode->id);
            })
            ->where('b.is_aktif', true)
            ->where('e.is_aktif', true)
            ->select([
                DB::raw('COUNT(e.id) AS ep_total'),
                DB::raw("COALESCE(SUM(CASE WHEN p.skor = 'TDD' THEN 1 ELSE 0 END), 0) AS ep_tdd"),
                DB::raw("COALESCE(SUM(CASE WHEN p.skor IN ('10', '5', '0') THEN 1 ELSE 0 END), 0) AS ep_terisi"),
                DB::raw("COALESCE(SUM(CASE WHEN p.skor IN ('10', '5', '0') THEN CAST(p.skor AS INTEGER) ELSE 0 END), 0) AS skor_didapat"),
                DB::raw("COALESCE(SUM(CASE WHEN p.skor IN ('5', '0') THEN 1 ELSE 0 END), 0) AS temuan_total"),
                DB::raw("COALESCE(SUM(CASE WHEN p.skor IN ('5', '0') AND (p.status_tl IS NULL OR p.status_tl <> 'selesai') THEN 1 ELSE 0 END), 0) AS temuan_open"),
            ])
            ->first();

        $epTotal = (int) ($row->ep_total ?? 0);
        $epTdd = (int) ($row->ep_tdd ?? 0);
        $epAktif = max(0, $epTotal - $epTdd);
        $epTerisi = (int) ($row->ep_terisi ?? 0);
        $skorDidapat = (int) ($row->skor_didapat ?? 0);
        $skorMaksimal = $epTerisi * 10;
        $progresPersen = $epAktif > 0 ? round(($epTerisi / $epAktif) * 100, 1) : 0.0;
        $capaianPersen = $epTerisi > 0 ? round(($skorDidapat / $skorMaksimal) * 100, 2) : null;

        return [
            'periode_id'     => (int) $periode->id,
            'periode_tahun'  => (int) $periode->tahun,
            'ep_aktif'       => $epAktif,
            'ep_terisi'      => $epTerisi,
            'progres_persen' => $progresPersen,
            'capaian_persen' => $capaianPersen,
            'temuan_open'    => (int) ($row->temuan_open ?? 0),
            'temuan_total'   => (int) ($row->temuan_total ?? 0),
            'status'         => $this->resolveStatus($capaianPersen, $epTerisi, $aturan),
        ];
    }
}
