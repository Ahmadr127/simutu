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
    public const STATUS_MENUNGGU_MANAGER = 'menunggu_verifikasi_manager';
    public const STATUS_MENUNGGU = 'menunggu_verifikasi';
    public const STATUS_REVISI = 'revisi';
    public const STATUS_TERPENUHI = 'terpenuhi';
    public const STATUS_TIDAK_TERPENUHI = 'tidak_terpenuhi';

    public const STATUS_LABELS = [
        self::STATUS_BELUM_UPLOAD => 'Belum Upload',
        self::STATUS_MENUNGGU_MANAGER => 'Menunggu Verifikasi Manager',
        self::STATUS_MENUNGGU => 'Menunggu Verifikasi SPI',
        self::STATUS_REVISI => 'Revisi',
        self::STATUS_TERPENUHI => 'Terpenuhi',
        self::STATUS_TIDAK_TERPENUHI => 'Tidak Terpenuhi',
    ];

    protected $table = 'tbl_spi_audits';

    protected $fillable = [
        'temuan_group_id',
        'nomor_poin',
        'tahun',
        'quarter',
        'tanggal_audit',
        'unit_id',
        'judul_temuan',
        'rekomendasi',
        'status_verifikasi',
        'catatan_revisi',
        'manager_verified_by',
        'manager_verified_at',
        'manager_catatan',
        'verified_by',
        'verified_at',
        'created_by',
    ];

    protected $casts = [
        'nomor_poin' => 'integer',
        'tahun' => 'integer',
        'tanggal_audit' => 'date',
        'unit_id' => 'integer',
        'manager_verified_by' => 'integer',
        'manager_verified_at' => 'datetime',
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

    public function managerVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_verified_by');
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

    /**
     * Teks rekomendasi bersih tanpa prefix lama "Poin N. " agar tidak dobel dengan badge nomor poin.
     */
    public function cleanRekomendasiText(): string
    {
        $raw = trim((string) ($this->rekomendasi ?? ''));
        if ($raw === '') {
            return '';
        }

        return trim((string) preg_replace('/^Poin\s+\d+\.\s*/iu', '', $raw));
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
     * Cek generik apakah status temuan masih pada tahap awal/revisi/belum final.
     * Untuk pengecekan otorisasi berbasis role user, gunakan bisaKelolaBuktiOleh(User $user).
     */
    public function unitBisaKelolaBukti(): bool
    {
        return in_array($this->status_verifikasi, [
            self::STATUS_BELUM_UPLOAD,
            self::STATUS_REVISI,
            self::STATUS_MENUNGGU_MANAGER,
        ], true) || ($this->status_verifikasi === self::STATUS_MENUNGGU && $this->manager_verified_by === null);
    }

    /**
     * Aturan presisi kelola bukti (tambah / ganti / hapus file) berbasis status & role user:
     * - SPI / Administrator (cap_spi_verifikasi): selalu diizinkan.
     * - Status final (terpenuhi / tidak_terpenuhi): terkunci (false) untuk semua non-SPI.
     * - belum_upload / revisi / menunggu_verifikasi_manager: diizinkan bagi pemilik cap_spi_upload unit terkait.
     * - menunggu_verifikasi:
     *   * manager_verified_by === null (unit bypass tanpa Manager): diizinkan bagi cap_spi_upload unit terkait.
     *   * manager_verified_by !== null (sudah diverifikasi/diunggah Manager): hanya laporan_validator (Manager/Supervisor)
     *     unit terkait yang masih boleh memperbaiki sebelum SPI memutus final; Koordinator terkunci (false).
     */
    public function bisaKelolaBuktiOleh(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if ($user->hasPermission('cap_spi_verifikasi')) {
            return true;
        }

        if (!$user->hasPermission('cap_spi_upload') || !$user->hasUnit((int) $this->unit_id)) {
            return false;
        }

        if (in_array($this->status_verifikasi, [self::STATUS_TERPENUHI, self::STATUS_TIDAK_TERPENUHI], true)) {
            return false;
        }

        if (in_array($this->status_verifikasi, [
            self::STATUS_BELUM_UPLOAD,
            self::STATUS_REVISI,
            self::STATUS_MENUNGGU_MANAGER,
        ], true)) {
            return true;
        }

        if ($this->status_verifikasi === self::STATUS_MENUNGGU) {
            if ($this->manager_verified_by === null) {
                return true;
            }

            return $user->hasPermission('laporan_validator');
        }

        return false;
    }

    /**
     * Kunci pengelompokan temuan per (Batch/Judul + Unit) yang kompatibel dengan data lama tanpa temuan_group_id.
     */
    public function resolvedGroupKey(): string
    {
        $gid = trim((string) ($this->temuan_group_id ?? ''));
        if ($gid !== '') {
            return 'grp:' . $gid . '|u:' . (int) $this->unit_id;
        }

        $tgl = $this->tanggal_audit
            ? $this->tanggal_audit->format('Y-m-d')
            : ($this->created_at ? $this->created_at->format('Y-m-d') : '');

        return implode('|', [
            'legacy',
            (int) $this->tahun,
            (string) $this->quarter,
            $tgl,
            (int) $this->unit_id,
            mb_strtolower(trim((string) $this->judul_temuan)),
        ]);
    }
}
