<?php

namespace App\Http\Controllers;

use App\Services\IndikatorMutuService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class IndikatorPeriodeController extends Controller
{
    public function active($indikatorId, IndikatorMutuService $indikatorService)
    {
        $user = Auth::user();
        if (!$user || !$user->hasPermission('master_indikator') || !$user->hasPermission('cap_indikator_semua_unit')) {
            abort(403, 'Anda tidak memiliki izin untuk mengaktifkan indikator ke periode baru.');
        }

        DB::beginTransaction();

        try {
            $periode = $indikatorService->getPeriodeAktif();

            if (!$periode) {
                DB::rollBack();
                return back()->withErrors([
                    'periode' => 'Tidak ada periode aktif.',
                ]);
            }

            $existing = DB::table('tbl_indikator_periode')
                ->where('indikator_id', $indikatorId)
                ->where('periode_id', $periode->id)
                ->first();

            if ($existing) {
                if ($existing->status === 'aktif') {
                    DB::rollBack();
                    return back()->with('warning', 'Indikator sudah aktif di periode ' . $periode->tahun . '.');
                }

                DB::table('tbl_indikator_periode')
                    ->where('id', $existing->id)
                    ->update([
                        'status' => 'aktif',
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('tbl_indikator_periode')->insert([
                    'indikator_id' => $indikatorId,
                    'periode_id' => $periode->id,
                    'status' => 'aktif',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('tbl_indikator')
                ->where('id', $indikatorId)
                ->update([
                    'status_indikator' => 'aktif',
                    'updated_at' => now(),
                ]);

            DB::commit();

            return back()->with('success', 'Indikator berhasil diaktifkan pada periode ' . $periode->tahun . '.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengaktifkan indikator.');
        }
    }
}
