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

class MasterIndikatorController extends Controller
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

    protected function profilMasterLookups(): array
    {
        return [
            'jenisIndikator' => DB::table('tbl_jenis_indikator')->orderBy('id')->get(),
            'kategoriImprs' => DB::table('tbl_kategori_imprs')->orderBy('nama_kategori_imprs', 'ASC')->get(),
            'dimensi' => DB::table('tbl_dimensi_mutu')->orderBy('id')->get(),
            'periodePengumpulan' => DB::table('tbl_periode_pengumpulan_data')->orderBy('id')->get(),
            'periodeAnalisis' => DB::table('tbl_periode_analisis_data')->orderBy('id')->get(),
            'penyajianData' => DB::table('tbl_penyajian_data')->orderBy('id')->get(),
            'kategoriList' => tbl_kamus_indikator::KATEGORI_LIST,
        ];
    }

    protected function normalizeTargetForTipePengukuran(Request $request): void
    {
        if ((string) $request->input('tipe_pengukuran') === tbl_indikator::TIPE_ABSOLUT) {
            $rawTarget = $request->input('target_indikator');
            $targetVal = ($rawTarget === null || $rawTarget === '') ? 0 : $rawTarget;

            if (is_numeric($targetVal) && (float) $targetVal > 0) {
                $reqArah = (string) $request->input('arah_target', 'lebih_kecil');
                $arah = in_array($reqArah, ['lebih_kecil', 'lebih_besar'], true) ? $reqArah : 'lebih_kecil';
            } else {
                $arah = 'lebih_kecil';
            }

            $request->merge([
                'arah_target' => $arah,
                'target_indikator' => $targetVal,
                'target_min' => null,
                'target_max' => null,
            ]);
        }
    }

    protected function validateUnifiedRequest(Request $request): void
    {
        $this->normalizeTargetForTipePengukuran($request);

        $isAbsolut = (string) $request->input('tipe_pengukuran') === tbl_indikator::TIPE_ABSOLUT;

        $request->validate([
            // Bagian A — Identitas, Kategori, & Target (Wajib)
            'nama_indikator' => ['required', 'string', 'max:255'],
            'unit_id' => ['required', 'integer', 'exists:tbl_unit,id'],
            'tipe_pengukuran' => ['required', Rule::in([tbl_indikator::TIPE_PERSENTASE, tbl_indikator::TIPE_ABSOLUT])],
            'arah_target' => ['required', Rule::in($isAbsolut ? ['lebih_kecil', 'lebih_besar'] : ['lebih_besar', 'lebih_kecil', 'range'])],
            'target_indikator' => $isAbsolut ? ['nullable', 'numeric', 'min:0'] : ['nullable', 'numeric'],
            'target_min' => ['nullable', 'numeric'],
            'target_max' => ['nullable', 'numeric'],
            'status_indikator' => ['required', Rule::in(['aktif', 'non-aktif'])],
            'keterangan' => ['nullable', 'string'],

            'kategori_indikator' => ['required', 'array', 'min:1'],
            'kategori_indikator.*' => ['string', Rule::in(tbl_kamus_indikator::KATEGORI_LIST)],
            'kategori_id' => ['nullable', 'integer', 'exists:tbl_kategori_imprs,id'],
            'nama_spk_mou' => ['nullable', 'string', 'max:255'],

            // Bagian B — Profil Indikator (Semua field opsional saat simpan awal)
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
        ], [
            'kategori_indikator.required' => 'Pilih minimal satu kategori indikator.',
            'kategori_indikator.min' => 'Pilih minimal satu kategori indikator.',
        ]);

        if (in_array('Prioritas RS', (array) $request->input('kategori_indikator', []), true)) {
            $request->validate([
                'kategori_id' => ['required', 'integer', 'exists:tbl_kategori_imprs,id'],
            ], [
                'kategori_id.required' => 'Kategori IMP-RS wajib dipilih apabila Prioritas RS dicentang.',
            ]);
        }
    }

    protected function extractKamusPayload(Request $request): array
    {
        $cleanStr = static function ($v): ?string {
            $s = trim((string) ($v ?? ''));
            return $s === '' ? null : $s;
        };

        $kategoris = array_values(array_unique(array_filter(
            (array) $request->input('kategori_indikator', []),
            fn ($v) => is_string($v) && trim($v) !== ''
        )));
        $isPrioritasRs = in_array('Prioritas RS', $kategoris, true);

        $dimensiIds = array_values(array_unique(array_filter(
            array_map('strval', (array) $request->input('dimensi_mutu_id', [])),
            fn ($v) => trim($v) !== ''
        )));

        $tipePengukuran = (string) $request->input('tipe_pengukuran', tbl_indikator::TIPE_PERSENTASE);
        $isAbsolut = $tipePengukuran === tbl_indikator::TIPE_ABSOLUT;
        $satuanSynced = tbl_indikator::satuanLabelFromType($tipePengukuran);

        $targetPencapaian = $cleanStr($request->input('target_pencapaian'));
        if ($targetPencapaian === null || ($isAbsolut && str_contains($targetPencapaian, '%'))) {
            $targetPencapaian = tbl_kamus_indikator::formatDefaultTargetPencapaian(
                (string) $request->input('arah_target', $isAbsolut ? 'lebih_kecil' : 'lebih_besar'),
                $request->input('target_indikator'),
                $request->input('target_min'),
                $request->input('target_max'),
                $tipePengukuran
            );
        }

        return [
            'kategori_indikator' => implode(',', $kategoris),
            'kategori_id' => $isPrioritasRs && $request->filled('kategori_id')
                ? (int) $request->input('kategori_id')
                : null,
            'dimensi_mutu_id' => !empty($dimensiIds) ? implode(',', $dimensiIds) : null,
            'jenis_indikator_id' => $request->filled('jenis_indikator_id')
                ? (int) $request->input('jenis_indikator_id')
                : null,
            'dasar_pemikiran' => $cleanStr($request->input('dasar_pemikiran')),
            'tujuan' => $cleanStr($request->input('tujuan')),
            'definisi_operasional' => $cleanStr($request->input('definisi_operasional')),
            'satuan_pengukuran' => $satuanSynced,
            'numerator' => $cleanStr($request->input('numerator')),
            'denominator' => $cleanStr($request->input('denominator')),
            'target_pencapaian' => $targetPencapaian,
            'kriteria_inklusi' => $cleanStr($request->input('kriteria_inklusi')),
            'kriteria_eksklusi' => $cleanStr($request->input('kriteria_eksklusi')),
            'formula' => $cleanStr($request->input('formula')),
            'metode_pengumpulan_data' => $cleanStr($request->input('metode_pengumpulan_data')),
            'sumber_data' => $cleanStr($request->input('sumber_data')),
            'instrumen_pengambilan_data' => $cleanStr($request->input('instrumen_pengambilan_data')),
            'populasi' => $cleanStr($request->input('populasi')),
            'sampel' => $cleanStr($request->input('sampel')),
            'periode_pengumpulan_data_id' => $request->filled('periode_pengumpulan_data_id')
                ? (int) $request->input('periode_pengumpulan_data_id')
                : null,
            'periode_analisis_data_id' => $request->filled('periode_analisis_data_id')
                ? (int) $request->input('periode_analisis_data_id')
                : null,
            'penyajian_data_id' => $request->filled('penyajian_data_id')
                ? (int) $request->input('penyajian_data_id')
                : null,
            'penanggung_jawab' => $cleanStr($request->input('penanggung_jawab')),
        ];
    }

    /**
     * Display a listing of the resource.
     */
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

        $query = DB::table('tbl_indikator')
            ->leftJoin('tbl_unit', 'tbl_unit.id', '=', 'tbl_indikator.unit_id')
            ->leftJoin('tbl_kamus_indikator', function ($join) {
                $join->on('tbl_kamus_indikator.id', '=', 'tbl_indikator.kamus_indikator_id');
            })
            ->leftJoin('users as profil_verifier', 'profil_verifier.id', '=', 'tbl_kamus_indikator.profil_verified_by')
            ->join('tbl_indikator_periode as ip_filter', function ($join) use ($periodeId) {
                $join->on('tbl_indikator.id', '=', 'ip_filter.indikator_id');
                if ($periodeId) {
                    $join->where('ip_filter.periode_id', $periodeId);
                }
            })
            ->leftJoin('tbl_indikator_periode as ip_aktif', function ($join) use ($periodeAktif) {
                $join->on('tbl_indikator.id', '=', 'ip_aktif.indikator_id');
                if ($periodeAktif) {
                    $join->where('ip_aktif.periode_id', $periodeAktif->id);
                }
            })
            ->select(
                'tbl_indikator.id',
                'tbl_indikator.unit_id',
                'tbl_indikator.root_indikator_id',
                'tbl_indikator.kamus_indikator_id',
                'tbl_indikator.nama_indikator',
                'tbl_indikator.nama_spk_mou',
                'tbl_indikator.target_indikator',
                'tbl_indikator.keterangan',
                'tbl_indikator.status_indikator',
                'tbl_unit.nama_unit',
                'tbl_kamus_indikator.id as kamus_id',
                'tbl_kamus_indikator.kategori_indikator',
                'tbl_kamus_indikator.dimensi_mutu_id',
                'tbl_kamus_indikator.jenis_indikator_id',
                'tbl_kamus_indikator.dasar_pemikiran',
                'tbl_kamus_indikator.tujuan',
                'tbl_kamus_indikator.definisi_operasional',
                'tbl_kamus_indikator.satuan_pengukuran',
                'tbl_kamus_indikator.numerator',
                'tbl_kamus_indikator.denominator',
                'tbl_kamus_indikator.target_pencapaian',
                'tbl_kamus_indikator.kriteria_inklusi',
                'tbl_kamus_indikator.kriteria_eksklusi',
                'tbl_kamus_indikator.formula',
                'tbl_kamus_indikator.metode_pengumpulan_data',
                'tbl_kamus_indikator.sumber_data',
                'tbl_kamus_indikator.instrumen_pengambilan_data',
                'tbl_kamus_indikator.populasi',
                'tbl_kamus_indikator.sampel',
                'tbl_kamus_indikator.periode_pengumpulan_data_id',
                'tbl_kamus_indikator.periode_analisis_data_id',
                'tbl_kamus_indikator.penyajian_data_id',
                'tbl_kamus_indikator.penanggung_jawab',
                'tbl_kamus_indikator.profil_verified_by',
                'tbl_kamus_indikator.profil_verified_at',
                'tbl_kamus_indikator.profil_verified_note',
                'profil_verifier.nama_lengkap as profil_verifier_name',
                'ip_filter.status as status_periode',
                'ip_aktif.id as sudah_di_periode_aktif',
                'tbl_indikator.arah_target',
                'tbl_indikator.tipe_pengukuran',
                'tbl_indikator.target_min',
                'tbl_indikator.target_max'
            );

        if ($request->filled('q')) {
            $like = '%' . trim((string) $request->input('q')) . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('tbl_indikator.nama_indikator', 'ILIKE', $like)
                    ->orWhere('tbl_indikator.nama_spk_mou', 'ILIKE', $like)
                    ->orWhere('tbl_indikator.keterangan', 'ILIKE', $like)
                    ->orWhere('tbl_kamus_indikator.kategori_indikator', 'ILIKE', $like);
            });
        }

        if ($request->filled('kategori_indikator')) {
            $katFilter = trim((string) $request->input('kategori_indikator'));
            $query->where('tbl_kamus_indikator.kategori_indikator', 'ILIKE', '%' . $katFilter . '%');
        }

        $isAdminMutu = $user->hasPermission('cap_indikator_semua_unit');
        $canManageMaster = $user->hasPermission('master_indikator');
        $userUnitIds = $user->unitIds();

        if (!$isAdminMutu) {
            $query->whereIn('tbl_indikator.unit_id', $userUnitIds);
            if ($request->filled('unit_id') && $user->hasUnit((int) $request->unit_id)) {
                $query->where('tbl_indikator.unit_id', (int) $request->unit_id);
            }
        } elseif ($request->filled('unit_id')) {
            $query->where('tbl_indikator.unit_id', (int) $request->unit_id);
        }

        $query->orderByRaw("
                CASE
                    WHEN tbl_kamus_indikator.kategori_indikator ILIKE '%Nasional%' THEN 1
                    WHEN tbl_kamus_indikator.kategori_indikator ILIKE '%Prioritas RS%' THEN 2
                    WHEN tbl_kamus_indikator.kategori_indikator ILIKE '%Prioritas Unit%' THEN 3
                    WHEN tbl_kamus_indikator.kategori_indikator ILIKE '%Mutu Kontrak Klinis%' THEN 4
                    WHEN tbl_kamus_indikator.kategori_indikator ILIKE '%Mutu Kontrak Manajemen%' THEN 5
                    WHEN tbl_kamus_indikator.kategori_indikator ILIKE '%Mutu Unit%' THEN 6
                    ELSE 7
                END
            ")
            ->orderByRaw('COALESCE(tbl_indikator.root_indikator_id, tbl_indikator.id) ASC')
            ->orderBy('tbl_indikator.id', 'ASC');

        $validatorUnitIdsMap = array_flip(tbl_kamus_indikator::unitIdsWithActiveValidator());

        $indikators = $query->get()->map(function ($row) use ($user, $isAdminMutu, $canManageMaster, $validatorUnitIdsMap) {
            $row->profil_lengkap = !empty($row->kamus_id)
                && tbl_kamus_indikator::isProfileComplete($row, $row->tipe_pengukuran ?? null);
            $row->is_inm = tbl_kamus_indikator::isInmKategori($row->kategori_indikator ?? null);
            $row->can_edit_profil = !empty($row->kamus_id)
                && tbl_kamus_indikator::canUserEditProfil($user, $row);
            $row->can_edit_master = $canManageMaster && (!$row->is_inm || $isAdminMutu);
            $row->unit_has_validator = isset($validatorUnitIdsMap[(int) ($row->unit_id ?? 0)]);
            $row->is_profil_verified = !empty($row->profil_verified_at);
            $row->can_verify_profil = $row->profil_lengkap
                && !$row->is_inm
                && !empty($row->kamus_id)
                && tbl_kamus_indikator::canUserVerifyProfil($user, $row);
            return $row;
        });

        $units = $isAdminMutu
            ? DB::table('tbl_unit')->orderBy('nama_unit', 'ASC')->get()
            : DB::table('tbl_unit')->whereIn('id', $userUnitIds)->orderBy('nama_unit', 'ASC')->get();

        return view('menu.IndikatorMutu.master-indikator.index', compact(
            'indikators',
            'units',
            'periodes',
            'periodeAktif',
            'periodeId',
            'periodeDipilih',
            'isAdminMutu',
            'canManageMaster'
        ));
    }

    /**
     * Show the form for creating a new resource (Master + Profil Terpadu).
     */
    public function create()
    {
        $user = Auth::user();
        if (!$user || !$user->hasPermission('master_indikator')) {
            abort(403, 'Anda tidak memiliki izin untuk menambah Master Indikator.');
        }

        $units = null;
        $unitUser = null;

        if ($user->hasPermission('cap_indikator_semua_unit')) {
            $units = DB::table('tbl_unit')->where('status_unit', 'aktif')->orderBy('nama_unit', 'ASC')->get();
        } elseif ($user->hasMultipleUnits()) {
            $units = DB::table('tbl_unit')->where('status_unit', 'aktif')->whereIn('id', $user->unitIds())->orderBy('nama_unit', 'ASC')->get();
        } else {
            $unitUser = DB::table('tbl_unit')->where('id', $user->unit_id)->first();
        }

        return view(
            'menu.IndikatorMutu.master-indikator.create',
            array_merge(compact('units', 'unitUser'), $this->profilMasterLookups())
        );
    }

    /**
     * Store a newly created resource in storage (atomik: tbl_indikator + tbl_kamus_indikator + tbl_indikator_periode).
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->hasPermission('master_indikator')) {
            abort(403, 'Anda tidak memiliki izin untuk menyimpan Master Indikator.');
        }

        if (!$user->hasPermission('cap_indikator_semua_unit')) {
            if (tbl_kamus_indikator::isInmKategori($request->input('kategori_indikator', []))) {
                abort(403, 'Indikator Nasional Mutu (INM) hanya dapat dikelola oleh Tim Mutu, Direktur, atau Administrator.');
            }
            if ($request->filled('unit_id') && !$user->hasUnit((int) $request->unit_id)) {
                abort(403, 'Anda tidak memiliki akses ke unit yang dipilih.');
            }
            if (!$user->hasMultipleUnits()) {
                $request->merge(['unit_id' => $user->unit_id]);
            } elseif (!$user->hasUnit((int) $request->unit_id)) {
                abort(403, 'Anda tidak memiliki akses ke unit yang dipilih.');
            }
        }

        $this->validateUnifiedRequest($request);

        $isAbsolut = (string) $request->input('tipe_pengukuran', tbl_indikator::TIPE_PERSENTASE) === tbl_indikator::TIPE_ABSOLUT;

        if (!$isAbsolut) {
            if ($request->arah_target === 'range') {
                if ($request->target_min === null || $request->target_max === null) {
                    return back()->withInput()->withErrors([
                        'range' => 'Target minimum dan maksimum wajib diisi untuk tipe range.',
                    ]);
                }
                if ((float) $request->target_min > (float) $request->target_max) {
                    return back()->withInput()->withErrors([
                        'range' => 'Target minimum tidak boleh lebih besar dari maksimum.',
                    ]);
                }
            } else {
                if ($request->target_indikator === null || $request->target_indikator === '') {
                    return back()->withInput()->withErrors([
                        'target' => 'Target indikator wajib diisi.',
                    ]);
                }
            }
        }

        $periodeAktif = $this->indikatorService->getPeriodeAktif();
        if (!$periodeAktif) {
            return back()->withInput()->withErrors([
                'periode' => 'Tidak ada periode aktif. Silakan aktifkan periode terlebih dahulu.',
            ]);
        }

        $kategoris = (array) $request->input('kategori_indikator', []);
        $namaSpkMou = tbl_kamus_indikator::isKontrakKategori($kategoris)
            ? (trim((string) $request->input('nama_spk_mou', '')) ?: null)
            : null;
        $kamusPayload = $this->extractKamusPayload($request);

        try {
            DB::transaction(function () use ($request, $periodeAktif, $namaSpkMou, $kamusPayload) {
                $now = now();
                $indikatorId = DB::table('tbl_indikator')->insertGetId([
                    'nama_indikator' => trim((string) $request->nama_indikator),
                    'nama_spk_mou' => $namaSpkMou,
                    'unit_id' => (int) $request->unit_id,
                    'tipe_pengukuran' => (string) $request->input('tipe_pengukuran', tbl_indikator::TIPE_PERSENTASE),
                    'arah_target' => $request->arah_target,
                    'target_indikator' => $request->arah_target !== 'range' ? $request->target_indikator : null,
                    'target_min' => $request->arah_target === 'range' ? $request->target_min : null,
                    'target_max' => $request->arah_target === 'range' ? $request->target_max : null,
                    'status_indikator' => $request->status_indikator,
                    'keterangan' => trim((string) $request->input('keterangan', '')) ?: null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $kamus = tbl_kamus_indikator::updateOrCreate(
                    ['indikator_id' => $indikatorId],
                    $kamusPayload
                );

                DB::table('tbl_indikator')
                    ->where('id', $indikatorId)
                    ->update(['kamus_indikator_id' => $kamus->id, 'updated_at' => $now]);

                DB::table('tbl_indikator_periode')->insert([
                    'indikator_id' => $indikatorId,
                    'periode_id' => $periodeAktif->id,
                    'status' => $request->status_indikator === 'non-aktif' ? 'non-aktif' : 'aktif',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });

            return redirect()
                ->route('master-indikator.index')
                ->with('success', 'Indikator berhasil disimpan dan langsung aktif di periode berjalan.');
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors([
                'error' => 'Gagal menyimpan indikator: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Show the form for editing the specified resource (Master + Profil Terpadu).
     */
    public function edit(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user || !$user->hasPermission('master_indikator')) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah Master Indikator.');
        }

        $indikator = DB::table('tbl_indikator')
            ->leftJoin('tbl_unit', 'tbl_unit.id', '=', 'tbl_indikator.unit_id')
            ->select('tbl_indikator.*', 'tbl_unit.nama_unit')
            ->where('tbl_indikator.id', $id)
            ->first();

        if (!$indikator) {
            return redirect()->route('master-indikator.index')->with('error', 'Indikator tidak ditemukan.');
        }

        if (!$user->hasPermission('cap_indikator_semua_unit') && !$user->hasUnit((int) $indikator->unit_id)) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah indikator unit ini.');
        }

        $kamus = null;
        if (!empty($indikator->kamus_indikator_id)) {
            $kamus = DB::table('tbl_kamus_indikator')->where('id', $indikator->kamus_indikator_id)->first();
        }
        if (!$kamus) {
            $kamus = DB::table('tbl_kamus_indikator')->where('indikator_id', $indikator->id)->orderByDesc('id')->first();
        }

        if (!$user->hasPermission('cap_indikator_semua_unit') && tbl_kamus_indikator::isInmKategori($kamus->kategori_indikator ?? null)) {
            abort(403, 'Indikator Nasional Mutu (INM) hanya dapat dikelola oleh Tim Mutu, Direktur, atau Administrator.');
        }

        $periodeAktif = $this->indikatorService->getPeriodeAktif();
        $requestedPeriodeId = $request->filled('periode_id') && is_numeric($request->periode_id)
            ? (int) $request->periode_id
            : null;
        $targetPeriode = $this->versioningService->resolveTargetPeriode(
            (int) $indikator->id,
            $requestedPeriodeId,
            $periodeAktif
        );
        $targetPeriodeId = $targetPeriode?->id;

        if ($targetPeriode) {
            $periodeStatus = DB::table('tbl_indikator_periode')
                ->where('indikator_id', $indikator->id)
                ->where('periode_id', $targetPeriode->id)
                ->value('status');
            if ($periodeStatus) {
                $indikator->status_indikator = $periodeStatus;
            }
        }

        $queryUnits = DB::table('tbl_unit')
            ->where(function ($q) use ($indikator) {
                $q->where('status_unit', 'aktif')
                    ->orWhere('id', (int) $indikator->unit_id);
            })
            ->orderBy('nama_unit', 'ASC');
        if (!$user->hasPermission('cap_indikator_semua_unit')) {
            $queryUnits->whereIn('id', $user->unitIds());
        }
        $units = $queryUnits->get();

        return view(
            'menu.IndikatorMutu.master-indikator.edit',
            array_merge(compact('indikator', 'kamus', 'units', 'targetPeriode', 'targetPeriodeId'), $this->profilMasterLookups())
        );
    }

    /**
     * Update the specified resource in storage (atomik + versioning).
     */
    public function update(Request $request, string $id)
    {
        $authUser = auth()->user();
        if (!$authUser || !$authUser->hasPermission('master_indikator')) {
            abort(403, 'Anda tidak memiliki izin untuk memperbarui Master Indikator.');
        }

        $oldIndikator = DB::table('tbl_indikator')->where('id', $id)->first();
        if (!$oldIndikator) {
            return redirect()->route('master-indikator.index')->with('error', 'Indikator tidak ditemukan.');
        }

        $existingKamusCheck = !empty($oldIndikator->kamus_indikator_id)
            ? DB::table('tbl_kamus_indikator')->where('id', $oldIndikator->kamus_indikator_id)->first()
            : DB::table('tbl_kamus_indikator')->where('indikator_id', $oldIndikator->id)->orderByDesc('id')->first();

        if (!$authUser->hasPermission('cap_indikator_semua_unit')) {
            if (
                tbl_kamus_indikator::isInmKategori($existingKamusCheck->kategori_indikator ?? null)
                || tbl_kamus_indikator::isInmKategori($request->input('kategori_indikator', []))
            ) {
                abort(403, 'Indikator Nasional Mutu (INM) hanya dapat dikelola oleh Tim Mutu, Direktur, atau Administrator.');
            }
            if (!$authUser->hasUnit((int) $oldIndikator->unit_id)) {
                abort(403, 'Anda tidak memiliki akses untuk mengubah indikator unit ini.');
            }
            if ($request->filled('unit_id') && !$authUser->hasUnit((int) $request->unit_id)) {
                abort(403, 'Anda tidak memiliki akses ke unit yang dipilih.');
            }
            if (!$authUser->hasMultipleUnits()) {
                $request->merge(['unit_id' => $oldIndikator->unit_id]);
            } elseif (!$authUser->hasUnit((int) $request->unit_id)) {
                abort(403, 'Anda tidak memiliki akses ke unit yang dipilih.');
            }
        }

        $this->validateUnifiedRequest($request);

        $isAbsolut = (string) $request->input('tipe_pengukuran', tbl_indikator::TIPE_PERSENTASE) === tbl_indikator::TIPE_ABSOLUT;

        if (!$isAbsolut) {
            if ($request->arah_target === 'range') {
                if ($request->target_min === null || $request->target_max === null) {
                    return back()->withInput()->withErrors([
                        'range' => 'Target minimum dan maksimum wajib diisi untuk tipe range.',
                    ]);
                }
                if ((float) $request->target_min > (float) $request->target_max) {
                    return back()->withInput()->withErrors([
                        'range' => 'Target minimum tidak boleh lebih besar dari maksimum.',
                    ]);
                }
            } else {
                if ($request->target_indikator === null || $request->target_indikator === '') {
                    return back()->withInput()->withErrors([
                        'target' => 'Target indikator wajib diisi.',
                    ]);
                }
            }
        }

        $kategoris = (array) $request->input('kategori_indikator', []);
        $namaSpkMou = tbl_kamus_indikator::isKontrakKategori($kategoris)
            ? (trim((string) $request->input('nama_spk_mou', '')) ?: null)
            : null;

        $newData = [
            'nama_indikator' => trim((string) $request->nama_indikator),
            'nama_spk_mou' => $namaSpkMou,
            'unit_id' => (int) $request->unit_id,
            'tipe_pengukuran' => (string) $request->input('tipe_pengukuran', tbl_indikator::TIPE_PERSENTASE),
            'arah_target' => $request->arah_target,
            'target_indikator' => $request->arah_target !== 'range' ? $request->target_indikator : null,
            'target_min' => $request->arah_target === 'range' ? $request->target_min : null,
            'target_max' => $request->arah_target === 'range' ? $request->target_max : null,
            'status_indikator' => $request->status_indikator,
            'keterangan' => trim((string) $request->input('keterangan', '')) ?: null,
        ];

        $kamusPayload = $this->extractKamusPayload($request);
        $oldKamus = !empty($oldIndikator->kamus_indikator_id)
            ? DB::table('tbl_kamus_indikator')->where('id', $oldIndikator->kamus_indikator_id)->first()
            : DB::table('tbl_kamus_indikator')->where('indikator_id', $oldIndikator->id)->orderByDesc('id')->first();

        $periodeAktif = $this->indikatorService->getPeriodeAktif();
        $requestedPeriodeId = $request->filled('target_periode_id') && is_numeric($request->target_periode_id)
            ? (int) $request->target_periode_id
            : ($request->filled('periode_id') && is_numeric($request->periode_id) ? (int) $request->periode_id : null);
        $targetPeriode = $this->versioningService->resolveTargetPeriode(
            (int) $id,
            $requestedPeriodeId,
            $periodeAktif
        );
        $isTargetActivePeriod = $targetPeriode && strtolower((string) ($targetPeriode->status ?? '')) === 'aktif';

        $masterChanged = $this->versioningService->masterFieldsChanged($oldIndikator, $newData);
        $kamusChanged = $oldKamus
            ? $this->versioningService->kamusFieldsChanged($oldKamus, $kamusPayload)
            : true;

        if (
            $targetPeriode
            && $this->versioningService->hasHistoryInOtherPeriod((int) $id, $targetPeriode)
            && ($masterChanged || $kamusChanged)
        ) {
            $this->versioningService->cloneForNewPeriod(
                $oldIndikator,
                $targetPeriode,
                $newData,
                $kamusPayload
            );

            return redirect()->route('master-indikator.index', ['periode_id' => $targetPeriode->id])
                ->with(
                    'success',
                    'Perubahan indikator berhasil disimpan untuk periode ' . $targetPeriode->tahun
                    . ' (data target & profil periode lainnya tetap tersimpan).'
                );
        }

        DB::transaction(function () use ($id, $oldIndikator, $newData, $kamusPayload, $targetPeriode, $isTargetActivePeriod, $request) {
            $now = now();

            $kamus = tbl_kamus_indikator::updateOrCreate(
                ['indikator_id' => (int) $id],
                $kamusPayload
            );

            $updateMaster = $newData;
            if (!$isTargetActivePeriod) {
                // Jangan ubah status_indikator global saat mengedit periode mendatang (non-aktif)
                $updateMaster['status_indikator'] = $oldIndikator->status_indikator;
            }

            DB::table('tbl_indikator')->where('id', $id)->update(array_merge($updateMaster, [
                'kamus_indikator_id' => $kamus->id,
                'updated_at' => $now,
            ]));

            if ($targetPeriode) {
                DB::table('tbl_indikator_periode')
                    ->where('indikator_id', $id)
                    ->where('periode_id', $targetPeriode->id)
                    ->update([
                        'status' => $request->status_indikator,
                        'updated_at' => $now,
                    ]);
            }
        });

        return redirect()->route('master-indikator.index', $targetPeriode ? ['periode_id' => $targetPeriode->id] : [])
            ->with('success', 'Master & Profil Indikator berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage (Anti-IDOR + proteksi histori laporan).
     */
    public function destroy(string $id)
    {
        $user = Auth::user();
        if (!$user || !$user->hasPermission('master_indikator')) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus Master Indikator.');
        }

        $indikator = DB::table('tbl_indikator')->where('id', $id)->first();
        if (!$indikator) {
            return back()->with('error', 'Indikator tidak ditemukan.');
        }

        if (!$user->hasPermission('cap_indikator_semua_unit') && !$user->hasUnit((int) $indikator->unit_id)) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus indikator unit ini.');
        }

        $kamusCheck = !empty($indikator->kamus_indikator_id)
            ? DB::table('tbl_kamus_indikator')->where('id', $indikator->kamus_indikator_id)->first()
            : DB::table('tbl_kamus_indikator')->where('indikator_id', $indikator->id)->orderByDesc('id')->first();
        if (!$user->hasPermission('cap_indikator_semua_unit') && tbl_kamus_indikator::isInmKategori($kamusCheck->kategori_indikator ?? null)) {
            abort(403, 'Indikator Nasional Mutu (INM) hanya dapat dikelola oleh Tim Mutu, Direktur, atau Administrator.');
        }

        $adaData = DB::table('tbl_laporan_dan_analis')
            ->where('indikator_id', $id)
            ->exists();

        if ($adaData) {
            DB::transaction(function () use ($id) {
                $now = now();
                DB::table('tbl_indikator')
                    ->where('id', $id)
                    ->update([
                        'status_indikator' => 'non-aktif',
                        'updated_at' => $now,
                    ]);

                $periodeAktif = $this->indikatorService->getPeriodeAktif();
                if ($periodeAktif) {
                    DB::table('tbl_indikator_periode')
                        ->where('indikator_id', $id)
                        ->where('periode_id', $periodeAktif->id)
                        ->update(['status' => 'non-aktif', 'updated_at' => $now]);
                }
            });

            return back()->with('success', 'Indikator sudah memiliki histori. Status diubah menjadi non-aktif.');
        }

        DB::transaction(function () use ($id) {
            DB::table('tbl_indikator_periode')->where('indikator_id', $id)->delete();
            DB::table('tbl_kamus_indikator')->where('indikator_id', $id)->delete();
            DB::table('tbl_indikator')->where('id', $id)->delete();
        });

        return back()->with('success', 'Indikator berhasil dihapus.');
    }
}
