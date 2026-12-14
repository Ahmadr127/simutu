<?php

namespace App\Services\Ikp;

use App\Models\Ikp\Ikp;
use App\Models\Ikp\IkpOpsi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Agregasi data analitik 5 grafik batang IKP (Jenis Insiden, Pita Risiko,
 * Respon Time, Lokasi / Unit Terkait, dan SKP) dengan dukungan filter
 * Tahun, Multi-Bulan (Preset TW / Custom), Unit Terkait, dan Unit Pelapor.
 */
class IkpAnalitikService
{
    /**
     * Parsing filter bulan dari query string (mendukung array, CSV, atau angka tunggal).
     *
     * @return array<int, int> daftar bulan 1..12 terurut unik (kosong = semua bulan)
     */
    public static function parseMonths(mixed $raw): array
    {
        if ($raw === null || $raw === '' || $raw === []) {
            return [];
        }

        $items = is_array($raw)
            ? $raw
            : explode(',', (string) $raw);

        $months = array_values(array_unique(array_filter(
            array_map('intval', $items),
            fn (int $m) => $m >= 1 && $m <= 12
        )));
        sort($months);

        return count($months) === 12 ? [] : $months;
    }

    /**
     * Buat label periode manusiawi dari tahun & daftar bulan terpilih.
     *
     * @param  array<int, int>  $months
     */
    public static function formatPeriodeLabel(?int $tahun, array $months): string
    {
        $namaSingkat = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agt',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $tahunStr = $tahun ? "Tahun {$tahun}" : 'Semua Tahun';
        if (empty($months)) {
            return "Semua Bulan · {$tahunStr}";
        }

        $presets = [
            'Q1 (Jan–Mar)' => [1, 2, 3],
            'Q2 (Apr–Jun)' => [4, 5, 6],
            'Q3 (Jul–Sep)' => [7, 8, 9],
            'Q4 (Okt–Des)' => [10, 11, 12],
        ];
        foreach ($presets as $lbl => $arr) {
            if ($months === $arr) {
                return "{$lbl} · {$tahunStr}";
            }
        }

        $bulanStr = implode(', ', array_map(fn ($m) => $namaSingkat[$m] ?? (string) $m, $months));

        return "{$bulanStr} · {$tahunStr}";
    }

