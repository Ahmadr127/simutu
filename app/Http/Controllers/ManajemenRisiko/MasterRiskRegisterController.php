<?php

namespace App\Http\Controllers\ManajemenRisiko;

use App\Http\Controllers\Controller;
use App\Models\ManajemenRisiko\RiskAttachment;
use App\Models\ManajemenRisiko\RiskRegister;
use App\Models\tbl_unit;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterRiskRegisterController extends Controller
{
    /**
     * Kategori yang boleh dikelola oleh user berdasarkan role.
     * - Administrator / Tim Mutu: semua kategori (tingkat_rs, tingkat_unit, ppi, k3)
     * - Role PPI: kategori ppi
     * - Role K3: kategori k3
     * - Role lain yang diberi izin master_risk_register: kategori tingkat_unit untuk unitnya sendiri
     *
     * @return array<int, string>
     */
    public static function allowedCategories(?User $user): array
    {
        if (!$user) {
            return [];
        }

        if (RiskRegisterController::isTimMutu($user)) {
            return array_keys(RiskRegister::KATEGORI_LABELS);
        }

        $allowed = [];
        if ($user->hasPermission('cap_mr_ppi')) {
            $allowed[] = RiskRegister::KATEGORI_PPI;
        }
        if ($user->hasPermission('cap_mr_k3')) {
            $allowed[] = RiskRegister::KATEGORI_K3;
        }
        if (!empty($allowed)) {
            return $allowed;
        }

        return [RiskRegister::KATEGORI_TINGKAT_UNIT];
    }

    private function canManageRisk(User $user, RiskRegister $risk): bool
    {
        if (RiskRegisterController::isTimMutu($user)) {
            return true;
        }

        $allowed = self::allowedCategories($user);
        if (!in_array($risk->kategori, $allowed, true)) {
            return false;
        }

        if ($risk->kategori === RiskRegister::KATEGORI_TINGKAT_UNIT) {
            return $risk->unit_id !== null && $user->hasUnit((int) $risk->unit_id);
        }

        return true;
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $isTimMutu = RiskRegisterController::isTimMutu($user);
        $allowedCategories = self::allowedCategories($user);

        $tahunBerjalan = (int) now()->year;
        $selectedTahun = $request->filled('tahun') ? (int) $request->input('tahun') : $tahunBerjalan;
        $selectedKategori = $request->filled('kategori') && in_array((string) $request->input('kategori'), $allowedCategories, true)
            ? (string) $request->input('kategori')
            : '';
        $selectedStatus = in_array((string) $request->input('status', ''), ['aktif', 'nonaktif'], true)
            ? (string) $request->input('status')
            : '';
        $selectedUnitId = null;
        if ($request->filled('unit_id')) {
            $reqUid = (int) $request->input('unit_id');
            if ($isTimMutu || in_array(RiskRegister::KATEGORI_PPI, $allowedCategories, true) || in_array(RiskRegister::KATEGORI_K3, $allowedCategories, true) || $user->hasUnit($reqUid)) {
                $selectedUnitId = $reqUid;
            }
        }
        $q = trim((string) $request->input('q', ''));

        $tahunRisk = RiskRegister::query()->distinct()->pluck('tahun')->map(fn ($y) => (int) $y)->all();
        $tahunList = array_values(array_unique(array_merge([$tahunBerjalan, $tahunBerjalan + 1], $tahunRisk)));
        rsort($tahunList);

        $restrictUnitScope = !$isTimMutu && $allowedCategories === [RiskRegister::KATEGORI_TINGKAT_UNIT];

        $risks = RiskRegister::query()
            ->with(['unit'])
            ->withCount(['monitorings', 'attachments'])
            ->where('tahun', $selectedTahun)
            ->whereIn('kategori', $allowedCategories)
            ->when($restrictUnitScope, fn ($qb) => $qb->whereIn('unit_id', $user->unitIds()))
            ->when($selectedKategori !== '', fn ($qb) => $qb->where('kategori', $selectedKategori))
            ->when($selectedUnitId, fn ($qb) => $qb->where('unit_id', $selectedUnitId))
            ->when($selectedStatus === 'aktif', fn ($qb) => $qb->where('status_aktif', true))
            ->when($selectedStatus === 'nonaktif', fn ($qb) => $qb->where('status_aktif', false))
            ->when($q !== '', function ($qb) use ($q) {
                $like = '%' . $q . '%';
                $qb->where(function ($sub) use ($like) {
                    $sub->where('pernyataan_risiko', 'ILIKE', $like)
                        ->orWhere('upaya_mitigasi', 'ILIKE', $like)
                        ->orWhere('keterangan_kendala', 'ILIKE', $like);
                });
            })
            ->orderByDesc('status_aktif')
            ->orderBy('kategori')
            ->orderBy('id')
            ->get();

        $units = $restrictUnitScope
            ? tbl_unit::whereIn('id', $user->unitIds())->orderBy('nama_unit')->get()
            : tbl_unit::orderBy('nama_unit')->get();

        $activeUnits = $units
            ->filter(fn ($u) => strtolower((string) ($u->status_unit ?? '')) === 'aktif')
            ->values();

        $kategoriLabels = array_intersect_key(
            RiskRegister::KATEGORI_LABELS,
            array_flip($allowedCategories)
        );

        return view('menu.ManajemenRisiko.master', [
            'isTimMutu' => $isTimMutu,
            'restrictUnitScope' => $restrictUnitScope,
            'risks' => $risks,
            'units' => $units,
            'activeUnits' => $activeUnits,
            'tahunList' => $tahunList,
            'selectedTahun' => $selectedTahun,
            'selectedKategori' => $selectedKategori,
            'selectedUnitId' => $selectedUnitId,
            'selectedStatus' => $selectedStatus,
            'searchQuery' => $q,
            'kategoriLabels' => $kategoriLabels,
            'allKategoriLabels' => RiskRegister::KATEGORI_LABELS,
            'summary' => [
                'total' => $risks->count(),
                'aktif' => $risks->where('status_aktif', true)->count(),
                'nonaktif' => $risks->where('status_aktif', false)->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $allowedCategories = self::allowedCategories($user);
        $restrictUnitScope = !RiskRegisterController::isTimMutu($user) && $allowedCategories === [RiskRegister::KATEGORI_TINGKAT_UNIT];

        $validated = $request->validate([
            'kategori' => ['required', Rule::in($allowedCategories)],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'unit_id' => ['nullable', 'integer', 'exists:tbl_unit,id'],
            'pernyataan_risiko' => ['required', 'string'],
            'upaya_mitigasi' => ['required', 'string'],
            'keterangan_kendala' => ['nullable', 'string'],
            'status_aktif' => ['nullable', 'boolean'],
            'lampiran' => ['nullable', 'array', 'max:10'],
            'lampiran.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'lampiran.*.mimes' => 'Format file bukti harus PDF, JPG, atau PNG.',
            'lampiran.*.max' => 'Ukuran setiap file bukti maksimal 5 MB.',
        ]);

        $unitId = $validated['unit_id'] ?? null;
        if ($validated['kategori'] === RiskRegister::KATEGORI_TINGKAT_RS) {
            $unitId = $unitId ?: null;
        } elseif ($restrictUnitScope) {
            $unitId = ($unitId && $user->hasUnit((int) $unitId)) ? (int) $unitId : (int) $user->unit_id;
        } elseif ($validated['kategori'] === RiskRegister::KATEGORI_TINGKAT_UNIT && !$unitId) {
            return back()->withErrors(['unit_id' => 'Unit kerja wajib dipilih untuk Risk Register Tingkat Unit.'])->withInput();
        }

        DB::transaction(function () use ($validated, $unitId, $user, $request) {
            $risk = RiskRegister::create([
                'kategori' => $validated['kategori'],
                'tahun' => (int) $validated['tahun'],
                'unit_id' => $unitId,
                'pernyataan_risiko' => trim($validated['pernyataan_risiko']),
                'upaya_mitigasi' => trim($validated['upaya_mitigasi']),
                'keterangan_kendala' => ($validated['keterangan_kendala'] ?? '') !== '' ? trim($validated['keterangan_kendala']) : null,
                'status_aktif' => $request->has('status_aktif') ? (bool) $request->input('status_aktif') : true,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            if ($request->hasFile('lampiran')) {
                foreach ($request->file('lampiran', []) as $file) {
                    if (!$file || !$file->isValid()) {
                        continue;
                    }
                    $storedPath = $file->store('risk_attachments', 'local');
                    RiskAttachment::create([
                        'risk_register_id' => $risk->id,
                        'monitoring_id' => null,
                        'jenis_dokumen' => RiskAttachment::JENIS_MITIGASI,
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $storedPath,
                        'file_size' => $file->getSize(),
                        'uploaded_by' => $user->id,
                    ]);
                }
            }
        });

        return redirect()
            ->route('manajemen-risiko.master.index', [
                'tahun' => $validated['tahun'],
                'kategori' => $validated['kategori'],
            ])
            ->with('success', 'Master Risk Register berhasil ditambahkan.');
    }

    public function update(Request $request, RiskRegister $riskRegister): RedirectResponse
    {
        $user = Auth::user();
        if (!$this->canManageRisk($user, $riskRegister)) {
            abort(403, 'Anda tidak berhak mengubah Master Risk Register ini.');
        }

        $allowedCategories = self::allowedCategories($user);
        $restrictUnitScope = !RiskRegisterController::isTimMutu($user) && $allowedCategories === [RiskRegister::KATEGORI_TINGKAT_UNIT];

        $validated = $request->validate([
            'kategori' => ['required', Rule::in($allowedCategories)],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'unit_id' => ['nullable', 'integer', 'exists:tbl_unit,id'],
            'pernyataan_risiko' => ['required', 'string'],
            'upaya_mitigasi' => ['required', 'string'],
            'keterangan_kendala' => ['nullable', 'string'],
            'status_aktif' => ['nullable', 'boolean'],
        ]);

        $unitId = $validated['unit_id'] ?? null;
        if ($validated['kategori'] === RiskRegister::KATEGORI_TINGKAT_RS) {
            $unitId = $unitId ?: null;
        } elseif ($restrictUnitScope) {
            $unitId = ($unitId && $user->hasUnit((int) $unitId)) ? (int) $unitId : $riskRegister->unit_id;
        } elseif ($validated['kategori'] === RiskRegister::KATEGORI_TINGKAT_UNIT && !$unitId) {
            return back()->withErrors(['unit_id' => 'Unit kerja wajib dipilih untuk Risk Register Tingkat Unit.'])->withInput();
        }

        $riskRegister->update([
            'kategori' => $validated['kategori'],
            'tahun' => (int) $validated['tahun'],
            'unit_id' => $unitId,
            'pernyataan_risiko' => trim($validated['pernyataan_risiko']),
            'upaya_mitigasi' => trim($validated['upaya_mitigasi']),
            'keterangan_kendala' => ($validated['keterangan_kendala'] ?? '') !== '' ? trim($validated['keterangan_kendala']) : null,
            'status_aktif' => $request->has('status_aktif') ? (bool) $request->input('status_aktif') : $riskRegister->status_aktif,
            'updated_by' => $user->id,
        ]);

        return back()->with('success', 'Master Risk Register berhasil diperbarui.');
    }

    /**
     * Toggle cepat status Aktif / Nonaktif langsung dari halaman Master Risk Register.
     */
    public function toggleStatus(Request $request, RiskRegister $riskRegister): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (!$this->canManageRisk($user, $riskRegister)) {
            abort(403, 'Anda tidak berhak mengubah status Master Risk Register ini.');
        }

        $newStatus = $request->has('status_aktif')
            ? (bool) $request->input('status_aktif')
            : !$riskRegister->status_aktif;

        $riskRegister->update([
            'status_aktif' => $newStatus,
            'updated_by' => $user->id,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'status_aktif' => (bool) $riskRegister->status_aktif,
                'label' => $riskRegister->status_aktif ? 'Aktif' : 'Nonaktif',
            ]);
        }

        return back()->with('success', 'Status Risk Register berhasil diubah menjadi ' . ($riskRegister->status_aktif ? 'Aktif' : 'Nonaktif') . '.');
    }

    public function destroy(RiskRegister $riskRegister): RedirectResponse
    {
        $user = Auth::user();
        if (!$this->canManageRisk($user, $riskRegister)) {
            abort(403, 'Anda tidak berhak menghapus Master Risk Register ini.');
        }

        foreach ($riskRegister->attachments as $att) {
            if ($att->file_path && Storage::disk('local')->exists($att->file_path)) {
                Storage::disk('local')->delete($att->file_path);
            }
        }
        $riskRegister->delete();

        return back()->with('success', 'Master Risk Register berhasil dihapus.');
    }
}
