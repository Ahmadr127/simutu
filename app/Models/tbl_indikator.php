<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class tbl_indikator extends Model
{
    use HasFactory;

    public const TIPE_PERSENTASE = 'persentase';
    public const TIPE_ABSOLUT = 'absolut';

    protected $table = 'tbl_indikator';

    protected $fillable = [
        'root_indikator_id',
        'nama_indikator',
        'nama_spk_mou',
        'target_indikator',
        'target_min',
        'target_max',
        'arah_target',
        'tipe_pengukuran',
        'status_indikator',
        'unit_id',
        'kamus_indikator_id',
        'keterangan',
    ];

    public function isAbsolut(): bool
    {
        return self::isAbsolutRow($this);
    }

    public function getSatuanLabelAttribute(): string
    {
        return self::satuanLabelFor($this);
    }

    public function formatTarget(): string
    {
        return self::formatTargetRow($this);
    }

    public function formatCapaian($nilai): string
    {
        return self::formatCapaianRow($this, $nilai);
    }

    public function isTercapai($nilai): ?bool
    {
        return self::isTercapaiRow($this, $nilai);
    }

    public static function isAbsolutRow(?object $row): bool
    {
        if (!$row) {
            return false;
        }

        return strtolower(trim((string) ($row->tipe_pengukuran ?? self::TIPE_PERSENTASE))) === self::TIPE_ABSOLUT;
    }

    public static function satuanLabelFor(?object $row): string
    {
        return self::isAbsolutRow($row) ? 'Absolut' : 'Persentase (%)';
    }

    public static function satuanLabelFromType(?string $tipePengukuran): string
    {
        return strtolower(trim((string) ($tipePengukuran ?? self::TIPE_PERSENTASE))) === self::TIPE_ABSOLUT
            ? 'Absolut'
            : 'Persentase (%)';
    }

    public static function formatNumberClean($value, int $maxDecimals = 2): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $num = (float) $value;
        if (abs($num - round($num)) < 0.00001) {
            return (string) (int) round($num);
        }

        return rtrim(rtrim(number_format($num, $maxDecimals, '.', ''), '0'), '.');
    }

    public static function formatTargetRow(?object $row): string
    {
        if (!$row) {
            return '-';
        }

        $isAbsolut = self::isAbsolutRow($row);
        $arah = (string) ($row->arah_target ?? 'lebih_besar');

        if ($arah === 'range') {
            $min = self::formatNumberClean($row->target_min ?? null);
            $max = self::formatNumberClean($row->target_max ?? null);
            if ($min === '' || $max === '') {
                return '-';
            }

            return $isAbsolut ? "{$min} - {$max}" : "{$min}% - {$max}%";
        }

        $targetRaw = $row->target_indikator ?? null;
        if ($targetRaw === null || $targetRaw === '') {
            return '-';
        }

        $targetNum = (float) $targetRaw;
        $targetStr = self::formatNumberClean($targetNum);

        if ($isAbsolut) {
            if (abs($targetNum) < 0.00001) {
                return '0';
            }
            $symbol = $arah === 'lebih_kecil' ? '≤' : '≥';
            return "{$symbol} {$targetStr}";
        }

        $symbol = $arah === 'lebih_kecil' ? '≤' : '≥';
        return "{$symbol} {$targetStr}%";
    }

    public static function formatCapaianRow(?object $row, $nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return '-';
        }

        $formatted = self::formatNumberClean($nilai);
        if ($formatted === '') {
            return '-';
        }

        return self::isAbsolutRow($row) ? $formatted : "{$formatted}%";
    }

    public static function isTercapaiRow(?object $row, $nilai): ?bool
    {
        if (!$row || $nilai === null || $nilai === '') {
            return null;
        }

        $n = (float) $nilai;
        $arah = (string) ($row->arah_target ?? 'lebih_besar');

        if ($arah === 'lebih_kecil') {
            return $n <= (float) ($row->target_indikator ?? 0);
        }

        if ($arah === 'range') {
            return $n >= (float) ($row->target_min ?? 0) && $n <= (float) ($row->target_max ?? 0);
        }

        return $n >= (float) ($row->target_indikator ?? 0);
    }
}
