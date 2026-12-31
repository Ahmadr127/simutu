<?php

namespace App\Http\Controllers\IndikatorMutu;

use App\Http\Controllers\Controller;
use App\Models\tbl_indikator;
use App\Models\tbl_kamus_indikator;
use App\Services\IndikatorMutuService;
use App\Services\IndikatorVersioningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KamusIndikatorController extends Controller
{
    protected IndikatorMutuService $indikatorService;
    protected IndikatorVersioningService $versioningService;

    public function __construct(
        IndikatorMutuService $indikatorService,
        IndikatorVersioningService $versioningService
    ) {
        $this->indikatorService = $indikatorService;
        $this->versioningService = $versioningService;
    }

    /**
     * Daftar Profil Indikator kini disatukan ke Master Indikator — redirect aman sambil mempertahankan query filter.
     */
    public function index(Request $request)
    {
        return redirect()->route('master-indikator.index', $request->query());
    }

    /**
     * Pendaftaran indikator & profil baru kini terpusat di Master Indikator.
     */
    public function create()
    {
        $user = Auth::user();
        if ($user && $user->hasPermission('master_indikator')) {
            return redirect()->route('master-indikator.create')
                ->with('info', 'Pendaftaran indikator dan profil baru kini terpusat di menu Master Indikator.');
        }

        return redirect()->route('master-indikator.index')
            ->with('info', 'Penambahan indikator baru dilakukan melalui menu Master Indikator.');
    }

    /**
     * Pendaftaran baru melalui kamus-indikator dinonaktifkan untuk mencegah duplikasi kamus.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        if (!tbl_kamus_indikator::canUserEditProfil($user)) {
            abort(403, 'Anda tidak memiliki izin untuk menambah profil indikator.');
        }

        return redirect()->route('master-indikator.index')
            ->with('info', 'Penambahan indikator baru dilakukan melalui menu Master Indikator.');
    }

    /**
     * Show the form for editing/completing profile narrative (Anti-IDOR + Role Guard + Kunci INM).
     */
    public function edit(Request $request, string $id)
    {
        $user = Auth::user();
        if (!tbl_kamus_indikator::canUserEditProfil($user)) {
            abort(403, 'Role Anda hanya memiliki akses lihat dan unduh PDF Profil Indikator.');
        }

        $data = DB::table('tbl_kamus_indikator')
            ->join('tbl_indikator', 'tbl_indikator.id', '=', 'tbl_kamus_indikator.indikator_id')
            ->leftJoin('tbl_unit', 'tbl_unit.id', '=', 'tbl_indikator.unit_id')
            ->leftJoin('users as profil_verifier', 'profil_verifier.id', '=', 'tbl_kamus_indikator.profil_verified_by')
            ->select(
                'tbl_kamus_indikator.*',
                'tbl_indikator.nama_indikator',
                'tbl_indikator.nama_spk_mou',
                'tbl_indikator.unit_id',
                'tbl_indikator.tipe_pengukuran',
                'tbl_indikator.arah_target',
                'tbl_indikator.target_indikator',
                'tbl_indikator.target_min',
                'tbl_indikator.target_max',
                'tbl_unit.nama_unit',
                'profil_verifier.nama_lengkap as profil_verifier_name'
            )
            ->where('tbl_kamus_indikator.id', $id)
            ->first();

        if (!$data) {
            return redirect()->route('master-indikator.index')
                ->with('error', 'Data Profil Indikator tidak ditemukan.');
        }

        $isAdminMutu = $user->hasPermission('cap_indikator_semua_unit');
        if (!$isAdminMutu && !$user->hasUnit((int) $data->unit_id)) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah profil indikator unit lain.');
        }

        if (!tbl_kamus_indikator::canUserEditProfil($user, $data)) {
            abort(403, 'Profil Indikator Nasional Mutu (INM) hanya dapat dikelola oleh Tim Mutu, Direktur, atau Administrator.');
        }

        $periodeAktif = $this->indikatorService->getPeriodeAktif();
        $requestedPeriodeId = $request->filled('periode_id') && is_numeric($request->periode_id)
            ? (int) $request->periode_id
            : null;
        $targetPeriode = $this->versioningService->resolveTargetPeriode(
            (int) $data->indikator_id,
            $requestedPeriodeId,
            $periodeAktif
        );
        $targetPeriodeId = $targetPeriode?->id;

        $dimensi = DB::table('tbl_dimensi_mutu')->orderBy('id')->get();
        $selectedDimensi = array_values(array_filter(array_map('trim', explode(',', (string) ($data->dimensi_mutu_id ?? '')))));
        $periodePengumpulan = DB::table('tbl_periode_pengumpulan_data')->orderBy('id')->get();
        $periodeAnalisis = DB::table('tbl_periode_analisis_data')->orderBy('id')->get();
        $penyajianData = DB::table('tbl_penyajian_data')->orderBy('id')->get();
        $kategoriImprs = DB::table('tbl_kategori_imprs')->orderBy('nama_kategori_imprs', 'ASC')->get();
        $jenisIndikator = DB::table('tbl_jenis_indikator')->orderBy('id')->get();

        $profilLengkap = tbl_kamus_indikator::isProfileComplete($data, $data->tipe_pengukuran ?? null);
        $canVerifyProfil = tbl_kamus_indikator::canUserVerifyProfil($user, $data);
        $unitHasValidator = in_array((int) $data->unit_id, tbl_kamus_indikator::unitIdsWithActiveValidator(), true);

        return view('menu.IndikatorMutu.kamus-indikator.edit', compact(
            'data',
            'dimensi',
            'selectedDimensi',
            'periodePengumpulan',
            'periodeAnalisis',
            'penyajianData',
            'kategoriImprs',
            'jenisIndikator',
            'isAdminMutu',
            'targetPeriode',
            'targetPeriodeId',
            'profilLengkap',
            'canVerifyProfil',
            'unitHasValidator'
        ));
    }

    /**
     * Update profile narrative (Anti-IDOR + Role Guard + Versioning + Nullable incremental save).
     */
    public function update(Request $request, string $id)
    {
        $user = Auth::user();
        if (!tbl_kamus_indikator::canUserEditProfil($user)) {
            abort(403, 'Role Anda tidak memiliki izin untuk mengubah Profil Indikator.');
        }

        $oldKamus = DB::table('tbl_kamus_indikator')->where('id', $id)->first();
        if (!$oldKamus) {
            return redirect()->route('master-indikator.index')
                ->with('error', 'Data Profil Indikator tidak ditemukan.');
        }

        $oldIndikator = DB::table('tbl_indikator')->where('id', $oldKamus->indikator_id)->first();
        if (!$oldIndikator) {
            return redirect()->route('master-indikator.index')
                ->with('error', 'Master Indikator terkait tidak ditemukan.');
        }

        $isAdminMutu = $user->hasPermission('cap_indikator_semua_unit');
        if (!$isAdminMutu && !$user->hasUnit((int) $oldIndikator->unit_id)) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah profil indikator unit lain.');
        }

        if (!tbl_kamus_indikator::canUserEditProfil($user, $oldKamus)) {
            abort(403, 'Profil Indikator Nasional Mutu (INM) hanya dapat dikelola oleh Tim Mutu, Direktur, atau Administrator.');
        }

        $isInm = tbl_kamus_indikator::isInmKategori($oldKamus->kategori_indikator);
        $canEditTarget = !$isInm || $isAdminMutu;
        $tipePengukuran = (string) ($oldIndikator->tipe_pengukuran ?? tbl_indikator::TIPE_PERSENTASE);
        $isAbsolut = strtolower(trim($tipePengukuran)) === tbl_indikator::TIPE_ABSOLUT;

        $rules = [
            'dimensi_mutu_id' => ['nullable', 'array'],
            'dimensi_mutu_id.*' => ['integer', 'exists:tbl_dimensi_mutu,id'],
            'jenis_indikator_id' => ['nullable', 'integer', 'exists:tbl_jenis_indikator,id'],
            'dasar_pemikiran' => ['nullable', 'string'],
            'tujuan' => ['nullable', 'string'],
            'definisi_operasional' => ['nullable', 'string'],
            'satuan_pengukuran' => ['nullable', 'string'],
            'numerator' => ['nullable', 'string'],
            'denominator' => ['nullable', 'string'],
            'target_pencapaian' => ['nullable', 'string'],
            'kriteria_inklusi' => ['nullable', 'string'],
            'kriteria_eksklusi' => ['nullable', 'string'],
            'formula' => ['nullable', 'string'],
            'metode_pengumpulan_data' => ['nullable', 'string'],
            'sumber_data' => ['nullable', 'string'],
            'instrumen_pengambilan_data' => ['nullable', 'string'],
            'populasi' => ['nullable', 'string'],
            'sampel' => ['nullable', 'string'],
            'periode_pengumpulan_data_id' => ['nullable', 'integer', 'exists:tbl_periode_pengumpulan_data,id'],
            'periode_analisis_data_id' => ['nullable', 'integer', 'exists:tbl_periode_analisis_data,id'],
            'penyajian_data_id' => ['nullable', 'integer', 'exists:tbl_penyajian_data,id'],
            'penanggung_jawab' => ['nullable', 'string'],
        ];

        $hasStructuredTargetInput = $canEditTarget
            && ($request->has('arah_target') || $request->has('target_indikator') || $request->has('target_min') || $request->has('target_max'));

        if ($hasStructuredTargetInput) {
            $rules['arah_target'] = ['required', Rule::in($isAbsolut ? ['lebih_kecil', 'lebih_besar'] : ['lebih_besar', 'lebih_kecil', 'range'])];
            $rules['target_indikator'] = $isAbsolut ? ['nullable', 'numeric', 'min:0'] : ['nullable', 'numeric'];
            $rules['target_min'] = ['nullable', 'numeric'];
            $rules['target_max'] = ['nullable', 'numeric'];
        }

        if ($isAdminMutu) {
            $rules['kategori_indikator'] = ['required', 'array', 'min:1'];
            $rules['kategori_indikator.*'] = ['string', Rule::in(tbl_kamus_indikator::KATEGORI_LIST)];
            $rules['kategori_id'] = ['nullable', 'integer', 'exists:tbl_kategori_imprs,id'];
        }

        $request->validate($rules, [
            'arah_target.required' => 'Operator arah target wajib dipilih.',
            'arah_target.in' => 'Operator arah target tidak sesuai dengan tipe pengukuran indikator.',
            'target_indikator.numeric' => 'Nilai target pencapaian harus berupa angka tanpa simbol %.',
            'target_indikator.min' => 'Nilai target absolut tidak boleh negatif.',
            'target_min.numeric' => 'Batas bawah (Min) target harus berupa angka.',
            'target_max.numeric' => 'Batas atas (Max) target harus berupa angka.',
        ]);

        if ($hasStructuredTargetInput) {
            $reqArah = (string) $request->input('arah_target');
            if ($reqArah === 'range') {
                if ($request->input('target_min') === null || $request->input('target_min') === ''
                    || $request->input('target_max') === null || $request->input('target_max') === '') {
                    return back()->withInput()->withErrors([
                        'target_min' => 'Target batas bawah (Min) dan batas atas (Max) wajib diisi untuk tipe Range.',
                    ]);
                }
                if ((float) $request->input('target_min') > (float) $request->input('target_max')) {
                    return back()->withInput()->withErrors([
                        'target_min' => 'Target batas bawah (Min) tidak boleh lebih besar dari batas atas (Max).',
                    ]);
                }
            } else {
                if ($request->input('target_indikator') === null || $request->input('target_indikator') === '') {
                    return back()->withInput()->withErrors([
                        'target_indikator' => 'Nilai angka target pencapaian wajib diisi.',
                    ]);
                }
            }
        }

        if ($isAdminMutu && in_array('Prioritas RS', (array) $request->input('kategori_indikator', []), true)) {
            $request->validate([
                'kategori_id' => ['required', 'integer', 'exists:tbl_kategori_imprs,id'],
            ]);
        }

        $cleanStr = static function ($v): ?string {
            $s = trim((string) ($v ?? ''));
            return $s === '' ? null : $s;
        };

        $dimensiIds = array_values(array_unique(array_filter(
            array_map('strval', (array) $request->input('dimensi_mutu_id', [])),
            fn ($v) => trim($v) !== ''
        )));

        $kategoriString = $isAdminMutu
            ? implode(',', array_values(array_unique((array) $request->input('kategori_indikator', []))))
            : (string) $oldKamus->kategori_indikator;

        $kategoriId = $isAdminMutu
            ? (in_array('Prioritas RS', (array) $request->input('kategori_indikator', []), true) && $request->filled('kategori_id')
                ? (int) $request->input('kategori_id')
                : null)
            : $oldKamus->kategori_id;

        $satuanSynced = tbl_indikator::satuanLabelFromType($tipePengukuran);

        $masterOverrides = [];
        if ($hasStructuredTargetInput) {
            $newArah = (string) $request->input('arah_target');
            $newTargetInd = $newArah !== 'range' ? (float) $request->input('target_indikator') : null;
            $newTargetMin = $newArah === 'range' ? (float) $request->input('target_min') : null;
            $newTargetMax = $newArah === 'range' ? (float) $request->input('target_max') : null;

            $masterOverrides['arah_target'] = $newArah;
            $masterOverrides['target_indikator'] = $newTargetInd;
            $masterOverrides['target_min'] = $newTargetMin;
            $masterOverrides['target_max'] = $newTargetMax;

            $targetPencapaian = tbl_kamus_indikator::formatDefaultTargetPencapaian(
                $newArah,
                $newTargetInd,
                $newTargetMin,
                $newTargetMax,
                $tipePengukuran
            );
        } elseif ($canEditTarget) {
            $targetPencapaian = $cleanStr($request->input('target_pencapaian'));
            if ($targetPencapaian === null) {
                $targetPencapaian = tbl_kamus_indikator::formatDefaultTargetPencapaian(
                    (string) ($oldIndikator->arah_target ?? 'lebih_besar'),
                    $oldIndikator->target_indikator,
                    $oldIndikator->target_min,
                    $oldIndikator->target_max,
                    $tipePengukuran
                );
            }
        } else {
            // INM non-Tim Mutu: kunci target tetap sesuai tbl_indikator
            $targetPencapaian = tbl_kamus_indikator::formatDefaultTargetPencapaian(
                (string) ($oldIndikator->arah_target ?? 'lebih_besar'),
                $oldIndikator->target_indikator,
                $oldIndikator->target_min,
                $oldIndikator->target_max,
                $tipePengukuran
            ) ?? $oldKamus->target_pencapaian;
        }

        $newKamusData = [
            'kategori_indikator' => $kategoriString,
            'kategori_id' => $kategoriId,
            'dimensi_mutu_id' => !empty($dimensiIds) ? implode(',', $dimensiIds) : null,
            'jenis_indikator_id' => $request->filled('jenis_indikator_id') ? (int) $request->input('jenis_indikator_id') : null,
            'dasar_pemikiran' => $cleanStr($request->input('dasar_pemikiran')),
            'tujuan' => $cleanStr($request->input('tujuan')),
            'definisi_operasional' => $cleanStr($request->input('definisi_operasional')),
            'numerator' => $cleanStr($request->input('numerator')),
            'denominator' => $cleanStr($request->input('denominator')),
            'satuan_pengukuran' => $satuanSynced,
            'target_pencapaian' => $targetPencapaian,
            'kriteria_inklusi' => $cleanStr($request->input('kriteria_inklusi')),
            'kriteria_eksklusi' => $cleanStr($request->input('kriteria_eksklusi')),
            'formula' => $cleanStr($request->input('formula')),
            'metode_pengumpulan_data' => $cleanStr($request->input('metode_pengumpulan_data')),
            'sumber_data' => $cleanStr($request->input('sumber_data')),
            'instrumen_pengambilan_data' => $cleanStr($request->input('instrumen_pengambilan_data')),
            'populasi' => $cleanStr($request->input('populasi')),
            'sampel' => $cleanStr($request->input('sampel')),
            'periode_pengumpulan_data_id' => $request->filled('periode_pengumpulan_data_id') ? (int) $request->input('periode_pengumpulan_data_id') : null,
            'periode_analisis_data_id' => $request->filled('periode_analisis_data_id') ? (int) $request->input('periode_analisis_data_id') : null,
            'penyajian_data_id' => $request->filled('penyajian_data_id') ? (int) $request->input('penyajian_data_id') : null,
            'penanggung_jawab' => $cleanStr($request->input('penanggung_jawab')),
        ];

        if ($isAdminMutu && !tbl_kamus_indikator::isKontrakKategori($kategoriString)) {
            $masterOverrides['nama_spk_mou'] = null;
        }

        $periodeAktif = $this->indikatorService->getPeriodeAktif();
        $requestedPeriodeId = $request->filled('target_periode_id') && is_numeric($request->target_periode_id)
            ? (int) $request->target_periode_id
            : ($request->filled('periode_id') && is_numeric($request->periode_id) ? (int) $request->periode_id : null);
        $targetPeriode = $this->versioningService->resolveTargetPeriode(
            (int) $oldIndikator->id,
            $requestedPeriodeId,
            $periodeAktif
        );

        $masterChanged = !empty($masterOverrides) && $this->versioningService->masterFieldsChanged(
            $oldIndikator,
            array_merge((array) $oldIndikator, $masterOverrides)
        );
        $kamusChanged = $this->versioningService->kamusFieldsChanged($oldKamus, $newKamusData);

        // Jika isi profil atau target diubah oleh non-validator unit/Admin, reset status verifikasi Manager
        $isValidatorForUnit = ((int) $user->role_id === 1)
            || ($user->hasPermission('laporan_validator') && $user->hasUnit((int) $oldIndikator->unit_id));
        if (($kamusChanged || $masterChanged) && !$isValidatorForUnit) {
            $newKamusData['profil_verified_by'] = null;
            $newKamusData['profil_verified_at'] = null;
            $newKamusData['profil_verified_note'] = null;
        }

        if (
            $targetPeriode
            && $this->versioningService->hasHistoryInOtherPeriod((int) $oldIndikator->id, $targetPeriode)
            && ($kamusChanged || $masterChanged)
        ) {
            $this->versioningService->cloneForNewPeriod(
                $oldIndikator,
                $targetPeriode,
                $masterOverrides,
                $newKamusData
            );

            return redirect()
                ->route('master-indikator.index', ['periode_id' => $targetPeriode->id])
                ->with(
                    'success',
                    'Perubahan profil indikator berhasil disimpan untuk periode ' . $targetPeriode->tahun
                    . ' (data profil periode lainnya tetap tersimpan).'
                );
        }

        DB::transaction(function () use ($id, $oldIndikator, $newKamusData, $masterOverrides) {
            $now = now();
            DB::table('tbl_kamus_indikator')
                ->where('id', $id)
                ->update(array_merge($newKamusData, ['updated_at' => $now]));

            if (!empty($masterOverrides)) {
                DB::table('tbl_indikator')
                    ->where('id', $oldIndikator->id)
                    ->update(array_merge($masterOverrides, ['updated_at' => $now]));
            }
        });

        return redirect()
            ->route('master-indikator.index', $targetPeriode ? ['periode_id' => $targetPeriode->id] : [])
            ->with('success', 'Data Profil Indikator berhasil diperbarui.');
    }

    /**
     * Verifikasi Profil Indikator oleh Manager / Supervisor unit terkait (non-blocking).
     * Ditolak 403 untuk non-validator, lintas unit, atau kategori INM/Nasional.
     */
    public function verifyProfil(Request $request, string $indikator)
    {
        $user = Auth::user();
        if (!$user || !tbl_kamus_indikator::canUserVerifyProfil($user)) {
            abort(403, 'Hanya Manager/Supervisor unit terkait atau Administrator yang dapat memverifikasi Profil Indikator.');
        }

        $row = DB::table('tbl_indikator')
            ->leftJoin('tbl_kamus_indikator', function ($join) {
                $join->on('tbl_kamus_indikator.id', '=', 'tbl_indikator.kamus_indikator_id');
            })
            ->select(
                'tbl_indikator.id as indikator_id',
                'tbl_indikator.unit_id',
                'tbl_indikator.tipe_pengukuran',
                'tbl_indikator.nama_indikator',
                'tbl_kamus_indikator.*'
            )
            ->where('tbl_indikator.id', (int) $indikator)
            ->first();

        if (!$row || empty($row->id)) {
            return back()->with('error', 'Data Profil Indikator tidak ditemukan.');
        }

        if (tbl_kamus_indikator::isInmKategori($row->kategori_indikator ?? null)) {
            abort(403, 'Profil Indikator Nasional Mutu (INM) dikelola oleh Tim Mutu dan tidak memerlukan verifikasi Manager.');
        }

        if ((int) $user->role_id !== 1 && !$user->hasUnit((int) $row->unit_id)) {
            abort(403, 'Anda tidak berhak memverifikasi Profil Indikator milik unit lain.');
        }

        if (!tbl_kamus_indikator::isProfileComplete($row, $row->tipe_pengukuran ?? null)) {
            return back()->with('error', 'Profil indikator belum lengkap. Lengkapi seluruh elemen profil sebelum diverifikasi.');
        }

        $validated = $request->validate([
            'profil_verified_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $note = trim((string) ($validated['profil_verified_note'] ?? ''));

        DB::table('tbl_kamus_indikator')
            ->where('id', (int) $row->id)
            ->update([
                'profil_verified_by' => $user->id,
                'profil_verified_at' => now(),
                'profil_verified_note' => $note !== '' ? $note : null,
                'updated_at' => now(),
            ]);

        if ($request->filled('periode_id') && is_numeric($request->input('periode_id'))) {
            return redirect()
                ->route('master-indikator.index', ['periode_id' => (int) $request->input('periode_id')])
                ->with('success', 'Profil indikator berhasil diverifikasi oleh Manager.');
        }

        return back()->with('success', 'Profil indikator berhasil diverifikasi oleh Manager.');
    }

    /**
     * Penghapusan langsung profil dinonaktifkan agar tidak memutus INNER JOIN.
     */
    public function destroy(string $id)
    {
        $user = Auth::user();
        if (!tbl_kamus_indikator::canUserEditProfil($user)) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus Profil Indikator.');
        }

        return redirect()->route('master-indikator.index')
            ->with('info', 'Penghapusan atau penonaktifan indikator hanya dapat dilakukan melalui menu Master Indikator.');
    }
}
