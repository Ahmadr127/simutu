<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;

class PDSAController extends Controller
{
    /**
     * LIST INDIKATOR (MUTU)
     */
    public function index()
    {
        $user = Auth::user();

        $tahunList = DB::table('tbl_laporan_dan_analis')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM tanggal_laporan) as tahun')
            ->orderBy('tahun', 'desc')
            ->pluck('tahun');

        if (in_array($user->unit_id, [1, 2])) {

            $units = DB::table('tbl_unit')
                ->orderBy('nama_unit')
                ->get();

            $filterUnit = request('unit_id');
            $filterTahun = request('tahun');
            $filterStatusCapaian = request('status_capaian');

            $havingConditions = ['COUNT(DISTINCT EXTRACT(MONTH FROM l.tanggal_laporan)) >= 1'];

            if ($filterStatusCapaian === 'tercapai') {
                $havingConditions[] = "(
                    (i.arah_target = 'lebih_besar' AND AVG(l.nilai) >= i.target_indikator)
                    OR
                    (i.arah_target = 'lebih_kecil' AND AVG(l.nilai) <= i.target_indikator)
                    OR
                    (i.arah_target = 'range' AND (AVG(l.nilai) >= i.target_min AND AVG(l.nilai) <= i.target_max))
                )";
            } elseif ($filterStatusCapaian === 'tidak_tercapai') {
                $havingConditions[] = "(
                    (i.arah_target = 'lebih_besar' AND AVG(l.nilai) < i.target_indikator)
                    OR
                    (i.arah_target = 'lebih_kecil' AND AVG(l.nilai) > i.target_indikator)
                    OR
                    (i.arah_target = 'range' AND (AVG(l.nilai) < i.target_min OR AVG(l.nilai) > i.target_max))
                )";
            }

            $data = DB::table('tbl_laporan_dan_analis as l')
                ->leftJoin('tbl_indikator as i', 'l.indikator_id', '=', 'i.id')
                ->leftJoin('tbl_unit as u', 'l.unit_id', '=', 'u.id')
                ->leftJoin('tbl_pdsa_assignments as p', function ($join) {
                    $join->on('l.indikator_id', '=', 'p.indikator_id')
                        ->on('l.unit_id', '=', 'p.unit_id')
                        ->on(DB::raw('EXTRACT(YEAR FROM l.tanggal_laporan)'), '=', 'p.tahun')
                        ->on(DB::raw("
                        CASE
                            WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 1 AND 3 THEN 'Q1'
                            WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 4 AND 6 THEN 'Q2'
                            WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 7 AND 9 THEN 'Q3'
                            ELSE 'Q4'
                        END
                    "), '=', 'p.quarter');
                })
                ->when($filterUnit, function ($query) use ($filterUnit) {
                    $query->where('l.unit_id', $filterUnit);
                })
                ->when($filterTahun, function ($query) use ($filterTahun) {
                    $query->whereRaw('EXTRACT(YEAR FROM l.tanggal_laporan) = ?', [$filterTahun]);
                })
                ->select(
                    'l.indikator_id',
                    'l.unit_id',
                    'i.nama_indikator',
                    'i.arah_target',
                    'i.target_min',
                    'i.target_max',
                    'i.target_indikator',
                    'u.nama_unit',
                    DB::raw('EXTRACT(YEAR FROM l.tanggal_laporan) as tahun'),
                    DB::raw("
                    CASE
                        WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 1 AND 3 THEN 'Q1'
                        WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 4 AND 6 THEN 'Q2'
                        WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 7 AND 9 THEN 'Q3'
                        ELSE 'Q4'
                    END as quarter
                "),
                    DB::raw('ROUND(AVG(l.nilai), 2) as nilai_quarter'),
                    'p.id as pdsa_id',
                    'p.status_pdsa',
                    'p.deadline',
                    'p.catatan_mutu',
                    'p.catatan_revisi'
                )
                ->groupBy(
                    'l.indikator_id',
                    'l.unit_id',
                    'i.arah_target',
                    'i.target_min',
                    'i.target_max',
                    'i.nama_indikator',
                    'i.target_indikator',
                    'u.nama_unit',
                    DB::raw('EXTRACT(YEAR FROM l.tanggal_laporan)'),
                    DB::raw("
                    CASE
                        WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 1 AND 3 THEN 'Q1'
                        WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 4 AND 6 THEN 'Q2'
                        WHEN EXTRACT(MONTH FROM l.tanggal_laporan) BETWEEN 7 AND 9 THEN 'Q3'
                        ELSE 'Q4'
                    END
                "),
                    'p.id',
                    'p.status_pdsa',
                    'p.deadline',
                    'p.catatan_mutu',
                    'p.catatan_revisi'
                )
                ->havingRaw(implode(' AND ', $havingConditions))
                ->orderBy('tahun')
                ->orderBy('quarter', 'desc')
                ->get();

            return view('menu.IndikatorMutu.pdsa.index', [
                'data' => $data,
                'pdsaList' => collect(),
                'pdsaTotal' => 0,
                'tahunList' => $tahunList,
                'filterUnit' => $filterUnit,
                'filterStatusCapaian' => $filterStatusCapaian,
                'units' => $units,
            ]);
        }

        $filterTahun = request('tahun');
        $pdsaList = DB::table('tbl_pdsa_assignments as a')
            ->leftJoin('tbl_indikator as i', 'a.indikator_id', '=', 'i.id')
            ->select(
                'a.id',
                'a.status_pdsa',
                'a.quarter',
                'a.tahun',
                'a.deadline',
                'a.catatan_mutu',
                'a.catatan_revisi',
                'i.nama_indikator'
            )
            ->where('a.unit_id', $user->unit_id)
            ->when($filterTahun, function($query) use ($filterTahun) {
                $query->where('a.tahun', $filterTahun);
            })
            ->whereIn('a.status_pdsa', ['assigned', 'proses', 'revised', 'submitted', 'approved'])
            ->orderBy('a.tahun', 'desc')
            ->get();

        return view('menu.IndikatorMutu.pdsa.index', [
            'data' => collect(),
            'pdsaList' => $pdsaList,
            'pdsaTotal' => $pdsaList->count(),
            'tahunList' => $tahunList,
        ]);
    }

    /**
     * MUTU - TUGASKAN PDSA
     */
    public function assign(Request $request)
    {
        $validated = $request->validate([
            'indikator_id' => 'required|integer',
            'unit_id' => 'required|integer',
            'tahun' => 'required|integer',
            'quarter' => 'required|in:Q1,Q2,Q3,Q4',
            'deadline' => 'nullable|date',
            'catatan_mutu' => 'nullable|string',
        ]);

        $exists = DB::table('tbl_pdsa_assignments')
            ->where('indikator_id', $validated['indikator_id'])
            ->where('unit_id', $validated['unit_id'])
            ->where('tahun', $validated['tahun'])
            ->where('quarter', $validated['quarter'])
            ->exists();

        if ($exists) {
            return back()->with('error', 'PDSA untuk periode ini sudah ditugaskan');
        }

        DB::table('tbl_pdsa_assignments')->insert([
            'indikator_id' => $validated['indikator_id'],
            'unit_id' => $validated['unit_id'],
            'tahun' => $validated['tahun'],
            'quarter' => $validated['quarter'],
            'deadline' => $validated['deadline'] ?? null,
            'catatan_mutu' => $validated['catatan_mutu'] ?? null,
            'status_pdsa' => 'assigned',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->clearPdsaCache($validated['unit_id']);

        return back()->with('success', 'PDSA berhasil ditugaskan');
    }



    /**
     * DETAIL PDSA (MUTU & ADMIN - READ ONLY)
     */
    public function show($id)
    {
        $pdsa = DB::table('tbl_pdsa_assignments as a')
            ->leftJoin('tbl_pdsa as p', 'a.id', '=', 'p.assignment_id')
            ->leftJoin('tbl_indikator as i', 'a.indikator_id', '=', 'i.id')
            ->leftJoin('tbl_unit as u', 'a.unit_id', '=', 'u.id')
            ->select(
                'a.*',
                'i.nama_indikator',
                'u.nama_unit',
                'p.plan',
                'p.do',
                'p.study',
                'p.action',
                'p.dampak_primer',
                'p.dampak_sekunder',
                'p.rencana_tindak_lanjut'
            )
            ->where('a.id', $id)
            ->first();

        return view('menu.IndikatorMutu.pdsa.show', compact('pdsa'));
    }

    /**
     * FORM SUBMIT (UNIT)
     */
    public function formSubmit($id)
    {
        $user = Auth::user();

        $assignment = DB::table('tbl_pdsa_assignments as a')
            ->leftJoin('tbl_indikator as i', 'a.indikator_id', '=', 'i.id')
            ->leftJoin('tbl_pdsa as p', 'a.id', '=', 'p.assignment_id')
            ->select(
                'a.*',
                'i.nama_indikator',
                'p.plan',
                'p.do',
                'p.study',
                'p.action',
                'p.dampak_primer',
                'p.dampak_sekunder',
                'p.rencana_tindak_lanjut'
            )
            ->where('a.id', $id)
            ->first();

        if (
            !$assignment ||
            $assignment->unit_id != $user->unit_id ||
            !in_array($assignment->status_pdsa, ['assigned', 'proses'])
        ) {
            abort(403);
        }

        return view('menu.IndikatorMutu.pdsa.submit', compact('assignment'));
    }

    /**
     * SUBMIT PDSA (UNIT)
     */
    public function submit(Request $request, $id)
    {
        $user = Auth::user();
        $isDraft = $request->input('action_type') === 'draft';

        $rules = [
            'plan' => $isDraft ? 'nullable|string' : 'required|string',
            'do' => $isDraft ? 'nullable|string' : 'required|string',
            'study' => $isDraft ? 'nullable|string' : 'required|string',
            'action' => $isDraft ? 'nullable|string' : 'required|string',
            'dampak_primer' => 'nullable|string',
            'dampak_sekunder' => 'nullable|string',
            'rencana_tindak_lanjut' => 'nullable|string',
        ];

        $data = $request->validate($rules);
        unset($data['action_type']);

        DB::table('tbl_pdsa')->updateOrInsert(
            ['assignment_id' => $id],
            array_merge($data, [
                'created_by' => Auth::id(),
                'updated_at' => now()
            ])
        );

        $assignment = DB::table('tbl_pdsa_assignments')->where('id', $id)->first();
        if (!$assignment) {
            abort(404);
        }

        if ($isDraft) {
            $newStatus = ($assignment->status_pdsa === 'revised') ? 'revised' : 'proses';
        } else {
            $newStatus = 'submitted';
        }

        $updateData = [
            'status_pdsa' => $newStatus,
            'updated_at' => now()
        ];
        if (!$isDraft) {
            $updateData['catatan_revisi'] = null;
        }

        DB::table('tbl_pdsa_assignments')
            ->where('id', $id)
            ->update($updateData);

        $this->clearPdsaCache($assignment->unit_id ?? null);

        if ($isDraft) {
            $pesan = ($assignment->status_pdsa === 'revised')
                ? 'Draf perbaikan revisi berhasil disimpan. Anda dapat melanjutkannya kembali nanti.'
                : 'Draf PDSA berhasil disimpan. Anda dapat melanjutkannya kapan saja.';
            return back()->with('success', $pesan);
        }

        return redirect()->route('pdsa.index')->with('success', 'PDSA berhasil dikirim ke Tim Mutu.');
    }

    /**
     * FORM EDIT (UNIT & MUTU)
     */
    public function edit($id)
    {
        $user = Auth::user();

        $pdsa = DB::table('tbl_pdsa_assignments as a')
            ->leftJoin('tbl_pdsa as p', 'a.id', '=', 'p.assignment_id')
            ->select(
                'a.*',
                'p.plan',
                'p.do',
                'p.study',
                'p.action',
                'p.dampak_primer',
                'p.dampak_sekunder',
                'p.rencana_tindak_lanjut'
            )
            ->where('a.id', $id)
            ->first();

        if (!$pdsa)
            abort(404);

        $isMutu = in_array($user->unit_id, [1, 2]);

        if (!$isMutu) {
            if ($pdsa->unit_id != $user->unit_id)
                abort(403);
            if ($pdsa->status_pdsa === 'approved')
                abort(403);
        }

        return view('menu.IndikatorMutu.pdsa.edit', compact('pdsa', 'isMutu'));
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $isMutu = in_array($user->unit_id, [1, 2]);
        $isDraft = !$isMutu && $request->input('action_type') === 'draft';

        $rules = [
            'plan' => $isDraft ? 'nullable|string' : 'required|string',
            'do' => $isDraft ? 'nullable|string' : 'required|string',
            'study' => $isDraft ? 'nullable|string' : 'required|string',
            'action' => $isDraft ? 'nullable|string' : 'required|string',
            'dampak_primer' => 'nullable|string',
            'dampak_sekunder' => 'nullable|string',
            'rencana_tindak_lanjut' => 'nullable|string',
        ];

        $data = $request->validate($rules);
        unset($data['action_type']);

        DB::table('tbl_pdsa')->updateOrInsert(
            ['assignment_id' => $id],
            array_merge($data, [
                'created_by' => Auth::id(),
                'updated_at' => now()
            ])
        );

        $assignment = DB::table('tbl_pdsa_assignments')->where('id', $id)->first();
        if (!$assignment) {
            abort(404);
        }

        if (!$isMutu) {
            if ($isDraft) {
                $newStatus = ($assignment->status_pdsa === 'revised') ? 'revised' : 'proses';
            } else {
                $newStatus = 'submitted';
            }

            $updateData = [
                'status_pdsa' => $newStatus,
                'updated_at' => now(),
            ];
            if (!$isDraft) {
                $updateData['catatan_revisi'] = null;
            }

            DB::table('tbl_pdsa_assignments')
                ->where('id', $id)
                ->update($updateData);

            $this->clearPdsaCache($assignment->unit_id ?? null);

            if ($isDraft) {
                $pesan = ($assignment->status_pdsa === 'revised')
                    ? 'Draf perbaikan revisi berhasil disimpan. Anda dapat melanjutkannya kembali nanti.'
                    : 'Draf PDSA berhasil disimpan.';
                return back()->with('success', $pesan);
            }

            return redirect()
                ->route('pdsa.index')
                ->with('success', 'PDSA berhasil dikirim ke Tim Mutu.');
        }

        $this->clearPdsaCache($assignment->unit_id ?? null);

        return redirect()
            ->route('pdsa.show', $id)
            ->with('success', 'PDSA berhasil diperbarui.');
    }

    public function approve($id)
    {
        $user = Auth::user();

        if (!in_array($user->unit_id, [1, 2])) {
            abort(403, 'Anda tidak berhak melakukan approve');
        }

        $assignment = DB::table('tbl_pdsa_assignments')
            ->where('id', $id)
            ->first();

        if (!$assignment) {
            abort(404);
        }

        // Update status PDSA
        DB::table('tbl_pdsa_assignments')
            ->where('id', $id)
            ->update([
                'status_pdsa' => 'approved',
                'catatan_revisi' => null,
                'updated_at' => now(),
            ]);

        $this->clearPdsaCache($assignment->unit_id);

        return redirect()
            ->route('pdsa.show', $id)
            ->with('success', 'PDSA berhasil di-approve');
    }

    public function revise(Request $request, $id)
    {
        $user = Auth::user();

        if (!in_array($user->unit_id, [1, 2])) {
            abort(403, 'Anda tidak berhak melakukan revisi');
        }

        $request->validate([
            'catatan_revisi' => 'nullable|string',
            'catatan_mutu' => 'nullable|string'
        ]);

        $catatanRevisi = $request->input('catatan_revisi') ?: $request->input('catatan_mutu');

        if (empty($catatanRevisi)) {
            return back()->with('error', 'Catatan revisi wajib diisi');
        }

        $assignment = DB::table('tbl_pdsa_assignments')
            ->where('id', $id)
            ->first();

        if (!$assignment) {
            abort(404);
        }

        DB::table('tbl_pdsa_assignments')
            ->where('id', $id)
            ->update([
                'status_pdsa' => 'revised',
                'catatan_revisi' => $catatanRevisi,
                'updated_at' => now(),
            ]);

        $this->clearPdsaCache($assignment->unit_id);

        return redirect()
            ->route('pdsa.show', $id)
            ->with('success', 'PDSA dikembalikan untuk revisi');
    }

    /**
     * UPDATE CATATAN MUTU & DEADLINE (MUTU)
     */
    public function updateCatatan(Request $request, $id)
    {
        $user = Auth::user();

        if (!in_array($user->unit_id, [1, 2])) {
            abort(403, 'Anda tidak berhak mengubah catatan penugasan');
        }

        $validated = $request->validate([
            'catatan_mutu' => 'nullable|string',
            'catatan_revisi' => 'nullable|string',
            'deadline' => 'nullable|date',
        ]);

        $assignment = DB::table('tbl_pdsa_assignments')
            ->where('id', $id)
            ->first();

        if (!$assignment) {
            abort(404);
        }

        $updateData = [
            'catatan_mutu' => $validated['catatan_mutu'] ?? null,
            'deadline' => $validated['deadline'] ?? null,
            'updated_at' => now(),
        ];

        if ($request->has('catatan_revisi')) {
            $updateData['catatan_revisi'] = $validated['catatan_revisi'] ?? null;
        }

        DB::table('tbl_pdsa_assignments')
            ->where('id', $id)
            ->update($updateData);

        $this->clearPdsaCache($assignment->unit_id);

        return back()->with('success', 'Penugasan dan catatan berhasil diperbarui');
    }

    private function clearPdsaCache($unitId = null)
    {
        Cache::forget('dashboard_total_pdsa_aktif_all');
        Cache::forget('dashboard_total_pdsa_all');
        Cache::forget('dashboard_pdsa_list_all');
        if ($unitId) {
            Cache::forget('dashboard_total_pdsa_aktif_' . $unitId);
            Cache::forget('dashboard_total_pdsa_' . $unitId);
            Cache::forget('dashboard_pdsa_list_' . $unitId);
        }
    }
}
