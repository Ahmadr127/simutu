<?php

namespace App\Models\Ikp;

use Illuminate\Database\Eloquent\Model;

/** Skala probabilitas 1 sampai 5 (sheet M_Dampak_Prob bagian B). */
class IkpProbabilitas extends Model
{
    protected $table = 'tbl_ikp_probabilitas';

    protected $fillable = [
        'kode',
        'skor',
        'kategori',
        'keterangan_frekuensi',
        'status_data',
        'sumber',
    ];

    protected $casts = [
        'skor' => 'integer',
    ];
}
