<?php

namespace App\Http\Controllers\Ikp;

use App\Http\Controllers\Controller;
use App\Models\Ikp\IkpDampak;
use App\Models\Ikp\IkpGradeRisiko;
use App\Models\Ikp\IkpMatriksRisiko;
use App\Models\Ikp\IkpProbabilitas;
use App\Services\Ikp\IkpAksesService;
use App\Services\Ikp\RisikoIkpService;
use App\Services\MasterCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IkpMasterRisikoController extends Controller
{
    private function authorizeTimMutu(): void
    {
        if (!IkpAksesService::isTimMutu(Auth::user())) {
            abort(403, 'Halaman Master Pita & Matriks Risiko IKP hanya dapat diakses oleh Administrator dan Tim Mutu.');
        }
    }

    public function index(Request $request): View
    {
        $this->authorizeTimMutu();

        $activeTab = $request->query('tab') === 'matriks' ? 'matriks' : 'pita';
        $grades = MasterCacheService::ikpGrades(false);
        $activeGrades = $grades->filter(fn (IkpGradeRisiko $g) => $g->is_aktif !== false)->values();
        // Standar Permenkes: Baris Probabilitas 5 (atas) -> 1 (bawah), Kolom Dampak 1 (kiri) -> 5 (kanan)
        $probabilitasList = IkpProbabilitas::orderByDesc('skor')->get();
        $dampakList = IkpDampak::orderBy('skor')->get();
        $matrix = RisikoIkpService::resolvedMatrixMap();

        return view('menu.Ikp.master-risiko', [
            'activeTab' => $activeTab,
            'grades' => $grades,
            'activeGrades' => $activeGrades,
            'gradesByKey' => $grades->keyBy('grade'),
            'dampakList' => $dampakList,
            'probabilitasList' => $probabilitasList,
            'matrix' => $matrix,
        ]);
    }

    public function storeGrade(Request $request): RedirectResponse
    {
        $this->authorizeTimMutu();

        $rawSlug = trim((string) $request->input('grade', ''));
        $slug = $rawSlug !== ''
            ? Str::slug($rawSlug, '_')
            : Str::slug((string) $request->input('label', ''), '_');
        $request->merge(['grade' => $slug]);

        $validated = $request->validate([
            'grade' => ['required', 'string', 'max:30', 'regex:/^[a-z0-9_]+$/', Rule::unique('tbl_ikp_grade_risiko', 'grade')],
            'label' => ['required', 'string', 'max:50'],
            'singkatan' => ['nullable', 'string', 'max:15'],
            'warna_hex' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'tindak_lanjut' => ['nullable', 'string', 'max:1000'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'grade.unique' => 'Kode pita risiko sudah digunakan.',
            'grade.regex' => 'Kode pita risiko hanya boleh berisi huruf kecil, angka, atau garis bawah.',
            'warna_hex.regex' => 'Format warna harus hex 6 digit (contoh: #2563eb).',
        ]);

        $urutan = $validated['urutan'] ?? ((int) IkpGradeRisiko::max('urutan') + 1);
        $singkatan = trim((string) ($validated['singkatan'] ?? ''));

        IkpGradeRisiko::create([
            'grade' => $validated['grade'],
            'label' => trim($validated['label']),
            'singkatan' => $singkatan !== '' ? strtoupper($singkatan) : strtoupper(mb_substr(trim($validated['label']), 0, 2)),
            'warna_hex' => strtolower($validated['warna_hex']),
            'skor_min' => 1,
            'skor_max' => 25,
            'tindak_lanjut' => ($validated['tindak_lanjut'] ?? '') !== '' ? trim($validated['tindak_lanjut']) : null,
            'urutan' => (int) $urutan,
            'is_aktif' => true,
        ]);

        MasterCacheService::clearIkpRiskMaster();

        return redirect()
            ->route('ikp.master-risiko.index', ['tab' => 'pita'])
            ->with('success', 'Pita risiko baru berhasil ditambahkan dan langsung aktif di sistem.');
    }

    public function updateGrade(Request $request, IkpGradeRisiko $grade): RedirectResponse
    {
        $this->authorizeTimMutu();

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'singkatan' => ['nullable', 'string', 'max:15'],
            'warna_hex' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'tindak_lanjut' => ['nullable', 'string', 'max:1000'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_aktif' => ['nullable', 'boolean'],
        ], [
            'warna_hex.regex' => 'Format warna harus hex 6 digit (contoh: #2563eb).',
        ]);

        $singkatan = trim((string) ($validated['singkatan'] ?? ''));
        $targetAktif = $request->has('is_aktif') ? $request->boolean('is_aktif') : (bool) $grade->is_aktif;

        if (!$targetAktif && $grade->is_aktif) {
            $otherActive = IkpGradeRisiko::where('is_aktif', true)->where('id', '!=', $grade->id)->count();
            if ($otherActive === 0) {
                return back()->with('error', 'Minimal harus ada satu pita risiko yang berstatus aktif.');
            }
        }

        $grade->update([
            'label' => trim($validated['label']),
            'singkatan' => $singkatan !== '' ? strtoupper($singkatan) : $grade->shortCode(),
            'warna_hex' => strtolower($validated['warna_hex']),
            'tindak_lanjut' => ($validated['tindak_lanjut'] ?? '') !== '' ? trim($validated['tindak_lanjut']) : null,
            'urutan' => (int) ($validated['urutan'] ?? $grade->urutan),
            'is_aktif' => $targetAktif,
        ]);

        MasterCacheService::clearIkpRiskMaster();

        return redirect()
            ->route('ikp.master-risiko.index', ['tab' => 'pita'])
            ->with('success', "Pita risiko {$grade->label} berhasil diperbarui.");
    }

    public function toggleGrade(IkpGradeRisiko $grade): RedirectResponse
    {
        $this->authorizeTimMutu();

        if ($grade->is_aktif) {
            $otherActive = IkpGradeRisiko::where('is_aktif', true)->where('id', '!=', $grade->id)->count();
            if ($otherActive === 0) {
                return back()->with('error', 'Minimal harus ada satu pita risiko yang berstatus aktif.');
            }
        }

        $grade->update(['is_aktif' => !$grade->is_aktif]);
        MasterCacheService::clearIkpRiskMaster();

        $statusLabel = $grade->is_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('ikp.master-risiko.index', ['tab' => 'pita'])
            ->with('success', "Pita risiko {$grade->label} berhasil {$statusLabel}.");
    }

    public function saveMatrix(Request $request): RedirectResponse
    {
        $this->authorizeTimMutu();

        $validGrades = IkpGradeRisiko::pluck('grade')->all();

        $validated = $request->validate([
            'matrix' => ['required', 'array'],
            'matrix.*' => ['required', 'array'],
            'matrix.*.*' => ['required', 'string', Rule::in($validGrades)],
        ], [
            'matrix.*.*.in' => 'Pilihan pita risiko pada sel matriks tidak valid.',
        ]);

        DB::transaction(function () use ($validated) {
            for ($d = 1; $d <= 5; $d++) {
                for ($p = 1; $p <= 5; $p++) {
                    $gradeKey = $validated['matrix'][$d][$p] ?? null;
                    if (!$gradeKey) {
                        continue;
                    }
                    IkpMatriksRisiko::updateOrCreate(
                        [
                            'dampak_skor' => $d,
                            'probabilitas_skor' => $p,
                        ],
                        [
                            'grade' => $gradeKey,
                        ]
                    );
                }
            }
        });

        MasterCacheService::clearIkpRiskMaster();

        return redirect()
            ->route('ikp.master-risiko.index', ['tab' => 'matriks'])
            ->with('success', 'Matriks Grading Risiko 5x5 berhasil disimpan dan langsung berlaku pada kalkulator IKP.');
    }
}
