<?php

namespace App\Models\Ikp;

use App\Models\tbl_unit;
use App\Models\User;
use App\Services\Ikp\RisikoIkpService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Laporan Insiden Keselamatan Pasien (sheet Form_IKP).
 *
 * Skor dan grade risiko dihitung otomatis di backend setiap kali dampak/probabilitas berubah.
 */
class Ikp extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_DILAPORKAN = 'dilaporkan';
    public const STATUS_INVESTIGASI = 'investigasi';
    public const STATUS_DITUGASKAN = 'ditugaskan';
    public const STATUS_SELESAI = 'selesai';

    // Kategori SLA Respon Time pelaporan (selisih tgl_waktu_insiden -> waktu_submit)
    public const RT_LT_24H = 'lt_24h';     // <= 24 jam (< 1x24 jam — kandidat champion)
    public const RT_24_48H = '24_48h';     // > 24 jam s/d <= 48 jam (1-2x24 jam)
    public const RT_GT_48H = 'gt_48h';     // > 48 jam (> 2x24 jam — terlambat lapor)

    // Kode opsi TINDAK_LANJUT_OLEH yang memerlukan rincian "Terdiri dari..." (Tim & Petugas lainnya)
    public const TINDAK_LANJUT_DETAIL_CODES = ['TL-01', 'TL-05'];

    // Field multi-pilihan pada tbl_ikp_opsi_pilihan
    public const FIELD_UNIT_TERKAIT = 'unit_terkait';
    public const FIELD_TIPE_HARM = 'tipe_harm';

    // Field multi-pilihan pada tbl_ikp_checklist_pilihan
    public const FIELD_MITIGASI_PASIEN = 'mitigasi_pasien';
    public const FIELD_MITIGASI_FASYANKES = 'mitigasi_fasyankes';
    public const FIELD_MITIGASI_PENYEBAB = 'mitigasi_penyebab';
    public const FIELD_PERBAIKAN_PASIEN = 'perbaikan_pasien';
    public const FIELD_PERBAIKAN_FASYANKES = 'perbaikan_fasyankes';
    public const FIELD_RISIKO_PASIEN = 'risiko_pasien';
    public const FIELD_RISIKO_PETUGAS = 'risiko_petugas';
    public const FIELD_RISIKO_FASYANKES = 'risiko_fasyankes';
    public const FIELD_RISIKO_FAKTOR = 'risiko_faktor';

    /** Daftar field checklist beserta kode induk pada master tbl_ikp_checklist_tindakan. */
    public const CHECKLIST_FIELDS = [
        self::FIELD_MITIGASI_PASIEN => 'CK01.01',
        self::FIELD_MITIGASI_FASYANKES => 'CK01.02',
        self::FIELD_MITIGASI_PENYEBAB => 'CK01.03',
        self::FIELD_PERBAIKAN_PASIEN => 'CK02.01',
        self::FIELD_PERBAIKAN_FASYANKES => 'CK02.02',
        self::FIELD_RISIKO_PASIEN => 'CK03.01',
        self::FIELD_RISIKO_PETUGAS => 'CK03.02',
        self::FIELD_RISIKO_FASYANKES => 'CK03.03',
        self::FIELD_RISIKO_FAKTOR => 'CK03.04',
    ];

    // 7 kelompok umur resmi Formulir Laporan Insiden Internal RS Azra
    public const KELOMPOK_UMUR_BRACKETS = [
        '0-1 bulan',
        '> 1 bulan - 1 tahun',
        '> 1 tahun – 5 tahun',
        '> 5 tahun – 15 tahun',
        '> 15 tahun – 30 tahun',
        '> 30 tahun – 65 tahun',
        '> 65 tahun',
    ];

    protected $table = 'tbl_ikp';

    protected $fillable = [
        'status_laporan', 'unit_id', 'created_by', 'updated_by',
        // A. Data pasien
        'nama_pasien', 'no_rm', 'ruang',
        'umur_hari', 'umur_bulan', 'umur_tahun', 'penanggung_biaya_kode', 'jenis_kelamin_kode', 'tgl_pelayanan',
        // B. Rincian kejadian
        'tgl_waktu_insiden', 'waktu_submit', 'response_time_hours', 'response_time_category',
        'insiden', 'kronologis', 'jenis_insiden_kode', 'spesialisasi_kode',
        'dampak_kode', 'probabilitas_kode', 'skor_risiko', 'grade_risiko',
        'grade_label_snapshot', 'grade_warna_snapshot',
        'pelapor_pertama_kode', 'kategori_pasien_kode', 'tempat_insiden_kode', 'tempat_insiden_detail',
        'tindak_lanjut_segera', 'tindak_lanjut_oleh_kode', 'tindak_lanjut_oleh_detail', 'insiden_sama_pelayanan_lain_kode',
        // C. Hasil investigasi dan analisa
        'tipe_insiden_kode', 'sub_tipe_insiden_kode',
        'cedera_icd10_kode', 'cedera_icd10_deskripsi',
        'kausa_cedera_icd10_kode', 'kausa_cedera_icd10_deskripsi',
        'diagnosa_patofisiologi_kode', 'diagnosa_patofisiologi_deskripsi',
        'derajat_harm_kode', 'masalah', 'penyebab_langsung', 'akar_masalah',
        'root_cause_kategori_kode', 'root_cause_sub_kode',
        'orang_terlibat_kode', 'orang_terlibat_jenis_kode',
        'proses_level1_kode', 'proses_level2_kode', 'proses_level3_kode',
        'cara_deteksi_kode', 'dampak_fasyankes_kode',
        'rekomendasi', 'tindakan_akan_dilakukan', 'pembelajaran', 'safety_alert',
        // D. Rekomendasi & Tindak Lanjut Tim Mutu + SKP + Just Culture
        'skp_kode', 'rekomendasi_mutu', 'tindak_lanjut_mutu',
        'rekomendasi_updated_by', 'rekomendasi_updated_at',
        'just_culture_data', 'just_culture_kategori', 'just_culture_kesimpulan',
        'just_culture_updated_by', 'just_culture_updated_at',
        // E. Penugasan Tindak Lanjut & Penyelesaian (Tab 6)
        'catatan_tugas', 'tenggat_tugas', 'ditugaskan_by', 'ditugaskan_at', 'selesai_by', 'selesai_at',
    ];

    protected $casts = [
        'umur_hari' => 'integer',
        'umur_bulan' => 'integer',
        'umur_tahun' => 'integer',
        'skor_risiko' => 'integer',
        'response_time_hours' => 'float',
        'tgl_pelayanan' => 'date',
        'tgl_waktu_insiden' => 'datetime',
        'waktu_submit' => 'datetime',
        'rekomendasi_updated_at' => 'datetime',
        'just_culture_updated_at' => 'datetime',
        'tenggat_tugas' => 'date',
        'ditugaskan_at' => 'datetime',
        'selesai_at' => 'datetime',
        'just_culture_data' => 'array',
    ];

    protected static function booted(): void
    {
        // Skor, grade, snapshot pita, dan respon time dihitung otomatis dari Matriks 5x5 (menghormati override manual bila dipilih).
        static::saving(function (Ikp $ikp) {
            if ($ikp->isDirty(['dampak_kode', 'probabilitas_kode']) || $ikp->skor_risiko === null) {
                $hasil = app(RisikoIkpService::class)->hitungDariKode($ikp->dampak_kode, $ikp->probabilitas_kode);
                $ikp->skor_risiko = $hasil['skor_risiko'] ?? null;

                if (!$ikp->isDirty('grade_risiko') || !$ikp->grade_risiko) {
                    $ikp->grade_risiko = $hasil['grade_risiko'] ?? null;
                    $ikp->grade_label_snapshot = $hasil['label'] ?? null;
                    $ikp->grade_warna_snapshot = $hasil['warna_hex'] ?? null;
                }
            }

            if ($ikp->grade_risiko && (!$ikp->grade_label_snapshot || !$ikp->grade_warna_snapshot)) {
                $gradeMaster = \App\Services\MasterCacheService::ikpGradesByKey()->get($ikp->grade_risiko);
                if ($gradeMaster) {
                    $ikp->grade_label_snapshot = $ikp->grade_label_snapshot ?: $gradeMaster->label;
                    $ikp->grade_warna_snapshot = $ikp->grade_warna_snapshot ?: $gradeMaster->hexColor('#64748b');
                }
            }

            if (!$ikp->waktu_submit) {
                $ikp->waktu_submit = $ikp->created_at ?? now();
            }

            if ($ikp->tgl_waktu_insiden && ($ikp->isDirty(['tgl_waktu_insiden', 'waktu_submit']) || $ikp->response_time_hours === null)) {
                $rt = self::hitungResponseTime($ikp->tgl_waktu_insiden, $ikp->waktu_submit);
                $ikp->response_time_hours = $rt['hours'];
                $ikp->response_time_category = $rt['category'];
            }
        });
    }

    /**
     * Hitung selisih waktu pelaporan (jam) dan kategori SLA 2x24 jam.
     *
     * @return array{hours:float, category:string}
     */
    public static function hitungResponseTime($tglInsiden, $waktuSubmit): array
    {
        $insidenAt = $tglInsiden instanceof \Carbon\CarbonInterface
            ? $tglInsiden
            : \Illuminate\Support\Carbon::parse($tglInsiden);
        $submitAt = $waktuSubmit instanceof \Carbon\CarbonInterface
            ? $waktuSubmit
            : \Illuminate\Support\Carbon::parse($waktuSubmit);

        $diffMinutes = $insidenAt->diffInMinutes($submitAt, false);
        $hours = round(max(0, $diffMinutes) / 60, 2);

        $category = $hours <= 24.0
            ? self::RT_LT_24H
            : ($hours <= 48.0 ? self::RT_24_48H : self::RT_GT_48H);

        return ['hours' => $hours, 'category' => $category];
    }

    /**
     * Label pita risiko terkunci (prioritas snapshot historis, fallback ke master saat ini).
     */
    public function resolvedGradeLabel(string $fallback = 'Belum Digraded'): string
    {
        $snap = trim((string) ($this->grade_label_snapshot ?? ''));
        if ($snap !== '') {
            return $snap;
        }

        if ($this->relationLoaded('gradeRisiko') && $this->gradeRisiko?->label) {
            return (string) $this->gradeRisiko->label;
        }

        if ($this->grade_risiko) {
            $m = \App\Services\MasterCacheService::ikpGradesByKey()->get($this->grade_risiko);
            if ($m?->label) {
                return (string) $m->label;
            }
        }

        return $fallback;
    }

    /**
     * Warna hex pita risiko terkunci (prioritas snapshot historis, fallback ke master saat ini).
     */
    public function resolvedGradeHex(string $fallback = '#cbd5e1'): string
    {
        $snap = trim((string) ($this->grade_warna_snapshot ?? ''));
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $snap)) {
            return strtolower($snap);
        }

        if ($this->relationLoaded('gradeRisiko') && $this->gradeRisiko) {
            return $this->gradeRisiko->hexColor($fallback);
        }

        if ($this->grade_risiko) {
            $m = \App\Services\MasterCacheService::ikpGradesByKey()->get($this->grade_risiko);
            if ($m) {
                return $m->hexColor($fallback);
            }
        }

        return $fallback;
    }

    public function resolvedGradeTextColor(string $fallbackHex = '#64748b'): string
    {
        return IkpGradeRisiko::contrastForHex($this->resolvedGradeHex($fallbackHex));
    }

    public function resolvedGradeSoftBg(float $alpha = 0.11, string $fallbackHex = '#64748b'): string
    {
        return IkpGradeRisiko::hexToRgba($this->resolvedGradeHex($fallbackHex), $alpha);
    }

    public function resolvedGradeSoftBorder(float $alpha = 0.38, string $fallbackHex = '#64748b'): string
    {
        return IkpGradeRisiko::hexToRgba($this->resolvedGradeHex($fallbackHex), $alpha);
    }

    /**
     * Petakan umur eksak (tahun, bulan, hari) ke 7 kelompok umur resmi formulir RS Azra.
     */
    public function kelompokUmurLabel(): ?string
    {
        if ($this->umur_tahun === null && $this->umur_bulan === null && $this->umur_hari === null) {
            return null;
        }

        $y = max(0, (int) ($this->umur_tahun ?? 0));
        $m = max(0, (int) ($this->umur_bulan ?? 0));
        $d = max(0, (int) ($this->umur_hari ?? 0));

        if ($y === 0 && ($m === 0 || ($m === 1 && $d === 0))) {
            return '0-1 bulan';
        }
        if ($y === 0 || ($y === 1 && $m === 0 && $d === 0)) {
            return '> 1 bulan - 1 tahun';
        }
        if ($y < 5 || ($y === 5 && $m === 0 && $d === 0)) {
            return '> 1 tahun – 5 tahun';
        }
        if ($y < 15 || ($y === 15 && $m === 0 && $d === 0)) {
            return '> 5 tahun – 15 tahun';
        }
        if ($y < 30 || ($y === 30 && $m === 0 && $d === 0)) {
            return '> 15 tahun – 30 tahun';
        }
        if ($y < 65 || ($y === 65 && $m === 0 && $d === 0)) {
            return '> 30 tahun – 65 tahun';
        }

        return '> 65 tahun';
    }

    /**
     * True bila laporan masih berada pada tahap Lapor Awal (status dilaporkan & Bagian C belum dilengkapi).
     */
    public function isLaporAwalBelumInvestigasi(): bool
    {
        return $this->status_laporan === self::STATUS_DILAPORKAN
            && trim((string) ($this->tipe_insiden_kode ?? '')) === ''
            && trim((string) ($this->masalah ?? '')) === '';
    }

    /**
     * Metadata ringkas untuk badge Respon Time pada daftar & detail IKP.
     *
     * @return array{label:string, short:string, badge_style:string, title:string}
     */
    public function responseTimeMeta(): array
    {
        $cat = $this->response_time_category;
        $hrs = $this->response_time_hours;
        $hrsText = $hrs !== null ? number_format((float) $hrs, 1, ',', '.') . ' jam' : '-';

        return match ($cat) {
            self::RT_LT_24H => [
                'label' => '≤ 1x24 Jam',
                'short' => '≤ 1x24j',
                'badge_style' => 'background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;',
                'title' => "Dilaporkan dalam {$hrsText} (≤ 1x24 jam — kandidat champion)",
            ],
            self::RT_24_48H => [
                'label' => '1–2x24 Jam',
                'short' => '1–2x24j',
                'badge_style' => 'background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;',
                'title' => "Dilaporkan dalam {$hrsText} (tepat waktu ≤ 2x24 jam)",
            ],
            self::RT_GT_48H => [
                'label' => '> 2x24 Jam',
                'short' => '> 2x24j',
                'badge_style' => 'background:#fef3c7; color:#b45309; border:1px solid #fde68a;',
                'title' => "Dilaporkan dalam {$hrsText} (> 2x24 jam — terlambat lapor)",
            ],
            default => [
                'label' => '-',
                'short' => '-',
                'badge_style' => 'background:#f1f5f9; color:#64748b; border:1px solid #e2e8f0;',
                'title' => 'Respon time belum terhitung',
            ],
        };
    }

    // ------------------------------------------------------------------
    // Relasi ke tabel yang sudah ada
    // ------------------------------------------------------------------

    public function unit(): BelongsTo
    {
        return $this->belongsTo(tbl_unit::class, 'unit_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function rekomendasiPengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rekomendasi_updated_by');
    }

    public function justCulturePengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'just_culture_updated_by');
    }

    public function ditugaskanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditugaskan_by');
    }

    public function diselesaikanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'selesai_by');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(IkpNotification::class, 'ikp_id')->orderByDesc('id');
    }

    public function nomorLaporan(): string
    {
        $tahun = $this->tgl_waktu_insiden?->format('Y') ?? now()->format('Y');

        return 'IKP-' . str_pad((string) ($this->id ?? 0), 4, '0', STR_PAD_LEFT) . '/' . $tahun;
    }

    public function justCultureKategoriLabel(): ?string
    {
        return match ($this->just_culture_kategori) {
            'human_error' => 'HUMAN ERROR',
            'at_risk' => 'AT-RISK BEHAVIOR',
            'reckless' => 'RECKLESS BEHAVIOR',
            default => null,
        };
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(IkpAttachment::class, 'ikp_id')->orderBy('id', 'asc');
    }

    /**
     * Label manusiawi untuk pilihan Jenis SKP yang diinput Tim Mutu (Tab 4).
     */
    public function skpLabel(): ?string
    {
        if (!$this->skp_kode) {
            return null;
        }
        if ($this->skp_kode === 'NON_SKP') {
            return 'Non-SKP / Lainnya';
        }
        if (preg_match('/^SKP[_\s]?([1-6])$/i', $this->skp_kode, $m)) {
            $num = (int) $m[1];
            $nama = config("ikp.skp.{$num}");

            return $nama ? "SKP {$num} - {$nama}" : "SKP {$num}";
        }

        return $this->skp_kode;
    }

    // ------------------------------------------------------------------
    // Relasi pilihan tunggal ke master (berdasarkan kode)
    // ------------------------------------------------------------------

    private function pilihan(string $model, string $kolom): BelongsTo
    {
        return $this->belongsTo($model, $kolom, 'kode');
    }

    public function penanggungBiaya(): BelongsTo { return $this->pilihan(IkpOpsi::class, 'penanggung_biaya_kode'); }
    public function jenisKelamin(): BelongsTo { return $this->pilihan(IkpOpsi::class, 'jenis_kelamin_kode'); }
    public function jenisInsiden(): BelongsTo { return $this->pilihan(IkpOpsi::class, 'jenis_insiden_kode'); }
    public function pelaporPertama(): BelongsTo { return $this->pilihan(IkpOpsi::class, 'pelapor_pertama_kode'); }
    public function kategoriPasien(): BelongsTo { return $this->pilihan(IkpOpsi::class, 'kategori_pasien_kode'); }
    public function tempatInsiden(): BelongsTo { return $this->pilihan(IkpOpsi::class, 'tempat_insiden_kode'); }
    public function tindakLanjutOleh(): BelongsTo { return $this->pilihan(IkpOpsi::class, 'tindak_lanjut_oleh_kode'); }
    public function insidenSamaPelayananLain(): BelongsTo { return $this->pilihan(IkpOpsi::class, 'insiden_sama_pelayanan_lain_kode'); }
    public function derajatHarm(): BelongsTo { return $this->pilihan(IkpOpsi::class, 'derajat_harm_kode'); }
    public function caraDeteksi(): BelongsTo { return $this->pilihan(IkpOpsi::class, 'cara_deteksi_kode'); }
    public function dampakFasyankes(): BelongsTo { return $this->pilihan(IkpOpsi::class, 'dampak_fasyankes_kode'); }

    public function spesialisasi(): BelongsTo { return $this->pilihan(IkpSpesialisasi::class, 'spesialisasi_kode'); }
    public function dampak(): BelongsTo { return $this->pilihan(IkpDampak::class, 'dampak_kode'); }
    public function probabilitas(): BelongsTo { return $this->pilihan(IkpProbabilitas::class, 'probabilitas_kode'); }
    public function tipeInsiden(): BelongsTo { return $this->pilihan(IkpTipeInsiden::class, 'tipe_insiden_kode'); }
    public function subTipeInsiden(): BelongsTo { return $this->pilihan(IkpTipeInsiden::class, 'sub_tipe_insiden_kode'); }
    public function rootCauseKategori(): BelongsTo { return $this->pilihan(IkpRootCause::class, 'root_cause_kategori_kode'); }
    public function rootCauseSub(): BelongsTo { return $this->pilihan(IkpRootCause::class, 'root_cause_sub_kode'); }
    public function orangTerlibat(): BelongsTo { return $this->pilihan(IkpOrangTerlibat::class, 'orang_terlibat_kode'); }
    public function orangTerlibatJenis(): BelongsTo { return $this->pilihan(IkpOrangTerlibat::class, 'orang_terlibat_jenis_kode'); }
    public function prosesLevel1(): BelongsTo { return $this->pilihan(IkpProses::class, 'proses_level1_kode'); }
    public function prosesLevel2(): BelongsTo { return $this->pilihan(IkpProses::class, 'proses_level2_kode'); }
    public function prosesLevel3(): BelongsTo { return $this->pilihan(IkpProses::class, 'proses_level3_kode'); }

    public function gradeRisiko(): BelongsTo
    {
        return $this->belongsTo(IkpGradeRisiko::class, 'grade_risiko', 'grade');
    }

    // ------------------------------------------------------------------
    // Relasi multi-pilihan (pivot)
    // ------------------------------------------------------------------

    /** Pilihan dari tbl_ikp_opsi untuk field tertentu (unit_terkait atau tipe_harm). */
    public function opsiPilihan(string $field): BelongsToMany
    {
        return $this->belongsToMany(IkpOpsi::class, 'tbl_ikp_opsi_pilihan', 'ikp_id', 'opsi_kode', 'id', 'kode')
            ->withPivotValue('field', $field)
            ->withTimestamps();
    }

    public function unitTerkait(): BelongsToMany
    {
        return $this->opsiPilihan(self::FIELD_UNIT_TERKAIT);
    }

    public function tipeHarm(): BelongsToMany
    {
        return $this->opsiPilihan(self::FIELD_TIPE_HARM);
    }

    /** Faktor kontributor semua level (1 sampai 3) yang dipilih pada laporan ini. */
    public function faktorKontributor(): BelongsToMany
    {
        return $this->belongsToMany(IkpFaktorKontributor::class, 'tbl_ikp_faktor_pilihan', 'ikp_id', 'faktor_kode', 'id', 'kode')
            ->withTimestamps();
    }

    /** Pilihan checklist untuk salah satu dari CHECKLIST_FIELDS. */
    public function checklistPilihan(string $field): BelongsToMany
    {
        return $this->belongsToMany(IkpChecklistTindakan::class, 'tbl_ikp_checklist_pilihan', 'ikp_id', 'checklist_kode', 'id', 'kode')
            ->withPivotValue('field', $field)
            ->withTimestamps();
    }

    public function mitigasiPasien(): BelongsToMany { return $this->checklistPilihan(self::FIELD_MITIGASI_PASIEN); }
    public function mitigasiFasyankes(): BelongsToMany { return $this->checklistPilihan(self::FIELD_MITIGASI_FASYANKES); }
    public function mitigasiPenyebab(): BelongsToMany { return $this->checklistPilihan(self::FIELD_MITIGASI_PENYEBAB); }
    public function perbaikanPasien(): BelongsToMany { return $this->checklistPilihan(self::FIELD_PERBAIKAN_PASIEN); }
    public function perbaikanFasyankes(): BelongsToMany { return $this->checklistPilihan(self::FIELD_PERBAIKAN_FASYANKES); }
    public function risikoPasien(): BelongsToMany { return $this->checklistPilihan(self::FIELD_RISIKO_PASIEN); }
    public function risikoPetugas(): BelongsToMany { return $this->checklistPilihan(self::FIELD_RISIKO_PETUGAS); }
    public function risikoFasyankes(): BelongsToMany { return $this->checklistPilihan(self::FIELD_RISIKO_FASYANKES); }
    public function risikoFaktor(): BelongsToMany { return $this->checklistPilihan(self::FIELD_RISIKO_FAKTOR); }
}