    /**
     * Hitung seluruh data analitik untuk 5 grafik batang IKP.
     *
     * @param  array<int, int>  $months
     * @return array<string, mixed>
     */
    public function ringkasanAnalitik(
        User $user,
        ?int $tahun = null,
        array $months = [],
        ?string $unitTerkait = null,
        ?int $unitPelapor = null
    ): array {
        $isTimMutu = IkpAksesService::isTimMutu($user);

        $base = function () use ($user, $isTimMutu, $tahun, $months, $unitTerkait, $unitPelapor): Builder {
            return Ikp::query()
                ->where('status_laporan', '!=', Ikp::STATUS_DRAFT)
                ->when(!$isTimMutu, fn (Builder $q) => $q->whereIn('unit_id', $user->unitIds()))
                ->when($unitPelapor && ($isTimMutu || $user->hasUnit($unitPelapor)), fn (Builder $q) => $q->where('unit_id', $unitPelapor))
                ->when($tahun, fn (Builder $q) => $q->whereYear('tgl_waktu_insiden', $tahun))
                ->when(!empty($months), fn (Builder $q) => $q->whereIn(DB::raw('EXTRACT(MONTH FROM tgl_waktu_insiden)::int'), $months))
                ->when($unitTerkait, function (Builder $q) use ($unitTerkait) {
                    $q->whereHas('unitTerkait', fn (Builder $sub) => $sub->where('tbl_ikp_opsi.kode', $unitTerkait));
                });
        };

        $total = $base()->count();
        $filteredIds = $total > 0 ? $base()->pluck('id')->all() : [];

        // 1. Grafik Jenis Insiden (urutan: Sentinel, KTD, KTC, KNC, KPC)
        $perJenis = $total > 0
            ? $base()->selectRaw('jenis_insiden_kode, COUNT(*) AS jumlah')->groupBy('jenis_insiden_kode')->pluck('jumlah', 'jenis_insiden_kode')
            : collect();
        $singkatMap = config('ikp.jenis_insiden_singkat', []);
        $urutanKode = ['JI-02' => 1, 'JI-01' => 2, 'JI-04' => 3, 'JI-03' => 4, 'JI-05' => 5];
        $jenisData = IkpOpsi::kelompok(IkpOpsi::JENIS_INSIDEN)->get()
            ->sortBy(fn ($o) => $urutanKode[$o->kode] ?? 99)
            ->map(fn ($o) => [
                'kode' => $o->kode,
                'label' => $singkatMap[$o->kode] ?? $o->kode,
                'nama' => $o->nama,
                'jumlah' => (int) ($perJenis[$o->kode] ?? 0),
            ])->values()->all();

        // 2. Grafik Pita Risiko (dinamis + menghormati snapshot label & warna historis per laporan)
        $gradeRows = $total > 0
            ? $base()
                ->whereNotNull('grade_risiko')
                ->selectRaw('grade_risiko, grade_label_snapshot, grade_warna_snapshot, COUNT(*) AS jumlah')
                ->groupBy('grade_risiko', 'grade_label_snapshot', 'grade_warna_snapshot')
                ->get()
            : collect();

        $allGrades = \App\Services\MasterCacheService::ikpGrades(false);
        $gradesByKey = $allGrades->keyBy('grade');
        $bucketsByGrade = [];
        $perGradeTotal = [];

        foreach ($gradeRows as $row) {
            $gKey = (string) $row->grade_risiko;
            $cnt = (int) $row->jumlah;
            $masterG = $gradesByKey->get($gKey);

            $lbl = trim((string) ($row->grade_label_snapshot ?? ''));
            if ($lbl === '') {
                $lbl = $masterG?->label ?: ucfirst($gKey);
            }
            $hexRaw = trim((string) ($row->grade_warna_snapshot ?? ''));
            $hex = preg_match('/^#[0-9a-fA-F]{6}$/', $hexRaw)
                ? strtolower($hexRaw)
                : ($masterG ? $masterG->hexColor('#64748b') : '#64748b');

            $perGradeTotal[$gKey] = ($perGradeTotal[$gKey] ?? 0) + $cnt;
            $bKey = strtolower($lbl) . '|' . $hex;
            if (!isset($bucketsByGrade[$gKey][$bKey])) {
                $bucketsByGrade[$gKey][$bKey] = [
                    'key' => $gKey,
                    'label' => $lbl,
                    'color' => $hex,
                    'jumlah' => 0,
                ];
            }
            $bucketsByGrade[$gKey][$bKey]['jumlah'] += $cnt;
        }

        $pitaData = [];
        $risikoTinggi = 0;
        $risikoTinggiLabels = [];
        $seenGrades = [];
        foreach ($allGrades as $g) {
            $gKey = $g->grade;
            $cnt = (int) ($perGradeTotal[$gKey] ?? 0);
            $seenGrades[$gKey] = true;

            $isHighRisk = in_array($gKey, ['kuning', 'merah'], true) || (int) $g->urutan >= 3;
            if ($isHighRisk) {
                $risikoTinggi += $cnt;
                if ($g->is_aktif !== false && trim((string) $g->label) !== '') {
                    $risikoTinggiLabels[] = trim((string) $g->label);
                }
            }

            if (!empty($bucketsByGrade[$gKey])) {
                foreach ($bucketsByGrade[$gKey] as $bucket) {
                    $pitaData[] = $bucket;
                }
                continue;
            }

            if ($g->is_aktif === false) {
                continue;
            }

            $pitaData[] = [
                'key' => $gKey,
                'label' => $g->label,
                'color' => $g->hexColor('#64748b'),
                'jumlah' => 0,
            ];
        }
        foreach ($bucketsByGrade as $gKey => $buckets) {
            if (!isset($seenGrades[$gKey])) {
                foreach ($buckets as $bucket) {
                    $pitaData[] = $bucket;
                }
            }
        }

        // 3. Grafik Respon Time (3 kategori SLA pelaporan)
        $perRt = $total > 0
            ? $base()->whereNotNull('response_time_category')->selectRaw('response_time_category, COUNT(*) AS jumlah')->groupBy('response_time_category')->pluck('jumlah', 'response_time_category')
            : collect();
        $rtLt24 = (int) ($perRt[Ikp::RT_LT_24H] ?? 0);
        $rt2448 = (int) ($perRt[Ikp::RT_24_48H] ?? 0);
        $rtGt48 = (int) ($perRt[Ikp::RT_GT_48H] ?? 0);
        $rtTepat = $rtLt24 + $rt2448;
        $rtPersen = $total > 0 ? (int) round(($rtTepat / $total) * 100) : 0;

        $responTimeData = [
            ['key' => Ikp::RT_LT_24H, 'label' => '< 1x24 Jam',  'color' => '#059669', 'jumlah' => $rtLt24],
            ['key' => Ikp::RT_24_48H, 'label' => '1–2x24 Jam', 'color' => '#2563eb', 'jumlah' => $rt2448],
            ['key' => Ikp::RT_GT_48H, 'label' => '> 2x24 Jam', 'color' => '#d97706', 'jumlah' => $rtGt48],
        ];

        // 4. Grafik Lokasi Insiden / Unit Terkait (urut terbanyak -> horizontal bar chart)
        $lokasiData = [];
        if (!empty($filteredIds)) {
            $lokasiRows = DB::table('tbl_ikp_opsi_pilihan as p')
                ->join('tbl_ikp_opsi as o', 'o.kode', '=', 'p.opsi_kode')
                ->whereIn('p.ikp_id', $filteredIds)
                ->where('p.field', Ikp::FIELD_UNIT_TERKAIT)
                ->selectRaw('o.kode, o.nama, COUNT(DISTINCT p.ikp_id) AS jumlah')
                ->groupBy('o.kode', 'o.nama')
                ->orderByDesc('jumlah')
                ->orderBy('o.nama')
                ->get();

            $lokasiData = $lokasiRows->map(fn ($r) => [
                'kode' => $r->kode,
                'label' => $r->nama,
                'jumlah' => (int) $r->jumlah,
            ])->values()->all();
        }

        // 5. Grafik SKP (Prioritas skp_kode hasil input Tim Mutu di Tab 4; fallback ke mapping config/ikp.php jika NULL)
        $skpNames = config('ikp.skp', []);
        $petaTipe = config('ikp.skp_tipe', []);
        $petaSub = config('ikp.skp_sub_tipe', []);
        $skpCounts = [];
        foreach ($skpNames as $num => $nm) {
            $skpCounts[$num] = 0;
        }
        $belumTerpetakan = 0;

        if (!empty($filteredIds)) {
            $rowsTipe = $base()->get(['skp_kode', 'tipe_insiden_kode', 'sub_tipe_insiden_kode']);
            foreach ($rowsTipe as $r) {
                $manualSkp = trim((string) ($r->skp_kode ?? ''));
                if ($manualSkp !== '') {
                    if (strcasecmp($manualSkp, 'NON_SKP') === 0) {
                        $belumTerpetakan++;
                    } elseif (preg_match('/^(?:SKP[_\s]?)?([1-6])$/i', $manualSkp, $m)) {
                        $num = (int) $m[1];
                        if (isset($skpCounts[$num])) {
                            $skpCounts[$num]++;
                        }
                    } else {
                        $belumTerpetakan++;
                    }
                    continue;
                }

                // Fallback untuk data historis yang belum diisi skp_kode oleh Tim Mutu
                $matched = [];
                if ($r->tipe_insiden_kode && isset($petaTipe[$r->tipe_insiden_kode])) {
                    foreach ($petaTipe[$r->tipe_insiden_kode] as $s) {
                        $matched[$s] = true;
                    }
                }
                if ($r->sub_tipe_insiden_kode && isset($petaSub[$r->sub_tipe_insiden_kode])) {
                    foreach ($petaSub[$r->sub_tipe_insiden_kode] as $s) {
                        $matched[$s] = true;
                    }
                }
                if (empty($matched)) {
                    $belumTerpetakan++;
                } else {
                    foreach (array_keys($matched) as $s) {
                        if (isset($skpCounts[$s])) {
                            $skpCounts[$s]++;
                        }
                    }
                }
            }
        }

        $skpData = [];
        foreach ($skpNames as $num => $nm) {
            $skpData[] = [
                'kode' => "SKP {$num}",
                'label' => "SKP {$num}",
                'nama' => "SKP {$num}: {$nm}",
                'jumlah' => (int) ($skpCounts[$num] ?? 0),
            ];
        }
        if ($belumTerpetakan > 0) {
            $skpData[] = [
                'kode' => 'NON_SKP',
                'label' => 'Lainnya / Non-SKP',
                'nama' => 'Belum terpetakan ke SKP / menunggu investigasi',
                'jumlah' => $belumTerpetakan,
            ];
        }

        // 6. Leaderboard Kandidat Champion (khusus Tim Mutu: laporan <= 1x24 jam terbanyak, tie-breaker rata-rata respon time tercepat)
        $championLeaderboard = null;

        if ($isTimMutu) {
            $championByUnit = [];
            $championByUser = [];

            if (!empty($filteredIds)) {
                $unitRows = DB::table('tbl_ikp as i')
                    ->leftJoin('tbl_unit as u', 'u.id', '=', 'i.unit_id')
                    ->whereIn('i.id', $filteredIds)
                    ->selectRaw("
                        i.unit_id,
                        COALESCE(u.nama_unit, 'Unit Tidak Diketahui') AS nama_unit,
                        COUNT(*) AS total_laporan,
                        SUM(CASE WHEN i.response_time_category = ? THEN 1 ELSE 0 END) AS champion_count,
                        ROUND(AVG(CASE WHEN i.response_time_category = ? THEN i.response_time_hours END)::numeric, 1) AS avg_hours
                    ", [Ikp::RT_LT_24H, Ikp::RT_LT_24H])
                    ->groupBy('i.unit_id', 'u.nama_unit')
                    ->havingRaw('SUM(CASE WHEN i.response_time_category = ? THEN 1 ELSE 0 END) > 0', [Ikp::RT_LT_24H])
                    ->orderByDesc('champion_count')
                    ->orderByRaw('AVG(CASE WHEN i.response_time_category = ? THEN i.response_time_hours END) ASC NULLS LAST', [Ikp::RT_LT_24H])
                    ->orderBy('nama_unit')
                    ->get();

                foreach ($unitRows as $idx => $r) {
                    $tot = (int) $r->total_laporan;
                    $ch = (int) $r->champion_count;
                    $championByUnit[] = [
                        'rank' => $idx + 1,
                        'unit_id' => $r->unit_id ? (int) $r->unit_id : null,
                        'nama_unit' => $r->nama_unit,
                        'champion_count' => $ch,
                        'total_laporan' => $tot,
                        'persen_champion' => $tot > 0 ? (int) round(($ch / $tot) * 100) : 0,
                        'avg_hours' => $r->avg_hours !== null ? (float) $r->avg_hours : null,
                    ];
                }

                $userRows = DB::table('tbl_ikp as i')
                    ->join('users as usr', 'usr.id', '=', 'i.created_by')
                    ->leftJoin('tbl_unit as u', 'u.id', '=', 'usr.unit_id')
                    ->whereIn('i.id', $filteredIds)
                    ->selectRaw("
                        usr.id AS user_id,
                        COALESCE(NULLIF(usr.nama_lengkap, ''), usr.username) AS nama_pelapor,
                        COALESCE(u.nama_unit, '-') AS nama_unit,
                        COUNT(*) AS total_laporan,
                        SUM(CASE WHEN i.response_time_category = ? THEN 1 ELSE 0 END) AS champion_count,
                        ROUND(AVG(CASE WHEN i.response_time_category = ? THEN i.response_time_hours END)::numeric, 1) AS avg_hours
                    ", [Ikp::RT_LT_24H, Ikp::RT_LT_24H])
                    ->groupBy('usr.id', 'usr.nama_lengkap', 'usr.username', 'u.nama_unit')
                    ->havingRaw('SUM(CASE WHEN i.response_time_category = ? THEN 1 ELSE 0 END) > 0', [Ikp::RT_LT_24H])
                    ->orderByDesc('champion_count')
                    ->orderByRaw('AVG(CASE WHEN i.response_time_category = ? THEN i.response_time_hours END) ASC NULLS LAST', [Ikp::RT_LT_24H])
                    ->orderBy('nama_pelapor')
                    ->get();

                foreach ($userRows as $idx => $r) {
                    $tot = (int) $r->total_laporan;
                    $ch = (int) $r->champion_count;
                    $championByUser[] = [
                        'rank' => $idx + 1,
                        'user_id' => (int) $r->user_id,
                        'nama_pelapor' => $r->nama_pelapor,
                        'nama_unit' => $r->nama_unit,
                        'champion_count' => $ch,
                        'total_laporan' => $tot,
                        'persen_champion' => $tot > 0 ? (int) round(($ch / $tot) * 100) : 0,
                        'avg_hours' => $r->avg_hours !== null ? (float) $r->avg_hours : null,
                    ];
                }
            }

            $championLeaderboard = [
                'by_unit' => $championByUnit,
                'by_user' => $championByUser,
            ];
        }

        $risikoTinggiLabels = array_values(array_unique($risikoTinggiLabels));
        if (count($risikoTinggiLabels) === 0) {
            $risikoTinggiLabel = 'Grade Risiko Tinggi';
        } elseif (count($risikoTinggiLabels) === 1) {
            $risikoTinggiLabel = 'Grade ' . $risikoTinggiLabels[0];
        } else {
            $lastLbl = array_pop($risikoTinggiLabels);
            $risikoTinggiLabel = 'Grade ' . implode(', ', $risikoTinggiLabels) . ' & ' . $lastLbl;
        }
        $jenisInsidenLabel = implode(', ', array_filter(array_column($jenisData, 'label'))) ?: 'Distribusi Jenis Insiden';

        $result = [
            'periode_label' => self::formatPeriodeLabel($tahun, $months),
            'tahun' => $tahun,
            'months' => $months,
            'summary' => [
                'total' => $total,
                'tepat_waktu' => $rtTepat,
                'persen_tepat_waktu' => $rtPersen,
                'lt_24h' => $rtLt24,
                'risiko_tinggi' => $risikoTinggi,
                'risiko_tinggi_label' => $risikoTinggiLabel,
                'jenis_insiden_label' => $jenisInsidenLabel,
                'unit_terlibat' => count($lokasiData),
            ],
            'charts' => [
                'jenis_insiden' => $jenisData,
                'pita_risiko' => $pitaData,
                'respon_time' => $responTimeData,
                'lokasi_unit' => $lokasiData,
                'skp' => $skpData,
            ],
        ];

        if ($championLeaderboard !== null) {
            $result['champion_leaderboard'] = $championLeaderboard;
        }

        return $result;
    }
}
