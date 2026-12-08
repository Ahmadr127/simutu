<?php

namespace App\Models\Ikp;

use Illuminate\Database\Eloquent\Model;

/** Referensi ringkas blok ICD-10 untuk field cedera, kausa cedera, dan diagnosa patofisiologi. */
class IkpRefIcd10 extends Model
{
    protected $table = 'tbl_ikp_ref_icd10';

    protected $fillable = [
        'kelompok',
        'kode_rentang',
        'deskripsi',
        'dipakai_pada',
    ];
}
