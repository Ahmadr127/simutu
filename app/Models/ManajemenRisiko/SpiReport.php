<?php

namespace App\Models\ManajemenRisiko;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpiReport extends Model
{
    public const QUARTERS = ['Q1', 'Q2', 'Q3', 'Q4', 'Tahunan'];

    public const QUARTER_LABELS = [
        'Q1' => 'Triwulan I (Q1)',
        'Q2' => 'Triwulan II (Q2)',
        'Q3' => 'Triwulan III (Q3)',
        'Q4' => 'Triwulan IV (Q4)',
        'Tahunan' => 'Laporan Tahunan',
    ];

    protected $table = 'tbl_spi_reports';

    protected $fillable = [
        'tahun',
        'quarter',
        'judul_laporan',
        'ringkasan',
        'file_name',
        'file_path',
        'file_size',
        'uploaded_by',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'file_size' => 'integer',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function quarterLabel(): string
    {
        return self::QUARTER_LABELS[$this->quarter] ?? (string) $this->quarter;
    }

    public function formattedSize(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }
}
