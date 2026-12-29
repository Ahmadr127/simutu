<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExportPdfController extends Controller
{
    public function exportChart(Request $request)
    {
        $user = Auth::user();
        $canAllUnits = $user && $user->hasPermission('cap_indikator_semua_unit');

        if ($request->is_batch) {
            ini_set('memory_limit', '512M');
            set_time_limit(300); // 5 minutes for large batches
            $batchData = json_decode($request->batch, true);
            if (!is_array($batchData)) {
                abort(400, 'Format batch ekspor tidak valid.');
            }
            $tahun = $request->tahun;
            
            $indicatorIds = array_values(array_unique(array_filter(array_map('intval', array_column($batchData, 'indicator_id')))));
            $chartsByIndId = [];
            foreach ($batchData as $item) {
                $chartsByIndId[(int) ($item['indicator_id'] ?? 0)] = $item['chart_image'] ?? null;
            }

            // Batch Fetch all indicators
            $indicatorsData = DB::table('tbl_indikator as i')
                ->leftJoin('tbl_unit as u', 'u.id', '=', 'i.unit_id')
                ->leftJoin('tbl_kamus_indikator as ki', 'ki.id', '=', 'i.kamus_indikator_id')
                ->select('i.*', 'u.nama_unit', 'ki.kategori_indikator', 'ki.numerator as label_numerator', 'ki.denominator as label_denominator')
                ->whereIn('i.id', $indicatorIds)
                ->get()
                ->keyBy('id');

            // Anti-IDOR batch: pastikan seluruh indikator yang diminta milik unit user
            if (!$canAllUnits) {
                foreach ($indicatorIds as $reqId) {
                    $indRow = $indicatorsData->get($reqId);
                    $indUnitId = (int) ($indRow->unit_id ?? 0);
                    if (!$indRow || !$user || $indUnitId <= 0 || !$user->hasUnit($indUnitId)) {
                        abort(403, 'Anda tidak memiliki akses untuk mengekspor indikator unit lain.');
                    }
                }
            }

            // Batch Fetch all monthly reports
            $allReports = DB::table('tbl_laporan_dan_analis')
                ->whereIn('indikator_id', $indicatorIds)
                ->whereYear('tanggal_laporan', $tahun)
                ->selectRaw('
                    indikator_id,
                    EXTRACT(MONTH FROM tanggal_laporan) as bulan,
                    COUNT(id) as jml_row,
                    SUM(numerator) as total_numerator,
                    SUM(denominator) as total_denominator,
                    AVG(nilai) as rata_nilai
                ')
                ->groupBy('indikator_id', DB::raw('EXTRACT(MONTH FROM tanggal_laporan)'))
                ->get()
                ->groupBy('indikator_id');

            // Batch Fetch PDSA only if requested
            $includePdsa = !in_array($request->include_pdsa, ['0', 0, false, 'false'], true);
            $pdsaAssignments = collect();
            if ($includePdsa) {
                $pdsaAssignments = DB::table('tbl_pdsa_assignments as a')
                    ->leftJoin('tbl_pdsa as p', 'a.id', '=', 'p.assignment_id')
                    ->whereIn('a.indikator_id', $indicatorIds)
                    ->where('a.tahun', $tahun)
                    ->select('a.indikator_id', 'a.quarter', 'a.status_pdsa', 'p.plan', 'p.do', 'p.study', 'p.action', 'p.dampak_primer', 'p.dampak_sekunder', 'p.rencana_tindak_lanjut')
                    ->get()
                    ->groupBy('indikator_id');
            }

            $finalIndicators = [];
            $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

            $selectedMonths = $request->selected_months ? json_decode($request->selected_months, true) : null;
            if (!is_array($selectedMonths) || empty($selectedMonths)) {
                $selectedMonths = range(0, 11);
            } else {
                $selectedMonths = array_values(array_unique(array_map('intval', $selectedMonths)));
                sort($selectedMonths);
            }

            foreach ($indicatorIds as $id) {
                $ind = $indicatorsData->get($id);
                if (!$ind) continue;

                $indReports = $allReports->get($id, collect())->keyBy('bulan');
                $isAbsolutInd = \App\Models\tbl_indikator::isAbsolutRow($ind);
                $monthlyData = [];
                
                foreach ($selectedMonths as $mIdx) {
                    $m = $mIdx + 1;
                    $rep = $indReports->get($m);
                    $pencapaian = null;
                    if ($rep) {
                        if ($isAbsolutInd) {
                            $pencapaian = round((float) $rep->total_numerator, 2);
                        } elseif ((float) $rep->total_denominator > 0) {
                            $pencapaian = round(((float) $rep->total_numerator / (float) $rep->total_denominator) * 100, 2);
                        }
                    }
                    $monthlyData[] = [
                        'bulan' => $months[$mIdx],
                        'numerator' => $rep ? (int) $rep->total_numerator : 0,
                        'denominator' => $rep ? (int) $rep->total_denominator : 0,
                        'pencapaian' => $pencapaian,
                        'has_data' => $rep !== null,
                        'is_absolut' => $isAbsolutInd,
                        'tercapai' => $pencapaian !== null ? \App\Models\tbl_indikator::isTercapaiRow($ind, $pencapaian) : null,
                        'target' => (float) $ind->target_indikator,
                    ];
                }

                // Map PDSA data for this indicator if requested
                $pdsaData = null;
                if ($includePdsa) {
                    $indPdsaRaw = $pdsaAssignments->get($id, collect())->keyBy('quarter');
                    $pdsaData = [];
                    $statusMap = [
                        'assigned'  => 'Perlu Diisi',
                        'submitted' => 'Menunggu Review',
                        'revised'   => 'Perlu Revisi',
                        'approved'  => 'Disetujui'
                    ];
                    $allQuarters = ['Q1' => 'TW1', 'Q2' => 'TW2', 'Q3' => 'TW3', 'Q4' => 'TW4'];
                    foreach ($allQuarters as $q => $twName) {
                        $assignment = $indPdsaRaw->get($q);
                        if (!$assignment) {
                            $pdsaData[$twName] = null;
                        } else {
                            $pdsaData[$twName] = [
                                'status' => $statusMap[$assignment->status_pdsa] ?? 'Unknown',
                                'plan'   => $assignment->plan,
                                'do'     => $assignment->do,
                                'study'  => $assignment->study,
                                'action' => $assignment->action,
                                'dampak_primer' => $assignment->dampak_primer,
                                'dampak_sekunder' => $assignment->dampak_sekunder,
                                'rencana_tindak_lanjut' => $assignment->rencana_tindak_lanjut
                            ];
                        }
                    }
                }

                $finalIndicators[] = [
                    'indicator'   => $ind,
                    'monthlyData' => $monthlyData,
                    'chart'       => $chartsByIndId[$id] ?? null,
                    'judul'       => $ind->nama_indikator,
                    'pdsaData'    => $pdsaData
                ];
            }

            $pdf = PDF::loadView('menu.ExportPdf.chart_batch', [
                'indicators' => $finalIndicators,
                'tahun' => $tahun,
                'judul' => $request->judul ?? 'Laporan Grafik Indikator',
                'isBatch' => true
            ])->setPaper('A4', 'portrait');

            return $pdf->stream('Laporan_Batch_' . $tahun . '.pdf');
        }

        // Single Export Logic (Existing)
        $request->validate([
            'chart_image' => 'required',
            'judul' => 'required',
            'indicator_id' => 'required',
            'tahun' => 'required'
        ]);

        $indicatorId = $request->indicator_id;
        $tahun = $request->tahun;

        // Fetch indicator full details
        $indicator = DB::table('tbl_indikator as i')
            ->leftJoin('tbl_unit as u', 'u.id', '=', 'i.unit_id')
            ->leftJoin('tbl_kamus_indikator as ki', 'ki.id', '=', 'i.kamus_indikator_id')
            ->select('i.*', 'u.nama_unit', 'ki.kategori_indikator', 'ki.numerator as label_numerator', 'ki.denominator as label_denominator')
            ->where('i.id', $indicatorId)
            ->first();

        if (!$indicator) {
            return redirect()->back()->with('error', 'Indikator tidak ditemukan');
        }

        // Anti-IDOR single export
        if (!$canAllUnits) {
            $indUnitId = (int) ($indicator->unit_id ?? 0);
            if (!$user || $indUnitId <= 0 || !$user->hasUnit($indUnitId)) {
                abort(403, 'Anda tidak memiliki akses untuk mengekspor indikator unit lain.');
            }
        }

        // Fetch monthly data
        $reports = DB::table('tbl_laporan_dan_analis')
            ->where('indikator_id', $indicatorId)
            ->whereYear('tanggal_laporan', $tahun)
            ->selectRaw('
                EXTRACT(MONTH FROM tanggal_laporan) as bulan,
                COUNT(id) as jml_row,
                SUM(numerator) as total_numerator,
                SUM(denominator) as total_denominator,
                AVG(nilai) as rata_nilai
            ')
            ->groupBy(DB::raw('EXTRACT(MONTH FROM tanggal_laporan)'))
            ->get()
            ->keyBy('bulan');

        $selectedMonths = $request->selected_months ? json_decode($request->selected_months, true) : null;
        if (!is_array($selectedMonths) || empty($selectedMonths)) {
            $selectedMonths = range(0, 11);
        } else {
            $selectedMonths = array_values(array_unique(array_map('intval', $selectedMonths)));
            sort($selectedMonths);
        }

        $isAbsolutInd = \App\Models\tbl_indikator::isAbsolutRow($indicator);
        $monthlyData = [];
        $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        
        foreach ($selectedMonths as $mIdx) {
            $m = $mIdx + 1;
            $rep = $reports->get($m);
            $pencapaian = null;
            if ($rep) {
                if ($isAbsolutInd) {
                    $pencapaian = round((float) $rep->total_numerator, 2);
                } elseif ((float) $rep->total_denominator > 0) {
                    $pencapaian = round(((float) $rep->total_numerator / (float) $rep->total_denominator) * 100, 2);
                }
            }
            $monthlyData[] = [
                'bulan' => $months[$mIdx],
                'numerator' => $rep ? (int) $rep->total_numerator : 0,
                'denominator' => $rep ? (int) $rep->total_denominator : 0,
                'pencapaian' => $pencapaian,
                'has_data' => $rep !== null,
                'is_absolut' => $isAbsolutInd,
                'tercapai' => $pencapaian !== null ? \App\Models\tbl_indikator::isTercapaiRow($indicator, $pencapaian) : null,
                'target' => (float) $indicator->target_indikator,
            ];
        }

        $pdsaData = null;
        if ($request->include_pdsa == '1') {
            $pdsaAssignments = DB::table('tbl_pdsa_assignments as a')
                ->leftJoin('tbl_pdsa as p', 'a.id', '=', 'p.assignment_id')
                ->where('a.indikator_id', $indicatorId)
                ->where('a.tahun', $tahun)
                ->select('a.quarter', 'a.status_pdsa', 'p.plan', 'p.do', 'p.study', 'p.action', 'p.dampak_primer', 'p.dampak_sekunder', 'p.rencana_tindak_lanjut')
                ->get()
                ->keyBy('quarter');

            $allQuarters = ['Q1' => 'TW1', 'Q2' => 'TW2', 'Q3' => 'TW3', 'Q4' => 'TW4'];
            $pdsaData = [];
            foreach ($allQuarters as $q => $twName) {
                $assignment = $pdsaAssignments->get($q);
                
                if (!$assignment) {
                    $pdsaData[$twName] = null;
                } else {
                    $statusMap = [
                        'assigned' => 'Perlu Diisi',
                        'submitted' => 'Menunggu Review',
                        'revised' => 'Perlu Revisi',
                        'approved' => 'Disetujui'
                    ];
                    
                    $pdsaData[$twName] = [
                        'status' => $statusMap[$assignment->status_pdsa] ?? 'Unknown',
                        'plan'   => $assignment->plan,
                        'do'     => $assignment->do,
                        'study'  => $assignment->study,
                        'action' => $assignment->action,
                        'dampak_primer' => $assignment->dampak_primer,
                        'dampak_sekunder' => $assignment->dampak_sekunder,
                        'rencana_tindak_lanjut' => $assignment->rencana_tindak_lanjut
                    ];
                }
            }
        }

        $pdf = PDF::loadView('menu.ExportPdf.chart', [
            'judul' => $request->judul,
            'chart' => $request->chart_image,
            'indicator' => $indicator,
            'tahun' => $tahun,
            'monthlyData' => $monthlyData,
            'pdsaData' => $pdsaData
        ])->setPaper('A4', 'portrait');

        return $pdf->stream(
            str_replace(' ', '_', strtolower($request->judul)) . '_' . $tahun . '.pdf'
        );
    }

    public function exportPdsa(Request $request)
    {
        $user = Auth::user();
        $canAllUnits = $user && $user->hasPermission('cap_indikator_semua_unit');

        $filterUnit = $request->filled('unit_id') ? (int) $request->unit_id : null;
        $filterTahun = $request->tahun;

        // Anti-IDOR PDSA export: tolak unit lain & paksa ruang lingkup ke unit milik user
        $allowedUnitIds = null;
        if (!$canAllUnits) {
            if ($filterUnit !== null) {
                if (!$user || !$user->hasUnit($filterUnit)) {
                    abort(403, 'Anda tidak memiliki akses untuk mengekspor PDSA unit lain.');
                }
                $allowedUnitIds = [$filterUnit];
            } else {
                $allowedUnitIds = $user ? $user->unitIds() : [];
                if (empty($allowedUnitIds)) {
                    $allowedUnitIds = [-1];
                }
            }
        }

        $data = DB::table('tbl_pdsa_assignments as a')
            ->leftJoin('tbl_indikator as i', 'a.indikator_id', '=', 'i.id')
            ->leftJoin('tbl_unit as u', 'a.unit_id', '=', 'u.id')
            ->leftJoin('tbl_pdsa as p', 'a.id', '=', 'p.assignment_id')
            ->when($allowedUnitIds !== null, function ($query) use ($allowedUnitIds) {
                $query->whereIn('a.unit_id', $allowedUnitIds);
            })
            ->when($allowedUnitIds === null && $filterUnit, function ($query) use ($filterUnit) {
                $query->where('a.unit_id', $filterUnit);
            })
            ->when($filterTahun, function ($query) use ($filterTahun) {
                $query->where('a.tahun', $filterTahun);
            })
            ->select(
                'i.nama_indikator',
                'u.nama_unit',
                'a.tahun',
                'a.quarter',
                'a.status_pdsa',
                'p.plan',
                'p.do',
                'p.study',
                'p.action',
                'p.dampak_primer',
                'p.dampak_sekunder',
                'p.rencana_tindak_lanjut'
            )
            ->orderBy('a.tahun', 'desc')
            ->get();

        $pdf = Pdf::loadView('menu.ExportPdf.pdsa', [
            'data' => $data,
            'tahun' => $filterTahun
        ])->setPaper('A4', 'portrait');

        return $pdf->stream('Laporan_PDSA.pdf');
    }

    public function exportProfile($id)
    {
        $data = DB::table('tbl_kamus_indikator as k')
            ->join('tbl_indikator as i', 'i.id', '=', 'k.indikator_id')
            ->leftJoin('tbl_unit as u', 'u.id', '=', 'i.unit_id')
            ->leftJoin('tbl_jenis_indikator as j', 'j.id', '=', 'k.jenis_indikator_id')
            ->leftJoin('tbl_periode_pengumpulan_data as pp', 'pp.id', '=', 'k.periode_pengumpulan_data_id')
            ->leftJoin('tbl_periode_analisis_data as pa', 'pa.id', '=', 'k.periode_analisis_data_id')
            ->leftJoin('tbl_penyajian_data as pd', 'pd.id', '=', 'k.penyajian_data_id')
            ->leftJoin('tbl_kategori_imprs as ki', 'ki.id', '=', 'k.kategori_id')
            ->leftJoin('tbl_dimensi_mutu as d', function ($join) {
                $join->whereRaw("
                NULLIF(TRIM(k.dimensi_mutu_id::text), '') IS NOT NULL
                AND d.id = ANY(
                    string_to_array(TRIM(k.dimensi_mutu_id::text), ',')::int[]
                )
            ");
            })
            ->select(
                'k.*',
                'i.unit_id',
                'i.nama_indikator',
                'i.nama_spk_mou',
                'i.tipe_pengukuran',
                'i.arah_target',
                'i.target_indikator',
                'i.target_min',
                'i.target_max',
                'u.nama_unit',
                'j.nama_jenis_indikator',
                'pp.nama_periode_pengumpulan_data',
                'pa.nama_periode_analisis_data',
                'pd.nama_penyajian_data',
                'ki.nama_kategori_imprs',
                DB::raw("string_agg(d.nama_dimensi_mutu, ', ') as nama_dimensi_mutu")
            )
            ->where('k.id', $id)
            ->groupBy(
                'k.id',
                'i.unit_id',
                'i.nama_indikator',
                'i.nama_spk_mou',
                'i.tipe_pengukuran',
                'i.arah_target',
                'i.target_indikator',
                'i.target_min',
                'i.target_max',
                'u.nama_unit',
                'j.nama_jenis_indikator',
                'pp.nama_periode_pengumpulan_data',
                'pa.nama_periode_analisis_data',
                'pd.nama_penyajian_data',
                'ki.nama_kategori_imprs'
            )
            ->first();

        if (!$data) {
            return redirect()->back()->with('error', 'Data tidak ditemukan');
        }

        // Anti-IDOR profile export
        $user = Auth::user();
        if (!$user || !$user->hasPermission('cap_indikator_semua_unit')) {
            $indUnitId = (int) ($data->unit_id ?? 0);
            if (!$user || $indUnitId <= 0 || !$user->hasUnit($indUnitId)) {
                abort(403, 'Anda tidak memiliki akses ke profil indikator unit lain.');
            }
        }

        $pdf = Pdf::loadView('menu.ExportPdf.profile', compact('data'))
            ->setPaper('A4', 'portrait');

        $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '_', (string) $data->nama_indikator);
        $safeName = trim((string) $safeName, '_');
        if ($safeName === '') {
            $safeName = 'Indikator_' . $id;
        }

        return $pdf->stream('Profile_Indikator_' . $safeName . '.pdf');
    }

    public function exportCapaianTable(Request $request)
    {
        $user = Auth::user();
        $canAllUnits = $user && $user->hasPermission('cap_indikator_semua_unit');
        if (!$canAllUnits && $request->filled('unit_id') && (!$user || !$user->hasUnit((int) $request->input('unit_id')))) {
            abort(403, 'Anda tidak memiliki akses untuk mengekspor capaian unit lain.');
        }

        $title = $request->input('title', 'CAPAIAN INDIKATOR MUTU');
        $tahun = $request->input('tahun', date('Y'));
        $unitName = $request->input('unit_name', '');
        $months = json_decode($request->input('months', '[]'), true) ?: [];
        $rows = json_decode($request->input('rows', '[]'), true) ?: [];

        // Enrich nama_spk_mou otomatis untuk indikator yang memiliki SPK/MoU (terisolasi per unit untuk non-Tim Mutu)
        if (!empty($rows)) {
            $names = array_values(array_unique(array_filter(array_column($rows, 'nama'))));
            if (!empty($names)) {
                $spkQuery = DB::table('tbl_indikator')
                    ->whereIn('nama_indikator', $names)
                    ->whereNotNull('nama_spk_mou')
                    ->where('nama_spk_mou', '!=', '');

                if (!$canAllUnits) {
                    $unitIds = $user ? $user->unitIds() : [];
                    $spkQuery->whereIn('unit_id', !empty($unitIds) ? $unitIds : [-1]);
                }

                $spkMap = $spkQuery->pluck('nama_spk_mou', 'nama_indikator');

                foreach ($rows as &$r) {
                    if (empty($r['nama_spk_mou']) && !empty($r['nama']) && isset($spkMap[$r['nama']])) {
                        $r['nama_spk_mou'] = $spkMap[$r['nama']];
                    }
                }
                unset($r);
            }
        }

        $orientation = count($months) > 5 ? 'landscape' : 'portrait';

        $pdf = Pdf::loadView('menu.ExportPdf.capaian_table', [
            'title' => $title,
            'tahun' => $tahun,
            'unitName' => $unitName,
            'months' => $months,
            'rows' => $rows,
        ])->setPaper('A4', $orientation);

        $safeFile = preg_replace('/[^A-Za-z0-9_\-]/', '_', $title);
        return $pdf->stream($safeFile . '.pdf');
    }
}
