<?php

namespace App\Services\Ikp;

use App\Models\Ikp\Ikp;
use App\Models\Ikp\IkpOpsi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Ringkasan data IKP untuk kartu dashboard utama (Tim Mutu).
 * Semua nilai memiliki fallback aman (0, "Nihil" ditangani di view) bila belum ada data.
 */
class IkpDashboardService
{
    private const GRADE = ['biru', 'hijau', 'kuning', 'merah'];

    /**
     * @return array{
     *   tahun:int, bulan:?int, total:int,
     *   peta_risiko:array<string,int>, skp_terkait:int, skp_daftar:array<int,string>,
     *   unit_terkait:int, jenis_insiden:array<int,array{kode:string,nama:string,singkat:string,jumlah:int}>,
     *   bulanan:array<int,array{insiden:int,status:string}>
     * }
     */
    public function ringkasan(int $tahun, ?int $bulan = null): array
    {
        $dasar = fn (): Builder => $this->dasar($tahun, $bulan);

        $total = $dasar()->count();

        // Peta risiko B/H/K/M
        $peta = array_fill_keys(self::GRADE, 0);
        $perGrade = $dasar()
            ->whereNotNull('grade_risiko')
            ->selectRaw('grade_risiko, COUNT(*) AS jumlah')
            ->groupBy('grade_risiko')
            ->pluck('jumlah', 'grade_risiko');
        foreach ($perGrade as $grade => $jumlah) {
            if (isset($peta[$grade])) {
                $peta[$grade] = (int) $jumlah;
            }
        }

        // Sebaran jenis insiden (urutan: Sentinel, KTD, KTC, KNC, KPC)
        $perJenis = $dasar()
            ->selectRaw('jenis_insiden_kode, COUNT(*) AS jumlah')
            ->groupBy('jenis_insiden_kode')
            ->pluck('jumlah', 'jenis_insiden_kode');
        $singkat = config('ikp.jenis_insiden_singkat', []);
        $urutanKode = ['JI-02' => 1, 'JI-01' => 2, 'JI-04' => 3, 'JI-03' => 4, 'JI-05' => 5];
        $jenis = IkpOpsi::kelompok(IkpOpsi::JENIS_INSIDEN)->get()
            ->sortBy(fn ($o) => $urutanKode[$o->kode] ?? 99)
            ->map(fn ($o) => [
                'kode' => $o->kode,
                'nama' => $o->nama,
                'singkat' => $singkat[$o->kode] ?? $o->kode,
                'jumlah' => (int) ($perJenis[$o->kode] ?? 0),
            ])->values()->all();

        // Respon Time SLA (< 2x24 jam = <= 48 jam)
        $perRt = $dasar()
            ->whereNotNull('response_time_category')
            ->selectRaw('response_time_category, COUNT(*) AS jumlah')
            ->groupBy('response_time_category')
            ->pluck('jumlah', 'response_time_category');
        $rtLt24 = (int) ($perRt[Ikp::RT_LT_24H] ?? 0);
        $rt2448 = (int) ($perRt[Ikp::RT_24_48H] ?? 0);
        $rtGt48 = (int) ($perRt[Ikp::RT_GT_48H] ?? 0);
        $rtTepatWaktu = $rtLt24 + $rt2448;
        $rtPersenTepatWaktu = $total > 0 ? (int) round(($rtTepatWaktu / $total) * 100) : 0;

        // Unit terkait (jumlah unit berbeda yang disebut sebagai penyebab)
        $unitTerkait = (int) DB::table('tbl_ikp_opsi_pilihan as p')
            ->join('tbl_ikp as i', 'i.id', '=', 'p.ikp_id')
            ->where('p.field', Ikp::FIELD_UNIT_TERKAIT)
            ->where('i.status_laporan', '!=', Ikp::STATUS_DRAFT)
            ->whereYear('i.tgl_waktu_insiden', $tahun)
            ->when($bulan, fn ($q) => $q->whereMonth('i.tgl_waktu_insiden', $bulan))
            ->distinct()
            ->count('p.opsi_kode');

        // SKP terkait (prioritas skp_kode dari Tim Mutu, fallback ke tipe/sub tipe insiden)
        $skpDaftar = $this->skpTerkait($dasar()->get(['skp_kode', 'tipe_insiden_kode', 'sub_tipe_insiden_kode']));

        // Status bulanan 12 bulan (tidak terpengaruh filter bulan)
        $perBulan = $this->dasar($tahun, null)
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

    private function dasar(int $tahun, ?int $bulan): Builder
    {
        return Ikp::query()
            ->where('status_laporan', '!=', Ikp::STATUS_DRAFT)
            ->whereYear('tgl_waktu_insiden', $tahun)
            ->when($bulan, fn (Builder $q) => $q->whereMonth('tgl_waktu_insiden', $bulan));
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
