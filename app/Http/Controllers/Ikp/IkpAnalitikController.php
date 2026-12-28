<?php

namespace App\Http\Controllers\Ikp;

use App\Http\Controllers\Controller;
use App\Models\Ikp\IkpOpsi;
use App\Models\tbl_unit;
use App\Services\Ikp\IkpAksesService;
use App\Services\Ikp\IkpAnalitikService;
use App\Services\PeriodeLockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class IkpAnalitikController extends Controller
{
    public function __construct(private readonly IkpAnalitikService $analitikService)
    {
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $isTimMutu = IkpAksesService::isTimMutu($user);

        $tahunList = DB::table('tbl_ikp')
            ->whereNotNull('tgl_waktu_insiden')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM tgl_waktu_insiden)::int AS tahun')
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->toArray();
        $tahunBerjalan = PeriodeLockService::getActiveYear();
        $tahunList = array_values(array_unique(array_merge($tahunList, PeriodeLockService::getPeriodeYears())));
        rsort($tahunList);

        $tahun = $request->has('tahun')
            ? ($request->filled('tahun') ? (int) $request->input('tahun') : null)
            : $tahunBerjalan;
        $months = IkpAnalitikService::parseMonths($request->input('bulan'));
        $unitTerkait = $request->filled('unit_terkait') ? (string) $request->input('unit_terkait') : null;
        $canSelectUnit = $isTimMutu || $user->hasMultipleUnits();
        $unitPelapor = null;
        if ($request->filled('unit_id')) {
            $reqUid = (int) $request->input('unit_id');
            if ($isTimMutu || $user->hasUnit($reqUid)) {
                $unitPelapor = $reqUid;
            }
        }

        $initialData = $this->analitikService->ringkasanAnalitik(
            $user,
            $tahun,
            $months,
            $unitTerkait,
            $unitPelapor
        );

        $units = $isTimMutu
            ? tbl_unit::orderBy('nama_unit')->get()
            : ($user->hasMultipleUnits()
                ? tbl_unit::whereIn('id', $user->unitIds())->orderBy('nama_unit')->get()
                : collect());

        return view('menu.Ikp.analitik', [
            'isTimMutu' => $isTimMutu,
            'canSelectUnit' => $canSelectUnit,
            'tahunList' => $tahunList,
            'selectedTahun' => $tahun,
            'selectedMonths' => $months,
            'unitTerkaitList' => IkpOpsi::kelompok(IkpOpsi::UNIT_TERKAIT)->aktif()->get(),
            'units' => $units,
            'initialData' => $initialData,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $user = Auth::user();
        $isTimMutu = IkpAksesService::isTimMutu($user);

        $tahun = $request->filled('tahun') ? (int) $request->input('tahun') : null;
        $months = IkpAnalitikService::parseMonths($request->input('bulan'));
        $unitTerkait = $request->filled('unit_terkait') ? (string) $request->input('unit_terkait') : null;
        $unitPelapor = null;
        if ($request->filled('unit_id')) {
            $reqUid = (int) $request->input('unit_id');
            if ($isTimMutu || $user->hasUnit($reqUid)) {
                $unitPelapor = $reqUid;
            }
        }

        $payload = $this->analitikService->ringkasanAnalitik(
            $user,
            $tahun,
            $months,
            $unitTerkait,
            $unitPelapor
        );

        return response()->json($payload);
    }
}
