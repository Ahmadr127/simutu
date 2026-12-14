<?php

namespace App\Models\ManajemenRisiko;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MasterJenisRisiko extends Model
{
    protected $table = 'tbl_master_jenis_risiko';

    protected $fillable = [
        'nama',
        'keterangan',
        'urutan',
        'is_aktif',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'is_aktif' => 'boolean',
    ];

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }
}
