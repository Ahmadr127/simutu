<?php

namespace App\Http\Controllers;

use App\Models\Ikp\IkpOpsi;
use App\Models\ManajemenRisiko\MasterJenisRisiko;
use App\Services\Ikp\IkpAksesService;
use App\Services\MasterCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterReferensiController extends Controller
{
    public const KELOMPOK_LABELS = [
        IkpOpsi::JENIS_INSIDEN => 'Jenis Insiden',
        IkpOpsi::PENANGGUNG_BIAYA => 'Penanggung Biaya',
        IkpOpsi::JENIS_KELAMIN => 'Jenis Kelamin',
        IkpOpsi::PELAPOR_PERTAMA => 'Pelapor Pertama',
        IkpOpsi::KATEGORI_PASIEN => 'Kategori Pasien',
        IkpOpsi::TEMPAT_INSIDEN => 'Tempat Insiden',
        IkpOpsi::UNIT_TERKAIT => 'Unit / Departemen Terkait',
        IkpOpsi::TINDAK_LANJUT_OLEH => 'Tindak Lanjut Oleh',
        IkpOpsi::TIPE_HARM => 'Tipe Harm',
        IkpOpsi::DERAJAT_HARM => 'Derajat Harm',
        IkpOpsi::CARA_DETEKSI => 'Cara Deteksi',
        IkpOpsi::DAMPAK_FASYANKES => 'Dampak Fasyankes',
        IkpOpsi::YA_TIDAK => 'Opsi Ya / Tidak',
    ];

    private function authorizeTimMutu(): void
    {
        $user = Auth::user();
        if (!$user || (!$user->hasPermission('cap_ikp_semua_unit') && !$user->hasPermission('cap_mr_kelola_semua_unit'))) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman Master Referensi Mutu & Risiko.');
        }
    }

    public function index(Request $request): View
    {
        $this->authorizeTimMutu();

        $activeTab = $request->query('tab') === 'opsi_ikp' ? 'opsi_ikp' : 'jenis_risiko';
        $jenisRisikoList = MasterCacheService::jenisRisiko(false);

        $dbKelompok = IkpOpsi::query()
            ->select('kelompok')
            ->distinct()
            ->orderBy('kelompok')
            ->pluck('kelompok')
            ->all();

        $kelompokOptions = self::KELOMPOK_LABELS;
        foreach ($dbKelompok as $k) {
            if (!isset($kelompokOptions[$k])) {
                $kelompokOptions[$k] = ucwords(strtolower(str_replace('_', ' ', (string) $k)));
            }
        }

        $selectedKelompok = trim((string) $request->query('kelompok', IkpOpsi::JENIS_INSIDEN));
        if ($selectedKelompok !== 'ALL' && !array_key_exists($selectedKelompok, $kelompokOptions)) {
            $selectedKelompok = IkpOpsi::JENIS_INSIDEN;
        }

        $opsiQuery = IkpOpsi::query()->orderBy('kelompok')->orderBy('urutan')->orderBy('kode');
        if ($selectedKelompok !== 'ALL') {
            $opsiQuery->where('kelompok', $selectedKelompok);
        }
        $opsiList = $opsiQuery->get();

        return view('menu.MasterReferensi.index', [
            'activeTab' => $activeTab,
            'jenisRisikoList' => $jenisRisikoList,
            'kelompokOptions' => $kelompokOptions,
            'selectedKelompok' => $selectedKelompok,
            'opsiList' => $opsiList,
        ]);
    }

    // ------------------------------------------------------------------
    // CRUD Jenis Risiko (Usulan Risk Register)
    // ------------------------------------------------------------------
    public function storeJenisRisiko(Request $request): RedirectResponse
    {
        $this->authorizeTimMutu();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:60', Rule::unique('tbl_master_jenis_risiko', 'nama')],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'nama.unique' => 'Nama jenis risiko sudah ada.',
        ]);

        $urutan = $validated['urutan'] ?? ((int) MasterJenisRisiko::max('urutan') + 1);

        MasterJenisRisiko::create([
            'nama' => trim($validated['nama']),
            'keterangan' => ($validated['keterangan'] ?? '') !== '' ? trim($validated['keterangan']) : null,
            'urutan' => (int) $urutan,
            'is_aktif' => true,
        ]);

        MasterCacheService::clearJenisRisiko();

        return redirect()
            ->route('master-referensi.index', ['tab' => 'jenis_risiko'])
            ->with('success', 'Jenis Risiko baru berhasil ditambahkan.');
    }

    public function updateJenisRisiko(Request $request, MasterJenisRisiko $jenisRisiko): RedirectResponse
    {
        $this->authorizeTimMutu();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:60', Rule::unique('tbl_master_jenis_risiko', 'nama')->ignore($jenisRisiko->id)],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'nama.unique' => 'Nama jenis risiko sudah digunakan.',
        ]);

        $jenisRisiko->update([
            'nama' => trim($validated['nama']),
            'keterangan' => ($validated['keterangan'] ?? '') !== '' ? trim($validated['keterangan']) : null,
            'urutan' => (int) ($validated['urutan'] ?? $jenisRisiko->urutan),
        ]);

        MasterCacheService::clearJenisRisiko();

        return redirect()
            ->route('master-referensi.index', ['tab' => 'jenis_risiko'])
            ->with('success', "Jenis Risiko {$jenisRisiko->nama} berhasil diperbarui.");
    }

    public function toggleJenisRisiko(MasterJenisRisiko $jenisRisiko): RedirectResponse
    {
        $this->authorizeTimMutu();

        if ($jenisRisiko->is_aktif) {
            $otherActive = MasterJenisRisiko::where('is_aktif', true)->where('id', '!=', $jenisRisiko->id)->count();
            if ($otherActive === 0) {
                return back()->with('error', 'Minimal harus ada satu Jenis Risiko yang berstatus aktif.');
            }
        }

        $jenisRisiko->update(['is_aktif' => !$jenisRisiko->is_aktif]);
        MasterCacheService::clearJenisRisiko();

        $statusLabel = $jenisRisiko->is_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('master-referensi.index', ['tab' => 'jenis_risiko'])
            ->with('success', "Jenis Risiko {$jenisRisiko->nama} berhasil {$statusLabel}.");
    }

    // ------------------------------------------------------------------
    // CRUD Opsi Dropdown IKP (tbl_ikp_opsi)
    // ------------------------------------------------------------------
    public function storeIkpOpsi(Request $request): RedirectResponse
    {
        $this->authorizeTimMutu();

        $request->merge([
            'kelompok' => strtoupper(trim((string) $request->input('kelompok', ''))),
            'kode' => strtoupper(trim((string) $request->input('kode', ''))),
        ]);

        $validated = $request->validate([
            'kelompok' => ['required', 'string', 'max:50'],
            'kode' => ['required', 'string', 'max:20', Rule::unique('tbl_ikp_opsi', 'kode')],
            'nama' => ['required', 'string', 'max:180'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'kode.unique' => 'Kode opsi IKP sudah terdaftar.',
        ]);

        $urutan = $validated['urutan'] ?? ((int) IkpOpsi::where('kelompok', $validated['kelompok'])->max('urutan') + 1);

        IkpOpsi::create([
            'kelompok' => $validated['kelompok'],
            'kode' => $validated['kode'],
            'nama' => trim($validated['nama']),
            'urutan' => (int) $urutan,
            'keterangan' => ($validated['keterangan'] ?? '') !== '' ? trim($validated['keterangan']) : null,
            'is_aktif' => true,
        ]);

        MasterCacheService::clearIkpOpsi();

        return redirect()
            ->route('master-referensi.index', ['tab' => 'opsi_ikp', 'kelompok' => $validated['kelompok']])
            ->with('success', "Opsi IKP {$validated['kode']} berhasil ditambahkan.");
    }

    public function updateIkpOpsi(Request $request, IkpOpsi $ikpOpsi): RedirectResponse
    {
        $this->authorizeTimMutu();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:180'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $ikpOpsi->update([
            'nama' => trim($validated['nama']),
            'urutan' => (int) ($validated['urutan'] ?? $ikpOpsi->urutan),
            'keterangan' => ($validated['keterangan'] ?? '') !== '' ? trim($validated['keterangan']) : null,
        ]);

        MasterCacheService::clearIkpOpsi();

        return redirect()
            ->route('master-referensi.index', ['tab' => 'opsi_ikp', 'kelompok' => $ikpOpsi->kelompok])
            ->with('success', "Opsi IKP {$ikpOpsi->kode} berhasil diperbarui.");
    }

    public function toggleIkpOpsi(IkpOpsi $ikpOpsi): RedirectResponse
    {
        $this->authorizeTimMutu();

        $ikpOpsi->update(['is_aktif' => !$ikpOpsi->is_aktif]);
        MasterCacheService::clearIkpOpsi();

        $statusLabel = $ikpOpsi->is_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('master-referensi.index', ['tab' => 'opsi_ikp', 'kelompok' => $ikpOpsi->kelompok])
            ->with('success', "Opsi IKP {$ikpOpsi->kode} berhasil {$statusLabel}.");
    }
}
