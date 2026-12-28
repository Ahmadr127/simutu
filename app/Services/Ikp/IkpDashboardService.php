<?php

namespace App\Services\Ikp;

use App\Models\Ikp\Ikp;
use App\Models\Ikp\IkpGradeRisiko;
use App\Models\Ikp\IkpOpsi;
use App\Services\MasterCacheService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Ringkasan data IKP untuk kartu dashboard utama (Tim Mutu).
 * Seluruh pita risiko dibaca secara dinamis dari tbl_ikp_grade_risiko via MasterCacheService.
 */
class IkpDashboardService
{
    /**
     * @return array{
     *   tahun:int, bulan:?int, total:int,
     *   peta_risiko:array<string,int>, pita_risiko:array<string,int>,
     *   peta_risiko_items:array<int,array{grade:string,label:string,singkatan:string,warna_hex:string,text_color:string,jumlah:int,tindak_lanjut:?string}>,
     *   skp_terkait:int, skp_daftar:array<int,string>,
     *   unit_terkait:int, jenis_insiden:array<int,array{kode:string,nama:string,singkat:string,jumlah:int}>,
     *   bulanan:array<int,array{insiden:int,is_future:bool,status:string}>
     * }
     */
    public function ringkasan(int $tahun, ?int $bulan = null, ?array $unitIds = null): array
    {
        $normalizedUnitIds = $unitIds !== null
            ? array_values(array_unique(array_map('intval', $unitIds)))
            : null;
        $dasar = fn (): Builder => $this->dasar($tahun, $bulan, $normalizedUnitIds);

        // 1. Agregasi total dan Respon Time SLA dalam 1 query
        $agg = $dasar()
            ->selectRaw("
                COUNT(*) AS total,
                SUM(CASE WHEN response_time_category = ? THEN 1 ELSE 0 END) AS rt_lt24,
                SUM(CASE WHEN response_time_category = ? THEN 1 ELSE 0 END) AS rt_2448,
                SUM(CASE WHEN response_time_category = ? THEN 1 ELSE 0 END) AS rt_gt48
            ", [Ikp::RT_LT_24H, Ikp::RT_24_48H, Ikp::RT_GT_48H])
            ->first();

        $total = $agg ? (int) $agg->total : 0;

        // 2. Hitung jumlah insiden per kode unik grade_risiko (selalu menyatu per kode master, tidak pecah karena edit label/warna)
        $gradeRows = $total > 0
            ? $dasar()
                ->whereNotNull('grade_risiko')
                ->selectRaw('grade_risiko, COUNT(*) AS jumlah, MAX(grade_label_snapshot) AS snap_label, MAX(grade_warna_snapshot) AS snap_warna')
                ->groupBy('grade_risiko')
                ->get()
            : collect();

        $allGrades = MasterCacheService::ikpGrades(false);
        $perGradeTotal = [];
        $fallbackMeta = [];
        foreach ($gradeRows as $row) {
            $gKey = (string) $row->grade_risiko;
            $perGradeTotal[$gKey] = (int) $row->jumlah;
            $fallbackMeta[$gKey] = [
                'label' => trim((string) ($row->snap_label ?? '')),
                'warna' => trim((string) ($row->snap_warna ?? '')),
            ];
        }

        $peta = [];
        $petaItems = [];
        $seenGrades = [];

        foreach ($allGrades as $g) {
            $gKey = $g->grade;
            $cnt = (int) ($perGradeTotal[$gKey] ?? 0);
            $seenGrades[$gKey] = true;

            if ($cnt === 0 && $g->is_aktif === false) {
                continue;
            }

            $hex = $g->hexColor('#64748b');
            $peta[$gKey] = $cnt;
            $petaItems[] = [
                'grade' => $gKey,
                'label' => $g->label ?: ucfirst($gKey),
                'singkatan' => $g->shortCode(),
                'warna_hex' => $hex,
                'text_color' => IkpGradeRisiko::contrastForHex($hex),
                'jumlah' => $cnt,
                'tindak_lanjut' => $g->tindak_lanjut,
            ];
        }

        // Sertakan data historis bila ada kode grade di tbl_ikp yang sudah tidak terdaftar di master
        foreach ($perGradeTotal as $gKey => $cnt) {
            if (!isset($seenGrades[$gKey])) {
                $fb = $fallbackMeta[$gKey] ?? [];
                $lbl = ($fb['label'] ?? '') !== '' ? $fb['label'] : ucfirst($gKey);
                $hexRaw = $fb['warna'] ?? '';
                $hex = preg_match('/^#[0-9a-fA-F]{6}$/', $hexRaw) ? strtolower($hexRaw) : '#64748b';
                $peta[$gKey] = $cnt;
                $petaItems[] = [
                    'grade' => $gKey,
                    'label' => $lbl,
                    'singkatan' => strtoupper(mb_substr($lbl, 0, 2)),
                    'warna_hex' => $hex,
                    'text_color' => IkpGradeRisiko::contrastForHex($hex),
                    'jumlah' => $cnt,
                    'tindak_lanjut' => null,
                ];
            }
        }

        $rtLt24 = $agg ? (int) $agg->rt_lt24 : 0;
        $rt2448 = $agg ? (int) $agg->rt_2448 : 0;
        $rtGt48 = $agg ? (int) $agg->rt_gt48 : 0;
        $rtTepatWaktu = $rtLt24 + $rt2448;
        $rtPersenTepatWaktu = $total > 0 ? (int) round(($rtTepatWaktu / $total) * 100) : 0;

        // Sebaran jenis insiden (urutan: Sentinel, KTD, KTC, KNC, KPC) — master opsi dari cache
        $perJenis = $dasar()
            ->selectRaw('jenis_insiden_kode, COUNT(*) AS jumlah')
            ->groupBy('jenis_insiden_kode')
            ->pluck('jumlah', 'jenis_insiden_kode');
        $singkat = config('ikp.jenis_insiden_singkat', []);
        $urutanKode = ['JI-02' => 1, 'JI-01' => 2, 'JI-04' => 3, 'JI-03' => 4, 'JI-05' => 5];
        $jenis = MasterCacheService::ikpOpsiByKelompok(IkpOpsi::JENIS_INSIDEN)
            ->sortBy(fn ($o) => $urutanKode[$o->kode] ?? 99)
            ->map(fn ($o) => [
                'kode' => $o->kode,
                'nama' => $o->nama,
                'singkat' => $singkat[$o->kode] ?? $o->kode,
                'jumlah' => (int) ($perJenis[$o->kode] ?? 0),
            ])->values()->all();

        // Unit terkait (jumlah unit berbeda yang disebut sebagai penyebab)
        $unitTerkait = (int) DB::table('tbl_ikp_opsi_pilihan as p')
            ->join('tbl_ikp as i', 'i.id', '=', 'p.ikp_id')
            ->where('p.field', Ikp::FIELD_UNIT_TERKAIT)
            ->where('i.status_laporan', '!=', Ikp::STATUS_DRAFT)
            ->whereYear('i.tgl_waktu_insiden', $tahun)
            ->when($bulan, fn ($q) => $q->whereMonth('i.tgl_waktu_insiden', $bulan))
            ->when($normalizedUnitIds !== null, fn ($q) => $q->whereIn('i.unit_id', $normalizedUnitIds))
            ->distinct()
            ->count('p.opsi_kode');

        // SKP terkait (hanya tarik kombinasi distinct agar ringan)
        $skpDaftar = $this->skpTerkait(
            $dasar()->select(['skp_kode', 'tipe_insiden_kode', 'sub_tipe_insiden_kode'])->distinct()->get()
        );

        // Status bulanan 12 bulan (tidak terpengaruh filter bulan)
        $perBulan = $this->dasar($tahun, null, $normalizedUnitIds)
            ->selectRaw('EXTRACT(MONTH FROM tgl_waktu_insiden)::int AS bulan, COUNT(*) AS jumlah')
            ->groupByRaw('EXTRACT(MONTH FROM tgl_waktu_insiden)')
            ->pluck('jumlah', 'bulan');
        $nowYear = (int) now()->year;
        $nowMonth = (int) now()->month;
        $bulanan = [];
        for ($m = 1; $m <= 12; $m++) {
            $isFuture = $tahun > $nowYear || ($tahun === $nowYear && $m > $nowMonth);
            $n = $isFuture ? 0 : (int) ($perBulan[$m] ?? 0);
            $bulanan[$m] = [
                'insiden' => $n,
                'is_future' => $isFuture,
                'status' => $isFuture ? 'future' : ($n > 0 ? 'has_incident' : 'good'),
            ];
        }

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'total' => $total,
            'peta_risiko' => $peta,
            'pita_risiko' => $peta,
            'peta_risiko_items' => $petaItems,
            'response_time' => [
                'lt_24h' => $rtLt24,
                'h24_48' => $rt2448,
                'gt_48h' => $rtGt48,
                'tepat_waktu' => $rtTepatWaktu,
                'persen_tepat_waktu' => $rtPersenTepatWaktu,
            ],
            'skp_terkait' => count($skpDaftar),
            'skp_daftar' => $skpDaftar,
            'unit_terkait' => $unitTerkait,
            'jenis_insiden' => $jenis,
            'bulanan' => $bulanan,
        ];
    }

