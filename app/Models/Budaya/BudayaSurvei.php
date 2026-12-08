<?php

namespace App\Models\Budaya;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudayaSurvei extends Model
{
    protected $table = 'tbl_budaya_survei';

    protected $fillable = [
        'tahun',
        'versi_kuesioner',
        'bulan_pelaksanaan',
        'jumlah_responden',
        'catatan_tindak_lanjut',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'jumlah_responden' => 'integer',
    ];

    public function skorDimensi(): HasMany
    {
        return $this->hasMany(BudayaSurveiDimensi::class, 'survei_id');
    }

    public function skorSub(): HasMany
    {
        return $this->hasMany(BudayaSurveiSub::class, 'survei_id');
    }
}
