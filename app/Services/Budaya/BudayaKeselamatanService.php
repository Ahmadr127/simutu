<?php

namespace App\Services\Budaya;

use App\Models\Budaya\BudayaDimensi;
use App\Models\Budaya\BudayaSurvei;
use App\Models\Budaya\BudayaSurveiDimensi;
use App\Models\Budaya\BudayaSurveiSub;

/**
 * Layanan analitik & rolling 3 tahun Budaya Keselamatan Pasien.
 */
class BudayaKeselamatanService
{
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
        $dimensis = BudayaDimensi::query()
            ->where('is_aktif', true)
            ->with(['subIndikator' => fn ($q) => $q->where('is_aktif', true)->orderBy('urutan')])
            ->orderBy('urutan')
            ->get();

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

        $surveiIdToYear = $surveis->mapWithKeys(fn ($s) => [$s->id => (int) $s->tahun])->all();

        $dimensiList = [];
        $yearTotals = array_fill_keys($years, 0.0);
        $yearCounts = array_fill_keys($years, 0);

        foreach ($dimensis as $dim) {
            $scoresByYear = [];
            foreach ($years as $y) {
                $scoresByYear[$y] = null;
            }
            foreach ($dimScores->get($dim->id, collect()) as $row) {
                $y = $surveiIdToYear[$row->survei_id] ?? null;
                if ($y !== null && array_key_exists($y, $scoresByYear) && $row->skor !== null) {
                    $val = round((float) $row->skor, 2);
                    $scoresByYear[$y] = $val;
                    $yearTotals[$y] += $val;
                    $yearCounts[$y]++;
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

            $dimensiList[] = [
                'id' => $dim->id,
                'kode' => $dim->kode,
                'nama' => $dim->nama,
                'nama_singkat' => $dim->nama_singkat,
                'deskripsi' => $dim->deskripsi,
                'scores' => $scoresByYear,
                'latest' => $latestDim,
                'delta' => $dimDelta,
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
            'averages' => $averages,
            'dimensi' => $dimensiList,
        ];
    }
}
