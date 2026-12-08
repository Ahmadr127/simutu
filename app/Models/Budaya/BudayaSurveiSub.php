<?php

namespace App\Models\Budaya;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudayaSurveiSub extends Model
{
    protected $table = 'tbl_budaya_survei_sub';

    protected $fillable = ['survei_id', 'sub_indikator_id', 'skor'];

    protected $casts = [
        'survei_id' => 'integer',
        'sub_indikator_id' => 'integer',
        'skor' => 'float',
    ];

    public function survei(): BelongsTo
    {
        return $this->belongsTo(BudayaSurvei::class, 'survei_id');
    }

    public function subIndikator(): BelongsTo
    {
        return $this->belongsTo(BudayaSubIndikator::class, 'sub_indikator_id');
    }
}
