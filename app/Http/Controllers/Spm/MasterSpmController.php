<?php

namespace App\Http\Controllers\Spm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Services\IndikatorMutuService;

class MasterSpmController extends Controller
{
    protected $indikatorService;

    public function __construct(IndikatorMutuService $indikatorService)
    {
        $this->indikatorService = $indikatorService;
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        $periodes = DB::table('tbl_periode')
            ->orderBy('tahun', 'desc')
            ->get();

        $periodeAktif = $this->indikatorService->getPeriodeAktif();

        $periodeId = $request->filled('periode_id')
            ? $request->periode_id
            : ($periodeAktif->id ?? null);
            
        $periodeDipilih = DB::table('tbl_periode')->where('id', $periodeId)->first();

        $query = DB::table('tbl_spm')
            ->leftJoin('tbl_unit', 'tbl_unit.id', '=', 'tbl_spm.unit_id')
            ->join('tbl_spm_periode as ip_filter', function ($join) use ($periodeId) {
                $join->on('tbl_spm.id', '=', 'ip_filter.spm_id');
                if ($periodeId) {
                    $join->where('ip_filter.periode_id', $periodeId);
                }
            })
            ->leftJoin('tbl_spm_periode as ip_aktif', function ($join) use ($periodeAktif) {
                $join->on('tbl_spm.id', '=', 'ip_aktif.spm_id');
                if ($periodeAktif) {
                    $join->where('ip_aktif.periode_id', $periodeAktif->id);
                }
            })
            ->select(
                'tbl_spm.*',
                'tbl_unit.nama_unit',
                'ip_filter.status as status_periode',
                'ip_aktif.id as sudah_di_periode_aktif'
            );

        $isAdminMutu = $user->hasPermission('cap_indikator_semua_unit');
        $userUnitIds = $user->unitIds();

        if (!$isAdminMutu) {
            $query->whereIn('tbl_spm.unit_id', $userUnitIds);
            if ($request->filled('unit_id') && $user->hasUnit((int) $request->unit_id)) {
                $query->where('tbl_spm.unit_id', (int) $request->unit_id);
            }
        } elseif ($request->filled('unit_id')) {
            $query->where('tbl_spm.unit_id', (int) $request->unit_id);
        }

        $spms = $query->orderBy('tbl_spm.id', 'ASC')->get();
        $units = $isAdminMutu
            ? DB::table('tbl_unit')->orderBy('nama_unit', 'ASC')->get()
            : DB::table('tbl_unit')->whereIn('id', $userUnitIds)->orderBy('nama_unit', 'ASC')->get();

        return view('menu.spm.master-spm.index', compact('spms', 'units', 'periodes', 'periodeDipilih', 'periodeAktif'));
    }

