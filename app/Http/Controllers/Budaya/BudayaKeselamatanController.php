<?php

namespace App\Http\Controllers\Budaya;

use App\Http\Controllers\Controller;
use App\Models\Budaya\BudayaDimensi;
use App\Models\Budaya\BudayaSubIndikator;
use App\Models\Budaya\BudayaSurvei;
use App\Models\Budaya\BudayaSurveiDimensi;
use App\Models\Budaya\BudayaSurveiSub;
use App\Services\Budaya\BudayaKeselamatanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BudayaKeselamatanController extends Controller
{
    public function __construct(private readonly BudayaKeselamatanService $service)
    {
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $isAdmin = in_array($user->role_id, [1, 2], true);

        $yearsParam = $this->parseYears($request->input('years'));
        $preset = (string) $request->input('preset', '3y');
        $initialData = $this->service->analitik($yearsParam, $preset);

        $surveiList = BudayaSurvei::query()
            ->orderByDesc('tahun')
            ->get();

        $focusDimensiId = $request->filled('dimensi') ? (int) $request->input('dimensi') : null;

        $masterDimensiList = $isAdmin
            ? BudayaDimensi::query()
                ->where('is_aktif', true)
                ->with(['subIndikator' => fn ($q) => $q->orderBy('urutan')->orderBy('id')])
                ->orderBy('urutan')
                ->get()
            : collect();

        return view('menu.Budaya.index', [
            'isAdmin' => $isAdmin,
            'initialData' => $initialData,
            'surveiList' => $surveiList,
            'masterDimensiList' => $masterDimensiList,
            'activePreset' => empty($yearsParam) ? $preset : 'custom',
            'focusDimensiId' => $focusDimensiId,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $yearsParam = $this->parseYears($request->input('years'));
        $preset = (string) $request->input('preset', '3y');

        return response()->json($this->service->analitik($yearsParam, $preset));
    }

    public function create(): View
    {
        $this->authorizeAdmin();

        $dimensiList = BudayaDimensi::query()
            ->where('is_aktif', true)
            ->with(['subIndikator' => fn ($q) => $q->where('is_aktif', true)->orderBy('urutan')])
            ->orderBy('urutan')
            ->get();

        $existingYears = BudayaSurvei::orderByDesc('tahun')->pluck('tahun')->all();
        $suggestedYear = !empty($existingYears) ? max($existingYears) + 1 : (int) now()->year;

        return view('menu.Budaya.form', [
            'mode' => 'create',
            'survei' => new BudayaSurvei([
                'tahun' => $suggestedYear,
                'bulan_pelaksanaan' => 'Juli – Agustus ' . $suggestedYear,
            ]),
            'dimensiList' => $dimensiList,
            'dimensiScores' => [],
            'subScores' => [],
            'existingYears' => $existingYears,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100', 'unique:tbl_budaya_survei,tahun'],
            'versi_kuesioner' => ['nullable', 'string', 'max:40'],
            'bulan_pelaksanaan' => ['nullable', 'string', 'max:60'],
            'jumlah_responden' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'catatan_tindak_lanjut' => ['nullable', 'string'],
            'dimensi' => ['required', 'array'],
            'dimensi.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'sub' => ['nullable', 'array'],
            'sub.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'tahun.unique' => 'Data survei untuk tahun tersebut sudah ada. Silakan edit data tahun tersebut.',
        ]);

        $this->saveSurvei(null, $validated);

        return redirect()
            ->route('budaya-keselamatan.index')
            ->with('success', 'Data survei Budaya Keselamatan Tahun ' . $validated['tahun'] . ' berhasil disimpan.');
    }

    public function edit(BudayaSurvei $survei): View
    {
        $this->authorizeAdmin();

        $dimensiList = BudayaDimensi::query()
            ->where('is_aktif', true)
            ->with(['subIndikator' => fn ($q) => $q->where('is_aktif', true)->orderBy('urutan')])
            ->orderBy('urutan')
            ->get();

        $dimensiScores = $survei->skorDimensi()->pluck('skor', 'dimensi_id')->all();
        $subScores = $survei->skorSub()->pluck('skor', 'sub_indikator_id')->all();
        $existingYears = BudayaSurvei::where('id', '!=', $survei->id)->pluck('tahun')->all();

        return view('menu.Budaya.form', [
            'mode' => 'edit',
            'survei' => $survei,
            'dimensiList' => $dimensiList,
            'dimensiScores' => $dimensiScores,
            'subScores' => $subScores,
            'existingYears' => $existingYears,
        ]);
    }

    public function update(Request $request, BudayaSurvei $survei): RedirectResponse
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100', 'unique:tbl_budaya_survei,tahun,' . $survei->id],
            'versi_kuesioner' => ['nullable', 'string', 'max:40'],
            'bulan_pelaksanaan' => ['nullable', 'string', 'max:60'],
            'jumlah_responden' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'catatan_tindak_lanjut' => ['nullable', 'string'],
            'dimensi' => ['required', 'array'],
            'dimensi.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'sub' => ['nullable', 'array'],
            'sub.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $this->saveSurvei($survei, $validated);

        return redirect()
            ->route('budaya-keselamatan.index')
            ->with('success', 'Data survei Budaya Keselamatan Tahun ' . $validated['tahun'] . ' berhasil diperbarui.');
    }

    public function destroy(BudayaSurvei $survei): RedirectResponse
    {
        $this->authorizeAdmin();

        $tahun = $survei->tahun;
        $survei->delete();

        return redirect()
            ->route('budaya-keselamatan.index')
            ->with('success', "Data survei Budaya Keselamatan Tahun {$tahun} berhasil dihapus.");
    }

    public function exportPdf(Request $request): Response
    {
        $yearsParam = $this->parseYears($request->input('years'));
        $preset = (string) $request->input('preset', '3y');
        $data = $this->service->analitik($yearsParam, $preset);

        $chartImage = $request->input('chart_image');
        if (!is_string($chartImage) || !str_starts_with($chartImage, 'data:image/png;base64,')) {
            $chartImage = null;
        }

        $logoPath = public_path('assets/logo/logo-azraa.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $yearsSlug = !empty($data['years'])
            ? min($data['years']) . '-' . max($data['years'])
            : date('Y');

        $pdf = Pdf::loadView('menu.ExportPdf.budaya-keselamatan', [
            'data' => $data,
            'chartImage' => $chartImage,
            'logoBase64' => $logoBase64,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('A4', 'portrait');

        return $pdf->stream("Laporan_Budaya_Keselamatan_{$yearsSlug}.pdf");
    }

    /**
     * Tambah sub-indikator baru pada master Budaya Keselamatan (khusus Admin / Tim Mutu).
     */
    public function storeSubIndikator(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'dimensi_id' => ['required', 'integer', 'exists:tbl_budaya_dimensi,id'],
            'kode' => ['nullable', 'string', 'max:40', 'unique:tbl_budaya_sub_indikator,kode'],
            'nama' => ['required', 'string', 'max:200'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $dimensi = BudayaDimensi::findOrFail($validated['dimensi_id']);
        $nextUrutan = $validated['urutan'] ?? ((int) BudayaSubIndikator::where('dimensi_id', $dimensi->id)->max('urutan') + 1);

        $kode = trim((string) ($validated['kode'] ?? ''));
        if ($kode === '') {
            $seq = $nextUrutan;
            do {
                $candidate = sprintf('%s.%02d', $dimensi->kode, $seq);
                $seq++;
            } while (BudayaSubIndikator::where('kode', $candidate)->exists());
            $kode = $candidate;
        }

        BudayaSubIndikator::create([
            'dimensi_id' => $dimensi->id,
            'kode' => $kode,
            'nama' => trim($validated['nama']),
            'urutan' => $nextUrutan,
            'is_aktif' => true,
        ]);

        return redirect()
            ->route('budaya-keselamatan.index')
            ->with('success', "Sub-indikator \"{$validated['nama']}\" berhasil ditambahkan.")
            ->with('open_sub_modal', true);
    }

    /**
     * Perbarui nama / urutan / status sub-indikator master Budaya Keselamatan (khusus Admin / Tim Mutu).
     */
    public function updateSubIndikator(Request $request, BudayaSubIndikator $subIndikator): RedirectResponse
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:200'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $subIndikator->update([
            'nama' => trim($validated['nama']),
            'urutan' => $validated['urutan'] ?? $subIndikator->urutan,
        ]);

        return redirect()
            ->route('budaya-keselamatan.index')
            ->with('success', "Sub-indikator \"{$subIndikator->nama}\" berhasil diperbarui.")
            ->with('open_sub_modal', true);
    }

    /**
     * Aktifkan / nonaktifkan sub-indikator master Budaya Keselamatan (khusus Admin / Tim Mutu).
     */
    public function toggleSubIndikator(BudayaSubIndikator $subIndikator): RedirectResponse
    {
        $this->authorizeAdmin();

        $subIndikator->is_aktif = !$subIndikator->is_aktif;
        $subIndikator->save();

        $statusTxt = $subIndikator->is_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('budaya-keselamatan.index')
            ->with('success', "Sub-indikator \"{$subIndikator->nama}\" berhasil {$statusTxt}.")
            ->with('open_sub_modal', true);
    }

    private function saveSurvei(?BudayaSurvei $survei, array $validated): void
    {
        $userId = Auth::id();
        $dimensiInputs = $validated['dimensi'] ?? [];
        $subInputs = $validated['sub'] ?? [];

        $dimensiList = BudayaDimensi::where('is_aktif', true)->with('subIndikator')->get();

        DB::transaction(function () use ($survei, $validated, $userId, $dimensiInputs, $subInputs, $dimensiList) {
            if (!$survei) {
                $survei = BudayaSurvei::create([
                    'tahun' => (int) $validated['tahun'],
                    'versi_kuesioner' => ($validated['versi_kuesioner'] ?? '') !== '' ? trim($validated['versi_kuesioner']) : null,
                    'bulan_pelaksanaan' => $validated['bulan_pelaksanaan'] ?? null,
                    'jumlah_responden' => $validated['jumlah_responden'] ?? null,
                    'catatan_tindak_lanjut' => $validated['catatan_tindak_lanjut'] ?? null,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);
            } else {
                $survei->update([
                    'tahun' => (int) $validated['tahun'],
                    'versi_kuesioner' => ($validated['versi_kuesioner'] ?? '') !== '' ? trim($validated['versi_kuesioner']) : null,
                    'bulan_pelaksanaan' => $validated['bulan_pelaksanaan'] ?? null,
                    'jumlah_responden' => $validated['jumlah_responden'] ?? null,
                    'catatan_tindak_lanjut' => $validated['catatan_tindak_lanjut'] ?? null,
                    'updated_by' => $userId,
                ]);
            }

            foreach ($dimensiList as $dim) {
                $subVals = [];
                foreach ($dim->subIndikator as $sub) {
                    $rawSub = $subInputs[$sub->id] ?? null;
                    if ($rawSub !== null && trim((string) $rawSub) !== '') {
                        $val = round((float) $rawSub, 2);
                        $subVals[] = $val;
                        BudayaSurveiSub::updateOrCreate(
                            ['survei_id' => $survei->id, 'sub_indikator_id' => $sub->id],
                            ['skor' => $val]
                        );
                    } else {
                        // Kosong -> hapus baris agar tampil sebagai N/A (tidak tertahan nilai lama / 0)
                        BudayaSurveiSub::where('survei_id', $survei->id)
                            ->where('sub_indikator_id', $sub->id)
                            ->delete();
                    }
                }

                $rawDim = $dimensiInputs[$dim->id] ?? null;
                $dimSkor = ($rawDim !== null && trim((string) $rawDim) !== '')
                    ? round((float) $rawDim, 2)
                    : (!empty($subVals) ? round(array_sum($subVals) / count($subVals), 2) : null);

                if ($dimSkor !== null) {
                    BudayaSurveiDimensi::updateOrCreate(
                        ['survei_id' => $survei->id, 'dimensi_id' => $dim->id],
                        ['skor' => $dimSkor]
                    );
                } else {
                    BudayaSurveiDimensi::where('survei_id', $survei->id)
                        ->where('dimensi_id', $dim->id)
                        ->delete();
                }
            }
        });
    }

    private function authorizeAdmin(): void
    {
        if (!in_array(Auth::user()?->role_id, [1, 2], true)) {
            abort(403, 'Hanya Admin / Tim Mutu yang berhak mengelola data survei Budaya Keselamatan.');
        }
    }

    /**
     * @return array<int, int>
     */
    private function parseYears(mixed $raw): array
    {
        if ($raw === null || $raw === '' || $raw === []) {
            return [];
        }
        $parts = is_array($raw) ? $raw : explode(',', (string) $raw);
        $years = array_values(array_unique(array_filter(
            array_map('intval', $parts),
            fn (int $y) => $y >= 2000 && $y <= 2100
        )));
        sort($years);

        return $years;
    }
}
