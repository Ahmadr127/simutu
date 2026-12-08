<?php

namespace App\Models\ManajemenRisiko;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskAttachment extends Model
{
    public const JENIS_MITIGASI = 'mitigasi';
    public const JENIS_KEJADIAN_RCA = 'kejadian_rca';
    public const JENIS_LAINNYA = 'lainnya';

    public const JENIS_LABELS = [
        self::JENIS_MITIGASI => 'Bukti Mitigasi / Kajian',
        self::JENIS_KEJADIAN_RCA => 'Bukti Kejadian / Kronologis / RCA',
        self::JENIS_LAINNYA => 'Dokumen Lainnya',
    ];

    protected $table = 'tbl_risk_attachments';

    protected $fillable = [
        'risk_register_id',
        'monitoring_id',
        'jenis_dokumen',
        'file_name',
        'file_path',
        'file_size',
        'uploaded_by',
    ];

    protected $casts = [
        'risk_register_id' => 'integer',
        'monitoring_id' => 'integer',
        'file_size' => 'integer',
        'uploaded_by' => 'integer',
    ];

    public function riskRegister(): BelongsTo
    {
        return $this->belongsTo(RiskRegister::class, 'risk_register_id');
    }

    public function monitoring(): BelongsTo
    {
        return $this->belongsTo(RiskMonitoring::class, 'monitoring_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function jenisLabel(): string
    {
        return self::JENIS_LABELS[$this->jenis_dokumen] ?? ucfirst((string) $this->jenis_dokumen);
    }

    public function formattedSize(): string
    {
        if (!$this->file_size) {
            return '';
        }
        $kb = round($this->file_size / 1024, 1);

        return $kb >= 1024 ? round($kb / 1024, 2) . ' MB' : $kb . ' KB';
    }
}
