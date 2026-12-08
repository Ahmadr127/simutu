<?php

namespace App\Models\Ikp;

use Illuminate\Database\Eloquent\Model;

/** Aturan grading risiko: rentang skor per grade (biru, hijau, kuning, merah). */
class IkpGradeRisiko extends Model
{
    public const BIRU = 'biru';
    public const HIJAU = 'hijau';
    public const KUNING = 'kuning';
    public const MERAH = 'merah';

    protected $table = 'tbl_ikp_grade_risiko';

    protected $fillable = [
        'grade',
        'label',
        'skor_min',
        'skor_max',
        'tindak_lanjut',
        'warna_hex',
    ];

    protected $casts = [
        'skor_min' => 'integer',
        'skor_max' => 'integer',
    ];
}
