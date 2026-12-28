<?php

namespace App\Http\Controllers\ManajemenRisiko;

use App\Http\Controllers\Controller;
use App\Models\ManajemenRisiko\RiskProposal;
use App\Models\ManajemenRisiko\RiskRegister;
use App\Services\Ikp\IkpAnalitikService;
use App\Services\MasterCacheService;
use App\Services\PeriodeLockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RiskProposalController extends Controller
{
    /**
     * Halaman terpisah Usulan Risk Register (pengajuan, daftar status, review, & export PDF).
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $isTimMutu = RiskRegisterController::isTimMutu($user);

        $tahunBerjalan = PeriodeLockService::getActiveYear();
        $tahunRisk = RiskRegister::query()->distinct()->pluck('tahun')->map(fn ($y) => (int) $y)->all();
        $tahunProp = RiskProposal::query()->distinct()->pluck('tahun_usulan')->map(fn ($y) => (int) $y)->all();
        $tahunList = array_values(array_unique(array_merge(
            [$tahunBerjalan, $tahunBerjalan + 1],
            PeriodeLockService::getPeriodeYears(),
            $tahunRisk,
            $tahunProp
        )));
        rsort($tahunList);

        $usulanSelectedTahun = $request->filled('usulan_tahun') ? (int) $request->input('usulan_tahun') : null;
        $usulanSelectedMonths = IkpAnalitikService::parseMonths($request->input('usulan_bulan'));
        $jenisRisikoList = MasterCacheService::jenisRisikoDescriptions();
        $usulanSelectedJenis = $request->filled('usulan_jenis') && array_key_exists((string) $request->input('usulan_jenis'), $jenisRisikoList)
            ? (string) $request->input('usulan_jenis')
            : '';

        $proposals = RiskProposal::query()
            ->when(!$isTimMutu, function ($qb) use ($user) {
                $qb->where(function ($sub) use ($user) {
                    $sub->whereIn('unit_id', $user->unitIds())
                        ->orWhere('created_by', $user->id);
                });
            })
            ->with(['unit:id,nama_unit', 'pembuat:id,nama_lengkap,username'])
            ->when($usulanSelectedTahun, fn ($qb) => $qb->where('tahun_usulan', $usulanSelectedTahun))
            ->when(!empty($usulanSelectedMonths), fn ($qb) => $qb->whereIn('bulan', $usulanSelectedMonths))
            ->when($usulanSelectedJenis !== '', fn ($qb) => $qb->where('jenis_risiko', $usulanSelectedJenis))
            ->when($request->filled('status_usulan'), fn ($qb) => $qb->where('status_usulan', (string) $request->input('status_usulan')))
            ->orderByRaw("CASE WHEN status_usulan = 'diajukan' THEN 0 WHEN status_usulan = 'diterima' THEN 1 ELSE 2 END ASC")
            ->orderByDesc('tahun_usulan')
            ->orderByDesc('bulan')
            ->orderByDesc('id')
            ->get();

        $allUnits = MasterCacheService::units();
        $units = $isTimMutu
            ? $allUnits
            : $allUnits->whereIn('id', $user->unitIds())->values();
        $activeUnits = $units
            ->filter(fn ($u) => strtolower((string) ($u->status_unit ?? '')) === 'aktif')
            ->values();

        return view('menu.ManajemenRisiko.usulan', [
            'isTimMutu' => $isTimMutu,
            'proposals' => $proposals,
            'units' => $units,
            'activeUnits' => $activeUnits,
            'tahunList' => $tahunList,
            'usulanSelectedTahun' => $usulanSelectedTahun,
            'usulanSelectedMonths' => $usulanSelectedMonths,
            'usulanSelectedJenis' => $usulanSelectedJenis,
            'jenisRisikoList' => $jenisRisikoList,
            'kategoriLabels' => RiskRegister::KATEGORI_LABELS,
            'statusUsulanLabels' => RiskProposal::STATUS_LABELS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $isTimMutu = RiskRegisterController::isTimMutu($user);

        $currentYear = PeriodeLockService::getActiveYear();
        $nextYear = $currentYear + 1;

        $validated = $request->validate([
            'tahun_usulan' => ['required', 'integer', Rule::in([$currentYear, $nextYear])],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'unit_id' => ['nullable', 'integer', 'exists:tbl_unit,id'],
            'judul_risiko' => ['required', 'string', 'max:255'],
            'jenis_risiko' => ['required', 'string', Rule::in(array_keys(MasterCacheService::jenisRisikoDescriptions()))],
            'uraian_usulan' => ['required', 'string'],
            'file_usulan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'tahun_usulan.in' => "Tahun Usulan hanya dapat memilih Tahun Berjalan ({$currentYear}) atau Tahun Depan ({$nextYear}).",
            'jenis_risiko.required' => 'Jenis Risiko wajib dipilih.',
            'file_usulan.mimes' => 'Format lampiran usulan harus PDF, JPG, atau PNG.',
            'file_usulan.max' => 'Ukuran file usulan maksimal 5 MB.',
        ]);

        $unitId = $validated['unit_id'] ?? null;
        if (!$isTimMutu) {
            $unitId = ($unitId && $user->hasUnit((int) $unitId)) ? (int) $unitId : (int) $user->unit_id;
        } elseif (!$unitId) {
            $unitId = $user->unit_id;
        }

        $filePath = null;
        $fileName = null;
        if ($request->hasFile('file_usulan') && $request->file('file_usulan')->isValid()) {
            $file = $request->file('file_usulan');
            $fileName = $file->getClientOriginalName();
            $filePath = $file->store('risk_attachments/proposals', 'local');
        }

        RiskProposal::create([
            'tahun_usulan' => (int) $validated['tahun_usulan'],
            'bulan' => (int) $validated['bulan'],
            'unit_id' => $unitId,
            'judul_risiko' => trim($validated['judul_risiko']),
            'jenis_risiko' => $validated['jenis_risiko'],
            'uraian_usulan' => trim($validated['uraian_usulan']),
            'file_name' => $fileName,
            'file_path' => $filePath,
            'status_usulan' => RiskProposal::STATUS_DIAJUKAN,
            'created_by' => $user->id,
        ]);

        return redirect()
            ->route('manajemen-risiko.usulan.index')
            ->with('success', 'Usulan Risk Register berhasil diajukan untuk ditinjau Tim Mutu.');
    }

    public function update(Request $request, RiskProposal $proposal): RedirectResponse
    {
        $user = Auth::user();
        $isTimMutu = RiskRegisterController::isTimMutu($user);

        if (!$isTimMutu && !((int) $proposal->created_by === (int) $user->id && $proposal->status_usulan === RiskProposal::STATUS_DIAJUKAN)) {
            abort(403, 'Anda tidak berhak mengubah usulan Risk Register ini.');
        }

        $currentYear = PeriodeLockService::getActiveYear();
        $nextYear = $currentYear + 1;

        $validated = $request->validate([
            'tahun_usulan' => ['required', 'integer', Rule::in([$currentYear, $nextYear])],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'unit_id' => ['nullable', 'integer', 'exists:tbl_unit,id'],
            'judul_risiko' => ['required', 'string', 'max:255'],
            'jenis_risiko' => ['required', 'string', Rule::in(array_keys(MasterCacheService::jenisRisikoDescriptions()))],
            'uraian_usulan' => ['required', 'string'],
            'file_usulan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'tahun_usulan.in' => "Tahun Usulan hanya dapat memilih Tahun Berjalan ({$currentYear}) atau Tahun Depan ({$nextYear}).",
            'jenis_risiko.required' => 'Jenis Risiko wajib dipilih.',
            'file_usulan.mimes' => 'Format lampiran usulan harus PDF, JPG, atau PNG.',
            'file_usulan.max' => 'Ukuran file usulan maksimal 5 MB.',
        ]);

        $unitId = $validated['unit_id'] ?? $proposal->unit_id;
        if (!$isTimMutu) {
            $unitId = ($unitId && $user->hasUnit((int) $unitId)) ? (int) $unitId : $proposal->unit_id;
        }

        $oldFilePath = $proposal->file_path;
        $filePath = $oldFilePath;
        $fileName = $proposal->file_name;
        $replacedFile = false;
        if ($request->hasFile('file_usulan') && $request->file('file_usulan')->isValid()) {
            $file = $request->file('file_usulan');
            $fileName = $file->getClientOriginalName();
            $filePath = $file->store('risk_attachments/proposals', 'local');
            $replacedFile = true;
        }

        $proposal->update([
            'tahun_usulan' => (int) $validated['tahun_usulan'],
            'bulan' => (int) $validated['bulan'],
            'unit_id' => $unitId,
            'judul_risiko' => trim($validated['judul_risiko']),
            'jenis_risiko' => $validated['jenis_risiko'],
            'uraian_usulan' => trim($validated['uraian_usulan']),
            'file_name' => $fileName,
            'file_path' => $filePath,
        ]);

        if ($replacedFile && $oldFilePath && $oldFilePath !== $filePath && Storage::disk('local')->exists($oldFilePath)) {
            Storage::disk('local')->delete($oldFilePath);
        }

        return redirect()
            ->route('manajemen-risiko.usulan.index')
            ->with('success', 'Usulan Risk Register berhasil diperbarui.');
    }

    public function updateStatus(Request $request, RiskProposal $proposal): RedirectResponse
    {
        $user = Auth::user();
        if (!RiskRegisterController::isTimMutu($user)) {
            abort(403, 'Hanya Admin / Tim Mutu yang berhak meninjau Usulan Risk Register.');
        }

        $validated = $request->validate([
            'status_usulan' => ['required', Rule::in(array_keys(RiskProposal::STATUS_LABELS))],
            'catatan_mutu' => ['nullable', 'string'],
            'promote_to_register' => ['nullable', 'boolean'],
            'promote_kategori' => ['nullable', Rule::in(array_keys(RiskRegister::KATEGORI_LABELS))],
            'promote_mitigasi' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($proposal, $validated, $user, $request) {
            $proposal->update([
                'status_usulan' => $validated['status_usulan'],
                'catatan_mutu' => ($validated['catatan_mutu'] ?? '') !== '' ? trim($validated['catatan_mutu']) : null,
            ]);

            if (
                $validated['status_usulan'] === RiskProposal::STATUS_DITERIMA
                && $request->boolean('promote_to_register')
            ) {
                $kat = $validated['promote_kategori'] ?? RiskRegister::KATEGORI_TINGKAT_UNIT;
                RiskRegister::create([
                    'kategori' => $kat,
                    'tahun' => (int) $proposal->tahun_usulan,
                    'unit_id' => $kat === RiskRegister::KATEGORI_TINGKAT_RS ? null : $proposal->unit_id,
                    'pernyataan_risiko' => $proposal->judul_risiko . "\n\n" . $proposal->uraian_usulan,
                    'upaya_mitigasi' => ($validated['promote_mitigasi'] ?? '') !== ''
                        ? trim($validated['promote_mitigasi'])
                        : 'Menunggu penetapan rincian mitigasi.',
                    'status_aktif' => true,
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);
            }
        });

        return redirect()
            ->route('manajemen-risiko.usulan.index')
            ->with('success', 'Status Usulan Risk Register berhasil diperbarui.');
    }

    public function viewFile(RiskProposal $proposal): BinaryFileResponse|StreamedResponse
    {
        $user = Auth::user();
        $isTimMutu = RiskRegisterController::isTimMutu($user);

        if (
            !$isTimMutu
            && (int) $proposal->created_by !== (int) $user->id
            && !($proposal->unit_id && $user->hasUnit((int) $proposal->unit_id))
        ) {
            abort(403, 'Anda tidak berhak mengakses lampiran usulan ini.');
        }

        if (!$proposal->file_path || !Storage::disk('local')->exists($proposal->file_path)) {
            abort(404, 'File lampiran usulan tidak ditemukan.');
        }

        $safeName = str_replace(['"', "\r", "\n"], '', $proposal->file_name ?: basename($proposal->file_path));

        if (request()->query('download') == '1') {
            return Storage::disk('local')->download($proposal->file_path, $safeName);
        }

        $fullPath = Storage::disk('local')->path($proposal->file_path);

        return response()->file($fullPath, [
            'Content-Disposition' => 'inline; filename="' . $safeName . '"',
        ]);
    }

    /**
     * Hapus lampiran file pada Usulan Risk Register tanpa menghapus data usulannya.
     * Terkunci untuk akun Unit setelah status diverifikasi (Diterima / Ditolak).
     */
    public function destroyFile(RiskProposal $proposal): RedirectResponse
    {
        $user = Auth::user();
        $isTimMutu = RiskRegisterController::isTimMutu($user);

        if (!$isTimMutu && !((int) $proposal->created_by === (int) $user->id && $proposal->status_usulan === RiskProposal::STATUS_DIAJUKAN)) {
            abort(403, 'Penghapusan lampiran terkunci karena usulan sudah diverifikasi atau bukan milik Anda.');
        }

        if ($proposal->file_path && Storage::disk('local')->exists($proposal->file_path)) {
            Storage::disk('local')->delete($proposal->file_path);
        }

        $proposal->update([
            'file_name' => null,
            'file_path' => null,
        ]);

        return redirect()
            ->route('manajemen-risiko.usulan.index')
            ->with('success', 'Lampiran file usulan Risk Register berhasil dihapus.');
    }

    public function destroy(RiskProposal $proposal): RedirectResponse
    {
        $user = Auth::user();
        $isTimMutu = RiskRegisterController::isTimMutu($user);

        if (!$isTimMutu && !((int) $proposal->created_by === (int) $user->id && $proposal->status_usulan === RiskProposal::STATUS_DIAJUKAN)) {
            abort(403, 'Anda tidak berhak menghapus usulan ini.');
        }

        if ($proposal->file_path && Storage::disk('local')->exists($proposal->file_path)) {
            Storage::disk('local')->delete($proposal->file_path);
        }
        $proposal->delete();

        return redirect()
            ->route('manajemen-risiko.usulan.index')
            ->with('success', 'Usulan Risk Register berhasil dihapus.');
    }

    /**
     * Export PDF Daftar Usulan Risk Register (mendukung filter Tahun, Multi-Bulan, Jenis Risiko, & Status).
     */
    public function exportPdf(Request $request): Response
    {
        $user = Auth::user();
        $isTimMutu = RiskRegisterController::isTimMutu($user);

        $tahun = $request->filled('usulan_tahun') ? (int) $request->input('usulan_tahun') : null;
        $months = IkpAnalitikService::parseMonths($request->input('usulan_bulan'));
        $jenis = $request->filled('usulan_jenis') ? (string) $request->input('usulan_jenis') : '';
        $status = $request->filled('status_usulan') ? (string) $request->input('status_usulan') : '';

        $proposals = RiskProposal::query()
            ->with(['unit', 'pembuat'])
            ->when(!$isTimMutu, function ($qb) use ($user) {
                $qb->where(function ($sub) use ($user) {
                    $sub->whereIn('unit_id', $user->unitIds())
                        ->orWhere('created_by', $user->id);
                });
            })
            ->when($tahun, fn ($qb) => $qb->where('tahun_usulan', $tahun))
            ->when(!empty($months), fn ($qb) => $qb->whereIn('bulan', $months))
            ->when($jenis !== '', fn ($qb) => $qb->where('jenis_risiko', $jenis))
            ->when($status !== '', fn ($qb) => $qb->where('status_usulan', $status))
            ->orderByDesc('tahun_usulan')
            ->orderBy('bulan')
            ->orderByDesc('id')
            ->get();

        $logoPath = public_path('assets/logo/logo-azraa.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $periodeLabel = IkpAnalitikService::formatPeriodeLabel($tahun, $months);

        if ($isTimMutu) {
            $unitScope = 'Seluruh Unit';
        } elseif ($user->hasMultipleUnits()) {
            $unitsMap = MasterCacheService::unitsById();
            $managedNames = array_values(array_filter(array_map(
                fn (int $uid) => (string) ($unitsMap[$uid]['nama_unit'] ?? ''),
                $user->unitIds()
            )));
            $unitScope = !empty($managedNames)
                ? 'Semua Unit Binaan (' . implode(', ', $managedNames) . ')'
                : ($user->unit?->nama_unit ?? '-');
        } else {
            $unitScope = $user->unit?->nama_unit ?? '-';
        }

        $pdf = Pdf::loadView('menu.ExportPdf.risk-proposals', [
            'proposals' => $proposals,
            'periodeLabel' => $periodeLabel,
            'jenisFilter' => $jenis !== '' ? $jenis : 'Semua Jenis Risiko',
            'statusFilter' => $status !== '' ? (RiskProposal::STATUS_LABELS[$status] ?? $status) : 'Semua Status',
            'unitScope' => $unitScope,
            'logoBase64' => $logoBase64,
            'printedAt' => now('Asia/Jakarta')->format('d/m/Y H:i'),
        ])->setPaper('A4', 'landscape');

        return $pdf->stream('Laporan_Usulan_Risk_Register_' . ($tahun ?: 'All') . '.pdf');
    }
}
