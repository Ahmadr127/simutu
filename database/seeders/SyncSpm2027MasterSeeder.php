<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder idempoten pembaruan Master SPM khusus Periode 2027 (100% Freeze Periode 2026 — Pure CoW):
 *  - DILARANG mengubah unit_id, sub_unit, tbl_spm_unit, mode_analisa, urutan, maupun tbl_spm_periode (2026)
 *    milik indikator asli 2026 (#1-#105).
 *  - Seluruh perubahan 2027 dilakukan lewat baris versi Copy-on-Write (root_spm_id = induk.id) yang aktif
 *    HANYA pada tbl_spm_periode Periode 2027, sekaligus melepas (DELETE) baris induk dari tbl_spm_periode
 *    Periode 2027 (selaras perilaku MasterSpmController::update()) agar tidak ada baris dobel / Non-Aktif:
 *      1. 23 indikator migrasi unit (#77-#94, #101-#105): unit & sub_unit tujuan 2027
 *         (#101-#103 -> #27 Kamar Operasi dan CSSD sub_unit='CSSD'; #104-#105 -> #4 sub_unit='Laundry';
 *         #77 BOD -> tepat 1 CoW di #4 Rumah Tangga & K3RS sub_unit='Kesehatan lingkungan').
 *      2. 2 indikator multi-unit ICU + NICU & PICU (#50 & #51): 2 CoW dengan tbl_spm_unit=[#17,#22]
 *         dan mode_analisa='per_unit', unit_id primer tetap sama seperti induk.
 *      3. BBLR (#45 -> CoW #107 di #22 NICU & PICU, sub_unit='Kamar Bersalin').
 *      4. 4 SPM Jiwa baru (#115-#118) + 2 CoW Rawat inap TB (#29 & #31) dengan urutan=31 (dibuat setelah
 *         4 SPM Jiwa) sehingga urutan 2026 #1-#105 100% utuh (urutan 1..105 tidak disentuh sama sekali)
 *         dan urutan Rawat inap 2027 tampil tepat 1-17 (pos 11=#30 DOTS, 12-15=4 Jiwa, 16=CoW#29, 17=CoW#31).
 *
 * Aman dijalankan di lokal maupun server produksi, serta 100% idempoten.
 */
class SyncSpm2027MasterSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $periode2027 = DB::table('tbl_periode')->where('tahun', 2027)->orderBy('id')->first();
        if (!$periode2027) {
            $p2027Id = (int) DB::table('tbl_periode')->insertGetId([
                'nama_periode'    => 'Periode Mutu 2027',
                'tahun'           => 2027,
                'tanggal_mulai'   => '2027-01-01',
                'tanggal_selesai' => '2027-12-31',
                'deadline'        => null,
                'status_deadline' => false,
                'status'          => 'non-aktif',
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        } else {
            $p2027Id = (int) $periode2027->id;
        }

        // Resolve unit tujuan, unit intensif, & sumber teks sub_unit langsung dari tbl_unit
        $unitRtK3       = $this->resolveUnit(['Rumah Tangga & K3RS']);
        $unitMutu       = $this->resolveUnit(['Mutu']);
        $unitSdm        = $this->resolveUnit(['SDM']);
        $unitAkuntansi  = $this->resolveUnit(['Akuntansi & Pajak', 'Akuntansi']);
        $unitKeuangan   = $this->resolveUnit(['Keuangan']);
        $unitOkCssd     = $this->resolveUnit(['Kamar Operasi dan CSSD'], 27);
        $unitRawatInap  = $this->resolveUnit(['Rawat inap']);
        $unitIcu        = $this->resolveUnit(['ICU']);
        $unitNicuPicu   = $this->resolveUnit(['NICU & PICU']);

        $unitSrcKesling = $this->resolveUnit(['Kesehatan lingkungan']);
        $unitSrcAdmin   = $this->resolveUnit(['Administrator']);
        $unitSrcTransp  = $this->resolveUnit(['Transportasi & kurir']);
        $unitSrcLaundry = $this->resolveUnit(['Laundry']);

        $subKesling = (string) $unitSrcKesling->nama_unit;
        $subAdmin   = (string) $unitSrcAdmin->nama_unit;
        $subTransp  = (string) $unitSrcTransp->nama_unit;
        $subLaundry = (string) $unitSrcLaundry->nama_unit;
        $subCssd    = 'CSSD';
        $subKb      = 'Kamar Bersalin';

        $stats = [
            'jiwa_created'         => 0,
            'jiwa_updated'         => 0,
            'cow_created'          => 0,
            'cow_updated'          => 0,
            'parent_2027_detached' => 0,
            'periode2027_linked'   => 0,
            'spm_unit_inserted'    => 0,
        ];

        DB::transaction(function () use (
            $p2027Id,
            $unitRtK3,
            $unitMutu,
            $unitSdm,
            $unitAkuntansi,
            $unitKeuangan,
            $unitOkCssd,
            $unitRawatInap,
            $unitIcu,
            $unitNicuPicu,
            $subKesling,
            $subAdmin,
            $subTransp,
            $subLaundry,
            $subCssd,
            $subKb,
            $now,
            &$stats
        ) {
            // =====================================================================
            // BAGIAN 1 — 4 SPM JIWA BARU (RAWAT INAP, URUTAN=31, KHUSUS 2027)
            // Dibuat SEBELUM CoW #29 & #31 agar id(Jiwa 1..4) < id(CoW#29) < id(CoW#31)
            // sehingga ORDER BY COALESCE(urutan, 999999) ASC, id ASC menghasilkan posisi 12-15 lalu 16-17!
            // =====================================================================
            $rawatInapId = (int) $unitRawatInap->id;

            $jiwaSpecs = [
                [
                    'nama_spm'    => 'Ketersediaan pelayanan rawat di rumah sakit yang memberikan pelayanan jiwa',
                    'target_spm'  => 100,
                    'arah_target' => 'lebih_besar',
                    'keterangan'  => 'Minimal 4 jenis: NAPZA, Gangguan Psikotik, Gangguan Neurotik, Gangguan Organik',
                    'urutan'      => 31, // pos 12
                ],
                [
                    'nama_spm'    => 'Tidak adanya Kematian Pasien gangguan jiwa karena bunuh diri',
                    'target_spm'  => 100,
                    'arah_target' => 'lebih_besar',
                    'keterangan'  => null,
                    'urutan'      => 31, // pos 13
                ],
                [
                    'nama_spm'    => 'Kejadian (re-admission) pasien gangguan jiwa tidak kembali dalam perawatan dalam waktu ≤ 1 bulan',
                    'target_spm'  => 100,
                    'arah_target' => 'lebih_besar',
                    'keterangan'  => null,
                    'urutan'      => 31, // pos 14
                ],
                [
                    'nama_spm'    => 'Lama hari perawatan pasien gangguan jiwa (≤ 6 minggu)',
                    'target_spm'  => 100,
                    'arah_target' => 'lebih_besar',
                    'keterangan'  => null,
                    'urutan'      => 31, // pos 15
                ],
            ];

            foreach ($jiwaSpecs as $spec) {
                $existing = DB::table('tbl_spm')
                    ->whereNull('root_spm_id')
                    ->where('unit_id', $rawatInapId)
                    ->whereRaw('LOWER(TRIM(nama_spm)) = ?', [mb_strtolower(trim($spec['nama_spm']))])
                    ->orderBy('id')
                    ->first();

                if (!$existing) {
                    $spmId = (int) DB::table('tbl_spm')->insertGetId([
                        'nama_spm'     => $spec['nama_spm'],
                        'unit_id'      => $rawatInapId,
                        'sub_unit'     => null,
                        'mode_analisa' => 'gabungan',
                        'target_spm'   => $spec['target_spm'],
                        'arah_target'  => $spec['arah_target'],
                        'target_min'   => null,
                        'target_max'   => null,
                        'status_spm'   => 'aktif',
                        'keterangan'   => $spec['keterangan'],
                        'urutan'       => $spec['urutan'],
                        'root_spm_id'  => null,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]);
                    $stats['jiwa_created']++;
                } else {
                    $spmId = (int) $existing->id;
                    $upd = [];
                    if ((int) $existing->urutan !== (int) $spec['urutan']) {
                        $upd['urutan'] = $spec['urutan'];
                    }
                    if ($spec['keterangan'] !== null && ($existing->keterangan ?? null) !== $spec['keterangan']) {
                        $upd['keterangan'] = $spec['keterangan'];
                    }
                    if (($existing->mode_analisa ?? 'gabungan') !== 'gabungan') {
                        $upd['mode_analisa'] = 'gabungan';
                    }
                    if (($existing->status_spm ?? '') !== 'aktif') {
                        $upd['status_spm'] = 'aktif';
                    }
                    if (!empty($upd)) {
                        $upd['updated_at'] = $now;
                        DB::table('tbl_spm')->where('id', $spmId)->update($upd);
                        $stats['jiwa_updated']++;
                    }
                }

                if ($this->ensureSpmUnitExists($spmId, $rawatInapId, 0, $now)) {
                    $stats['spm_unit_inserted']++;
                }
                if ($this->ensurePeriode2027Active($spmId, $p2027Id, $now)) {
                    $stats['periode2027_linked']++;
                }
            }

            // =====================================================================
            // BAGIAN 2 — 2 CoW RAWAT INAP TB (#29 & #31) UNTUK POSISI 16 & 17 DI 2027
            // Induk #29 & #31 tetap 100% utuh (urutan 29 & 31) di Periode 2026!
            // =====================================================================
            $riCowReorderSpecs = [
                'Penegakan diagnosis TB melalui pemeriksaan mikroskopis TB (RI)', // pos 16 (urutan=31, id > 4 Jiwa)
                'Terlaksananya kegiatan pencatatan dan pelaporan TB di RS (RI)',  // pos 17 (urutan=31, id > CoW#29)
            ];

            foreach ($riCowReorderSpecs as $namaTb) {
                $this->syncCowVersionFor2027(
                    namaSpm: $namaTb,
                    primaryUnitId: $rawatInapId,
                    pivotUnitIds: [$rawatInapId],
                    subUnit: null,
                    modeAnalisa: 'gabungan',
                    overrideUrutan: 31,
                    p2027Id: $p2027Id,
                    now: $now,
                    stats: $stats
                );
            }

            // =====================================================================
            // BAGIAN 3 — 23 INDIKATOR MIGRASI UNIT (#77-#94, #101-#105) VIA PURE CoW
            // Induk #77-#94 & #101-#105 TIDAK disentuh sama sekali (utuh 100% di 2026)!
            // =====================================================================
            $migrationSpecs = [
                // 5 Indikator Kesling (termasuk BOD #77) -> Rumah Tangga & K3RS
                ['Baku mutu limbah cair (BOD < 30 mg/l)', (int) $unitRtK3->id, $subKesling],
                ['Baku mutu limbah cair (COD < 100 mg/l)', (int) $unitRtK3->id, $subKesling],
                ['Baku mutu limbah cair (TSS < 30 mg/l)', (int) $unitRtK3->id, $subKesling],
                ['Baku mutu limbah cair (pH 6-9)', (int) $unitRtK3->id, $subKesling],
                ['Pengelolaan limbah padat infeksius sesuai aturan', (int) $unitRtK3->id, $subKesling],

                // 2 Indikator -> Mutu (sub_unit = Administrator)
                ['Tindak lanjut penyelesaian hasil pertemuan direksi', (int) $unitMutu->id, $subAdmin],
                ['Kelengkapan laporan akuntabilitas kinerja', (int) $unitMutu->id, $subAdmin],

                // 3 Indikator -> SDM (sub_unit = Administrator)
                ['Ketepatan waktu pengusulan kenaikan pangkat', (int) $unitSdm->id, $subAdmin],
                ['Ketepatan Waktu pengurusan gaji berkala', (int) $unitSdm->id, $subAdmin],
                ['Karyawan yang mendapat pelatihan minimal 20 jam setahun', (int) $unitSdm->id, $subAdmin],

                // 2 Indikator -> Akuntansi (& Pajak) (sub_unit = Administrator)
                ['Cost recovery', (int) $unitAkuntansi->id, $subAdmin],
                ['Ketepatan waktu penyusunan laporan keuangan', (int) $unitAkuntansi->id, $subAdmin],

                // 2 Indikator -> Keuangan (sub_unit = Administrator)
                ['Kecepatan waktu pemberian informasi tagihan RI (≤ 2 jam)', (int) $unitKeuangan->id, $subAdmin],
                ['Ketepatan waktu pemberian imbalan (insentif)', (int) $unitKeuangan->id, $subAdmin],

                // 4 Indikator -> Rumah Tangga & K3RS (sub_unit = Transportasi & kurir)
                ['Waktu pelayanan ambulance/Kereta jenazah (24 Jam)', (int) $unitRtK3->id, $subTransp],
                ['Kecepatan pelayanan ambulance di RS < 30 Menit', (int) $unitRtK3->id, $subTransp],
                ['Response time pelayanan ambulance oleh masyarakat', (int) $unitRtK3->id, $subTransp],
                ['Waktu tanggap pelayanan pemulasaraan jenazah (≤ 2 jam)', (int) $unitRtK3->id, $subTransp],

                // 3 Indikator Sterilisasi -> Kamar Operasi dan CSSD (#27) (sub_unit = CSSD)
                ['Tidak Adanya Kerusakan Kemasan Setelah Post Sterilisasi', (int) $unitOkCssd->id, $subCssd],
                ['Kepatuhan Pengisian Formulir Permintaan Sterilisasi', (int) $unitOkCssd->id, $subCssd],
                ['Ketepatan Kemasan Alat Medis Sesuai Perubahan Warna Indikator', (int) $unitOkCssd->id, $subCssd],

                // 2 Indikator Linen -> Rumah Tangga & K3RS (sub_unit = Laundry)
                ['Tidak adanya noda Linen setelah dilakukan pencucian', (int) $unitRtK3->id, $subLaundry],
                ['Tidak Adanya Linen Yang Tertinggal Saat Serah Terima', (int) $unitRtK3->id, $subLaundry],
            ];

            foreach ($migrationSpecs as [$namaSpm, $targetUnitId, $subUnitExact]) {
                $this->syncCowVersionFor2027(
                    namaSpm: $namaSpm,
                    primaryUnitId: $targetUnitId,
                    pivotUnitIds: [$targetUnitId],
                    subUnit: $subUnitExact,
                    modeAnalisa: 'gabungan',
                    overrideUrutan: null,
                    p2027Id: $p2027Id,
                    now: $now,
                    stats: $stats
                );
            }

            // =====================================================================
            // BAGIAN 4 — 2 INDIKATOR MULTI-UNIT ICU + NICU & PICU (#50 & #51) VIA CoW
            // Induk #50 (ICU) & #51 (NICU & PICU) tetap 100% single-unit di Periode 2026!
            // =====================================================================
            $this->syncCowVersionFor2027(
                namaSpm: 'Rata-rata pasien yang kembali ke perawatan intensif < 72 jam',
                primaryUnitId: (int) $unitIcu->id,
                pivotUnitIds: [(int) $unitIcu->id, (int) $unitNicuPicu->id],
                subUnit: null,
                modeAnalisa: 'per_unit',
                overrideUrutan: null,
                p2027Id: $p2027Id,
                now: $now,
                stats: $stats
            );

            $this->syncCowVersionFor2027(
                namaSpm: 'Pemberi pelayanan Unit Intensif',
                primaryUnitId: (int) $unitNicuPicu->id,
                pivotUnitIds: [(int) $unitNicuPicu->id, (int) $unitIcu->id],
                subUnit: null,
                modeAnalisa: 'per_unit',
                overrideUrutan: null,
                p2027Id: $p2027Id,
                now: $now,
                stats: $stats
            );

            // =====================================================================
            // BAGIAN 5 — BBLR (#45 -> CoW #107 di NICU & PICU, sub_unit='Kamar Bersalin')
            // Induk #45 tetap utuh di #44 Kamar bersalin untuk 2026 (267 laporan) & dilepas dari 2027!
            // =====================================================================
            $this->syncCowVersionFor2027(
                namaSpm: 'Kemampuan menangani BBLR 1500 gr-2500 gr',
                primaryUnitId: (int) $unitNicuPicu->id,
                pivotUnitIds: [(int) $unitNicuPicu->id],
                subUnit: $subKb,
                modeAnalisa: 'gabungan',
                overrideUrutan: null,
                p2027Id: $p2027Id,
                now: $now,
                stats: $stats
            );
        });

        $totalChanges = array_sum($stats);
        $this->command?->info(
            'SyncSpm2027MasterSeeder (Pure CoW — 2026 Freeze) selesai — total_changes=' . $totalChanges
            . ' | ' . json_encode($stats, JSON_UNESCAPED_UNICODE)
        );
    }

    /**
     * Buat / sinkronkan tepat 1 baris CoW (root_spm_id = induk.id) khusus Periode 2027
     * tanpa menyentuh baris induk 2026 sedikit pun, dan lepas induk dari tbl_spm_periode 2027.
     *
     * @param  array<int>  $pivotUnitIds
     */
    private function syncCowVersionFor2027(
        string $namaSpm,
        int $primaryUnitId,
        array $pivotUnitIds,
        ?string $subUnit,
        string $modeAnalisa,
        ?int $overrideUrutan,
        int $p2027Id,
        $now,
        array &$stats
    ): void {
        $norm = mb_strtolower(trim($namaSpm));

        $matching = DB::table('tbl_spm')
            ->whereRaw('LOWER(TRIM(nama_spm)) = ?', [$norm])
            ->orderBy('id')
            ->get();

        $parent = $matching->first(fn ($r) => $r->root_spm_id === null);
        if (!$parent) {
            throw new \RuntimeException("Indikator induk 2026 tidak ditemukan di tbl_spm: {$namaSpm}");
        }

        $parentId = (int) $parent->id;
        $targetUrutan = $overrideUrutan !== null ? $overrideUrutan : (int) ($parent->urutan ?? 0);

        // 1. Lepas (DELETE) induk dari tbl_spm_periode khusus Periode 2027 (JANGAN sentuh Periode 2026!)
        $detached = DB::table('tbl_spm_periode')
            ->where('spm_id', $parentId)
            ->where('periode_id', $p2027Id)
            ->delete();
        if ($detached > 0) {
            $stats['parent_2027_detached'] += (int) $detached;
        }

        // 2. Cari CoW eksisting (root_spm_id = $parentId) atau buat baru bila belum ada
        $cowCandidates = $matching->filter(fn ($r) => (int) ($r->root_spm_id ?? 0) === $parentId)->values();
        $cow = $cowCandidates->first();

        if (!$cow) {
            $cowId = (int) DB::table('tbl_spm')->insertGetId([
                'nama_spm'     => $parent->nama_spm,
                'unit_id'      => $primaryUnitId,
                'sub_unit'     => $subUnit,
                'mode_analisa' => $modeAnalisa,
                'target_spm'   => $parent->target_spm,
                'arah_target'  => $parent->arah_target,
                'target_min'   => $parent->target_min,
                'target_max'   => $parent->target_max,
                'status_spm'   => 'aktif',
                'keterangan'   => $parent->keterangan,
                'urutan'       => $targetUrutan,
                'root_spm_id'  => $parentId,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
            $stats['cow_created']++;
        } else {
            $cowId = (int) $cow->id;
            $upd = [];
            if ((int) $cow->unit_id !== $primaryUnitId) {
                $upd['unit_id'] = $primaryUnitId;
            }
            if (($cow->sub_unit ?? null) !== $subUnit) {
                $upd['sub_unit'] = $subUnit;
            }
            if ((string) ($cow->mode_analisa ?? 'gabungan') !== $modeAnalisa) {
                $upd['mode_analisa'] = $modeAnalisa;
            }
            if ((int) ($cow->urutan ?? 0) !== $targetUrutan) {
                $upd['urutan'] = $targetUrutan;
            }
            if ((string) ($cow->status_spm ?? '') !== 'aktif') {
                $upd['status_spm'] = 'aktif';
            }
            if (!empty($upd)) {
                $upd['updated_at'] = $now;
                DB::table('tbl_spm')->where('id', $cowId)->update($upd);
                $stats['cow_updated']++;
            }

            // Jika ada CoW ekstra duplikat (0 transaksi), lepas dari 2027 & bersihkan aman
            foreach ($cowCandidates->slice(1) as $extraCow) {
                $eid = (int) $extraCow->id;
                $hasTx = DB::table('tbl_spm_laporan_dan_analis')->where('spm_id', $eid)->exists()
                    || DB::table('tbl_spm_hasil_analisa')->where('spm_id', $eid)->exists();
                if (!$hasTx) {
                    DB::table('tbl_spm_unit')->where('spm_id', $eid)->delete();
                    DB::table('tbl_spm_periode')->where('spm_id', $eid)->delete();
                    DB::table('tbl_spm')->where('id', $eid)->delete();
                } else {
                    DB::table('tbl_spm_periode')->where('spm_id', $eid)->where('periode_id', $p2027Id)->delete();
                }
            }
        }

        // 3. Pastikan seluruh pivot unit target terdaftar di tbl_spm_unit (non-destruktif terhadap unit tambahan UI)
        foreach (array_values($pivotUnitIds) as $urutanPivot => $uid) {
            if ($this->ensureSpmUnitExists($cowId, (int) $uid, $urutanPivot, $now)) {
                $stats['spm_unit_inserted']++;
            }
        }

        // 4. Aktifkan versi CoW HANYA di Periode 2027
        if ($this->ensurePeriode2027Active($cowId, $p2027Id, $now)) {
            $stats['periode2027_linked']++;
        }
    }

    private function resolveUnit(array $candidateNames, ?int $fallbackId = null): object
    {
        foreach ($candidateNames as $name) {
            $u = DB::table('tbl_unit')
                ->whereRaw('LOWER(TRIM(nama_unit)) = ?', [mb_strtolower(trim($name))])
                ->orderByRaw("CASE WHEN status_unit = 'aktif' THEN 0 ELSE 1 END")
                ->orderBy('id')
                ->first();
            if ($u) {
                return $u;
            }
        }

        if ($fallbackId !== null) {
            $u = DB::table('tbl_unit')->where('id', $fallbackId)->first();
            if ($u) {
                return $u;
            }
        }

        throw new \RuntimeException('Unit tidak ditemukan di tbl_unit: ' . implode(' / ', $candidateNames));
    }

    private function ensureSpmUnitExists(int $spmId, int $unitId, int $urutan, $now): bool
    {
        $exists = DB::table('tbl_spm_unit')
            ->where('spm_id', $spmId)
            ->where('unit_id', $unitId)
            ->exists();

        if ($exists) {
            return false;
        }

        DB::table('tbl_spm_unit')->insert([
            'spm_id'     => $spmId,
            'unit_id'    => $unitId,
            'urutan'     => $urutan,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return true;
    }

    private function ensurePeriode2027Active(int $spmId, int $p2027Id, $now): bool
    {
        $row = DB::table('tbl_spm_periode')
            ->where('spm_id', $spmId)
            ->where('periode_id', $p2027Id)
            ->first();

        if (!$row) {
            DB::table('tbl_spm_periode')->insert([
                'spm_id'     => $spmId,
                'periode_id' => $p2027Id,
                'status'     => 'aktif',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            return true;
        }

        if ($row->status !== 'aktif') {
            DB::table('tbl_spm_periode')->where('id', $row->id)->update([
                'status'     => 'aktif',
                'updated_at' => $now,
            ]);
            return true;
        }

        return false;
    }
}
