<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use App\Models\tbl_unit;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Cache ringan per-instance untuk daftar unit_id milik user.
     *
     * @var array<int>|null
     */
    protected ?array $cachedUnitIds = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama_lengkap',
        'nip',
        'username',
        'email',
        'password',
        'role_id',
        'unit_id',
        'profesi',
        'atasan_langsung',
        'status_user',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Unit utama (Primary/Default Unit) untuk kompatibilitas mundur.
     */
    public function unit()
    {
        return $this->belongsTo(tbl_unit::class, 'unit_id');
    }

    /**
     * Relasi Multi-Unit melalui tabel pivot tbl_user_unit.
     */
    public function units()
    {
        return $this->belongsToMany(tbl_unit::class, 'tbl_user_unit', 'user_id', 'unit_id')
            ->withTimestamps();
    }

    public function role()
    {
        return $this->belongsTo(tbl_role::class, 'role_id');
    }

    /**
     * Mengembalikan seluruh ID unit milik user dari tbl_user_unit
     * (dengan fallback ke [$this->unit_id] jika pivot kosong).
     *
     * @return array<int>
     */
    public function unitIds(): array
    {
        if ($this->cachedUnitIds !== null) {
            return $this->cachedUnitIds;
        }

        if ($this->relationLoaded('units')) {
            $ids = $this->units->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();
        } else {
            $ids = DB::table('tbl_user_unit')
                ->where('user_id', $this->id)
                ->orderBy('id')
                ->pluck('unit_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        if (empty($ids) && !empty($this->unit_id)) {
            $ids = [(int) $this->unit_id];
        }

        $this->cachedUnitIds = $ids;

        return $ids;
    }

    /**
     * Reset cache internal unitIds setelah sync().
     */
    public function clearUnitIdsCache(): void
    {
        $this->cachedUnitIds = null;
    }

    /**
     * Cek apakah user memiliki akses ke unit tertentu.
     */
    public function hasUnit(int $unitId): bool
    {
        return in_array($unitId, $this->unitIds(), true);
    }

    /**
     * Cek apakah user mengelola lebih dari 1 unit.
     */
    public function hasMultipleUnits(): bool
    {
        return count($this->unitIds()) > 1;
    }

    /**
     * Cek apakah user adalah Komite Mutu / Admin (memiliki akses unit_id 1 atau 2).
     */
    public function isKomiteMutu(): bool
    {
        return !empty(array_intersect($this->unitIds(), [1, 2]));
    }

    /**
     * Cek apakah user adalah Satuan Pengawasan Internal (SPI) berdasarkan role atau unit.
     */
    public function isSpi(): bool
    {
        $roleName = strtolower(trim((string) ($this->role?->nama_role ?? '')));
        if ($roleName === 'spi') {
            return true;
        }

        $unitIds = $this->unitIds();
        if (empty($unitIds)) {
            return false;
        }

        return DB::table('tbl_unit')
            ->whereIn('id', $unitIds)
            ->where(function ($q) {
                $q->whereRaw('LOWER(TRIM(kode_unit)) = ?', ['spi'])
                    ->orWhereRaw('LOWER(TRIM(nama_unit)) = ?', ['spi']);
            })
            ->exists();
    }

    /**
     * Cek apakah user adalah Direktur berdasarkan role atau unit.
     */
    public function isDirektur(): bool
    {
        $roleName = strtolower(trim((string) ($this->role?->nama_role ?? '')));
        if ($roleName === 'direktur') {
            return true;
        }

        $unitIds = $this->unitIds();
        if (empty($unitIds)) {
            return false;
        }

        return DB::table('tbl_unit')
            ->whereIn('id', $unitIds)
            ->where(function ($q) {
                $q->whereRaw('LOWER(TRIM(kode_unit)) = ?', ['dir'])
                    ->orWhereRaw('LOWER(TRIM(nama_unit)) = ?', ['direktur']);
            })
            ->exists();
    }

    /**
     * Check if user has permission to a specific menu key
     */
    public function hasPermission($menuKey)
    {
        // Admin always has permission
        if ($this->role_id == 1) {
            return true;
        }

        return tbl_hak_akses::where('role_id', $this->role_id)
            ->where('menu_key', $menuKey)
            ->exists();
    }
}