    private function dasar(int $tahun, ?int $bulan, ?array $unitIds = null): Builder
    {
        return Ikp::query()
            ->where('status_laporan', '!=', Ikp::STATUS_DRAFT)
            ->whereYear('tgl_waktu_insiden', $tahun)
            ->when($bulan, fn (Builder $q) => $q->whereMonth('tgl_waktu_insiden', $bulan))
            ->when($unitIds !== null, fn (Builder $q) => $q->whereIn('unit_id', $unitIds));
    }

    /**
     * @param  iterable<int, object{skp_kode?:?string, tipe_insiden_kode:?string, sub_tipe_insiden_kode:?string}>  $baris
     * @return array<int, string> nomor SKP => nama SKP
     */
    private function skpTerkait(iterable $baris): array
    {
        $petaTipe = config('ikp.skp_tipe', []);
        $petaSub = config('ikp.skp_sub_tipe', []);
        $nama = config('ikp.skp', []);
        $ditemukan = [];

        foreach ($baris as $r) {
            $manualSkp = trim((string) ($r->skp_kode ?? ''));
            if ($manualSkp !== '') {
                if (preg_match('/^(?:SKP[_\s]?)?([1-6])$/i', $manualSkp, $m)) {
                    $ditemukan[(int) $m[1]] = true;
                }
                continue;
            }
            foreach ($petaTipe[$r->tipe_insiden_kode] ?? [] as $skp) {
                $ditemukan[$skp] = true;
            }
            foreach ($petaSub[$r->sub_tipe_insiden_kode] ?? [] as $skp) {
                $ditemukan[$skp] = true;
            }
        }

        ksort($ditemukan);

        return collect(array_keys($ditemukan))
            ->mapWithKeys(fn ($no) => [$no => $nama[$no] ?? ('SKP ' . $no)])
            ->all();
    }
}
