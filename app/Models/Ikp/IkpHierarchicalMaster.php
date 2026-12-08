<?php

namespace App\Models\Ikp;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Basis model master hierarkis IKP (Kode, Kode_Induk, Level).
 * Subclass cukup menentukan nama tabel.
 */
abstract class IkpHierarchicalMaster extends Model
{
    protected $fillable = [
        'kode',
        'kode_induk',
        'level',
        'nama',
        'keterangan',
        'status_data',
        'sumber',
        'urutan',
        'is_aktif',
    ];

    protected $casts = [
        'level' => 'integer',
        'urutan' => 'integer',
        'is_aktif' => 'boolean',
    ];

    public function induk(): BelongsTo
    {
        return $this->belongsTo(static::class, 'kode_induk', 'kode');
    }

    public function anak(): HasMany
    {
        return $this->hasMany(static::class, 'kode_induk', 'kode')->orderBy('urutan');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }

    public function scopeLevel(Builder $query, int $level): Builder
    {
        return $query->where('level', $level);
    }

    /** Hanya level paling atas (kode_induk kosong). */
    public function scopeRoot(Builder $query): Builder
    {
        return $query->whereNull('kode_induk');
    }

    /** Anak langsung dari kode tertentu, untuk dropdown bertingkat. */
    public function scopeAnakDari(Builder $query, ?string $kodeInduk): Builder
    {
        return $query->where('kode_induk', $kodeInduk)->orderBy('urutan');
    }
}
