<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Models\tbl_unit;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Cache ringan per-instance untuk daftar unit_id dan role permissions.
     *
     * @var array<int>|null
     */
    protected ?array $cachedUnitIds = null;
    protected ?array $cachedPermissions = null;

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
            $ids = Cache::remember("user_unit_ids_{$this->id}", 900, function (): array {
                return DB::table('tbl_user_unit')
                    ->where('user_id', $this->id)
                    ->orderBy('id')
                    ->pluck('unit_id')
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->values()
                    ->all();
            });
        }

        if (empty($ids) && !empty($this->unit_id)) {
            $ids = [(int) $this->unit_id];
        }

        $this->cachedUnitIds = $ids;

        return $ids;
    }

    /**
     * Reset cache internal & cache persisten unitIds setelah sync().
     */
    public function clearUnitIdsCache(): void
    {
        $this->cachedUnitIds = null;
        if ($this->id) {
            Cache::forget("user_unit_ids_{$this->id}");
        }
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
     * Cek apakah user memiliki wewenang lintas unit Indikator Mutu / PDSA (dinamis berbasis capability).
     */
    public function isKomiteMutu(): bool
    {
        return $this->hasPermission('cap_indikator_semua_unit');
    }

    /**
     * Check if user has permission to a specific menu key (ter-cache per role_id).
     */
    public function hasPermission($menuKey)
    {
        // Admin always has permission
        if ($this->role_id == 1) {
            return true;
        }

        if ($this->cachedPermissions === null) {
            $roleId = (int) $this->role_id;
            $keys = Cache::remember("role_permissions_{$roleId}", 1800, function () use ($roleId): array {
                return tbl_hak_akses::where('role_id', $roleId)
                    ->pluck('menu_key')
                    ->all();
            });
            $this->cachedPermissions = array_fill_keys($keys, true);
        }

        return isset($this->cachedPermissions[$menuKey]);
    }

    /**
     * Invalidasi cache hak akses untuk role_id tertentu saat diubah di menu Hak Akses.
     */
    public static function clearRolePermissionsCache(?int $roleId): void
    {
        if ($roleId && $roleId > 0) {
            Cache::forget("role_permissions_{$roleId}");
        }
    }
}
