<?php

namespace App\Models\ManajemenRisiko;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiskMonitoring extends Model
{
    public const STATUS_TIDAK_ADA = 'tidak_ada_kejadian';
    public const STATUS_ADA = 'ada_kejadian';

    public const STATUS_LABELS = [
        self::STATUS_TIDAK_ADA => 'Tidak Ada Kejadian',
        self::STATUS_ADA => 'Ada Kejadian',
    ];

    protected $table = 'tbl_risk_monitorings';

    protected $fillable = [
        'risk_register_id',
        'tahun',
        'bulan',
        'status_kejadian',
        'evaluasi',
        'kronologis',
        'redesign_mitigasi',
        'kendala_bulan',
        'rencana_tindak_lanjut',
        'updated_by',
    ];

    protected $casts = [
        'risk_register_id' => 'integer',
        'tahun' => 'integer',
        'bulan' => 'integer',
        'updated_by' => 'integer',
    ];

    public function riskRegister(): BelongsTo
    {
        return $this->belongsTo(RiskRegister::class, 'risk_register_id');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(RiskAttachment::class, 'monitoring_id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status_kejadian] ?? '-';
    }
}
