<?php

namespace App\Http\Controllers;

use App\Models\tbl_kamus_indikator;
use App\Models\tbl_periode;
use App\Models\tbl_unit;
use App\Services\PeriodeLockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PeriodeController extends Controller
{
    /**
     * Pastikan hanya Komite Mutu / Admin (unit_id 1, 2) yang dapat mengakses Manajemen Periode.
     */
    protected function ensureAdminMutu(): void
    {
        $user = Auth::user();
        if (!$user || !$user->hasPermission('cap_indikator_semua_unit')) {
            abort(403, 'Akses Manajemen Periode hanya diperbolehkan untuk Komite Mutu / Admin.');
        }
    }

    /**
     * Sinkronkan status global tbl_indikator & tbl_spm berdasarkan periode aktif saat ini,
     * tanpa mengubah histori status di tbl_indikator_periode / tbl_spm_periode tahun lainnya.
     */
    protected function syncActiveStatusesForPeriode(int $periodeId): void
    {
        $now = now();

        // 1. Sinkronkan Indikator Mutu
        DB::table('tbl_indikator')->update([
            'status_indikator' => 'non-aktif',
            'updated_at' => $now,
        ]);

        $indikatorAktif = DB::table('tbl_indikator_periode')
            ->where('periode_id', $periodeId)
            ->where('status', 'aktif')
            ->pluck('indikator_id')
            ->all();

        if (!empty($indikatorAktif)) {
            DB::table('tbl_indikator')
                ->whereIn('id', $indikatorAktif)
                ->update([
                    'status_indikator' => 'aktif',
                    'updated_at' => $now,
                ]);
        }

        // 2. Sinkronkan SPM
        DB::table('tbl_spm')->update([
            'status_spm' => 'non-aktif',
            'updated_at' => $now,
        ]);

        $spmAktif = DB::table('tbl_spm_periode')
            ->where('periode_id', $periodeId)
            ->where('status', 'aktif')
            ->pluck('spm_id')
            ->all();

        if (!empty($spmAktif)) {
            DB::table('tbl_spm')
                ->whereIn('id', $spmAktif)
                ->update([
                    'status_spm' => 'aktif',
                    'updated_at' => $now,
                ]);
        }
    }

    /**
     * Tampilkan daftar periode mutu beserta ringkasan jumlah indikator & SPM aktif (100% dinamis).
     */
    public function index()
    {
        $this->ensureAdminMutu();

        // Urutkan periode Aktif di paling atas, lalu sisanya berdasarkan tahun terbaru
        $periodes = DB::table('tbl_periode')
            ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END ASC")
            ->orderBy('tahun', 'desc')
            ->orderBy('tanggal_mulai', 'desc')
            ->get();

        // Hitung indikator aktif HANYA yang memiliki induk valid di tbl_indikator (mengecualikan baris orphan pivot)
        $indikatorCounts = DB::table('tbl_indikator_periode as ip')
            ->join('tbl_indikator as i', 'i.id', '=', 'ip.indikator_id')
            ->where('ip.status', 'aktif')
            ->select('ip.periode_id', DB::raw('COUNT(DISTINCT ip.indikator_id) as total'))
            ->groupBy('ip.periode_id')
            ->pluck('total', 'periode_id');

        // Hitung SPM aktif HANYA yang memiliki induk valid di tbl_spm
        $spmCounts = DB::table('tbl_spm_periode as sp')
            ->join('tbl_spm as s', 's.id', '=', 'sp.spm_id')
            ->where('sp.status', 'aktif')
            ->select('sp.periode_id', DB::raw('COUNT(DISTINCT sp.spm_id) as total'))
            ->groupBy('sp.periode_id')
            ->pluck('total', 'periode_id');

        // Deteksi tahun yang sudah memiliki transaksi laporan (indikator / SPM / IKP) dalam 1 query agregat per tabel
        $txYears = [];
        foreach (
            DB::table('tbl_laporan_dan_analis')
                ->selectRaw('DISTINCT EXTRACT(YEAR FROM tanggal_laporan)::int AS tahun')
                ->pluck('tahun') as $y
        ) {
            if ($y) {
                $txYears[(int) $y] = true;
            }
        }
        foreach (
            DB::table('tbl_spm_laporan_dan_analis')
                ->selectRaw('DISTINCT EXTRACT(YEAR FROM tanggal_laporan)::int AS tahun')
                ->pluck('tahun') as $y
        ) {
            if ($y) {
                $txYears[(int) $y] = true;
            }
        }
        if (Schema::hasTable('tbl_ikp')) {
            foreach (
                DB::table('tbl_ikp')
                    ->whereNotNull('tgl_waktu_insiden')
                    ->selectRaw('DISTINCT EXTRACT(YEAR FROM tgl_waktu_insiden)::int AS tahun')
                    ->pluck('tahun') as $y
            ) {
                if ($y) {
                    $txYears[(int) $y] = true;
                }
            }
        }

        $closingsByPeriode = [];
        if (Schema::hasTable('tbl_periode_closing')) {
            $closingRows = DB::table('tbl_periode_closing as c')
                ->leftJoin('users as cu', 'cu.id', '=', 'c.closed_by')
                ->leftJoin('users as ru', 'ru.id', '=', 'c.reopened_by')
                ->select(
                    'c.periode_id',
                    'c.bulan',
                    'c.is_closed',
                    'c.closed_at',
                    'c.reopened_at',
                    'c.catatan',
                    'cu.nama_lengkap as closed_by_name',
                    'ru.nama_lengkap as reopened_by_name'
                )
                ->get();
            foreach ($closingRows as $cr) {
                $closingsByPeriode[(int) $cr->periode_id][(int) $cr->bulan] = [
                    'is_closed' => (bool) $cr->is_closed,
                    'closed_at' => $cr->closed_at ? \Carbon\Carbon::parse($cr->closed_at)->format('d/m/Y H:i') : null,
                    'closed_by_name' => $cr->closed_by_name,
                    'reopened_at' => $cr->reopened_at ? \Carbon\Carbon::parse($cr->reopened_at)->format('d/m/Y H:i') : null,
                    'reopened_by_name' => $cr->reopened_by_name,
                    'catatan' => $cr->catatan ?? '',
                ];
            }
        }

        foreach ($periodes as $p) {
            $p->indikator_aktif_count = (int) ($indikatorCounts[$p->id] ?? 0);
            $p->spm_aktif_count = (int) ($spmCounts[$p->id] ?? 0);
            $pClosings = $closingsByPeriode[(int) $p->id] ?? [];
            $p->closed_months_count = collect($pClosings)->where('is_closed', true)->count();
            $p->closings_map = $pClosings;
            $p->has_transactions = !empty($txYears[(int) $p->tahun]);
            $p->can_closing = ($p->status === 'aktif') || $p->has_transactions || ($p->closed_months_count > 0);
            $p->can_delete = ($p->status !== 'aktif')
                && $p->indikator_aktif_count === 0
                && $p->spm_aktif_count === 0
                && !$p->has_transactions
                && ($p->closed_months_count === 0);
        }

        $namaBulan = PeriodeLockService::NAMA_BULAN;

        return view('menu.PeriodeMutu.index', compact('periodes', 'namaBulan'));
    }

    /**
     * Form tambah periode
     */
    public function create()
    {
        $this->ensureAdminMutu();

        $units = tbl_unit::orderBy('nama_unit')->get();

        return view('menu.PeriodeMutu.create', compact('units'));
    }

    /**
     * Simpan periode baru
     */
    public function store(Request $request)
    {
        $this->ensureAdminMutu();

        $request->validate([
            'nama_periode' => 'required|string|max:100',
            'tahun' => 'required|integer|min:2000',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'status_deadline' => 'required',
            'deadline' => 'nullable|integer|min:1|max:31',
            'status' => 'required|in:aktif,non-aktif',
        ]);

        if ($request->status_deadline && !$request->deadline) {
            return back()->withInput()->with('error', 'Deadline wajib diisi jika status deadline aktif.');
        }

        DB::beginTransaction();

        try {
            if ($request->status === 'aktif') {
                DB::table('tbl_periode')
                    ->where('status', 'aktif')
                    ->update([
                        'status' => 'non-aktif',
                        'updated_at' => now(),
                    ]);
            }

            $periodeId = DB::table('tbl_periode')->insertGetId([
                'nama_periode' => $request->nama_periode,
                'tahun' => $request->tahun,
                'tanggal_mulai' => $request->tanggal_mulai,
                'tanggal_selesai' => $request->tanggal_selesai,
                'deadline' => $request->status_deadline ? $request->deadline : null,
                'status_deadline' => (bool) $request->status_deadline,
                'status' => $request->status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($request->status_deadline && $request->unit_exception) {
                foreach ($request->unit_exception as $unitId) {
                    DB::table('tbl_periode_unit_deadline')->insert([
                        'periode_id' => $periodeId,
                        'unit_id' => $unitId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            if ($request->status === 'aktif') {
                $this->syncActiveStatusesForPeriode((int) $periodeId);
            }

            DB::commit();
            PeriodeLockService::clearCache();

            return redirect()
                ->route('periode-mutu.index')
                ->with('success', 'Periode mutu berhasil ditambahkan. Gunakan menu Kelola Indikator untuk menyalin atau mengatur indikator periode ini.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Gagal menyimpan data: ' . $e->getMessage());
        }
    }

    /**
     * Aktifkan periode & sinkronkan status aktif Indikator Mutu + SPM tanpa menimpa histori tahun lain.
     */
    public function setAktif($id)
    {
        $this->ensureAdminMutu();

        $periode = DB::table('tbl_periode')->where('id', $id)->first();
        if (!$periode) {
            return back()->with('error', 'Periode tidak ditemukan.');
        }

        DB::beginTransaction();

        try {
            DB::table('tbl_periode')->update([
                'status' => 'non-aktif',
                'updated_at' => now(),
            ]);

            DB::table('tbl_periode')
                ->where('id', $id)
                ->update([
                    'status' => 'aktif',
                    'updated_at' => now(),
                ]);

            $this->syncActiveStatusesForPeriode((int) $id);

            DB::commit();
            PeriodeLockService::clearCache();

            return back()->with('success', 'Periode ' . $periode->nama_periode . ' berhasil diaktifkan (Indikator Mutu & SPM disinkronkan).');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengaktifkan periode: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $this->ensureAdminMutu();

        $periode = tbl_periode::findOrFail($id);
        $units = tbl_unit::orderBy('nama_unit')->get();

        $selectedUnits = DB::table('tbl_periode_unit_deadline')
            ->where('periode_id', $id)
            ->pluck('unit_id')
            ->toArray();

        return view('menu.PeriodeMutu.edit', compact('periode', 'units', 'selectedUnits'));
    }

    public function update(Request $request, $id)
    {
        $this->ensureAdminMutu();

        $request->validate([
            'nama_periode' => 'required|string|max:100',
            'tahun' => 'required|integer|min:2000',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'status_deadline' => 'required|boolean',
            'deadline' => 'nullable|integer|min:1|max:31',
            'status' => 'required|in:aktif,non-aktif',
        ]);

        if ($request->status_deadline && !$request->deadline) {
            return back()->withInput()->with('error', 'Deadline wajib diisi jika status deadline aktif.');
        }

        DB::beginTransaction();

        try {
            if ($request->status === 'aktif') {
                DB::table('tbl_periode')
                    ->where('id', '!=', $id)
                    ->update([
                        'status' => 'non-aktif',
                        'updated_at' => now(),
                    ]);
            }

            DB::table('tbl_periode')
                ->where('id', $id)
                ->update([
                    'nama_periode' => $request->nama_periode,
                    'tahun' => $request->tahun,
                    'tanggal_mulai' => $request->tanggal_mulai,
                    'tanggal_selesai' => $request->tanggal_selesai,
                    'deadline' => $request->status_deadline ? $request->deadline : null,
                    'status_deadline' => (bool) $request->status_deadline,
                    'status' => $request->status,
                    'updated_at' => now(),
                ]);

            DB::table('tbl_periode_unit_deadline')
                ->where('periode_id', $id)
                ->delete();

            if ($request->status_deadline && $request->unit_exception) {
                foreach ($request->unit_exception as $unitId) {
                    DB::table('tbl_periode_unit_deadline')->insert([
                        'periode_id' => $id,
                        'unit_id' => $unitId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // PENTING: Jangan menimpa tbl_indikator_periode.status agar histori periode lama tetap utuh.
            // Sinkronkan status global hanya jika periode ini dijadikan aktif.
            if ($request->status === 'aktif') {
                $this->syncActiveStatusesForPeriode((int) $id);
            }

            DB::commit();
            PeriodeLockService::clearCache();

            return redirect()
                ->route('periode-mutu.index')
                ->with('success', 'Periode mutu berhasil diperbarui.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal memperbarui periode: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $this->ensureAdminMutu();

        $periode = tbl_periode::findOrFail($id);

        if ($periode->status === 'aktif') {
            return back()->with('error', 'Periode yang sedang aktif tidak dapat dihapus. Aktifkan periode lain terlebih dahulu.');
        }

        $hasIndikator = DB::table('tbl_indikator_periode')->where('periode_id', $id)->exists();
        $hasSpm = DB::table('tbl_spm_periode')->where('periode_id', $id)->exists();
        $hasLaporanIndikator = DB::table('tbl_laporan_dan_analis')
            ->whereRaw('EXTRACT(YEAR FROM tanggal_laporan) = ?', [(int) $periode->tahun])
            ->exists();
        $hasLaporanSpm = DB::table('tbl_spm_laporan_dan_analis')
            ->whereRaw('EXTRACT(YEAR FROM tanggal_laporan) = ?', [(int) $periode->tahun])
            ->exists();

        if ($hasIndikator || $hasSpm || $hasLaporanIndikator || $hasLaporanSpm) {
            return back()->with(
                'error',
                'Periode ' . $periode->nama_periode . ' tidak dapat dihapus karena sudah memiliki data indikator, SPM, atau histori laporan.'
            );
        }

        DB::table('tbl_periode_unit_deadline')->where('periode_id', $id)->delete();
        $periode->delete();
        PeriodeLockService::clearCache();

        return redirect()->route('periode-mutu.index')->with('success', 'Periode berhasil dihapus.');
    }

    /**
     * Tutup Bulan (Closing) atau Buka Kunci (Reopen) per bulan pada sebuah periode (khusus Admin / Tim Mutu).
     */
    public function toggleClosing(Request $request, $id)
    {
        $this->ensureAdminMutu();

        $periode = DB::table('tbl_periode')->where('id', $id)->first();
        if (!$periode) {
            return back()->with('error', 'Periode tidak ditemukan.');
        }

        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'action' => ['required', 'in:close,reopen'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $bulan = (int) $validated['bulan'];
        $isClosing = $validated['action'] === 'close';
        $catatan = trim((string) ($validated['catatan'] ?? ''));
        $now = now();
        $userId = Auth::id();

        $existing = DB::table('tbl_periode_closing')
            ->where('periode_id', (int) $periode->id)
            ->where('bulan', $bulan)
            ->first();

        $payload = [
            'is_closed' => $isClosing,
            'catatan' => $catatan !== '' ? $catatan : ($existing->catatan ?? null),
            'updated_at' => $now,
        ];

        if ($isClosing) {
            $payload['closed_at'] = $now;
            $payload['closed_by'] = $userId;
        } else {
            $payload['reopened_at'] = $now;
            $payload['reopened_by'] = $userId;
        }

        if ($existing) {
            DB::table('tbl_periode_closing')
                ->where('id', $existing->id)
                ->update($payload);
        } else {
            $payload['periode_id'] = (int) $periode->id;
            $payload['bulan'] = $bulan;
            $payload['created_at'] = $now;
            DB::table('tbl_periode_closing')->insert($payload);
        }

        PeriodeLockService::clearCache();

        $namaBulan = PeriodeLockService::NAMA_BULAN[$bulan] ?? "Bulan {$bulan}";
        $msg = $isClosing
            ? "Bulan {$namaBulan} {$periode->tahun} berhasil dikunci (Closing). Akun unit hanya dapat membaca data bulan ini."
            : "Kunci bulan {$namaBulan} {$periode->tahun} berhasil dibuka kembali (Reopen).";

        return back()->with('success', $msg);
    }

    /**
     * Halaman Kelola Indikator Mutu & SPM per Periode (Bulk Carry-Over & Checklist).
     */
    public function kelolaIndikator($id, Request $request)
    {
        $this->ensureAdminMutu();

        $periode = DB::table('tbl_periode')->where('id', $id)->first();
        if (!$periode) {
            return redirect()->route('periode-mutu.index')->with('error', 'Periode tidak ditemukan.');
        }

        $activeTab = $request->get('tab', 'indikator');
        if (!in_array($activeTab, ['indikator', 'spm'], true)) {
            $activeTab = 'indikator';
        }

        $otherPeriodes = DB::table('tbl_periode')
            ->where('id', '!=', $id)
            ->orderBy('tahun', 'desc')
            ->get();

        $units = DB::table('tbl_unit')->orderBy('nama_unit', 'asc')->get();

        // Daftar seluruh Master Indikator beserta status pada periode target
        $indikators = DB::table('tbl_indikator as i')
            ->leftJoin('tbl_unit as u', 'u.id', '=', 'i.unit_id')
            ->leftJoin('tbl_kamus_indikator as k', 'k.id', '=', 'i.kamus_indikator_id')
            ->leftJoin('tbl_indikator_periode as ip', function ($join) use ($id) {
                $join->on('ip.indikator_id', '=', 'i.id')
                    ->where('ip.periode_id', '=', $id);
            })
            ->select(
                'i.id',
                'i.root_indikator_id',
                'i.nama_indikator',
                'i.unit_id',
                'u.nama_unit',
                'k.kategori_indikator',
                'i.tipe_pengukuran',
                'i.target_indikator',
                'i.target_min',
                'i.target_max',
                'i.arah_target',
                'ip.status as status_di_periode'
            )
            ->orderBy('u.nama_unit', 'asc')
            ->orderBy('i.id', 'asc')
            ->get();

        // Daftar seluruh Master SPM beserta status pada periode target (tanpa duplikasi untuk multi-unit)
        $spms = DB::table('tbl_spm as s')
            ->leftJoin('tbl_unit as u', 'u.id', '=', 's.unit_id')
            ->leftJoin('tbl_spm_periode as sp', function ($join) use ($id) {
                $join->on('sp.spm_id', '=', 's.id')
                    ->where('sp.periode_id', '=', $id);
            })
            ->select(
                's.id',
                's.root_spm_id',
                's.nama_spm',
                's.unit_id',
                's.sub_unit',
                's.mode_analisa',
                'u.nama_unit',
                's.target_spm',
                's.target_min',
                's.target_max',
                's.arah_target',
                'sp.status as status_di_periode'
            )
            ->orderBy('u.nama_unit', 'asc')
            ->orderByRaw('COALESCE(s.urutan, 999999) ASC')
            ->orderBy('s.id', 'asc')
            ->get();

        $spmUnitsMap = \App\Models\Spm::unitsMapBySpmIds($spms->pluck('id')->all());
        foreach ($spms as $spmItem) {
            $uList = $spmUnitsMap[(int) $spmItem->id] ?? [];
            if (empty($uList) && $spmItem->unit_id) {
                $uList = [[
                    'id' => (int) $spmItem->unit_id,
                    'nama_unit' => (string) ($spmItem->nama_unit ?? '-'),
                    'urutan' => 0,
                ]];
            }
            $spmItem->units_list = $uList;
            $spmItem->unit_ids = array_column($uList, 'id');
            $spmItem->is_multi_unit = count($uList) > 1;
            $spmItem->unit_label = !empty($uList) ? implode(', ', array_column($uList, 'nama_unit')) : ($spmItem->nama_unit ?? '-');
        }

        // Daftar lengkap 6 kategori indikator baku sesuai urutan hierarki tampilan sistem
        $kategoriList = collect([
            'Nasional',
            'Prioritas RS',
            'Prioritas Unit',
            'Mutu Kontrak Klinis',
            'Mutu Kontrak Manajemen',
            'Mutu Unit',
        ]);

        $indikatorAktifCount = $indikators->where('status_di_periode', 'aktif')->count();
        $spmAktifCount = $spms->where('status_di_periode', 'aktif')->count();

        return view('menu.PeriodeMutu.kelola-indikator', compact(
            'periode',
            'activeTab',
            'otherPeriodes',
            'units',
            'kategoriList',
            'indikators',
            'spms',
            'indikatorAktifCount',
            'spmAktifCount'
        ));
    }

    /**
     * Simpan checklist aktivasi Indikator Mutu atau SPM untuk periode tertentu.
     */
    public function syncIndikator($id, Request $request)
    {
        $this->ensureAdminMutu();

        $periode = DB::table('tbl_periode')->where('id', $id)->first();
        if (!$periode) {
            return redirect()->route('periode-mutu.index')->with('error', 'Periode tidak ditemukan.');
        }

        $request->validate([
            'target_type' => 'required|in:indikator,spm',
            'selected_ids' => 'nullable|array',
            'selected_ids.*' => 'integer',
        ]);

        $targetType = $request->input('target_type');
        $selectedIds = array_values(array_unique(array_map('intval', $request->input('selected_ids', []))));
        $now = now();

        DB::beginTransaction();

        try {
            if ($targetType === 'indikator') {
                $existingRows = DB::table('tbl_indikator_periode')
                    ->where('periode_id', $id)
                    ->pluck('status', 'indikator_id')
                    ->all();

                // Nonaktifkan yang sebelumnya terdaftar di periode ini tapi sekarang tidak dicentang
                $toDeactivate = array_diff(array_keys($existingRows), $selectedIds);
                if (!empty($toDeactivate)) {
                    DB::table('tbl_indikator_periode')
                        ->where('periode_id', $id)
                        ->whereIn('indikator_id', $toDeactivate)
                        ->update(['status' => 'non-aktif', 'updated_at' => $now]);
                }

                // Aktifkan atau insert yang dicentang
                foreach ($selectedIds as $indikatorId) {
                    if (array_key_exists($indikatorId, $existingRows)) {
                        if ($existingRows[$indikatorId] !== 'aktif') {
                            DB::table('tbl_indikator_periode')
                                ->where('periode_id', $id)
                                ->where('indikator_id', $indikatorId)
                                ->update(['status' => 'aktif', 'updated_at' => $now]);
                        }
                    } else {
                        DB::table('tbl_indikator_periode')->insert([
                            'indikator_id' => $indikatorId,
                            'periode_id' => $id,
                            'status' => 'aktif',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            } else {
                $existingRows = DB::table('tbl_spm_periode')
                    ->where('periode_id', $id)
                    ->pluck('status', 'spm_id')
                    ->all();

                $toDeactivate = array_diff(array_keys($existingRows), $selectedIds);
                if (!empty($toDeactivate)) {
                    DB::table('tbl_spm_periode')
                        ->where('periode_id', $id)
                        ->whereIn('spm_id', $toDeactivate)
                        ->update(['status' => 'non-aktif', 'updated_at' => $now]);
                }

                foreach ($selectedIds as $spmId) {
                    if (array_key_exists($spmId, $existingRows)) {
                        if ($existingRows[$spmId] !== 'aktif') {
                            DB::table('tbl_spm_periode')
                                ->where('periode_id', $id)
                                ->where('spm_id', $spmId)
                                ->update(['status' => 'aktif', 'updated_at' => $now]);
                        }
                    } else {
                        DB::table('tbl_spm_periode')->insert([
                            'spm_id' => $spmId,
                            'periode_id' => $id,
                            'status' => 'aktif',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            }

            if ($periode->status === 'aktif') {
                $this->syncActiveStatusesForPeriode((int) $id);
                Cache::forget('periode_aktif');
            }

            DB::commit();

            $label = $targetType === 'indikator' ? 'Indikator Mutu' : 'SPM';

            return redirect()
                ->route('periode-mutu.kelola-indikator', ['id' => $id, 'tab' => $targetType])
                ->with('success', count($selectedIds) . ' ' . $label . ' aktif berhasil disimpan untuk periode ' . $periode->nama_periode . '.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan pengaturan periode: ' . $e->getMessage());
        }
    }

    /**
     * Bulk Carry-Over: salin seluruh Indikator Mutu dan/atau SPM aktif dari periode sebelumnya.
     */
    public function copyFromPeriode($id, Request $request)
    {
        $this->ensureAdminMutu();

        $targetPeriode = DB::table('tbl_periode')->where('id', $id)->first();
        if (!$targetPeriode) {
            return redirect()->route('periode-mutu.index')->with('error', 'Periode tujuan tidak ditemukan.');
        }

        $request->validate([
            'source_periode_id' => 'required|integer|exists:tbl_periode,id|different:target_periode_id',
            'include_indikator' => 'nullable|boolean',
            'include_spm' => 'nullable|boolean',
        ]);

        $sourceId = (int) $request->input('source_periode_id');
        if ($sourceId === (int) $id) {
            return back()->with('error', 'Periode sumber tidak boleh sama dengan periode tujuan.');
        }

        $includeIndikator = $request->boolean('include_indikator', true);
        $includeSpm = $request->boolean('include_spm', true);

        if (!$includeIndikator && !$includeSpm) {
            return back()->with('error', 'Pilih minimal satu jenis data (Indikator Mutu atau SPM) untuk disalin.');
        }

        $sourcePeriode = DB::table('tbl_periode')->where('id', $sourceId)->first();
        $now = now();
        $copiedIndikator = 0;
        $copiedSpm = 0;

        DB::beginTransaction();

        try {
            if ($includeIndikator) {
                $sourceIndikatorIds = DB::table('tbl_indikator_periode')
                    ->where('periode_id', $sourceId)
                    ->where('status', 'aktif')
                    ->pluck('indikator_id')
                    ->all();

                $existingTarget = DB::table('tbl_indikator_periode')
                    ->where('periode_id', $id)
                    ->pluck('status', 'indikator_id')
                    ->all();

                foreach ($sourceIndikatorIds as $indikatorId) {
                    if (array_key_exists($indikatorId, $existingTarget)) {
                        if ($existingTarget[$indikatorId] !== 'aktif') {
                            DB::table('tbl_indikator_periode')
                                ->where('periode_id', $id)
                                ->where('indikator_id', $indikatorId)
                                ->update(['status' => 'aktif', 'updated_at' => $now]);
                            $copiedIndikator++;
                        }
                    } else {
                        DB::table('tbl_indikator_periode')->insert([
                            'indikator_id' => $indikatorId,
                            'periode_id' => $id,
                            'status' => 'aktif',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                        $copiedIndikator++;
                    }
                }
            }

            if ($includeSpm) {
                $sourceSpmIds = DB::table('tbl_spm_periode')
                    ->where('periode_id', $sourceId)
                    ->where('status', 'aktif')
                    ->pluck('spm_id')
                    ->all();

                $existingTargetSpm = DB::table('tbl_spm_periode')
                    ->where('periode_id', $id)
                    ->pluck('status', 'spm_id')
                    ->all();

                foreach ($sourceSpmIds as $spmId) {
                    if (array_key_exists($spmId, $existingTargetSpm)) {
                        if ($existingTargetSpm[$spmId] !== 'aktif') {
                            DB::table('tbl_spm_periode')
                                ->where('periode_id', $id)
                                ->where('spm_id', $spmId)
                                ->update(['status' => 'aktif', 'updated_at' => $now]);
                            $copiedSpm++;
                        }
                    } else {
                        DB::table('tbl_spm_periode')->insert([
                            'spm_id' => $spmId,
                            'periode_id' => $id,
                            'status' => 'aktif',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                        $copiedSpm++;
                    }
                }
            }

            if ($targetPeriode->status === 'aktif') {
                $this->syncActiveStatusesForPeriode((int) $id);
                Cache::forget('periode_aktif');
            }

            DB::commit();

            return redirect()
                ->route('periode-mutu.kelola-indikator', ['id' => $id])
                ->with(
                    'success',
                    'Berhasil menyalin dari ' . $sourcePeriode->nama_periode . ': '
                    . $copiedIndikator . ' Indikator Mutu dan ' . $copiedSpm . ' SPM diaktifkan untuk periode ' . $targetPeriode->nama_periode . '.'
                );
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyalin indikator dari periode sebelumnya: ' . $e->getMessage());
        }
    }
}
