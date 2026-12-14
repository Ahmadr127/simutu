<?php

namespace App\Models\ManajemenRisiko;

use App\Models\tbl_unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpiAudit extends Model
{
    public const QUARTERS = ['Q1', 'Q2', 'Q3', 'Q4'];

    public const STATUS_BELUM_UPLOAD = 'belum_upload';
    public const STATUS_MENUNGGU = 'menunggu_verifikasi';
    public const STATUS_REVISI = 'revisi';
    public const STATUS_TERPENUHI = 'terpenuhi';
    public const STATUS_TIDAK_TERPENUHI = 'tidak_terpenuhi';

    public const STATUS_LABELS = [
        self::STATUS_BELUM_UPLOAD => 'Belum Upload',
        self::STATUS_MENUNGGU => 'Menunggu Verifikasi',
        self::STATUS_REVISI => 'Revisi',
        self::STATUS_TERPENUHI => 'Terpenuhi',
        self::STATUS_TIDAK_TERPENUHI => 'Tidak Terpenuhi',
    ];

    protected $table = 'tbl_spi_audits';

    protected $fillable = [
        'tahun',
        'quarter',
        'tanggal_audit',
        'unit_id',
        'judul_temuan',
        'rekomendasi',
        'status_verifikasi',
        'catatan_revisi',
        'verified_by',
        'verified_at',
        'created_by',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'tanggal_audit' => 'date',
        'unit_id' => 'integer',
        'verified_by' => 'integer',
        'verified_at' => 'datetime',
        'created_by' => 'integer',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(tbl_unit::class, 'unit_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(SpiAttachment::class, 'spi_audit_id')->orderByDesc('id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status_verifikasi] ?? ucfirst((string) $this->status_verifikasi);
    }

    public function nilaiCapaian(): int
    {
        return $this->status_verifikasi === self::STATUS_TERPENUHI ? 1 : 0;
    }

    public function unitBisaUpload(): bool
    {
        return in_array($this->status_verifikasi, [self::STATUS_BELUM_UPLOAD, self::STATUS_REVISI], true);
    }

    /**
     * Unit diperbolehkan menambah, mengganti, atau menghapus dokumen bukti
     * selama status belum diverifikasi final (Belum Upload, Menunggu Verifikasi, atau Revisi).
     */
    public function unitBisaKelolaBukti(): bool
    {
        return in_array($this->status_verifikasi, [
            self::STATUS_BELUM_UPLOAD,
            self::STATUS_MENUNGGU,
            self::STATUS_REVISI,
        ], true);
    }
}
