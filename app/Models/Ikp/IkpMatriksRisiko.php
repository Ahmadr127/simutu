<?php

namespace App\Models\Ikp;

use Illuminate\Database\Eloquent\Model;

class IkpMatriksRisiko extends Model
{
    protected $table = 'tbl_ikp_matriks_risiko';

    protected $fillable = [
        'dampak_skor',
        'probabilitas_skor',
        'grade',
    ];

    protected $casts = [
        'dampak_skor' => 'integer',
        'probabilitas_skor' => 'integer',
    ];
}
