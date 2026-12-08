<?php

namespace App\Models\ManajemenRisiko;

use App\Models\tbl_unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiskRegister extends Model
{
    public const KATEGORI_TINGKAT_RS = 'tingkat_rs';
    public const KATEGORI_TINGKAT_UNIT = 'tingkat_unit';
    public const KATEGORI_PPI = 'ppi';
    public const KATEGORI_K3 = 'k3';

    public const KATEGORI_LABELS = [
        self::KATEGORI_TINGKAT_RS => 'Risk Register Tingkat RS',
        self::KATEGORI_TINGKAT_UNIT => 'Risk Register Tingkat Unit',
        self::KATEGORI_PPI => 'Risk Register PPI',
        self::KATEGORI_K3 => 'Risk Register K3',
    ];

    protected $table = 'tbl_risk_registers';

    protected $fillable = [
        'kategori',
        'tahun',
        'unit_id',
        'pernyataan_risiko',
        'upaya_mitigasi',
        'keterangan_kendala',
        'status_aktif',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'unit_id' => 'integer',
        'status_aktif' => 'boolean',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(tbl_unit::class, 'unit_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function monitorings(): HasMany
    {
        return $this->hasMany(RiskMonitoring::class, 'risk_register_id')->orderBy('bulan');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(RiskAttachment::class, 'risk_register_id')->orderByDesc('id');
    }

    public function kategoriLabel(): string
    {
        return self::KATEGORI_LABELS[$this->kategori] ?? ucfirst((string) $this->kategori);
    }
}
