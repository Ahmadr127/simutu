<?php

namespace App\Http\Controllers\Budaya;

use App\Http\Controllers\Controller;
use App\Models\Budaya\BudayaDimensi;
use App\Models\Budaya\BudayaSubIndikator;
use App\Models\Budaya\BudayaSurvei;
use App\Models\Budaya\BudayaSurveiDimensi;
use App\Models\Budaya\BudayaSurveiSub;
use App\Models\Budaya\BudayaThreshold;
use App\Services\Budaya\BudayaKeselamatanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BudayaKeselamatanController extends Controller
{
    public function __construct(private readonly BudayaKeselamatanService $service)
    {
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $isAdmin = (bool) $user?->hasPermission('cap_budaya_kelola');

        $yearsParam = $this->parseYears($request->input('years'));
        $preset = (string) $request->input('preset', '3y');
        $initialData = $this->service->analitik($yearsParam, $preset);
        $thresholds = $initialData['thresholds'] ?? $this->service->getThresholds();

        $surveiList = BudayaSurvei::query()
            ->orderByDesc('tahun')
            ->get();

        $focusDimensiId = $request->filled('dimensi') ? (int) $request->input('dimensi') : null;

        $allDimensiList = $isAdmin
            ? BudayaDimensi::query()
                ->with(['subIndikator' => fn ($q) => $q->orderBy('urutan')->orderBy('id')])
                ->orderBy('urutan')
                ->orderBy('id')
                ->get()
            : collect();

        $masterDimensiList = $allDimensiList->where('is_aktif', true)->values();

        return view('menu.Budaya.index', [
            'isAdmin' => $isAdmin,
            'initialData' => $initialData,
            'thresholds' => $thresholds,
            'surveiList' => $surveiList,
            'allDimensiList' => $allDimensiList,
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
            'dimensiCatatan' => [],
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
            'dimensi_catatan' => ['nullable', 'array'],
            'dimensi_catatan.*' => ['nullable', 'string'],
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

        $dimensiScores = $survei->skorDimensi()->pluck('skor', 'dimensi_id')->all();
        $dimensiCatatan = $survei->skorDimensi()->pluck('catatan', 'dimensi_id')->all();
        $subScores = $survei->skorSub()->pluck('skor', 'sub_indikator_id')->all();
        $existingDimIds = array_values(array_unique(array_merge(
            array_keys($dimensiScores),
            array_keys($dimensiCatatan)
        )));
        $existingSubIds = array_keys($subScores);

        $dimensiList = BudayaDimensi::query()
            ->where(function ($q) use ($existingDimIds) {
                $q->where('is_aktif', true);
                if (!empty($existingDimIds)) {
                    $q->orWhereIn('id', $existingDimIds);
                }
            })
            ->with(['subIndikator' => function ($q) use ($existingSubIds) {
                $q->where(function ($sq) use ($existingSubIds) {
                    $sq->where('is_aktif', true);
                    if (!empty($existingSubIds)) {
                        $sq->orWhereIn('id', $existingSubIds);
                    }
                })->orderBy('urutan')->orderBy('id');
            }])
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $existingYears = BudayaSurvei::where('id', '!=', $survei->id)->pluck('tahun')->all();

        return view('menu.Budaya.form', [
            'mode' => 'edit',
            'survei' => $survei,
            'dimensiList' => $dimensiList,
            'dimensiScores' => $dimensiScores,
            'dimensiCatatan' => $dimensiCatatan,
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
            'dimensi_catatan' => ['nullable', 'array'],
            'dimensi_catatan.*' => ['nullable', 'string'],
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
     * Tambah dimensi utama baru pada master Budaya Keselamatan (khusus Admin / Tim Mutu).
     */
    public function storeDimensi(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $request->merge(['kode' => strtoupper(trim((string) $request->input('kode', '')))]);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('tbl_budaya_dimensi', 'kode')],
            'nama' => ['required', 'string', 'max:180'],
            'nama_singkat' => ['nullable', 'string', 'max:80'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_aktif' => ['nullable', 'boolean'],
        ], [
            'kode.unique' => 'Kode dimensi sudah terdaftar.',
        ]);

        $nextUrutan = $validated['urutan'] ?? ((int) BudayaDimensi::max('urutan') + 1);
        $nama = trim($validated['nama']);
        $singkat = trim((string) ($validated['nama_singkat'] ?? ''));

        BudayaDimensi::create([
            'kode' => $validated['kode'],
            'nama' => $nama,
            'nama_singkat' => $singkat !== '' ? $singkat : $nama,
            'deskripsi' => ($validated['deskripsi'] ?? '') !== '' ? trim($validated['deskripsi']) : null,
            'urutan' => (int) $nextUrutan,
            'is_aktif' => $request->has('is_aktif') ? $request->boolean('is_aktif') : true,
        ]);

        return redirect()
            ->route('budaya-keselamatan.index')
            ->with('success', "Dimensi \"{$nama}\" berhasil ditambahkan.")
            ->with('open_dim_modal', true);
    }

    /**
     * Perbarui kode / nama / urutan dimensi master Budaya Keselamatan (khusus Admin / Tim Mutu).
     */
    public function updateDimensi(Request $request, BudayaDimensi $dimensi): RedirectResponse
    {
        $this->authorizeAdmin();

        $request->merge(['kode' => strtoupper(trim((string) $request->input('kode', $dimensi->kode)))]);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('tbl_budaya_dimensi', 'kode')->ignore($dimensi->id)],
            'nama' => ['required', 'string', 'max:180'],
            'nama_singkat' => ['nullable', 'string', 'max:80'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'kode.unique' => 'Kode dimensi sudah digunakan.',
        ]);

        $nama = trim($validated['nama']);
        $singkat = trim((string) ($validated['nama_singkat'] ?? ''));

        $dimensi->update([
            'kode' => $validated['kode'],
            'nama' => $nama,
            'nama_singkat' => $singkat !== '' ? $singkat : ($dimensi->nama_singkat ?: $nama),
            'deskripsi' => array_key_exists('deskripsi', $validated) && $validated['deskripsi'] !== null
                ? (trim((string) $validated['deskripsi']) !== '' ? trim((string) $validated['deskripsi']) : null)
                : $dimensi->deskripsi,
            'urutan' => (int) ($validated['urutan'] ?? $dimensi->urutan),
        ]);

        return redirect()
            ->route('budaya-keselamatan.index')
            ->with('success', "Dimensi \"{$dimensi->nama}\" berhasil diperbarui.")
            ->with('open_dim_modal', true);
    }

    /**
     * Aktifkan / nonaktifkan dimensi utama Budaya Keselamatan (data survei historis tetap utuh).
     */
    public function toggleDimensi(BudayaDimensi $dimensi): RedirectResponse
    {
        $this->authorizeAdmin();

        if ($dimensi->is_aktif) {
            $otherActive = BudayaDimensi::where('is_aktif', true)->where('id', '!=', $dimensi->id)->count();
            if ($otherActive === 0) {
                return redirect()
                    ->route('budaya-keselamatan.index')
                    ->with('error', 'Minimal harus ada satu dimensi aktif untuk form survei baru.')
                    ->with('open_dim_modal', true);
            }
        }

        $dimensi->is_aktif = !$dimensi->is_aktif;
        $dimensi->save();

        $statusTxt = $dimensi->is_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('budaya-keselamatan.index')
            ->with('success', "Dimensi \"{$dimensi->nama}\" berhasil {$statusTxt}.")
            ->with('open_dim_modal', true);
    }

    /**
     * Simpan pengaturan ambang batas warna & status Budaya Keselamatan (khusus Admin / Tim Mutu).
     */
    public function updateThresholds(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'batas_tinggi' => ['required', 'numeric', 'gt:0', 'lte:100', 'gt:batas_rendah'],
            'batas_rendah' => ['required', 'numeric', 'gt:0', 'lt:100'],
            'label_tinggi' => ['required', 'string', 'max:60'],
            'label_rendah' => ['required', 'string', 'max:60'],
            'label_fokus' => ['required', 'string', 'max:60'],
            'warna_tinggi' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'warna_rendah' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'warna_fokus' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [
            'batas_tinggi.gt' => 'Batas Tinggi harus lebih besar dari Batas Rendah (dan > 0).',
            'batas_rendah.gt' => 'Batas Rendah harus lebih besar dari 0.',
            'batas_tinggi.lte' => 'Batas Tinggi maksimal 100%.',
            'warna_tinggi.regex' => 'Format warna harus hex 6 digit (contoh: #007774).',
            'warna_rendah.regex' => 'Format warna harus hex 6 digit (contoh: #eab308).',
            'warna_fokus.regex' => 'Format warna harus hex 6 digit (contoh: #ef4444).',
        ]);

        $payload = [
            'batas_tinggi' => round((float) $validated['batas_tinggi'], 2),
            'batas_rendah' => round((float) $validated['batas_rendah'], 2),
            'label_tinggi' => trim($validated['label_tinggi']),
            'label_rendah' => trim($validated['label_rendah']),
            'label_fokus' => trim($validated['label_fokus']),
            'warna_tinggi' => strtolower($validated['warna_tinggi']),
            'warna_rendah' => strtolower($validated['warna_rendah']),
            'warna_fokus' => strtolower($validated['warna_fokus']),
        ];

        $row = BudayaThreshold::query()->orderBy('id')->first();
        if ($row) {
            $row->update($payload);
        } else {
            BudayaThreshold::create($payload);
        }

        BudayaKeselamatanService::clearThresholdCache();

        return redirect()
            ->route('budaya-keselamatan.index')
            ->with('success', 'Pengaturan ambang batas & warna Budaya Keselamatan berhasil diperbarui.');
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

    /**
     * Simpan cepat Catatan Analisis (Key Insights) per dimensi & tahun dari panel Drill-Down (khusus Admin / Tim Mutu).
     */
    public function saveDimensiCatatan(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'survei_id' => ['required', 'integer', 'exists:tbl_budaya_survei,id'],
            'dimensi_id' => ['required', 'integer', 'exists:tbl_budaya_dimensi,id'],
            'catatan' => ['nullable', 'string', 'max:5000'],
        ]);

        $catatanClean = trim((string) ($validated['catatan'] ?? ''));
        $existing = BudayaSurveiDimensi::where('survei_id', $validated['survei_id'])
            ->where('dimensi_id', $validated['dimensi_id'])
            ->first();

        if ($existing) {
            $existing->update(['catatan' => $catatanClean !== '' ? $catatanClean : null]);
        } else {
            BudayaSurveiDimensi::create([
                'survei_id' => (int) $validated['survei_id'],
                'dimensi_id' => (int) $validated['dimensi_id'],
                'skor' => null,
                'catatan' => $catatanClean !== '' ? $catatanClean : null,
            ]);
        }

        return redirect()
            ->route('budaya-keselamatan.index', ['dimensi' => (int) $validated['dimensi_id']])
            ->with('success', 'Catatan analisis dimensi berhasil disimpan.');
    }

    private function saveSurvei(?BudayaSurvei $survei, array $validated): void
    {
        $userId = Auth::id();
        $dimensiInputs = $validated['dimensi'] ?? [];
        $dimensiCatatanInputs = $validated['dimensi_catatan'] ?? [];
        $hasCatatanInput = array_key_exists('dimensi_catatan', $validated);
        $subInputs = $validated['sub'] ?? [];

        $submittedDimIds = array_map('intval', array_keys($dimensiInputs));
        $dimensiList = BudayaDimensi::query()
            ->where(function ($q) use ($submittedDimIds) {
                $q->where('is_aktif', true);
                if (!empty($submittedDimIds)) {
                    $q->orWhereIn('id', $submittedDimIds);
                }
            })
            ->with('subIndikator')
            ->get();

        DB::transaction(function () use ($survei, $validated, $userId, $dimensiInputs, $dimensiCatatanInputs, $hasCatatanInput, $subInputs, $dimensiList) {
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

                $rawCatatan = $hasCatatanInput ? trim((string) ($dimensiCatatanInputs[$dim->id] ?? '')) : null;

                if ($dimSkor !== null || ($hasCatatanInput && $rawCatatan !== '')) {
                    $dimUpdate = ['skor' => $dimSkor];
                    if ($hasCatatanInput) {
                        $dimUpdate['catatan'] = $rawCatatan !== '' ? $rawCatatan : null;
                    }
                    BudayaSurveiDimensi::updateOrCreate(
                        ['survei_id' => $survei->id, 'dimensi_id' => $dim->id],
                        $dimUpdate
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
        if (!Auth::user()?->hasPermission('cap_budaya_kelola')) {
            abort(403, 'Anda tidak memiliki izin untuk mengelola data survei Budaya Keselamatan.');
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
