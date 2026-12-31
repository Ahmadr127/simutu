<?php

namespace App\Http\Controllers\Spm;

use App\Http\Controllers\Controller;
use App\Models\Spm;
use App\Services\IndikatorMutuService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
            $filterIds = $userUnitIds;
            if ($request->filled('unit_id') && $user->hasUnit((int) $request->unit_id)) {
                $filterIds = [(int) $request->unit_id];
            }
            $query->whereExists(function ($sub) use ($filterIds) {
                $sub->select(DB::raw(1))
                    ->from('tbl_spm_unit as su')
                    ->whereColumn('su.spm_id', 'tbl_spm.id')
                    ->whereIn('su.unit_id', !empty($filterIds) ? $filterIds : [-1]);
            });
        } elseif ($request->filled('unit_id')) {
            $filterUid = (int) $request->unit_id;
            $query->whereExists(function ($sub) use ($filterUid) {
                $sub->select(DB::raw(1))
                    ->from('tbl_spm_unit as su')
                    ->whereColumn('su.spm_id', 'tbl_spm.id')
                    ->where('su.unit_id', $filterUid);
            });
        }

        $spms = $query
            ->orderByRaw('COALESCE(tbl_spm.urutan, 999999) ASC')
            ->orderBy('tbl_spm.id', 'ASC')
            ->get();

        // Enrich unit list per SPM (1 batch query, bebas N+1)
        $unitsMap = Spm::unitsMapBySpmIds($spms->pluck('id')->all());
        foreach ($spms as $spm) {
            $list = $unitsMap[(int) $spm->id] ?? [];
            if (empty($list) && $spm->unit_id) {
                $list = [[
                    'id' => (int) $spm->unit_id,
                    'nama_unit' => (string) ($spm->nama_unit ?? '-'),
                    'urutan' => 0,
                ]];
            }
            $spm->units_list = $list;
            $spm->unit_ids = array_column($list, 'id');
            $spm->is_multi_unit = count($list) > 1;
            $spm->unit_label = !empty($list) ? implode(', ', array_column($list, 'nama_unit')) : ($spm->nama_unit ?? '-');
            $spm->uses_analisa_per_unit = $spm->is_multi_unit && (($spm->mode_analisa ?? Spm::MODE_ANALISA_GABUNGAN) === Spm::MODE_ANALISA_PER_UNIT);
        }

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

    /**
     * Normalisasi input unit_ids[] (mendukung fallback unit_id tunggal untuk kompatibilitas).
     *
     * @return array<int>
     */
    private function extractUnitIdsFromRequest(Request $request): array
    {
        $raw = $request->input('unit_ids');
        if (is_array($raw)) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $raw), fn ($v) => $v > 0)));
            if (!empty($ids)) {
                return $ids;
            }
        }

        if ($request->filled('unit_id') && is_numeric($request->unit_id)) {
            $single = (int) $request->unit_id;
            return $single > 0 ? [$single] : [];
        }

        return [];
    }

    /**
     * Sinkronisasi daftar unit_ids ke tabel pivot tbl_spm_unit secara terurut.
     */
    private function syncSpmUnits(int $spmId, array $unitIds, $now): void
    {
        DB::table('tbl_spm_unit')
            ->where('spm_id', $spmId)
            ->whereNotIn('unit_id', $unitIds)
            ->delete();

        $existing = DB::table('tbl_spm_unit')
            ->where('spm_id', $spmId)
            ->pluck('id', 'unit_id')
            ->all();

        foreach (array_values($unitIds) as $urutan => $uid) {
            if (isset($existing[$uid])) {
                DB::table('tbl_spm_unit')
                    ->where('id', $existing[$uid])
                    ->update([
                        'urutan' => $urutan,
                        'updated_at' => $now,
                    ]);
            } else {
                DB::table('tbl_spm_unit')->insert([
                    'spm_id' => $spmId,
                    'unit_id' => $uid,
                    'urutan' => $urutan,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $isAdminMutu = $user->hasPermission('cap_indikator_semua_unit');

        $unitIds = $this->extractUnitIdsFromRequest($request);
        if (!$isAdminMutu) {
            if (!$user->hasMultipleUnits()) {
                $unitIds = [(int) $user->unit_id];
            } else {
                foreach ($unitIds as $uid) {
                    if (!$user->hasUnit($uid)) {
                        return back()->withInput()->withErrors(['unit_ids' => 'Anda tidak memiliki akses ke salah satu unit yang dipilih.']);
                    }
                }
            }
        }

        $request->merge(['unit_ids' => $unitIds]);

        $request->validate([
            'nama_spm' => 'required|string|max:255',
            'unit_ids' => 'required|array|min:1',
            'unit_ids.*' => 'integer|exists:tbl_unit,id',
            'sub_unit' => 'nullable|string|max:150',
            'mode_analisa' => 'nullable|in:gabungan,per_unit',
            'target_spm' => 'required_unless:arah_target,range|nullable|numeric',
            'arah_target' => 'required|in:lebih_besar,lebih_kecil,range',
            'target_min' => 'nullable|numeric',
            'target_max' => 'nullable|numeric',
            'status_spm' => 'required|in:aktif,non-aktif',
            'keterangan' => 'nullable|string',
        ], [
            'unit_ids.required' => 'Pilih minimal 1 unit untuk SPM ini.',
            'unit_ids.min' => 'Pilih minimal 1 unit untuk SPM ini.',
        ]);

        if ($request->arah_target === 'range' && ($request->target_min === null || $request->target_max === null)) {
            return back()->withInput()->withErrors(['range' => 'Target min/max wajib diisi untuk tipe range.']);
        }

        // Pastikan seluruh unit yang dipilih berstatus aktif
        $inactiveUnits = DB::table('tbl_unit')
            ->whereIn('id', $unitIds)
            ->where('status_unit', '!=', 'aktif')
            ->pluck('nama_unit')
            ->all();
        if (!empty($inactiveUnits)) {
            return back()->withInput()->withErrors([
                'unit_ids' => 'Unit berikut berstatus non-aktif dan tidak dapat dipilih: ' . implode(', ', $inactiveUnits),
            ]);
        }

        $subUnit = trim((string) $request->input('sub_unit', ''));
        $subUnit = $subUnit === '' ? null : $subUnit;

        $modeAnalisa = count($unitIds) > 1
            ? (string) $request->input('mode_analisa', Spm::MODE_ANALISA_GABUNGAN)
            : Spm::MODE_ANALISA_GABUNGAN;

        $targetSpm = $request->arah_target === 'range'
            ? ($request->target_spm ?? $request->target_min)
            : $request->target_spm;

        $periodeAktif = $this->indikatorService->getPeriodeAktif();

        DB::beginTransaction();

        try {
            $now = now();
            $spmId = DB::table('tbl_spm')->insertGetId([
                'nama_spm' => trim((string) $request->nama_spm),
                'unit_id' => $unitIds[0],
                'sub_unit' => $subUnit,
                'mode_analisa' => $modeAnalisa,
                'target_spm' => $targetSpm,
                'arah_target' => $request->arah_target,
                'target_min' => $request->target_min,
                'target_max' => $request->target_max,
                'status_spm' => $request->status_spm,
                'keterangan' => $request->keterangan,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->syncSpmUnits((int) $spmId, $unitIds, $now);

            if ($periodeAktif) {
                DB::table('tbl_spm_periode')->insert([
                    'spm_id' => $spmId,
                    'periode_id' => $periodeAktif->id,
                    'status' => 'aktif',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::commit();

            return redirect()->route('master-spm.index')->with('success', 'SPM berhasil ditambahkan dan diset aktif di periode berjalan.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->withErrors(['error' => 'Gagal menyimpan SPM: ' . $e->getMessage()]);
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

    /**
     * Ambil daftar unit_id yang sudah memiliki data laporan atau analisa untuk spm_id tertentu.
     *
     * @return array<int>
     */
    private function unitIdsWithExistingData(int $spmId, ?int $filterYear = null): array
    {
        $lapQuery = DB::table('tbl_spm_laporan_dan_analis')
            ->where('spm_id', $spmId);
        if ($filterYear !== null) {
            $lapQuery->whereRaw('EXTRACT(YEAR FROM tanggal_laporan) = ?', [$filterYear]);
        }
        $lapUnits = $lapQuery->distinct()->pluck('unit_id')->map(fn ($v) => (int) $v)->all();

        $anaQuery = DB::table('tbl_spm_hasil_analisa')
            ->where('spm_id', $spmId);
        if ($filterYear !== null) {
            $anaQuery->whereRaw('EXTRACT(YEAR FROM tanggal_analisa) = ?', [$filterYear]);
        }
        $anaUnits = $anaQuery->distinct()->pluck('unit_id')->map(fn ($v) => (int) $v)->all();

        return array_values(array_unique(array_merge($lapUnits, $anaUnits)));
    }

    public function edit(Request $request, $id)
    {
        $user = Auth::user();
        $spm = DB::table('tbl_spm')->where('id', $id)->first();
        if (!$spm) {
            return redirect()->route('master-spm.index')->with('error', 'SPM tidak ditemukan.');
        }

        $selectedUnitIds = Spm::unitIdsForSpm((int) $spm->id, (int) $spm->unit_id);

        if (!$user->hasPermission('cap_indikator_semua_unit') && empty(array_intersect($user->unitIds(), $selectedUnitIds))) {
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

        $willUseCowIfCoreChanged = $targetPeriode && $this->spmHasHistoryInOtherPeriod((int) $spm->id, $targetPeriode);
        $lockedUnitIds = $this->unitIdsWithExistingData(
            (int) $spm->id,
            $willUseCowIfCoreChanged ? (int) $targetPeriode->tahun : null
        );

        $hasExistingAnalisa = DB::table('tbl_spm_hasil_analisa')
            ->where('spm_id', $spm->id)
            ->when($targetPeriode, fn ($q) => $q->whereRaw('EXTRACT(YEAR FROM tanggal_analisa) = ?', [(int) $targetPeriode->tahun]))
            ->exists();

        $queryUnits = DB::table('tbl_unit')
            ->where(function ($q) use ($selectedUnitIds) {
                $q->where('status_unit', 'aktif')
                    ->orWhereIn('id', !empty($selectedUnitIds) ? $selectedUnitIds : [-1]);
            })
            ->orderBy('nama_unit', 'ASC');
        if (!$user->hasPermission('cap_indikator_semua_unit')) {
            $allowedDisplayIds = array_values(array_unique(array_merge($user->unitIds(), $selectedUnitIds)));
            $queryUnits->whereIn('id', $allowedDisplayIds);
        }
        $units = $queryUnits->get();

        return view('menu.spm.master-spm.edit', compact(
            'spm',
            'units',
            'selectedUnitIds',
            'lockedUnitIds',
            'hasExistingAnalisa',
            'willUseCowIfCoreChanged',
            'targetPeriode',
            'targetPeriodeId'
        ));
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $spm = DB::table('tbl_spm')->where('id', $id)->first();
        if (!$spm) {
            return redirect()->route('master-spm.index')->with('error', 'SPM tidak ditemukan.');
        }

        $currentUnitIds = Spm::unitIdsForSpm((int) $spm->id, (int) $spm->unit_id);
        $isAdminMutu = $user->hasPermission('cap_indikator_semua_unit');

        if (!$isAdminMutu && empty(array_intersect($user->unitIds(), $currentUnitIds))) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah SPM unit lain.');
        }

        $unitIds = $this->extractUnitIdsFromRequest($request);
        if (!$isAdminMutu) {
            if (!$user->hasMultipleUnits() && count($currentUnitIds) === 1) {
                $unitIds = $currentUnitIds;
            } else {
                // Non-admin tidak boleh menambah atau menghapus unit di luar kewenangannya
                $added = array_diff($unitIds, $currentUnitIds);
                $removed = array_diff($currentUnitIds, $unitIds);
                foreach (array_merge($added, $removed) as $changedUid) {
                    if (!$user->hasUnit((int) $changedUid)) {
                        abort(403, 'Anda tidak memiliki akses untuk mengubah keanggotaan unit yang bukan binaan Anda.');
                    }
                }
            }
        }

        $request->merge(['unit_ids' => $unitIds]);

        $request->validate([
            'nama_spm' => 'required|string|max:255',
            'unit_ids' => 'required|array|min:1',
            'unit_ids.*' => 'integer|exists:tbl_unit,id',
            'sub_unit' => 'nullable|string|max:150',
            'mode_analisa' => 'nullable|in:gabungan,per_unit',
            'target_spm' => 'required_unless:arah_target,range|nullable|numeric',
            'arah_target' => 'required|in:lebih_besar,lebih_kecil,range',
            'target_min' => 'nullable|numeric',
            'target_max' => 'nullable|numeric',
            'status_spm' => 'required|in:aktif,non-aktif',
            'keterangan' => 'nullable|string',
        ], [
            'unit_ids.required' => 'Pilih minimal 1 unit untuk SPM ini.',
            'unit_ids.min' => 'Pilih minimal 1 unit untuk SPM ini.',
        ]);

        if ($request->arah_target === 'range' && ($request->target_min === null || $request->target_max === null)) {
            return back()->withInput()->withErrors(['range' => 'Target min/max wajib diisi untuk tipe range.']);
        }

        $subUnit = trim((string) $request->input('sub_unit', ''));
        $subUnit = $subUnit === '' ? null : $subUnit;

        $newModeAnalisa = count($unitIds) > 1
            ? (string) $request->input('mode_analisa', Spm::MODE_ANALISA_GABUNGAN)
            : Spm::MODE_ANALISA_GABUNGAN;
        $oldModeAnalisa = (string) ($spm->mode_analisa ?? Spm::MODE_ANALISA_GABUNGAN);

        $targetSpm = $request->arah_target === 'range'
            ? ($request->target_spm ?? $request->target_min)
            : $request->target_spm;

        $periodeAktif = $this->indikatorService->getPeriodeAktif();
        $requestedPeriodeId = $request->filled('target_periode_id') && is_numeric($request->target_periode_id)
            ? (int) $request->target_periode_id
            : ($request->filled('periode_id') && is_numeric($request->periode_id) ? (int) $request->periode_id : null);
        $targetPeriode = $this->resolveTargetPeriode((int) $id, $requestedPeriodeId, $periodeAktif);
        $isTargetActivePeriod = $targetPeriode && strtolower((string) ($targetPeriode->status ?? '')) === 'aktif';

        $sortedOldUnits = $currentUnitIds;
        $sortedNewUnits = $unitIds;
        sort($sortedOldUnits);
        sort($sortedNewUnits);

        $normNum = fn ($v) => $v === null || $v === '' ? null : round((float) $v, 4);
        $coreChanged = trim((string) $spm->nama_spm) !== trim((string) $request->nama_spm)
            || $sortedOldUnits !== $sortedNewUnits
            || $oldModeAnalisa !== $newModeAnalisa
            || (string) $spm->arah_target !== (string) $request->arah_target
            || $normNum($spm->target_spm) !== $normNum($targetSpm)
            || $normNum($spm->target_min) !== $normNum($request->target_min)
            || $normNum($spm->target_max) !== $normNum($request->target_max);

        $willCopyOnWrite = $targetPeriode
            && $this->spmHasHistoryInOtherPeriod((int) $id, $targetPeriode)
            && $coreChanged;

        // Cegah penghapusan unit yang sudah memiliki histori laporan/analisa agar tidak yatim
        $removedUnitIds = array_values(array_diff($currentUnitIds, $unitIds));
        if (!empty($removedUnitIds)) {
            $unitsWithData = $this->unitIdsWithExistingData(
                (int) $id,
                $willCopyOnWrite ? (int) $targetPeriode->tahun : null
            );
            $blockedUnitIds = array_values(array_intersect($removedUnitIds, $unitsWithData));
            if (!empty($blockedUnitIds)) {
                $blockedNames = DB::table('tbl_unit')
                    ->whereIn('id', $blockedUnitIds)
                    ->orderBy('nama_unit')
                    ->pluck('nama_unit')
                    ->all();

                return back()->withInput()->withErrors([
                    'unit_ids' => 'Unit ' . implode(', ', $blockedNames)
                        . ' tidak dapat dihapus dari SPM ini karena sudah memiliki data laporan atau analisa tersimpan.',
                ]);
            }
        }

        // Pastikan unit baru yang ditambahkan berstatus aktif
        $addedUnitIds = array_values(array_diff($unitIds, $currentUnitIds));
        if (!empty($addedUnitIds)) {
            $inactiveAdded = DB::table('tbl_unit')
                ->whereIn('id', $addedUnitIds)
                ->where('status_unit', '!=', 'aktif')
                ->pluck('nama_unit')
                ->all();
            if (!empty($inactiveAdded)) {
                return back()->withInput()->withErrors([
                    'unit_ids' => 'Unit berikut berstatus non-aktif dan tidak dapat ditambahkan: ' . implode(', ', $inactiveAdded),
                ]);
            }
        }

        if ($willCopyOnWrite) {
            DB::transaction(function () use ($spm, $request, $targetPeriode, $isTargetActivePeriod, $subUnit, $unitIds, $newModeAnalisa, $targetSpm) {
                $now = now();
                $rootId = (int) ($spm->root_spm_id ?? $spm->id);
                $desiredStatus = $request->status_spm === 'non-aktif' ? 'non-aktif' : 'aktif';

                $newSpmId = DB::table('tbl_spm')->insertGetId([
                    'root_spm_id' => $rootId,
                    'nama_spm' => trim((string) $request->nama_spm),
                    'unit_id' => $unitIds[0],
                    'sub_unit' => $subUnit,
                    'mode_analisa' => $newModeAnalisa,
                    'target_spm' => $targetSpm,
                    'arah_target' => $request->arah_target,
                    'target_min' => $request->target_min,
                    'target_max' => $request->target_max,
                    'status_spm' => $isTargetActivePeriod ? $desiredStatus : 'non-aktif',
                    'keterangan' => $request->keterangan,
                    'urutan' => $spm->urutan ?? 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                // Sinkronkan tbl_spm_unit hanya untuk versi baru (versi lama periode sebelumnya tetap utuh!)
                $this->syncSpmUnits((int) $newSpmId, $unitIds, $now);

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
                    . ' (data target dan unit SPM periode lainnya tetap tersimpan utuh).'
                );
        }

        DB::transaction(function () use ($id, $spm, $request, $targetPeriode, $isTargetActivePeriod, $subUnit, $unitIds, $newModeAnalisa, $targetSpm) {
            $now = now();
            DB::table('tbl_spm')->where('id', $id)->update([
                'nama_spm' => trim((string) $request->nama_spm),
                'unit_id' => $unitIds[0],
                'sub_unit' => $subUnit,
                'mode_analisa' => $newModeAnalisa,
                'target_spm' => $targetSpm,
                'arah_target' => $request->arah_target,
                'target_min' => $request->target_min,
                'target_max' => $request->target_max,
                'status_spm' => $isTargetActivePeriod ? $request->status_spm : $spm->status_spm,
                'keterangan' => $request->keterangan,
                'updated_at' => $now,
            ]);

            $this->syncSpmUnits((int) $id, $unitIds, $now);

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

        $spmUnitIds = Spm::unitIdsForSpm((int) $spm->id, (int) $spm->unit_id);
        if (!$user || (!$user->hasPermission('cap_indikator_semua_unit') && empty(array_intersect($user->unitIds(), $spmUnitIds)))) {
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
                DB::table('tbl_spm_unit')->where('spm_id', $id)->delete();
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

        $spmUnitIds = Spm::unitIdsForSpm((int) $spm->id, (int) $spm->unit_id);
        if (!$user || (!$user->hasPermission('cap_indikator_semua_unit') && empty(array_intersect($user->unitIds(), $spmUnitIds)))) {
            abort(403, 'Anda tidak memiliki akses untuk mengaktifkan SPM unit lain.');
        }

        $periodeAktif = $this->indikatorService->getPeriodeAktif();

        if (!$periodeAktif) {
            return back()->withErrors([
                'periode' => 'Tidak ada periode aktif. Silakan aktifkan periode terlebih dahulu.',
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
