<?php

namespace App\Services\Budaya;

use App\Models\Budaya\BudayaDimensi;
use App\Models\Budaya\BudayaSurvei;
use App\Models\Budaya\BudayaSurveiDimensi;
use App\Models\Budaya\BudayaSurveiSub;
use App\Models\Budaya\BudayaThreshold;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Layanan analitik & rolling 3 tahun Budaya Keselamatan Pasien.
 */
class BudayaKeselamatanService
{
    public const THRESHOLD_CACHE_KEY = 'budaya_threshold_config';
    public const THRESHOLD_CACHE_TTL = 1800;

    /** @var array<string, mixed>|null */
    private static ?array $thresholdMemo = null;

    /**
     * Ambil pengaturan ambang batas warna & status Budaya Keselamatan (ter-cache).
     *
     * @return array{
     *   batas_tinggi:float,
     *   batas_rendah:float,
     *   label_tinggi:string,
     *   label_rendah:string,
     *   label_fokus:string,
     *   warna_tinggi:string,
     *   warna_rendah:string,
     *   warna_fokus:string
     * }
     */
    public function getThresholds(): array
    {
        if (self::$thresholdMemo !== null) {
            return self::$thresholdMemo;
        }

        return self::$thresholdMemo = Cache::remember(self::THRESHOLD_CACHE_KEY, self::THRESHOLD_CACHE_TTL, function (): array {
            $defaults = [
                'batas_tinggi' => 75.0,
                'batas_rendah' => 60.0,
                'label_tinggi' => 'Budaya Tinggi',
                'label_rendah' => 'Budaya Rendah',
                'label_fokus' => 'Fokus Perbaikan',
                'warna_tinggi' => '#007774',
                'warna_rendah' => '#eab308',
                'warna_fokus' => '#ef4444',
            ];

            if (!Schema::hasTable('tbl_budaya_threshold')) {
                return $defaults;
            }

            $row = BudayaThreshold::query()->orderBy('id')->first();
            if (!$row) {
                return $defaults;
            }

            return [
                'batas_tinggi' => (float) ($row->batas_tinggi ?? $defaults['batas_tinggi']),
                'batas_rendah' => (float) ($row->batas_rendah ?? $defaults['batas_rendah']),
                'label_tinggi' => trim((string) ($row->label_tinggi ?: $defaults['label_tinggi'])),
                'label_rendah' => trim((string) ($row->label_rendah ?: $defaults['label_rendah'])),
                'label_fokus' => trim((string) ($row->label_fokus ?: $defaults['label_fokus'])),
                'warna_tinggi' => trim((string) ($row->warna_tinggi ?: $defaults['warna_tinggi'])),
                'warna_rendah' => trim((string) ($row->warna_rendah ?: $defaults['warna_rendah'])),
                'warna_fokus' => trim((string) ($row->warna_fokus ?: $defaults['warna_fokus'])),
            ];
        });
    }

    /**
     * Hapus cache pengaturan ambang batas Budaya Keselamatan setelah diperbarui.
     */
    public static function clearThresholdCache(): void
    {
        self::$thresholdMemo = null;
        Cache::forget(self::THRESHOLD_CACHE_KEY);
    }
    /**
     * Ambil data ringkasan rolling N tahun terakhir (default 3 tahun) untuk kartu Dashboard Utama.
     * Ketika tahun baru (misal 2027) diinput, otomatis bergeser ke 3 tahun terbaru tanpa menghapus data lama.
     *
     * @return array<string, mixed>
     */
    public function rollingDashboard(int $limit = 3): array
    {
        $latestYears = BudayaSurvei::query()
            ->orderByDesc('tahun')
            ->limit($limit)
            ->pluck('tahun')
            ->sort()
            ->values()
            ->all();

        return $this->buildPayload($latestYears);
    }

