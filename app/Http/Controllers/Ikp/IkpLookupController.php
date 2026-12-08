<?php

namespace App\Http\Controllers\Ikp;

use App\Http\Controllers\Controller;
use App\Models\Ikp\IkpChecklistTindakan;
use App\Models\Ikp\IkpFaktorKontributor;
use App\Models\Ikp\IkpOrangTerlibat;
use App\Models\Ikp\IkpProses;
use App\Models\Ikp\IkpRefIcd10;
use App\Models\Ikp\IkpRootCause;
use App\Models\Ikp\IkpSpesialisasi;
use App\Models\Ikp\IkpTipeInsiden;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint AJAX/JSON untuk dependent dropdown dan lookup ICD-10 pada form IKP.
 */
class IkpLookupController extends Controller
{
    private const MASTER_MAP = [
        'spesialisasi' => IkpSpesialisasi::class,
        'tipe_insiden' => IkpTipeInsiden::class,
        'root_cause' => IkpRootCause::class,
        'orang_terlibat' => IkpOrangTerlibat::class,
        'proses' => IkpProses::class,
        'faktor_kontributor' => IkpFaktorKontributor::class,
        'checklist_tindakan' => IkpChecklistTindakan::class,
    ];

    private const ICD_KELOMPOK_MAP = [
        'cedera' => 'Cedera (Bab XIX)',
        'kausa' => 'Kausa cedera (Bab XX)',
        'patofisiologi' => 'Patofisiologi',
    ];

    /**
     * Ambil daftar item anak berdasarkan satu atau beberapa kode_induk.
     * GET /ikp/master/{master}/anak?kode_induk=TI05
     * GET /ikp/master/faktor_kontributor/anak?kode_induk[]=FK01&kode_induk[]=FK02
     */
    public function anak(Request $request, string $master): JsonResponse
    {
        $modelClass = self::MASTER_MAP[$master] ?? null;
        if (!$modelClass) {
            return response()->json(['message' => 'Master tidak dikenal.'], 404);
        }

        $kodeInduk = $request->input('kode_induk');
        $level = $request->input('level');

        $query = $modelClass::query()->aktif()->orderBy('urutan');

        if (is_array($kodeInduk)) {
            $list = array_values(array_filter($kodeInduk, fn ($v) => $v !== null && $v !== ''));
            if (empty($list)) {
                return response()->json(['data' => []]);
            }
            $query->whereIn('kode_induk', $list);
        } elseif ($kodeInduk !== null && $kodeInduk !== '') {
            $query->where('kode_induk', $kodeInduk);
        } elseif ($level !== null && $level !== '') {
            $query->where('level', (int) $level);
        } else {
            return response()->json(['data' => []]);
        }

        $items = $query->get(['kode', 'kode_induk', 'level', 'nama', 'keterangan']);

        // Sertakan nama induk jika multi-induk agar UI bisa mengelompokkan optgroup
        $indukMap = [];
        $indukKodes = $items->pluck('kode_induk')->filter()->unique()->values();
        if ($indukKodes->isNotEmpty()) {
            $indukMap = $modelClass::query()
                ->whereIn('kode', $indukKodes)
                ->pluck('nama', 'kode')
                ->all();
        }

        return response()->json([
            'data' => $items->map(fn ($item) => [
                'kode' => $item->kode,
                'kode_induk' => $item->kode_induk,
                'nama_induk' => $item->kode_induk ? ($indukMap[$item->kode_induk] ?? null) : null,
                'level' => $item->level,
                'nama' => $item->nama,
                'keterangan' => $item->keterangan,
            ])->values(),
        ]);
    }

    /**
     * Pencarian referensi ICD-10 (Cedera, Kausa Cedera, Diagnosa Patofisiologi).
     * GET /ikp/icd10?kelompok=cedera&q=S00
     */
    public function icd10(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        $kelompokKey = strtolower(trim((string) $request->input('kelompok', '')));

        $query = IkpRefIcd10::query()->orderBy('id');

        if (isset(self::ICD_KELOMPOK_MAP[$kelompokKey])) {
            $query->where('kelompok', self::ICD_KELOMPOK_MAP[$kelompokKey]);
        }

        if ($q !== '') {
            $like = '%' . $q . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('kode_rentang', 'ILIKE', $like)
                    ->orWhere('deskripsi', 'ILIKE', $like)
                    ->orWhere('dipakai_pada', 'ILIKE', $like);
            });
        }

        $items = $query->limit(50)->get(['id', 'kelompok', 'kode_rentang', 'deskripsi', 'dipakai_pada']);

        return response()->json([
            'data' => $items->map(fn ($item) => [
                'kode' => $item->kode_rentang,
                'deskripsi' => $item->deskripsi,
                'kelompok' => $item->kelompok,
                'dipakai_pada' => $item->dipakai_pada,
                'label' => $item->kode_rentang . ' - ' . $item->deskripsi,
            ])->values(),
        ]);
    }
}
