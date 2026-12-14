<?php

namespace App\Services\Ikp;

use App\Models\Ikp\IkpDampak;
use App\Models\Ikp\IkpGradeRisiko;
use App\Models\Ikp\IkpProbabilitas;
use App\Services\MasterCacheService;

/**
 * Penentu Pita Risiko IKP berbasis Risk Grading Matrix 5x5 Permenkes.
 * 100% menggunakan pemetaan langsung per pasangan sel (probabilitas, dampak) dari
 * tabel tbl_ikp_matriks_risiko — TANPA logika rentang hasil perkalian skor.
 */
class RisikoIkpService
{
    /**
     * Peta default resmi standar Permenkes: [probabilitas_level (1..5)][dampak_level (1..5)] => kode pita.
     *
     * @var array<int, array<int, string>>
     */
    public const DEFAULT_PERMENKES_MATRIX = [
        5 => [1 => 'hijau', 2 => 'hijau', 3 => 'kuning', 4 => 'merah',  5 => 'merah'],
        4 => [1 => 'hijau', 2 => 'hijau', 3 => 'kuning', 4 => 'merah',  5 => 'merah'],
        3 => [1 => 'biru',  2 => 'hijau', 3 => 'kuning', 4 => 'merah',  5 => 'merah'],
        2 => [1 => 'biru',  2 => 'biru',  3 => 'hijau',  4 => 'kuning', 5 => 'merah'],
        1 => [1 => 'biru',  2 => 'biru',  3 => 'hijau',  4 => 'kuning', 5 => 'merah'],
    ];

    /**
     * Tentukan pita risiko dari level dampak (1-5) dan level probabilitas (1-5) menggunakan Matriks 5x5.
     *
     * @return array{skor: int, skor_risiko: int, dampak: int, probabilitas: int, grade: string, grade_risiko: string, label: string, tindak_lanjut: ?string, warna_hex: string}
     */
    public function hitung(int $skorDampak, int $skorProbabilitas): array
    {
        $dampak = max(1, min(5, $skorDampak));
        $probabilitas = max(1, min(5, $skorProbabilitas));
        $skor = $dampak * $probabilitas;

        $grade = $this->gradeUntukKombinasi($dampak, $probabilitas);
        $fallbackKey = self::DEFAULT_PERMENKES_MATRIX[$probabilitas][$dampak] ?? 'biru';
        $gradeKey = $grade?->grade ?? $fallbackKey;
        $label = $grade?->label ?? ucfirst($gradeKey);
        $hex = $grade?->hexColor('#2563eb') ?? '#2563eb';

        return [
            'skor' => $skor,
            'skor_risiko' => $skor,
            'dampak' => $dampak,
            'probabilitas' => $probabilitas,
            'grade' => $gradeKey,
            'grade_risiko' => $gradeKey,
            'label' => $label,
            'tindak_lanjut' => $grade?->tindak_lanjut,
            'warna_hex' => $hex,
        ];
    }

    /**
     * Alias eksplisit dengan urutan argumen (probabilitas, dampak) sesuai notasi matriks Permenkes.
     *
     * @return array{skor: int, skor_risiko: int, dampak: int, probabilitas: int, grade: string, grade_risiko: string, label: string, tindak_lanjut: ?string, warna_hex: string}
     */
    public function hitungDariPasangan(int $probabilitasLevel, int $dampakLevel): array
    {
        return $this->hitung($dampakLevel, $probabilitasLevel);
    }

    /**
     * Hitung dari kode master dampak (DMP1..DMP5) dan probabilitas (PRB1..PRB5).
     *
     * @return array{skor: int, skor_risiko: int, dampak: int, probabilitas: int, grade: string, grade_risiko: string, label: string, tindak_lanjut: ?string, warna_hex: string}|null
     */
    public function hitungDariKode(?string $dampakKode, ?string $probabilitasKode): ?array
    {
        if (!$dampakKode || !$probabilitasKode) {
            return null;
        }

        $dampak = IkpDampak::where('kode', $dampakKode)->first();
        $probabilitas = IkpProbabilitas::where('kode', $probabilitasKode)->first();

        if (!$dampak || !$probabilitas) {
            return null;
        }

        return $this->hitung((int) $dampak->skor, (int) $probabilitas->skor);
    }

    /**
     * Lookup grade langsung berdasarkan pasangan sel (dampak, probabilitas) dari tbl_ikp_matriks_risiko,
     * dengan fallback aman ke DEFAULT_PERMENKES_MATRIX (tidak pernah memakai rentang skor_min/skor_max).
     */
    public function gradeUntukKombinasi(int $skorDampak, int $skorProbabilitas): ?IkpGradeRisiko
    {
        $dampak = max(1, min(5, $skorDampak));
        $probabilitas = max(1, min(5, $skorProbabilitas));

        $matrix = MasterCacheService::ikpMatrix();
        $gradesByKey = MasterCacheService::ikpGradesByKey();

        $cellGradeKey = $matrix[$dampak][$probabilitas]
            ?? (self::DEFAULT_PERMENKES_MATRIX[$probabilitas][$dampak] ?? 'biru');

        if ($gradesByKey->has($cellGradeKey)) {
            return $gradesByKey->get($cellGradeKey);
        }

        return MasterCacheService::ikpGrades(true)->first();
    }

    /**
     * Peta lengkap 25 sel [dampak (1..5)][probabilitas (1..5)] => grade_key
     * (menggabungkan isi DB tbl_ikp_matriks_risiko dengan fallback Permenkes untuk sel yang belum terisi).
     *
     * @return array<int, array<int, string>>
     */
    public static function resolvedMatrixMap(): array
    {
        $dbMatrix = MasterCacheService::ikpMatrix();
        $map = [];

        for ($d = 1; $d <= 5; $d++) {
            for ($p = 1; $p <= 5; $p++) {
                $map[$d][$p] = $dbMatrix[$d][$p]
                    ?? (self::DEFAULT_PERMENKES_MATRIX[$p][$d] ?? 'biru');
            }
        }

        return $map;
    }

    /**
     * Matriks 5x5 berorientasi Permenkes (baris Probabilitas 5..1, kolom Dampak 1..5).
     *
     * @return array<int, array<int, array{probabilitas: int, dampak: int, grade: string, label: string, warna_hex: string}>>
     */
    public function matriks(): array
    {
        $hasil = [];
        for ($p = 5; $p >= 1; $p--) {
            for ($d = 1; $d <= 5; $d++) {
                $r = $this->hitung($d, $p);
                $hasil[$p][$d] = [
                    'probabilitas' => $p,
                    'dampak' => $d,
                    'grade' => $r['grade'],
                    'label' => $r['label'],
                    'warna_hex' => $r['warna_hex'],
                ];
            }
        }

        return $hasil;
    }
}
