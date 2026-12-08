<?php

namespace App\Http\Controllers\Ikp;

use App\Http\Controllers\Controller;
use App\Models\Ikp\Ikp;
use App\Services\Ikp\IkpAksesService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class IkpExportController extends Controller
{
    public function pdf(Request $request, Ikp $ikp): Response
    {
        $user = Auth::user();
        if (!IkpAksesService::bisaLihat($user, $ikp)) {
            abort(403, 'Anda tidak berhak mencetak laporan IKP ini.');
        }

        $isTimMutu = IkpAksesService::isTimMutu($user);
        $includeJustCulture = $isTimMutu && $request->boolean('include_just_culture');

        $ikp->load([
            'unit', 'pembuat', 'rekomendasiPengubah', 'justCulturePengubah', 'attachments.uploader',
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
        ]);

        // Susun hierarki faktor kontributor (Level 1 -> Level 2 -> Level 3)
        $items = $ikp->faktorKontributor->sortBy('urutan');
        $l2 = $items->where('level', 2)->groupBy('kode_induk');
        $l3 = $items->where('level', 3)->groupBy('kode_induk');
        $faktorTree = [];
        foreach ($items->where('level', 1) as $f1) {
            $subList = [];
            foreach ($l2->get($f1->kode, collect()) as $f2) {
                $subList[] = [
                    'nama' => $f2->nama,
                    'children' => $l3->get($f2->kode, collect())->pluck('nama')->values()->all(),
                ];
            }
            $faktorTree[] = [
                'nama' => $f1->nama,
                'children' => $subList,
            ];
        }

        $logoPath = public_path('assets/logo/logo-azraa.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $tanggalSlug = $ikp->tgl_waktu_insiden
            ? $ikp->tgl_waktu_insiden->format('dmy')
            : date('dmy');

        $pdf = Pdf::loadView('menu.ExportPdf.ikp', [
            'ikp' => $ikp,
            'faktorTree' => $faktorTree,
            'logoBase64' => $logoBase64,
            'includeJustCulture' => $includeJustCulture,
            'justCultureConfig' => $includeJustCulture ? IkpController::justCultureConfig() : [],
        ])->setPaper('A4', 'portrait');

        $suffix = $includeJustCulture ? '_JustCulture' : '';

        return $pdf->stream('Laporan_IKP_' . $ikp->id . '_' . $tanggalSlug . $suffix . '.pdf');
    }

    /**
     * Cetak PDF khusus Formulir Evaluasi Just Culture RS Azra (Halaman 3-6) — Khusus Tim Mutu.
     */
    public function justCulturePdf(Ikp $ikp): Response
    {
        $user = Auth::user();
        if (!IkpAksesService::isTimMutu($user)) {
            abort(403, 'Hanya Tim Mutu yang berhak mencetak Formulir Evaluasi Just Culture.');
        }

        $ikp->load(['unit', 'pembuat', 'justCulturePengubah', 'jenisInsiden', 'unitTerkait']);

        $logoPath = public_path('assets/logo/logo-azraa.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $tanggalSlug = $ikp->tgl_waktu_insiden
            ? $ikp->tgl_waktu_insiden->format('dmy')
            : date('dmy');

        $pdf = Pdf::loadView('menu.ExportPdf.ikp-just-culture', [
            'ikp' => $ikp,
            'logoBase64' => $logoBase64,
            'justCultureConfig' => IkpController::justCultureConfig(),
        ])->setPaper('A4', 'portrait');

        return $pdf->stream('Formulir_Just_Culture_IKP_' . $ikp->id . '_' . $tanggalSlug . '.pdf');
    }
}
