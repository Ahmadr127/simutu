<?php

namespace App\Models\Ikp;

use App\Models\tbl_unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IkpNotification extends Model
{
    public const REASON_UNIT_UPLOAD = 'unit_upload';
    public const REASON_IKP_SELESAI = 'ikp_selesai';

    protected $table = 'tbl_ikp_notifications';

    protected $fillable = [
        'ikp_id',
        'unit_id',
        'assigned_by',
        'nomor_ikp',
        'catatan',
        'tenggat_tanggal',
        'assigned_at',
        'is_resolved',
        'resolved_at',
        'resolved_by',
        'resolved_reason',
    ];

    protected $casts = [
        'ikp_id' => 'integer',
        'unit_id' => 'integer',
        'assigned_by' => 'integer',
        'tenggat_tanggal' => 'date',
        'assigned_at' => 'datetime',
        'is_resolved' => 'boolean',
        'resolved_at' => 'datetime',
        'resolved_by' => 'integer',
    ];

    public function ikp(): BelongsTo
    {
        return $this->belongsTo(Ikp::class, 'ikp_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(tbl_unit::class, 'unit_id');
    }

    public function penugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function penyelesai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isOverdue(): bool
    {
        return !$this->is_resolved && $this->tenggat_tanggal && $this->tenggat_tanggal->isPast();
    }
}
