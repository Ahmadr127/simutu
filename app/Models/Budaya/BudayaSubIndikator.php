<?php

namespace App\Models\Budaya;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudayaSubIndikator extends Model
{
    protected $table = 'tbl_budaya_sub_indikator';

    protected $fillable = ['dimensi_id', 'kode', 'nama', 'urutan', 'is_aktif'];

    protected $casts = [
        'dimensi_id' => 'integer',
        'urutan' => 'integer',
        'is_aktif' => 'boolean',
    ];

    public function dimensi(): BelongsTo
    {
        return $this->belongsTo(BudayaDimensi::class, 'dimensi_id');
    }

    public function skorTahunan(): HasMany
    {
        return $this->hasMany(BudayaSurveiSub::class, 'sub_indikator_id');
    }
}
