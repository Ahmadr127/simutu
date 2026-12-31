<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpmHasilAnalisa extends Model
{
    use HasFactory;

    protected $table = 'tbl_spm_hasil_analisa';

    protected $guarded = [];

    public function spm()
    {
        return $this->belongsTo(Spm::class, 'spm_id');
    }

    public function unit()
    {
        return $this->belongsTo(tbl_unit::class, 'unit_id');
    }
}
