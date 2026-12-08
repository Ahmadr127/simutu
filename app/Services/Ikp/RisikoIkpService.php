<?php

namespace App\Services\Ikp;

use App\Models\Ikp\IkpDampak;
use App\Models\Ikp\IkpGradeRisiko;
use App\Models\Ikp\IkpProbabilitas;
use Illuminate\Support\Collection;

/**
 * Perhitungan skor dan grade risiko IKP di sisi backend.
 *
 * Skor risiko = skor dampak x skor probabilitas.
 * Grade ditentukan dari tabel tbl_ikp_grade_risiko (biru 1-3, hijau 4-7, kuning 8-14, merah 15-25),
 * sehingga perubahan kebijakan cukup dilakukan di data master tanpa mengubah kode.
 */
class RisikoIkpService
{
    /** @var Collection<int, IkpGradeRisiko>|null */
    private ?Collection $aturanGrade = null;

    /** @var array<string, int> */
    private array $skorDampak = [];

    /** @var array<string, int> */
    private array $skorProbabilitas = [];

    public function hitungSkor(int $skorDampak, int $skorProbabilitas): int
    {
        return $skorDampak * $skorProbabilitas;
    }

    public function gradeUntukSkor(int $skor): ?IkpGradeRisiko
    {
        return $this->aturan()->first(
            fn (IkpGradeRisiko $grade) => $skor >= $grade->skor_min && $skor <= $grade->skor_max
        );
    }

    /**
     * Hitung dari skor numerik.
     *
     * @return array{skor_risiko: int, grade_risiko: ?string, label: ?string, warna_hex: ?string, tindak_lanjut: ?string}
     */
    public function hitung(int $skorDampak, int $skorProbabilitas): array
    {
        $skor = $this->hitungSkor($skorDampak, $skorProbabilitas);
        $grade = $this->gradeUntukSkor($skor);

        return [
            'skor_risiko' => $skor,
            'grade_risiko' => $grade?->grade,
            'label' => $grade?->label,
            'warna_hex' => $grade?->warna_hex,
            'tindak_lanjut' => $grade?->tindak_lanjut,
        ];
    }

    /**
     * Hitung dari kode master (DMP1..DMP5 dan PRB1..PRB5). Mengembalikan null bila kode tidak dikenal.
     *
     * @return array{skor_risiko: int, grade_risiko: ?string, label: ?string, warna_hex: ?string, tindak_lanjut: ?string}|null
     */
    public function hitungDariKode(?string $dampakKode, ?string $probabilitasKode): ?array
    {
        if (!$dampakKode || !$probabilitasKode) {
            return null;
        }

        $skorDampak = $this->skorDampak($dampakKode);
        $skorProbabilitas = $this->skorProbabilitas($probabilitasKode);

        if ($skorDampak === null || $skorProbabilitas === null) {
            return null;
        }

        return $this->hitung($skorDampak, $skorProbabilitas);
    }

    /**
     * Matriks 5x5 untuk ditampilkan di UI: [skor dampak][skor probabilitas] => skor dan grade.
     *
     * @return array<int, array<int, array{skor: int, grade: ?string}>>
     */
    public function matriks(): array
    {
        $hasil = [];
        foreach (IkpDampak::orderBy('skor')->pluck('skor') as $dampak) {
            foreach (IkpProbabilitas::orderBy('skor')->pluck('skor') as $probabilitas) {
                $skor = $this->hitungSkor($dampak, $probabilitas);
                $hasil[$dampak][$probabilitas] = [
                    'skor' => $skor,
                    'grade' => $this->gradeUntukSkor($skor)?->grade,
                ];
            }
        }

        return $hasil;
    }

    /** Buang cache in-memory (berguna setelah data master diubah dalam proses yang sama). */
    public function refresh(): void
    {
        $this->aturanGrade = null;
        $this->skorDampak = [];
        $this->skorProbabilitas = [];
    }

    private function aturan(): Collection
    {
        return $this->aturanGrade ??= IkpGradeRisiko::orderBy('skor_min')->get();
    }

    private function skorDampak(string $kode): ?int
    {
        if (!array_key_exists($kode, $this->skorDampak)) {
            $this->skorDampak[$kode] = IkpDampak::where('kode', $kode)->value('skor');
        }

        return $this->skorDampak[$kode];
    }

    private function skorProbabilitas(string $kode): ?int
    {
        if (!array_key_exists($kode, $this->skorProbabilitas)) {
            $this->skorProbabilitas[$kode] = IkpProbabilitas::where('kode', $kode)->value('skor');
        }

        return $this->skorProbabilitas[$kode];
    }
}
