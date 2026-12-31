<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Spm extends Model
{
    use HasFactory;

    public const MODE_ANALISA_GABUNGAN = 'gabungan';
    public const MODE_ANALISA_PER_UNIT = 'per_unit';

    protected $table = 'tbl_spm';

    protected $fillable = [
        'nama_spm',
        'unit_id',
        'sub_unit',
        'mode_analisa',
        'target_spm',
        'arah_target',
        'target_min',
        'target_max',
        'status_spm',
        'keterangan',
        'urutan',
        'root_spm_id',
    ];

    protected $casts = [
        'unit_id' => 'integer',
        'root_spm_id' => 'integer',
        'urutan' => 'integer',
        'target_spm' => 'float',
        'target_min' => 'float',
        'target_max' => 'float',
        'mode_analisa' => 'string',
    ];

    public function unit()
    {
        return $this->belongsTo(tbl_unit::class, 'unit_id');
    }

    public function units()
    {
        return $this->belongsToMany(tbl_unit::class, 'tbl_spm_unit', 'spm_id', 'unit_id')
            ->withPivot('urutan')
            ->withTimestamps()
            ->orderBy('tbl_spm_unit.urutan')
            ->orderBy('tbl_unit.nama_unit');
    }

    public function spmUnits()
    {
        return $this->hasMany(SpmUnit::class, 'spm_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function unitIds(): array
    {
        if ($this->relationLoaded('units')) {
            $ids = $this->units->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
            if (!empty($ids)) {
                return $ids;
            }
        }

        if ($this->relationLoaded('spmUnits')) {
            $ids = $this->spmUnits->pluck('unit_id')->map(fn ($id) => (int) $id)->values()->all();
            if (!empty($ids)) {
                return $ids;
            }
        }

        return self::unitIdsForSpm((int) $this->id, $this->unit_id ? (int) $this->unit_id : null);
    }

    public function isMultiUnit(): bool
    {
        return count($this->unitIds()) > 1;
    }

    public function usesAnalisaPerUnit(): bool
    {
        return $this->isMultiUnit() && ($this->mode_analisa === self::MODE_ANALISA_PER_UNIT);
    }

    public function unitLabel(string $separator = ', '): string
    {
        if ($this->relationLoaded('units') && $this->units->isNotEmpty()) {
            return $this->units->pluck('nama_unit')->implode($separator);
        }

        $unitsMap = self::unitsMapBySpmIds([(int) $this->id]);
        $list = $unitsMap[(int) $this->id] ?? [];
        if (!empty($list)) {
            return implode($separator, array_column($list, 'nama_unit'));
        }

        return (string) (optional($this->unit)->nama_unit ?? '-');
    }

    public function scopeForUnits(Builder $query, array $unitIds): Builder
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $unitIds))));
        if (empty($ids)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereExists(function ($sub) use ($ids) {
            $sub->select(DB::raw(1))
                ->from('tbl_spm_unit as su')
                ->whereColumn('su.spm_id', 'tbl_spm.id')
                ->whereIn('su.unit_id', $ids);
        });
    }

    /**
     * Ambil daftar unit terurut per spm_id dalam 1 batch query (bebas N+1).
     *
     * @param  array<int>  $spmIds
     * @return array<int, array<int, array{id: int, nama_unit: string, urutan: int}>>
     */
    public static function unitsMapBySpmIds(array $spmIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $spmIds))));
        if (empty($ids)) {
            return [];
        }

        $rows = DB::table('tbl_spm_unit as su')
            ->join('tbl_unit as u', 'u.id', '=', 'su.unit_id')
            ->whereIn('su.spm_id', $ids)
            ->orderBy('su.spm_id')
            ->orderBy('su.urutan')
            ->orderBy('u.nama_unit')
            ->get(['su.spm_id', 'u.id as unit_id', 'u.nama_unit', 'su.urutan']);

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->spm_id][] = [
                'id' => (int) $row->unit_id,
                'nama_unit' => (string) $row->nama_unit,
                'urutan' => (int) $row->urutan,
            ];
        }

        return $map;
    }

    /**
     * Ambil daftar unit_id terurut untuk 1 SPM (fallback ke unit_id primer bila pivot belum ada).
     *
     * @return array<int>
     */
    public static function unitIdsForSpm(int $spmId, ?int $fallbackUnitId = null): array
    {
        $ids = DB::table('tbl_spm_unit as su')
            ->join('tbl_unit as u', 'u.id', '=', 'su.unit_id')
            ->where('su.spm_id', $spmId)
            ->orderBy('su.urutan')
            ->orderBy('u.nama_unit')
            ->pluck('su.unit_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if (empty($ids) && $fallbackUnitId) {
            return [$fallbackUnitId];
        }

        return $ids;
    }

    public static function formatNumberClean($value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }
        $v = (float) $value;

        return (floor($v) == $v)
            ? number_format($v, 0, ',', '.')
            : rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',');
    }

    public static function formatTargetRow(object $spm): string
    {
        $arah = (string) ($spm->arah_target ?? 'lebih_besar');
        if ($arah === 'range') {
            return self::formatNumberClean($spm->target_min ?? 0)
                . '% - '
                . self::formatNumberClean($spm->target_max ?? 0)
                . '%';
        }
        $prefix = $arah === 'lebih_kecil' ? '≤ ' : '≥ ';
        $targetVal = $spm->target_spm ?? ($spm->target_indikator ?? ($spm->target ?? 0));

        return $prefix . self::formatNumberClean($targetVal) . '%';
    }

    public static function isNilaiTercapai(?float $nilai, object $spm): ?bool
    {
        if ($nilai === null) {
            return null;
        }
        $arah = (string) ($spm->arah_target ?? 'lebih_besar');
        $targetVal = (float) ($spm->target_spm ?? ($spm->target_indikator ?? ($spm->target ?? 0)));

        if ($arah === 'lebih_besar') {
            return $nilai >= $targetVal;
        }
        if ($arah === 'lebih_kecil') {
            return $nilai <= $targetVal;
        }
        if ($arah === 'range') {
            $min = (float) ($spm->target_min ?? 0);
            $max = (float) ($spm->target_max ?? 0);
            return $nilai >= $min && $nilai <= $max;
        }

        return $nilai >= $targetVal;
    }
}
