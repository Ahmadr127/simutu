<?php

namespace App\Http\Controllers\ManajemenRisiko;

use App\Http\Controllers\Controller;
use App\Models\ManajemenRisiko\SpiReport;
use App\Services\MasterCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpiReportController extends Controller
{
    /**
     * Pastikan hanya SPI, Direktur, dan Administrator yang bisa mengakses Laporan Lengkap Audit SPI.
     * User unit biasa atau Tim Mutu biasa WAJIB menerima 403 Forbidden.
     */
    private function authorizeOversight(): void
    {
        if (!AuditSpiController::isOversight(Auth::user())) {
            abort(403, 'Akses ditolak. Laporan Lengkap Audit SPI bersifat rahasia dan hanya dapat diakses oleh SPI, Direktur, dan Administrator.');
        }
    }

    /**
     * Pastikan hanya SPI dan Administrator yang dapat mengunggah atau menghapus Laporan Lengkap Audit SPI.
     */
    private function authorizeManage(): void
    {
        if (!AuditSpiController::canVerify(Auth::user())) {
            abort(403, 'Akses ditolak. Hanya SPI atau Administrator yang dapat mengunggah atau menghapus Laporan Lengkap Audit SPI.');
        }
    }

    public function index(Request $request): View
    {
        $this->authorizeOversight();

        $user = Auth::user();
        $isOversight = true;
        $canManage = AuditSpiController::canVerify($user);

        $tahunBerjalan = (int) now()->year;
        $selectedTahun = $request->filled('tahun') ? (int) $request->input('tahun') : $tahunBerjalan;
        $selectedQuarter = $request->filled('quarter') && in_array((string) $request->input('quarter'), SpiReport::QUARTERS, true)
            ? (string) $request->input('quarter')
            : '';
        $q = trim((string) $request->input('q', ''));

        $tahunDb = SpiReport::query()->distinct()->pluck('tahun')->map(fn ($y) => (int) $y)->all();
        $tahunList = array_values(array_unique(array_merge([$tahunBerjalan], $tahunDb)));
        rsort($tahunList);

        $reports = SpiReport::query()
            ->with('uploader')
            ->where('tahun', $selectedTahun)
            ->when($selectedQuarter !== '', fn ($qb) => $qb->where('quarter', $selectedQuarter))
            ->when($q !== '', function ($qb) use ($q) {
                $like = '%' . $q . '%';
                $qb->where(function ($sub) use ($like) {
                    $sub->where('judul_laporan', 'ILIKE', $like)
                        ->orWhere('ringkasan', 'ILIKE', $like)
                        ->orWhere('file_name', 'ILIKE', $like);
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $totalTahunIni = SpiReport::query()->where('tahun', $selectedTahun)->count();

        return view('menu.AuditSpi.reports', [
            'isOversight' => $isOversight,
            'canManage' => $canManage,
            'reports' => $reports,
            'totalTahunIni' => $totalTahunIni,
            'tahunList' => $tahunList,
            'selectedTahun' => $selectedTahun,
            'selectedQuarter' => $selectedQuarter,
            'searchQuery' => $q,
            'quarters' => SpiReport::QUARTERS,
            'quarterLabels' => SpiReport::QUARTER_LABELS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'quarter' => ['required', Rule::in(SpiReport::QUARTERS)],
            'judul_laporan' => ['required', 'string', 'max:255'],
            'ringkasan' => ['nullable', 'string'],
            'file_laporan' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ], [
            'file_laporan.required' => 'Mohon pilih file PDF Laporan Lengkap Audit SPI.',
            'file_laporan.mimes' => 'Laporan Lengkap Audit SPI harus berformat PDF.',
            'file_laporan.max' => 'Ukuran file PDF maksimal 20 MB.',
        ]);

        $file = $request->file('file_laporan');
        $storedPath = $file->store('spi_reports', 'local');

        SpiReport::create([
            'tahun' => (int) $validated['tahun'],
            'quarter' => $validated['quarter'],
            'judul_laporan' => trim($validated['judul_laporan']),
            'ringkasan' => ($validated['ringkasan'] ?? '') !== '' ? trim($validated['ringkasan']) : null,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $storedPath,
            'file_size' => (int) $file->getSize(),
            'uploaded_by' => Auth::id(),
        ]);

        MasterCacheService::clearSpiReportsCount((int) $validated['tahun']);

        return redirect()
            ->route('audit-spi.reports.index', ['tahun' => $validated['tahun']])
            ->with('success', 'Laporan Lengkap Audit SPI berhasil diunggah secara privat.');
    }

    public function viewFile(SpiReport $report): BinaryFileResponse|StreamedResponse
    {
        $this->authorizeOversight();

        if (!$report->file_path || !Storage::disk('local')->exists($report->file_path)) {
            abort(404, 'File Laporan Lengkap Audit SPI tidak ditemukan di server.');
        }

        $safeName = str_replace(['"', "\r", "\n"], '', $report->file_name ?: basename($report->file_path));

        if (request()->query('download') == '1') {
            return Storage::disk('local')->download($report->file_path, $safeName);
        }

        $path = Storage::disk('local')->path($report->file_path);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $safeName . '"',
        ]);
    }

    public function destroy(SpiReport $report): RedirectResponse
    {
        $this->authorizeManage();

        $tahun = $report->tahun;

        if ($report->file_path && Storage::disk('local')->exists($report->file_path)) {
            Storage::disk('local')->delete($report->file_path);
        }
        $report->delete();

        MasterCacheService::clearSpiReportsCount((int) $tahun);

        return redirect()
            ->route('audit-spi.reports.index', ['tahun' => $tahun])
            ->with('success', 'Laporan Lengkap Audit SPI berhasil dihapus.');
    }
}
