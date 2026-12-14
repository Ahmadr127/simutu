<?php

namespace App\Models\Starkes;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StarkesEp extends Model
{
    protected $table = 'tbl_starkes_ep';

    public const OPSI_10_0   = '10-0';
    public const OPSI_10_5_0 = '10-5-0';

    public const VALID_OPSI_SKOR = [
        self::OPSI_10_5_0,
        self::OPSI_10_0,
    ];

    protected $fillable = [
        'bab_id',
        'kode_ep',
        'elemen_penilaian',
        'kode_metode',
        'bukti_regulasi',
        'metode_audit',
        'opsi_skor',
        'urutan',
        'is_aktif',
    ];

    protected $casts = [
        'bab_id'   => 'integer',
        'urutan'   => 'integer',
        'is_aktif' => 'boolean',
    ];

    public function bab(): BelongsTo
    {
        return $this->belongsTo(StarkesBab::class, 'bab_id');
    }

    public function penilaians(): HasMany
    {
        return $this->hasMany(StarkesPenilaian::class, 'ep_id');
    }

    /**
     * Daftar nilai skor yang diizinkan untuk EP ini.
     *
     * @return array<int, string>
     */
    public function allowedScores(): array
    {
        if ($this->opsi_skor === self::OPSI_10_0) {
            return ['10', '0', 'TDD'];
        }

        return ['10', '5', '0', 'TDD'];
    }

    public function isRegulasiOnly(): bool
    {
        return $this->opsi_skor === self::OPSI_10_0;
    }
}
