<?php

namespace App\Models\Budaya;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudayaSurveiDimensi extends Model
{
    protected $table = 'tbl_budaya_survei_dimensi';

    protected $fillable = ['survei_id', 'dimensi_id', 'skor', 'catatan'];

    protected $casts = [
        'survei_id' => 'integer',
        'dimensi_id' => 'integer',
        'skor' => 'float',
    ];

    public function survei(): BelongsTo
    {
        return $this->belongsTo(BudayaSurvei::class, 'survei_id');
    }

    public function dimensi(): BelongsTo
    {
        return $this->belongsTo(BudayaDimensi::class, 'dimensi_id');
    }
}
