<?php

namespace App\Models\Ikp;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Master opsi satu tingkat (sheet M_Opsi), dikelompokkan lewat kolom `kelompok`.
 */
class IkpOpsi extends Model
{
    public const PENANGGUNG_BIAYA = 'PENANGGUNG_BIAYA';
    public const JENIS_KELAMIN = 'JENIS_KELAMIN';
    public const JENIS_INSIDEN = 'JENIS_INSIDEN';
    public const PELAPOR_PERTAMA = 'PELAPOR_PERTAMA';
    public const KATEGORI_PASIEN = 'KATEGORI_PASIEN';
    public const TEMPAT_INSIDEN = 'TEMPAT_INSIDEN';
    public const UNIT_TERKAIT = 'UNIT_TERKAIT';
    public const TINDAK_LANJUT_OLEH = 'TINDAK_LANJUT_OLEH';
    public const TIPE_HARM = 'TIPE_HARM';
    public const DERAJAT_HARM = 'DERAJAT_HARM';
    public const CARA_DETEKSI = 'CARA_DETEKSI';
    public const DAMPAK_FASYANKES = 'DAMPAK_FASYANKES';
    public const YA_TIDAK = 'YA_TIDAK';

    protected $table = 'tbl_ikp_opsi';

    protected $fillable = [
        'kelompok',
        'kode',
        'nama',
        'urutan',
        'keterangan',
        'status_data',
        'sumber',
        'is_aktif',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'is_aktif' => 'boolean',
    ];

    public function scopeKelompok(Builder $query, string $kelompok): Builder
    {
        return $query->where('kelompok', $kelompok)->orderBy('urutan');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }
}
