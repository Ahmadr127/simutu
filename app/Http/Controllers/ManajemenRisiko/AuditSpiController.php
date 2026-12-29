<?php

namespace App\Http\Controllers\ManajemenRisiko;

use App\Http\Controllers\Controller;
use App\Models\ManajemenRisiko\SpiAttachment;
use App\Models\ManajemenRisiko\SpiAudit;
use App\Models\ManajemenRisiko\SpiReport;
use App\Models\tbl_unit;
use App\Models\User;
use App\Services\Ikp\IkpAksesService;
use App\Services\MasterCacheService;
use App\Services\PeriodeLockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditSpiController extends Controller
{
    /**
     * Nama unit sistem / jabatan / auditor yang tidak relevan dipilih sebagai target objek Audit SPI.
     *
     * @var array<int, string>
     */
    private const EXCLUDED_TARGET_UNIT_NAMES = ['administrator', 'direktur', 'spi'];

    private static function isExcludedTargetUnit(?tbl_unit $unit): bool
    {
        if (!$unit) {
            return true;
        }

        return in_array(strtolower(trim((string) $unit->nama_unit)), self::EXCLUDED_TARGET_UNIT_NAMES, true);
    }

    /**
     * Role dengan capability cap_spi_oversight dapat melihat seluruh data & menambah rekomendasi per unit.
     */
    public static function isOversight(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->hasPermission('cap_spi_oversight');
    }

    /**
     * Role dengan capability cap_spi_verifikasi dapat memverifikasi (Terpenuhi / Tidak Terpenuhi / Revisi) & menghapus.
     */
    public static function canVerify(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->hasPermission('cap_spi_verifikasi');
    }

    /**
     * Hanya pemegang cap_spi_verifikasi (SPI / superadmin Administrator) yang dapat mengganti atau menghapus
     * file bukti setelah status temuan diverifikasi (Tim Mutu tidak boleh mengakses/mengelola lampiran SPI).
     */
    public static function canManageAttachments(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->hasPermission('cap_spi_verifikasi');
    }

    private function canAccessAudit(User $user, SpiAudit $audit): bool
    {
        if (self::isOversight($user)) {
            return true;
        }

        return $user->hasUnit((int) $audit->unit_id);
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $isOversight = self::isOversight($user);
        $canVerify = self::canVerify($user);

        $tahunBerjalan = PeriodeLockService::getActiveYear();
        $currentQuarter = 'Q' . (int) ceil(now()->month / 3);

        $selectedTahun = $request->filled('tahun') ? (int) $request->input('tahun') : $tahunBerjalan;
        $isPeriodeLocked = PeriodeLockService::isYearLocked($selectedTahun, $user);
        $lockBanner = PeriodeLockService::lockBannerMessage($selectedTahun);
        $rawQuarter = $request->input('quarter');
        if ($rawQuarter === null) {
            $selectedQuarter = $currentQuarter;
        } elseif ($rawQuarter === 'all' || $rawQuarter === '') {
            $selectedQuarter = '';
        } elseif (in_array(strtoupper((string) $rawQuarter), SpiAudit::QUARTERS, true)) {
            $selectedQuarter = strtoupper((string) $rawQuarter);
        } else {
            $selectedQuarter = $currentQuarter;
        }

        $canSelectUnit = $isOversight || $user->hasMultipleUnits();
        $selectedUnitId = null;
        if ($request->filled('unit_id')) {
            $reqUid = (int) $request->input('unit_id');
            if ($isOversight || $user->hasUnit($reqUid)) {
                $selectedUnitId = $reqUid;
            }
        }
        $rawStatus = (string) $request->input('status_verifikasi', '');
        $selectedStatus = ($rawStatus === 'perlu_tl' || ($rawStatus !== '' && array_key_exists($rawStatus, SpiAudit::STATUS_LABELS)))
            ? $rawStatus
            : '';
        $q = trim((string) $request->input('q', ''));

        $tahunDb = SpiAudit::query()->distinct()->pluck('tahun')->map(fn ($y) => (int) $y)->all();
        $tahunList = array_values(array_unique(array_merge(PeriodeLockService::getPeriodeYears(), $tahunDb)));
        rsort($tahunList);

        // Query utama dengan isolasi ketat untuk unit yang diaudit (tanpa eager load berlebih)
        $baseQuery = SpiAudit::query()
            ->where('tahun', $selectedTahun)
            ->when(!$isOversight, fn ($qb) => $qb->whereIn('unit_id', $user->unitIds()))
            ->when($selectedUnitId, fn ($qb) => $qb->where('unit_id', $selectedUnitId));

        // Rekap persentase per Triwulan (Q1-Q4) untuk tahun & scope akses aktif
        $quarterStats = [];
        foreach (SpiAudit::QUARTERS as $qKey) {
            $quarterStats[$qKey] = ['total' => 0, 'terpenuhi' => 0, 'persen' => 0];
        }
        $qRows = (clone $baseQuery)
            ->setEagerLoads([])
            ->reorder()
            ->selectRaw("quarter, COUNT(*) AS total, SUM(CASE WHEN status_verifikasi = ? THEN 1 ELSE 0 END) AS terpenuhi", [SpiAudit::STATUS_TERPENUHI])
            ->groupBy('quarter')
            ->get();
        foreach ($qRows as $qr) {
            if (isset($quarterStats[$qr->quarter])) {
                $tot = (int) $qr->total;
                $ter = (int) $qr->terpenuhi;
                $quarterStats[$qr->quarter] = [
                    'total' => $tot,
                    'terpenuhi' => $ter,
                    'persen' => $tot > 0 ? (int) round(($ter / $tot) * 100) : 0,
                ];
            }
        }

        // Daftar temuan terfilter — hanya eager load relasi yang dipakai tabel & modal
        $audits = (clone $baseQuery)
            ->with(['unit:id,nama_unit', 'attachments.uploader:id,nama_lengkap,username'])
            ->when($selectedQuarter !== '', fn ($qb) => $qb->where('quarter', $selectedQuarter))
            ->when($selectedStatus !== '', function ($qb) use ($selectedStatus) {
                if ($selectedStatus === 'perlu_tl') {
                    $qb->whereIn('status_verifikasi', ['belum_upload', 'revisi']);
                } else {
                    $qb->where('status_verifikasi', $selectedStatus);
                }
            })
            ->when($q !== '', function ($qb) use ($q) {
                $like = '%' . $q . '%';
                $qb->where(function ($sub) use ($like) {
                    $sub->where('judul_temuan', 'ILIKE', $like)
                        ->orWhere('rekomendasi', 'ILIKE', $like);
                });
            })
            ->orderByRaw("CASE
                WHEN status_verifikasi = 'revisi' THEN 1
                WHEN status_verifikasi = 'menunggu_verifikasi' THEN 2
                WHEN status_verifikasi = 'belum_upload' THEN 3
                WHEN status_verifikasi = 'tidak_terpenuhi' THEN 4
                WHEN status_verifikasi = 'terpenuhi' THEN 5
                ELSE 6 END ASC")
            ->orderBy('quarter')
            ->orderByDesc('id')
            ->get();

        $totalTemuan = $audits->count();
        $terpenuhiCount = $audits->where('status_verifikasi', SpiAudit::STATUS_TERPENUHI)->count();
        $menungguCount = $audits->where('status_verifikasi', SpiAudit::STATUS_MENUNGGU)->count();
        $revisiCount = $audits->where('status_verifikasi', SpiAudit::STATUS_REVISI)->count();
        $belumUploadCount = $audits->where('status_verifikasi', SpiAudit::STATUS_BELUM_UPLOAD)->count();
        $tidakTerpenuhiCount = $audits->where('status_verifikasi', SpiAudit::STATUS_TIDAK_TERPENUHI)->count();
        $persenCapaian = $totalTemuan > 0 ? (int) round(($terpenuhiCount / $totalTemuan) * 100) : 0;

        // Rekap per Unit (Total Poin Rekomendasi, Terpenuhi, %) + Total Keseluruhan
        $unitRecap = $audits->groupBy('unit_id')->map(function ($items) {
            $tot = $items->count();
            $ter = $items->where('status_verifikasi', SpiAudit::STATUS_TERPENUHI)->count();
            $tid = $items->where('status_verifikasi', SpiAudit::STATUS_TIDAK_TERPENUHI)->count();
            $men = $items->where('status_verifikasi', SpiAudit::STATUS_MENUNGGU)->count();
            $rev = $items->where('status_verifikasi', SpiAudit::STATUS_REVISI)->count();
            $bel = $items->where('status_verifikasi', SpiAudit::STATUS_BELUM_UPLOAD)->count();

            return [
                'unit_id' => $items->first()->unit_id,
                'nama_unit' => $items->first()->unit?->nama_unit ?? '-',
                'total' => $tot,
                'terpenuhi' => $ter,
                'tidak_terpenuhi' => $tid,
                'menunggu' => $men,
                'revisi' => $rev,
                'belum_upload' => $bel,
                'persen' => $tot > 0 ? (int) round(($ter / $tot) * 100) : 0,
            ];
        })->sortBy('nama_unit')->values()->all();

        $allUnits = MasterCacheService::units();
        $units = $isOversight
            ? $allUnits
            : $allUnits->whereIn('id', $user->unitIds())->values();
        $activeUnits = $units
            ->filter(fn ($u) => strtolower((string) ($u->status_unit ?? '')) === 'aktif')
            ->values();
        $auditTargetUnits = $activeUnits
            ->filter(fn ($u) => !self::isExcludedTargetUnit($u))
            ->values();

        $canViewFullReports = (bool) $user->hasPermission('cap_spi_laporan_lengkap');
        $spiReportsCount = $canViewFullReports
            ? MasterCacheService::spiReportsCount($selectedTahun)
            : 0;

        return view('menu.AuditSpi.index', [
            'isOversight' => $isOversight,
            'canSelectUnit' => $canSelectUnit,
            'canVerify' => $canVerify,
            'canViewFullReports' => $canViewFullReports,
            'canManageAttachments' => self::canManageAttachments($user),
            'audits' => $audits,
            'unitRecap' => $unitRecap,
            'units' => $units,
            'activeUnits' => $activeUnits,
            'auditTargetUnits' => $auditTargetUnits,
            'tahunList' => $tahunList,
            'selectedTahun' => $selectedTahun,
            'isPeriodeLocked' => $isPeriodeLocked,
            'lockBanner' => $lockBanner,
            'selectedQuarter' => $selectedQuarter,
            'selectedUnitId' => $selectedUnitId,
            'selectedStatus' => $selectedStatus,
            'searchQuery' => $q,
            'statusLabels' => SpiAudit::STATUS_LABELS,
            'quarterStats' => $quarterStats,
            'spiReportsCount' => $spiReportsCount,
            'summary' => [
                'total' => $totalTemuan,
                'terpenuhi' => $terpenuhiCount,
                'tidak_terpenuhi' => $tidakTerpenuhiCount,
                'menunggu' => $menungguCount,
                'revisi' => $revisiCount,
                'belum_upload' => $belumUploadCount,
                'persen' => $persenCapaian,
            ],
        ]);
    }

    /**
     * Simpan temuan & poin-poin rekomendasi terstruktur (1, 2, 3, ...) untuk satu atau beberapa unit sekaligus.
     * Setiap poin rekomendasi per unit disimpan sebagai 1 item terukur agar persentase capaian (mis. 5/10 = 50%) akurat.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (!self::isOversight($user)) {
            abort(403, 'Hanya SPI, Direktur, atau Administrator yang dapat menambahkan temuan Audit SPI.');
        }

        // Backward-compatible: dukung unit_ids[] (multi-unit) maupun unit_id (tunggal)
        $rawUnitIds = $request->input('unit_ids');
        if (!is_array($rawUnitIds) || empty($rawUnitIds)) {
            $singleUnit = $request->input('unit_id');
            $rawUnitIds = $singleUnit ? [$singleUnit] : [];
        }
        $unitIds = array_values(array_unique(array_map('intval', array_filter($rawUnitIds))));

        // Backward-compatible: dukung poin_rekomendasi[] terstruktur maupun rekomendasi tunggal
        $rawPoints = $request->input('poin_rekomendasi');
        if (is_array($rawPoints)) {
            $points = array_values(array_filter(array_map(fn ($p) => trim((string) $p), $rawPoints), fn ($p) => $p !== ''));
        } else {
            $singleRek = trim((string) $request->input('rekomendasi', ''));
            $points = $singleRek !== '' ? [$singleRek] : [];
        }

        $request->merge([
            '_unit_ids' => $unitIds,
            '_points' => $points,
        ]);

        $validated = $request->validate([
            'tanggal_audit' => ['required', 'date'],
            'quarter' => ['required', Rule::in(SpiAudit::QUARTERS)],
            'judul_temuan' => ['required', 'string', 'max:255'],
            '_unit_ids' => ['required', 'array', 'min:1'],
            '_unit_ids.*' => ['integer', 'exists:tbl_unit,id'],
            '_points' => ['required', 'array', 'min:1'],
            '_points.*' => ['string'],
        ], [
            '_unit_ids.required' => 'Pilih minimal 1 unit target yang diaudit.',
            '_points.required' => 'Tambahkan minimal 1 poin rekomendasi SPI.',
        ]);

        // Pastikan seluruh unit target aktif dan bukan unit sistem/jabatan (Administrator, Direktur, SPI)
        $selectedUnits = tbl_unit::query()
            ->whereIn('id', $unitIds)
            ->get(['id', 'nama_unit', 'status_unit']);
        $invalidUnits = $selectedUnits->filter(function (tbl_unit $u) {
            return strtolower((string) ($u->status_unit ?? '')) !== 'aktif' || self::isExcludedTargetUnit($u);
        });
        if ($selectedUnits->count() !== count($unitIds) || $invalidUnits->isNotEmpty()) {
            return back()
                ->withInput()
                ->with('error', 'Unit target audit tidak valid. Pastikan hanya memilih unit operasional yang berstatus aktif (bukan unit non-aktif, Administrator, Direktur, atau SPI).');
        }

        $tahun = (int) Carbon::parse($validated['tanggal_audit'])->year;
        $judulTemuan = trim($validated['judul_temuan']);
        $totalPoints = count($points);
        $createdCount = 0;

        DB::transaction(function () use ($unitIds, $points, $totalPoints, $tahun, $validated, $judulTemuan, $user, &$createdCount) {
            foreach ($unitIds as $uId) {
                foreach ($points as $idx => $pt) {
                    $num = $idx + 1;
                    $formattedRek = $totalPoints > 1
                        ? (preg_match('/^(poin\s+)?\d+[\.\):]\s*/i', $pt) ? $pt : "Poin {$num}. {$pt}")
                        : $pt;

                    SpiAudit::create([
                        'tahun' => $tahun,
                        'quarter' => $validated['quarter'],
                        'tanggal_audit' => $validated['tanggal_audit'],
                        'unit_id' => $uId,
                        'judul_temuan' => $judulTemuan,
                        'rekomendasi' => $formattedRek,
                        'status_verifikasi' => SpiAudit::STATUS_BELUM_UPLOAD,
                        'created_by' => $user->id,
                    ]);
                    $createdCount++;
                }
            }
        });

        $unitLabel = count($unitIds) > 1 ? count($unitIds) . ' unit' : '1 unit';
        $msg = $createdCount > 1
            ? "{$createdCount} poin rekomendasi Audit SPI ({$totalPoints} poin × {$unitLabel}) berhasil ditambahkan."
            : 'Temuan dan rekomendasi Audit SPI berhasil ditambahkan.';

        return redirect()
            ->route('audit-spi.index', ['tahun' => $tahun, 'quarter' => $validated['quarter']])
            ->with('success', $msg);
    }

    public function update(Request $request, SpiAudit $audit): RedirectResponse
    {
        $user = Auth::user();
        if (!self::isOversight($user)) {
            abort(403, 'Hanya SPI, Direktur, atau Administrator yang dapat mengubah temuan Audit SPI.');
        }

        $validated = $request->validate([
            'tanggal_audit' => ['required', 'date'],
            'quarter' => ['required', Rule::in(SpiAudit::QUARTERS)],
            'unit_id' => ['required', 'integer', 'exists:tbl_unit,id'],
            'judul_temuan' => ['required', 'string', 'max:255'],
            'rekomendasi' => ['required', 'string'],
        ]);

        $tahun = (int) Carbon::parse($validated['tanggal_audit'])->year;

        $audit->update([
            'tahun' => $tahun,
            'quarter' => $validated['quarter'],
            'tanggal_audit' => $validated['tanggal_audit'],
            'unit_id' => (int) $validated['unit_id'],
            'judul_temuan' => trim($validated['judul_temuan']),
            'rekomendasi' => trim($validated['rekomendasi']),
        ]);

        return back()->with('success', 'Data temuan Audit SPI berhasil diperbarui.');
    }

    public function destroy(SpiAudit $audit): RedirectResponse
    {
        $user = Auth::user();
        if (!self::canVerify($user)) {
            abort(403, 'Hanya SPI atau Administrator yang dapat menghapus temuan Audit SPI.');
        }

        foreach ($audit->attachments as $att) {
            if ($att->file_path && Storage::disk('local')->exists($att->file_path)) {
                Storage::disk('local')->delete($att->file_path);
            }
        }
        $audit->delete();

        return back()->with('success', 'Temuan Audit SPI berhasil dihapus.');
    }

    /**
     * Upload / Tambah Bukti Dokumen oleh Unit (saat belum_upload / menunggu_verifikasi / revisi) atau SPI / Tim Mutu / Admin.
     */
    public function uploadBukti(Request $request, SpiAudit $audit): RedirectResponse
    {
        $user = Auth::user();
        $canManage = self::canManageAttachments($user);

        if (!$canManage) {
            if (!$user->hasUnit((int) $audit->unit_id)) {
                abort(403, 'Anda tidak berhak mengunggah bukti untuk unit lain.');
            }
            PeriodeLockService::abortIfLocked((int) $audit->tahun, $audit->tanggal_audit ? (int) $audit->tanggal_audit->month : null, $user);
            if (!$audit->unitBisaKelolaBukti()) {
                abort(403, 'Unggah bukti terkunci karena status temuan Audit SPI sudah diverifikasi.');
            }
        }

        $request->validate([
            'lampiran' => ['required', 'array', 'min:1', 'max:10'],
            'lampiran.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'lampiran.required' => 'Pilih minimal 1 dokumen bukti (PDF/JPG/PNG) untuk diunggah.',
            'lampiran.max' => 'Maksimal 10 file dalam sekali unggah.',
            'lampiran.*.mimes' => 'Format file bukti harus PDF, JPG, atau PNG.',
            'lampiran.*.max' => 'Ukuran setiap file maksimal 5 MB.',
        ]);

        DB::transaction(function () use ($audit, $request, $user, $canManage) {
            foreach ($request->file('lampiran', []) as $file) {
                if (!$file || !$file->isValid()) {
                    continue;
                }
                $storedPath = $file->store('spi_attachments', 'local');
                SpiAttachment::create([
                    'spi_audit_id' => $audit->id,
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $storedPath,
                    'file_size' => $file->getSize(),
                    'uploaded_by' => $user->id,
                ]);
            }

            if (!$canManage || in_array($audit->status_verifikasi, [SpiAudit::STATUS_BELUM_UPLOAD, SpiAudit::STATUS_REVISI], true)) {
                $audit->update([
                    'status_verifikasi' => SpiAudit::STATUS_MENUNGGU,
                ]);
            }
        });

        return back()->with('success', 'Dokumen bukti tindak lanjut berhasil diunggah dan menunggu verifikasi SPI.');
    }

    /**
     * Ganti dokumen bukti yang sudah terunggah jika terjadi salah upload
     * (Unit saat menunggu_verifikasi / revisi / belum_upload, atau SPI / Tim Mutu / Admin kapan saja).
     */
    public function replaceAttachment(Request $request, SpiAttachment $attachment): RedirectResponse
    {
        $user = Auth::user();
        $audit = $attachment->audit;
        $canManage = self::canManageAttachments($user);

        if (!$audit) {
            abort(404);
        }

        if (!$canManage) {
            PeriodeLockService::abortIfLocked((int) $audit->tahun, $audit->tanggal_audit ? (int) $audit->tanggal_audit->month : null, $user);
        }
        if (!$canManage && (!$user->hasUnit((int) $audit->unit_id) || !$audit->unitBisaKelolaBukti())) {
            abort(403, 'Penggantian dokumen bukti terkunci karena status temuan sudah diverifikasi atau bukan milik unit Anda.');
        }

        $request->validate([
            'file_pengganti' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'file_pengganti.required' => 'Pilih file pengganti (PDF/JPG/PNG).',
            'file_pengganti.mimes' => 'Format file pengganti harus PDF, JPG, atau PNG.',
            'file_pengganti.max' => 'Ukuran file pengganti maksimal 5 MB.',
        ]);

        $file = $request->file('file_pengganti');
        $oldPath = $attachment->file_path;
        $newPath = $file->store('spi_attachments', 'local');

        $attachment->update([
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $newPath,
            'file_size' => $file->getSize(),
            'uploaded_by' => $user->id,
        ]);

        if ($oldPath && $oldPath !== $newPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        return back()->with('success', 'Dokumen bukti berhasil diganti dengan file baru.');
    }

    /**
     * Verifikasi oleh SPI (Terpenuhi, Tidak Terpenuhi, atau Revisi wajib catatan_revisi).
     * Status dapat diubah ulang kapan saja oleh SPI / Administrator.
     */
    public function verify(Request $request, SpiAudit $audit): RedirectResponse
    {
        $user = Auth::user();
        if (!self::canVerify($user)) {
            abort(403, 'Hanya SPI atau Administrator yang berhak melakukan verifikasi Audit SPI.');
        }

        $validated = $request->validate([
            'status_verifikasi' => ['required', Rule::in(array_keys(SpiAudit::STATUS_LABELS))],
            'catatan_revisi' => ['nullable', 'string'],
        ]);

        $newStatus = $validated['status_verifikasi'];
        $catatan = trim((string) ($validated['catatan_revisi'] ?? ''));

        if ($newStatus === SpiAudit::STATUS_REVISI && $catatan === '') {
            return back()->with('error', 'Catatan revisi wajib diisi saat mengembalikan temuan untuk revisi.');
        }

        $audit->update([
            'status_verifikasi' => $newStatus,
            'catatan_revisi' => $newStatus === SpiAudit::STATUS_TERPENUHI ? null : ($catatan !== '' ? $catatan : $audit->catatan_revisi),
            'verified_by' => $user->id,
            'verified_at' => now(),
        ]);

        return back()->with('success', 'Status verifikasi Audit SPI berhasil diperbarui menjadi ' . $audit->statusLabel() . '.');
    }

    /**
     * Preview / Unduh dokumen bukti Audit SPI secara privat dengan isolasi ketat antar unit.
     */
    public function viewAttachment(SpiAttachment $attachment): BinaryFileResponse|StreamedResponse
    {
        $user = Auth::user();
        $audit = $attachment->audit;

        if (!$audit || !$this->canAccessAudit($user, $audit)) {
            abort(403, 'Anda tidak berhak mengakses dokumen bukti unit lain.');
        }

        if (!Storage::disk('local')->exists($attachment->file_path)) {
            abort(404, 'File bukti tidak ditemukan di server.');
        }

        $safeName = str_replace(['"', "\r", "\n"], '', $attachment->file_name);

        if (request()->query('download') == '1') {
            return Storage::disk('local')->download($attachment->file_path, $safeName);
        }

        $path = Storage::disk('local')->path($attachment->file_path);
        $mime = mime_content_type($path) ?: 'application/octet-stream';

        return response()->file($path, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $safeName . '"',
        ]);
    }

    public function destroyAttachment(SpiAttachment $attachment): RedirectResponse
    {
        $user = Auth::user();
        $audit = $attachment->audit;
        $canManage = self::canManageAttachments($user);

        if (!$audit) {
            abort(404);
        }

        if (!$canManage) {
            PeriodeLockService::abortIfLocked((int) $audit->tahun, $audit->tanggal_audit ? (int) $audit->tanggal_audit->month : null, $user);
        }
        if (!$canManage && (!$user->hasUnit((int) $audit->unit_id) || !$audit->unitBisaKelolaBukti())) {
            abort(403, 'Penghapusan dokumen bukti terkunci karena status temuan sudah diverifikasi atau bukan milik unit Anda.');
        }

        $filePath = $attachment->file_path;
        $revertedStatusLabel = null;

        DB::transaction(function () use ($attachment, $audit, &$revertedStatusLabel) {
            $attachment->delete();

            // Jika seluruh file bukti dihapus saat status Menunggu Verifikasi, kembalikan otomatis ke Revisi / Belum Upload
            if ($audit->status_verifikasi === SpiAudit::STATUS_MENUNGGU && $audit->attachments()->count() === 0) {
                $nextStatus = trim((string) $audit->catatan_revisi) !== ''
                    ? SpiAudit::STATUS_REVISI
                    : SpiAudit::STATUS_BELUM_UPLOAD;
                $audit->update(['status_verifikasi' => $nextStatus]);
                $revertedStatusLabel = $audit->statusLabel();
            }
        });

        if ($filePath && Storage::disk('local')->exists($filePath)) {
            Storage::disk('local')->delete($filePath);
        }

        $message = $revertedStatusLabel
            ? "Dokumen bukti berhasil dihapus. Status otomatis dikembalikan menjadi {$revertedStatusLabel}."
            : 'Dokumen bukti berhasil dihapus.';

        return back()->with('success', $message);
    }

    /**
     * Export PDF Rekap & Daftar Temuan Audit SPI per Triwulan / Tahun.
     */
    public function exportPdf(Request $request): Response
    {
        $user = Auth::user();
        $isOversight = self::isOversight($user);

        $tahun = $request->filled('tahun') ? (int) $request->input('tahun') : (int) now()->year;
        $rawQuarter = strtoupper((string) $request->input('quarter', ''));
        $quarter = in_array($rawQuarter, SpiAudit::QUARTERS, true) ? $rawQuarter : '';
        $unitId = null;
        if ($request->filled('unit_id')) {
            $reqUid = (int) $request->input('unit_id');
            if ($isOversight || $user->hasUnit($reqUid)) {
                $unitId = $reqUid;
            } else {
                abort(403, 'Anda tidak berhak mencetak temuan Audit SPI unit lain.');
            }
        }
        $auditId = $request->filled('audit_id') ? (int) $request->input('audit_id') : null;

        if ($auditId) {
            $single = SpiAudit::findOrFail($auditId);
            if (!$this->canAccessAudit($user, $single)) {
                abort(403, 'Anda tidak berhak mencetak temuan Audit SPI unit lain.');
            }
        }

        $audits = SpiAudit::query()
            ->with(['unit', 'attachments', 'verifier'])
            ->when($auditId, fn ($qb) => $qb->where('id', $auditId))
            ->when(!$auditId, fn ($qb) => $qb->where('tahun', $tahun))
            ->when(!$isOversight, fn ($qb) => $qb->whereIn('unit_id', $user->unitIds()))
            ->when(!$auditId && $quarter !== '', fn ($qb) => $qb->where('quarter', $quarter))
            ->when(!$auditId && $unitId, fn ($qb) => $qb->where('unit_id', $unitId))
            ->orderBy('quarter')
            ->orderBy('unit_id')
            ->orderBy('id')
            ->get();

        $total = $audits->count();
        $terpenuhi = $audits->where('status_verifikasi', SpiAudit::STATUS_TERPENUHI)->count();
        $persen = $total > 0 ? (int) round(($terpenuhi / $total) * 100) : 0;

        $unitRecap = $audits->groupBy('unit_id')->map(function ($items) {
            $tot = $items->count();
            $ter = $items->where('status_verifikasi', SpiAudit::STATUS_TERPENUHI)->count();

            return [
                'nama_unit' => $items->first()->unit?->nama_unit ?? '-',
                'total' => $tot,
                'terpenuhi' => $ter,
                'persen' => $tot > 0 ? (int) round(($ter / $tot) * 100) : 0,
            ];
        })->sortBy('nama_unit')->values()->all();

        $logoPath = public_path('assets/logo/logo-azraa.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        if ($auditId && $audits->first()) {
            $unitName = $audits->first()->unit?->nama_unit ?? '-';
        } elseif ($unitId) {
            $unitName = tbl_unit::find($unitId)?->nama_unit ?? 'Semua Unit';
        } elseif ($isOversight) {
            $unitName = 'Seluruh Unit';
        } elseif ($user->hasMultipleUnits()) {
            $unitsMap = MasterCacheService::unitsById();
            $managedNames = array_values(array_filter(array_map(
                fn (int $uid) => (string) ($unitsMap[$uid]['nama_unit'] ?? ''),
                $user->unitIds()
            )));
            $unitName = !empty($managedNames)
                ? 'Semua Unit Binaan (' . implode(', ', $managedNames) . ')'
                : ($user->unit?->nama_unit ?? '-');
        } else {
            $unitName = $user->unit?->nama_unit ?? '-';
        }

        $pdf = Pdf::loadView('menu.ExportPdf.audit-spi', [
            'audits' => $audits,
            'unitRecap' => $unitRecap,
            'isSingle' => (bool) $auditId,
            'tahun' => $tahun,
            'quarter' => $quarter,
            'quarterLabel' => $quarter !== '' ? "Triwulan {$quarter}" : 'Semua Triwulan (Q1–Q4)',
            'unitName' => $unitName,
            'total' => $total,
            'terpenuhi' => $terpenuhi,
            'persen' => $persen,
            'logoBase64' => $logoBase64,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('A4', 'landscape');

        $slug = $auditId ? "Audit_SPI_{$auditId}_{$tahun}" : ('Laporan_Audit_SPI_' . ($quarter ?: 'All') . "_{$tahun}");

        return $pdf->stream("{$slug}.pdf");
    }
}
