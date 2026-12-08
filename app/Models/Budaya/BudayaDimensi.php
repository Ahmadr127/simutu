<?php

namespace App\Models\Budaya;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudayaDimensi extends Model
{
    protected $table = 'tbl_budaya_dimensi';

    protected $fillable = ['kode', 'nama', 'nama_singkat', 'deskripsi', 'urutan', 'is_aktif'];

    protected $casts = [
        'urutan' => 'integer',
        'is_aktif' => 'boolean',
    ];

    public function subIndikator(): HasMany
    {
        return $this->hasMany(BudayaSubIndikator::class, 'dimensi_id')->orderBy('urutan');
    }

    public function skorTahunan(): HasMany
    {
        return $this->hasMany(BudayaSurveiDimensi::class, 'dimensi_id');
    }
}
