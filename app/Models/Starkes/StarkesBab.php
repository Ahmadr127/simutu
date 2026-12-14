<?php

namespace App\Models\Starkes;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StarkesBab extends Model
{
    protected $table = 'tbl_starkes_bab';

    public const KELOMPOK_LABELS = [
        'MRS'     => 'Manajemen Rumah Sakit (MRS)',
        'PBP'     => 'Pelayanan Berfokus pada Pasien (PBP)',
        'SKP'     => 'Sasaran Keselamatan Pasien (SKP)',
        'PROGNAS' => 'Program Nasional (PROGNAS)',
    ];

    public const KELOMPOK_COLORS = [
        'MRS'     => ['bg' => '#eff6ff', 'text' => '#1d4ed8', 'border' => '#bfdbfe'],
        'PBP'     => ['bg' => '#f0fdfa', 'text' => '#0f766e', 'border' => '#99f6e4'],
        'SKP'     => ['bg' => '#fef2f2', 'text' => '#b91c1c', 'border' => '#fecaca'],
        'PROGNAS' => ['bg' => '#f5f3ff', 'text' => '#6d28d9', 'border' => '#ddd6fe'],
    ];

    protected $fillable = [
        'kode',
        'nama',
        'kelompok',
        'urutan',
        'is_aktif',
    ];

    protected $casts = [
        'urutan'   => 'integer',
        'is_aktif' => 'boolean',
    ];

    public function eps(): HasMany
    {
        return $this->hasMany(StarkesEp::class, 'bab_id')->orderBy('urutan')->orderBy('id');
    }

    public function activeEps(): HasMany
    {
        return $this->hasMany(StarkesEp::class, 'bab_id')
            ->where('is_aktif', true)
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function kelompokLabel(): string
    {
        return self::KELOMPOK_LABELS[$this->kelompok] ?? $this->kelompok;
    }

    public function kelompokStyle(): array
    {
        return self::KELOMPOK_COLORS[$this->kelompok] ?? [
            'bg'     => '#f1f5f9',
            'text'   => '#475569',
            'border' => '#cbd5e1',
        ];
    }
}
