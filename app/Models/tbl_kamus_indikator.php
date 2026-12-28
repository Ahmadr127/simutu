<?php

namespace App\Models;

use App\Services\MasterCacheService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
    ];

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
     * Role yang boleh melengkapi/edit Profil Indikator: Admin/Tim Mutu & pimpinan/PIC unit.
     * Role Staff bersifat read-only (hanya Lihat & Export PDF).
     * Khusus kategori INM (Nasional): HANYA pemilik cap_indikator_semua_unit (Admin/Tim Mutu/Direktur).
     */
    public static function canUserEditProfil(?User $user, array|string|object|null $indikatorOrKategori = null): bool
    {
        if (!$user) {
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

        if ($user->hasPermission('cap_indikator_semua_unit')) {
            return true;
        }

        $roles = MasterCacheService::rolesById();
        $roleName = strtolower(trim((string) ($roles[(int) $user->role_id] ?? '')));

        return in_array($roleName, [
            'administrator',
            'tim mutu',
            'manager',
            'koordinator',
            'penanggung jawab',
            'kepala unit',
            'kepala',
            'supervisor',
        ], true);
    }
}
