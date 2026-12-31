<?php

namespace App\Models;

use App\Services\MasterCacheService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class tbl_kamus_indikator extends Model
{
    use HasFactory;

    public const KATEGORI_LIST = [
        'Prioritas Unit',
        'Nasional',
        'Prioritas RS',
        'Mutu Kontrak Klinis',
        'Mutu Kontrak Manajemen',
        'Mutu Unit',
    ];

    /** Urutan baku sistem (sama dengan urutan sorting tabel & legenda) untuk dropdown filter. */
    public const KATEGORI_FILTER_ORDER = [
        'Nasional',
        'Prioritas RS',
        'Prioritas Unit',
        'Mutu Kontrak Klinis',
        'Mutu Kontrak Manajemen',
        'Mutu Unit',
    ];

    public const KONTRAK_KATEGORI = [
        'Mutu Kontrak Klinis',
        'Mutu Kontrak Manajemen',
    ];

    public const PROFILE_TEXT_FIELDS = [
        'dasar_pemikiran',
        'tujuan',
        'definisi_operasional',
        'satuan_pengukuran',
        'numerator',
        'denominator',
        'target_pencapaian',
        'kriteria_inklusi',
        'kriteria_eksklusi',
        'formula',
        'metode_pengumpulan_data',
        'sumber_data',
        'instrumen_pengambilan_data',
        'populasi',
        'sampel',
        'penanggung_jawab',
    ];

    public const PROFILE_ID_FIELDS = [
        'dimensi_mutu_id',
        'jenis_indikator_id',
        'periode_pengumpulan_data_id',
        'periode_analisis_data_id',
        'penyajian_data_id',
    ];

    protected $table = 'tbl_kamus_indikator';

    protected $fillable = [
        'kategori_indikator',
        'dasar_pemikiran',
        'tujuan',
        'definisi_operasional',
        'jenis_indikator_id',
        'satuan_pengukuran',
        'numerator',
        'denominator',
        'target_pencapaian',
        'kriteria_inklusi',
        'kriteria_eksklusi',
        'formula',
        'metode_pengumpulan_data',
        'sumber_data',
        'instrumen_pengambilan_data',
        'populasi',
        'sampel',
        'penanggung_jawab',
        'indikator_id',
        'kategori_id',
        'dimensi_mutu_id',
        'periode_pengumpulan_data_id',
        'periode_analisis_data_id',
        'penyajian_data_id',
        'profil_verified_by',
        'profil_verified_at',
        'profil_verified_note',
    ];

    protected $casts = [
        'profil_verified_at' => 'datetime',
    ];

    public function profilVerifier()
    {
        return $this->belongsTo(User::class, 'profil_verified_by');
    }

    /**
     * Cek apakah user berhak memverifikasi Profil Indikator (Manager/Supervisor unit terkait atau Administrator).
     * Kategori INM/Nasional dikelola Tim Mutu sehingga tidak diverifikasi Manager.
     */
    public static function canUserVerifyProfil(?User $user, ?object $row = null): bool
    {
        if (!$user) {
            return false;
        }

        $isSuperAdmin = (int) $user->role_id === 1;
        if (!$isSuperAdmin && !$user->hasPermission('laporan_validator')) {
            return false;
        }

        if ($row === null) {
            return true;
        }

        if (self::isInmKategori($row->kategori_indikator ?? null)) {
            return false;
        }

        if ($isSuperAdmin) {
            return true;
        }

        $unitId = (int) ($row->unit_id ?? 0);

        return $unitId > 0 && $user->hasUnit($unitId);
    }

    /**
     * Ambil seluruh unit_id yang memiliki minimal 1 user aktif ber-izin laporan_validator
     * (Manager / Supervisor, tidak menghitung Administrator #1) dalam 1 batch query (0 N+1).
     *
     * @return array<int>
     */
    public static function unitIdsWithActiveValidator(): array
    {
        $validatorRoleIds = DB::table('tbl_hak_akses')
            ->where('menu_key', 'laporan_validator')
            ->where('role_id', '!=', 1)
            ->pluck('role_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($validatorRoleIds)) {
            return [];
        }

        $activeValidatorUserIds = DB::table('users')
            ->where('status_user', 'aktif')
            ->whereIn('role_id', $validatorRoleIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($activeValidatorUserIds)) {
            return [];
        }

        $primaryUnits = DB::table('users')
            ->whereIn('id', $activeValidatorUserIds)
            ->whereNotNull('unit_id')
            ->pluck('unit_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $pivotUnits = DB::table('tbl_user_unit')
            ->whereIn('user_id', $activeValidatorUserIds)
            ->pluck('unit_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return array_values(array_unique(array_filter(
            array_merge($primaryUnits, $pivotUnits),
            fn (int $id) => $id > 0
        )));
    }

    public static function isKontrakKategori(array|string|null $kategori): bool
    {
        if (is_array($kategori)) {
            $items = $kategori;
        } else {
            $items = array_map('trim', explode(',', (string) ($kategori ?? '')));
        }

        foreach ($items as $item) {
            if (in_array($item, self::KONTRAK_KATEGORI, true)) {
                return true;
            }
        }

        return false;
    }

    public static function isPlaceholderValue(?string $val): bool
    {
        $norm = strtolower(trim((string) ($val ?? '')));

        return $norm === '' || in_array($norm, ['test', '-', 'n/a', 'na', 'null'], true);
    }

    /**
     * Cek apakah seluruh field inti Profil Indikator sudah terisi nyata (bukan null/kosong/placeholder 'test').
     * Untuk indikator bertipe absolut, kolom denominator profil bersifat opsional agar tidak memblokir kelengkapan.
     */
    public static function isProfileComplete(?object $row, ?string $tipePengukuran = null): bool
    {
        if (!$row) {
            return false;
        }

        $resolvedTipe = strtolower(trim((string) ($tipePengukuran ?? ($row->tipe_pengukuran ?? ''))));
        $isAbsolut = $resolvedTipe === tbl_indikator::TIPE_ABSOLUT
            || strtolower(trim((string) ($row->satuan_pengukuran ?? ''))) === 'absolut';

        foreach (self::PROFILE_ID_FIELDS as $col) {
            $val = trim((string) ($row->{$col} ?? ''));
            if ($val === '' || $val === '0') {
                return false;
            }
        }

        foreach (self::PROFILE_TEXT_FIELDS as $col) {
            if ($isAbsolut && $col === 'denominator') {
                continue;
            }
            if (self::isPlaceholderValue($row->{$col} ?? null)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Format teks default target_pencapaian dari arah_target, target numerik, & tipe_pengukuran bila belum diisi manual.
     */
    public static function formatDefaultTargetPencapaian(
        string $arahTarget,
        $targetIndikator = null,
        $targetMin = null,
        $targetMax = null,
        string $tipePengukuran = tbl_indikator::TIPE_PERSENTASE
    ): ?string {
        $isAbsolut = strtolower(trim($tipePengukuran)) === tbl_indikator::TIPE_ABSOLUT;

        $fmt = static function ($v): string {
            if ($v === null || $v === '') {
                return '';
            }
            $s = number_format((float) $v, 2, '.', '');
            return rtrim(rtrim($s, '0'), '.');
        };

        if ($arahTarget === 'range') {
            $min = $fmt($targetMin);
            $max = $fmt($targetMax);
            if ($min === '' || $max === '') {
                return null;
            }
            return $isAbsolut ? "{$min} - {$max}" : "{$min}% - {$max}%";
        }

        $val = $fmt($targetIndikator);
        if ($val === '') {
            return null;
        }

        if ($isAbsolut) {
            if (abs((float) $targetIndikator) < 0.00001) {
                return '0';
            }
            $symbol = $arahTarget === 'lebih_kecil' ? '≤' : '≥';
            return "{$symbol} {$val}";
        }

        $symbol = $arahTarget === 'lebih_kecil' ? '≤' : '≥';

        return "{$symbol} {$val}%";
    }

    public static function isInmKategori(array|string|null $kategori): bool
    {
        $items = is_array($kategori)
            ? $kategori
            : array_map('trim', explode(',', (string) ($kategori ?? '')));

        foreach ($items as $item) {
            $norm = strtolower(trim((string) $item));
            if ($norm === 'nasional' || $norm === 'inm' || str_contains($norm, 'nasional')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Hak melengkapi/edit Profil Indikator berbasis capability dinamis (`cap_profil_edit`).
     * Role tanpa `cap_profil_edit` (seperti Staff, Direktur, SPI) bersifat read-only.
     * Khusus kategori INM (Nasional): wajib memiliki `cap_profil_edit` sekaligus `cap_indikator_semua_unit`
     * (Administrator & Tim Mutu).
     */
    public static function canUserEditProfil(?User $user, array|string|object|null $indikatorOrKategori = null): bool
    {
        if (!$user || !$user->hasPermission('cap_profil_edit')) {
            return false;
        }

        if ($indikatorOrKategori !== null) {
            $kategori = is_object($indikatorOrKategori)
                ? ($indikatorOrKategori->kategori_indikator ?? null)
                : $indikatorOrKategori;

            if (self::isInmKategori($kategori)) {
                return $user->hasPermission('cap_indikator_semua_unit');
            }
        }

        return true;
    }
}
