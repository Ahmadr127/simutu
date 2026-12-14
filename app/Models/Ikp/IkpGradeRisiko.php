<?php

namespace App\Models\Ikp;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class IkpGradeRisiko extends Model
{
    protected $table = 'tbl_ikp_grade_risiko';

    protected $fillable = [
        'grade',
        'label',
        'singkatan',
        'skor_min',
        'skor_max',
        'tindak_lanjut',
        'warna_hex',
        'urutan',
        'is_aktif',
    ];

    protected $casts = [
        'skor_min' => 'integer',
        'skor_max' => 'integer',
        'urutan' => 'integer',
        'is_aktif' => 'boolean',
    ];

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }

    /**
     * Warna hex tervalidasi dengan fallback aman bila kosong.
     */
    public function hexColor(string $fallback = '#64748b'): string
    {
        $hex = trim((string) ($this->warna_hex ?? ''));

        return preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? strtolower($hex) : $fallback;
    }

    /**
     * Singkatan pita risiko (contoh: B, H, K, M) dengan fallback huruf awal label.
     */
    public function shortCode(): string
    {
        $s = trim((string) ($this->singkatan ?? ''));
        if ($s !== '') {
            return strtoupper($s);
        }

        $lbl = trim((string) ($this->label ?: $this->grade));

        return strtoupper(mb_substr($lbl, 0, 2));
    }

    /**
     * Warna teks kontras (#1f2937 untuk warna terang seperti kuning, #ffffff untuk warna gelap).
     */
    public function contrastTextColor(): string
    {
        return self::contrastForHex($this->hexColor());
    }

    /**
     * Warna latar belakang lembut (alpha 0.12) untuk kartu/tile pita risiko.
     */
    public function softBgRgba(float $alpha = 0.12): string
    {
        return self::hexToRgba($this->hexColor(), $alpha);
    }

    /**
     * Warna border lembut (alpha 0.38) untuk kartu/tile pita risiko.
     */
    public function softBorderRgba(float $alpha = 0.38): string
    {
        return self::hexToRgba($this->hexColor(), $alpha);
    }

    public static function contrastForHex(string $hex): string
    {
        [$r, $g, $b] = self::hexToRgb($hex);
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        return $luminance > 0.64 ? '#1f2937' : '#ffffff';
    }

    public static function hexToRgba(string $hex, float $alpha): string
    {
        [$r, $g, $b] = self::hexToRgb($hex);

        return sprintf('rgba(%d, %d, %d, %.2f)', $r, $g, $b, max(0.0, min(1.0, $alpha)));
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    public static function hexToRgb(string $hex): array
    {
        $clean = ltrim(trim($hex), '#');
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $clean)) {
            return [100, 116, 139];
        }

        return [
            hexdec(substr($clean, 0, 2)),
            hexdec(substr($clean, 2, 2)),
            hexdec(substr($clean, 4, 2)),
        ];
    }
}
