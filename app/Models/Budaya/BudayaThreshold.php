<?php

namespace App\Models\Budaya;

use Illuminate\Database\Eloquent\Model;

class BudayaThreshold extends Model
{
    protected $table = 'tbl_budaya_threshold';

    protected $fillable = [
        'batas_tinggi',
        'batas_rendah',
        'label_tinggi',
        'label_rendah',
        'label_fokus',
        'warna_tinggi',
        'warna_rendah',
        'warna_fokus',
    ];

    protected $casts = [
        'batas_tinggi' => 'float',
        'batas_rendah' => 'float',
    ];
}