    public function create()
    {
        $user = Auth::user();
        $units = null;
        $unitUser = null;

        if ($user->hasPermission('cap_indikator_semua_unit')) {
            $units = DB::table('tbl_unit')->where('status_unit', 'aktif')->orderBy('nama_unit', 'ASC')->get();
        } elseif ($user->hasMultipleUnits()) {
            $units = DB::table('tbl_unit')->where('status_unit', 'aktif')->whereIn('id', $user->unitIds())->orderBy('nama_unit', 'ASC')->get();
        } else {
            $unitUser = DB::table('tbl_unit')->where('id', $user->unit_id)->first();
        }

        return view('menu.spm.master-spm.create', compact('units', 'unitUser'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user->hasPermission('cap_indikator_semua_unit')) {
            if (!$user->hasMultipleUnits()) {
                $request->merge(['unit_id' => $user->unit_id]);
            } elseif (!$user->hasUnit((int) $request->unit_id)) {
                return back()->withInput()->withErrors(['unit_id' => 'Anda tidak memiliki akses ke unit yang dipilih.']);
            }
        }

        $request->validate([
            'nama_spm' => 'required|string',
            'unit_id' => 'required|exists:tbl_unit,id',
            'sub_unit' => 'nullable|string|max:150',
            'target_spm' => 'required|numeric',
            'arah_target' => 'required|in:lebih_besar,lebih_kecil,range',
            'target_min' => 'nullable|numeric',
            'target_max' => 'nullable|numeric',
            'status_spm' => 'required|in:aktif,non-aktif',
            'keterangan' => 'nullable|string',
        ]);

        if ($request->arah_target === 'range' && ($request->target_min === null || $request->target_max === null)) {
            return back()->withErrors(['range' => 'Target min/max wajib diisi untuk tipe range.']);
        }

        $subUnit = trim((string) $request->input('sub_unit', ''));
        $subUnit = $subUnit === '' ? null : $subUnit;

        $periodeAktif = $this->indikatorService->getPeriodeAktif();

        DB::beginTransaction();

        try {
            $spmId = DB::table('tbl_spm')->insertGetId([
                'nama_spm' => $request->nama_spm,
                'unit_id' => $request->unit_id,
                'sub_unit' => $subUnit,
                'target_spm' => $request->target_spm,
                'arah_target' => $request->arah_target,
                'target_min' => $request->target_min,
                'target_max' => $request->target_max,
                'status_spm' => $request->status_spm,
                'keterangan' => $request->keterangan,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($periodeAktif) {
                DB::table('tbl_spm_periode')->insert([
                    'spm_id' => $spmId,
                    'periode_id' => $periodeAktif->id,
                    'status' => 'aktif',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::commit();
            return redirect()->route('master-spm.index')->with('success', 'SPM berhasil ditambahkan dan diset aktif di periode berjalan.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Gagal menyimpan SPM: ' . $e->getMessage()]);
        }
    }

    /**
     * Tentukan periode target saat user mengedit Master SPM.
     */
    private function resolveTargetPeriode(int $spmId, ?int $requestedPeriodeId, ?object $periodeAktif): ?object
    {
        if ($requestedPeriodeId) {
            $requested = DB::table('tbl_periode')->where('id', $requestedPeriodeId)->first();
            if ($requested) {
                return $requested;
            }
        }

        $mappedPeriodeIds = DB::table('tbl_spm_periode')
            ->where('spm_id', $spmId)
            ->distinct()
            ->pluck('periode_id')
            ->map(fn ($pid) => (int) $pid)
            ->values()
            ->all();

        if (count($mappedPeriodeIds) === 1) {
            $single = DB::table('tbl_periode')->where('id', $mappedPeriodeIds[0])->first();
            if ($single) {
                return $single;
            }
        }

        return $periodeAktif;
    }

    /**
     * Cek apakah SPM memiliki pemetaan atau histori laporan di periode/tahun selain periode target.
     */
    private function spmHasHistoryInOtherPeriod(int $spmId, ?object $targetPeriode): bool
    {
        if (!$targetPeriode) {
            return false;
        }

        $existsOtherPeriode = DB::table('tbl_spm_periode')
            ->where('spm_id', $spmId)
            ->where('periode_id', '!=', $targetPeriode->id)
            ->exists();

        if ($existsOtherPeriode) {
            return true;
        }

        return DB::table('tbl_spm_laporan_dan_analis')
            ->where('spm_id', $spmId)
            ->whereRaw('EXTRACT(YEAR FROM tanggal_laporan) != ?', [(int) $targetPeriode->tahun])
            ->exists();
    }

    public function edit(Request $request, $id)
    {
        $user = Auth::user();
        $spm = DB::table('tbl_spm')->where('id', $id)->first();
        if (!$spm) {
            return redirect()->route('master-spm.index')->with('error', 'SPM tidak ditemukan.');
        }

        if (!$user->hasPermission('cap_indikator_semua_unit') && !$user->hasUnit((int) $spm->unit_id)) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah SPM unit ini.');
        }

        $periodeAktif = $this->indikatorService->getPeriodeAktif();
        $requestedPeriodeId = $request->filled('periode_id') && is_numeric($request->periode_id)
            ? (int) $request->periode_id
            : null;
        $targetPeriode = $this->resolveTargetPeriode((int) $spm->id, $requestedPeriodeId, $periodeAktif);
        $targetPeriodeId = $targetPeriode?->id;

        if ($targetPeriode) {
            $periodeStatus = DB::table('tbl_spm_periode')
                ->where('spm_id', $spm->id)
                ->where('periode_id', $targetPeriode->id)
                ->value('status');
            if ($periodeStatus) {
                $spm->status_spm = $periodeStatus;
            }
        }

        $queryUnits = DB::table('tbl_unit')
            ->where(function ($q) use ($spm) {
                $q->where('status_unit', 'aktif')
                    ->orWhere('id', (int) $spm->unit_id);
            })
            ->orderBy('nama_unit', 'ASC');
        if (!$user->hasPermission('cap_indikator_semua_unit')) {
            $queryUnits->whereIn('id', $user->unitIds());
        }
        $units = $queryUnits->get();

        return view('menu.spm.master-spm.edit', compact('spm', 'units', 'targetPeriode', 'targetPeriodeId'));
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $spm = DB::table('tbl_spm')->where('id', $id)->first();
        if (!$spm) {
            return redirect()->route('master-spm.index')->with('error', 'SPM tidak ditemukan.');
        }

        if (!$user->hasPermission('cap_indikator_semua_unit')) {
            if (!$user->hasUnit((int) $spm->unit_id)) {
                abort(403, 'Anda tidak memiliki akses untuk mengubah SPM unit lain.');
            }
            if ($request->filled('unit_id') && !$user->hasUnit((int) $request->unit_id)) {
                abort(403, 'Anda tidak memiliki akses ke unit yang dipilih.');
            }
            if (!$user->hasMultipleUnits()) {
                $request->merge(['unit_id' => $spm->unit_id]);
            } elseif (!$user->hasUnit((int) $request->unit_id)) {
                abort(403, 'Anda tidak memiliki akses ke unit yang dipilih.');
            }
        }

        $request->validate([
            'nama_spm' => 'required|string',
            'unit_id' => 'required|exists:tbl_unit,id',
            'sub_unit' => 'nullable|string|max:150',
            'target_spm' => 'required|numeric',
            'arah_target' => 'required|in:lebih_besar,lebih_kecil,range',
            'target_min' => 'nullable|numeric',
            'target_max' => 'nullable|numeric',
            'status_spm' => 'required|in:aktif,non-aktif',
            'keterangan' => 'nullable|string',
        ]);

        $subUnit = trim((string) $request->input('sub_unit', ''));
        $subUnit = $subUnit === '' ? null : $subUnit;

        $periodeAktif = $this->indikatorService->getPeriodeAktif();
        $requestedPeriodeId = $request->filled('target_periode_id') && is_numeric($request->target_periode_id)
            ? (int) $request->target_periode_id
            : ($request->filled('periode_id') && is_numeric($request->periode_id) ? (int) $request->periode_id : null);
        $targetPeriode = $this->resolveTargetPeriode((int) $id, $requestedPeriodeId, $periodeAktif);
        $isTargetActivePeriod = $targetPeriode && strtolower((string) ($targetPeriode->status ?? '')) === 'aktif';

        $normNum = fn ($v) => $v === null || $v === '' ? null : round((float) $v, 4);
        $coreChanged = trim((string) $spm->nama_spm) !== trim((string) $request->nama_spm)
            || (int) $spm->unit_id !== (int) $request->unit_id
            || (string) $spm->arah_target !== (string) $request->arah_target
            || $normNum($spm->target_spm) !== $normNum($request->target_spm)
            || $normNum($spm->target_min) !== $normNum($request->target_min)
            || $normNum($spm->target_max) !== $normNum($request->target_max);

        if ($targetPeriode && $this->spmHasHistoryInOtherPeriod((int) $id, $targetPeriode) && $coreChanged) {
            DB::transaction(function () use ($spm, $request, $targetPeriode, $isTargetActivePeriod, $subUnit) {
                $now = now();
                $rootId = (int) ($spm->root_spm_id ?? $spm->id);
                $desiredStatus = $request->status_spm === 'non-aktif' ? 'non-aktif' : 'aktif';

                $newSpmId = DB::table('tbl_spm')->insertGetId([
                    'root_spm_id' => $rootId,
                    'nama_spm' => trim((string) $request->nama_spm),
                    'unit_id' => (int) $request->unit_id,
                    'sub_unit' => $subUnit,
                    'target_spm' => $request->target_spm,
                    'arah_target' => $request->arah_target,
                    'target_min' => $request->target_min,
                    'target_max' => $request->target_max,
                    'status_spm' => $isTargetActivePeriod ? $desiredStatus : 'non-aktif',
                    'keterangan' => $request->keterangan,
                    'urutan' => $spm->urutan ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $lineageIds = DB::table('tbl_spm')
                    ->where('id', $rootId)
                    ->orWhere('root_spm_id', $rootId)
                    ->pluck('id')
                    ->reject(fn ($sid) => (int) $sid === (int) $newSpmId)
                    ->values()
                    ->all();

                if (!empty($lineageIds)) {
                    DB::table('tbl_spm_periode')
                        ->whereIn('spm_id', $lineageIds)
                        ->where('periode_id', $targetPeriode->id)
                        ->delete();

                    if ($isTargetActivePeriod) {
                        DB::table('tbl_spm')
                            ->whereIn('id', $lineageIds)
                            ->update([
                                'status_spm' => 'non-aktif',
                                'updated_at' => $now,
                            ]);
                    }
                }

                DB::table('tbl_spm_periode')->insert([
                    'spm_id' => $newSpmId,
                    'periode_id' => $targetPeriode->id,
                    'status' => $desiredStatus,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });

            return redirect()
                ->route('master-spm.index', ['periode_id' => $targetPeriode->id])
                ->with(
                    'success',
                    'Perubahan SPM berhasil disimpan untuk periode ' . $targetPeriode->tahun
                    . ' (data target SPM periode lainnya tetap tersimpan).'
                );
        }

        DB::transaction(function () use ($id, $spm, $request, $targetPeriode, $isTargetActivePeriod, $subUnit) {
            $now = now();
            DB::table('tbl_spm')->where('id', $id)->update([
                'nama_spm' => $request->nama_spm,
                'unit_id' => $request->unit_id,
                'sub_unit' => $subUnit,
                'target_spm' => $request->target_spm,
                'arah_target' => $request->arah_target,
                'target_min' => $request->target_min,
                'target_max' => $request->target_max,
                'status_spm' => $isTargetActivePeriod ? $request->status_spm : $spm->status_spm,
                'keterangan' => $request->keterangan,
                'updated_at' => $now,
            ]);

            if ($targetPeriode) {
                DB::table('tbl_spm_periode')
                    ->where('spm_id', $id)
                    ->where('periode_id', $targetPeriode->id)
                    ->update([
                        'status' => $request->status_spm,
                        'updated_at' => $now,
                    ]);
            }
        });

        return redirect()
            ->route('master-spm.index', $targetPeriode ? ['periode_id' => $targetPeriode->id] : [])
            ->with('success', 'SPM berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $spm = DB::table('tbl_spm')->where('id', $id)->first();
        if (!$spm) {
            return redirect()->route('master-spm.index')->with('error', 'SPM tidak ditemukan.');
        }

        if (!$user || (!$user->hasPermission('cap_indikator_semua_unit') && !$user->hasUnit((int) $spm->unit_id))) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus SPM unit lain.');
        }

        $adaLaporan = DB::table('tbl_spm_laporan_dan_analis')->where('spm_id', $id)->exists()
            || DB::table('tbl_spm_hasil_analisa')->where('spm_id', $id)->exists();

        if ($adaLaporan) {
            return redirect()->route('master-spm.index')
                ->with('error', 'SPM ini sudah memiliki histori laporan/analisa sehingga tidak dapat dihapus permanen. Silakan ubah statusnya menjadi Non-Aktif.');
        }

        try {
            DB::transaction(function () use ($id) {
                DB::table('tbl_spm_periode')->where('spm_id', $id)->delete();
                DB::table('tbl_spm')->where('id', $id)->delete();
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return redirect()->route('master-spm.index')
                ->with('error', 'SPM tidak dapat dihapus karena masih terhubung dengan data lain. Silakan ubah statusnya menjadi Non-Aktif.');
        }

        return redirect()->route('master-spm.index')->with('success', 'SPM berhasil dihapus.');
    }

    public function setPeriodeAktif($id)
    {
        $user = Auth::user();
        $spm = DB::table('tbl_spm')->where('id', $id)->first();
        if (!$spm) {
            abort(404, 'SPM tidak ditemukan.');
        }

        if (!$user || (!$user->hasPermission('cap_indikator_semua_unit') && !$user->hasUnit((int) $spm->unit_id))) {
            abort(403, 'Anda tidak memiliki akses untuk mengaktifkan SPM unit lain.');
        }

        $periodeAktif = $this->indikatorService->getPeriodeAktif();

        if (!$periodeAktif) {
            return back()->withErrors([
                'periode' => 'Tidak ada periode aktif. Silakan aktifkan periode terlebih dahulu.'
            ]);
        }

        $exists = DB::table('tbl_spm_periode')
            ->where('spm_id', $id)
            ->where('periode_id', $periodeAktif->id)
            ->exists();

        if ($exists) {
            return back()->with('info', 'SPM tersebut sudah masuk dalam periode aktif.');
        }

        DB::table('tbl_spm_periode')->insert([
            'spm_id' => $id,
            'periode_id' => $periodeAktif->id,
            'status' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'SPM berhasil ditambahkan ke periode pengumpulan berjalan.');
    }
}
