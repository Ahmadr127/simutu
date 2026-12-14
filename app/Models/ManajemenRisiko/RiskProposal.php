<?php

namespace App\Models\ManajemenRisiko;

use App\Models\tbl_unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskProposal extends Model
{
    public const STATUS_DIAJUKAN = 'diajukan';
    public const STATUS_DITERIMA = 'diterima';
    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_LABELS = [
        self::STATUS_DIAJUKAN => 'Diajukan',
        self::STATUS_DITERIMA => 'Diterima',
        self::STATUS_DITOLAK => 'Ditolak',
    ];

    public const JENIS_RISIKO_DESCRIPTIONS = [
        'Strategis' => 'Implementasi rencana strategis, rencana bisnis, terkait tujuan organisasi, penetapan strategi internal/eksternal berdampak langsung.',
        'Keuangan' => 'Tekanan terhadap pendapatan & belanja organisasi, perubahan nilai uang, sistem simpan pinjam, klaim, dll.',
        'Kebijakan' => 'Penetapan kebijakan organisasi baik internal maupun eksternal yang berdampak langsung.',
        'Kepatuhan' => 'Kepatuhan terhadap hukum, peraturan perundang-undangan, dan ketentuan lain yang berlaku.',
        'Legal' => 'Tuntutan hukum dari konsumen, pemasok, dll. terhadap organisasi.',
        'Fraud' => 'Kecurangan yang disengaja oleh pihak internal yang merugikan keuangan negara atau organisasi.',
        'Reputasi' => 'Penurunan nilai, citra (image) masyarakat, dan tingkat kepercayaan publik/pemangku kepentingan eksternal.',
        'Operasional' => 'Penyediaan layanan, credentialing & staffing, klinis, parkir, laboratorium, radiologi, kegagalan proses internal/manusia/sistem, atau kejadian eksternal operasional.',
    ];

    public const NAMA_BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    protected $table = 'tbl_risk_proposals';

    protected $fillable = [
        'tahun_usulan',
        'bulan',
        'unit_id',
        'judul_risiko',
        'jenis_risiko',
        'uraian_usulan',
        'file_name',
        'file_path',
        'status_usulan',
        'catatan_mutu',
        'created_by',
    ];

    protected $casts = [
        'tahun_usulan' => 'integer',
        'bulan' => 'integer',
        'unit_id' => 'integer',
        'created_by' => 'integer',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(tbl_unit::class, 'unit_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status_usulan] ?? ucfirst((string) $this->status_usulan);
    }

    public function bulanLabel(): string
    {
        return $this->bulan ? (self::NAMA_BULAN[(int) $this->bulan] ?? (string) $this->bulan) : '-';
    }

    public function jenisRisikoDeskripsi(): ?string
    {
        if (!$this->jenis_risiko) {
            return null;
        }

        $dynamic = \App\Services\MasterCacheService::jenisRisikoDescriptions();

        return $dynamic[$this->jenis_risiko] ?? (self::JENIS_RISIKO_DESCRIPTIONS[$this->jenis_risiko] ?? null);
    }
}
