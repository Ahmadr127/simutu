<?php

namespace App\Models\Starkes;

use Illuminate\Database\Eloquent\Model;

class StarkesAturan extends Model
{
    protected $table = 'tbl_starkes_aturan';

    protected $fillable = [
        'batas_hijau',
        'batas_kuning',
        'label_hijau',
        'label_kuning',
        'label_merah',
        'warna_hijau',
        'warna_kuning',
        'warna_merah',
    ];

    protected $casts = [
        'batas_hijau'  => 'float',
        'batas_kuning' => 'float',
    ];
}
