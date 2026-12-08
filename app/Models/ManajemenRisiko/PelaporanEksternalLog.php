<?php

namespace App\Models\ManajemenRisiko;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PelaporanEksternalLog extends Model
{
    protected $table = 'tbl_pelaporan_eksternal_logs';

    protected $fillable = [
        'master_id',
        'tahun',
        'bulan',
        'tanggal_lapor',
        'file_path',
        'file_name',
        'catatan',
        'uploaded_by',
    ];

    protected $casts = [
        'master_id' => 'integer',
        'tahun' => 'integer',
        'bulan' => 'integer',
        'tanggal_lapor' => 'date',
        'uploaded_by' => 'integer',
    ];

    public function master(): BelongsTo
    {
        return $this->belongsTo(PelaporanEksternalMaster::class, 'master_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isPdf(): bool
    {
        return str_ends_with(strtolower((string) $this->file_name), '.pdf');
    }
}
