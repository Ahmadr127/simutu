<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpmUnit extends Model
{
    use HasFactory;

    protected $table = 'tbl_spm_unit';

    protected $fillable = [
        'spm_id',
        'unit_id',
        'urutan',
    ];

    protected $casts = [
        'spm_id' => 'integer',
        'unit_id' => 'integer',
        'urutan' => 'integer',
    ];

    public function spm()
    {
        return $this->belongsTo(Spm::class, 'spm_id');
    }

    public function unit()
    {
        return $this->belongsTo(tbl_unit::class, 'unit_id');
    }
}
