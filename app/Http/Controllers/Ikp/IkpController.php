<?php

namespace App\Http\Controllers\Ikp;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ikp\StoreIkpRequest;
use App\Models\Ikp\Ikp;
use App\Models\Ikp\IkpAttachment;
use App\Models\Ikp\IkpAutosave;
use App\Models\Ikp\IkpNotification;
use App\Models\Ikp\IkpChecklistTindakan;
use App\Models\Ikp\IkpDampak;
use App\Models\Ikp\IkpFaktorKontributor;
use App\Models\Ikp\IkpGradeRisiko;
use App\Models\Ikp\IkpOpsi;
use App\Models\Ikp\IkpOrangTerlibat;
use App\Models\Ikp\IkpProbabilitas;
use App\Models\Ikp\IkpProses;
use App\Models\Ikp\IkpRefIcd10;
use App\Models\Ikp\IkpRootCause;
use App\Models\Ikp\IkpSpesialisasi;
use App\Models\Ikp\IkpTipeInsiden;
use App\Models\tbl_unit;
use App\Services\Ikp\IkpAksesService;
use App\Services\Ikp\IkpAnalitikService;
use App\Services\Ikp\IkpNotificationService;
use App\Services\Ikp\RisikoIkpService;
use App\Services\MasterCacheService;
use App\Services\PeriodeLockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IkpController extends Controller
{
    public function __construct(private readonly RisikoIkpService $risikoService)
    {
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $isTimMutu = IkpAksesService::isTimMutu($user);

        $activeYear = PeriodeLockService::getActiveYear();
        $q = trim((string) $request->input('q', ''));
        if ($request->has('tahun')) {
            $rawTahun = trim((string) $request->input('tahun', ''));
            $tahun = ($rawTahun === '' || strtolower($rawTahun) === 'all') ? null : (int) $rawTahun;
        } else {
            $tahun = $activeYear;
        }
        $selectedMonths = IkpAnalitikService::parseMonths($request->input('bulan'));
        $jenisInsiden = $request->input('jenis_insiden');
        $gradeRisiko = $request->input('grade_risiko');
        $unitTerkait = $request->input('unit_terkait');
        $unitPelapor = null;
        if ($request->filled('unit_id')) {
            $reqUnitId = (int) $request->input('unit_id');
            if ($isTimMutu || $user->hasUnit($reqUnitId)) {
                $unitPelapor = $reqUnitId;
            }
        }
        $statusLaporan = $request->input('status_laporan');
        $responTime = $request->input('respon_time');
        $rawSkp = $request->filled('skp') ? trim((string) $request->input('skp')) : null;
        $skpFilter = null;
        if ($rawSkp === 'NON_SKP') {
            $skpFilter = 'NON_SKP';
        } elseif ($rawSkp !== null && ctype_digit($rawSkp) && (int) $rawSkp >= 1 && (int) $rawSkp <= 6) {
            $skpFilter = (int) $rawSkp;
        }

        $indexRelations = [
            'jenisInsiden:kode,nama',
            'gradeRisiko:grade,label,singkatan,skor_min,skor_max,tindak_lanjut,warna_hex,is_aktif',
            'unitTerkait:tbl_ikp_opsi.kode,tbl_ikp_opsi.nama',
        ];
        if ($isTimMutu) {
            $indexRelations[] = 'unit:id,nama_unit';
        }

        $query = Ikp::query()
            ->select([
                'id',
                'unit_id',
                'status_laporan',
                'tgl_waktu_insiden',
                'waktu_submit',
                'response_time_hours',
                'response_time_category',
                'insiden',
                'tempat_insiden_detail',
                'jenis_insiden_kode',
                'tipe_insiden_kode',
                'masalah',
                'skor_risiko',
                'grade_risiko',
                'grade_label_snapshot',
                'grade_warna_snapshot',
                'created_by',
                'created_at',
            ])
            ->with($indexRelations)
            ->when(!$isTimMutu, fn ($qb) => $qb->whereIn('unit_id', $user->unitIds()))
            ->when($unitPelapor, fn ($qb) => $qb->where('unit_id', $unitPelapor))
            ->when($tahun, fn ($qb) => $qb->whereYear('tgl_waktu_insiden', $tahun))
            ->when(!empty($selectedMonths), fn ($qb) => $qb->whereIn(DB::raw('EXTRACT(MONTH FROM tgl_waktu_insiden)::int'), $selectedMonths))
            ->when($jenisInsiden, fn ($qb) => $qb->where('jenis_insiden_kode', $jenisInsiden))
            ->when($gradeRisiko, fn ($qb) => $qb->where('grade_risiko', $gradeRisiko))
            ->when($statusLaporan, fn ($qb) => $qb->where('status_laporan', $statusLaporan))
            ->when($responTime, function ($qb) use ($responTime) {
                if ($responTime === 'tepat_waktu') {
                    $qb->whereIn('response_time_category', [Ikp::RT_LT_24H, Ikp::RT_24_48H]);
                } elseif (in_array($responTime, [Ikp::RT_LT_24H, Ikp::RT_24_48H, Ikp::RT_GT_48H], true)) {
                    $qb->where('response_time_category', $responTime);
                }
            })
            ->when($skpFilter !== null, function ($qb) use ($skpFilter) {
                $allMappedTipe = array_keys(config('ikp.skp_tipe', []));
                $allMappedSub = array_keys(config('ikp.skp_sub_tipe', []));

                if ($skpFilter === 'NON_SKP') {
                    $qb->where(function ($outer) use ($allMappedTipe, $allMappedSub) {
                        $outer->where('skp_kode', 'NON_SKP')
                            ->orWhere(function ($fallback) use ($allMappedTipe, $allMappedSub) {
                                $fallback->whereNull('skp_kode');
                                if (!empty($allMappedTipe)) {
                                    $fallback->where(function ($t) use ($allMappedTipe) {
                                        $t->whereNull('tipe_insiden_kode')
                                            ->orWhereNotIn('tipe_insiden_kode', $allMappedTipe);
                                    });
                                }
                                if (!empty($allMappedSub)) {
                                    $fallback->where(function ($s) use ($allMappedSub) {
                                        $s->whereNull('sub_tipe_insiden_kode')
                                            ->orWhereNotIn('sub_tipe_insiden_kode', $allMappedSub);
                                    });
                                }
                            });
                    });
                    return;
                }

                $tipeCodes = [];
                foreach (config('ikp.skp_tipe', []) as $kode => $skps) {
                    if (in_array($skpFilter, $skps, true)) {
                        $tipeCodes[] = $kode;
                    }
                }
                $subCodes = [];
                foreach (config('ikp.skp_sub_tipe', []) as $kode => $skps) {
                    if (in_array($skpFilter, $skps, true)) {
                        $subCodes[] = $kode;
                    }
                }

                $manualValues = ["SKP {$skpFilter}", "SKP_{$skpFilter}", (string) $skpFilter];

                $qb->where(function ($outer) use ($manualValues, $tipeCodes, $subCodes) {
                    $outer->whereIn('skp_kode', $manualValues);

                    if (!empty($tipeCodes) || !empty($subCodes)) {
                        $outer->orWhere(function ($fallback) use ($tipeCodes, $subCodes) {
                            $fallback->whereNull('skp_kode')
                                ->where(function ($sub) use ($tipeCodes, $subCodes) {
                                    if (!empty($tipeCodes)) {
                                        $sub->whereIn('tipe_insiden_kode', $tipeCodes);
                                    }
                                    if (!empty($subCodes)) {
                                        $method = !empty($tipeCodes) ? 'orWhereIn' : 'whereIn';
                                        $sub->{$method}('sub_tipe_insiden_kode', $subCodes);
                                    }
                                });
                        });
                    }
                });
            })
            ->when($unitTerkait, function ($qb) use ($unitTerkait) {
                $qb->whereHas('unitTerkait', fn ($sub) => $sub->where('tbl_ikp_opsi.kode', $unitTerkait));
            })
            ->when($q !== '', function ($qb) use ($q) {
                $like = '%' . $q . '%';
                $qb->where(function ($sub) use ($like) {
                    $sub->where('insiden', 'ILIKE', $like)
                        ->orWhere('kronologis', 'ILIKE', $like)
                        ->orWhere('tempat_insiden_detail', 'ILIKE', $like);
                });
            })
            ->orderByRaw("CASE status_laporan
                WHEN 'dilaporkan' THEN 0
                WHEN 'investigasi' THEN 1
                WHEN 'ditugaskan' THEN 2
                WHEN 'selesai' THEN 3
                ELSE 4
            END ASC")
            ->orderByRaw("CASE WHEN status_laporan = 'dilaporkan' THEN COALESCE(waktu_submit, created_at) END ASC NULLS LAST")
            ->orderByRaw("CASE WHEN status_laporan = 'dilaporkan' THEN id END ASC NULLS LAST")
            ->orderByDesc('tgl_waktu_insiden')
            ->orderByDesc('id');

        // Ringkasan cepat untuk filter aktif (tanpa eager load & ganti select agar aman di PostgreSQL GROUP BY)
        $ringkasanQuery = clone $query;
        $ringkasanGrade = (clone $ringkasanQuery)
            ->setEagerLoads([])
            ->reorder()
            ->select(['grade_risiko', DB::raw('COUNT(*) as total')])
            ->groupBy('grade_risiko')
            ->pluck('total', 'grade_risiko')
            ->all();

        $laporan = $query->paginate(15)->withQueryString();

        // Daftar tahun dari data aktual + tahun periode terdaftar
        $tahunList = DB::table('tbl_ikp')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM tgl_waktu_insiden)::int as tahun')
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->toArray();
        $tahunList = array_values(array_unique(array_merge($tahunList, PeriodeLockService::getPeriodeYears())));
        rsort($tahunList);

        $isPeriodeLocked = $tahun !== null && PeriodeLockService::isYearLocked($tahun, $user);
        $lockBanner = $tahun !== null ? PeriodeLockService::lockBannerMessage($tahun) : null;

        $allGrades = MasterCacheService::ikpGrades(false);
        $activeGrades = $allGrades->filter(fn ($g) => $g->is_aktif !== false)->values();
        $ringkasanByGrade = ['total' => array_sum($ringkasanGrade)];
        foreach ($allGrades as $g) {
            $ringkasanByGrade[$g->grade] = (int) ($ringkasanGrade[$g->grade] ?? 0);
        }

        return view('menu.Ikp.index', [
            'laporan' => $laporan,
            'isTimMutu' => $isTimMutu,
            'tahunList' => $tahunList,
            'selectedTahun' => $tahun,
            'isPeriodeLocked' => $isPeriodeLocked,
            'lockBanner' => $lockBanner,
            'selectedMonths' => $selectedMonths,
            'jenisInsidenList' => MasterCacheService::ikpOpsiByKelompok(IkpOpsi::JENIS_INSIDEN),
            'unitTerkaitList' => MasterCacheService::ikpOpsiByKelompok(IkpOpsi::UNIT_TERKAIT),
            'gradeList' => $activeGrades,
            'gradesByKey' => MasterCacheService::ikpGradesByKey(),
            'units' => $isTimMutu
                ? MasterCacheService::units()
                : ($user->hasMultipleUnits()
                    ? MasterCacheService::units()->whereIn('id', $user->unitIds())->values()
                    : collect()),
            'canSelectUnit' => $isTimMutu || $user->hasMultipleUnits(),
            'statusLabels' => config('ikp.status', []),
            'skpList' => config('ikp.skp', []),
            'jenisSingkat' => config('ikp.jenis_insiden_singkat', []),
            'ringkasanGrade' => $ringkasanByGrade,
        ]);
    }

    public function create(): View
    {
        $user = Auth::user();
        $isTimMutu = IkpAksesService::isTimMutu($user);
        $autosave = IkpAutosave::where('user_id', $user->id)->first();

        return view('menu.Ikp.create', array_merge(
            $this->formMasterData(true),
            [
                'ikp' => new Ikp([
                    'unit_id' => $user->unit_id,
                    'status_laporan' => Ikp::STATUS_DILAPORKAN,
                ]),
                'isTimMutu' => $isTimMutu,
                'bisaInvestigasi' => IkpAksesService::bisaInvestigasi($user),
                'selectedPivots' => $this->emptySelectedPivots(),
                'mode' => 'create',
                'autosavePayload' => $autosave?->payload ?? null,
                'autosaveSavedAt' => $autosave?->saved_at?->format('H:i') ?? null,
            ]
        ));
    }

    public function store(StoreIkpRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $isTimMutu = IkpAksesService::isTimMutu($user);
        $data = $this->extractPayload($request, $isTimMutu, null);

        if (!empty($data['tgl_waktu_insiden'])) {
            $insDt = \Carbon\Carbon::parse($data['tgl_waktu_insiden']);
            PeriodeLockService::abortIfLocked((int) $insDt->year, (int) $insDt->month, $user);
        }
        $data['waktu_submit'] = now();

        $ikp = DB::transaction(function () use ($data, $request, $user) {
            $ikp = Ikp::create($data);
            $this->syncPivots($ikp, $request);

            // Hapus data auto-save user setelah submit final berhasil
            IkpAutosave::where('user_id', $user->id)->delete();

            return $ikp;
        });

        IkpNotificationService::clearUnitCache($ikp->unit_id);

        return redirect()
            ->route('ikp.show', $ikp)
            ->with('success', 'Laporan Insiden Keselamatan Pasien berhasil disimpan.');
    }

    /**
     * Simpan sementara otomatis (auto-save) isian form IKP per akun user.
     */
    public function saveAutosave(Request $request): JsonResponse
    {
        $user = Auth::user();
        $payload = $request->input('payload');

        if (!is_array($payload)) {
            return response()->json(['ok' => false, 'message' => 'Payload tidak valid.'], 422);
        }

        // Buang token keamanan jika ikut terbawa
        unset($payload['_token'], $payload['_method']);

        $now = now();
        IkpAutosave::updateOrCreate(
            ['user_id' => $user->id],
            ['payload' => $payload, 'saved_at' => $now]
        );

        return response()->json([
            'ok' => true,
            'saved_at' => $now->format('H:i'),
        ]);
    }

    /**
     * Hapus data auto-save milik akun user saat ini.
     */
    public function clearAutosave(): JsonResponse
    {
        IkpAutosave::where('user_id', Auth::id())->delete();

        return response()->json(['ok' => true]);
    }

    public function show(Ikp $ikp): View
    {
        $user = Auth::user();
        if (!IkpAksesService::bisaLihat($user, $ikp)) {
            abort(403, 'Anda tidak berhak melihat laporan IKP ini.');
        }

        $ikp->load($this->detailRelations());

        $insDt = $ikp->tgl_waktu_insiden;
        $isPeriodeLocked = $insDt
            ? PeriodeLockService::isMonthClosed((int) $insDt->year, (int) $insDt->month, $user)
            : false;
        $lockBanner = $insDt
            ? PeriodeLockService::lockBannerMessage((int) $insDt->year, (int) $insDt->month)
            : null;

        return view('menu.Ikp.show', [
            'ikp' => $ikp,
            'isTimMutu' => IkpAksesService::isTimMutu($user),
            'canJustCulture' => IkpAksesService::bisaJustCulture($user, $ikp),
            'bisaUbah' => IkpAksesService::bisaUbah($user, $ikp) && !$isPeriodeLocked,
            'bisaHapus' => IkpAksesService::bisaHapus($user, $ikp) && !$isPeriodeLocked,
            'isPeriodeLocked' => $isPeriodeLocked,
            'lockBanner' => $lockBanner,
            'statusLabels' => config('ikp.status', []),
            'skpList' => config('ikp.skp', []),
            'justCultureConfig' => self::justCultureConfig(),
            'faktorTree' => $this->buildFaktorTree($ikp),
            'checklists' => $this->buildChecklistDisplay($ikp),
        ]);
    }

    public function edit(Ikp $ikp): View
    {
        $user = Auth::user();
        if (!IkpAksesService::bisaUbah($user, $ikp)) {
            abort(403, 'Anda tidak berhak mengubah laporan IKP ini.');
        }

        $isTimMutu = IkpAksesService::isTimMutu($user);
        $ikp->load([
            'unitTerkait', 'tipeHarm', 'faktorKontributor',
            'mitigasiPasien', 'mitigasiFasyankes', 'mitigasiPenyebab',
            'perbaikanPasien', 'perbaikanFasyankes',
            'risikoPasien', 'risikoPetugas', 'risikoFasyankes', 'risikoFaktor',
            'attachments.uploader.unit', 'rekomendasiPengubah', 'justCulturePengubah', 'ditugaskanOleh', 'diselesaikanOleh',
        ]);

        return view('menu.Ikp.edit', array_merge(
            $this->formMasterData(true, $ikp->unit_id ? (int) $ikp->unit_id : null),
            [
                'ikp' => $ikp,
                'isTimMutu' => $isTimMutu,
                'bisaInvestigasi' => IkpAksesService::bisaInvestigasi($user),
                'canJustCulture' => IkpAksesService::bisaJustCulture($user, $ikp),
                'selectedPivots' => $this->extractSelectedPivots($ikp),
                'mode' => 'edit',
                'skpList' => config('ikp.skp', []),
                'justCultureConfig' => self::justCultureConfig(),
            ]
        ));
    }

    public function update(StoreIkpRequest $request, Ikp $ikp): RedirectResponse
    {
        $user = Auth::user();
        if (!IkpAksesService::bisaUbah($user, $ikp)) {
            abort(403, 'Anda tidak berhak mengubah laporan IKP ini.');
        }

        if ($ikp->tgl_waktu_insiden) {
            PeriodeLockService::abortIfLocked((int) $ikp->tgl_waktu_insiden->year, (int) $ikp->tgl_waktu_insiden->month, $user);
        }

        $isTimMutu = IkpAksesService::isTimMutu($user);
        $oldUnitId = (int) $ikp->unit_id;
        $oldUnitTerkait = $ikp->unitTerkait()->pluck('tbl_ikp_opsi.kode')->sort()->values()->all();
        $data = $this->extractPayload($request, $isTimMutu, $ikp);
        if (!empty($data['tgl_waktu_insiden'])) {
            $newInsDt = \Carbon\Carbon::parse($data['tgl_waktu_insiden']);
            PeriodeLockService::abortIfLocked((int) $newInsDt->year, (int) $newInsDt->month, $user);
        }

        DB::transaction(function () use ($ikp, $data, $request, $isTimMutu, $user, $oldUnitId, $oldUnitTerkait) {
            $ikp->fill($data);
            if ($ikp->status_laporan === Ikp::STATUS_SELESAI && !$ikp->selesai_at) {
                $ikp->selesai_by = $user->id;
                $ikp->selesai_at = now();
            }
            $ikp->save();
            $this->syncPivots($ikp, $request);
            $this->syncAttachments($ikp, $request, $isTimMutu);

            $newUnitId = (int) $ikp->unit_id;
            $newUnitTerkait = collect($request->input('unit_terkait', []))->filter()->unique()->sort()->values()->all();
            $unitChanged = $oldUnitId !== $newUnitId;
            $unitTerkaitChanged = $oldUnitTerkait !== $newUnitTerkait;

            if ($unitChanged && $newUnitId > 0) {
                IkpNotification::where('ikp_id', $ikp->id)
                    ->where('is_resolved', false)
                    ->update(['unit_id' => $newUnitId]);
            }

            if ($ikp->status_laporan === Ikp::STATUS_SELESAI) {
                $this->resolveNotifications($ikp, $user->id, IkpNotification::REASON_IKP_SELESAI);
            }

            if ($unitChanged || $unitTerkaitChanged) {
                DB::afterCommit(fn () => IkpNotificationService::clearUnitsCache([$oldUnitId, $newUnitId]));
            } else {
                DB::afterCommit(fn () => IkpNotificationService::clearUnitCache($newUnitId));
            }
        });

        return redirect()
            ->route('ikp.show', $ikp)
            ->with('success', 'Laporan Insiden Keselamatan Pasien berhasil diperbarui.');
    }

    /**
     * Simpan Rekomendasi, Tindak Lanjut & Jenis SKP oleh Tim Mutu (Tab 4).
     */
    public function saveRekomendasi(Request $request, Ikp $ikp): RedirectResponse
    {
        $user = Auth::user();
        if (!IkpAksesService::isTimMutu($user)) {
            abort(403, 'Hanya Tim Mutu yang berhak mengisi Rekomendasi, Tindak Lanjut, dan Jenis SKP.');
        }

        if ($ikp->isLaporAwalBelumInvestigasi()) {
            return redirect()
                ->to(route('ikp.show', $ikp) . '#bagian-c')
                ->with('error', 'Lengkapi Hasil Investigasi & Analisa (Bagian C) terlebih dahulu sebelum mengisi tindak lanjut atau Just Culture.');
        }

        $validated = $request->validate([
            'skp_kode' => ['nullable', 'string', Rule::in(['SKP 1', 'SKP 2', 'SKP 3', 'SKP 4', 'SKP 5', 'SKP 6', 'NON_SKP'])],
            'rekomendasi_mutu' => ['nullable', 'string'],
            'tindak_lanjut_mutu' => ['nullable', 'string'],
        ]);

        $ikp->skp_kode = ($validated['skp_kode'] ?? '') !== '' ? $validated['skp_kode'] : null;
        $ikp->rekomendasi_mutu = ($validated['rekomendasi_mutu'] ?? '') !== '' ? $validated['rekomendasi_mutu'] : null;
        $ikp->tindak_lanjut_mutu = ($validated['tindak_lanjut_mutu'] ?? '') !== '' ? $validated['tindak_lanjut_mutu'] : null;
        $ikp->rekomendasi_updated_by = $user->id;
        $ikp->rekomendasi_updated_at = now();
        // Otomatis naik ke tahap Investigasi saat Tim Mutu mulai mengisi Tab 4
        if (in_array($ikp->status_laporan, [Ikp::STATUS_DRAFT, Ikp::STATUS_DILAPORKAN], true)) {
            $ikp->status_laporan = Ikp::STATUS_INVESTIGASI;
        }
        $ikp->updated_by = $user->id;
        $ikp->save();

        IkpNotificationService::clearUnitCache($ikp->unit_id);

        return redirect()
            ->to(route('ikp.show', $ikp) . '#bagian-d')
            ->with('success', 'Rekomendasi, Tindak Lanjut, dan Jenis SKP berhasil disimpan.');
    }

    /**
     * Simpan Evaluasi Just Culture RS Azra (Bagian I–VI) oleh Tim Mutu atau Manager unit binaan (Tab 5).
     */
    public function saveJustCulture(Request $request, Ikp $ikp): RedirectResponse
    {
        $user = Auth::user();
        if (!IkpAksesService::bisaJustCulture($user, $ikp)) {
            abort(403, 'Anda tidak memiliki akses ke formulir Just Culture untuk laporan IKP ini.');
        }

        if ($ikp->isLaporAwalBelumInvestigasi()) {
            return redirect()
                ->to(route('ikp.show', $ikp) . '#bagian-c')
                ->with('error', 'Lengkapi Hasil Investigasi & Analisa (Bagian C) terlebih dahulu sebelum mengisi tindak lanjut atau Just Culture.');
        }

        $isTimMutu = IkpAksesService::isTimMutu($user);
        if (!$isTimMutu) {
            if ($ikp->status_laporan === Ikp::STATUS_SELESAI) {
                abort(403, 'Laporan IKP sudah berstatus Selesai. Formulir Just Culture terkunci untuk akun unit.');
            }
            if ($ikp->tgl_waktu_insiden) {
                PeriodeLockService::abortIfLocked((int) $ikp->tgl_waktu_insiden->year, (int) $ikp->tgl_waktu_insiden->month, $user);
            }
        }

        $validated = $request->validate([
            'just_culture_data' => ['nullable', 'array'],
            'just_culture_kategori' => ['nullable', 'string', Rule::in(['human_error', 'at_risk', 'reckless'])],
            'just_culture_kesimpulan' => ['nullable', 'string'],
        ]);

        $jcData = $this->sanitizeJustCultureData($validated['just_culture_data'] ?? []);
        $kategori = $validated['just_culture_kategori'] ?? ($jcData['kategori_perilaku'] ?? null);
        if (!in_array($kategori, ['human_error', 'at_risk', 'reckless'], true)) {
            $kategori = null;
        }
        if ($kategori !== null) {
            $jcData['kategori_perilaku'] = $kategori;
        }

        $ringkasan = trim((string) ($jcData['ringkasan_temuan'] ?? $validated['just_culture_kesimpulan'] ?? ''));

        $ikp->just_culture_data = !empty($jcData) ? $jcData : null;
        $ikp->just_culture_kategori = $kategori;
        $ikp->just_culture_kesimpulan = $ringkasan !== '' ? $ringkasan : null;
        $ikp->just_culture_updated_by = $user->id;
        $ikp->just_culture_updated_at = now();
        // Otomatis naik ke tahap Investigasi hanya saat Tim Mutu mulai mengisi Tab 5
        if ($isTimMutu && in_array($ikp->status_laporan, [Ikp::STATUS_DRAFT, Ikp::STATUS_DILAPORKAN], true)) {
            $ikp->status_laporan = Ikp::STATUS_INVESTIGASI;
        }
        $ikp->updated_by = $user->id;
        $ikp->save();

        IkpNotificationService::clearUnitCache($ikp->unit_id);

        return redirect()
            ->to(route('ikp.show', $ikp) . '#bagian-e')
            ->with('success', 'Formulir Evaluasi Just Culture berhasil disimpan.');
    }

    /**
     * Unggah Bukti Tindak Lanjut oleh Unit maupun Tim Mutu (Tab 6).
     */
    public function uploadAttachments(Request $request, Ikp $ikp): RedirectResponse
    {
        $user = Auth::user();
        if (!IkpAksesService::bisaLihat($user, $ikp)) {
            abort(403, 'Anda tidak berhak mengunggah bukti tindak lanjut pada laporan IKP ini.');
        }

        if ($ikp->isLaporAwalBelumInvestigasi()) {
            return redirect()
                ->to(route('ikp.show', $ikp) . '#bagian-c')
                ->with('error', 'Lengkapi Hasil Investigasi & Analisa (Bagian C) terlebih dahulu sebelum mengisi tindak lanjut atau Just Culture.');
        }

        $isTimMutu = IkpAksesService::isTimMutu($user);
        if (!$isTimMutu && $ikp->status_laporan === Ikp::STATUS_SELESAI) {
            abort(403, 'Laporan IKP sudah berstatus Selesai. Unggah bukti tambahan terkunci untuk akun Unit.');
        }
        if ($ikp->tgl_waktu_insiden) {
            PeriodeLockService::abortIfLocked((int) $ikp->tgl_waktu_insiden->year, (int) $ikp->tgl_waktu_insiden->month, $user);
        }

        $request->validate([
            'lampiran_bukti' => ['required', 'array', 'min:1', 'max:10'],
            'lampiran_bukti.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'lampiran_bukti.required' => 'Pilih minimal 1 file bukti (PDF/JPG/PNG) untuk diunggah.',
            'lampiran_bukti.max' => 'Maksimal 10 file bukti dalam sekali unggah.',
            'lampiran_bukti.*.mimes' => 'Format file bukti harus PDF, JPG, atau PNG.',
            'lampiran_bukti.*.max' => 'Ukuran setiap file bukti maksimal 5 MB.',
        ]);

        $this->storeUploadedAttachments($ikp, $request, $isTimMutu);

        IkpNotificationService::clearUnitCache($ikp->unit_id);

        return redirect()
            ->to(route('ikp.show', $ikp) . '#bagian-f')
            ->with('success', 'Bukti tindak lanjut berhasil diunggah. Menunggu verifikasi Selesai dari Tim Mutu.');
    }

    /**
     * Tugaskan tindak lanjut ke Unit terkait oleh Tim Mutu (Tab 6) & kirim notifikasi persisten.
     */
    public function tugaskanUnit(Request $request, Ikp $ikp): RedirectResponse
    {
        $user = Auth::user();
        if (!IkpAksesService::isTimMutu($user)) {
            abort(403, 'Hanya Tim Mutu yang berhak menugaskan tindak lanjut ke unit.');
        }

        $validated = $request->validate([
            'catatan_tugas' => ['nullable', 'string', 'max:1000'],
            'tenggat_tugas' => ['nullable', 'date'],
        ]);

        $catatan = trim((string) ($validated['catatan_tugas'] ?? ''));
        $tenggat = !empty($validated['tenggat_tugas'])
            ? $validated['tenggat_tugas']
            : now()->addDays(30)->format('Y-m-d');

        $affectedUnitIds = [$ikp->unit_id];

        DB::transaction(function () use ($ikp, $user, $catatan, $tenggat, &$affectedUnitIds) {
            $now = now();
            $ikp->status_laporan = Ikp::STATUS_DITUGASKAN;
            $ikp->catatan_tugas = $catatan !== '' ? $catatan : null;
            $ikp->tenggat_tugas = $tenggat;
            $ikp->ditugaskan_by = $user->id;
            $ikp->ditugaskan_at = $now;
            $ikp->updated_by = $user->id;
            $ikp->save();

            if ($ikp->unit_id) {
                $prevUnitIds = IkpNotification::where('ikp_id', $ikp->id)
                    ->where('is_resolved', false)
                    ->pluck('unit_id')
                    ->all();
                $affectedUnitIds = array_merge($affectedUnitIds, $prevUnitIds);

                // Tandai notifikasi lama (jika ada) tetap terupdate atau buat notifikasi aktif baru
                IkpNotification::where('ikp_id', $ikp->id)
                    ->where('is_resolved', false)
                    ->delete();

                IkpNotification::create([
                    'ikp_id' => $ikp->id,
                    'unit_id' => $ikp->unit_id,
                    'assigned_by' => $user->id,
                    'nomor_ikp' => $ikp->nomorLaporan(),
                    'catatan' => $catatan !== '' ? $catatan : 'Mohon unggah bukti tindak lanjut perbaikan pada Tab 6.',
                    'tenggat_tanggal' => $tenggat,
                    'assigned_at' => $now,
                    'is_resolved' => false,
                ]);
            }
        });

        IkpNotificationService::clearUnitsCache($affectedUnitIds);

        return redirect()
            ->to(route('ikp.show', $ikp) . '#bagian-f')
            ->with('success', 'Laporan IKP telah ditugaskan ke unit terkait dan notifikasi persisten telah dikirim.');
    }

    /**
     * Tandai laporan IKP Selesai oleh Tim Mutu (Tab 6) & selesaikan seluruh notifikasi aktif.
     */
    public function tandaiSelesai(Ikp $ikp): RedirectResponse
    {
        $user = Auth::user();
        if (!IkpAksesService::isTimMutu($user)) {
            abort(403, 'Hanya Tim Mutu yang berhak menandai laporan IKP selesai.');
        }

        DB::transaction(function () use ($ikp, $user) {
            $ikp->status_laporan = Ikp::STATUS_SELESAI;
            $ikp->selesai_by = $user->id;
            $ikp->selesai_at = now();
            $ikp->updated_by = $user->id;
            $ikp->save();

            $this->resolveNotifications($ikp, $user->id, IkpNotification::REASON_IKP_SELESAI);
        });

        IkpNotificationService::clearUnitCache($ikp->unit_id);

        return redirect()
            ->to(route('ikp.show', $ikp) . '#bagian-f')
            ->with('success', 'Laporan IKP telah ditandai Selesai.');
    }

    /**
     * Ganti file lampiran bukti tindak lanjut (jika terjadi salah upload).
     */
    public function replaceAttachment(Request $request, IkpAttachment $attachment): RedirectResponse
    {
        $user = Auth::user();
        $ikp = $attachment->ikp;

        if (!$ikp || !$this->canDeleteAttachment($user, $ikp, $attachment)) {
            abort(403, 'Anda tidak berhak mengganti lampiran bukti ini.');
        }
        if ($ikp->tgl_waktu_insiden) {
            PeriodeLockService::abortIfLocked((int) $ikp->tgl_waktu_insiden->year, (int) $ikp->tgl_waktu_insiden->month, $user);
        }

        $request->validate([
            'file_pengganti' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'file_pengganti.required' => 'Pilih file pengganti terlebih dahulu.',
            'file_pengganti.mimes' => 'Format file pengganti harus PDF, JPG, atau PNG.',
            'file_pengganti.max' => 'Ukuran file pengganti maksimal 5 MB.',
        ]);

        $file = $request->file('file_pengganti');
        $oldPath = $attachment->file_path;
        $newPath = $file->store('ikp_attachments', 'local');

        $attachment->update([
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $newPath,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'uploaded_by' => $user->id,
        ]);

        if ($oldPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()
            ->to(route('ikp.show', $ikp) . '#bagian-f')
            ->with('success', 'Lampiran bukti tindak lanjut berhasil diganti.');
    }

    /**
     * Preview / Unduh lampiran bukti tindak lanjut IKP (terautentikasi & terotorisasi).
     */
    public function viewAttachment(IkpAttachment $attachment): BinaryFileResponse|StreamedResponse
    {
        $user = Auth::user();
        $ikp = $attachment->ikp;

        if (!$ikp || !IkpAksesService::bisaLihat($user, $ikp)) {
            abort(403, 'Anda tidak berhak mengakses lampiran bukti ini.');
        }

        if (!Storage::disk('local')->exists($attachment->file_path)) {
            abort(404, 'File bukti tidak ditemukan di server.');
        }

        $safeName = str_replace(['"', "\r", "\n"], '', $attachment->file_name);

        if (request()->query('download') == '1') {
            return Storage::disk('local')->download($attachment->file_path, $safeName);
        }

        $mime = $attachment->mime_type ?: 'application/octet-stream';

        return response()->file(
            Storage::disk('local')->path($attachment->file_path),
            [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="' . $safeName . '"',
            ]
        );
    }

    /**
     * Hapus lampiran bukti tindak lanjut IKP.
     */
    public function destroyAttachment(IkpAttachment $attachment): RedirectResponse
    {
        $user = Auth::user();
        $ikp = $attachment->ikp;

        if (!$ikp || !$this->canDeleteAttachment($user, $ikp, $attachment)) {
            abort(403, 'Anda tidak berhak menghapus lampiran bukti ini.');
        }
        if ($ikp->tgl_waktu_insiden) {
            PeriodeLockService::abortIfLocked((int) $ikp->tgl_waktu_insiden->year, (int) $ikp->tgl_waktu_insiden->month, $user);
        }

        if ($attachment->file_path && Storage::disk('local')->exists($attachment->file_path)) {
            Storage::disk('local')->delete($attachment->file_path);
        }
        $attachment->delete();

        IkpNotificationService::clearTimMutuCache();

        return redirect()
            ->to(route('ikp.show', $ikp) . '#bagian-f')
            ->with('success', 'Lampiran bukti tindak lanjut berhasil dihapus.');
    }

    public function destroy(Ikp $ikp): RedirectResponse
    {
        $user = Auth::user();
        if (!IkpAksesService::bisaHapus($user, $ikp)) {
            abort(403, 'Anda tidak berhak menghapus laporan IKP ini.');
        }
        if ($ikp->tgl_waktu_insiden) {
            PeriodeLockService::abortIfLocked((int) $ikp->tgl_waktu_insiden->year, (int) $ikp->tgl_waktu_insiden->month, $user);
        }

        $affectedUnitIds = array_merge(
            [$ikp->unit_id],
            IkpNotification::where('ikp_id', $ikp->id)->pluck('unit_id')->all()
        );

        // Hapus seluruh file fisik lampiran bukti di Storage::disk('local') sebelum menghapus record IKP
        foreach ($ikp->attachments as $att) {
            if ($att->file_path && Storage::disk('local')->exists($att->file_path)) {
                Storage::disk('local')->delete($att->file_path);
            }
        }

        $ikp->delete();

        IkpNotificationService::clearUnitsCache($affectedUnitIds);

        return redirect()
            ->route('ikp.index')
            ->with('success', 'Laporan Insiden Keselamatan Pasien berhasil dihapus.');
    }

    private function extractPayload(StoreIkpRequest $request, bool $isTimMutu, ?Ikp $existing): array
    {
        $user = Auth::user();
        $validated = $request->validated();

        // Hitung skor, grade, dan snapshot pita di backend.
        // Bila laporan lama diedit tanpa mengubah Dampak/Probabilitas, pertahankan snapshot historisnya.
        $sameRiskInputs = $existing !== null
            && $existing->dampak_kode === $validated['dampak_kode']
            && $existing->probabilitas_kode === $validated['probabilitas_kode']
            && $existing->skor_risiko !== null
            && $existing->grade_risiko !== null;

        $baseFields = [
            'status_laporan',
            'nama_pasien', 'no_rm', 'ruang',
            'umur_hari', 'umur_bulan', 'umur_tahun',
            'penanggung_biaya_kode', 'jenis_kelamin_kode', 'tgl_pelayanan',
            'tgl_waktu_insiden', 'insiden', 'kronologis',
            'jenis_insiden_kode', 'spesialisasi_kode',
            'dampak_kode', 'probabilitas_kode',
            'pelapor_pertama_kode', 'kategori_pasien_kode',
            'tempat_insiden_kode', 'tempat_insiden_detail',
            'tindak_lanjut_segera', 'tindak_lanjut_oleh_kode',
            'insiden_sama_pelayanan_lain_kode',
        ];

        $payload = collect($validated)->only($baseFields)->all();

        foreach (['nama_pasien', 'no_rm', 'ruang'] as $optPatientField) {
            if (array_key_exists($optPatientField, $payload)) {
                $trimmed = trim((string) ($payload[$optPatientField] ?? ''));
                $payload[$optPatientField] = $trimmed !== '' ? $trimmed : null;
            }
        }

        $tlKode = (string) ($validated['tindak_lanjut_oleh_kode'] ?? '');
        $tlDetail = trim((string) ($validated['tindak_lanjut_oleh_detail'] ?? ''));
        $payload['tindak_lanjut_oleh_detail'] = in_array($tlKode, Ikp::TINDAK_LANJUT_DETAIL_CODES, true) && $tlDetail !== ''
            ? $tlDetail
            : null;

        $manualGradeKey = trim((string) ($validated['grade_risiko'] ?? ''));
        $manualGradeObj = $manualGradeKey !== '' ? MasterCacheService::ikpGradesByKey()->get($manualGradeKey) : null;

        if ($sameRiskInputs && (!$manualGradeObj || $manualGradeObj->grade === $existing->grade_risiko)) {
            $payload['skor_risiko'] = $existing->skor_risiko;
            $payload['grade_risiko'] = $existing->grade_risiko;
            $payload['grade_label_snapshot'] = $existing->grade_label_snapshot ?: $existing->resolvedGradeLabel('');
            $payload['grade_warna_snapshot'] = $existing->grade_warna_snapshot ?: $existing->resolvedGradeHex('#64748b');
        } else {
            $risiko = $this->risikoService->hitungDariKode(
                $validated['dampak_kode'],
                $validated['probabilitas_kode']
            );
            $payload['skor_risiko'] = $risiko['skor_risiko'] ?? null;
            if ($manualGradeObj) {
                $payload['grade_risiko'] = $manualGradeObj->grade;
                $payload['grade_label_snapshot'] = $manualGradeObj->label;
                $payload['grade_warna_snapshot'] = $manualGradeObj->hexColor('#64748b');
            } else {
                $payload['grade_risiko'] = $risiko['grade_risiko'] ?? null;
                $payload['grade_label_snapshot'] = $risiko['label'] ?? null;
                $payload['grade_warna_snapshot'] = $risiko['warna_hex'] ?? null;
            }
        }

        if ($isTimMutu) {
            $payload['unit_id'] = $validated['unit_id'] ?? ($existing?->unit_id ?? $user->unit_id);
        } elseif ($user->hasMultipleUnits() && !empty($validated['unit_id'])) {
            $chosenUnit = (int) $validated['unit_id'];
            if (!$user->hasUnit($chosenUnit)) {
                abort(403, 'Anda tidak memiliki akses untuk melaporkan atas nama unit tersebut.');
            }
            $payload['unit_id'] = $chosenUnit;
        } else {
            $payload['unit_id'] = $existing ? $existing->unit_id : $user->unit_id;
        }

        // Bagian C — hanya ditulis oleh user yang memiliki izin investigasi (Koordinator / Supervisor / Manager / Tim Mutu / Direktur)
        if (IkpAksesService::bisaInvestigasi($user)) {
            $bagianCFields = [
                'tipe_insiden_kode', 'sub_tipe_insiden_kode',
                'cedera_icd10_kode', 'cedera_icd10_deskripsi',
                'kausa_cedera_icd10_kode', 'kausa_cedera_icd10_deskripsi',
                'diagnosa_patofisiologi_kode', 'diagnosa_patofisiologi_deskripsi',
                'derajat_harm_kode', 'masalah', 'penyebab_langsung', 'akar_masalah',
                'root_cause_kategori_kode', 'root_cause_sub_kode',
                'orang_terlibat_kode', 'orang_terlibat_jenis_kode',
                'proses_level1_kode', 'proses_level2_kode', 'proses_level3_kode',
                'cara_deteksi_kode', 'dampak_fasyankes_kode',
                'rekomendasi', 'tindakan_akan_dilakukan', 'pembelajaran', 'safety_alert',
            ];

            foreach ($bagianCFields as $field) {
                $val = $validated[$field] ?? null;
                $payload[$field] = ($val === '') ? null : $val;
            }
        }

        // Tab 4 — khusus Tim Mutu saat edit
        if ($isTimMutu && $existing) {
            if ($request->has('skp_kode') || $request->has('rekomendasi_mutu') || $request->has('tindak_lanjut_mutu')) {
                $newSkp = ($validated['skp_kode'] ?? '') !== '' ? $validated['skp_kode'] : null;
                $newRek = ($validated['rekomendasi_mutu'] ?? '') !== '' ? $validated['rekomendasi_mutu'] : null;
                $newTl = ($validated['tindak_lanjut_mutu'] ?? '') !== '' ? $validated['tindak_lanjut_mutu'] : null;

                $payload['skp_kode'] = $newSkp;
                $payload['rekomendasi_mutu'] = $newRek;
                $payload['tindak_lanjut_mutu'] = $newTl;

                if (
                    $newSkp !== $existing->skp_kode
                    || $newRek !== $existing->rekomendasi_mutu
                    || $newTl !== $existing->tindak_lanjut_mutu
                ) {
                    $payload['rekomendasi_updated_by'] = $user->id;
                    $payload['rekomendasi_updated_at'] = now();
                }
            }
        }

        // Tab 5 — Just Culture (Tim Mutu & pemilik cap_ikp_just_culture untuk unit binaan)
        if ($existing && IkpAksesService::bisaJustCulture($user, $existing)) {
            if ($request->has('just_culture_data') || $request->has('just_culture_kategori') || $request->has('just_culture_kesimpulan')) {
                $jcData = $this->sanitizeJustCultureData($validated['just_culture_data'] ?? []);
                $kategori = $validated['just_culture_kategori'] ?? ($jcData['kategori_perilaku'] ?? null);
                if (!in_array($kategori, ['human_error', 'at_risk', 'reckless'], true)) {
                    $kategori = null;
                }
                if ($kategori !== null) {
                    $jcData['kategori_perilaku'] = $kategori;
                }
                $ringkasan = trim((string) ($jcData['ringkasan_temuan'] ?? $validated['just_culture_kesimpulan'] ?? ''));

                $newJcData = !empty($jcData) ? $jcData : null;
                $newJcKesimpulan = $ringkasan !== '' ? $ringkasan : null;

                $payload['just_culture_data'] = $newJcData;
                $payload['just_culture_kategori'] = $kategori;
                $payload['just_culture_kesimpulan'] = $newJcKesimpulan;

                if (
                    $newJcData !== $existing->just_culture_data
                    || $kategori !== $existing->just_culture_kategori
                    || $newJcKesimpulan !== $existing->just_culture_kesimpulan
                ) {
                    $payload['just_culture_updated_by'] = $user->id;
                    $payload['just_culture_updated_at'] = now();
                }
            }
        }

        if (!$existing) {
            $payload['created_by'] = $user->id;
        }
        $payload['updated_by'] = $user->id;

        return $payload;
    }

    private function syncPivots(Ikp $ikp, StoreIkpRequest $request): void
    {
        // Unit terkait (Bagian B)
        $this->syncOpsiPivot($ikp, Ikp::FIELD_UNIT_TERKAIT, $request->input('unit_terkait', []));

        // Bagian C pivots hanya disinkronkan oleh pemilik izin investigasi agar Staff edit Bagian A/B tidak menghapus data investigasi
        if (!IkpAksesService::bisaInvestigasi(Auth::user())) {
            return;
        }

        // Tipe Harm (Bagian C)
        $this->syncOpsiPivot($ikp, Ikp::FIELD_TIPE_HARM, $request->input('tipe_harm', []));

        // Faktor Kontributor Level 1 + 2 + 3
        $faktorCodes = array_values(array_unique(array_merge(
            $request->input('faktor_kontributor', []),
            $request->input('faktor_sub', []),
            $request->input('faktor_subsub', [])
        )));
        $ikp->faktorKontributor()->sync($faktorCodes);

        // 9 Checklist Tindakan (C8, C13, C14)
        foreach (array_keys(Ikp::CHECKLIST_FIELDS) as $field) {
            $this->syncChecklistPivot($ikp, $field, $request->input($field, []));
        }
    }

    private function syncOpsiPivot(Ikp $ikp, string $field, array $codes): void
    {
        $now = now();
        $uniqueCodes = array_values(array_unique(array_filter($codes)));

        DB::table('tbl_ikp_opsi_pilihan')
            ->where('ikp_id', $ikp->id)
            ->where('field', $field)
            ->delete();

        if (!empty($uniqueCodes)) {
            $rows = array_map(fn ($kode) => [
                'ikp_id' => $ikp->id,
                'field' => $field,
                'opsi_kode' => $kode,
                'created_at' => $now,
                'updated_at' => $now,
            ], $uniqueCodes);
            DB::table('tbl_ikp_opsi_pilihan')->insert($rows);
        }
    }

    private function syncChecklistPivot(Ikp $ikp, string $field, array $codes): void
    {
        $now = now();
        $uniqueCodes = array_values(array_unique(array_filter($codes)));

        DB::table('tbl_ikp_checklist_pilihan')
            ->where('ikp_id', $ikp->id)
            ->where('field', $field)
            ->delete();

        if (!empty($uniqueCodes)) {
            $rows = array_map(fn ($kode) => [
                'ikp_id' => $ikp->id,
                'field' => $field,
                'checklist_kode' => $kode,
                'created_at' => $now,
                'updated_at' => $now,
            ], $uniqueCodes);
            DB::table('tbl_ikp_checklist_pilihan')->insert($rows);
        }
    }

    private function formMasterData(bool $isTimMutu, ?int $includeUnitId = null): array
    {
        $opsiGrouped = IkpOpsi::aktif()->orderBy('urutan')->orderBy('kode')->get()->groupBy('kelompok');
        $dampakList = IkpDampak::orderBy('skor')->get();
        $probabilitasList = IkpProbabilitas::orderBy('skor')->get();
        $gradeList = MasterCacheService::ikpGrades(true);
        $allGradesForCalc = MasterCacheService::ikpGrades(false);
        $matrixMap = RisikoIkpService::resolvedMatrixMap();

        $checklistGroups = [];
        if ($isTimMutu) {
            $allChecklist = IkpChecklistTindakan::aktif()->where('level', 3)->orderBy('urutan')->get()->groupBy('kode_induk');
            foreach (Ikp::CHECKLIST_FIELDS as $field => $parentKode) {
                $checklistGroups[$field] = $allChecklist->get($parentKode, collect());
            }
        }

        return [
            'opsi' => $opsiGrouped,
            'spesialisasiList' => IkpSpesialisasi::aktif()->orderBy('urutan')->get(),
            'dampakList' => $dampakList,
            'probabilitasList' => $probabilitasList,
            'probabilitasDescList' => $probabilitasList->sortByDesc('skor')->values(),
            'gradeList' => $gradeList,
            'gradesByKey' => $allGradesForCalc->keyBy('grade'),
            'matrixMap' => $matrixMap,
            'units' => $isTimMutu
                ? tbl_unit::query()
                    ->where(function ($q) use ($includeUnitId) {
                        $q->where('status_unit', 'aktif');
                        if ($includeUnitId) {
                            $q->orWhere('id', $includeUnitId);
                        }
                    })
                    ->orderBy('nama_unit')
                    ->get()
                : collect(),
            'statusLabels' => config('ikp.status', []),

            // Master Bagian C (level 1 untuk dropdown awal; anak diambil via AJAX / pre-load)
            'tipeInsidenList' => $isTimMutu ? IkpTipeInsiden::aktif()->level(1)->orderBy('urutan')->get() : collect(),
            'rootCauseList' => $isTimMutu ? IkpRootCause::aktif()->level(1)->orderBy('urutan')->get() : collect(),
            'orangTerlibatList' => $isTimMutu ? IkpOrangTerlibat::aktif()->level(1)->orderBy('urutan')->get() : collect(),
            'prosesLevel1List' => $isTimMutu ? IkpProses::aktif()->level(1)->orderBy('urutan')->get() : collect(),
            'faktorLevel1List' => $isTimMutu ? IkpFaktorKontributor::aktif()->level(1)->orderBy('urutan')->get() : collect(),
            'checklistGroups' => $checklistGroups,
            'refIcd10' => $isTimMutu ? IkpRefIcd10::orderBy('id')->get()->groupBy('kelompok') : collect(),

            // Data JSON untuk kalkulator risiko real-time di frontend
            'risikoConfigJson' => [
                'dampak' => $dampakList->mapWithKeys(fn ($d) => [$d->kode => [
                    'skor' => $d->skor,
                    'kategori' => $d->kategori,
                    'definisi' => $d->definisi,
                ]])->all(),
                'probabilitas' => $probabilitasList->mapWithKeys(fn ($p) => [$p->kode => [
                    'skor' => $p->skor,
                    'kategori' => $p->kategori,
                    'keterangan_frekuensi' => $p->keterangan_frekuensi,
                ]])->all(),
                'grades' => $allGradesForCalc->map(fn ($g) => [
                    'grade' => $g->grade,
                    'label' => $g->label,
                    'singkatan' => $g->shortCode(),
                    'warna_hex' => $g->hexColor('#64748b'),
                    'text_color' => $g->contrastTextColor(),
                    'soft_bg' => $g->softBgRgba(0.11),
                    'soft_border' => $g->softBorderRgba(0.42),
                    'tindak_lanjut' => $g->tindak_lanjut,
                    'is_aktif' => (bool) $g->is_aktif,
                ])->values()->all(),
                'matrix' => $matrixMap,
            ],
        ];
    }

    private function emptySelectedPivots(): array
    {
        $base = [
            'unit_terkait' => [],
            'tipe_harm' => [],
            'faktor_kontributor' => [],
            'faktor_sub' => [],
            'faktor_subsub' => [],
        ];
        foreach (array_keys(Ikp::CHECKLIST_FIELDS) as $field) {
            $base[$field] = [];
        }

        return $base;
    }

    private function extractSelectedPivots(Ikp $ikp): array
    {
        $faktorByLevel = $ikp->faktorKontributor->groupBy('level');

        return [
            'unit_terkait' => $ikp->unitTerkait->pluck('kode')->all(),
            'tipe_harm' => $ikp->tipeHarm->pluck('kode')->all(),
            'faktor_kontributor' => $faktorByLevel->get(1, collect())->pluck('kode')->all(),
            'faktor_sub' => $faktorByLevel->get(2, collect())->pluck('kode')->all(),
            'faktor_subsub' => $faktorByLevel->get(3, collect())->pluck('kode')->all(),
            Ikp::FIELD_MITIGASI_PASIEN => $ikp->mitigasiPasien->pluck('kode')->all(),
            Ikp::FIELD_MITIGASI_FASYANKES => $ikp->mitigasiFasyankes->pluck('kode')->all(),
            Ikp::FIELD_MITIGASI_PENYEBAB => $ikp->mitigasiPenyebab->pluck('kode')->all(),
            Ikp::FIELD_PERBAIKAN_PASIEN => $ikp->perbaikanPasien->pluck('kode')->all(),
            Ikp::FIELD_PERBAIKAN_FASYANKES => $ikp->perbaikanFasyankes->pluck('kode')->all(),
            Ikp::FIELD_RISIKO_PASIEN => $ikp->risikoPasien->pluck('kode')->all(),
            Ikp::FIELD_RISIKO_PETUGAS => $ikp->risikoPetugas->pluck('kode')->all(),
            Ikp::FIELD_RISIKO_FASYANKES => $ikp->risikoFasyankes->pluck('kode')->all(),
            Ikp::FIELD_RISIKO_FAKTOR => $ikp->risikoFaktor->pluck('kode')->all(),
        ];
    }

    private function detailRelations(): array
    {
        return [
            'unit', 'pembuat', 'pengubah', 'rekomendasiPengubah', 'justCulturePengubah', 'ditugaskanOleh', 'diselesaikanOleh', 'attachments.uploader.unit',
            'penanggungBiaya', 'jenisKelamin', 'jenisInsiden', 'spesialisasi',
            'dampak', 'probabilitas', 'gradeRisiko',
            'pelaporPertama', 'kategoriPasien', 'tempatInsiden',
            'tindakLanjutOleh', 'insidenSamaPelayananLain',
            'tipeInsiden', 'subTipeInsiden', 'derajatHarm',
            'rootCauseKategori', 'rootCauseSub',
            'orangTerlibat', 'orangTerlibatJenis',
            'prosesLevel1', 'prosesLevel2', 'prosesLevel3',
            'caraDeteksi', 'dampakFasyankes',
            'unitTerkait', 'tipeHarm', 'faktorKontributor',
            'mitigasiPasien', 'mitigasiFasyankes', 'mitigasiPenyebab',
            'perbaikanPasien', 'perbaikanFasyankes',
            'risikoPasien', 'risikoPetugas', 'risikoFasyankes', 'risikoFaktor',
        ];
    }

    /**
     * Susun pohon Faktor Kontributor (Level 1 -> Level 2 -> Level 3) agar mudah dibaca di Detail & PDF.
     */
    private function buildFaktorTree(Ikp $ikp): array
    {
        $items = $ikp->faktorKontributor->sortBy('urutan');
        $l1 = $items->where('level', 1);
        $l2 = $items->where('level', 2)->groupBy('kode_induk');
        $l3 = $items->where('level', 3)->groupBy('kode_induk');

        $tree = [];
        foreach ($l1 as $f1) {
            $children2 = [];
            foreach ($l2->get($f1->kode, collect()) as $f2) {
                $children2[] = [
                    'kode' => $f2->kode,
                    'nama' => $f2->nama,
                    'children' => $l3->get($f2->kode, collect())->map(fn ($f3) => [
                        'kode' => $f3->kode,
                        'nama' => $f3->nama,
                    ])->values()->all(),
                ];
            }
            $tree[] = [
                'kode' => $f1->kode,
                'nama' => $f1->nama,
                'children' => $children2,
            ];
        }

        return $tree;
    }

    private function buildChecklistDisplay(Ikp $ikp): array
    {
        return [
            'mitigasi' => [
                'a. Untuk Pasien' => $ikp->mitigasiPasien->pluck('nama')->all(),
                'b. Untuk Fasyankes' => $ikp->mitigasiFasyankes->pluck('nama')->all(),
                'c. Untuk Faktor Penyebab Terkait' => $ikp->mitigasiPenyebab->pluck('nama')->all(),
            ],
            'perbaikan' => [
                'a. Kepada Pasien' => $ikp->perbaikanPasien->pluck('nama')->all(),
                'b. Kepada Fasyankes' => $ikp->perbaikanFasyankes->pluck('nama')->all(),
            ],
            'risiko' => [
                'a. Kepada Pasien' => $ikp->risikoPasien->pluck('nama')->all(),
                'b. Kepada Petugas' => $ikp->risikoPetugas->pluck('nama')->all(),
                'c. Untuk Fasyankes / Lingkungan' => $ikp->risikoFasyankes->pluck('nama')->all(),
                'd. Faktor yang Mempengaruhi' => $ikp->risikoFaktor->pluck('nama')->all(),
            ],
        ];
    }

    private function canDeleteAttachment($user, Ikp $ikp, IkpAttachment $attachment): bool
    {
        if (!$user) {
            return false;
        }
        if (IkpAksesService::isTimMutu($user)) {
            return true;
        }

        // Hanya pengunggah aslinya (di unit terkait) yang boleh menghapus/mengganti sebelum status selesai
        return $user->hasUnit((int) $ikp->unit_id)
            && (int) $attachment->uploaded_by === (int) $user->id
            && $ikp->status_laporan !== Ikp::STATUS_SELESAI;
    }

    private function resolveNotifications(Ikp $ikp, ?int $userId, string $reason): int
    {
        $affectedUnitIds = array_merge(
            [$ikp->unit_id],
            IkpNotification::where('ikp_id', $ikp->id)
                ->where('is_resolved', false)
                ->pluck('unit_id')
                ->all()
        );

        $updated = IkpNotification::where('ikp_id', $ikp->id)
            ->where('is_resolved', false)
            ->update([
                'is_resolved' => true,
                'resolved_at' => now(),
                'resolved_by' => $userId,
                'resolved_reason' => $reason,
            ]);

        DB::afterCommit(fn () => IkpNotificationService::clearUnitsCache($affectedUnitIds));

        return $updated;
    }

    private function syncAttachments(Ikp $ikp, Request $request, bool $isTimMutu): void
    {
        $user = Auth::user();
        $deleteIds = $request->input('delete_attachments', []);
        if (is_array($deleteIds) && count($deleteIds) > 0) {
            $ids = array_values(array_filter(array_map('intval', $deleteIds)));
            if (!empty($ids)) {
                $rows = IkpAttachment::where('ikp_id', $ikp->id)->whereIn('id', $ids)->get();
                foreach ($rows as $att) {
                    if ($this->canDeleteAttachment($user, $ikp, $att)) {
                        if ($att->file_path && Storage::disk('local')->exists($att->file_path)) {
                            Storage::disk('local')->delete($att->file_path);
                        }
                        $att->delete();
                    }
                }
            }
        }

        $this->storeUploadedAttachments($ikp, $request, $isTimMutu);
    }

    private function storeUploadedAttachments(Ikp $ikp, Request $request, bool $isTimMutu): int
    {
        if (!$request->hasFile('lampiran_bukti')) {
            return 0;
        }

        $files = $request->file('lampiran_bukti');
        if (!is_array($files)) {
            $files = [$files];
        }

        $role = $isTimMutu ? IkpAttachment::ROLE_MUTU : IkpAttachment::ROLE_UNIT;
        $count = 0;

        foreach ($files as $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }

            $storedPath = $file->store('ikp_attachments', 'local');

            IkpAttachment::create([
                'ikp_id' => $ikp->id,
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $storedPath,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
                'uploaded_by' => Auth::id(),
                'uploader_role' => $role,
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Struktur resmi Algoritme 7 Langkah & Formulir Evaluasi Just Culture RS Azra (Bagian I–VI).
     * Mengacu langsung pada dokumen FORMULIR JUST CULTURE.pdf (Halaman 1–6).
     *
     * @return array<string, mixed>
     */
    public static function justCultureConfig(): array
    {
        return [
            'algoritme_7_langkah' => [
                [
                    'nomor' => 1,
                    'judul' => 'LANGKAH 1: Apakah ada TEMUAN atau INSIDEN?',
                    'butir' => [
                        'Tidak ada temuan -> Evaluasi kinerja seperti biasa, tidak perlu analisis Just Culture.',
                        'Ya -> Lanjut ke Langkah 2.',
                    ],
                ],
                [
                    'nomor' => 2,
                    'judul' => 'LANGKAH 2: Apa JENIS TEMUAN terkait staf?',
                    'butir' => [
                        'Kesalahan administratif atau dokumentasi',
                        'Kesalahan tindakan klinis (mis. pemberian obat, tindakan keperawatan, triase, edukasi pasien)',
                        'Tidak mengikuti instruksi atau SOP yang berlaku',
                        'Komplain dari pasien atau keluarga yang terkait perilaku staf',
                        'Keterlibatan dalam insiden keselamatan pasien (KTD, KNC, KTC, KPCS)',
                        'Ya -> Lanjut ke Langkah 3.',
                    ],
                ],
                [
                    'nomor' => 3,
                    'judul' => 'LANGKAH 3: Apakah ada SOP atau panduan yang tersedia dan relevan?',
                    'subjudul' => 'Tidak ada SOP atau panduan yang relevan:',
                    'butir' => [
                        'KATEGORI: Human Error akibat sistem (tidak ada pedoman yang memadai)',
                        'TINDAKAN: Revisi atau buat SOP, edukasi ulang seluruh staf terkait, redesign alur kerja.',
                        'TIDAK ada sanksi individu.',
                        'Ada SOP atau panduan yang relevan -> Lanjut ke Langkah 4.',
                    ],
                ],
                [
                    'nomor' => 4,
                    'judul' => 'LANGKAH 4: Apakah staf TAHU bahwa tindakannya melanggar SOP?',
                    'subjudul' => 'Tidak tahu (niat baik, tidak menyadari melanggar):',
                    'butir' => [
                        'KATEGORI: At-Risk Behavior',
                        'TINDAKAN: Coaching langsung oleh Kepala Ruangan/Kepala Unit, pendidikan ulang, diskusi tentang risiko.',
                        'Minta staf membuat rencana perbaikan pribadi (personal improvement note).',
                        'Tahu (menyadari bahwa tindakannya melanggar SOP) -> Lanjut ke Langkah 5.',
                    ],
                ],
                [
                    'nomor' => 5,
                    'judul' => 'LANGKAH 5: Apakah staf punya ALASAN RASIONAL atau kondisi yang memengaruhi?',
                    'subjudul' => 'Ya (mis. beban kerja ekstrem, shift malam sendirian, kelelahan fisik berat, tekanan situasi darurat):',
                    'butir' => [
                        'KATEGORI: Human Error dengan kontribusi sistem',
                        'TINDAKAN: Evaluasi beban kerja, modifikasi sistem shift, konsultasi psikososial bila diperlukan.',
                        'Pendekatan: Empatik dan reflektif. Staf diajak menganalisis penyebab secara pribadi dan bersama tim.',
                        'Tidak ada alasan kuat atau kondisi yang memengaruhi -> Lanjut ke Langkah 6.',
                    ],
                ],
                [
                    'nomor' => 6,
                    'judul' => 'LANGKAH 6: Apakah perilaku ini dilakukan dengan NIAT SENGAJA melanggar, menipu, atau mencelakai?',
                    'subjudul' => 'Ya:',
                    'butir' => [
                        'KATEGORI: Reckless / Knowing Violation',
                        'TINDAKAN: Evaluasi untuk tindakan disiplin sesuai peraturan kepegawaian dan kode etik profesi.',
                        'Libatkan atasan langsung, kepala instalasi/bidang, bagian SDM, dan Komite etik.',
                        'Tidak (tidak ada bukti niat sengaja) -> Lanjut ke Langkah 7.',
                    ],
                ],
                [
                    'nomor' => 7,
                    'judul' => 'LANGKAH 7: Apakah kejadian ini adalah KESALAHAN TIDAK DISENGAJA (lapse/slip)?',
                    'subjudul' => 'Ya:',
                    'butir' => [
                        'KATEGORI: Human Error (tanpa niat)',
                        'TINDAKAN: Konsolidasi bersama staf terkait, berikan umpan balik tanpa menyalahkan.',
                        'Tambahkan safeguard sistem jika diperlukan: label, pengingat visual, supervisi rekan kerja.',
                        'Tidak yakin / membutuhkan analisis lebih lanjut: Konsultasikan dengan Komite Mutu atau gunakan Formulir Evaluasi Just Culture.',
                    ],
                ],
            ],
            'pertanyaan_kunci' => [
                'q1' => [
                    'kode' => 'Q1',
                    'pertanyaan' => 'Apakah tindakan TIDAK DISENGAJA?',
                    'arah_ya' => 'YA -> Q2',
                    'arah_tidak' => 'TIDAK -> Q3',
                ],
                'q2' => [
                    'kode' => 'Q2',
                    'pertanyaan' => 'Apakah orang lain dalam situasi serupa mungkin melakukan hal yang sama? (Substitution Test)',
                    'arah_ya' => 'YA = HUMAN ERROR',
                    'arah_tidak' => 'TIDAK -> Q3 / Gray Area',
                ],
                'q3' => [
                    'kode' => 'Q3',
                    'pertanyaan' => 'Apakah individu SADAR akan risiko substansial dan tidak dapat dibenarkan?',
                    'arah_ya' => 'YA = RECKLESS',
                    'arah_tidak' => 'TIDAK = AT-RISK',
                ],
            ],
            'pertanyaan_pendukung' => [
                'human_error' => [
                    'judul' => 'Faktor Human Error',
                    'items' => [
                        'he_sistem' => 'Apakah ada faktor sistem yang berkontribusi pada kesalahan?',
                        'he_prosedur' => 'Apakah staf mengikuti prosedur yang ada?',
                        'he_pelatihan' => 'Apakah staf mendapat pelatihan yang memadai?',
                        'he_kelelahan' => 'Apakah ada kelelahan atau faktor kesehatan yang berpengaruh?',
                    ],
                ],
                'at_risk' => [
                    'judul' => 'Faktor At-Risk Behavior',
                    'items' => [
                        'ar_normalisasi' => 'Apakah ada normalisasi deviasi (perilaku ini umum dilakukan di unit)?',
                        'ar_tekanan' => 'Apakah ada tekanan produksi atau waktu yang mempengaruhi?',
                        'ar_shortcut' => 'Apakah ada shortcut atau workaround yang sudah menjadi kebiasaan?',
                        'ar_feedback' => 'Apakah staf pernah mendapat feedback tentang perilaku ini sebelumnya?',
                    ],
                ],
                'reckless' => [
                    'judul' => 'Faktor Reckless Behavior',
                    'items' => [
                        'rb_peringatan' => 'Apakah individu mengabaikan peringatan atau teguran sebelumnya?',
                        'rb_pelanggaran_berat' => 'Apakah tindakan ini merupakan pelanggaran berat terhadap prosedur?',
                        'rb_kesengajaan' => 'Apakah ada unsur kesengajaan atau kelalaian berat (gross negligence)?',
                        'rb_menyembunyikan' => 'Apakah individu mencoba menyembunyikan atau memalsukan informasi?',
                    ],
                ],
            ],
            'kategori' => [
                'human_error' => [
                    'label' => 'HUMAN ERROR',
                    'deskripsi' => 'Kesalahan tidak disengaja, faktor sistem dominan',
                    'badge_bg' => '#ecfdf5',
                    'badge_color' => '#047857',
                    'border_color' => '#6ee7b7',
                ],
                'at_risk' => [
                    'label' => 'AT-RISK BEHAVIOR',
                    'deskripsi' => 'Pilihan berisiko, normalisasi deviasi, tidak sadar penuh akan risiko',
                    'badge_bg' => '#fefce8',
                    'badge_color' => '#a16207',
                    'border_color' => '#fde047',
                ],
                'reckless' => [
                    'label' => 'RECKLESS BEHAVIOR',
                    'deskripsi' => 'Pelanggaran disengaja, kesadaran penuh akan risiko substansial',
                    'badge_bg' => '#fef2f2',
                    'badge_color' => '#b91c1c',
                    'border_color' => '#fca5a5',
                ],
            ],
            'respons_individu' => [
                'console' => 'Console dan dukungan emosional (Human Error)',
                'pelatihan' => 'Pelatihan/ refresher',
                'coaching' => 'Coaching session (At-Risk)',
                'monitoring' => 'Monitoring ketat',
                'surat_peringatan' => 'Surat peringatan tertulis',
                'disiplin_progresif' => 'Tindakan disiplin progresif (Reckless)',
                'konseling_intensif' => 'Konseling intensif',
                'suspensi' => 'Suspensi sementara',
                'phk' => 'Pemutusan hubungan kerja',
            ],
        ];
    }

    /**
     * Evaluasi Decision Tree Q1-Q3 secara deterministik.
     *
     * @param  array<string, string>  $kunci
     * @return array{kategori: ?string, is_gray_area: bool, pesan: string}
     */
    public static function evaluateJustCultureDecisionTree(array $kunci): array
    {
        $q1 = $kunci['q1'] ?? null;
        $q2 = $kunci['q2'] ?? null;
        $q3 = $kunci['q3'] ?? null;

        if ($q1 === 'ya') {
            if ($q2 === 'ya') {
                return [
                    'kategori' => 'human_error',
                    'is_gray_area' => false,
                    'pesan' => 'Q1 (YA) -> Q2 (YA): Rekomendasi HUMAN ERROR.',
                ];
            }
            if ($q2 === 'tidak') {
                if ($q3 === 'ya') {
                    return [
                        'kategori' => 'reckless',
                        'is_gray_area' => true,
                        'pesan' => 'Q1 (YA) -> Q2 (TIDAK, Gray Area) -> Q3 (YA): Rekomendasi RECKLESS BEHAVIOR (pertimbangkan penjelasan Gray Area).',
                    ];
                }
                if ($q3 === 'tidak') {
                    return [
                        'kategori' => 'at_risk',
                        'is_gray_area' => true,
                        'pesan' => 'Q1 (YA) -> Q2 (TIDAK, Gray Area) -> Q3 (TIDAK): Rekomendasi AT-RISK BEHAVIOR (pertimbangkan penjelasan Gray Area).',
                    ];
                }

                return [
                    'kategori' => null,
                    'is_gray_area' => true,
                    'pesan' => 'Q1 (YA) -> Q2 (TIDAK): Masuk Gray Area, lanjutkan ke Q3 untuk menentukan rekomendasi.',
                ];
            }

            return [
                'kategori' => null,
                'is_gray_area' => false,
                'pesan' => 'Q1 (YA): Lanjutkan ke Q2 (Substitution Test).',
            ];
        }

        if ($q1 === 'tidak') {
            if ($q3 === 'ya') {
                return [
                    'kategori' => 'reckless',
                    'is_gray_area' => false,
                    'pesan' => 'Q1 (TIDAK) -> Q3 (YA): Rekomendasi RECKLESS BEHAVIOR.',
                ];
            }
            if ($q3 === 'tidak') {
                return [
                    'kategori' => 'at_risk',
                    'is_gray_area' => false,
                    'pesan' => 'Q1 (TIDAK) -> Q3 (TIDAK): Rekomendasi AT-RISK BEHAVIOR.',
                ];
            }

            return [
                'kategori' => null,
                'is_gray_area' => false,
                'pesan' => 'Q1 (TIDAK): Langsung lanjut ke Q3.',
            ];
        }

        return [
            'kategori' => null,
            'is_gray_area' => false,
            'pesan' => 'Jawab Pertanyaan Kunci Q1–Q3 untuk melihat rekomendasi Decision Tree secara otomatis.',
        ];
    }

    private function sanitizeJustCultureData(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $clean = [];
        $cfg = self::justCultureConfig();

        // Header & Bagian I: Ringkasan Insiden
        foreach (['nomor_laporan', 'tanggal_evaluasi', 'tim_evaluator', 'deskripsi_insiden'] as $strField) {
            $val = isset($raw[$strField]) ? trim((string) $raw[$strField]) : '';
            if ($val !== '') {
                $clean[$strField] = $val;
            }
        }

        // Bagian II: Decision Tree Q1-Q3
        $kunci = [];
        if (isset($raw['pertanyaan_kunci']) && is_array($raw['pertanyaan_kunci'])) {
            foreach (['q1', 'q2', 'q3'] as $qk) {
                $v = $raw['pertanyaan_kunci'][$qk] ?? null;
                if (in_array($v, ['ya', 'tidak'], true)) {
                    $kunci[$qk] = $v;
                }
            }
        }
        if (!empty($kunci)) {
            $clean['pertanyaan_kunci'] = $kunci;
        }

        // Bagian III: 12 Pertanyaan Pendukung (Konteks)
        $pendukung = [];
        if (isset($raw['pertanyaan_pendukung']) && is_array($raw['pertanyaan_pendukung'])) {
            foreach ($cfg['pertanyaan_pendukung'] as $group) {
                foreach (array_keys($group['items']) as $pk) {
                    $v = $raw['pertanyaan_pendukung'][$pk] ?? null;
                    if (in_array($v, ['ya', 'tidak'], true)) {
                        $pendukung[$pk] = $v;
                    }
                }
            }
        }
        if (!empty($pendukung)) {
            $clean['pertanyaan_pendukung'] = $pendukung;
        }

        // Bagian IV: Kesimpulan & Diskusi Komite
        $ringkasan = isset($raw['ringkasan_temuan']) ? trim((string) $raw['ringkasan_temuan']) : '';
        if ($ringkasan !== '') {
            $clean['ringkasan_temuan'] = $ringkasan;
        }

        $kategori = $raw['kategori_perilaku'] ?? null;
        if (is_string($kategori) && array_key_exists($kategori, $cfg['kategori'])) {
            $clean['kategori_perilaku'] = $kategori;
        }

        $grayArea = isset($raw['penjelasan_gray_area']) ? trim((string) $raw['penjelasan_gray_area']) : '';
        if ($grayArea !== '') {
            $clean['penjelasan_gray_area'] = $grayArea;
        }

        // Bagian V: Respons yang Direkomendasikan
        $respInd = [];
        if (isset($raw['respons_individu']) && is_array($raw['respons_individu'])) {
            foreach ($raw['respons_individu'] as $item) {
                if (is_string($item) && array_key_exists($item, $cfg['respons_individu'])) {
                    $respInd[] = $item;
                }
            }
        }
        if (!empty($respInd)) {
            $clean['respons_individu'] = array_values(array_unique($respInd));
        }

        $respSis = isset($raw['respons_sistem']) ? trim((string) $raw['respons_sistem']) : '';
        if ($respSis !== '') {
            $clean['respons_sistem'] = $respSis;
        }

        // Bagian VI: Pengesahan (kiri -> kanan: Mengetahui 2, Mengetahui 1, Dibuat oleh; + kolom tambahan opsional)
        $pengesahan = [];
        if (isset($raw['pengesahan']) && is_array($raw['pengesahan'])) {
            foreach (['mengetahui_2', 'mengetahui_1', 'dibuat_oleh', 'ketua_1', 'ketua_2', 'kepala_unit'] as $roleKey) {
                if (isset($raw['pengesahan'][$roleKey]) && is_array($raw['pengesahan'][$roleKey])) {
                    $jabatan = trim((string) ($raw['pengesahan'][$roleKey]['jabatan'] ?? ''));
                    $nama = trim((string) ($raw['pengesahan'][$roleKey]['nama'] ?? ''));
                    $tanggal = trim((string) ($raw['pengesahan'][$roleKey]['tanggal'] ?? ''));
                    if ($jabatan !== '' || $nama !== '' || $tanggal !== '') {
                        $pengesahan[$roleKey] = [
                            'jabatan' => $jabatan,
                            'nama' => $nama,
                            'tanggal' => $tanggal,
                        ];
                    }
                }
            }

            if (isset($raw['pengesahan']['tambahan']) && is_array($raw['pengesahan']['tambahan'])) {
                $extraCols = [];
                foreach ($raw['pengesahan']['tambahan'] as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $label = trim((string) ($item['label'] ?? ''));
                    $jabatan = trim((string) ($item['jabatan'] ?? ''));
                    $nama = trim((string) ($item['nama'] ?? ''));
                    $tanggal = trim((string) ($item['tanggal'] ?? ''));
                    if ($label !== '' || $jabatan !== '' || $nama !== '' || $tanggal !== '') {
                        $extraCols[] = [
                            'label' => $label !== '' ? $label : 'Mengetahui',
                            'jabatan' => $jabatan,
                            'nama' => $nama,
                            'tanggal' => $tanggal,
                        ];
                    }
                    if (count($extraCols) >= 6) {
                        break;
                    }
                }
                if (!empty($extraCols)) {
                    $pengesahan['tambahan'] = $extraCols;
                }
            }
        }
        if (!empty($pengesahan)) {
            $clean['pengesahan'] = $pengesahan;
        }

        return $clean;
    }
}
