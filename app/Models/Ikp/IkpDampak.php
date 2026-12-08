<?php

namespace App\Models\Ikp;

use Illuminate\Database\Eloquent\Model;

/** Skala dampak 1 sampai 5 (sheet M_Dampak_Prob bagian A). */
class IkpDampak extends Model
{
    protected $table = 'tbl_ikp_dampak';

    protected $fillable = [
        'kode',
        'skor',
        'kategori',
        'definisi',
        'padanan_aplikasi_lama',
        'status_data',
        'sumber',
    ];

    protected $casts = [
        'skor' => 'integer',
    ];
}
