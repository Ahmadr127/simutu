<?php

namespace App\Models\Starkes;

use App\Models\tbl_periode;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StarkesPenilaian extends Model
{
    protected $table = 'tbl_starkes_penilaian';

    public const STATUS_BELUM   = 'belum';
    public const STATUS_PROSES  = 'proses';
    public const STATUS_SELESAI = 'selesai';

    public const STATUS_TL_LABELS = [
        self::STATUS_BELUM   => 'Belum Ditindaklanjuti',
        self::STATUS_PROSES  => 'Dalam Proses',
        self::STATUS_SELESAI => 'Selesai',
    ];

    protected $fillable = [
        'periode_id',
        'ep_id',
        'unit_id',
        'skor',
        'temuan',
        'rekomendasi_rtl',
        'pic',
        'target_selesai',
        'status_tl',
        'dinilai_oleh',
        'dinilai_at',
    ];

    protected $casts = [
        'periode_id'     => 'integer',
        'ep_id'          => 'integer',
        'unit_id'        => 'integer',
        'target_selesai' => 'date',
        'dinilai_oleh'   => 'integer',
        'dinilai_at'     => 'datetime',
    ];

    public function periode(): BelongsTo
    {
        return $this->belongsTo(tbl_periode::class, 'periode_id');
    }

    public function ep(): BelongsTo
    {
        return $this->belongsTo(StarkesEp::class, 'ep_id');
    }

    public function penilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dinilai_oleh');
    }

    public function isTemuan(): bool
    {
        return in_array((string) $this->skor, ['5', '0'], true);
    }

    public function statusTlLabel(): string
    {
        return self::STATUS_TL_LABELS[$this->status_tl] ?? '-';
    }
}