    /**
     * Ambil data analitik lintas tahun fleksibel (3 Tahun, 5 Tahun, Semua, atau Custom Multi-Tahun) untuk Renstra.
     *
     * @param  array<int, int>|null  $selectedYears
     * @return array<string, mixed>
     */
    public function analitik(?array $selectedYears = null, string $preset = '3y'): array
    {
        $allYears = BudayaSurvei::query()
            ->orderBy('tahun')
            ->pluck('tahun')
            ->map(fn ($y) => (int) $y)
            ->values()
            ->all();

        if (!empty($selectedYears)) {
            $clean = array_values(array_intersect($allYears, array_map('intval', $selectedYears)));
            sort($clean);
            $years = $clean;
        } else {
            $years = match ($preset) {
                '5y' => array_slice($allYears, -5),
                'all' => $allYears,
                default => array_slice($allYears, -3),
            };
        }

        $payload = $this->buildPayload($years);
        $payload['all_years'] = $allYears;

        return $payload;
    }

    /**
     * @param  array<int, int>  $years
     * @return array<string, mixed>
     */
    private function buildPayload(array $years): array
    {
        $surveis = empty($years)
            ? collect()
            : BudayaSurvei::query()->whereIn('tahun', $years)->orderBy('tahun')->get()->keyBy('tahun');

        $surveiIds = $surveis->pluck('id')->all();

        $dimScores = empty($surveiIds)
            ? collect()
            : BudayaSurveiDimensi::query()
                ->whereIn('survei_id', $surveiIds)
                ->get()
                ->groupBy('dimensi_id');

        $subScores = empty($surveiIds)
            ? collect()
            : BudayaSurveiSub::query()
                ->whereIn('survei_id', $surveiIds)
                ->get()
                ->groupBy('sub_indikator_id');

        // Integritas data historis: dimensi / sub-indikator yang sudah dinonaktifkan tetap tampil
        // jika memiliki skor/catatan pada tahun survei yang sedang ditampilkan.
        $dimIdsWithData = $dimScores
            ->filter(fn ($rows) => $rows->contains(fn ($r) => $r->skor !== null || trim((string) ($r->catatan ?? '')) !== ''))
            ->keys()
            ->map(fn ($id) => (int) $id)
            ->all();

        $subIdsWithData = $subScores
            ->filter(fn ($rows) => $rows->contains(fn ($r) => $r->skor !== null))
            ->keys()
            ->map(fn ($id) => (int) $id)
            ->all();

        if (!empty($subIdsWithData)) {
            $parentDimIdsFromSubs = \App\Models\Budaya\BudayaSubIndikator::query()
                ->whereIn('id', $subIdsWithData)
                ->pluck('dimensi_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $dimIdsWithData = array_values(array_unique(array_merge($dimIdsWithData, $parentDimIdsFromSubs)));
        }

        $dimensis = BudayaDimensi::query()
            ->where(function ($q) use ($dimIdsWithData) {
                $q->where('is_aktif', true);
                if (!empty($dimIdsWithData)) {
                    $q->orWhereIn('id', $dimIdsWithData);
                }
            })
            ->with(['subIndikator' => function ($q) use ($subIdsWithData) {
                $q->where(function ($sq) use ($subIdsWithData) {
                    $sq->where('is_aktif', true);
                    if (!empty($subIdsWithData)) {
                        $sq->orWhereIn('id', $subIdsWithData);
                    }
                })->orderBy('urutan')->orderBy('id');
            }])
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $surveiIdToYear = $surveis->mapWithKeys(fn ($s) => [$s->id => (int) $s->tahun])->all();
        $surveiIdsByYear = $surveis->mapWithKeys(fn ($s) => [(int) $s->tahun => (int) $s->id])->all();

        $dimensiList = [];
        $yearTotals = array_fill_keys($years, 0.0);
        $yearCounts = array_fill_keys($years, 0);

        foreach ($dimensis as $dim) {
            $scoresByYear = [];
            $catatanByYear = [];
            foreach ($years as $y) {
                $scoresByYear[$y] = null;
                $catatanByYear[$y] = null;
            }
            foreach ($dimScores->get($dim->id, collect()) as $row) {
                $y = $surveiIdToYear[$row->survei_id] ?? null;
                if ($y !== null && array_key_exists($y, $scoresByYear)) {
                    if ($row->skor !== null) {
                        $val = round((float) $row->skor, 2);
                        $scoresByYear[$y] = $val;
                        $yearTotals[$y] += $val;
                        $yearCounts[$y]++;
                    }
                    $cat = trim((string) ($row->catatan ?? ''));
                    $catatanByYear[$y] = $cat !== '' ? $cat : null;
                }
            }

            $subsList = [];
            foreach ($dim->subIndikator as $sub) {
                $subByYear = [];
                foreach ($years as $y) {
                    $subByYear[$y] = null;
                }
                foreach ($subScores->get($sub->id, collect()) as $sRow) {
                    $y = $surveiIdToYear[$sRow->survei_id] ?? null;
                    if ($y !== null && array_key_exists($y, $subByYear) && $sRow->skor !== null) {
                        $subByYear[$y] = round((float) $sRow->skor, 2);
                    }
                }
                $latestVal = !empty($years) ? $subByYear[end($years)] : null;
                $prevVal = count($years) >= 2 ? $subByYear[$years[count($years) - 2]] : null;
                $delta = ($latestVal !== null && $prevVal !== null) ? round($latestVal - $prevVal, 2) : null;

                $subsList[] = [
                    'id' => $sub->id,
                    'kode' => $sub->kode,
                    'nama' => $sub->nama,
                    'scores' => $subByYear,
                    'latest' => $latestVal,
                    'delta' => $delta,
                ];
            }

            $latestDim = !empty($years) ? $scoresByYear[end($years)] : null;
            $prevDim = count($years) >= 2 ? $scoresByYear[$years[count($years) - 2]] : null;
            $dimDelta = ($latestDim !== null && $prevDim !== null) ? round($latestDim - $prevDim, 2) : null;

            $latestYear = !empty($years) ? (int) end($years) : null;
            $latestCatatan = $latestYear !== null ? ($catatanByYear[$latestYear] ?? null) : null;
            $latestCatatanYear = $latestCatatan !== null ? $latestYear : null;
            if ($latestCatatan === null && !empty($years)) {
                foreach (array_reverse($years) as $yrCheck) {
                    if (!empty($catatanByYear[$yrCheck])) {
                        $latestCatatan = $catatanByYear[$yrCheck];
                        $latestCatatanYear = (int) $yrCheck;
                        break;
                    }
                }
            }

            $dimensiList[] = [
                'id' => $dim->id,
                'kode' => $dim->kode,
                'nama' => $dim->nama,
                'nama_singkat' => $dim->nama_singkat,
                'deskripsi' => $dim->deskripsi,
                'scores' => $scoresByYear,
                'latest' => $latestDim,
                'delta' => $dimDelta,
                'catatan_by_year' => $catatanByYear,
                'latest_catatan' => $latestCatatan,
                'latest_catatan_year' => $latestCatatanYear,
                'subs' => $subsList,
            ];
        }

        // Hitung rata-rata tahunan + delta antar tahun
        $averages = [];
        $prevAvg = null;
        foreach ($years as $y) {
            $avg = $yearCounts[$y] > 0 ? round($yearTotals[$y] / $yearCounts[$y], 2) : 0.0;
            $delta = $prevAvg !== null ? round($avg - $prevAvg, 2) : null;
            $surveiObj = $surveis->get($y);

            $averages[] = [
                'id' => $surveiObj?->id,
                'tahun' => $y,
                'versi_kuesioner' => $surveiObj?->versi_kuesioner,
                'rata_rata' => $avg,
                'delta' => $delta,
                'bulan_pelaksanaan' => $surveiObj?->bulan_pelaksanaan,
                'jumlah_responden' => $surveiObj?->jumlah_responden,
                'catatan_tindak_lanjut' => $surveiObj?->catatan_tindak_lanjut,
            ];
            $prevAvg = $avg;
        }

        return [
            'years' => $years,
            'survei_ids_by_year' => $surveiIdsByYear,
            'averages' => $averages,
            'dimensi' => $dimensiList,
            'thresholds' => $this->getThresholds(),
        ];
    }
}
