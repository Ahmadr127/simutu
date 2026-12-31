<?php

namespace App\Http\Controllers;

use App\Models\tbl_unit;
use App\Services\MasterCacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ManajemenUnitController extends Controller
{
    /**
     * Hitung kode unit otomatis berikutnya berdasarkan pola UNIT\d+ (aman terhadap kode khusus seperti SPI / DIR).
     */
    public static function generateNextUnitCode(): string
    {
        $codes = tbl_unit::query()->pluck('kode_unit')->all();
        $maxNum = 0;

        foreach ($codes as $code) {
            if (preg_match('/^UNIT(\d+)$/i', trim((string) $code), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        $next = max(1, $maxNum + 1);
        $candidate = 'UNIT' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);

        while (tbl_unit::query()->where('kode_unit', $candidate)->exists()) {
            $next++;
            $candidate = 'UNIT' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    // Display list of units
    public function index()
    {
        $units = tbl_unit::orderBy('id', 'ASC')->get();

        $totalUnit = tbl_unit::count();
        $unitAktif = tbl_unit::where('status_unit', 'aktif')->count();
        $unitNonAktif = tbl_unit::where('status_unit', 'non-aktif')->count();

        $kode = self::generateNextUnitCode();

        return view('menu.ManajemenUnit.index', compact(
            'units',
            'totalUnit',
            'unitAktif',
            'unitNonAktif',
            'kode'
        ));
    }

    // Store new unit
    public function store(Request $request)
    {
        $request->validate([
            'nama_unit'      => ['required', 'string', 'max:255', 'unique:tbl_unit,nama_unit'],
            'deskripsi_unit' => ['nullable', 'string'],
            'status_unit'    => ['nullable', Rule::in(['aktif', 'non-aktif'])],
        ]);

        $status = $request->status_unit === 'aktif' ? 'aktif' : 'non-aktif';
        $kode = self::generateNextUnitCode();

        DB::statement("SELECT setval('tbl_unit_id_seq', (SELECT GREATEST(COALESCE(MAX(id), 0), 1) FROM tbl_unit))");

        tbl_unit::create([
            'kode_unit'      => $kode,
            'nama_unit'      => trim((string) $request->nama_unit),
            'deskripsi_unit' => $request->deskripsi_unit,
            'status_unit'    => $status,
        ]);

        MasterCacheService::clearUnits();

        return redirect()->route('manajemen-unit.index')
            ->with('success', "Unit baru ({$kode}) berhasil ditambahkan.");
    }

    // Edit unit
    public function edit($id)
    {
        $unit = tbl_unit::findOrFail($id);

        return view('menu.ManajemenUnit.edit', compact('unit'));
    }

    // Update unit
    public function update(Request $request, $id)
    {
        $unit = tbl_unit::findOrFail($id);

        $request->validate([
            'nama_unit'      => ['required', 'string', 'max:255', Rule::unique('tbl_unit', 'nama_unit')->ignore($unit->id)],
            'deskripsi_unit' => ['nullable', 'string'],
            'status_unit'    => ['required', Rule::in(['aktif', 'non-aktif'])],
        ]);

        $unit->update([
            'nama_unit'      => trim((string) $request->nama_unit),
            'deskripsi_unit' => $request->deskripsi_unit,
            'status_unit'    => $request->status_unit,
        ]);

        MasterCacheService::clearUnits();

        return redirect()->route('manajemen-unit.index')
            ->with('success', 'Unit berhasil diperbarui.');
    }

    // Delete unit (dengan proteksi integritas relasi lintas modul)
    public function destroy($id)
    {
        $unit = tbl_unit::findOrFail($id);
        $unitId = (int) $unit->id;

        $relations = [
            ['table' => 'users',                      'col' => 'unit_id',         'label' => 'User'],
            ['table' => 'tbl_user_unit',              'col' => 'unit_id',         'label' => 'Mapping Multi-Unit User'],
            ['table' => 'tbl_indikator',              'col' => 'unit_id',         'label' => 'Indikator Mutu'],
            ['table' => 'tbl_laporan_dan_analis',     'col' => 'unit_id',         'label' => 'Laporan Indikator Mutu'],
            ['table' => 'tbl_laporan_validator',      'col' => 'unit_id',         'label' => 'Validasi Indikator Mutu'],
            ['table' => 'tbl_hasil_analisa',          'col' => 'unit_id',         'label' => 'Analisa Indikator Mutu'],
            ['table' => 'tbl_spm',                    'col' => 'unit_id',         'label' => 'Master SPM'],
            ['table' => 'tbl_spm_unit',               'col' => 'unit_id',         'label' => 'Mapping Unit SPM'],
            ['table' => 'tbl_spm_laporan_dan_analis', 'col' => 'unit_id',         'label' => 'Laporan SPM'],
            ['table' => 'tbl_spm_hasil_analisa',      'col' => 'unit_id',         'label' => 'Analisa SPM'],
            ['table' => 'tbl_ikp',                    'col' => 'unit_id',         'label' => 'Laporan IKP'],
            ['table' => 'tbl_ikp',                    'col' => 'unit_terkait_id', 'label' => 'IKP (Unit Terkait)'],
            ['table' => 'tbl_ikp_notifications',      'col' => 'unit_id',         'label' => 'Notifikasi IKP'],
            ['table' => 'tbl_risk_registers',         'col' => 'unit_id',         'label' => 'Risk Register'],
            ['table' => 'tbl_risk_proposals',         'col' => 'unit_id',         'label' => 'Usulan Risk Register'],
            ['table' => 'tbl_spi_audits',             'col' => 'unit_id',         'label' => 'Audit SPI'],
            ['table' => 'tbl_pdsa_assignments',       'col' => 'unit_id',         'label' => 'Penugasan PDSA'],
            ['table' => 'tbl_starkes_penilaian',      'col' => 'unit_id',         'label' => 'Penilaian STARKES'],
            ['table' => 'tbl_periode_unit_deadline',  'col' => 'unit_id',         'label' => 'Batas Waktu Periode'],
        ];

        $inUse = [];
        foreach ($relations as $rel) {
            if (Schema::hasTable($rel['table']) && Schema::hasColumn($rel['table'], $rel['col'])) {
                $count = DB::table($rel['table'])->where($rel['col'], $unitId)->count();
                if ($count > 0) {
                    $inUse[] = "{$rel['label']} ({$count})";
                }
            }
        }

        if (!empty($inUse)) {
            return redirect()->route('manajemen-unit.index')
                ->with(
                    'error',
                    "Unit \"{$unit->nama_unit}\" tidak dapat dihapus karena masih terhubung dengan data: "
                    . implode(', ', $inUse)
                    . '. Silakan ubah status unit menjadi Non-Aktif saja.'
                );
        }

        try {
            $unit->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            return redirect()->route('manajemen-unit.index')
                ->with(
                    'error',
                    "Unit \"{$unit->nama_unit}\" tidak dapat dihapus karena masih memiliki relasi data historis. Silakan ubah status unit menjadi Non-Aktif saja."
                );
        }

        MasterCacheService::clearUnits();

        return redirect()->route('manajemen-unit.index')
            ->with('success', "Unit \"{$unit->nama_unit}\" berhasil dihapus.");
    }
}
